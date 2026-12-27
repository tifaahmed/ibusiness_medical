<?php

namespace Tests\Feature;

use App\Actions\Visitor\RecordVisitAction;
use App\Enums\User\UserRoleEnum;
use App\Models\Membership;
use App\Models\PageVisit;
use App\Models\Product;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Visitors: web (key-gated partner route) and apps (mobile route), enrichment
 * as more is revealed, the product "Visitors" tab, and the website import.
 */
class VisitorTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        return Product::create(['name' => ['en' => 'Honey', 'ar' => 'عسل'], 'slug' => 'honey', 'new_price' => 10]);
    }

    private function web(array $body, array $headers = [])
    {
        config(['services.partner_api.key' => 'k']);

        return $this->withHeaders(['X-Api-Key' => 'k'] + $headers)->postJson('/api/v1/partner/visits', $body + [
            'visitor_key' => 'web-visitor-0001',
            'page' => 'products.show',
        ]);
    }

    public function test_website_visit_is_recorded_with_the_visitors_own_ip_and_product(): void
    {
        $product = $this->product();

        $this->web([
            'ip_address' => '41.1.2.3',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit Safari/604.1',
            'subject_type' => 'product',
            'subject_slug' => 'honey',
            'url' => 'https://deilar.com/ar/products/honey',
        ])->assertCreated();

        $visitor = Visitor::firstOrFail();
        $this->assertSame('web', $visitor->source);
        $this->assertSame('41.1.2.3', $visitor->ip_address);
        $this->assertSame('mobile', $visitor->device_type);
        $this->assertSame(1, $visitor->visits_count);
        $this->assertSame($product->id, PageVisit::firstOrFail()->product_id);
    }

    private function app_(array $body, array $headers = [])
    {
        return $this->withHeaders($headers)->postJson('/api/v1/mobile/visits', $body + ['visitor_key' => 'app-visitor-0001', 'platform' => 'android', 'page' => 'home']);
    }

    public function test_later_app_hits_enrich_the_same_visitor_and_never_wipe_what_is_known(): void
    {
        $this->app_(['latitude' => 30.04, 'longitude' => 31.23])->assertCreated();
        $this->app_(['phone' => '01062587475', 'email' => 'a@b.co', 'name' => 'Sara'])->assertCreated();

        $this->assertSame(1, Visitor::count());
        $visitor = Visitor::first();
        $this->assertSame('01062587475', $visitor->phone);
        $this->assertSame(30.04, $visitor->latitude);
        $this->assertSame(2, $visitor->visits_count);
        $this->assertNull($visitor->user_id, 'a typed phone is a claim, never a verified member');
    }

    public function test_a_bearer_token_links_an_app_visitor_to_the_member(): void
    {
        $user = User::factory()->create(['phone' => '01062587475']);
        Membership::factory()->create(['user_id' => $user->id, 'is_active' => true, 'is_visible' => true]);
        $token = $user->createToken('t')->plainTextToken;

        $this->app_([], ['Authorization' => 'Bearer '.$token])->assertCreated();

        $visitor = Visitor::first();
        $this->assertSame($user->id, $visitor->user_id);
        $this->assertNotNull($visitor->membership_id);
        $this->assertSame($user->id, PageVisit::first()->user_id);
    }

    public function test_a_website_view_keeps_no_identity_and_no_position(): void
    {
        $user = User::factory()->create(['phone' => '01062587475']);
        $token = $user->createToken('t')->plainTextToken;

        $this->web([
            'name' => 'Sara', 'phone' => '01062587475', 'email' => 'a@b.co', 'latitude' => 30.04, 'longitude' => 31.23,
            'url' => 'https://deilar.com/ar/stores?lat=30.04&lng=31.23&page=2', 'referrer' => 'https://deilar.com/ar/facility?lat=30.04&lng=31.23',
        ], ['Authorization' => 'Bearer '.$token])->assertCreated();

        $visitor = Visitor::firstOrFail();
        foreach (['name', 'phone', 'email', 'user_id', 'membership_id', 'latitude', 'longitude'] as $column) {
            $this->assertNull($visitor->$column, $column);
        }
        $visit = PageVisit::firstOrFail();
        $this->assertNull($visit->user_id);
        $this->assertNull($visit->latitude);
        $this->assertSame('https://deilar.com/ar/stores?page=2', $visit->url);
        $this->assertSame('https://deilar.com/ar/facility', $visit->referrer);
    }

    public function test_old_visits_go_and_old_website_rows_are_scrubbed_only_with_apply(): void
    {
        $this->web([])->assertCreated();
        $this->web(['visitor_key' => 'web-visitor-0002'])->assertCreated();
        DB::table('visitors')->where('visitor_key', 'web-visitor-0001')->update(['phone' => '01062587475', 'latitude' => 30.1]);
        DB::table('page_visits')->update(['latitude' => 30.1, 'url' => 'https://deilar.com/ar/stores?lat=30.1&lng=31.1']);
        $old = DB::table('visitors')->where('visitor_key', 'web-visitor-0002')->value('id');
        DB::table('visitors')->where('id', $old)->update(['last_seen_at' => now()->subDays(91)]);
        DB::table('page_visits')->where('visitor_id', $old)->update(['visited_at' => now()->subDays(91)]);

        $this->artisan('privacy:prune-logs')->assertSuccessful();
        $this->assertSame(2, PageVisit::count());
        $this->assertSame('01062587475', Visitor::where('visitor_key', 'web-visitor-0001')->value('phone'));

        $this->artisan('privacy:prune-logs', ['--apply' => true])->assertSuccessful();
        $this->assertSame(1, PageVisit::count());
        $this->assertSame(1, Visitor::count());
        $this->assertNull(Visitor::first()->phone);
        $this->assertNull(PageVisit::first()->latitude);
        $this->assertSame('https://deilar.com/ar/stores', PageVisit::first()->url);
    }

    public function test_the_app_route_needs_a_platform_and_uses_the_request_ip(): void
    {
        $this->postJson('/api/v1/mobile/visits', ['visitor_key' => 'app-visitor-0001', 'page' => 'home'])
            ->assertUnprocessable();

        $this->postJson('/api/v1/mobile/visits', ['visitor_key' => 'app-visitor-0001', 'page' => 'home', 'platform' => 'android', 'ip_address' => '1.1.1.1'])
            ->assertCreated();

        $visitor = Visitor::first();
        $this->assertSame('android', $visitor->source);
        $this->assertNotSame('1.1.1.1', $visitor->ip_address, 'an app caller cannot choose the IP it is recorded under');
    }

    /** An iPhone visit stored before the app route stopped keeping them. */
    private function oldIos(array $data): void
    {
        app(RecordVisitAction::class)->handle($data + ['visitor_key' => 'ios-visitor-0001', 'source' => 'ios', 'ip_address' => '41.1.2.3']);
    }

    public function test_iphone_screens_get_a_success_answer_and_nothing_is_stored(): void
    {
        $token = User::factory()->create()->createToken('app')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])->postJson('/api/v1/mobile/visits', [
            'visitor_key' => 'ios-visitor-0001', 'platform' => 'ios', 'page' => 'home', 'latitude' => 30.04, 'longitude' => 31.23,
        ])->assertCreated()->assertJsonPath('ok', true);

        $this->assertSame(0, PageVisit::count());
        $this->assertSame(0, Visitor::count());
    }

    public function test_old_iphone_visits_are_removed_only_with_apply(): void
    {
        $this->oldIos(['page' => 'home']);
        $this->app_([])->assertCreated();

        $this->artisan('privacy:prune-logs')->assertSuccessful();
        $this->assertSame(2, PageVisit::count());

        $this->artisan('privacy:prune-logs', ['--apply' => true])->assertSuccessful();
        $this->assertSame(['android'], PageVisit::pluck('source')->all());
        $this->assertSame(['android'], Visitor::pluck('source')->all());
    }

    public function test_partner_route_is_key_gated(): void
    {
        config(['services.partner_api.key' => 'k']);
        $this->postJson('/api/v1/partner/visits', ['visitor_key' => 'web-visitor-0001', 'page' => 'home'])->assertUnauthorized();
    }

    public function test_product_tab_lists_visitors_and_filters_by_source(): void
    {
        $product = $this->product();
        $this->web(['subject_type' => 'product', 'subject_slug' => 'honey', 'phone' => '0100'])->assertCreated();
        $this->oldIos(['page' => 'product', 'subject_type' => 'product', 'subject_slug' => 'honey']);

        $admin = User::factory()->create();
        $role = Role::findOrCreate(UserRoleEnum::SUPER_ADMIN, 'web');
        $role->givePermissionTo(Permission::findOrCreate('view visitors', 'web'));
        $admin->assignRole($role);

        $all = $this->actingAs($admin)->getJson(route('admin.product.visitors', $product->slug))->assertOk();
        $all->assertJsonPath('stats.views', 2)->assertJsonPath('stats.unique_visitors', 2);

        $ios = $this->actingAs($admin)->getJson(route('admin.product.visitors', $product->slug).'?source=ios')->assertOk();
        $ios->assertJsonPath('stats.views', 1)->assertJsonPath('visits.data.0.source', 'ios');

        $this->actingAs($admin)->get(route('admin.visitors.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.visitors.show', Visitor::first()))->assertOk();
    }

    public function test_charts_split_website_android_and_ios_and_group_the_apps_as_mobile(): void
    {
        $product = $this->product();
        $this->web(['subject_type' => 'product', 'subject_slug' => 'honey'])->assertCreated();
        $this->web(['subject_type' => 'product', 'subject_slug' => 'honey'])->assertCreated();
        $this->postJson('/api/v1/mobile/visits', ['visitor_key' => 'android-visitor-0001', 'platform' => 'android', 'page' => 'product', 'subject_type' => 'product', 'subject_slug' => 'honey'])->assertCreated();
        $this->oldIos(['page' => 'home']);

        $admin = User::factory()->create();
        $role = Role::findOrCreate(UserRoleEnum::SUPER_ADMIN, 'web');
        $role->givePermissionTo(Permission::findOrCreate('view visitors', 'web'));
        $admin->assignRole($role);

        $all = $this->actingAs($admin)->getJson(route('admin.visitors.stats'))->assertOk();
        $all->assertJsonPath('total', 4)->assertJsonPath('perProduct.0.id', $product->id)->assertJsonPath('perProduct.0.count', 3);
        $this->assertEqualsCanonicalizing(['web', 'android', 'ios'], array_keys($all->json('perDayBySource')));
        $this->assertSame(['web' => 2, 'android' => 1, 'ios' => 1], collect($all->json('perSource'))->pluck('count', 'source')->all());

        $this->actingAs($admin)->getJson(route('admin.visitors.stats', ['source' => 'mobile']))->assertOk()->assertJsonPath('total', 2);
        $this->actingAs($admin)->getJson(route('admin.visitors.stats', ['source' => 'ios']))->assertOk()->assertJsonPath('total', 1);
        $this->actingAs($admin)->getJson(route('admin.visitors.stats', ['unique' => 1]))->assertOk()->assertJsonPath('total', 3);
        $this->actingAs($admin)->getJson(route('admin.product.visitors', $product->slug).'?source=mobile')->assertOk()->assertJsonPath('stats.views', 1);

        // The website dashboard reads the same numbers over the key-gated partner route.
        config(['services.partner_api.key' => 'k']);
        // withHeaders() above stays on this test instance, so drop the key to see what a caller without one gets.
        $this->withoutHeader('X-Api-Key')->getJson('/api/v1/partner/visits/summary?source=web')->assertUnauthorized();
        $this->withHeaders(['X-Api-Key' => 'k'])->getJson('/api/v1/partner/visits/summary?source=web&days=7')
            ->assertOk()->assertJsonPath('data.total', 2)->assertJsonPath('data.days', 7);
    }

    public function test_import_copies_old_website_visits_once(): void
    {
        $product = $this->product();
        Schema::create('legacy_visits', function ($t) {
            $t->id();
            $t->string('page');
            $t->text('url');
            $t->string('locale')->nullable();
            $t->string('visitor_hash');
            $t->string('ip_address')->nullable();
            $t->text('user_agent')->nullable();
            $t->text('referrer')->nullable();
            $t->string('device')->nullable();
            $t->boolean('is_bot')->default(false);
            $t->dateTime('visited_at');
        });
        foreach ([1, 2] as $i) {
            DB::table('legacy_visits')->insert([
                'page' => 'products.show', 'url' => 'https://deilar.com/ar/products/honey?x=1', 'locale' => 'ar',
                'visitor_hash' => 'day'.$i, 'ip_address' => '41.1.1.1', 'user_agent' => 'Mozilla/5.0 Chrome', 'device' => 'desktop',
                'visited_at' => now()->subDays($i),
            ]);
        }

        $this->artisan('visits:import-website', ['--connection' => config('database.default'), '--table' => 'legacy_visits'])->assertSuccessful();
        $this->artisan('visits:import-website', ['--connection' => config('database.default'), '--table' => 'legacy_visits'])->assertSuccessful();

        $this->assertSame(2, PageVisit::count());
        $this->assertSame(1, Visitor::count(), 'same ip + agent on two days is one visitor');
        $this->assertSame(2, Visitor::first()->visits_count);
        $this->assertSame($product->id, PageVisit::first()->product_id);
    }

    public function test_gps_is_resolved_to_the_governorate_whose_border_holds_it(): void
    {
        $gov = \App\Models\Governorate::factory()->create();
        $gov->boundary = ['type' => 'Polygon', 'coordinates' => [[[31.0, 30.0], [32.0, 30.0], [32.0, 31.0], [31.0, 31.0], [31.0, 30.0]]]];
        $gov->save();

        $this->app_(['latitude' => 30.5, 'longitude' => 31.5])->assertCreated();

        $this->assertSame($gov->id, Visitor::first()->governorate_id);
        $this->assertSame($gov->id, PageVisit::first()->governorate_id);
    }
}

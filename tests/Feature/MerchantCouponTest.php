<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Services\Abs\AbsShipmentPayload;
use App\Support\MerchantPermissions;
use App\Support\PromoCodes;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** A store's own coupons: only its products, only its people, and the administration above them. */
class MerchantCouponTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->showAllPaymentMethods();
        SiteSettings::put('payment_cod_enabled', true, Setting::TYPE_BOOLEAN);
        SiteSettings::forget();
    }

    /** @test */
    public function a_store_coupon_cuts_only_the_stores_picked_products(): void
    {
        [$a, $ownerA] = $this->store('a');
        [$b] = $this->store('b');
        $picked = $this->product($a, 200);
        $other = $this->product($a, 100);
        $foreign = $this->product($b, 500);
        Sanctum::actingAs($ownerA);

        $this->postJson($this->url($a), $this->body(['scope' => 'selected', 'product_ids' => [$picked->id]]))->assertCreated()->assertJsonPath('data.code', 'MINE10');

        $all = [['slug' => $picked->slug, 'quantity' => 1], ['slug' => $other->slug, 'quantity' => 1], ['slug' => $foreign->slug, 'quantity' => 1]];
        $check = fn (array $items) => $this->postJson('/api/v1/mobile/promo/check', ['code' => 'mine10', 'context' => 'products', 'items' => $items])->assertOk();
        $check($all)->assertJsonPath('data.discount', 20);
        $check([['slug' => $foreign->slug, 'quantity' => 1]])->assertJsonPath('data.reason', 'not_applicable');

        // «All my products» still never reaches another store.
        $promo = PromoCode::query()->sole();
        $this->putJson($this->url($a, $promo->id), $this->body(['scope' => 'all']))->assertOk()->assertJsonPath('data.scope', 'all');
        $check($all)->assertJsonPath('data.discount', 30);

        // Even a row changed by hand cannot take delivery or another store's goods.
        $promo->update(['discount_type' => 'free_shipping', 'store_ids' => [$b->id]]);
        $check($all)->assertJsonPath('data.reason', 'not_applicable');
    }

    /** @test */
    public function a_store_reaches_only_its_own_coupons_and_products(): void
    {
        [$a, $ownerA] = $this->store('a');
        [$b, $ownerB] = $this->store('b');
        $foreign = $this->product($b, 500);
        Sanctum::actingAs($ownerB);
        $theirs = $this->postJson($this->url($b), $this->body(['code' => 'THEIRS']))->assertCreated()->json('data.id');

        Sanctum::actingAs($ownerA);
        $this->getJson($this->url($b))->assertForbidden();
        $this->getJson($this->url($a, $theirs))->assertNotFound();
        $this->putJson($this->url($a, $theirs), $this->body())->assertNotFound();
        $this->deleteJson($this->url($a, $theirs))->assertNotFound();
        $this->getJson($this->url($a))->assertOk()->assertJsonCount(0, 'data');
        $this->postJson($this->url($a), $this->body(['scope' => 'selected', 'product_ids' => [$foreign->id]]))->assertUnprocessable()->assertJsonValidationErrors('product_ids.0');
        $this->postJson($this->url($a), $this->body(['code' => 'theirs']))->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson($this->url($a), $this->body(['discount_type' => 'free_shipping']))->assertUnprocessable()->assertJsonValidationErrors('discount_type');
        $this->postJson($this->url($a), $this->body(['value' => 150]))->assertUnprocessable()->assertJsonValidationErrors('value');

        // A staff member without the permission gets nothing.
        $staff = User::factory()->create();
        $a->merchantUsers()->attach($staff->id, ['role' => MerchantPermissions::ROLE_STAFF, 'status' => 'active']);
        Sanctum::actingAs($staff);
        $this->getJson($this->url($a))->assertForbidden();
    }

    /** @test */
    public function trash_restore_and_what_the_administration_stopped_stays_stopped(): void
    {
        [$a, $owner] = $this->store('a');
        Sanctum::actingAs($owner);
        $id = $this->postJson($this->url($a), $this->body())->assertCreated()->json('data.id');

        $this->deleteJson($this->url($a, $id))->assertOk();
        $this->getJson($this->url($a).'?trash=1')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson($this->url($a, $id).'/restore')->assertOk();

        PromoCode::query()->whereKey($id)->update(['is_active' => false, 'locked_by_admin' => true]);
        $this->postJson($this->url($a, $id).'/toggle')->assertForbidden();
        $this->putJson($this->url($a, $id), $this->body())->assertForbidden();
        $this->deleteJson($this->url($a, $id))->assertForbidden();
        $this->getJson($this->url($a, $id))->assertOk()->assertJsonPath('data.locked', true);
    }

    /** @test */
    public function the_coupon_comes_off_its_own_stores_part_of_a_shared_order(): void
    {
        [$a, $owner] = $this->store('a');
        [$b] = $this->store('b');
        $mine = $this->product($a, 200);
        $theirs = $this->product($b, 200);
        Sanctum::actingAs($owner);
        $this->postJson($this->url($a), $this->body(['value' => 50]))->assertCreated();

        $response = $this->postJson('/api/v1/mobile/orders', [
            'customer_full_name' => 'Sara Ali', 'customer_phone' => '01012345678', 'customer_address' => '9 Street', 'payment_type' => 'cod',
            'items' => [['slug' => $mine->slug, 'quantity' => 1], ['slug' => $theirs->slug, 'quantity' => 1]], 'promo_code' => 'MINE10',
        ]);
        $this->assertSame(201, $response->status(), $response->getContent());

        $order = Order::query()->sole();
        $this->assertSame(100.0, PromoCodes::storeDiscount($order, $a->id));
        $this->assertSame(0.0, PromoCodes::storeDiscount($order, $b->id));

        $payload = app(AbsShipmentPayload::class);
        $parts = $order->parts()->get()->keyBy('store_id');
        $cashA = $payload->partCodAmount($order, $parts[$a->id]);
        $cashB = $payload->partCodAmount($order, $parts[$b->id]);
        $this->assertGreaterThan($cashA, $cashB);
        $this->assertEqualsWithDelta($payload->codAmount($order), $cashA + $cashB, 0.01);

        Sanctum::actingAs($owner);
        $this->getJson("/api/merchant/v1/stores/{$a->id}/orders/{$order->id}")->assertOk()
            ->assertJsonPath('data.total', 200)->assertJsonPath('data.couponDiscount', 100)->assertJsonPath('data.netTotal', 100);
    }

    /** @test */
    public function the_administration_sees_edits_and_stops_a_store_coupon(): void
    {
        $this->withoutVite();
        [$a, $owner] = $this->store('a');
        [$b] = $this->store('b');
        $foreign = $this->product($b, 100);
        Sanctum::actingAs($owner);
        $id = $this->postJson($this->url($a), $this->body())->assertCreated()->json('data.id');

        $admin = User::factory()->create();
        Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');
        $this->app['auth']->forgetGuards();
        $this->actingAs($admin);

        $this->get("/admin/promo-codes?owner={$a->id}")->assertOk()->assertInertia(fn ($page) => $page->has('rows', 1)->where('rows.0.owner.id', $a->id));
        $this->get('/admin/promo-codes?owner=platform')->assertOk()->assertInertia(fn ($page) => $page->has('rows', 0));

        $form = [
            'code' => 'MINE10', 'is_active' => true, 'discount_type' => 'percent', 'value' => 25, 'contexts' => ['membership'],
            'owner_store_id' => $a->id, 'audience' => 'all', 'first_purchase_only' => false, 'allow_with_points' => true, 'allow_with_wallet' => true, 'allow_with_referral' => true,
        ];
        $this->put("/admin/promo-codes/{$id}", ['product_ids' => [$foreign->id]] + $form)->assertSessionHasErrors('product_ids');
        $this->put("/admin/promo-codes/{$id}", $form)->assertSessionHasNoErrors();
        $promo = PromoCode::query()->findOrFail($id);
        $this->assertSame(['products'], $promo->contexts);
        $this->assertSame($a->id, $promo->owner_store_id);

        $this->post("/admin/promo-codes/{$id}/toggle");
        $this->assertTrue($promo->fresh()->locked_by_admin);
        $this->post("/admin/promo-codes/{$id}/toggle");
        $this->assertFalse($promo->fresh()->locked_by_admin);

        $this->delete("/admin/promo-codes/{$id}");
        Sanctum::actingAs($owner);
        $this->postJson($this->url($a, $id).'/restore')->assertForbidden();
    }

    /** @test */
    public function the_website_prices_and_places_an_order_with_a_store_coupon_like_the_app(): void
    {
        config(['services.partner_api.key' => 'partner-test-key']);
        [$a, $owner] = $this->store('a');
        [$b] = $this->store('b');
        $mine = $this->product($a, 200);
        $theirs = $this->product($b, 300);
        Sanctum::actingAs($owner);
        $this->postJson($this->url($a), $this->body())->assertCreated();
        $this->app['auth']->forgetGuards();

        $items = [['slug' => $mine->slug, 'quantity' => 1], ['slug' => $theirs->slug, 'quantity' => 1]];
        $web = fn () => $this->withHeader('X-Api-Key', 'partner-test-key');
        $web()->postJson('/api/v1/partner/promo/check', ['code' => 'MINE10', 'context' => 'products', 'items' => $items])
            ->assertOk()->assertJsonPath('data.discount', 20);
        $web()->getJson('/api/v1/partner/shop-settings')->assertOk()->assertJsonPath('promoEnabled', true);

        $response = $web()->postJson('/api/v1/partner/orders', [
            'customer_full_name' => 'Sara Ali', 'customer_phone' => '01012345678', 'customer_address' => '9 Street',
            'payment_type' => 'cod', 'items' => $items, 'promo_code' => 'MINE10',
        ]);
        $this->assertSame(201, $response->status(), $response->getContent());
        $this->assertEqualsWithDelta(20, (float) Order::query()->sole()->promo_discount, 0.001);

        // The buyer is told whose coupon it was: on the check, the order, that store's part and parcel, and the invoice.
        $order = Order::query()->sole();
        $name = $a->getTranslation('title', 'en');
        $payload = $response->json('order');
        $this->assertSame($a->id, $payload['promo_store']['id']);
        $parts = collect($payload['parts'])->keyBy('store_id');
        $this->assertEqualsWithDelta(20, $parts[$a->id]['promo_discount'], 0.001);
        $this->assertNull($parts[$b->id]['promo_store']);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], array_column($payload['items'], 'store_id'));
        $this->assertNotEmpty($payload['items'][0]['store_name']);
        // The order code alone no longer opens the invoice; the signed link the buyer is given does.
        $this->get('/invoice/'.$order->order_code.'?lang=en')->assertNotFound();
        $this->get($payload['invoice_all_url'].'&lang=en')->assertOk()->assertSee('Store coupon: '.$name)->assertSee('MINE10');
        $web()->postJson('/api/v1/partner/promo/check', ['code' => 'MINE10', 'context' => 'products', 'items' => [['slug' => $theirs->slug, 'quantity' => 1]]])
            ->assertJsonPath('data.ok', false)->assertJsonPath('data.coupon_store.id', $a->id);
    }

    private function url(Store $store, ?int $id = null): string
    {
        return "/api/merchant/v1/stores/{$store->id}/coupons".($id ? "/{$id}" : '');
    }

    private function body(array $over = []): array
    {
        return $over + ['code' => 'MINE10', 'is_active' => true, 'discount_type' => 'percent', 'value' => 10, 'scope' => 'all'];
    }

    /** @return array{0: Store, 1: User} */
    private function store(string $slug): array
    {
        $store = Store::create(['title' => ['ar' => "متجر {$slug}", 'en' => "Store {$slug}"], 'slug' => $slug]);
        $owner = User::factory()->create();
        $store->merchantUsers()->attach($owner->id, ['role' => MerchantPermissions::ROLE_OWNER, 'status' => 'active']);

        return [$store, $owner];
    }

    private function product(Store $store, float $price): Product
    {
        $product = Product::query()->create([
            'name' => ['ar' => 'منتج', 'en' => 'Item'], 'slug' => 'item-'.Str::lower(Str::random(8)),
            'new_price' => $price, 'is_visible' => true, 'is_accessible' => true, 'is_purchasable' => true,
        ]);
        $product->forceFill(['store_id' => $store->id])->save();

        return $product;
    }
}

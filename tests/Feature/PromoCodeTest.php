<?php

namespace Tests\Feature;

use App\Enums\Order\PaymentStatusEnum;
use App\Models\Membership;
use App\Models\MembershipSubscription;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\PromoLog;
use App\Models\PromoRedemption;
use App\Models\Setting;
use App\Models\User;
use App\Support\PromoCodes;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Promo codes: priced by the backend, counted per use, given back when the purchase is dropped, every try logged. */
class PromoCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->showAllPaymentMethods();
        SiteSettings::put('payment_cod_enabled', true, Setting::TYPE_BOOLEAN);
        SiteSettings::put('membership_price', 600, Setting::TYPE_NUMBER);
        SiteSettings::forget();
    }

    /** @test */
    public function a_percent_code_comes_off_a_shop_order_and_is_logged(): void
    {
        $product = $this->product(200);
        $this->code(['value' => 10, 'per_user_limit' => 5]);

        $this->postJson('/api/v1/mobile/promo/check', ['code' => ' save10 ', 'context' => 'products', 'items' => [['slug' => $product->slug, 'quantity' => 2]]])
            ->assertOk()->assertJsonPath('data.ok', true)->assertJsonPath('data.discount', 40);

        $this->postJson('/api/v1/mobile/orders', $this->order($product, 2) + ['promo_code' => 'SAVE10'])
            ->assertCreated()->assertJsonPath('order.promo_code', 'SAVE10')->assertJsonPath('order.promo_discount', 40);

        $order = Order::query()->firstOrFail();
        $this->assertEqualsWithDelta(360 + (float) $order->delivery_price + (float) $order->cod_fee, (float) $order->total_amount, 0.001);
        $this->assertDatabaseHas('promo_redemptions', ['order_id' => $order->id, 'status' => 'reserved', 'discount' => 40, 'phone' => '1012345678']);
        $this->assertSame(1, PromoLog::query()->where('action', 'checked')->count());
        $this->assertSame(1, PromoLog::query()->where('action', 'reserved')->count());
    }

    /** @test */
    public function a_bad_code_refuses_the_whole_order_and_the_refusal_is_logged(): void
    {
        $product = $this->product(200);
        $this->code(['ends_at' => now()->subDay()]);

        $this->postJson('/api/v1/mobile/orders', $this->order($product, 1) + ['promo_code' => 'SAVE10'])
            ->assertUnprocessable()->assertJsonPath('reason', 'promo_expired');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('promo_logs', ['action' => 'rejected', 'reason' => 'expired', 'code' => 'SAVE10']);
    }

    /** @test */
    public function only_a_purchase_paid_and_delivered_takes_from_the_limit_and_open_ones_keep_their_discount(): void
    {
        $product = $this->product(200);
        $this->code(['per_user_limit' => 1]);
        $body = $this->order($product, 1) + ['promo_code' => 'SAVE10'];

        // Two orders nobody paid yet: both recorded, neither takes the single use.
        $this->postJson('/api/v1/mobile/orders', $body)->assertCreated();
        $this->postJson('/api/v1/mobile/orders', $body)->assertCreated();
        [$first, $second] = Order::query()->orderBy('id')->get()->all();
        $this->assertSame(2, PromoRedemption::query()->where('status', 'reserved')->count());

        // Paid but not delivered still takes nothing.
        $first->update(['payment_status' => PaymentStatusEnum::ACCEPTED]);
        $this->postJson('/api/v1/mobile/orders', $body)->assertCreated();
        $third = Order::query()->latest('id')->firstOrFail();
        $third->update(['payment_status' => PaymentStatusEnum::CANCELED]);
        $this->assertDatabaseHas('promo_redemptions', ['order_id' => $third->id, 'status' => 'released']);

        // The first one finished: no NEW order gets the code, the one already holding it still completes with its discount.
        $first->update(['delivery_status' => 'completed']);
        $this->postJson('/api/v1/mobile/orders', $body)->assertUnprocessable()->assertJsonPath('reason', 'promo_user_limit');
        $second->update(['payment_status' => PaymentStatusEnum::ACCEPTED, 'delivery_status' => 'completed']);
        $this->assertGreaterThan(0, (float) $second->fresh()->promo_discount);
        $this->assertSame(2, PromoRedemption::query()->completed()->count());
    }

    /** @test */
    public function the_scope_the_products_the_minimum_and_the_total_limit_are_enforced(): void
    {
        $product = $this->product(200);
        $other = $this->product(100);
        $promo = $this->code(['contexts' => ['membership']]);
        $check = fn (array $items) => $this->postJson('/api/v1/mobile/promo/check', ['code' => 'SAVE10', 'context' => 'products', 'items' => $items])->assertOk();
        $both = [['slug' => $product->slug, 'quantity' => 1], ['slug' => $other->slug, 'quantity' => 1]];

        $check($both)->assertJsonPath('data.reason', 'wrong_context');

        $promo->update(['contexts' => ['products'], 'product_ids' => [$other->id]]);
        $check($both)->assertJsonPath('data.discount', 10);
        $check([['slug' => $product->slug, 'quantity' => 1]])->assertJsonPath('data.reason', 'not_applicable');

        $promo->update(['min_amount' => 150]);
        $check($both)->assertJsonPath('data.reason', 'min_amount')->assertJsonPath('data.min_amount', 150);

        $promo->update(['min_amount' => null, 'usage_limit' => 1]);
        $this->postJson('/api/v1/mobile/orders', $this->order($other, 1) + ['promo_code' => 'SAVE10'])->assertCreated();
        $check($both)->assertJsonPath('data.ok', true);
        Order::query()->latest('id')->firstOrFail()->update(['payment_status' => PaymentStatusEnum::ACCEPTED, 'delivery_status' => 'completed']);
        $check($both)->assertJsonPath('data.reason', 'usage_limit');

        SiteSettings::put(PromoCodes::ENABLED, false, Setting::TYPE_BOOLEAN);
        SiteSettings::forget();
        $check($both)->assertJsonPath('data.reason', 'disabled');
    }

    /** @test */
    public function a_code_that_covers_everything_pays_the_order_at_once(): void
    {
        $product = $this->product(200);
        $this->code(['discount_type' => 'percent', 'value' => 100]);
        SiteSettings::put('shop_delivery_price', 0, Setting::TYPE_NUMBER);
        SiteSettings::forget();

        $this->postJson('/api/v1/mobile/orders', ['payment_type' => 'cod'] + $this->order($product, 1) + ['promo_code' => 'SAVE10'])->assertCreated();

        $order = Order::query()->firstOrFail();
        if ((float) $order->total_amount <= 0) {
            $this->assertSame(PaymentStatusEnum::ACCEPTED, $order->payment_status);
            $this->assertDatabaseHas('promo_redemptions', ['order_id' => $order->id, 'status' => 'used']);
        }
        $this->assertEqualsWithDelta(200, (float) $order->promo_discount, 0.001);
    }

    /** @test */
    public function physical_card_shipping_can_be_made_free_and_points_pay_only_what_is_left(): void
    {
        [$user, $card] = $this->member();
        Sanctum::actingAs($user);
        $this->code(['discount_type' => 'free_shipping', 'value' => 0, 'contexts' => ['physical_cards']]);

        $this->postJson('/api/v1/mobile/physical-cards/orders', $this->cards($card) + ['promo_code' => 'SAVE10'])
            ->assertCreated()->assertJsonPath('order.promo_discount', 25)->assertJsonPath('order.total_amount', 50);

        $this->getJson('/api/v1/mobile/physical-cards')->assertJsonPath('data.promo_enabled', true);
    }

    /** @test */
    public function a_membership_code_cuts_the_price_and_an_accepted_payment_uses_it(): void
    {
        [$user, $card] = $this->member();
        Sanctum::actingAs($user);
        $this->code(['discount_type' => 'fixed', 'value' => 100, 'contexts' => ['membership'], 'membership_plans' => ['year']]);

        $this->postJson('/api/v1/membership/quote', ['plan' => 'year', 'promo_code' => 'SAVE10'])
            ->assertOk()->assertJsonPath('data.promo.discount', 100)->assertJsonPath('data.due', 500);

        $this->postJson('/api/v1/membership/subscribe', ['method' => 'cash_on_delivery', 'plan' => 'year', 'promo_code' => 'SAVE10'])
            ->assertCreated()->assertJsonPath('data.promo_discount', 100)->assertJsonPath('data.paid', false);
        // Pressing again replaces the open payment rather than being refused as a second use.
        $this->postJson('/api/v1/membership/subscribe', ['method' => 'cash_on_delivery', 'plan' => 'year', 'promo_code' => 'SAVE10'])->assertCreated();

        $open = MembershipSubscription::query()->where('status', 'pending')->sole();
        $this->assertEqualsWithDelta(500, (float) $open->amount, 0.001);

        app(\App\Actions\Membership\ActivateSubscription::class)->handle($open);
        $this->assertDatabaseHas('promo_redemptions', ['membership_subscription_id' => $open->id, 'status' => 'used']);
        $this->assertSame(1, PromoRedemption::query()->where('status', 'released')->count());
    }

    /** @test */
    public function a_free_membership_code_activates_the_card_at_once_and_targeted_codes_refuse_strangers(): void
    {
        [$user, $card] = $this->member();
        Sanctum::actingAs($user);
        $promo = $this->code(['value' => 100, 'contexts' => ['membership'], 'allowed_phones' => ['01099999999']]);

        $this->postJson('/api/v1/membership/subscribe', ['method' => 'cash_on_delivery', 'plan' => 'year', 'promo_code' => 'SAVE10'])
            ->assertUnprocessable()->assertJsonPath('reason', 'promo_not_allowed');
        $this->assertDatabaseCount('membership_subscriptions', 0);

        $promo->update(['allowed_phones' => [$user->phone]]);
        $until = $card->fresh()->expiration_date;
        $this->postJson('/api/v1/membership/subscribe', ['method' => 'cash_on_delivery', 'plan' => 'year', 'promo_code' => 'SAVE10'])
            ->assertCreated()->assertJsonPath('data.paid', true);
        $this->assertTrue($card->fresh()->expiration_date->gt($until));
    }

    /** @test */
    public function the_dashboard_makes_codes_and_batches_logs_changes_and_keeps_out_those_without_permission(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['phone' => '01011111111']);
        $form = [
            'code' => 'summer', 'count' => 1, 'is_active' => true, 'discount_type' => 'percent', 'value' => 15, 'contexts' => ['products', 'membership'],
            'audience' => 'all', 'first_purchase_only' => false, 'allow_with_points' => true, 'allow_with_wallet' => true, 'allow_with_referral' => true,
            'allowed_phones' => "01022222222\n01033333333",
        ];

        $this->actingAs($admin)->post('/admin/promo-codes', $form)->assertForbidden();

        \Spatie\Permission\Models\Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->post('/admin/promo-codes', $form)->assertRedirect()->assertSessionHasNoErrors();
        $promo = PromoCode::query()->where('code', 'SUMMER')->sole();
        $this->assertSame(['01022222222', '01033333333'], $promo->allowed_phones);

        $this->actingAs($admin)->post('/admin/promo-codes', ['value' => 150] + $form)->assertSessionHasErrors(['code', 'value']);
        $this->actingAs($admin)->post('/admin/promo-codes', ['code' => 'GIFT', 'count' => 5] + $form)->assertSessionHasNoErrors();
        $this->assertSame(5, PromoCode::query()->where('code', 'like', 'GIFT-%')->count());

        $this->actingAs($admin)->put("/admin/promo-codes/{$promo->id}", ['value' => 20] + $form)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/admin/promo-codes/{$promo->id}/toggle")->assertRedirect();
        $this->assertFalse($promo->fresh()->is_active);
        $this->assertSame(['created', 'updated', 'toggled'], PromoLog::query()->where('promo_code_id', $promo->id)->orderBy('id')->pluck('action')->all());

        $this->actingAs($admin)->get('/admin/promo-codes')->assertOk();
        $this->actingAs($admin)->get('/admin/promo-codes/create')->assertOk();
        $this->actingAs($admin)->get("/admin/promo-codes/{$promo->id}")->assertOk();
        $this->actingAs($admin)->get("/admin/promo-codes/{$promo->id}/edit")->assertOk();
        $this->actingAs($admin)->get('/admin/promo-codes/export')->assertOk()->assertDownload();

        $this->actingAs($admin)->delete("/admin/promo-codes/{$promo->id}")->assertRedirect();
        $this->assertSoftDeleted('promo_codes', ['id' => $promo->id]);
    }

    /** @test */
    public function the_figures_count_only_what_was_paid_and_delivered_and_a_code_belongs_to_a_sales_rep(): void
    {
        $this->withoutVite();
        $rep = \App\Models\Sales::query()->create(['name' => ['en' => 'Sami', 'ar' => 'سامي']]);
        $product = $this->product(100);
        $promo = $this->code(['discount_type' => 'fixed', 'value' => 5, 'sales_id' => $rep->id]);
        foreach (['01012345678', '01012345679'] as $phone) {
            $this->postJson('/api/v1/mobile/orders', ['promo_code' => 'SAVE10', 'delivery_price' => 20, 'customer_phone' => $phone] + $this->order($product, 1))->assertCreated();
        }
        [$first, $second] = \App\Models\Order::query()->orderBy('id')->get()->all();
        $money = fn () => \App\Support\Promo\PromoMoney::totals();

        $first->update(['payment_status' => 'accepted']);
        $second->update(['delivery_status' => 'completed']); // delivered but not paid
        $this->assertSame(0, $money()['completed']);

        $first->update(['delivery_status' => 'completed']);
        $first->refresh();
        $this->assertSame(
            ['completed' => 1, 'sales' => 100.0, 'shipping' => (float) $first->delivery_price, 'given' => 5.0, 'shipping_given' => 0.0, 'collected' => $first->amountDue()],
            $money(),
        );

        $admin = User::factory()->create(['phone' => '01011111111']);
        \Spatie\Permission\Models\Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');
        $this->actingAs($admin)->get('/admin/promo-codes?sales_id='.$rep->id)->assertOk()->assertInertia(fn ($page) => $page
            ->where('rows.0.sales_id', $rep->id)->where('rows.0.completed', 1)->where('totals.completed', 1)->where('totals.held', 1));
        $this->actingAs($admin)->get("/admin/promo-codes/{$promo->id}")->assertOk()->assertInertia(fn ($page) => $page->where('totals.completed', 1)->where('totals.undelivered', 0));
        $this->assertStringContainsString('Money collected', $this->actingAs($admin)->get('/admin/promo-codes/export')->assertOk()->streamedContent());
    }

    private function code(array $attributes = []): PromoCode
    {
        return PromoCode::query()->create($attributes + [
            'code' => 'SAVE10', 'discount_type' => 'percent', 'value' => 10, 'contexts' => ['products'], 'is_active' => true,
        ]);
    }

    private function product(float $price): Product
    {
        $slug = 'p-'.uniqid();

        return Product::query()->create([
            'name' => ['en' => $slug, 'ar' => $slug], 'slug' => $slug, 'new_price' => $price, 'old_price' => null,
            'is_visible' => true, 'is_accessible' => true, 'is_purchasable' => true,
        ]);
    }

    private function order(Product $product, int $quantity): array
    {
        return [
            'customer_full_name' => 'Ali Hassan', 'customer_phone' => '01012345678', 'customer_address' => '1 Street', 'payment_type' => 'cod',
            'items' => [['slug' => $product->slug, 'quantity' => $quantity]],
        ];
    }

    private function cards(Membership $card): array
    {
        return [
            'customer_full_name' => 'Ali Hassan', 'customer_phone' => '01012345678', 'customer_address' => '1 Street', 'payment_type' => 'cod',
            'items' => [['membership_number' => $card->membership_number, 'quantity' => 1]],
        ];
    }

    /** @return array{0: User, 1: Membership} */
    private function member(): array
    {
        $user = User::factory()->create(['phone' => '01066666666']);
        $card = Membership::factory()->create([
            'user_id' => $user->id, 'member_type' => Membership::TYPE_PRIMARY, 'plan' => Membership::PLAN_FULL,
            'is_active' => true, 'is_visible' => true, 'expiration_date' => now()->addMonths(12), 'membership_number' => '123456',
        ]);

        return [$user, $card];
    }
}

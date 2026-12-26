<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** An order code is not enough to act on somebody's account order. */
class OrderOwnerAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // These cover ordering itself, as old app builds call it; GuestOrderAccessTest covers the phone rule.
        config(['privacy.guest_orders_need_phone' => false]);
    }

    private function order(?User $owner, array $extra = []): Order
    {
        return Order::create($extra + [
            'order_code' => 'DL-'.strtoupper(\Illuminate\Support\Str::random(8)), 'user_id' => $owner?->id,
            'total_paid' => 0, 'total_amount' => 100, 'total_amount_before_discount' => 100,
            'customer_full_name' => 'Test', 'customer_phone' => '01000000000', 'customer_address' => 'x',
            'payment_status' => \App\Enums\Order\PaymentStatusEnum::PENDING, 'delivery_status' => \App\Enums\Order\DeliveryStatusEnum::PENDING,
            'order_status' => \App\Enums\Order\OrderStatusEnum::SUCCESS, 'payment_type' => \App\Enums\Order\PaymentTypeEnum::COD, 'source' => Order::SOURCE_STOREFRONT,
        ]);
    }

    #[Test]
    public function an_account_order_answers_only_its_owner(): void
    {
        $owner = User::factory()->create();
        $code = $this->order($owner)->order_code;

        $this->getJson("/api/v1/mobile/orders/$code")->assertNotFound();
        $this->postJson("/api/v1/mobile/orders/$code/pay")->assertNotFound();
        $this->postJson("/api/v1/mobile/orders/$code/hide", ['confirm' => true])->assertNotFound();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/mobile/orders/$code")->assertNotFound();

        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/mobile/orders/$code")->assertOk();
    }

    #[Test]
    public function guest_and_icafe_orders_still_open_by_code(): void
    {
        config(['services.partner_api.key' => 'k']);

        $this->getJson('/api/v1/mobile/orders/'.$this->order(null)->order_code)->assertOk();

        $icafe = $this->order(User::factory()->create(), ['source' => Order::SOURCE_ICAFE])->order_code;
        $this->getJson("/api/v1/partner/orders/$icafe", ['X-Api-Key' => 'k'])->assertOk();
        $this->getJson("/api/v1/mobile/orders/$icafe")->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\Order\Actions\BulkStatus\BulkUpdateOrderStatusAction;
use App\Enums\Order\OrderStatusEnum;
use App\Models\Order;
use App\Support\PhysicalCard;
use App\Support\RelativeFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/** A relative-fee order has no delivery and no manual approval: the admin lists show it as its own kind and bulk status never moves it. */
class AdminRelativeFeeOrderKindTest extends TestCase
{
    use RefreshDatabase;

    private function order(?string $source): Order
    {
        $order = new Order();
        $order->forceFill([
            'order_code' => 'DL-'.strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'source' => $source,
            'order_status' => OrderStatusEnum::PENDING->value,
            'payment_status' => 'pending',
            'delivery_status' => 'pending',
            'payment_type' => 'cod', 'total_paid' => 0, 'total_amount' => 0,
            'customer_full_name' => 'T', 'customer_phone' => '01012345678', 'customer_address' => 'x',
        ])->save();

        return $order;
    }

    /** @test */
    public function bulk_status_skips_relative_fee_orders(): void
    {
        $relative = $this->order(RelativeFee::SOURCE);
        $card = $this->order(PhysicalCard::SOURCE);

        $result = app(BulkUpdateOrderStatusAction::class)->execute([$relative->id, $card->id], OrderStatusEnum::SUCCESS, Request::create('/'));

        $this->assertSame(1, $result['changed']);
        $this->assertSame(OrderStatusEnum::PENDING, $relative->fresh()->order_status);
        $this->assertSame(OrderStatusEnum::SUCCESS, $card->fresh()->order_status);
    }
}

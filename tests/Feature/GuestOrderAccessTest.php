<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** A guest's order needs the code and the whole phone; its invoice needs a link the system handed out. */
class GuestOrderAccessTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $phone): Order
    {
        return Order::create([
            'order_code' => 'DL-'.strtoupper(\Illuminate\Support\Str::random(8)), 'user_id' => null,
            'total_paid' => 0, 'total_amount' => 100, 'total_amount_before_discount' => 100,
            'customer_full_name' => 'Test', 'customer_phone' => $phone, 'customer_address' => 'x',
            'payment_status' => \App\Enums\Order\PaymentStatusEnum::PENDING, 'delivery_status' => \App\Enums\Order\DeliveryStatusEnum::PENDING,
            'order_status' => \App\Enums\Order\OrderStatusEnum::SUCCESS, 'payment_type' => \App\Enums\Order\PaymentTypeEnum::COD, 'source' => Order::SOURCE_STOREFRONT,
        ]);
    }

    /** @test */
    public function the_code_alone_opens_nothing(): void
    {
        $order = $this->order('01012345678');
        $url = '/api/v1/mobile/orders/'.$order->order_code;

        $this->getJson($url)->assertNotFound();
        $this->getJson($url, ['X-Order-Phone' => '01099999999'])->assertNotFound();
        $this->getJson($url, ['X-Order-Phone' => '5678'])->assertNotFound();
        $this->getJson($url, ['X-Order-Phone' => '+20 101 234 5678'])->assertOk();

        foreach (range(1, 10) as $i) {
            $this->getJson($url, ['X-Order-Phone' => '01000000000']);
        }
        $this->getJson($url, ['X-Order-Phone' => '01012345678'])->assertNotFound();
    }

    /** @test */
    public function the_invoice_needs_a_signed_link(): void
    {
        $order = $this->order('01012345678');

        $this->get('/invoice/'.$order->order_code)->assertNotFound();
        $this->get(URL::signedRoute('invoice.show', ['orderCode' => $order->order_code]).'&lang=en')->assertOk();
    }
}

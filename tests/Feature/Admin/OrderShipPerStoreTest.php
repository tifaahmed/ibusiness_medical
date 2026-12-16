<?php

namespace Tests\Feature\Admin;

use App\Enums\Order\DeliveryStatusEnum;
use App\Enums\Order\OrderStatusEnum;
use App\Enums\Order\PaymentStatusEnum;
use App\Enums\Order\PaymentTypeEnum;
use App\Enums\User\UserRoleEnum;
use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\OrderPart;
use App\Models\Store;
use App\Models\User;
use App\Support\OrderParts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * ABS shipping per store: each store's parcel is collected from the store's own warehouse (stores.abs_location_id; no warehouse,
 * no delivery), carries only that store's lines and gets its own AWB.
 * Everything is behind Http::fake(): nothing here may reach the real courier.
 */
class OrderShipPerStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.abs.key' => 'test-key',
            'services.abs.base_url' => 'https://core.absegy.com',
            'services.abs.location_id' => 7,
            'services.abs.sub_account' => null,
            'services.abs.product_id' => null,
        ]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $role = Role::findOrCreate(UserRoleEnum::ADMIN.'-ship-store', 'web');
        $role->givePermissionTo(Permission::findOrCreate('manage orders', 'web'));
        $user->assignRole($role);

        return $user;
    }

    private function store(string $slug, ?int $locationId, ?string $label = null): Store
    {
        return Store::create([
            'title' => ['ar' => "متجر {$slug}", 'en' => "Store {$slug}"],
            'slug' => $slug,
            'abs_location_id' => $locationId,
            'abs_location_label' => $label,
        ]);
    }

    /** One order, one line per store, with its parts built the way production builds them. */
    private function order(array $stores, string $code = 'DL-PERSTORE'): Order
    {
        $order = Order::create([
            'order_code' => $code, 'total_paid' => 0, 'total_amount' => 300, 'total_amount_before_discount' => 300,
            'customer_full_name' => 'أحمد', 'customer_phone' => '01070274943', 'customer_address' => 'عنوان',
            'customer_governorate' => 'الجيزة', 'customer_city' => 'الدقي',
            'payment_status' => PaymentStatusEnum::PENDING, 'delivery_status' => DeliveryStatusEnum::PENDING,
            'order_status' => OrderStatusEnum::SUCCESS, 'payment_type' => PaymentTypeEnum::COD, 'source' => Order::SOURCE_STOREFRONT,
        ]);

        foreach ($stores as $i => $store) {
            $order->products()->create([
                'product_id' => null, 'store_id' => $store->id, 'store_name' => $store->getTranslations('title'),
                'name' => ['ar' => "منتج {$store->slug}", 'en' => "Item {$store->slug}"], 'slug' => "item-{$store->slug}",
                'quantity' => $i + 1, 'old_price' => 100, 'new_price' => 100, 'line_total' => 100 * ($i + 1), 'cost_price' => 50, 'profit_price' => 50,
            ]);
        }
        OrderParts::sync($order);

        return $order->refresh();
    }

    private function fakeAbs(): void
    {
        Http::fake([
            '*/create-shipment' => Http::sequence()
                ->push(['success' => true, 'data' => 'AWB-A'], 201)
                ->push(['success' => true, 'data' => 'AWB-B'], 201),
            '*/shared/dropdown/pickup-locations*' => Http::response(['success' => true, 'data' => [
                ['locationId' => 55, 'locationName' => 'مخزن', 'streetName' => 'شارع', 'buildingNumber' => '4', 'cityName' => 'الدقي', 'governorateName' => 'الجيزة'],
            ]]),
        ]);
    }

    public function test_a_single_store_order_is_collected_from_the_stores_own_warehouse(): void
    {
        $this->fakeAbs();
        $order = $this->order([$this->store('a', 901, 'مخزن أ')]);

        $this->actingAs($this->admin())
            ->post(route('admin.order.ship', $order->order_code), ['governorate_id' => 2, 'city_id' => 11])
            ->assertSessionHas('success');

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/create-shipment') && $r['locationId'] === 901 && $r['shipment']['ref'] === 'DL-PERSTORE');
        $this->assertSame('AWB-A', $order->refresh()->abs_awb);
        /* The store's own dashboard shows the same waybill. */
        $this->assertSame('AWB-A', OrderPart::where('order_id', $order->id)->first()->abs_awb);
    }

    public function test_a_store_with_no_warehouse_is_never_shipped_even_with_an_env_location(): void
    {
        $this->fakeAbs();
        $order = $this->order([$this->store('a', null)]);
        $admin = $this->admin();

        $this->actingAs($admin)->getJson(route('admin.order.ship.preview', $order->order_code))->assertStatus(422);
        $this->actingAs($admin)
            ->post(route('admin.order.ship', $order->order_code), ['governorate_id' => 2, 'city_id' => 11])
            ->assertSessionHasErrors('ship');

        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/create-shipment'));
        $this->assertNull($order->refresh()->abs_awb);
    }

    public function test_an_order_without_store_products_is_not_shipped(): void
    {
        $this->fakeAbs();
        $order = $this->order([]);

        $this->actingAs($this->admin())
            ->post(route('admin.order.ship', $order->order_code), ['governorate_id' => 2, 'city_id' => 11])
            ->assertSessionHasErrors('ship');

        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/create-shipment'));
    }

    public function test_a_store_with_no_warehouse_cannot_ask_for_a_courier(): void
    {
        $a = $this->store('a', null);
        $order = $this->order([$a]);
        $owner = User::factory()->create();
        $a->merchantUsers()->attach($owner->id, ['role' => 'owner', 'status' => 'active']);
        Sanctum::actingAs($owner);

        $this->postJson("/api/merchant/v1/stores/{$a->id}/orders/{$order->id}/request-courier")
            ->assertStatus(422)->assertJsonValidationErrors('courier');

        $this->assertNull(OrderPart::where('order_id', $order->id)->value('courier_requested_at'));
    }

    public function test_a_two_store_order_is_booked_one_parcel_per_store_from_each_warehouse(): void
    {
        $this->fakeAbs();
        $a = $this->store('a', 901);
        $b = $this->store('b', 902);
        $order = $this->order([$a, $b]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.order.ship', $order->order_code), ['store_id' => $a->id, 'governorate_id' => 2, 'city_id' => 11])
            ->assertSessionHas('success');

        Http::assertSent(function ($r) use ($a) {
            return str_ends_with($r->url(), '/create-shipment')
                && $r['locationId'] === 901
                && $r['shipment']['ref'] === 'DL-PERSTORE-'.$a->id
                && $r['shipment']['noOfPcs'] === 1
                && $r['shipment']['itemValue'] == 100.0
                && $r['shipment']['contents'] === 'منتج a';
        });

        $partA = OrderPart::where('order_id', $order->id)->where('store_id', $a->id)->first();
        $partB = OrderPart::where('order_id', $order->id)->where('store_id', $b->id)->first();
        $this->assertSame('AWB-A', $partA->abs_awb);
        $this->assertNull($partB->abs_awb, "the other store's parcel is untouched");
        $this->assertNull($order->refresh()->abs_awb, 'a split order has no single waybill');

        /* The same store twice is refused; the other store ships from ITS warehouse. */
        $this->actingAs($admin)
            ->post(route('admin.order.ship', $order->order_code), ['store_id' => $a->id, 'governorate_id' => 2, 'city_id' => 11])
            ->assertSessionHasErrors('ship');

        $this->actingAs($admin)
            ->post(route('admin.order.ship', $order->order_code), ['store_id' => $b->id, 'governorate_id' => 2, 'city_id' => 11]);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/create-shipment') && $r['locationId'] === 902 && $r['shipment']['noOfPcs'] === 2);
        $this->assertSame('AWB-B', $partB->refresh()->abs_awb);
    }

    public function test_a_two_store_order_needs_to_be_told_which_store(): void
    {
        $this->fakeAbs();
        $order = $this->order([$this->store('a', 901), $this->store('b', 902)]);

        $this->actingAs($this->admin())
            ->post(route('admin.order.ship', $order->order_code), ['governorate_id' => 2, 'city_id' => 11])
            ->assertSessionHasErrors('ship');

        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/create-shipment'));
    }

    public function test_cash_on_delivery_is_shared_between_the_parcels_so_they_add_up_to_what_is_owed(): void
    {
        $this->fakeAbs();
        $a = $this->store('a', 901);
        $b = $this->store('b', 902);
        $order = $this->order([$a, $b]); // parts: 100 and 200 of 300 owed

        $payload = app(\App\Services\Abs\AbsShipmentPayload::class);
        $parts = OrderPart::where('order_id', $order->id)->orderBy('store_id')->get();

        $this->assertEquals(100.0, $payload->partCodAmount($order, $parts[0]));
        $this->assertEquals(200.0, $payload->partCodAmount($order, $parts[1]));
    }

    public function test_a_wrong_warehouse_number_is_refused(): void
    {
        $this->fakeAbs();
        $check = fn (int $id, ?int $current = null) => validator(['n' => $id], ['n' => [new \App\Rules\AbsWarehouseExists($current)]])->passes();

        $this->assertTrue($check(55));
        $this->assertFalse($check(56));
        $this->assertTrue($check(56, 56), 'a number already on the store is not re-checked');
    }

    public function test_the_store_form_can_read_the_abs_warehouses(): void
    {
        $this->fakeAbs();
        $user = $this->admin();
        $user->givePermissionTo(Permission::findOrCreate('manage stores', 'web'));

        $this->actingAs($user)->getJson(route('admin.abs.pickup-locations'))
            ->assertOk()
            ->assertJsonPath('options.0.id', 55)
            ->assertJsonPath('options.0.label', 'مخزن — شارع، مبنى 4، الدقي، الجيزة');
    }

    public function test_a_store_asks_for_a_courier_for_its_own_part_only_and_the_admin_is_told(): void
    {
        $a = $this->store('a', 901, 'مخزن أ');
        $b = $this->store('b', 902);
        $order = $this->order([$a, $b]);

        $owner = User::factory()->create();
        $a->merchantUsers()->attach($owner->id, ['role' => 'owner', 'status' => 'active']);
        Sanctum::actingAs($owner);

        $this->postJson("/api/merchant/v1/stores/{$a->id}/orders/{$order->id}/request-courier")
            ->assertOk()
            ->assertJsonPath('data.pickupAddress', 'مخزن أ')
            ->assertJsonStructure(['data' => ['courierRequestedAt']]);

        $this->assertNotNull(OrderPart::where('order_id', $order->id)->where('store_id', $a->id)->value('courier_requested_at'));
        $this->assertNull(OrderPart::where('order_id', $order->id)->where('store_id', $b->id)->value('courier_requested_at'));
        $this->assertDatabaseHas('admin_notifications', ['type' => 'courier_requested']);

        /* The store may read its warehouse, and cannot reach another store's part. */
        $this->getJson('/api/merchant/v1/stores')->assertOk()->assertJsonPath('data.0.warehouse.address', 'مخزن أ')->assertJsonMissingPath('data.0.warehouse.id');
        $this->postJson("/api/merchant/v1/stores/{$b->id}/orders/{$order->id}/request-courier")->assertForbidden();
    }
}

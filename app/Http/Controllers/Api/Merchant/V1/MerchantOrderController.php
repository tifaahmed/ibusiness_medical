<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Enums\Order\DeliveryStatusEnum;
use App\Enums\Order\OrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MerchantOrderController extends Controller
{
    public function index(Request $request, Store $store): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $orders = $this->storeOrdersQuery($store)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('order_code', 'like', "%{$q}%")
                        ->orWhere('customer_full_name', 'like', "%{$q}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%");
                });
            })
            ->when($status && $status !== 'all', fn ($query) => $query->where('order_status', $status))
            ->latest('id')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return response()->json([
            'data' => collect($orders->items())->map(fn (Order $o) => $this->summary($o))->values(),
            'meta' => [
                'currentPage' => $orders->currentPage(),
                'lastPage' => $orders->lastPage(),
                'perPage' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Store $store, Order $order): JsonResponse
    {
        $this->assertStoreOrder($store, $order);
        $order->load(['products' => fn ($q) => $q->where('order_products.store_id', $store->id)]);

        return response()->json(['data' => $this->detail($order)]);
    }

    public function accept(Store $store, Order $order): JsonResponse
    {
        return $this->transition($store, $order, ['order_status' => OrderStatusEnum::PENDING->value], 'merchant_accepted');
    }

    public function reject(Request $request, Store $store, Order $order): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $before = $order->order_status?->value ?? (string) $order->order_status;
        $this->assertStoreOrder($store, $order);

        DB::transaction(function () use ($order, $data, $before, $request) {
            $order->update([
                'order_status' => OrderStatusEnum::FAILED->value,
                'cancel_reason' => $data['reason'] ?? $order->cancel_reason,
            ]);
            $this->log($order, 'order_status', $before, OrderStatusEnum::FAILED->value, $request, 'merchant_rejected');
        });

        return response()->json(['data' => $this->detail($order->fresh(['products']))]);
    }

    public function prepare(Store $store, Order $order): JsonResponse
    {
        // No dedicated "processing" order_status enum in existing system; keep status and mark delivery pending/processing context via log.
        $this->assertStoreOrder($store, $order);
        $this->log($order, 'fulfillment', $order->delivery_status?->value ?? (string) $order->delivery_status, 'processing', request(), 'merchant_preparing');
        return response()->json(['data' => $this->detail($order->fresh(['products']))]);
    }

    public function ship(Request $request, Store $store, Order $order): JsonResponse
    {
        $this->assertStoreOrder($store, $order);
        $data = $request->validate([
            'carrier' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:190'],
            'courier_awb' => ['nullable', 'string', 'max:190'],
        ]);

        $before = $order->delivery_status?->value ?? (string) $order->delivery_status;
        DB::transaction(function () use ($order, $data, $before, $request) {
            $order->update([
                'delivery_status' => DeliveryStatusEnum::SHIPPED->value,
                'courier' => $data['carrier'] ?? $order->courier,
                'courier_awb' => $data['tracking_number'] ?? $data['courier_awb'] ?? $order->courier_awb,
                'courier_shipment_id' => $order->courier_shipment_id,
                'shipped_at' => $order->shipped_at ?? now(),
            ]);
            $this->log($order, 'delivery_status', $before, DeliveryStatusEnum::SHIPPED->value, $request, 'merchant_shipped');
        });

        return response()->json(['data' => $this->detail($order->fresh(['products']))]);
    }

    public function updateStatus(Request $request, Store $store, Order $order): JsonResponse
    {
        $this->assertStoreOrder($store, $order);
        $data = $request->validate([
            'order_status' => ['nullable', Rule::in(OrderStatusEnum::values())],
            'delivery_status' => ['nullable', Rule::in(DeliveryStatusEnum::values())],
        ]);

        DB::transaction(function () use ($order, $data, $request) {
            $beforeOrder = $order->order_status?->value ?? (string) $order->order_status;
            $beforeDelivery = $order->delivery_status?->value ?? (string) $order->delivery_status;
            $updates = [];
            if (! empty($data['order_status'])) $updates['order_status'] = $data['order_status'];
            if (! empty($data['delivery_status'])) $updates['delivery_status'] = $data['delivery_status'];
            if ($updates) $order->update($updates);
            if (array_key_exists('order_status', $updates)) {
                $this->log($order, 'order_status', $beforeOrder, $updates['order_status'], $request, 'merchant_status_update');
            }
            if (array_key_exists('delivery_status', $updates)) {
                $this->log($order, 'delivery_status', $beforeDelivery, $updates['delivery_status'], $request, 'merchant_status_update');
            }
        });

        return response()->json(['data' => $this->detail($order->fresh(['products']))]);
    }

    private function storeOrdersQuery(Store $store)
    {
        return Order::query()->whereHas('products', fn ($q) => $q->where('order_products.store_id', $store->id));
    }

    private function assertStoreOrder(Store $store, Order $order): void
    {
        $belongs = Order::query()
            ->whereKey($order->id)
            ->whereHas('products', fn ($q) => $q->where('order_products.store_id', $store->id))
            ->exists();
        abort_unless($belongs, 404);
    }

    private function transition(Store $store, Order $order, array $updates, string $action): JsonResponse
    {
        $this->assertStoreOrder($store, $order);
        DB::transaction(function () use ($order, $updates, $action) {
            $before = $order->order_status?->value ?? (string) $order->order_status;
            $order->update($updates);
            if (isset($updates['order_status'])) {
                $this->log($order, 'order_status', $before, $updates['order_status'], request(), $action);
            }
        });
        return response()->json(['data' => $this->detail($order->fresh(['products']))]);
    }

    private function log(Order $order, string $field, $old, $new, Request $request, string $action): void
    {
        if ((string) $old === (string) $new) return;
        OrderLog::query()->create([
            'order_id' => $order->id,
            'user_id' => Auth::id(),
            'action' => $action,
            'field' => $field,
            'old_value' => is_scalar($old) || $old === null ? ($old === null ? null : (string) $old) : json_encode($old),
            'new_value' => is_scalar($new) || $new === null ? ($new === null ? null : (string) $new) : json_encode($new),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
        ]);
    }

    private function summary(Order $o): array
    {
        return [
            'id' => $o->id,
            'code' => $o->order_code,
            'customerName' => $o->customer_full_name,
            'customerPhone' => $o->customer_phone,
            'total' => (float) $o->total_amount,
            'paymentStatus' => $o->payment_status?->value ?? $o->payment_status,
            'deliveryStatus' => $o->delivery_status?->value ?? $o->delivery_status,
            'status' => $o->order_status?->value ?? $o->order_status,
            'createdAt' => optional($o->created_at)->toISOString(),
        ];
    }

    private function detail(Order $o): array
    {
        return $this->summary($o) + [
            'address' => $o->customer_address,
            'notes' => $o->notes,
            'items' => $o->products->map(fn ($p) => [
                'id' => $p->id,
                'productId' => $p->product_id,
                'name' => $p->name,
                'quantity' => (int) $p->quantity,
                'price' => (float) ($p->new_price ?? 0),
                'total' => (float) ($p->line_total ?? 0),
                'image' => $p->image,
            ])->values(),
        ];
    }
}

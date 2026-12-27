<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Enums\Order\DeliveryStatusEnum;
use App\Enums\Order\OrderStatusEnum;
use App\Enums\Order\PaymentStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderPart;
use App\Models\Store;
use App\Support\OrderParts;
use App\Support\PromoCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A merchant sees and moves ONLY the part of an order that belongs to their store (`order_parts`) — its delivery and payment, and only after the ADMIN has approved the order (approval/rejection is the admin's alone).
 * The overall order state is derived from the parts by App\Support\OrderParts — never written here directly.
 * Nothing about other stores' lines, amounts or statuses is ever returned.
 */
class MerchantOrderController extends Controller
{
    public const COLORS = ['red', 'orange', 'yellow', 'green', 'blue', 'purple', 'gray'];

    public function index(Request $request, Store $store): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $parts = OrderPart::query()
            ->where('store_id', $store->id)->where('items_count', '>', 0)
            ->whereHas('order')
            ->with('order')
            ->when($q !== '', fn ($query) => $query->whereHas('order', fn ($o) => $o->where(fn ($i) => $i
                ->where('order_code', 'like', "%{$q}%")->orWhere('customer_full_name', 'like', "%{$q}%")->orWhere('customer_phone', 'like', "%{$q}%"))))
            ->when($status && $status !== 'all' && in_array($status, OrderStatusEnum::values(), true), fn ($query) => $query->where('order_status', $status))
            // Hidden orders stay out of the list unless asked for (`hidden=1` shows only them); nothing is deleted.
            ->when($request->boolean('hidden'), fn ($query) => $query->whereNotNull('hidden_at'), fn ($query) => $query->whereNull('hidden_at'))
            ->when(in_array($request->query('color'), self::COLORS, true), fn ($query) => $query->where('row_color', $request->query('color')))
            ->latest('order_id')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return response()->json([
            'data' => collect($parts->items())->map(fn (OrderPart $p) => $this->summary($p))->values(),
            'meta' => [
                'currentPage' => $parts->currentPage(),
                'lastPage' => $parts->lastPage(),
                'perPage' => $parts->perPage(),
                'total' => $parts->total(),
            ],
        ]);
    }

    public function show(Store $store, Order $order): JsonResponse
    {
        return response()->json(['data' => $this->detail($this->part($store, $order))]);
    }

    /** Printable data. `receipt` is deliberately limited (small slip handed over the counter); `a4` is the full document. */
    public function print(Request $request, Store $store, Order $order): JsonResponse
    {
        $part = $this->part($store, $order);
        $format = $request->query('format') === 'receipt' ? 'receipt' : 'a4';
        $d = $this->detail($part);
        $o = $part->order;

        $base = [
            'format' => $format,
            'code' => $d['code'],
            'createdAt' => $d['createdAt'],
            'storeName' => $part->storeLabel(),
            'items' => collect($d['items'])->map(fn ($i) => ['name' => $i['name'], 'quantity' => $i['quantity'], 'price' => $i['price'], 'total' => $i['total']])->values(),
            'total' => $d['total'],
            'couponCode' => $d['couponCode'],
            'couponDiscount' => $d['couponDiscount'],
            'netTotal' => $d['netTotal'],
            'paymentType' => $d['paymentType'],
            'paymentStatus' => $d['paymentStatus'],
            'currency' => 'EGP',
        ];

        if ($format === 'receipt') {
            return response()->json(['data' => $base + [
                'customerFirstName' => explode(' ', trim((string) $o->customer_full_name))[0] ?? '',
                'area' => trim(implode(' - ', array_filter([$o->customer_city, $o->customer_governorate]))),
            ]]);
        }

        return response()->json(['data' => $base + [
            'customerName' => $d['customerName'],
            'customerPhone' => $d['customerPhone'],
            'address' => $d['address'],
            'notes' => $d['notes'],
            'deliveryStatus' => $d['deliveryStatus'],
            'status' => $d['status'],
            'courier' => $d['courier'],
            'trackingNumber' => $d['trackingNumber'],
            'sharedWithOthers' => $d['sharedWithOthers'],
        ]]);
    }

    /** The store's own marks on its part of an order: hide it from the list and/or colour its row. Never touches the order itself. */
    public function mark(Request $request, Store $store, Order $order): JsonResponse
    {
        $data = $request->validate([
            'hidden' => ['sometimes', 'boolean'],
            'color' => ['sometimes', 'nullable', Rule::in(self::COLORS)],
        ]);
        $part = $this->part($store, $order);
        $updates = [];
        if (array_key_exists('hidden', $data)) {
            $updates['hidden_at'] = $data['hidden'] ? ($part->hidden_at ?? now()) : null;
        }
        if (array_key_exists('color', $data)) {
            $updates['row_color'] = $data['color'];
        }
        $part->update($updates);

        return response()->json(['data' => $this->summary($part->fresh(['order']))]);
    }

    /** The store accepts its own part of the order (only while it is still waiting). */
    public function accept(Request $request, Store $store, Order $order): JsonResponse
    {
        return $this->change($request, $store, $order, ['order_status' => OrderStatusEnum::SUCCESS->value], 'merchant_accepted');
    }

    /** The store rejects its own part, with a reason. Money already paid for it goes back only through a refund request the administration decides. */
    public function reject(Request $request, Store $store, Order $order): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);

        return $this->change($request, $store, $order, ['order_status' => OrderStatusEnum::FAILED->value, 'cancel_reason' => $data['reason']], 'merchant_rejected');
    }

    public function prepare(Request $request, Store $store, Order $order): JsonResponse
    {
        return $this->change($request, $store, $order, ['delivery_status' => DeliveryStatusEnum::PROCESSING->value], 'merchant_preparing');
    }

    public function ship(Request $request, Store $store, Order $order): JsonResponse
    {
        $data = $request->validate([
            'carrier' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:190'],
        ]);

        return $this->change($request, $store, $order, [
            'delivery_status' => DeliveryStatusEnum::ON_DELIVERY->value,
            'courier' => $data['carrier'] ?? null,
            'tracking_number' => $data['tracking_number'] ?? null,
            'shipped_at' => now(),
        ], 'merchant_shipped');
    }

    /**
     * The store asks for a courier to collect ITS parcel from its warehouse. It books nothing: the administration is
     * told and confirms the shipment (destination and cash) in ABS; the store then sees the waybill here.
     */
    public function requestCourier(Request $request, Store $store, Order $order): JsonResponse
    {
        $part = $this->part($store, $order);

        if (filled($part->abs_awb)) {
            throw ValidationException::withMessages(['courier' => 'A courier is already booked for this part (waybill '.$part->abs_awb.').']);
        }
        if ($part->order_status !== OrderStatusEnum::SUCCESS->value) {
            throw ValidationException::withMessages(['courier' => $part->order_status === OrderStatusEnum::FAILED->value ? 'This part was rejected.' : 'Accept this part of the order first.']);
        }
        if (blank($store->abs_location_id)) {
            throw ValidationException::withMessages(['courier' => 'Your store has no warehouse on file yet, so delivery is not available. Contact the administration.']);
        }
        if ($part->courier_requested_at) {
            return response()->json(['data' => $this->detail($part)]);
        }

        try {
            DB::transaction(function () use ($part, $order, $store, $request) {
                $part->update(['courier_requested_at' => now()]);
                OrderLog::record($order->id, Auth::id(), OrderLog::ACTION_UPDATED, ['courier_requested_at' => null], [
                    'courier_requested_at' => now()->toDateTimeString(), 'store_id' => $store->id, 'part' => true, 'action' => 'merchant_courier_requested',
                ], $request);
            });
            \App\Models\AdminNotification::forCourierRequested($order, $part);
        } catch (\Throwable $e) {
            Log::error('merchant.courier_request_failed', ['order_id' => $order->id, 'store_id' => $store->id, 'error' => $e->getMessage()]);
            throw $e;
        }

        return response()->json(['data' => $this->detail($part->fresh(['order']))]);
    }

    public function updateStatus(Request $request, Store $store, Order $order): JsonResponse
    {
        $data = $request->validate([
            'delivery_status' => ['nullable', Rule::in(DeliveryStatusEnum::values())],
            'payment_status' => ['nullable', Rule::in([PaymentStatusEnum::PENDING->value, PaymentStatusEnum::ACCEPTED->value, PaymentStatusEnum::REJECTED->value, PaymentStatusEnum::CANCELED->value])],
        ]);

        return $this->change($request, $store, $order, array_filter($data, fn ($v) => $v !== null), 'merchant_status_update');
    }

    /** Apply a change to THIS store's part only, log it, then let the order's overall state follow the parts. */
    private function change(Request $request, Store $store, Order $order, array $updates, string $action): JsonResponse
    {
        $part = $this->part($store, $order);
        $parent = $part->order;

        if (isset($updates['payment_status']) && $parent->payment_type?->value === 'paymob') {
            throw ValidationException::withMessages(['payment_status' => 'This order is paid online through the platform; its payment status is not changed by the store.']);
        }
        // The store decides its own part once (accept / reject); delivery and payment are worked only on an accepted part.
        $deciding = isset($updates['order_status']);
        if ($deciding && $part->order_status !== OrderStatusEnum::PENDING->value) {
            throw ValidationException::withMessages(['order_status' => 'This part was already decided.']);
        }
        if (! $deciding && $part->order_status !== OrderStatusEnum::SUCCESS->value) {
            throw ValidationException::withMessages(['order_status' => $part->order_status === OrderStatusEnum::FAILED->value
                ? 'This part was rejected.'
                : 'Accept this part of the order first.']);
        }

        try {
            DB::transaction(function () use ($part, $updates, $action, $request, $store) {
                $locked = OrderPart::query()->lockForUpdate()->findOrFail($part->id);
                $old = [];
                $new = [];
                foreach ($updates as $field => $value) {
                    $current = $locked->{$field} instanceof \DateTimeInterface ? $locked->{$field}->toISOString() : $locked->{$field};
                    $newCmp = $value instanceof \DateTimeInterface ? $value->toISOString() : $value;
                    if ((string) $current !== (string) $newCmp) {
                        $old[$field] = $current;
                        $new[$field] = $newCmp;
                    }
                }
                if ($new === []) {
                    return;
                }
                $locked->update($updates);

                $meta = ['store_id' => $store->id, 'part' => true, 'action' => $action];
                foreach (['order_status' => OrderLog::ACTION_ORDER_STATUS_CHANGED, 'delivery_status' => OrderLog::ACTION_DELIVERY_STATUS_CHANGED, 'payment_status' => OrderLog::ACTION_PAYMENT_STATUS_CHANGED] as $field => $logAction) {
                    if (isset($new[$field])) {
                        OrderLog::record($locked->order_id, Auth::id(), $logAction, [$field => $old[$field]], [$field => $new[$field]] + $meta, $request);
                    }
                }
                OrderParts::recompute($locked->order, Auth::id(), $request, ['store_id' => $store->id]);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('merchant.order_part_change_failed', ['order_id' => $order->id, 'store_id' => $store->id, 'error' => $e->getMessage()]);
            throw $e;
        }

        return response()->json(['data' => $this->detail($part->fresh(['order']))]);
    }

    private function part(Store $store, Order $order): OrderPart
    {
        return OrderPart::query()->where('order_id', $order->id)->where('store_id', $store->id)->where('items_count', '>', 0)->with('order')->firstOr(fn () => abort(404));
    }

    private function summary(OrderPart $p): array
    {
        $o = $p->order;
        $discount = min((float) $p->subtotal, PromoCodes::storeDiscount($o, (int) $p->store_id));

        return [
            'id' => $o->id,
            'code' => $o->order_code,
            'customerName' => $o->customer_full_name,
            'customerPhone' => $o->customer_phone,
            // This store's part only — never the order's grand total, which includes other stores.
            'total' => (float) $p->subtotal,
            // What the store's own coupon took off this part, and what is left of its goods.
            'couponCode' => $discount > 0 ? $o->promo_code : null,
            'couponDiscount' => $discount,
            'netTotal' => round((float) $p->subtotal - $discount, 2),
            'itemsCount' => (int) $p->items_count,
            'paymentStatus' => $p->payment_status,
            'deliveryStatus' => $p->delivery_status,
            'status' => $p->order_status,
            'hidden' => $p->hidden_at !== null,
            'courierRequestedAt' => optional($p->courier_requested_at)->toISOString(),
            'absAwb' => $p->abs_awb,
            'color' => $p->row_color,
            'paymentType' => $o->payment_type?->value ?? $o->payment_type,
            'sharedWithOthers' => OrderPart::query()->where('order_id', $o->id)->where('store_id', '!=', $p->store_id)->where('items_count', '>', 0)->exists(),
            'createdAt' => optional($o->created_at)->toISOString(),
        ];
    }

    private function detail(OrderPart $p): array
    {
        $o = $p->order;
        // `customer_address` already holds the full address as typed; compose from the parts only when it is empty.
        $address = trim((string) $o->customer_address) !== '' ? trim((string) $o->customer_address) : trim(implode('، ', array_filter([$o->customer_street, $o->customer_building_number ? 'مبنى '.$o->customer_building_number : null, $o->customer_floor_number ? 'دور '.$o->customer_floor_number : null, $o->customer_apartment_number ? 'شقة '.$o->customer_apartment_number : null, $o->customer_special_mark, $o->customer_city, $o->customer_governorate])));

        return $this->summary($p) + [
            'address' => $address,
            'notes' => $o->notes,
            'courier' => $p->courier,
            'trackingNumber' => $p->tracking_number,
            'shippedAt' => optional($p->shipped_at)->toISOString(),
            // Where the courier collects this store's parcel (read-only for the store).
            'pickupAddress' => $p->store?->abs_location_label,
            'cancelReason' => $p->cancel_reason,
            'canChangePayment' => ($o->payment_type?->value ?? $o->payment_type) !== 'paymob',
            'items' => $p->lineItems()->map(fn ($l) => [
                'id' => $l->id,
                'productId' => $l->product_id,
                'name' => ($t = $l->getTranslations('name')) ? ($t['ar'] ?? $t['en'] ?? (string) reset($t)) : '',
                'nameTranslations' => $l->getTranslations('name'),
                'quantity' => (int) $l->quantity,
                'price' => (float) ($l->new_price ?? 0),
                'total' => (float) ($l->line_total ?? 0),
                'image' => $l->image,
            ])->values(),
        ];
    }
}

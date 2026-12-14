<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderPart;
use App\Models\OrderProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Orders that span several stores: each store handles — and moves the statuses of — only its own part.
 *
 * Parts → order: after a part changes, `recompute()` writes the overall state onto `orders`, so the website, the
 * app, Paymob and the admin keep reading the columns they always read.
 *   order_status   : every part failed → failed; any part still pending → pending; otherwise success.
 *   delivery_status: the slowest part that has not failed (pending < processing < on-delivery < completed).
 *   payment_status : the common value of the parts that have not failed, else pending ("not fully settled").
 * Order → parts: when the whole order is changed from outside (admin, Paymob, a refund, bulk edit), `cascade()`
 * copies that change onto the parts, so a whole-order action is never contradicted by a stale part.
 */
final class OrderParts
{
    public const DELIVERY_RANK = ['pending' => 0, 'processing' => 1, 'on-delivery' => 2, 'completed' => 3];

    /** True while this class writes onto `orders`, so the Order observer does not cascade it back. */
    private static bool $writingOrder = false;

    private static bool $syncing = false;

    public static function isWritingOrder(): bool
    {
        return self::$writingOrder;
    }

    /** Make sure every store with lines in the order has a part, and keep each part's total/count current. Never touches statuses of an existing part. */
    public static function sync(Order $order): void
    {
        if (self::$syncing) {
            return;
        }
        self::$syncing = true;
        try {
            $groups = OrderProduct::query()->where('order_id', $order->id)->whereNotNull('store_id')->get()->groupBy('store_id');
            foreach ($groups as $storeId => $lines) {
                $part = OrderPart::query()->firstOrNew(['order_id' => $order->id, 'store_id' => (int) $storeId]);
                if (! $part->exists) {
                    $part->fill([
                        'order_status' => self::value($order->order_status),
                        'delivery_status' => self::value($order->delivery_status),
                        'payment_status' => self::value($order->payment_status),
                    ]);
                }
                $part->store_name = $lines->first()->store_name;
                $part->subtotal = round((float) $lines->sum('line_total'), 2);
                $part->items_count = (int) $lines->sum('quantity');
                $part->save();
            }
            // A store whose every line was removed from the order no longer has a part to act on; keep the row (history) but zero it.
            OrderPart::query()->where('order_id', $order->id)->whereNotIn('store_id', $groups->keys()->all() ?: [0])
                ->update(['subtotal' => 0, 'items_count' => 0]);
        } catch (\Throwable $e) {
            Log::error('order_parts.sync_failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        } finally {
            self::$syncing = false;
        }
    }

    /** Overall order state from its parts. Returns what changed on `orders` (old => new), logged when an actor is given. */
    public static function recompute(Order $order, ?int $actorId = null, ?Request $request = null, array $context = []): array
    {
        $order = $order->fresh() ?? $order;
        $parts = OrderPart::query()->where('order_id', $order->id)->where('items_count', '>', 0)->get();
        if ($parts->isEmpty()) {
            return [];
        }
        $active = $parts->where('order_status', '!=', 'failed');

        $next = [];
        $next['order_status'] = $active->isEmpty() ? 'failed' : ($active->contains('order_status', 'pending') ? 'pending' : 'success');
        if ($active->isNotEmpty()) {
            $next['delivery_status'] = $active->sortBy(fn ($p) => self::DELIVERY_RANK[$p->delivery_status] ?? 0)->first()->delivery_status;
            $pay = $active->pluck('payment_status')->unique();
            $next['payment_status'] = $pay->count() === 1 ? $pay->first() : 'pending';
        }

        $old = [];
        $new = [];
        foreach ($next as $field => $value) {
            $current = self::value($order->{$field});
            if ($current !== $value) {
                $old[$field] = $current;
                $new[$field] = $value;
            }
        }
        if ($new === []) {
            return [];
        }

        self::$writingOrder = true;
        try {
            $order->update($new);
        } finally {
            self::$writingOrder = false;
        }

        try {
            foreach ($new as $field => $value) {
                OrderLog::record($order->id, $actorId, match ($field) {
                    'payment_status' => OrderLog::ACTION_PAYMENT_STATUS_CHANGED,
                    'delivery_status' => OrderLog::ACTION_DELIVERY_STATUS_CHANGED,
                    default => OrderLog::ACTION_ORDER_STATUS_CHANGED,
                }, [$field => $old[$field]], [$field => $value, 'derived_from_parts' => true] + $context, $request);
            }
        } catch (\Throwable $e) {
            Log::warning('order_parts.log_failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }

        return $new;
    }

    /** A whole-order change made from outside: copy it onto the parts. Failed parts keep their delivery/payment (a rejected part is neither shipped nor paid). */
    public static function cascade(Order $order): void
    {
        foreach (['order_status', 'delivery_status', 'payment_status'] as $field) {
            if (! $order->wasChanged($field)) {
                continue;
            }
            $value = self::value($order->{$field});
            $q = OrderPart::query()->where('order_id', $order->id);
            if ($field !== 'order_status') {
                $q->where('order_status', '!=', 'failed');
            }
            $q->update([$field => $value, 'updated_at' => now()]);
        }
    }

    /** Same as cascade() for a query-builder update that bypassed the model events. */
    public static function cascadeFields(int $orderId, array $fields): void
    {
        foreach ($fields as $field => $value) {
            $q = OrderPart::query()->where('order_id', $orderId);
            if ($field !== 'order_status') {
                $q->where('order_status', '!=', 'failed');
            }
            $q->update([$field => $value, 'updated_at' => now()]);
        }
    }

    private static function value(mixed $v): string
    {
        return $v instanceof \BackedEnum ? (string) $v->value : (string) $v;
    }
}

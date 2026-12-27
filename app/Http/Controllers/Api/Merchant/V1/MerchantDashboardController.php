<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Enums\Order\OrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderPart;
use App\Models\Product;
use App\Models\Store;
use App\Support\PromoCodes;
use Illuminate\Http\JsonResponse;

class MerchantDashboardController extends Controller
{
    public function show(Store $store): JsonResponse
    {
        // This store's PARTS of orders (an order shared with other stores counts once, by its own part).
        $parts = OrderPart::query()->where('store_id', $store->id)->where('items_count', '>', 0)->whereHas('order');

        $statusCounts = [
            'total' => (clone $parts)->count(),
            'new' => (clone $parts)->where('order_status', OrderStatusEnum::PENDING->value)->count(),
            'pending' => (clone $parts)->where('order_status', OrderStatusEnum::PENDING->value)->count(),
            'processing' => (clone $parts)->where('order_status', OrderStatusEnum::SUCCESS->value)->where('delivery_status', 'processing')->count(),
            'shipped' => (clone $parts)->where('delivery_status', 'on-delivery')->count(),
            'completed' => (clone $parts)->where('order_status', OrderStatusEnum::SUCCESS->value)->where('delivery_status', 'completed')->count(),
            'cancelled' => (clone $parts)->where('order_status', OrderStatusEnum::FAILED->value)->count(),
        ];

        $recentOrders = (clone $parts)->with('order')->latest('order_id')->limit(8)->get()
            ->map(fn (OrderPart $p) => [
                'id' => $p->order_id,
                'code' => $p->order->order_code,
                'customerName' => $p->order->customer_full_name,
                'total' => round((float) $p->subtotal - min((float) $p->subtotal, PromoCodes::storeDiscount($p->order, (int) $p->store_id)), 2),
                'paymentStatus' => $p->payment_status,
                'deliveryStatus' => $p->delivery_status,
                'status' => $p->order_status,
                'createdAt' => optional($p->order->created_at)->toISOString(),
            ])->values();

        // Sales are net of the store's own coupons (the administration's codes are not charged to the store).
        $sold = (clone $parts)->where('order_status', OrderStatusEnum::SUCCESS->value);
        $coupons = (float) Order::query()->join('promo_codes', 'promo_codes.id', '=', 'orders.promo_code_id')
            ->where('promo_codes.owner_store_id', $store->id)->whereIn('orders.id', (clone $sold)->select('order_id'))
            ->sum('orders.promo_discount');

        $lowStockProducts = []; // No inventory/stock schema in audited backend.

        return response()->json([
            'data' => [
                'orders' => $statusCounts,
                'sales' => [
                    'total' => round(max(0.0, (float) (clone $sold)->sum('subtotal') - $coupons), 2),
                    'currency' => 'EGP',
                ],
                'recentOrders' => $recentOrders,
                'lowStockProducts' => $lowStockProducts,
                'inventorySupported' => false,
            ],
        ]);
    }
}

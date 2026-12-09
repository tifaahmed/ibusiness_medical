<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Enums\Order\OrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\JsonResponse;

class MerchantDashboardController extends Controller
{
    public function show(Store $store): JsonResponse
    {
        $orderIds = Order::query()
            ->whereHas('products', fn ($q) => $q->where('order_products.store_id', $store->id))
            ->pluck('id');

        $orders = Order::query()->whereIn('id', $orderIds);

        $statusCounts = [
            'total' => (clone $orders)->count(),
            'new' => (clone $orders)->where('order_status', OrderStatusEnum::PENDING->value)->count(),
            'pending' => (clone $orders)->where('order_status', OrderStatusEnum::PENDING->value)->count(),
            'processing' => 0,
            'shipped' => (clone $orders)->where('delivery_status', 'shipped')->count(),
            'completed' => (clone $orders)->where('order_status', OrderStatusEnum::SUCCESS->value)->count(),
            'cancelled' => (clone $orders)->where('order_status', OrderStatusEnum::FAILED->value)->count(),
        ];

        $recentOrders = (clone $orders)
            ->latest('id')
            ->limit(8)
            ->get(['id', 'order_code', 'customer_full_name', 'total_amount', 'payment_status', 'delivery_status', 'order_status', 'created_at'])
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'code' => $o->order_code,
                'customerName' => $o->customer_full_name,
                'total' => (float) $o->total_amount,
                'paymentStatus' => $o->payment_status?->value ?? $o->payment_status,
                'deliveryStatus' => $o->delivery_status?->value ?? $o->delivery_status,
                'status' => $o->order_status?->value ?? $o->order_status,
                'createdAt' => optional($o->created_at)->toISOString(),
            ])->values();

        $lowStockProducts = []; // No inventory/stock schema in audited backend.

        return response()->json([
            'data' => [
                'orders' => $statusCounts,
                'sales' => [
                    'total' => (float) (clone $orders)->where('order_status', OrderStatusEnum::SUCCESS->value)->sum('total_amount'),
                    'currency' => 'EGP',
                ],
                'recentOrders' => $recentOrders,
                'lowStockProducts' => $lowStockProducts,
                'inventorySupported' => false,
            ],
        ]);
    }
}

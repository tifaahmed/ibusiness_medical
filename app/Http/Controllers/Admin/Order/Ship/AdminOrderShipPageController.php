<?php

namespace App\Http\Controllers\Admin\Order\Ship;

use App\Http\Controllers\Controller as BaseController;
use App\Models\Order;
use App\Services\Abs\AbsClient;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminOrderShipPageController extends BaseController
{
    /**
     * The full-page "send to the courier" screen opened from the orders table.
     *
     * It only frames the order; the details, the ABS destination guess and the
     * exact request are read by the same read-only preview endpoint the order
     * page's dialog uses, and the confirm button posts to the same ship route.
     * Nothing is booked by opening this page.
     */
    public function __invoke(Request $request, string $order): Response
    {
        $orderModel = Order::withTrashed()->where('order_code', $order)->firstOrFail();

        return Inertia::render('Admin/Order/Ship', [
            'orderCode' => $orderModel->order_code,
            'absConfigured' => AbsClient::isConfigured(),
            'absAwb' => $orderModel->abs_awb,
            'deleted' => $orderModel->trashed(),
            /* One row per store when the order spans several; the page asks which parcel to ship. */
            'parts' => $orderModel->absParts(),
            'selectedStoreId' => $request->query('store_id') ? (int) $request->query('store_id') : null,
        ]);
    }
}

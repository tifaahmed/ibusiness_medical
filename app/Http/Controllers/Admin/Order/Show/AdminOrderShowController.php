<?php

namespace App\Http\Controllers\Admin\Order\Show;

use App\Http\Controllers\Controller as BaseController;
use App\Http\Resources\Admin\Order\Show\AdminOrderShowResource;
use App\Models\Order;
use App\Models\OrderLog;
use App\Services\Abs\AbsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class AdminOrderShowController extends BaseController
{
    /**
     * Display one order, everything attached to it, and its audit trail.
     *
     * Bound by `order_code` rather than id: it is the key the order is known by
     * on the phone, in the table and on the buyer's side, so an admin reading a
     * URL out loud is reading the same code the customer holds.
     *
     * `orders` carries no `created_by`, so — as on the list — there is no row
     * ownership to scope by yet and either permission opens the order.
     *
     * Trashed orders open here too. The trash page offers a "view" beside its
     * restore and erase, and an admin deciding between those two needs to read
     * the order first — sending them to a 404 would make the decision blind.
     * The page marks it as deleted; the edit form still refuses.
     */
    public function __invoke(Request $request, string $order): Response
    {
        $orderModel = Order::withTrashed()
            ->with(['products.product:id,slug,product_type_id,store_id', 'products.product.productType:id,name', 'products.product.store:id,title', 'logs.admin:id,name,email', 'paymentLogs.admin:id,name', 'user:id,email', 'media'])
            ->where('order_code', $order)
            ->firstOrFail();

        $this->recordVisit($orderModel, $request);

        return Inertia::render('Admin/Order/Show', [
            'order' => (new AdminOrderShowResource($orderModel))->toArray($request),
            /*
             * Whether the courier is set up at all. With no ABS key the page
             * hides the ship button rather than offering one that can only
             * fail — the same way the AI helpers hide without a Gemini key.
             */
            'absConfigured' => AbsClient::isConfigured(),
            /* More than one row = a parcel per store, shipped from its own screen. */
            'shipParts' => $orderModel->absParts(),
            /* The order split by parcel (store / shared warehouse / one), each with a printable invoice; empty on older orders. */
            'shipments' => $orderModel->shipments()->get()->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->storeLabel('ar') ?: $s->storeLabel('en'),
                'subtotal' => (float) $s->subtotal,
                'delivery_price' => (float) $s->delivery_price,
                'delivery_cost' => (float) $s->delivery_cost,
                'delivery_profit' => (float) $s->delivery_profit,
                'price_source' => $s->price_source,
                'delivery_free_reason' => $s->delivery_free_reason,
                'invoice_url' => \Illuminate\Support\Facades\URL::signedRoute('invoice.show', ['orderCode' => $orderModel->order_code, 'shipment' => $s->id]),
            ])->values()->all(),
            /* One row per store that fulfils part of the order, each with its own statuses (the overall ones are derived from these). */
            'parts' => $orderModel->parts()->where('items_count', '>', 0)->get()->map(fn ($p) => [
                'id' => $p->id,
                'store_id' => $p->store_id,
                'name' => $p->storeLabel('ar') ?: $p->storeLabel('en'),
                'subtotal' => (float) $p->subtotal,
                'items_count' => (int) $p->items_count,
                'order_status' => $p->order_status,
                'delivery_status' => $p->delivery_status,
                'payment_status' => $p->payment_status,
                'courier' => $p->courier,
                'tracking_number' => $p->tracking_number,
                'cancel_reason' => $p->cancel_reason,
            ])->values()->all(),
            'invoiceAllUrl' => \Illuminate\Support\Facades\URL::signedRoute('invoice.show', ['orderCode' => $orderModel->order_code]),
        ]);
    }

    /**
     * File the visit itself in `order_logs`.
     *
     * A read is worth recording — who opened a customer's phone number and
     * address, and when — but it must never cost the admin the page: a log
     * table that is full, locked or missing is a reason to alert, not a reason
     * to refuse to show an order.
     */
    private function recordVisit(Order $order, Request $request): void
    {
        try {
            OrderLog::recordVisit(
                $order->id,
                Auth::id(),
                OrderLog::ACTION_VIEWED,
                $request,
            );
        } catch (\Throwable $exception) {
            Log::warning('Order view could not be logged.', [
                'route' => $request->path(),
                'order_id' => $order->id,
                'order_code' => $order->order_code,
                'admin_id' => Auth::id(),
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);
        }
    }
}

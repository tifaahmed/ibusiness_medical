<?php

namespace App\Http\Controllers\Admin\Order\List;

use App\Enums\Order\DeliveryStatusEnum;
use App\Enums\Order\OrderStatusEnum;
use App\Enums\Order\PaymentStatusEnum;
use App\Enums\Order\PaymentTypeEnum;
use App\Enums\User\UserPermissionEnum;
use App\Http\Controllers\Controller as BaseController;
use App\Http\Resources\Admin\Order\List\AdminOrderListCollection;
use App\Models\Order;
use App\Support\PhysicalCard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminOrderListController extends BaseController
{
    protected function fullPermission(): string
    {
        return UserPermissionEnum::MANAGE_ORDERS;
    }

    protected function ownPermission(): string
    {
        return UserPermissionEnum::MANAGE_OWN_ORDERS;
    }

    /**
     * Display a listing of orders.
     *
     * `orders` carries no created_by column, so the creator-scoping used by
     * other modules does not apply here yet — either permission opens the
     * full list until row ownership is defined.
     */
    public function __invoke(Request $request): Response
    {
        $filters = $this->getFilters($request);

        $orders = Order::query()
            ->with('promo.ownerStore')
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%'.$filters['search'].'%';
                $q->where(function ($query) use ($term) {
                    $query->where('order_code', 'like', $term)
                        ->orWhere('customer_full_name', 'like', $term)
                        ->orWhere('customer_phone', 'like', $term)
                        ->orWhere('membership_number', 'like', $term);
                });
            })
            ->when(! empty($filters['payment_status']), fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when(! empty($filters['delivery_status']), fn ($q) => $q->where('delivery_status', $filters['delivery_status']))
            ->when(! empty($filters['order_status']), fn ($q) => $q->where('order_status', $filters['order_status']))
            ->when(! empty($filters['payment_type']), fn ($q) => $q->where('payment_type', $filters['payment_type']))
            // Physical-card orders (`source = physical_card`) vs. shop orders (everything else).
            ->when($filters['kind'] === 'cards', fn ($q) => $q->where('source', PhysicalCard::SOURCE))
            ->when($filters['kind'] === 'relatives', fn ($q) => $q->where('source', \App\Support\RelativeFee::SOURCE))
            ->when($filters['kind'] === 'products', fn ($q) => $q->where(fn ($w) => $w->whereNull('source')->orWhereNotIn('source', [PhysicalCard::SOURCE, \App\Support\RelativeFee::SOURCE])))
            // Orders that came from the iCafe storefront (yes) or from anywhere else (no).
            ->when($filters['icafe'] === 'yes', fn ($q) => $q->where('source', Order::SOURCE_ICAFE))
            ->when($filters['icafe'] === 'no', fn ($q) => $q->where(fn ($w) => $w->whereNull('source')->orWhere('source', '!=', Order::SOURCE_ICAFE)))
            // Orders the BUYER hid from their own list (the admin always sees them; this narrows to or away from them).
            ->when($filters['hidden'] === 'yes', fn ($q) => $q->whereNotNull('hidden_by_customer_at'))
            ->when($filters['hidden'] === 'no', fn ($q) => $q->whereNull('hidden_by_customer_at'))
            ->when(! empty($filters['created_from']), fn ($q) => $q->whereDate('created_at', '>=', $filters['created_from']))
            ->when(! empty($filters['created_to']), fn ($q) => $q->whereDate('created_at', '<=', $filters['created_to']))
            ->latest()
            ->paginate($request->input('per_page', 15))->withQueryString();

        return Inertia::render('Admin/Order/List', [
            'orders' => (new AdminOrderListCollection($orders))->toArray($request),
            'filters' => $filters,
            /* No ABS key = no ship button in the table (it could only fail). */
            'absConfigured' => \App\Services\Abs\AbsClient::isConfigured(),
            /* The options the bulk-status control on the list page offers —
               served from the enum so the table cannot drift from it. */
            'orderStatuses' => array_values(OrderStatusEnum::getOptions()),
        ]);
    }

    /**
     * Get filters from request. Status filters are validated against their
     * enums so a tampered query string cannot error the page.
     */
    protected function getFilters(Request $request): array
    {
        $paymentStatus = $request->input('payment_status');
        $deliveryStatus = $request->input('delivery_status');
        $orderStatus = $request->input('order_status');
        $paymentType = $request->input('payment_type');
        $kind = $request->input('kind');

        return [
            'search' => $request->input('search', ''),
            'payment_status' => in_array($paymentStatus, PaymentStatusEnum::values(), true) ? $paymentStatus : '',
            'delivery_status' => in_array($deliveryStatus, DeliveryStatusEnum::values(), true) ? $deliveryStatus : '',
            'order_status' => in_array($orderStatus, OrderStatusEnum::values(), true) ? $orderStatus : '',
            'payment_type' => in_array($paymentType, PaymentTypeEnum::values(), true) ? $paymentType : '',
            'kind' => in_array($kind, ['products', 'cards', 'relatives'], true) ? $kind : '',
            'icafe' => in_array($request->input('icafe'), ['yes', 'no'], true) ? $request->input('icafe') : '',
            'hidden' => in_array($request->input('hidden'), ['yes', 'no'], true) ? $request->input('hidden') : '',
            'created_from' => $this->normalizeDate($request->input('created_from')),
            'created_to' => $this->normalizeDate($request->input('created_to')),
        ];
    }

    /**
     * Accept a plain Y-m-d date only. Anything else (a bad format, a tampered
     * query string) drops the filter instead of erroring the page.
     */
    protected function normalizeDate(mixed $value): string
    {
        if (! is_string($value) || $value === '') {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return ($date && $date->format('Y-m-d') === $value) ? $value : '';
    }
}

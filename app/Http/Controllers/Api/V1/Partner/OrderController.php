<?php

namespace App\Http\Controllers\Api\V1\Partner;

use App\Support\PhoneNumbers;
use Illuminate\Support\Facades\RateLimiter;
use App\Actions\Payment\SendOrderReceipt;
use App\Actions\Payment\StartPaymobPayment;
use App\Actions\Payment\SwitchOrderToOnlinePayment;
use App\Enums\Address\AddressTypeEnum;
use App\Enums\Order\DeliveryStatusEnum;
use App\Enums\Order\PaymentStatusEnum;
use App\Enums\Order\PaymentTypeEnum;
use App\Http\Controllers\Admin\User\Membership\Actions\Address\UpsertMemberAddressFromOrderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Partner\StoreOrderReceiptRequest;
use App\Http\Requests\Api\V1\Partner\StoreOrderRequest;
use App\Http\Resources\Api\V1\Partner\OrderResource;
use App\Models\Membership;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Services\Paymob\PaymobException;
use App\Support\PointsPayments;
use App\Support\Promo\PromoBaskets;
use App\Support\Promo\PromoRejected;
use App\Support\PromoCodes;
use App\Support\ShopDelivery;
use App\Support\WalletPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Orders placed from a partner storefront (the Deilar site).
 *
 * Key-gated rather than public, for two reasons: these WRITE, and the caller
 * speaks for its visitor — the buyer's own IP address arrives in the request
 * body because `$request->ip()` here is the storefront's server.
 *
 * The order code is what a buyer tracks with and the only thing that opens an
 * order, so it is random rather than sequential — see `Order::generateCode()`.
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly UpsertMemberAddressFromOrderAction $syncMemberAddressAction,
        private readonly StartPaymobPayment $startPayment,
        private readonly SendOrderReceipt $sendReceipt,
        private readonly SwitchOrderToOnlinePayment $switchToOnline,
    ) {}

    /**
     * Place an order from a basket of slugs and quantities.
     *
     * Prices are read out of the catalogue here and archived onto each line;
     * nothing the caller sends decides what anything costs. The whole write is
     * one transaction, so a basket that half-priced leaves no order behind.
     *
     * The member price is earned by a CARD, not by the box being filled in:
     * the number is looked up here, and a missing, unknown, hidden, switched
     * off or expired one pays the full price. The storefront quotes the same
     * two figures, but it is this check that decides them.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $items = $request->items();
        $memberPrice = Membership::earnsMemberPrice($request->input('membership_number'));

        /*
         * Who is buying, when the storefront had somebody signed in. The
         * storefront forwards the member's own token in `Authorization`
         * alongside its `X-Api-Key`, so the buyer is read from a credential
         * rather than from a field in the body — a user id the caller could
         * simply type would let one storefront file orders against any member
         * it liked.
         *
         * Optional throughout: guest checkout is the common case and stays
         * exactly as it was.
         */
        $buyer = $request->user('sanctum');

        /*
         * iCafe checkout (`account_from_phone`): an order placed without signing in belongs to the account of
         * its phone number — the existing one, or a new one made now — so the buyer can follow it later.
         * Opt-in per request: every other storefront and the app keep their guest checkout exactly as before.
         */
        if (! $buyer instanceof \App\Models\User && $request->boolean('account_from_phone')) {
            $buyer = $this->accountForPhone((string) $request->input('customer_phone'));
        }

        // An expired card (trial ended or lapsed) cannot pay with loyalty points: refuse clearly instead of charging the full price unasked.
        if ($request->boolean('use_points', false) && PointsPayments::blockedReason($buyer) !== null) {
            return response()->json(['reason' => 'points_card_expired', 'message' => 'Your card has expired, so loyalty points cannot be used. Renew the card first.'], \Illuminate\Http\Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        /** @var \Illuminate\Support\Collection<int, Product> $products */
        /*
         * `is_purchasable` is enforced here rather than only on the storefront:
         * this is where an order is actually written, and a basket that sat in
         * a session while a product was switched off must not become a sale.
         * A line that fails it is treated exactly like a withdrawn product
         * below — dropped, with the rest of the basket still an order.
         */
        $products = Product::query()
            ->whereIn('slug', array_keys($items))
            ->where('is_purchasable', true)
            ->get()
            ->keyBy('slug');

        /*
         * A basket whose products have all been withdrawn is not an order.
         * Reported as a validation failure on `items` so a storefront can say
         * which line went rather than showing a bare 500.
         */
        if ($products->isEmpty()) {
            return response()->json([
                'message' => 'None of these products are available any more.',
                'errors' => ['items' => ['No product in this order is still available.']],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $order = DB::transaction(function () use ($request, $items, $products, $memberPrice, $buyer) {
                $lines = [];
                $total = 0.0;
                $totalBeforeDiscount = 0.0;
                /* The part of the basket loyalty points may discount: only products the admin allowed (`points_payable`). */
                $pointsLines = [];
                /* The same basket as a promo code sees it. */
                $promoLines = [];

                foreach ($items as $slug => $quantity) {
                    $product = $products->get($slug);

                    /*
                     * A product withdrawn between the basket and the checkout
                     * drops out of the order rather than stopping it: the rest
                     * of the basket is still a sale, and the buyer sees what
                     * was ordered on the confirmation.
                     */
                    if ($product === null) {
                        continue;
                    }

                    $line = OrderProduct::fromProduct($product, $quantity, $memberPrice);

                    $total += (float) $line->line_total;
                    if ($product->points_payable) {
                        $pointsLines[] = ['amount' => (float) $line->line_total, 'cap' => $product->pointsCap(), 'line' => count($promoLines)];
                    }
                    $promoLines[] = PromoBaskets::productLine($product, (float) $line->line_total);
                    $totalBeforeDiscount += (float) ($line->old_price ?? $line->new_price ?? 0) * $quantity;

                    $lines[] = $line;
                }

                $paymentType = PaymentTypeEnum::from((string) $request->input('payment_type'));

                /*
                 * Delivery, as the storefront charges it — see
                 * `StoreOrderRequest::deliveryFor()`. It is added to BOTH
                 * totals so the difference between them stays exactly the
                 * discount the card earned: adding it to one only would report
                 * delivery as a saving, or as a loss.
                 *
                 * The free-delivery threshold is applied HERE, against `$total`
                 * — the price this order actually came to, member price and
                 * all. The storefront sends the line but cannot apply it: it
                 * only quotes a subtotal, and a card honoured on this side can
                 * take a basket back under the line after the checkout has
                 * already shown it crossed. When the charge is dropped the row
                 * says why, so a zero in `delivery_price` is never ambiguous
                 * again.
                 */
                /* Per store: each store's own price for the buyer's governorate, and its free-delivery amount against its own part. */
                $shipments = \App\Support\OrderShipping::plan(
                    collect($lines),
                    $request->input('customer_governorate'),
                    ['cost' => (float) $request->input('delivery_cost', 0), 'price' => (float) $request->input('delivery_price', 0), 'threshold' => $request->freeDeliveryThreshold()],
                );
                $delivery = \App\Support\OrderShipping::totals($shipments);

                /*
                 * The cash-on-delivery fee, from the admin's settings — never
                 * from the request. Only a COD order carries it, and it is added
                 * to BOTH totals like delivery so the gap between them stays
                 * exactly the member discount. Zero means no fee at all.
                 */
                $codFee = $paymentType === PaymentTypeEnum::COD ? ShopDelivery::codFee() : 0.0;

                $order = Order::query()->create([
                    'order_code' => Order::generateCode(),
                    /* Null for a guest checkout, which is most of them. */
                    'user_id' => $buyer?->id,
                    'total_amount' => round($total + $delivery['delivery_price'] + $codFee, 2),
                    'cod_fee' => $codFee,
                    'total_amount_before_discount' => round($totalBeforeDiscount + $delivery['delivery_price'] + $codFee, 2),
                    ...$delivery,
                    /*
                     * Nothing has been paid yet whichever way it will be: cash
                     * on delivery is paid to the courier, and a transfer is
                     * confirmed by an admin once the receipt is checked.
                     */
                    'total_paid' => 0,
                    'customer_full_name' => (string) $request->input('customer_full_name'),
                    'customer_phone' => (string) $request->input('customer_phone'),
                    'customer_email' => $request->input('customer_email'),
                    'customer_address' => (string) $request->input('customer_address'),
                    /* The structured delivery address, archived as sent: an
                       order keeps what the buyer said at purchase time. */
                    'customer_address_type' => $request->filled('customer_address_type')
                        ? AddressTypeEnum::from((string) $request->input('customer_address_type'))
                        : null,
                    'customer_street' => $request->input('customer_street'),
                    'customer_governorate' => $request->input('customer_governorate'),
                    'customer_city' => $request->input('customer_city'),
                    'customer_building_number' => $request->input('customer_building_number'),
                    'customer_apartment_number' => $request->input('customer_apartment_number'),
                    'customer_floor_number' => $request->input('customer_floor_number'),
                    'customer_special_mark' => $request->input('customer_special_mark'),
                    'notes' => $request->input('notes'),
                    'membership_number' => $request->input('membership_number'),
                    'payment_type' => $paymentType,
                    /*
                     * Both statuses set explicitly rather than left to the
                     * column defaults: a default is applied by the database,
                     * so the model handed back from `create()` would carry
                     * null and the resource would render a status-less order.
                     */
                    'payment_status' => PaymentStatusEnum::PENDING,
                    'delivery_status' => DeliveryStatusEnum::PENDING,
                    'ip_address' => $request->input('ip_address'),
                    'user_agent' => $request->input('user_agent'),
                    'source' => $request->input('source', Order::SOURCE_STOREFRONT),
                ]);

                $order->products()->saveMany($lines);
                $order->shipments()->createMany($shipments);

                /* The promo code comes off first; points and the wallet pay what is left. An unusable code refuses the whole order. */
                $promo = PromoCodes::applyToOrder($order, $request->input('promo_code'), PromoBaskets::products(
                    $promoLines, (float) $delivery['delivery_price'], $buyer, $request->input('membership_number'),
                    (string) $request->input('customer_phone'), (string) $request->input('customer_full_name'),
                    $order->source === Order::SOURCE_MOBILE_APP ? 'mobile' : 'website',
                    $request->boolean('use_points'), $request->boolean('use_wallet'), $order->ip_address,
                ));
                $goodsDiscount = $promo?->goodsDiscount ?? 0.0;

                /* The caps (the product's own or the system's, then the whole order's) shrink what points may discount. */
                if ($promo !== null) {
                    $pointsLines = array_map(fn (array $l) => ['amount' => max(0.0, $l['amount'] - ($promo->lineDiscounts[$l['line']] ?? 0))] + $l, $pointsLines);
                }
                $pointsEligible = PointsPayments::eligible($pointsLines);

                /* Points first (only for products that accept them), then the wallet on whatever products are left to pay.
                   Delivery and the COD fee stay real money. */
                /* Neither points nor the wallet are spent unless the buyer asked for it with a press (`use_points`, `use_wallet`): someone may
                   prefer to keep them. Both default to NO, for the app and the website alike. */
                $pointsAmount = $request->boolean('use_points', false)
                    ? PointsPayments::applyToOrder($order, $buyer, $pointsEligible)
                    : 0.0;
                if ($request->boolean('use_wallet', false)) {
                    WalletPayments::applyToOrder($order, $buyer, max(0.0, round($total - $goodsDiscount - $pointsAmount, 2)));
                }

                return $order;
            });
        } catch (PromoRejected $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Storefront order could not be placed.', [
                'route' => $request->path(),
                'items' => $items,
                'payment_type' => $request->input('payment_type'),
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'The order could not be placed.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        OrderLog::record(
            $order->id,
            null,
            OrderLog::ACTION_CREATED,
            null,
            [
                'order_code' => $order->order_code,
                'total_amount' => (float) $order->total_amount,
                /* What the delivery was charged at, so a total that reads high
                   against the lines is explained by the log rather than
                   investigated. */
                'delivery_price' => (float) $order->delivery_price,
                'promo_code' => $order->promo_code,
                'promo_discount' => (float) $order->promo_discount,
                'cod_fee' => (float) $order->cod_fee,
                'customer_email' => $order->customer_email,
                /* And why it was not charged, when it was not — otherwise a
                   zero here reads as a pricing bug rather than as a basket that
                   crossed the shop's free-delivery line. */
                'delivery_free_reason' => $order->delivery_free_reason,
                'free_delivery_threshold' => $order->free_delivery_threshold === null
                    ? null
                    : (float) $order->free_delivery_threshold,
                'payment_type' => $order->payment_type->value,
                'source' => $order->source,
                /* Whether the card in the box was honoured. Without it a
                   full-priced order carrying a membership number reads like a
                   pricing bug rather than a card that did not check out. */
                'membership_number' => $order->membership_number,
                'member_price_applied' => $memberPrice,
                /* The buyer's address, not the storefront server's — the log
                   would otherwise record the same IP for every order. */
                'visitor_ip' => $order->ip_address,
            ],
            $request,
        );

        /*
         * The buyer member keeps the address they checked out with: an order
         * carrying a membership number mirrors its typed address onto the
         * card's address book (same type updates, a new type is added). It
         * runs after the order is safely committed and must never cost the
         * storefront its 201 — any failure here is logged, not raised.
         */
        try {
            $this->syncMemberAddressAction->execute($order->loadMissing('products'), $request);
        } catch (Throwable $exception) {
            Log::error('Order address could not be synced to the member\'s address book.', [
                'route' => $request->path(),
                'order_code' => $order->order_code,
                'membership_number' => $order->membership_number,
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);
        }

        /*
         * Online payment starts here, after the order is safely written: the
         * buyer gets a checkout URL to be sent to. If the gateway is down the
         * order still exists (pending) and the response says the payment could
         * not be opened, so the client can offer "try again" — see `pay()`.
         */
        $payment = null;

        // Nothing left to pay online when the wallet covered everything.
        if ($order->isOnlinePayment() && $order->amountDue() > 0) {
            $request->validate(['paymob_channel' => ['nullable', 'in:card,wallet']]);

            if (! \App\Support\PaymentMethods::channelAllowed($request->input('paymob_channel'), \App\Support\PaymentMethods::CONTEXT_PRODUCTS)) {
                return response()->json(['message' => 'This way of paying online is not available right now.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $payment = $this->openPayment($order, $request);
        } else {
            /* Cash on delivery / transfer: the receipt of the order goes out now, when there is an address. */
            $this->sendReceipt->handle($order, null, $request);
        }

        return response()->json([
            'order' => new OrderResource($order->fresh()->load('products', 'shipments')),
            'payment' => $payment,
        ], Response::HTTP_CREATED);
    }

    /** The member account for a phone number (made when there is none); null for staff phones or when it cannot be made — the order is then simply a guest order. */
    private function accountForPhone(string $phone): ?\App\Models\User
    {
        try {
            $otp = app(\App\Services\Otp\MemberOtp::class);
            $registration = app(\App\Services\Otp\MemberRegistration::class);

            if (\App\Support\PhoneNumbers::national($phone) === null || $registration->belongsToStaff($phone)) {
                return null;
            }

            return $otp->findMember($phone) ?? $registration->register($phone);
        } catch (Throwable $exception) {
            Log::warning('Order account could not be resolved from the phone.', ['message' => $exception->getMessage()]);

            return null;
        }
    }

    /**
     * (Re)open the online payment of an order the buyer has not paid yet —
     * after a declined card, or a checkout page that was closed. Each call is
     * a new attempt at the gateway.
     */
    public function pay(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->orderFor($request, $orderCode);

        if ($order === null) {
            return response()->json(['message' => 'No order with that code.'], Response::HTTP_NOT_FOUND);
        }

        /*
         * "Pay online instead": a cash-on-delivery or wallet-transfer order the
         * buyer asks to pay by card. Only on an explicit `switch_to_online` —
         * a plain "pay now" must never quietly change how an order is paid.
         */
        if (! $order->isOnlinePayment() && $request->boolean('switch_to_online')) {
            try {
                $switched = $this->switchToOnline->handle($order, $request);
            } catch (Throwable $exception) {
                Log::error('Order could not be switched to online payment.', [
                    'route' => $request->path(),
                    'order_code' => $order->order_code,
                    'message' => $exception->getMessage(),
                    'trace' => $exception->getTraceAsString(),
                ]);

                return response()->json(['message' => 'The order could not be switched to online payment.'], Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            if (! $switched) {
                return response()->json(['message' => 'This order can no longer be paid online.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if (! $order->isOnlinePayment() || ! in_array($order->payment_status, [PaymentStatusEnum::PENDING, PaymentStatusEnum::REJECTED], true)) {
            return response()->json(['message' => 'This order has nothing left to pay online.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (! \App\Support\PaymentMethods::channelAllowed($request->input('paymob_channel'), \App\Support\PaymentMethods::contextOfOrder($order))) {
            return response()->json(['message' => 'This way of paying online is not available right now.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $payment = $this->openPayment($order, $request);

        return response()->json(['payment' => $payment], $payment['checkout_url'] ? Response::HTTP_OK : Response::HTTP_BAD_GATEWAY);
    }

    /**
     * The buyer drops an order that was never paid (left the payment page, changed their mind): it is CANCELLED, never deleted, so
     * the order, its log and the admin's list keep it. Only while nothing was paid in real money and nothing has shipped; whatever the
     * wallet or loyalty points covered goes back through the order's own cancel hook (once). An order that belongs to a member can
     * only be dropped by that member (token); a guest order, like `pay`, is keyed by its code.
     */
    public function cancel(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->orderFor($request, $orderCode);

        if ($order === null) {
            return response()->json(['message' => 'No order with that code.'], Response::HTTP_NOT_FOUND);
        }

        if ($order->user_id !== null && (int) $request->user('sanctum')?->id !== (int) $order->user_id) {
            return response()->json(['message' => 'No order of yours has that code.'], Response::HTTP_NOT_FOUND);
        }

        $unpaid = in_array($order->payment_status, [PaymentStatusEnum::PENDING, PaymentStatusEnum::REJECTED], true)
            && (float) $order->total_paid <= (float) $order->wallet_amount + (float) $order->points_amount
            && $order->delivery_status === DeliveryStatusEnum::PENDING;

        if (! $unpaid) {
            return response()->json(['message' => 'Only an order that was not paid can be cancelled here.', 'reason' => 'not_cancellable'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $order->forceFill([
            'payment_status' => PaymentStatusEnum::CANCELED,
            'cancel_reason' => 'Cancelled by the buyer before paying.',
        ])->save();

        OrderLog::record($order->id, null, OrderLog::ACTION_CANCELED, null, ['cancel_reason' => $order->cancel_reason, 'by' => 'buyer'], $request);

        return response()->json(['order' => new OrderResource($order->fresh()->load('products', 'shipments'))]);
    }

    /**
     * What a client needs to take the payment: the embeddable form's secret (Paymob Pixel mounts with
     * the public key + this one-order, one-hour secret), and the hosted page as a fallback.
     *
     * @return array{checkout_url: ?string, client_secret: ?string, public_key: ?string, form: ?string, message: ?string}
     */
    private function openPayment(Order $order, Request $request): array
    {
        try {
            $started = $this->startPayment->handle(
                $order,
                StartPaymobPayment::allowedReturnUrl($request->input('return_url')),
                null,
                $request,
            );

            return [
                'checkout_url' => $started['checkout_url'],
                'client_secret' => $started['client_secret'],
                'public_key' => config('services.paymob.public_key'),
                /* `pixel` = mount the embedded form; `redirect` = open checkout_url (wallets: Pixel cannot draw them). */
                'form' => $started['form'],
                'message' => null,
            ];
        } catch (PaymobException $exception) {
            Log::error('Paymob payment could not be opened.', [
                'route' => $request->path(),
                'order_code' => $order->order_code,
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            return ['checkout_url' => null, 'client_secret' => null, 'public_key' => null, 'form' => null, 'message' => 'The payment page could not be opened. Please try again.'];
        }
    }

    /**
     * One order, by the code the buyer holds.
     *
     * The code is the credential. It is random and eight characters long, and
     * the route is throttled, so guessing one is not a practical way in.
     */
    public function show(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->orderFor($request, $orderCode);

        if ($order === null) {
            return response()->json([
                'message' => 'No order with that code.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'order' => new OrderResource($order->load('products', 'shipments', 'statusLogs')),
        ]);
    }

    /**
     * Attach proof of a wallet transfer to an order already placed.
     *
     * Any number of files, in one submission or spread over as many days as
     * the buyer needs: an order that already holds a receipt still takes
     * another, because a balance paid a week later has its own screenshot and
     * a buyer with something to show should never be told the order is full.
     *
     * The one refusal is the wrong kind of order: a receipt against a
     * cash-on-delivery order is a buyer who has misread the page, and filing it
     * silently would leave an admin looking for a transfer that never happened.
     */
    /**
     * The buyer hides an order they no longer want, after confirming. Allowed only while the order is untouched
     * (`Order::canBeHiddenByBuyer()`); nothing is deleted — the order gets a stamp, drops out of the buyer's lists,
     * and the admin still sees it, flagged, with a log line and a bell notification.
     */
    public function hide(Request $request, string $orderCode): JsonResponse
    {
        $request->validate(['confirm' => ['required', 'accepted']]);
        $order = $this->orderFor($request, $orderCode);

        if ($order === null) {
            return response()->json(['message' => 'No order with that code.'], Response::HTTP_NOT_FOUND);
        }

        try {
            $done = DB::transaction(function () use ($order) {
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();

                if (! $locked->canBeHiddenByBuyer()) {
                    return false;
                }

                $locked->forceFill(['hidden_by_customer_at' => now()])->save();

                return true;
            });
        } catch (Throwable $exception) {
            Log::error('Order could not be hidden by its buyer.', ['route' => $request->path(), 'order_code' => $order->order_code, 'message' => $exception->getMessage(), 'trace' => $exception->getTraceAsString()]);

            return response()->json(['message' => 'The order could not be hidden.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (! $done) {
            return response()->json([
                'message' => 'This order can no longer be hidden.',
                'errors' => ['order' => ['This order has already moved on, so it cannot be hidden.']],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        OrderLog::record($order->id, null, OrderLog::ACTION_HIDDEN_BY_CUSTOMER, null, ['hidden_by_customer_at' => now()->toDateTimeString()], $request);
        \App\Models\AdminNotification::forOrderHidden($order->refresh());

        return response()->json(['order' => new OrderResource($order->load('products', 'shipments'))]);
    }

    public function receipt(StoreOrderReceiptRequest $request, string $orderCode): JsonResponse
    {
        $order = $this->orderFor($request, $orderCode);

        if ($order === null) {
            return response()->json([
                'message' => 'No order with that code.',
            ], Response::HTTP_NOT_FOUND);
        }

        if (! $order->acceptsReceipts()) {
            return response()->json([
                'message' => 'This order is paid on delivery and needs no receipt.',
                'errors' => ['receipt' => ['This order is paid on delivery.']],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $files = $request->receipts();

        try {
            foreach ($files as $file) {
                /*
                 * From the file rather than from the request: `receipts` is an
                 * array of them and `addMediaFromRequest()` reads a single
                 * key. Passing the upload itself keeps the name the buyer's
                 * phone gave it, which is what an admin reads in the grid.
                 */
                $order->addMedia($file)
                    ->toMediaCollection(Order::RECEIPT_COLLECTION);
            }
        } catch (Throwable $exception) {
            Log::error('Order receipt could not be stored.', [
                'route' => $request->path(),
                'order_code' => $order->order_code,
                'receipts' => count($files),
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'The receipt could not be saved.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        /*
         * The payment stays PENDING: a receipt is a claim, not a confirmation.
         * An admin checks it against the wallet and moves the status.
         */
        OrderLog::record(
            $order->id,
            null,
            OrderLog::ACTION_UPDATED,
            null,
            [
                'receipt_uploaded' => true,
                'receipts_added' => count($files),
                'reference' => $request->input('reference'),
                'visitor_ip' => $request->input('ip_address'),
            ],
            $request,
        );

        return response()->json([
            'order' => new OrderResource($order->fresh()->load('products', 'shipments')),
        ], Response::HTTP_CREATED);
    }

    /**
     * The order behind a code, only for someone who may act on it: a guest order opens by its code; an account's
     * order also needs that account's token. iCafe orders are filed under an account made from the phone number,
     * and its storefront holds no token, so they keep opening by code on the key-gated partner routes.
     * Refused = "not found", so a code reveals nothing.
     */
    private function orderFor(Request $request, string $orderCode): ?Order
    {
        $order = Order::findByCode($orderCode);

        // iCafe's server calls for its own buyers, who have no account and whose phone it does not send.
        if ($order === null || ($order->source === Order::SOURCE_ICAFE && $request->is('api/v1/partner/*'))) {
            return $order;
        }

        if ($order->user_id !== null) {
            return ! config('privacy.account_orders_need_owner') || $request->user('sanctum')?->id === $order->user_id ? $order : null;
        }

        return ! config('privacy.guest_orders_need_phone') || $this->provesPhone($request, $order) ? $order : null;
    }

    /** The full phone the guest order was placed with. Wrong numbers are counted per order, so it cannot be guessed. */
    private function provesPhone(Request $request, Order $order): bool
    {
        $typed = (string) ($request->header('X-Order-Phone') ?: $request->input('phone'));

        if ($typed === '') {
            return false;
        }

        $key = 'guest-order-phone:'.$order->id;

        if (RateLimiter::tooManyAttempts($key, 10)) {
            return false;
        }

        $digits = fn (string $phone): string => substr((string) preg_replace('/\D/', '', PhoneNumbers::foldDigits($phone)), -10);

        if (strlen($digits($typed)) === 10 && hash_equals($digits((string) $order->customer_phone), $digits($typed))) {
            return true;
        }

        RateLimiter::hit($key, 900);

        return false;
    }
}

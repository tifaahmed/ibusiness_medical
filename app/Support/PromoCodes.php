<?php

namespace App\Support;

use App\Enums\Order\OrderStatusEnum;
use App\Enums\Order\PaymentStatusEnum;
use App\Models\Membership;
use App\Models\MembershipSubscription;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\PromoCode;
use App\Models\PromoLog;
use App\Models\PromoRedemption;
use App\Support\Promo\PromoBasket;
use App\Support\Promo\PromoRejected;
use App\Support\Promo\PromoResult;
use Illuminate\Support\Facades\DB;

/**
 * Promo codes (owner request 2026-12-01). Every rule lives HERE; clients send the typed code and draw the answer.
 *
 *  - A STORE's coupon (`owner_store_id`, 2026-12-22) works on shop products only, cuts only that store's own lines
 *    (all of them, or the ones it picked in `product_ids`) and never the delivery.
 *  - A code names WHERE it works: shop products, physical-card orders, a membership subscription, a relative's fee.
 *  - It takes a percent, a fixed sum, or the delivery off — never the cash-on-delivery fee. The discount comes off first;
 *    loyalty points and the wallet (when the buyer presses for them) pay what is left.
 *  - Uses are counted from `promo_redemptions` that are not released: an open payment holds its use, a cancelled or
 *    rejected one gives it back ({@see self::syncOrder()}, {@see self::syncSubscription()}).
 *  - Every try and every change is written to `promo_logs`.
 */
final class PromoCodes
{
    public const ENABLED = 'promo_codes_enabled';

    public const CONTEXT_PRODUCTS = 'products';

    public const CONTEXT_CARDS = 'physical_cards';

    public const CONTEXT_MEMBERSHIP = 'membership';

    public const CONTEXT_RELATIVE = 'relative_fee';

    public const CONTEXTS = [self::CONTEXT_PRODUCTS, self::CONTEXT_CARDS, self::CONTEXT_MEMBERSHIP, self::CONTEXT_RELATIVE];

    public static function enabled(): bool
    {
        return (bool) SiteSettings::get(self::ENABLED, true);
    }

    /** Whether a client should draw the «promo code» field on this screen: the switch is on and some code is running for it. */
    public static function offered(string $context): bool
    {
        return self::enabled() && PromoCode::query()->where('is_active', true)
            ->whereJsonContains('contexts', $context)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->exists();
    }

    /** Codes are typed by hand: case, spaces and Arabic digits do not matter. */
    public static function normalize(?string $code): string
    {
        return mb_substr(mb_strtoupper((string) preg_replace('/\s+/u', '', PhoneNumbers::foldDigits((string) $code))), 0, 40);
    }

    private static function phoneKey(?string $phone): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', PhoneNumbers::foldDigits((string) $phone));

        // The last ten digits: 01…, +201… and 00201… are the same line.
        return $digits === '' ? null : substr($digits, -10);
    }

    /**
     * Checks a code against a basket and works out the discount. Writes nothing. `$lock` locks the code's row, so call it
     * with `true` inside the transaction that records the use.
     */
    public static function evaluate(?string $typed, PromoBasket $basket, bool $lock = false): PromoResult
    {
        $code = self::normalize($typed);

        if (! self::enabled()) {
            return PromoResult::refused($code, 'disabled');
        }

        $promo = $code === '' ? null : PromoCode::query()->where('code', $code)->when($lock, fn ($q) => $q->lockForUpdate())->first();
        if ($promo === null) {
            return PromoResult::refused($code, 'not_found');
        }

        $no = fn (string $reason, array $extra = []) => PromoResult::refused($code, $reason, $promo, $extra);

        if (! $promo->is_active) {
            return $no('inactive');
        }
        if ($promo->starts_at?->isFuture()) {
            return $no('not_started');
        }
        if ($promo->ends_at?->isPast()) {
            return $no('expired');
        }
        if (! in_array($basket->context, (array) $promo->contexts, true)) {
            return $no('wrong_context');
        }
        // A store's coupon never reaches anything but its own products, whatever else is written on the row.
        if ($promo->owner_store_id !== null) {
            if ($basket->context !== self::CONTEXT_PRODUCTS) {
                return $no('wrong_context');
            }
            if ($promo->discount_type === PromoCode::TYPE_FREE_SHIPPING) {
                return $no('not_applicable');
            }
        }
        if (filled($promo->channels) && ! in_array($basket->channel, $promo->channels, true)) {
            return $no('wrong_channel');
        }

        // Who: signed in, a current card, named phones.
        if ($promo->audience !== PromoCode::AUDIENCE_ALL && $basket->buyer === null) {
            return $no('sign_in_required');
        }
        if ($promo->audience === PromoCode::AUDIENCE_MEMBERS && ! ($basket->card?->isCurrent() ?? false)) {
            return $no('members_only');
        }
        if (filled($promo->allowed_phones)) {
            // Only a PROVEN phone counts (the signed-in account's, or the one on the card being paid for), never a typed one.
            $proven = array_filter([self::phoneKey($basket->buyer?->phone), $basket->context === self::CONTEXT_MEMBERSHIP ? self::phoneKey($basket->card?->user?->phone) : null]);
            if ($proven === []) {
                return $no('sign_in_required');
            }
            if (array_intersect($proven, array_filter(array_map(self::phoneKey(...), $promo->allowed_phones))) === []) {
                return $no('not_allowed');
            }
        }

        if (filled($promo->member_kinds) && ! in_array($basket->card?->kind() ?? Membership::KIND_INDIVIDUAL, $promo->member_kinds, true)) {
            return $no('wrong_kind');
        }

        $allowedPlans = match ($basket->context) {
            self::CONTEXT_MEMBERSHIP => $promo->membership_plans,
            self::CONTEXT_RELATIVE => $promo->relative_plans,
            default => null,
        };
        if (filled($allowedPlans) && array_diff($basket->plans, $allowedPlans) !== []) {
            return $no('wrong_plan');
        }

        if ($basket->usePoints && ! $promo->allow_with_points) {
            return $no('not_with_points');
        }
        if ($basket->useWallet && ! $promo->allow_with_wallet) {
            return $no('not_with_wallet');
        }
        if ($basket->referralDiscount > 0 && ! $promo->allow_with_referral) {
            return $no('not_with_referral');
        }

        // How often.
        if ($promo->usage_limit !== null && self::uses($promo)->count() >= $promo->usage_limit) {
            return $no('usage_limit');
        }

        $userIds = array_values(array_filter([$basket->buyer?->id, $basket->context === self::CONTEXT_MEMBERSHIP ? $basket->card?->user_id : null]));
        $phones = array_values(array_unique(array_filter([self::phoneKey($basket->phone), self::phoneKey($basket->buyer?->phone)])));

        if ($promo->per_user_limit !== null && ($userIds !== [] || $phones !== [])) {
            $mine = self::uses($promo)->where(fn ($q) => $q->whereIn('user_id', $userIds)->orWhereIn('phone', $phones));
            if ($mine->count() >= $promo->per_user_limit) {
                return $no('user_limit');
            }
        }

        if ($promo->first_purchase_only && self::hasBought($userIds, $phones, $basket->context)) {
            return $no('first_purchase');
        }

        // What it covers.
        $eligible = [];
        foreach ($basket->lines as $i => $line) {
            $matches = $basket->context !== self::CONTEXT_PRODUCTS || self::lineAllowed($promo, $line);
            $eligible[$i] = $matches ? max(0.0, (float) $line['amount']) : 0.0;
        }
        $base = round(array_sum($eligible), 2);

        if ($base <= 0 && ($basket->context === self::CONTEXT_PRODUCTS || $promo->discount_type !== PromoCode::TYPE_FREE_SHIPPING)) {
            return $no('not_applicable');
        }
        if ($promo->min_amount !== null && $base < (float) $promo->min_amount) {
            return $no('min_amount', ['min_amount' => (float) $promo->min_amount]);
        }

        $goods = 0.0;
        $shipping = 0.0;
        $cap = $promo->max_discount === null ? INF : (float) $promo->max_discount;

        if ($promo->discount_type === PromoCode::TYPE_PERCENT) {
            $goods = min(round($base * min(100.0, (float) $promo->value) / 100, 2), $cap);
        } elseif ($promo->discount_type === PromoCode::TYPE_FIXED) {
            $goods = min((float) $promo->value, $base, $cap);
        } else {
            if ($basket->shipping <= 0) {
                return $no('no_shipping');
            }
            $shipping = min($basket->shipping, $cap);
        }

        if ($goods + $shipping <= 0) {
            return $no('not_applicable');
        }

        // The goods discount is shared over the lines it covers (the last one takes the rounding), for the points caps.
        $shares = array_fill(0, count($basket->lines), 0.0);
        $left = round($goods, 2);
        $covered = array_keys(array_filter($eligible, fn ($a) => $a > 0));
        foreach ($covered as $n => $i) {
            $share = $n === count($covered) - 1 ? $left : min($left, round($goods * $eligible[$i] / $base, 2));
            $shares[$i] = $share;
            $left = round($left - $share, 2);
        }

        return PromoResult::accepted($promo, $goods, $shipping, $shares);
    }

    /** The «apply» press: the check plus its log line. */
    public static function check(?string $typed, PromoBasket $basket): PromoResult
    {
        $result = self::evaluate($typed, $basket);
        self::log($result->ok ? 'checked' : 'rejected', $result, $basket);

        return $result;
    }

    /**
     * Takes the code off a just-created order (call it INSIDE the order's transaction, after its lines are saved and
     * BEFORE points and the wallet). Returns the result, or null when no code was typed.
     *
     * @throws PromoRejected  which rolls the whole order back
     */
    public static function applyToOrder(Order $order, ?string $typed, PromoBasket $basket): ?PromoResult
    {
        if (blank($typed)) {
            return null;
        }

        $result = self::evaluate($typed, $basket, true);
        if (! $result->ok) {
            throw new PromoRejected($result, $basket);
        }

        $discount = min($result->discount(), (float) $order->total_amount);

        $order->forceFill([
            'promo_code_id' => $result->promo->id,
            'promo_code' => $result->promo->code,
            'promo_discount' => $discount,
            'total_amount' => round((float) $order->total_amount - $discount, 2),
        ])->save();

        self::redeem($result, $basket, ['order_id' => $order->id], $discount);

        if ((float) $order->total_amount <= 0) {
            // The code paid for all of it: nothing to collect.
            $order->forceFill(['payment_status' => PaymentStatusEnum::ACCEPTED, 'total_paid' => 0, 'paid_at' => now()])->save();
        }

        OrderLog::record($order->id, null, OrderLog::ACTION_UPDATED, null, ['promo_code' => $result->promo->code, 'promo_discount' => $discount]);

        return $result;
    }

    /**
     * Writes the code onto a just-created pending subscription whose `amount` still includes it (call inside the
     * transaction that created it). `amount` becomes what is left to pay.
     *
     * @throws PromoRejected
     */
    public static function applyToSubscription(MembershipSubscription $subscription, ?string $typed, PromoBasket $basket, bool $amountAlreadyReduced = false): ?PromoResult
    {
        if (blank($typed)) {
            return null;
        }

        $result = self::evaluate($typed, $basket, true);
        if (! $result->ok) {
            throw new PromoRejected($result, $basket);
        }

        $discount = min($result->discount(), $basket->subtotal());

        $subscription->forceFill([
            'promo_code_id' => $result->promo->id,
            'promo_code' => $result->promo->code,
            'promo_discount' => $discount,
            'amount' => $amountAlreadyReduced ? $subscription->amount : max(0.0, round((float) $subscription->amount - $discount, 2)),
        ])->save();

        self::redeem($result, $basket, ['membership_subscription_id' => $subscription->id], $discount);

        return $result;
    }

    /** Follows an order: accepted = used; cancelled, refunded, failed, deleted or hidden by the buyer = given back. */
    public static function syncOrder(Order $order): void
    {
        if ($order->promo_code_id === null) {
            return;
        }

        $released = $order->trashed()
            || $order->hidden_by_customer_at !== null
            || in_array($order->payment_status, [PaymentStatusEnum::CANCELED, PaymentStatusEnum::REFUNDED], true)
            || $order->order_status === OrderStatusEnum::FAILED;

        self::move(
            PromoRedemption::query()->where('order_id', $order->id)->first(),
            $released ? PromoRedemption::RELEASED : ($order->payment_status === PaymentStatusEnum::ACCEPTED ? PromoRedemption::USED : PromoRedemption::RESERVED),
        );
    }

    public static function syncSubscription(MembershipSubscription $subscription): void
    {
        if ($subscription->promo_code_id === null) {
            return;
        }

        self::move(
            PromoRedemption::query()->where('membership_subscription_id', $subscription->id)->first(),
            match ($subscription->status) {
                MembershipSubscription::STATUS_ACCEPTED => PromoRedemption::USED,
                MembershipSubscription::STATUS_PENDING => PromoRedemption::RESERVED,
                default => PromoRedemption::RELEASED,
            },
        );
    }

    public static function logRefusal(PromoResult $result, PromoBasket $basket): void
    {
        self::log('rejected', $result, $basket, ['at' => 'purchase']);
    }

    /** A force-deleted order gives its use back (the usage row itself stays). */
    public static function releaseOrder(Order $order): void
    {
        if ($order->promo_code_id !== null) {
            self::move(PromoRedemption::query()->where('order_id', $order->id)->first(), PromoRedemption::RELEASED);
        }
    }

    /** What a client gets back for a check. @return array<string, mixed> */
    public static function payload(PromoResult $result, ?PromoBasket $basket = null): array
    {
        $data = [
            'ok' => $result->ok,
            'code' => $result->code,
            'reason' => $result->reason,
            'message' => $result->ok ? null : self::message($result->reason, $result->context),
            'title' => $result->ok ? $result->promo?->title : null,
            'discount_type' => $result->ok ? $result->promo?->discount_type : null,
            'discount' => $result->discount(),
            'goods_discount' => $result->goodsDiscount,
            'shipping_discount' => $result->shippingDiscount,
            'min_amount' => $result->promo?->min_amount !== null ? (float) $result->promo->min_amount : ($result->context['min_amount'] ?? null),
            'max_discount' => $result->promo?->max_discount !== null ? (float) $result->promo->max_discount : null,
            /* The store the code belongs to (a store's own coupon), so the buyer is told whose it is — refused or not. */
            'coupon_store' => self::storeOf($result->promo),
        ] + $result->context;

        if ($basket !== null) {
            $data['subtotal'] = $basket->subtotal();
            $data['shipping'] = round($basket->shipping, 2);
            $data['total'] = max(0.0, round($basket->subtotal() + $basket->shipping - $result->discount(), 2));
        }

        return $data;
    }

    /** English wording for logs and old clients; the app and the website translate `reason` themselves. */
    public static function message(string $reason, array $context = []): string
    {
        return match ($reason) {
            'disabled' => 'Promo codes are not available right now.',
            'inactive', 'not_found' => 'This code is not valid.',
            'not_started' => 'This code has not started yet.',
            'expired' => 'This code has expired.',
            'usage_limit' => 'This code has been used up.',
            'user_limit' => 'You have already used this code.',
            'pending_order' => 'This code is held by your unpaid order '.($context['order_code'] ?? '').'. Pay it or cancel it first.',
            'wrong_context' => 'This code does not work on this purchase.',
            'wrong_channel' => 'This code does not work here.',
            'min_amount' => 'This code needs a purchase of at least '.($context['min_amount'] ?? 0).' EGP.',
            'not_applicable' => 'This code does not cover what is in your basket.',
            'wrong_plan' => 'This code does not work on this plan.',
            'wrong_kind' => 'This code does not work on this type of membership.',
            'sign_in_required' => 'Sign in to use this code.',
            'members_only' => 'This code is for current card holders.',
            'not_allowed' => 'This code was not issued to your number.',
            'first_purchase' => 'This code is for the first purchase only.',
            'not_with_points' => 'This code cannot be used together with loyalty points.',
            'not_with_wallet' => 'This code cannot be used together with the wallet.',
            'not_with_referral' => 'This code cannot be added to the referral discount.',
            'no_shipping' => 'There is no delivery charge for this code to remove.',
            default => 'This code could not be used.',
        };
    }

    /**
     * What counts against a limit: only purchases that went to the END — paid and handed over (owner 2026-12-01). An open
     * order is recorded but takes nothing; whoever already holds the discount keeps it and may still pay, so more than the
     * limit can complete. Once the limit is reached no NEW purchase gets the code.
     */
    private static function uses(PromoCode $promo): \Illuminate\Database\Eloquent\Builder
    {
        return PromoRedemption::query()->where('promo_redemptions.promo_code_id', $promo->id)->completed();
    }

    /**
     * What a store's OWN coupon took off this order: the whole promo discount when the code is that store's, else 0 (the
     * administration's codes are not charged to a store).
     */
    public static function storeDiscount(Order $order, int $storeId): float
    {
        if ($order->promo_code_id === null || (float) $order->promo_discount <= 0) {
            return 0.0;
        }

        $owner = PromoCode::withTrashed()->whereKey($order->promo_code_id)->value('owner_store_id');

        return $owner !== null && (int) $owner === $storeId ? (float) $order->promo_discount : 0.0;
    }

    /** Whose coupon it is: {id, name} in the request's language; null for the administration's own codes. */
    public static function storeOf(?PromoCode $promo, ?string $locale = null): ?array
    {
        if ($promo === null || $promo->owner_store_id === null) {
            return null;
        }

        $titles = (array) $promo->ownerStore?->getTranslations('title');
        $locale ??= app()->getLocale();

        return [
            'id' => (int) $promo->owner_store_id,
            'name' => (string) (($titles[$locale] ?? null) ?: ($titles['ar'] ?? null) ?: ($titles['en'] ?? null) ?: ''),
        ];
    }

    private static function lineAllowed(PromoCode $promo, array $line): bool
    {
        if ($promo->owner_store_id !== null) {
            return (int) ($line['store_id'] ?? 0) === $promo->owner_store_id
                && (blank($promo->product_ids) || in_array((int) ($line['product_id'] ?? 0), array_map('intval', $promo->product_ids), true));
        }

        // With several restrictions set, a line matching ANY of them is covered.
        $filters = array_filter(['product_id' => $promo->product_ids, 'store_id' => $promo->store_ids, 'product_type_id' => $promo->product_type_ids], 'filled');

        if ($filters === []) {
            return true;
        }

        foreach ($filters as $key => $ids) {
            if (($line[$key] ?? null) !== null && in_array((int) $line[$key], array_map('intval', $ids), true)) {
                return true;
            }
        }

        return false;
    }

    /** Whether this person already completed a purchase of this kind. */
    private static function hasBought(array $userIds, array $phones, string $context): bool
    {
        if ($userIds === [] && $phones === []) {
            return false;
        }

        if ($context === self::CONTEXT_MEMBERSHIP) {
            return MembershipSubscription::query()->where('status', MembershipSubscription::STATUS_ACCEPTED)
                ->whereIn('membership_id', Membership::withTrashed()->whereIn('user_id', $userIds)->select('id'))->exists();
        }

        $source = match ($context) {
            self::CONTEXT_CARDS => PhysicalCard::SOURCE,
            self::CONTEXT_RELATIVE => RelativeFee::SOURCE,
            default => null,
        };

        return Order::query()
            ->where('payment_status', PaymentStatusEnum::ACCEPTED)
            ->when($source, fn ($q) => $q->where('source', $source), fn ($q) => $q->whereNotIn('source', [PhysicalCard::SOURCE, RelativeFee::SOURCE]))
            ->where(function ($q) use ($userIds, $phones) {
                $q->whereIn('user_id', $userIds);
                foreach ($phones as $phone) {
                    $q->orWhere('customer_phone', 'like', '%'.$phone);
                }
            })->exists();
    }

    private static function redeem(PromoResult $result, PromoBasket $basket, array $owner, float $discount): void
    {
        PromoRedemption::query()->create($owner + [
            'promo_code_id' => $result->promo->id,
            'code' => $result->promo->code,
            'context' => $basket->context,
            'status' => PromoRedemption::RESERVED,
            'user_id' => $basket->buyer?->id ?? ($basket->context === self::CONTEXT_MEMBERSHIP ? $basket->card?->user_id : null),
            'name' => $basket->name,
            'phone' => self::phoneKey($basket->phone ?? $basket->buyer?->phone),
            'membership_number' => $basket->card?->membership_number,
            'subtotal' => $basket->subtotal(),
            'discount' => $discount,
            'shipping_discount' => $result->shippingDiscount,
            'channel' => $basket->channel,
            'ip_address' => $basket->ip,
        ]);

        self::log('reserved', $result, $basket, $owner + ['discount' => $discount]);
    }

    private static function move(?PromoRedemption $redemption, string $status): void
    {
        if ($redemption === null || $redemption->status === $status) {
            return;
        }

        DB::transaction(function () use ($redemption, $status) {
            $redemption->update([
                'status' => $status,
                'used_at' => $status === PromoRedemption::USED ? now() : $redemption->used_at,
                'released_at' => $status === PromoRedemption::RELEASED ? now() : null,
            ]);

            PromoLog::record([
                'promo_code_id' => $redemption->promo_code_id, 'code' => $redemption->code, 'action' => $status,
                'context' => $redemption->context, 'user_id' => $redemption->user_id, 'phone' => $redemption->phone,
                'details' => array_filter(['order_id' => $redemption->order_id, 'membership_subscription_id' => $redemption->membership_subscription_id]),
            ]);
        });
    }

    private static function log(string $action, PromoResult $result, PromoBasket $basket, array $details = []): void
    {
        PromoLog::record([
            'promo_code_id' => $result->promo?->id,
            'code' => $result->code,
            'action' => $action,
            'reason' => $result->reason,
            'context' => $basket->context,
            'user_id' => $basket->buyer?->id,
            'phone' => self::phoneKey($basket->phone ?? $basket->buyer?->phone),
            'channel' => $basket->channel,
            'ip_address' => $basket->ip,
            'details' => $details + ['subtotal' => $basket->subtotal(), 'discount' => $result->discount()],
        ]);
    }
}

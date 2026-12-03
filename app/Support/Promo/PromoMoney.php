<?php

namespace App\Support\Promo;

use App\Models\PromoRedemption;
use Illuminate\Database\Eloquent\Builder;

/**
 * The money behind the COMPLETED uses (paid and handed over) of promo codes.
 *
 * `sales` = value of what was bought (without delivery), `shipping` = delivery charged before any code,
 * `given` = everything the codes took off, `shipping_given` = the delivery part of it, `collected` = real money that
 * came in (never loyalty points or wallet money).
 */
final class PromoMoney
{
    private const SELECT = 'COUNT(*) as completed,
        COALESCE(SUM(promo_redemptions.subtotal),0) as sales,
        COALESCE(SUM(orders.delivery_price),0) as shipping,
        COALESCE(SUM(promo_redemptions.discount),0) as given,
        COALESCE(SUM(promo_redemptions.shipping_discount),0) as shipping_given,
        COALESCE(SUM(CASE WHEN orders.id IS NOT NULL
            THEN GREATEST(orders.total_amount - orders.wallet_amount - orders.points_amount, 0)
            ELSE membership_subscriptions.amount END),0) as collected';

    /**
     * @param  Builder<PromoRedemption>|null  $uses  narrows the uses counted
     * @return array{completed: int, sales: float, shipping: float, given: float, shipping_given: float, collected: float}
     */
    public static function totals(?Builder $uses = null): array
    {
        return self::shape(self::query($uses)->selectRaw(self::SELECT)->toBase()->first());
    }

    /**
     * @param  list<int>  $codeIds
     * @return array<int, array<string, int|float>> keyed by promo code id; a code with nothing completed is absent
     */
    public static function perCode(array $codeIds): array
    {
        return self::query(PromoRedemption::query()->whereIn('promo_redemptions.promo_code_id', $codeIds))
            ->selectRaw('promo_redemptions.promo_code_id as code_id, '.self::SELECT)->groupBy('promo_redemptions.promo_code_id')->toBase()->get()
            ->mapWithKeys(fn ($row) => [(int) $row->code_id => self::shape($row)])->all();
    }

    /** @return array{completed: int, sales: float, shipping: float, given: float, shipping_given: float, collected: float} */
    public static function none(): array
    {
        return self::shape(null);
    }

    /** What one use brought in and was charged for delivery. @return array{shipping: float, collected: float} */
    public static function of(PromoRedemption $use): array
    {
        return [
            'shipping' => (float) ($use->order?->delivery_price ?? 0),
            'collected' => $use->order ? $use->order->amountDue() : (float) ($use->subscription?->amount ?? 0),
        ];
    }

    private static function query(?Builder $uses): Builder
    {
        return ($uses ?? PromoRedemption::query())->completed()
            ->leftJoin('orders', 'orders.id', '=', 'promo_redemptions.order_id')
            ->leftJoin('membership_subscriptions', 'membership_subscriptions.id', '=', 'promo_redemptions.membership_subscription_id');
    }

    private static function shape(?object $row): array
    {
        $out = ['completed' => (int) ($row->completed ?? 0)];
        foreach (['sales', 'shipping', 'given', 'shipping_given', 'collected'] as $key) {
            $out[$key] = round((float) ($row->{$key} ?? 0), 2);
        }

        return $out;
    }
}

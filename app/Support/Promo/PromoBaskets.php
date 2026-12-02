<?php

namespace App\Support\Promo;

use App\Enums\Contact\ContactChannelEnum;
use App\Models\Membership;
use App\Models\Product;
use App\Models\User;
use App\Support\PromoCodes;
use Illuminate\Http\Request;

/** The one shape each purchase takes for a promo code — shared by the «apply» check and by the purchase itself. */
final class PromoBaskets
{
    /** @return array{amount: float, product_id: int, store_id: ?int, product_type_id: ?int} */
    public static function productLine(Product $product, float $amount): array
    {
        return ['amount' => $amount, 'product_id' => $product->id, 'store_id' => $product->store_id, 'product_type_id' => $product->product_type_id];
    }

    public static function products(array $lines, float $shipping, ?User $buyer, ?string $membershipNumber, ?string $phone, ?string $name, string $channel, bool $usePoints, bool $useWallet, ?string $ip): PromoBasket
    {
        return new PromoBasket(
            PromoCodes::CONTEXT_PRODUCTS, $lines, $shipping, [], $buyer, $phone,
            // The signed-in buyer's own card decides «members only» — never a typed number.
            $buyer?->memberships()->latest('id')->first(),
            $channel, $usePoints, $useWallet, 0.0, $name, $ip,
        );
    }

    public static function physicalCards(float $subtotal, float $shipping, User $user, ?Membership $card, ?string $phone, ?string $name, string $channel, bool $usePoints, bool $useWallet, ?string $ip): PromoBasket
    {
        return new PromoBasket(PromoCodes::CONTEXT_CARDS, [['amount' => $subtotal]], $shipping, [], $user, $phone ?: $user->phone, $card, $channel, $usePoints, $useWallet, 0.0, $name ?: $user->name, $ip);
    }

    /** @param list<float> $prices  one per relative paid for */
    public static function relativeFee(array $prices, string $plan, User $user, ?Membership $card, string $channel, bool $usePoints, bool $useWallet, ?string $ip): PromoBasket
    {
        return new PromoBasket(PromoCodes::CONTEXT_RELATIVE, array_map(fn (float $p) => ['amount' => $p], $prices), 0.0, [$plan], $user, $user->phone, $card, $channel, $usePoints, $useWallet, 0.0, $user->name, $ip);
    }

    /** @param array{key: string, price: float, months: int} $plan  its price AFTER any referral discount */
    public static function membership(Membership $membership, array $plan, ?User $buyer, ?Request $request, bool $usePoints = false, bool $useWallet = false, float $referralDiscount = 0.0): PromoBasket
    {
        return new PromoBasket(
            PromoCodes::CONTEXT_MEMBERSHIP, [['amount' => (float) $plan['price']]], 0.0, [$plan['key']], $buyer, $membership->user?->phone, $membership,
            $request ? ContactChannelEnum::fromRequest($request)->value : 'website',
            $usePoints, $useWallet, $referralDiscount, $membership->user?->name, $request?->ip(),
        );
    }
}

<?php

namespace App\Support\Promo;

use App\Models\Membership;
use App\Models\User;

/**
 * What a code is being tried on, built by the SERVER from its own prices (never from figures a client sent).
 */
final class PromoBasket
{
    /**
     * @param  string  $context  products | physical_cards | membership | relative_fee
     * @param  list<array{amount: float, product_id?: ?int, store_id?: ?int, product_type_id?: ?int}>  $lines  the goods being paid for
     * @param  float  $shipping  delivery charged (never the cash-on-delivery fee, which no code touches)
     * @param  list<string>  $plans  the membership / relative plans bought
     * @param  ?User  $buyer  who is signed in (null = guest)
     * @param  ?string  $phone  the phone on the order / card (used for per-person limits)
     * @param  ?Membership  $card  the buyer's card (or the card being paid for)
     */
    public function __construct(
        public readonly string $context,
        public readonly array $lines,
        public readonly float $shipping = 0.0,
        public readonly array $plans = [],
        public readonly ?User $buyer = null,
        public readonly ?string $phone = null,
        public readonly ?Membership $card = null,
        public readonly string $channel = 'website',
        public readonly bool $usePoints = false,
        public readonly bool $useWallet = false,
        public readonly float $referralDiscount = 0.0,
        public readonly ?string $name = null,
        public readonly ?string $ip = null,
    ) {}

    public function subtotal(): float
    {
        return round(array_sum(array_column($this->lines, 'amount')), 2);
    }
}

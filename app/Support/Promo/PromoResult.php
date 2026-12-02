<?php

namespace App\Support\Promo;

use App\Models\PromoCode;

/** The answer to «may this code be used here, and what does it take off». */
final class PromoResult
{
    /**
     * @param  float  $goodsDiscount  pounds off the goods
     * @param  float  $shippingDiscount  pounds off delivery
     * @param  list<float>  $lineDiscounts  the goods discount shared over the basket's lines, in order
     * @param  array<string, mixed>  $context  extra facts a refusal carries (`min_amount`, `order_code`)
     */
    private function __construct(
        public readonly bool $ok,
        public readonly string $code,
        public readonly ?string $reason = null,
        public readonly ?PromoCode $promo = null,
        public readonly float $goodsDiscount = 0.0,
        public readonly float $shippingDiscount = 0.0,
        public readonly array $lineDiscounts = [],
        public readonly array $context = [],
    ) {}

    public static function refused(string $code, string $reason, ?PromoCode $promo = null, array $context = []): self
    {
        return new self(false, $code, $reason, $promo, context: $context);
    }

    public static function accepted(PromoCode $promo, float $goods, float $shipping, array $lineDiscounts): self
    {
        return new self(true, $promo->code, null, $promo, round($goods, 2), round($shipping, 2), $lineDiscounts);
    }

    public function discount(): float
    {
        return round($this->goodsDiscount + $this->shippingDiscount, 2);
    }
}

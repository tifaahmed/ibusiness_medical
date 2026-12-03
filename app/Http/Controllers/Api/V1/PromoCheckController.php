<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Order\PaymentTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Support\MembershipDiscounts;
use App\Support\OrderShipping;
use App\Support\PhysicalCard;
use App\Support\Promo\PromoBasket;
use App\Support\Promo\PromoBaskets;
use App\Support\Promo\PromoResult;
use App\Support\PromoCodes;
use App\Support\Referrals;
use App\Support\RelativeFee;
use App\Support\ShopDelivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * What a typed promo code would take off a purchase, priced here exactly as the purchase itself will price it. The client
 * sends WHAT is being bought, never a price. Always 200 with `ok`; the same check runs again when the purchase is made.
 */
class PromoCheckController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60'],
            'context' => ['required', Rule::in(PromoCodes::CONTEXTS)],
            // products
            'items' => ['required_if:context,products', 'array', 'max:60'],
            'items.*.slug' => ['required', 'string', 'max:190'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'customer_governorate' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:32'],
            'membership_number' => ['nullable', 'string', 'max:64'],
            // physical cards
            'cards' => ['required_if:context,physical_cards', 'integer', 'min:1', 'max:500'],
            // membership / relative fee
            'plan' => ['nullable', Rule::in(['year', 'half', 'month'])],
            'relative_ids' => ['required_if:context,relative_fee', 'array', 'max:15'],
            'relative_ids.*' => ['integer'],
            'use_points' => ['nullable', 'boolean'],
            'use_wallet' => ['nullable', 'boolean'],
            'buyer_ip' => ['nullable', 'ip'],
        ]);

        $basket = $this->basket($request, $data);

        if (! $basket instanceof PromoBasket) {
            $result = PromoResult::refused(PromoCodes::normalize($data['code']), $basket);

            return response()->json(['data' => PromoCodes::payload($result)]);
        }

        return response()->json(['data' => PromoCodes::payload(PromoCodes::check($data['code'], $basket), $basket)]);
    }

    /** The basket, or the reason there is none. */
    private function basket(Request $request, array $data): PromoBasket|string
    {
        $user = $request->user('sanctum');
        $channel = $request->is('api/*/partner/*') ? 'website' : 'mobile';
        $ip = $data['buyer_ip'] ?? $request->ip();
        $points = (bool) ($data['use_points'] ?? false);
        $wallet = (bool) ($data['use_wallet'] ?? false);

        if ($data['context'] === PromoCodes::CONTEXT_PRODUCTS) {
            $quantities = [];
            foreach ($data['items'] as $row) {
                $quantities[$row['slug']] = ($quantities[$row['slug']] ?? 0) + (int) $row['quantity'];
            }
            $memberPrice = Membership::earnsMemberPrice($data['membership_number'] ?? null);
            $products = Product::query()->with('store')->whereIn('slug', array_keys($quantities))->where('is_purchasable', true)->get()->keyBy('slug');

            $lines = [];
            $promoLines = [];
            foreach ($quantities as $slug => $quantity) {
                if ($product = $products->get($slug)) {
                    $line = OrderProduct::fromProduct($product, $quantity, $memberPrice);
                    $lines[] = $line;
                    $promoLines[] = PromoBaskets::productLine($product, (float) $line->line_total);
                }
            }
            if ($lines === []) {
                return 'not_applicable';
            }
            $delivery = OrderShipping::totals(OrderShipping::plan(collect($lines), $data['customer_governorate'] ?? null, ShopDelivery::current()));

            return PromoBaskets::products($promoLines, (float) $delivery['delivery_price'], $user, $data['membership_number'] ?? null,
                $data['customer_phone'] ?? $user?->phone, $user?->name, $channel, $points, $wallet, $ip);
        }

        // Everything else is bought on a card. A membership may also be paid for from a card's public page, by its number.
        $card = $user?->memberships()->latest('id')->first();
        if ($data['context'] === PromoCodes::CONTEXT_MEMBERSHIP && filled($data['membership_number'] ?? null)) {
            // Paying from a card's public page: that card, with nobody signed in — exactly as the payment itself sees it.
            $card = Membership::visible()->matchingNumber($data['membership_number'])->first();
            $user = null;
        }
        if ($card === null) {
            return 'sign_in_required';
        }

        if ($data['context'] === PromoCodes::CONTEXT_MEMBERSHIP) {
            $plan = MembershipDiscounts::plan($card, $data['plan'] ?? null);

            return $plan === null ? 'wrong_plan' : PromoBaskets::membership($card, $plan, $user, $request, $points, $wallet, Referrals::pendingDiscount($card, $plan['key']));
        }

        if ($user === null) {
            return 'sign_in_required';
        }

        if ($data['context'] === PromoCodes::CONTEXT_CARDS) {
            return PromoBaskets::physicalCards(round($data['cards'] * PhysicalCard::price(), 2), PhysicalCard::shipping(), $user, $card, $user->phone, $user->name, $channel, $points, $wallet, $ip);
        }

        // Relative fee: only the caller's own relatives (or the caller, when a relative pays for themself).
        $planKey = ($data['plan'] ?? null) ?: RelativeFee::PLAN_YEAR;
        $mine = $card->isRelative() ? collect([$card]) : $card->relatives()->get();
        $prices = [];
        foreach ($mine->whereIn('id', $data['relative_ids']) as $relative) {
            if ($plan = RelativeFee::plan($planKey, $relative)) {
                $prices[] = (float) $plan['price'];
            }
        }

        return $prices === [] ? 'not_applicable' : PromoBaskets::relativeFee($prices, $planKey, $user, $card, $channel, $points, $wallet, $ip);
    }
}

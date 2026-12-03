<?php

namespace App\Support;

use App\Enums\FamilyMember\ApprovalStatusEnum;
use App\Models\Membership;
use App\Models\MembershipSubscription;
use App\Models\User;
use App\Services\Otp\RegistrationProgress;

/**
 * The state of a card as every client draws it: one shape for the scan page,
 * the app and the website, so none of them re-derives "is it expired".
 *
 * Two audiences. {@see self::forCard()} is safe to show to whoever scans the
 * QR code — no name, phone or ID. {@see self::forMember()} adds what only the
 * signed-in owner sees: profile progress, relatives and open payments.
 */
final class MembershipStatus
{
    /**
     * @return array<string, mixed>
     */
    public static function forCard(?Membership $membership): array
    {
        $state = $membership?->state() ?? 'none';
        $expired = in_array($state, [Membership::STATE_TRIAL_EXPIRED, Membership::STATE_EXPIRED], true);
        $kind = $membership?->kind() ?? Membership::KIND_INDIVIDUAL;

        return [
            'state' => $state,
            'is_trial' => (bool) $membership?->isTrial(),
            /* True for a trial that ran out AND a paid card that lapsed: both get the big red sign. */
            'expired' => $expired,
            'valid' => in_array($state, [Membership::STATE_TRIAL, Membership::STATE_ACTIVE], true),
            /* individual | company: which price list `plans` is. */
            'member_kind' => $kind,
            'expires_on' => $membership?->expiration_date?->toDateString(),
            /* While on a trial `days_left` counts to the TRIAL's end date; otherwise to the membership's expiry. */
            'days_left' => $membership === null ? 0 : ($membership->isTrial() ? $membership->trialDaysLeft() : $membership->daysLeft()),
            'trial_ends_on' => $membership?->isTrial() ? $membership->trialEndsOn()?->toDateString() : null,
            'price' => MembershipPlan::price(),
            'months' => MembershipPlan::months(),
            /* Length of a NEW free trial card in days (admin setting `membership_trial_days`); clients only print it. */
            'trial_days' => MembershipPlan::trialDays(),
            /* Every plan on sale — `year` and/or `half` — each with its price and months; draw these and send back `plan`. */
            'plans' => array_map(
                fn (array $plan) => $plan + ['discounted_price' => Referrals::apply($plan['price'], $membership, $plan['key']), 'referral_discount' => Referrals::pendingDiscount($membership, $plan['key'])],
                MembershipPlan::plans($kind),
            ),
            /* Pounds a referral takes off the first subscription (0 = none); `plans[].discounted_price` is the price after it. */
            'referral_discount' => Referrals::pendingDiscount($membership),
            /* Whether "buy now with Paymob" may be drawn; the contact options are always available. */
            'can_pay_online' => MembershipPlan::canPayOnline($kind),
            /* Draw the «promo code» field on the pay screen. */
            'promo_enabled' => PromoCodes::offered(PromoCodes::CONTEXT_MEMBERSHIP),
            /* Every way of paying the admin has switched on, in display order; draw exactly these. */
            'payment_methods' => PaymentMethods::subscriptionMethods(),
            /* Which online buttons to draw: `card`, `wallet` or both (empty when it cannot be sold online). */
            'online_channels' => MembershipPlan::canPayOnline($kind) ? PaymentMethods::onlineChannels(PaymentMethods::CONTEXT_MEMBERSHIP) : [],
            'contact' => ShopContact::current(),
            /* False = the admin switched the card's back off: show the FRONT only, draw no flip and never ask for `/card/back` (it answers 404). */
            'card_has_back' => $membership === null ? true : \App\Services\CardGenerationService::hasBackFor($membership),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function forMember(User $user): array
    {
        $membership = $user->memberships()->latest('id')->first();
        $base = self::forCard($membership);

        $relatives = $membership?->relatives()->get(['id', 'approval_status', 'is_active']) ?? collect();
        $counted = $relatives->filter(fn ($r) => $r->approval_status !== ApprovalStatusEnum::REJECTED->value)->count();

        $open = $membership?->subscriptions()
            ->where('status', MembershipSubscription::STATUS_PENDING)
            ->latest('id')
            ->first(['id', 'method', 'amount', 'created_at']);

        return $base + [
            'has_card' => $membership !== null && $base['state'] !== Membership::STATE_PENDING,
            /* Sign-in password: whether one is set, and whether this account may have one (staff accounts may not). */
            'has_password' => $user->hasMemberPassword(),
            'can_set_password' => $user->canUseMemberPassword(),
            'phone_verified' => $user->phone_verified_at !== null,
            /* A relative sees their family's card but cannot add relatives; paying makes them a primary member. */
            'member_type' => $membership?->isRelative() ? Membership::TYPE_RELATIVE : Membership::TYPE_PRIMARY,
            'is_relative' => $membership?->isRelative() ?? false,
            'can_upgrade' => ($membership?->isRelative() ?? false) && MembershipPlan::plans($membership->kind()) !== [],
            'had_family' => $membership?->former_parent_membership_id !== null,
            'membership_number' => $membership?->membership_number,
            'slug' => $membership?->slug,
            'progress' => app(RegistrationProgress::class)->for($user),
            'relatives' => [
                'count' => $counted,
                'pending' => $relatives->filter(fn ($r) => $r->approval_status === ApprovalStatusEnum::PENDING->value)->count(),
                'max' => MembershipPlan::MAX_RELATIVES,
                /* No ceiling any more: clients say «any number» and never count down. */
                'unlimited' => true,
                /* First-degree only: parents, spouse, children. Said once here so no client words it differently. */
                'degree' => 'first',
                /* Kept for old builds, always false: since 2026-11-17 a trial card takes relatives too (they try with it). */
                'must_contact_support' => false,
                'can_add' => $membership !== null
                    && ! $membership->isRelative()
                    && $base['valid'],
            ],
            'open_subscription' => $open === null ? null : [
                'id' => $open->id,
                'method' => $open->method,
                'amount' => (float) $open->amount,
                'created_at' => $open->created_at?->toAtomString(),
            ],
        ];
    }
}

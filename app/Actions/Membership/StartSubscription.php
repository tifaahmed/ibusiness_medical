<?php

namespace App\Actions\Membership;

use App\Actions\Contact\RecordContactMessageAction;
use App\Actions\Payment\StartPaymobPayment;
use App\Enums\Contact\ContactChannelEnum;
use App\Enums\Contact\ContactSourceEnum;
use App\Models\MemberLog;
use App\Models\Membership;
use App\Models\MembershipSubscription;
use App\Services\Paymob\PaymobClient;
use App\Services\Paymob\PaymobException;
use App\Support\MembershipDiscounts;
use App\Support\MembershipPlan;
use App\Support\PaymentMethods;
use App\Support\Promo\PromoBasket;
use App\Support\Promo\PromoBaskets;
use App\Support\Promo\PromoRejected;
use App\Support\PromoCodes;
use App\Support\Referrals;
use App\Support\WalletPayments;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A member (or someone holding their card) starts paying for the membership.
 *
 *  - `paymob`: opens a hosted checkout and returns its URL. The card is only
 *    extended when a SIGNED callback says the money arrived.
 *  - `cash_on_delivery`, `vodafone_cash`, `instapay`: records a pending payment
 *    and rings customer services through the contact inbox. Vodafone Cash and
 *    Instapay carry a receipt, which is a claim an admin checks — it extends
 *    nothing by itself.
 */
class StartSubscription
{
    public function __construct(private readonly RecordContactMessageAction $inbox) {}

    /**
     * @param  list<UploadedFile>  $receipts
     * @return array{subscription: MembershipSubscription, checkout_url: ?string, client_secret: ?string, public_key: ?string, form: ?string}
     *
     * @throws ValidationException
     * @throws PaymobException
     */
    public function handle(Membership $membership, string $method, ?string $email, ?string $returnUrl, array $receipts, ?string $reference, ?Request $request = null): array
    {
        if (! in_array($method, MembershipSubscription::methods(), true)) {
            throw ValidationException::withMessages(['method' => ['Unknown payment method.']]);
        }

        // A relative on a PAID, current card pays the relative fee (5 a month / 60 a year); only one whose card has not paid buys a full plan.
        if ($membership->isRelative() && $membership->governingCard()->state() === Membership::STATE_ACTIVE) {
            throw ValidationException::withMessages(['plan' => ['Your card is paid: renew your relative subscription instead.']]);
        }

        if ($method === MembershipSubscription::METHOD_WALLET) {
            return $this->withWallet($membership, $request);
        }

        if (! in_array($method, PaymentMethods::subscriptionMethods(), true)) {
            throw ValidationException::withMessages(['method' => ['This payment method is not available right now. Please contact customer service.']]);
        }

        if ($method === MembershipSubscription::METHOD_PAYMOB && ! PaymentMethods::channelAllowed($request?->input('paymob_channel'), PaymentMethods::CONTEXT_MEMBERSHIP)) {
            throw ValidationException::withMessages(['method' => ['This way of paying online is not available right now.']]);
        }

        /* The plan chosen (`plan` = year|half|month). A plan that is not on sale is refused, never silently swapped for another price. */
        $plan = MembershipPlan::find($request?->input('plan'), $membership->isRelative() ? Membership::KIND_INDIVIDUAL : $membership->kind());
        if ($plan === null) {
            throw ValidationException::withMessages(['plan' => ['This subscription plan is not available right now.']]);
        }

        /* A member brought by another gets the referral discount off the FIRST subscription (never below 1 pound). */
        $referral = Referrals::pendingDiscount($membership, $plan['key']);
        $plan['price'] = Referrals::apply($plan['price'], $membership, $plan['key']);

        /*
         * Points and the wallet only on a press (`use_points`, `use_wallet`). An older payment still holding such a discount (or a
         * promo code) is cancelled first (the points / wallet money / code use go back), so a new attempt starts from the real price.
         */
        $this->releaseHeld($membership);

        $user = $request?->user();
        $press = $user !== null && (int) $membership->user_id === (int) $user->id && ($request->boolean('use_points') || $request->boolean('use_wallet'));

        /* The promo code comes off the plan first; points and the wallet pay what is left. An unusable code refuses the payment. */
        $code = $request?->input('promo_code');
        $basket = null;
        $due = (float) $plan['price'];
        if (filled($code)) {
            $basket = PromoBaskets::membership($membership, $plan, $user, $request, $press && $request->boolean('use_points'), $press && $request->boolean('use_wallet'), $referral);
            $checked = PromoCodes::evaluate($code, $basket);
            if (! $checked->ok) {
                throw new PromoRejected($checked, $basket);
            }
            $due = max(0.0, round($due - $checked->discount(), 2));
        }

        $quote = $press && $due > 0 ? MembershipDiscounts::quote($user, $due, $request->boolean('use_points'), $request->boolean('use_wallet')) : null;

        if ($quote !== null && ($quote['points_used'] > 0 || $quote['wallet_amount'] > 0)) {
            return $this->discounted($membership, $user, $method, $email, $returnUrl, $receipts, $reference, $request, $plan, $quote['due'], $code, $basket, $due);
        }

        if ($basket !== null) {
            return $this->withPromo($membership, $method, $email, $returnUrl, $receipts, $reference, $request, $plan, $due, $code, $basket);
        }

        if (in_array($method, MembershipSubscription::RECEIPT_METHODS, true) && $receipts === []) {
            throw ValidationException::withMessages(['receipt' => ['Please attach the transfer receipt.']]);
        }

        return $method === MembershipSubscription::METHOD_PAYMOB
            ? $this->online($membership, $email, $returnUrl, $request, $plan)
            : $this->throughCustomerServices($membership, $method, $email, $receipts, $reference, $request, $plan);
    }

    /**
     * A payment with points and / or wallet money taken off. `amount` is what is left in real money; when nothing is left the card
     * is activated at once (no gateway, no receipt). A gateway that cannot be reached gives the discount back straight away.
     *
     * @param  list<UploadedFile>  $receipts
     * @param  array{key: string, price: float, months: int}  $plan
     */
    private function discounted(Membership $membership, \App\Models\User $user, string $method, ?string $email, ?string $returnUrl, array $receipts, ?string $reference, ?Request $request, array $plan, float $due, ?string $code = null, ?PromoBasket $basket = null, ?float $afterPromo = null): array
    {
        if ($due > 0 && in_array($method, MembershipSubscription::RECEIPT_METHODS, true) && $receipts === []) {
            throw ValidationException::withMessages(['receipt' => ['Please attach the transfer receipt.']]);
        }

        $subscription = DB::transaction(function () use ($membership, $user, $plan, $method, $request, $email, $reference, $code, $basket, $afterPromo) {
            $subscription = MembershipDiscounts::open($membership, $user, $basket === null ? $plan : ['price' => $afterPromo] + $plan, $method, $request->boolean('use_points'), $request->boolean('use_wallet'), [
                'email' => $email,
                'reference' => $reference,
                'channel' => $request ? ContactChannelEnum::fromRequest($request)->value : null,
                'ip_address' => $request?->ip(),
            ]);

            if ($basket !== null) {
                PromoCodes::applyToSubscription($subscription, $code, $basket, amountAlreadyReduced: true);
            }

            return $subscription;
        });

        return $this->settle($subscription, $membership, $method, $email, $returnUrl, $receipts, $reference, $request, $plan);
    }

    /** A payment with a promo code and nothing else taken off. @param array{key: string, price: float, months: int} $plan */
    private function withPromo(Membership $membership, string $method, ?string $email, ?string $returnUrl, array $receipts, ?string $reference, ?Request $request, array $plan, float $due, string $code, PromoBasket $basket): array
    {
        if ($due > 0 && in_array($method, MembershipSubscription::RECEIPT_METHODS, true) && $receipts === []) {
            throw ValidationException::withMessages(['receipt' => ['Please attach the transfer receipt.']]);
        }

        $subscription = DB::transaction(function () use ($membership, $method, $email, $reference, $request, $plan, $code, $basket) {
            $subscription = $membership->subscriptions()->create([
                'method' => $method, 'status' => MembershipSubscription::STATUS_PENDING,
                'amount' => $plan['price'], 'months' => $plan['months'], 'reference' => $reference, 'email' => $email,
                'channel' => $request ? ContactChannelEnum::fromRequest($request)->value : null, 'ip_address' => $request?->ip(),
            ]);
            PromoCodes::applyToSubscription($subscription, $code, $basket);

            return $subscription;
        });

        return $this->settle($subscription, $membership, $method, $email, $returnUrl, $receipts, $reference, $request, $plan);
    }

    /**
     * A prepared payment: nothing left = the card is activated at once; else it goes to the gateway (which gives the discounts
     * back if it cannot be reached) or to customer services.
     *
     * @param  list<UploadedFile>  $receipts
     * @param  array{key: string, price: float, months: int}  $plan
     */
    private function settle(MembershipSubscription $subscription, Membership $membership, string $method, ?string $email, ?string $returnUrl, array $receipts, ?string $reference, ?Request $request, array $plan): array
    {
        if ((float) $subscription->amount <= 0) {
            app(ActivateSubscription::class)->handle($subscription);

            return ['subscription' => $subscription->fresh(), 'checkout_url' => null, 'client_secret' => null, 'public_key' => null, 'form' => null];
        }

        $plan['price'] = (float) $subscription->amount;

        if ($method === MembershipSubscription::METHOD_PAYMOB) {
            try {
                return $this->online($membership, $email, $returnUrl, $request, $plan, $subscription);
            } catch (PaymobException $exception) {
                $subscription->update(['status' => MembershipSubscription::STATUS_CANCELED]);

                throw $exception;
            }
        }

        return $this->throughCustomerServices($membership, $method, $email, $receipts, $reference, $request, $plan, $subscription);
    }

    private function releaseHeld(Membership $membership): void
    {
        $membership->subscriptions()->where('status', MembershipSubscription::STATUS_PENDING)
            ->where(fn ($q) => $q->where('points_used', '>', 0)->orWhere('wallet_amount', '>', 0)->orWhere('promo_discount', '>', 0))
            ->get()->each(fn (MembershipSubscription $old) => $old->update(['status' => MembershipSubscription::STATUS_CANCELED]));
    }

    /** The yearly plan bought from the member's own wallet; needs the whole price there. Only the signed-in owner of the card can do it. */
    private function withWallet(Membership $membership, ?Request $request): array
    {
        $user = $request?->user();

        if ($user === null || (int) $membership->user_id !== (int) $user->id) {
            throw ValidationException::withMessages(['method' => ['Sign in to pay from your wallet.']]);
        }

        if ($request->input('plan', 'year') !== 'year') {
            throw ValidationException::withMessages(['plan' => ['The wallet pays for the yearly plan.']]);
        }

        $this->releaseHeld($membership);

        $result = WalletPayments::buyMembership($membership, $user, $request->input('promo_code'), $request);
        if (! $result['ok']) {
            throw ValidationException::withMessages(['method' => [[
                'disabled' => 'Paying from the wallet is not available right now.',
                'no_plan' => 'This subscription plan is not available right now.',
                'not_enough' => 'Your wallet does not hold the whole price. Top it up first.',
            ][$result['reason']] ?? 'The wallet could not be used.']]);
        }

        return ['subscription' => $result['subscription'], 'checkout_url' => null, 'client_secret' => null, 'public_key' => null, 'form' => null];
    }

    /** @param array{key: string, price: float, months: int} $plan */
    private function online(Membership $membership, ?string $email, ?string $returnUrl, ?Request $request, array $plan, ?MembershipSubscription $prepared = null): array
    {
        /* A new attempt on the same open payment, rather than a pile of abandoned ones. */
        $subscription = $prepared ?? $membership->subscriptions()
            ->where('method', MembershipSubscription::METHOD_PAYMOB)
            ->where('status', MembershipSubscription::STATUS_PENDING)
            ->latest('id')->first()
            ?? $membership->subscriptions()->create([
                'method' => MembershipSubscription::METHOD_PAYMOB,
                'status' => MembershipSubscription::STATUS_PENDING,
                'amount' => $plan['price'],
                'months' => $plan['months'],
                'email' => $email,
                'channel' => $request ? ContactChannelEnum::fromRequest($request)->value : null,
                'ip_address' => $request?->ip(),
            ]);

        /*
         * Nothing is paid on an open attempt yet, so it follows today's price: a
         * reused payment kept the amount it was opened with, and a price edited in
         * between was charged at the old figure.
         */
        $price = $plan['price'];
        $months = $plan['months'];
        if ((float) $subscription->amount !== $price || (int) $subscription->months !== $months) {
            $subscription->forceFill(['amount' => $price, 'months' => $months])->save();
        }

        if (filled($email) && $subscription->email !== $email) {
            $subscription->forceFill(['email' => $email])->save();
        }

        $reference = $subscription->nextPaymobReference();
        $key = StartPaymobPayment::returnKey('SUB'.$subscription->id);

        $allowed = StartPaymobPayment::allowedReturnUrl($returnUrl);
        if ($allowed !== null) {
            Cache::put($key, $allowed, now()->addHours(48));
        }

        $client = new PaymobClient(null, $request);

        try {
            $intention = $client->createSubscriptionIntention(
                $subscription,
                $reference,
                route('api.v1.paymob.callback'),
                route('api.v1.paymob.return', ['code' => 'SUB'.$subscription->id]),
            );
        } catch (PaymobException $exception) {
            $subscription->forceFill([
                'paymob_attempts' => $subscription->paymob_attempts + 1,
                'paymob_reference' => $reference,
                'paymob_response_code' => 'intention_failed',
            ])->save();

            throw $exception;
        }

        $subscription->forceFill([
            'paymob_attempts' => $subscription->paymob_attempts + 1,
            'paymob_reference' => $reference,
            'paymob_order_id' => $intention['intention_id'] ?? $subscription->paymob_order_id,
        ])->save();

        MemberLog::record($membership->id, null, MemberLog::ACTION_UPDATED, null, [
            'subscription_id' => $subscription->id,
            'event' => 'payment_opened',
            'method' => MembershipSubscription::METHOD_PAYMOB,
            'amount' => (float) $subscription->amount,
            'correlation_id' => $client->correlationId,
        ], $request);

        return [
            'subscription' => $subscription,
            'checkout_url' => $intention['checkout_url'],
            'client_secret' => $intention['client_secret'],
            'public_key' => config('services.paymob.public_key'),
            'form' => $intention['form'],
        ];
    }

    /** @param list<UploadedFile> $receipts */
    /** @param array{key: string, price: float, months: int} $plan */
    private function throughCustomerServices(Membership $membership, string $method, ?string $email, array $receipts, ?string $reference, ?Request $request, array $plan, ?MembershipSubscription $prepared = null): array
    {
        $subscription = $prepared ?? $membership->subscriptions()
            ->where('method', $method)
            ->where('status', MembershipSubscription::STATUS_PENDING)
            ->latest('id')->first()
            ?? $membership->subscriptions()->create([
                'method' => $method,
                'status' => MembershipSubscription::STATUS_PENDING,
                'amount' => $plan['price'],
                'months' => $plan['months'],
                'reference' => $reference,
                'email' => $email,
                'channel' => $request ? ContactChannelEnum::fromRequest($request)->value : null,
                'ip_address' => $request?->ip(),
            ]);

        /* An open claim follows the plan chosen now, like the online attempt above. */
        if ((float) $subscription->amount !== $plan['price'] || (int) $subscription->months !== $plan['months']) {
            $subscription->forceFill(['amount' => $plan['price'], 'months' => $plan['months']])->save();
        }

        /* Append-only, like order receipts: more evidence never replaces earlier evidence. */
        foreach ($receipts as $file) {
            $subscription->addMedia($file)->toMediaCollection(MembershipSubscription::RECEIPT_COLLECTION);
        }

        $user = $membership->user;
        $label = str_replace('_', ' ', $method);

        $this->inbox->handle([
            'phone' => (string) $user?->phone,
            'name' => $user?->name,
            'email' => $email ?: $user?->email,
            'subject' => 'Membership payment — '.$label,
            'message' => "Card {$membership->membership_number} wants to pay {$subscription->amount} EGP for {$subscription->months} months by {$label}."
                .($reference ? " Reference: {$reference}." : '')
                .($receipts !== [] ? ' Receipt attached to subscription #'.$subscription->id.'.' : ' Please call to arrange it.'),
            'source' => ContactSourceEnum::SUBSCRIPTION_REQUEST->value,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 1000) : null,
        ]);

        MemberLog::record($membership->id, null, MemberLog::ACTION_UPDATED, null, [
            'subscription_id' => $subscription->id,
            'event' => 'payment_requested',
            'method' => $method,
            'receipts' => count($receipts),
        ], $request);

        return ['subscription' => $subscription, 'checkout_url' => null, 'client_secret' => null, 'public_key' => null, 'form' => null];
    }
}

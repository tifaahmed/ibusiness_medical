<?php

namespace App\Http\Resources\Admin\Order\Show;

use App\Services\Paymob\PaymobClient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything an admin needs to read one order: what was bought, what was
 * charged, who bought it, where it came from and everything that has since
 * been done to it.
 */
class AdminOrderShowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $lines = $this->whenLoaded('products');

        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            // When the buyer hid this order from their own list (null = not hidden). The admin still sees it.
            'hidden_by_customer_at' => $this->hidden_by_customer_at?->toAtomString(),
            // What the order is for: 'cards' (physical cards) or 'products' (the shop).
            // Physical-card orders: whose card each line is, primary or relative (and whose), and the card page.
            'cards' => $this->source === \App\Support\PhysicalCard::SOURCE ? $this->physicalCardsOrdered() : [],
            // Relative-fee orders: who the money is for — type of relative and what was typed for them.
            'relatives' => $this->source === \App\Support\RelativeFee::SOURCE ? $this->relativesCovered() : [],
            'kind' => match ($this->source) {
                \App\Support\PhysicalCard::SOURCE => 'cards',
                \App\Support\RelativeFee::SOURCE => 'relatives',
                default => 'products',
            },

            'total_paid' => $this->total_paid === null ? null : (float) $this->total_paid,
            'promo_code' => $this->promo_code,
            'promo_discount' => (float) $this->promo_discount,
            /* {id, name} when the code is a store's own coupon; null = the administration's code (or no code). */
            'promo_store' => \App\Support\PromoCodes::storeOf($this->promo),
            'wallet_amount' => (float) $this->wallet_amount,
            'points_used' => (int) $this->points_used,
            'points_amount' => (float) $this->points_amount,
            'amount_due' => $this->amountDue(),
            'points_rate' => $this->points_rate ?: ((float) $this->points_amount > 0 ? round((int) $this->points_used / (float) $this->points_amount, 2) : null),
            'real_paid' => max(0, round((float) $this->total_paid - (float) $this->wallet_amount - (float) $this->points_amount, 2)),
            'channel' => match (true) {
                $this->source === \App\Models\Order::SOURCE_MOBILE_APP, $this->source === \App\Support\PhysicalCard::SOURCE => 'app',
                $this->source === \App\Models\Order::SOURCE_STOREFRONT => 'website',
                $this->source === \App\Models\Order::SOURCE_ICAFE => 'icafe',
                default => null,
            },
            'wallet_refunded_at' => $this->wallet_refunded_at?->format('Y-m-d H:i'),
            'total_amount' => $this->total_amount === null ? null : (float) $this->total_amount,
            'total_amount_before_discount' => $this->total_amount_before_discount === null
                ? null
                : (float) $this->total_amount_before_discount,

            /*
             * Delivery: what it cost us, what the buyer was charged, and the
             * difference — archived on the order as it stood when it was
             * placed. The cost and the profit are shop-internal and stop here;
             * the partner resource carries the price alone.
             */
            'cod_fee' => (float) $this->cod_fee,
            'delivery_cost' => (float) $this->delivery_cost,
            'delivery_price' => (float) $this->delivery_price,
            'delivery_profit' => (float) $this->delivery_profit,
            /*
             * Why delivery was not charged, when it was not — and the basket
             * total that earned it, as the storefront's settings had it on the
             * day. Without these a zero in `delivery_price` is ambiguous: a
             * shop that charges nothing, an order from before delivery was
             * charged for, and a basket that crossed the free-delivery line all
             * look identical on the row.
             */
            'delivery_free_reason' => $this->delivery_free_reason,
            'free_delivery_threshold' => $this->free_delivery_threshold === null
                ? null
                : (float) $this->free_delivery_threshold,

            'customer_full_name' => $this->customer_full_name,
            'customer_phone' => $this->customer_phone,
            'customer_email' => $this->customer_email,
            /* Where a receipt would actually go: the typed address, else the member's. */
            'receipt_email' => $this->receiptEmail(),
            'customer_address' => $this->customer_address,
            /* The delivery address in detail — where the courier is actually
               being sent, as the buyer described it when ordering. */
            'customer_address_type' => [
                'value' => $this->customer_address_type?->value,
                'label' => $this->customer_address_type?->label(),
            ],
            'customer_street' => $this->customer_street,
            'customer_governorate' => $this->customer_governorate,
            'customer_city' => $this->customer_city,
            'customer_building_number' => $this->customer_building_number,
            'customer_apartment_number' => $this->customer_apartment_number,
            'customer_floor_number' => $this->customer_floor_number,
            'customer_special_mark' => $this->customer_special_mark,
            'notes' => $this->notes,
            'membership_number' => $this->membership_number,

            'payment_status' => [
                'value' => $this->payment_status?->value,
                'label' => $this->payment_status?->label(),
            ],
            'delivery_status' => [
                'value' => $this->delivery_status?->value,
                'label' => $this->delivery_status?->label(),
            ],
            'order_status' => [
                'value' => $this->order_status?->value,
                'label' => $this->order_status?->label(),
            ],
            'payment_type' => [
                'value' => $this->payment_type?->value,
                'label' => $this->payment_type?->label(),
            ],
            'cancel_reason' => $this->cancel_reason,

            /* Online payment (Paymob): where the money stands and what the gateway last said. */
            'paymob' => [
                'is_online' => $this->isOnlinePayment(),
                'transaction_id' => $this->paymob_transaction_id,
                'order_id' => $this->paymob_order_id,
                'reference' => $this->paymob_reference,
                'attempts' => (int) $this->paymob_attempts,
                'response_code' => $this->paymob_response_code,
                'refunded_amount' => (float) $this->refunded_amount,
                'refundable' => max(0, round((float) $this->total_paid - (float) $this->wallet_amount - (float) $this->points_amount - (float) $this->refunded_amount, 2)),
                'paid_at' => $this->paid_at?->format('Y-m-d H:i:s'),
                'refunded_at' => $this->refunded_at?->format('Y-m-d H:i:s'),
                'receipt_emailed_at' => $this->receipt_emailed_at?->format('Y-m-d H:i:s'),
                'configured' => PaymobClient::isConfigured(),
                'inquiry_ready' => filled(config('services.paymob.api_key')),
                /* The buyer asked for this refund from the app/website; pressing Refund is the admin's approval. */
                'refund_requested' => $this->refundRequested(),
                'can_refund' => $this->isOnlinePayment()
                    && $this->payment_status === \App\Enums\Order\PaymentStatusEnum::ACCEPTED
                    && filled($this->paymob_transaction_id),
            ],
            'payment_logs' => $this->relationLoaded('paymentLogs')
                ? AdminOrderPaymentLogResource::collection($this->paymentLogs)
                : [],

            /*
             * Provenance, recorded once when the order arrived: the BUYER's
             * address and browser as the storefront forwarded them, not the
             * caller's. Read-only everywhere — rewriting it would erase the
             * only record of where the order actually came from.
             */
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'source' => $this->source,

            /*
             * The courier's side of the order. `abs_awb` is what the page reads
             * to decide between offering the ship button and showing the
             * waybill: an order that has one has already been handed over, and
             * must not be offered a second booking.
             */
            'abs_awb' => $this->abs_awb,
            'abs_shipped_at' => $this->abs_shipped_at?->format('Y-m-d H:i:s'),

            'products' => $lines instanceof \Illuminate\Support\Collection
                ? AdminOrderProductResource::collection($lines)->resolve($request)
                : [],

            /** The receipts a buyer sent against a wallet transfer. */
            'receipts' => $this->receiptFiles(),
            'awaiting_receipt' => $this->awaitingReceipt(),

            'logs' => $this->relationLoaded('logs')
                ? AdminOrderLogResource::collection($this->logs)->resolve($request)
                : [],

            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            /* Set only for an order opened out of the trash — the page reads
               it to say so, and to swap Edit for Restore. */
            'deleted_at' => $this->deleted_at?->format('Y-m-d H:i:s'),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function relativesCovered(): array
    {
        return \App\Models\OrderProduct::query()->where('order_id', $this->id)->where('slug', 'like', 'relative-fee-%')->get()
            ->map(function (\App\Models\OrderProduct $line) {
                if (! preg_match('/^relative-fee-(\d+)(?:-(month|year))?$/', (string) $line->slug, $m)) {
                    return null;
                }
                $relative = \App\Models\Membership::query()->with('user')->find((int) $m[1]);
                if ($relative === null) {
                    return ['id' => (int) $m[1], 'missing' => true];
                }
                $relationship = \App\Enums\FamilyMember\RelationshipEnum::tryFrom((string) $relative->relationship);

                return [
                    'id' => $relative->id,
                    'name' => $relative->user?->name,
                    'relationship' => $relative->relationship,
                    'relationship_label' => $relationship?->label() ?? $relative->relationship,
                    'phone' => $relative->user?->phone,
                    'email' => $relative->user?->email,
                    'date_of_birth' => $relative->user?->date_of_birth?->format('Y-m-d'),
                    'national_id' => $relative->national_id,
                    'membership_number' => $relative->membership_number,
                    'plan' => $m[2] ?? 'year',
                    'amount' => (float) $line->line_total,
                    'added_by' => $relative->added_by,
                    'state' => $relative->state(),
                    'expiration_date' => $relative->expiration_date?->format('Y-m-d'),
                    'user_slug' => $relative->user?->slug,
                ];
            })->filter()->values()->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function physicalCardsOrdered(): array
    {
        return \App\Models\OrderProduct::query()->where('order_id', $this->id)->where('slug', 'like', 'physical-card-%')->get()
            ->map(function (\App\Models\OrderProduct $line) {
                $number = substr((string) $line->slug, strlen('physical-card-'));
                $card = \App\Models\Membership::query()->with(['user', 'parent.user'])->where('membership_number', $number)->first();
                if ($card === null) {
                    return ['membership_number' => $number, 'quantity' => (int) $line->quantity, 'missing' => true];
                }
                $isRelative = $card->isRelative();
                $relationship = \App\Enums\FamilyMember\RelationshipEnum::tryFrom((string) $card->relationship);

                return [
                    'membership_number' => $card->membership_number,
                    'quantity' => (int) $line->quantity,
                    'amount' => (float) $line->line_total,
                    'name' => $card->user?->name,
                    'phone' => $card->user?->phone,
                    'is_relative' => $isRelative,
                    'relationship_label' => $isRelative ? ($relationship?->label() ?? $card->relationship) : null,
                    'primary_name' => $isRelative ? $card->parent?->user?->name : null,
                    'primary_number' => $isRelative ? $card->parent?->membership_number : null,
                    'primary_phone' => $isRelative ? $card->parent?->user?->phone : null,
                    'state' => $card->state(),
                    'expiration_date' => $card->expiration_date?->format('Y-m-d'),
                    'card_url' => \App\Support\PublicMembershipUrl::forSlug($card->slug ?? $card->membership_number),
                    'user_slug' => $card->user?->slug,
                ];
            })->values()->all();
    }
}

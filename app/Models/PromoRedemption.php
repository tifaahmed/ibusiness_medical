<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One use of a promo code, on one order or one membership payment. `reserved` while the payment is open, `used` once it is
 * accepted, `released` when it is cancelled / rejected (the use is given back). Rows are never deleted.
 */
class PromoRedemption extends Model
{
    public const RESERVED = 'reserved';

    public const USED = 'used';

    public const RELEASED = 'released';

    protected $fillable = [
        'promo_code_id', 'code', 'context', 'status', 'user_id', 'name', 'phone', 'membership_number', 'order_id',
        'membership_subscription_id', 'subtotal', 'discount', 'shipping_discount', 'channel', 'ip_address', 'used_at', 'released_at',
    ];

    protected function casts(): array
    {
        return ['subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'shipping_discount' => 'decimal:2', 'used_at' => 'datetime', 'released_at' => 'datetime'];
    }

    /**
     * Uses whose money we HAVE and whose goods were HANDED OVER (owner 2026-12-01): a membership payment accepted (the
     * card is switched on), or a paid order that was delivered — a relatives' fee order is handed over by switching the
     * relatives on. Worked out from the order as it stands now, so nothing has to be kept in step.
     */
    public function scopeCompleted(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('promo_redemptions.status', self::USED)->where(fn ($w) => $w
            ->whereNotNull('promo_redemptions.membership_subscription_id')
            ->orWhereHas('order', fn ($o) => $o
                ->where('payment_status', \App\Enums\Order\PaymentStatusEnum::ACCEPTED)
                ->where(fn ($q) => $q->whereNull('order_status')->orWhere('order_status', '!=', \App\Enums\Order\OrderStatusEnum::FAILED))
                ->where(fn ($q) => $q->where('delivery_status', \App\Enums\Order\DeliveryStatusEnum::COMPLETED)
                    ->orWhere(fn ($r) => $r->where('source', \App\Support\RelativeFee::SOURCE)->whereNotNull('relative_fee_applied_at')))));
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(MembershipSubscription::class, 'membership_subscription_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

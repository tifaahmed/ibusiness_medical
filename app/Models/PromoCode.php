<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One discount code the admin made at /admin/promo-codes. What it may cut and for whom is decided ONLY by
 * {@see \App\Support\PromoCodes}. Soft-deleted, never dropped: orders and the usage log point at it.
 */
class PromoCode extends Model
{
    use SoftDeletes;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    public const TYPE_FREE_SHIPPING = 'free_shipping';

    public const TYPES = [self::TYPE_PERCENT, self::TYPE_FIXED, self::TYPE_FREE_SHIPPING];

    public const AUDIENCE_ALL = 'all';

    public const AUDIENCE_SIGNED_IN = 'signed_in';

    public const AUDIENCE_MEMBERS = 'members';

    public const AUDIENCES = [self::AUDIENCE_ALL, self::AUDIENCE_SIGNED_IN, self::AUDIENCE_MEMBERS];

    /** The optional list restrictions: empty / null = no restriction. */
    public const LISTS = ['product_ids', 'store_ids', 'product_type_ids', 'membership_plans', 'relative_plans', 'member_kinds', 'channels', 'allowed_phones'];

    protected $fillable = [
        'sales_id', 'owner_store_id', 'locked_by_admin',
        'code', 'title', 'note', 'batch', 'is_active', 'discount_type', 'value', 'max_discount', 'min_amount', 'starts_at', 'ends_at',
        'usage_limit', 'per_user_limit', 'contexts', 'product_ids', 'store_ids', 'product_type_ids', 'membership_plans', 'relative_plans',
        'member_kinds', 'channels', 'allowed_phones', 'audience', 'first_purchase_only', 'allow_with_points', 'allow_with_wallet',
        'allow_with_referral', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'owner_store_id' => 'integer', 'locked_by_admin' => 'boolean',
            'is_active' => 'boolean', 'value' => 'decimal:2', 'max_discount' => 'decimal:2', 'min_amount' => 'decimal:2',
            'starts_at' => 'datetime', 'ends_at' => 'datetime', 'usage_limit' => 'integer', 'per_user_limit' => 'integer',
            'contexts' => 'array', 'product_ids' => 'array', 'store_ids' => 'array', 'product_type_ids' => 'array',
            'membership_plans' => 'array', 'relative_plans' => 'array', 'member_kinds' => 'array', 'channels' => 'array', 'allowed_phones' => 'array',
            'first_purchase_only' => 'boolean', 'allow_with_points' => 'boolean', 'allow_with_wallet' => 'boolean', 'allow_with_referral' => 'boolean',
        ];
    }

    /** The store whose coupon this is (null = the administration's code). It cuts only that store's products. */
    public function ownerStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'owner_store_id');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromoRedemption::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PromoLog::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The sales rep the code belongs to (null = nobody's). */
    public function sales(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Sales::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use App\Models\Concerns\GuardsUniqueIdentity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

class Membership extends Model implements HasMedia
{
    use GuardsUniqueIdentity;
    use HasFactory;
    use HasSlug;
    use HasTranslations;
    use InteractsWithMedia;
    use SoftDeletes;

    public $translatable = ['job_title'];

    /**
     * Get the options for generating the slug.
     */
    public function getSlugOptions(): SlugOptions
    {
        // Frozen after create — see User::getSlugOptions(). Editing the membership
        // number must not move the membership's public URL.
        return SlugOptions::create()
            ->generateSlugsFrom('membership_number')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'company_id',
        'fee_order_id',
        'relative_fee_type',
        'relative_fee_plan',
        'relative_monthly_price',
        'relative_year_price',
        'partner_id',
        'sales_id',
        'governorate_id',
        'city_id',
        'created_by',
        'membership_number',
        'national_id',
        'slug',
        'registration_date',
        'expiration_date',
        'is_active',
        'is_visible',
        'completed_at',
        'is_paid',
        'payment_type',
        'member_kind',
        'quick_added_at',
        'quick_added_by',
        'quick_device',
        'quick_wants_card',
        'job_title',
        'plan',
        'source',
        'trial_started_at',
        'trial_ends_at',
        'member_type',
        'parent_membership_id',
        'relationship',
        'approval_status',
        'added_by',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'legacy_family_member_id',
        'legacy_notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registration_date' => 'datetime',
            'expiration_date' => 'datetime',
            'is_active' => 'boolean',
            'is_visible' => 'boolean',
            'completed_at' => 'datetime',
            'is_paid' => 'boolean',
            'trial_started_at' => 'datetime',
            'trial_ends_at' => 'date',
            'quick_added_at' => 'datetime',
            'quick_wants_card' => 'boolean',
            'approved_at' => 'datetime',
            'legacy_notes' => 'array',
            'relative_monthly_price' => 'decimal:2',
            'relative_year_price' => 'decimal:2',
        ];
    }

    /**
     * Get the user that owns the membership.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the company associated with the membership.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the partner associated with the membership.
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Get the sales associated with the membership.
     */
    public function sales(): BelongsTo
    {
        return $this->belongsTo(Sales::class);
    }

    /**
     * Get the governorate associated with the membership.
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * Get the city associated with the membership.
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * Get the admin (user) who created the membership.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope a query to only include memberships created by a given admin.
     */
    public function scopeCreatedBy($query, ?int $adminId)
    {
        return $query->where('created_by', $adminId);
    }

    public const TYPE_PRIMARY = 'primary';

    public const TYPE_RELATIVE = 'relative';

    public const ADDED_BY_ADMIN = 'admin';

    public const ADDED_BY_MEMBER = 'member';

    /** `relative_fee_type`: NULL = nobody chose (the relative behaves as it always did). */
    public const FEE_FREE = 'free';

    public const FEE_PAID = 'paid';

    public function isRelative(): bool
    {
        return $this->member_type === self::TYPE_RELATIVE;
    }

    public function scopePrimary($query)
    {
        return $query->where($query->getModel()->getTable().'.member_type', self::TYPE_PRIMARY);
    }

    public function scopeRelatives($query)
    {
        return $query->where($query->getModel()->getTable().'.member_type', self::TYPE_RELATIVE);
    }

    /**
     * The relatives held by this primary card (soft-deleted ones excluded).
     */
    public function relatives(): HasMany
    {
        return $this->hasMany(self::class, 'parent_membership_id');
    }

    /**
     * The primary card a relative belongs to.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_membership_id');
    }

    /**
     * The card whose subscription governs this one: a relative has none of its
     * own and is exactly as valid as the primary it hangs on.
     */
    public function governingCard(): self
    {
        return $this->isRelative() ? ($this->parent ?? $this) : $this;
    }

    /**
     * A six-digit number nobody holds (the card prints it as 123-456; the dash
     * is never stored). Used for every new member, relatives included.
     */
    public static function newNumber(): string
    {
        $batches = \App\Support\BatchNumbers::batches();

        do {
            $number = (string) random_int(100000, 999999);
            // A number inside a card batch's range is reserved for that batch's printed cards.
        } while (\App\Support\BatchNumbers::reservingBatch($number, $batches) !== null
            || static::withTrashed()->where(fn ($q) => $q->where('membership_number', $number)->orWhere('slug', $number))->exists());

        return $number;
    }

    /**
     * Get the addresses for the membership.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /**
     * Get the usages for the membership.
     */
    public function usages(): HasMany
    {
        return $this->hasMany(MembershipUsage::class);
    }

    /**
     * Get the audit logs for the membership.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(MemberLog::class);
    }

    public function activeHistories(): HasMany
    {
        return $this->hasMany(MemberActiveHistory::class);
    }

    public function latestActiveHistory(): HasOne
    {
        return $this->hasOne(MemberActiveHistory::class)->latest()->with('changer');
    }

    public function cardLayouts(): HasMany
    {
        return $this->hasMany(CardLayout::class);
    }

    public function memberPayments(): HasMany
    {
        return $this->hasMany(MemberPayment::class);
    }

    /**
     * Scope a query to only include active memberships.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to the card with this number, matching the slug too.
     *
     * The slug is what a member sees in their own card URL, so it is what they
     * are most likely to paste in. Kept here rather than repeated at each call
     * site so the partner lookup and the order-time price check can never
     * disagree about what "this number" resolves to.
     */
    public function scopeMatchingNumber($query, string $numberOrSlug)
    {
        return $query->where(fn ($nested) => $nested
            ->where('membership_number', $numberOrSlug)
            ->orWhere('slug', $numberOrSlug)
            // An extra card with its own, different number opens the same member.
            ->orWhereHas('extraCards', fn ($c) => $c->where('card_number', $numberOrSlug)));
    }

    /** Extra (physical / soft) cards this member holds. */
    public function extraCards(): HasMany
    {
        return $this->hasMany(MemberExtraCard::class);
    }

    /** Who the card is for: drives which price list applies. A relative follows the primary card ({@see kind()}). */
    public const KIND_INDIVIDUAL = 'individual';

    public const KIND_COMPANY = 'company';

    /** @return list<string> */
    public static function kinds(): array
    {
        return [self::KIND_INDIVIDUAL, self::KIND_COMPANY];
    }

    /** The salesperson who registered this card with Quick add (the mark itself is `quick_added_at`). */
    public function quickAdder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'quick_added_by');
    }

    /** individual | company — for a relative, that of the primary card. */
    public function kind(): string
    {
        $own = $this->isRelative() ? ($this->parent?->member_kind ?? null) : $this->member_kind;

        return $own === self::KIND_COMPANY ? self::KIND_COMPANY : self::KIND_INDIVIDUAL;
    }

    public const PLAN_TRIAL = 'trial';

    public const PLAN_FULL = 'full';

    public const PLAN_RELATIVE = 'relative';

    /** Where a self-issued card came from. */
    public const SOURCE_SELF_SERVICE = 'self_service';

    /** Registered on the phone by a salesperson (the Quick add button). */
    public const SOURCE_QUICK_ADD = 'quick_add';

    /** Card states, as clients draw them. */
    public const STATE_PENDING = 'pending';

    public const STATE_TRIAL = 'trial';

    public const STATE_TRIAL_EXPIRED = 'trial_expired';

    public const STATE_ACTIVE = 'active';

    public const STATE_EXPIRED = 'expired';

    public const STATE_INACTIVE = 'inactive';

    /**
     * On a trial right now. A trial whose own end date has passed while the membership still runs means the member paid:
     * they are a normal member then (owner decision 2026-11-17). Derived from the dates, so no job has to flip it.
     */
    public function isTrial(): bool
    {
        if ($this->plan !== self::PLAN_TRIAL) {
            return false;
        }

        return ! ($this->trialPeriodOver() && ! $this->isExpired());
    }

    /** The trial's own end date has passed (false when none was set). */
    public function trialPeriodOver(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->copy()->endOfDay()->isPast();
    }

    /** When the trial ends: its own date, else the membership's expiry. */
    public function trialEndsOn(): ?\Carbon\Carbon
    {
        return $this->trial_ends_at ?? $this->expiration_date;
    }

    /** The trial's own date has passed: its box is locked (no new trial, no date edits) — owner decision 2026-11-17. */
    public function trialLocked(): bool
    {
        return $this->trialPeriodOver();
    }

    public function trials(): HasMany
    {
        return $this->hasMany(MembershipTrial::class)->orderBy('id');
    }

    /** Whole days of trial left (0 when over or undated). */
    public function trialDaysLeft(): int
    {
        $end = $this->trialEndsOn();

        return $end === null ? 0 : max(0, (int) ceil(now()->floatDiffInDays($end->copy()->endOfDay(), false)));
    }

    /** Matches isTrial(): plan = trial and the trial is not over-with-membership-running. */
    public function scopeOnTrial($query)
    {
        return $query->where('plan', self::PLAN_TRIAL)->where(function ($q) {
            $q->whereNull('trial_ends_at')
                ->orWhere('trial_ends_at', '>=', now()->toDateString())
                ->orWhere('expiration_date', '<=', now()->toDateString());
        });
    }

    public function scopeNotOnTrial($query)
    {
        return $query->where(fn ($q) => $q->where('plan', '!=', self::PLAN_TRIAL)->orWhere(function ($t) {
            $t->whereNotNull('trial_ends_at')
                ->where('trial_ends_at', '<', now()->toDateString())
                ->where(fn ($e) => $e->whereNull('expiration_date')->orWhere('expiration_date', '>', now()->toDateString()));
        }));
    }

    public function isExpired(): bool
    {
        return $this->expiration_date?->isPast() ?? false;
    }

    /**
     * The ONE answer to "what is this card right now" — every scan page, API
     * and app reads this, so they cannot disagree. Derived from the dates each
     * time rather than stored, so an expiry needs no job to take effect.
     */
    public function state(): string
    {
        if ($this->isRelative()) {
            // A relative never outlives the primary card (owner decision 2026-11-29). Its own paid period can only end it EARLIER.
            if ($this->isExpired()) {
                return self::STATE_EXPIRED;
            }

            $primary = $this->governingCard()->state();

            // A PAID relative who has never paid is not on yet, however good the primary card is.
            return $this->awaitingFee() && in_array($primary, [self::STATE_ACTIVE, self::STATE_TRIAL], true) ? self::STATE_INACTIVE : $primary;
        }

        if (\App\Services\Otp\MemberRegistration::isPending($this->membership_number)) {
            return self::STATE_PENDING;
        }

        if ($this->isTrial()) {
            return $this->isExpired() ? self::STATE_TRIAL_EXPIRED : ($this->is_active ? self::STATE_TRIAL : self::STATE_INACTIVE);
        }

        // The date decides first: a card that ran out is «expired» (the red sign and the offer to renew), even when
        // something switched it off afterwards.
        if ($this->isExpired()) {
            return self::STATE_EXPIRED;
        }

        return $this->is_active ? self::STATE_ACTIVE : self::STATE_INACTIVE;
    }

    /** Staff marked this relative «free»: it simply follows the primary card and is never asked for money. */
    public function isFreeRelative(): bool
    {
        return $this->isRelative() && $this->relative_fee_type === self::FEE_FREE;
    }

    /** A «paid» relative with no paid period at all yet. */
    public function awaitingFee(): bool
    {
        return $this->isRelative() && $this->relative_fee_type === self::FEE_PAID && $this->expiration_date === null;
    }

    /** Whole days left (0 when expired or undated). */
    public function daysLeft(): int
    {
        return $this->expiration_date === null ? 0 : max(0, (int) ceil(now()->floatDiffInDays($this->expiration_date, false)));
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(MembershipSubscription::class);
    }

    /**
     * Whether this card is good today: switched on, and not past its expiry.
     *
     * Expiry is read the same way `PartnerMembershipResource` reports
     * `is_expired`, so a checkout that was told a card is valid and the order
     * that prices it agree.
     */
    public function isCurrent(): bool
    {
        if ($this->isRelative()) {
            return (bool) $this->is_active && ! $this->isExpired() && ! $this->awaitingFee() && $this->governingCard()->isCurrent();
        }

        return (bool) $this->is_active && ! ($this->expiration_date?->isPast() ?? false);
    }

    /**
     * Whether a membership number typed at a partner checkout earns the member
     * price.
     *
     * Deliberately a lookup rather than a presence check: `new_price` is the
     * member price, and without this any string in the box would buy the
     * discount. Missing, unknown, hidden, switched off or expired all pay the
     * full price.
     */
    public static function earnsMemberPrice(?string $numberOrSlug): bool
    {
        return static::cardFor($numberOrSlug)?->isCurrent() ?? false;
    }

    /**
     * The card a membership number resolves to, or null if it resolves to none.
     *
     * The one lookup behind both the price decision and everything an admin is
     * shown about it: `earnsMemberPrice()` is this plus `isCurrent()`. Kept
     * that way on purpose — an order page that reports "member card valid"
     * must be reading the same row the checkout priced against, or the two
     * quietly disagree about an order nobody can then explain.
     *
     * `visible()` matches the partner lookup: a hidden card answers "no such
     * card" at the checkout, so it must not quietly price as one.
     *
     * @param  array<int, string>  $with  relations to eager load on the card
     */
    public static function cardFor(?string $numberOrSlug, array $with = []): ?self
    {
        $number = trim((string) $numberOrSlug);

        if ($number === '') {
            return null;
        }

        return static::query()
            ->visible()
            ->matchingNumber($number)
            ->with($with)
            ->first();
    }

    /**
     * Scope a query to only include inactive memberships.
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope a query to only include visible memberships.
     */
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    /**
     * Scope a query to only include hidden memberships.
     */
    public function scopeHidden($query)
    {
        return $query->where('is_visible', false);
    }

    /**
     * Scope a query to only include paid memberships.
     */
    public function scopePaid($query)
    {
        return $query->where('is_paid', true);
    }

    /**
     * Scope a query to only include unpaid memberships.
     */
    public function scopeUnpaid($query)
    {
        return $query->where('is_paid', false);
    }

    /**
     * Scope a query to order memberships by creation date descending.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Register media collections for the membership.
     *
     * `contract` — single image of the signed contract.
     * `gallery`  — multiple supporting images (e.g. receipts, attachments).
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('contract')->singleFile();
        $this->addMediaCollection('gallery');
        // A relative's photo and ID scans (the scans are private: the 'local' disk is not web-served).
        $this->addMediaCollection('photo')->singleFile();
        $this->addMediaCollection('national_id_front')->singleFile()->useDisk('local');
        $this->addMediaCollection('national_id_back')->singleFile()->useDisk('local');
    }

    /**
     * Boot the model.
     */
    /**
     * How a card number is PRINTED: six digits get a dash after the first three
     * (123456 -> 123-456). Only styling — the stored number, the barcode, the QR
     * and every lookup keep the plain digits; older 4-digit and imported
     * numbers are shown as they are.
     */
    public static function displayNumber(string $number): string
    {
        return preg_match('/^\d{6}$/', $number) === 1 ? substr($number, 0, 3).'-'.substr($number, 3) : $number;
    }

    /**
     * The rules of a relative, enforced on EVERY write path:
     * it names a relation and a PRIMARY card (never another relative), has no
     * plan or expiry of its own, and carries at least a phone, a date of birth
     * or a National ID. An admin may file one with the name alone (`skipIdentityCheck`),
     * and a row copied from the old family table is exempt from
     * the last rule (it may have had none — it must still arrive).
     */
    /** Set by the admin paths (CreateRelative / UpdateRelative) only: staff may file a relative with the name alone. */
    public bool $skipIdentityCheck = false;

    /**
     * A relative added while the primary card is on TRIAL tries with it: it is active at once and keeps the primary's
     * trial end date (owner decision 2026-11-17). Set only by `CreateRelative`; once the relative pays its own fee the
     * date becomes its own (a paid fee).
     */
    public bool $followsTrialExpiry = false;

    protected static function guardRelative(self $membership): void
    {
        if (! $membership->isRelative()) {
            if ($membership->parent_membership_id !== null) {
                throw ValidationException::withMessages(['member_type' => ['Only a relative can belong to another member.']]);
            }

            return;
        }

        // Only a PRIMARY card holds relatives: a card that holds some can never become a relative itself.
        if ($membership->exists && $membership->isDirty('member_type') && static::query()->where('parent_membership_id', $membership->id)->exists()) {
            throw ValidationException::withMessages(['member_type' => ['A member who has relatives cannot become a relative.']]);
        }

        if (! $membership->relationship) {
            throw ValidationException::withMessages(['relationship' => ['A relative needs a relationship.']]);
        }

        $parent = $membership->parent_membership_id ? static::withTrashed()->find($membership->parent_membership_id) : null;

        if ($parent === null || $parent->isRelative()) {
            throw ValidationException::withMessages(['parent_membership_id' => ['A relative must belong to a primary member (not to another relative).']]);
        }

        // Staff turning a relative on IS the approval: a pending row never goes active while still reading "pending".
        if ($membership->is_active && $membership->approval_status !== 'approved') {
            $membership->approval_status = 'approved';
            $membership->approved_at ??= now();
        }

        // No subscription of its own. The one exception is a relative whose own fee was paid (`fee_order_id`): it keeps the
        // expiry date `RelativeFee::activateFor` gave it (a period ahead).
        $membership->plan = self::PLAN_RELATIVE; // the column is NOT NULL; 'relative' is never trial or full

        // A «free» relative has no period of its own at all: it lives and ends with the primary card.
        // A «paid» one keeps the date a payment (app order or staff) gave it.
        if ($membership->relative_fee_type === self::FEE_FREE) {
            $membership->expiration_date = null;
            $membership->fee_order_id = null;
        } elseif ($membership->relative_fee_type !== self::FEE_PAID && $membership->fee_order_id === null && ! $membership->followsTrialExpiry
            && (! $membership->exists || $membership->isDirty('expiration_date'))) {
            $membership->expiration_date = null;
        }

        $membership->trial_started_at = null;

        // Rows copied from the old family table may have had none of the three: they must still arrive.
        if ($membership->skipIdentityCheck || $membership->legacy_family_member_id !== null || ($membership->exists && ! $membership->isDirty('national_id'))) {
            return;
        }

        $user = $membership->user_id ? User::withTrashed()->find($membership->user_id) : null;

        if (blank($membership->national_id) && blank($user?->phone) && blank($user?->date_of_birth)) {
            throw ValidationException::withMessages(['phone' => ['Enter at least a phone, a date of birth or a National ID for the relative.']]);
        }
    }

    /** Stored as digits only, whatever path wrote it (the dash is printed, never saved). */
    public function setMembershipNumberAttribute(mixed $value): void
    {
        $this->attributes['membership_number'] = $value === null ? null : \App\Support\CardNumber::clean((string) $value);
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(fn (self $membership) => static::guardUnique($membership, 'national_id', 'This National ID already belongs to another card.'));

        static::saving(fn (self $membership) => static::guardRelative($membership));

        // A primary card that goes takes its relatives with it (each through delete(), so their own events run).
        static::deleting(function (self $membership) {
            if ($membership->isRelative()) {
                return;
            }
            $membership->relatives()->get()->each(fn (self $relative) => $membership->isForceDeleting() ? $relative->forceDelete() : $relative->delete());
        });

        // When creating or updating a membership, ensure only one is active per user
        static::saving(function ($membership) {
            if ($membership->is_active) {
                // Deactivate all other memberships for this user
                static::where('user_id', $membership->user_id)
                    ->where('id', '!=', $membership->id)
                    ->update(['is_active' => false]);
            }
        });

        // A membership that takes a number reserved by a card batch is filed under that batch.
        static::saved(function ($membership) {
            if ($membership->wasRecentlyCreated || $membership->wasChanged('membership_number')) {
                try {
                    \App\Support\BatchNumbers::linkMembership($membership);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Could not file a membership under its card batch.', ['membership_id' => $membership->id, 'message' => $e->getMessage()]);
                }
            }
        });

        // A changed expiry date or number is printed on the soft card: redraw it on the next view.
        static::saved(function (self $membership) {
            if ($membership->wasChanged(['expiration_date', 'membership_number'])) {
                \App\Services\CardGenerationService::forgetSoftRender($membership->id);
            }
        });

        // Every start / extension / end of a trial is written to the member's trial history.
        static::saved(fn (self $membership) => \App\Support\TrialHistory::afterSave($membership));

        static::saved(function ($membership) {
            if ($membership->wasChanged('is_active')) {
                $membership->activeHistories()->create([
                    'old_is_active' => $membership->getOriginal('is_active'),
                    'new_is_active' => $membership->is_active,
                    'changed_by' => auth()->id(),
                    'created_at' => now(),
                ]);
            }
        });
    }
}

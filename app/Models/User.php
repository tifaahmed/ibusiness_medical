<?php

namespace App\Models;

use App\Enums\User\UserPermissionEnum;
use App\Enums\User\UserRoleEnum;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\MediaImageTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Concerns\GuardsUniqueIdentity;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class User extends Authenticatable implements HasMedia
{
    use HasApiTokens;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use GuardsUniqueIdentity;
    use HasRoles;
    use HasSlug;
    use InteractsWithMedia;
    use MediaImageTrait;
    use Notifiable;
    use SoftDeletes;
    use TwoFactorAuthenticatable;

    /**
     * The phone with spaces, dashes, plus signs and brackets removed, as SQL.
     * The indexed `phone_digits` column when the migration has run (an index
     * hit), the same expression computed per row when it has not.
     */
    public static function phoneDigitsSql(): string
    {
        static $column = null;

        $column ??= \Illuminate\Support\Facades\Schema::hasColumn('users', 'phone_digits');

        return $column
            ? 'phone_digits'
            : "REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '(', '')";
    }

    protected static function booted(): void
    {
        static::saving(fn (self $user) => static::guardUnique($user, 'phone', 'This phone number already belongs to another member.'));

        static::saving(function (self $user) {
            if (! $user->exists) {
                return;
            }

            // A new number was never proved by a code (re-writing the same number another way changes nothing).
            if ($user->isDirty('phone') && ! $user->isDirty('phone_verified_at')
                && \App\Support\PhoneNumbers::national((string) $user->phone) !== \App\Support\PhoneNumbers::national((string) $user->getOriginal('phone'))) {
                $user->phone_verified_at = null;
            }

            // A password written by anything but `setMemberPassword()` is not one the member chose to sign in with.
            if ($user->isDirty('password') && ! $user->settingMemberPassword) {
                $user->password_set_at = null;
            }
        });

        // The member's full name is printed on the soft card: redraw it on the next view.
        static::updated(function (self $user) {
            if ($user->wasChanged('name')) {
                \App\Models\Membership::query()->where('user_id', $user->id)->pluck('id')
                    ->each(fn ($id) => \App\Services\CardGenerationService::forgetSoftRender((int) $id));
            }
        });
    }

    /**
     * Every permission this user can actually exercise, by name.
     *
     * NOT the same question as `getAllPermissions()`, which reads the rows in
     * `role_has_permissions`. A super admin is granted everything by the
     * `Gate::before` in AppServiceProvider, whatever those rows happen to say,
     * so reading the table for one would report less than the account can
     * really do — and the admin UI hides buttons on exactly this list. The
     * result was a route the super admin could reach by typing the URL, behind
     * a link the page would not draw.
     *
     * The enum is the source of truth here rather than the permissions table:
     * the whole point is to stay right for a permission that has been added in
     * code but not yet seeded.
     *
     * @return list<string>
     */
    public function effectivePermissionNames(): array
    {
        if ($this->hasRole(UserRoleEnum::SUPER_ADMIN)) {
            return UserPermissionEnum::all();
        }

        return $this->getAllPermissions()->pluck('name')->values()->all();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'username',
        /* Asked for on the storefront's registration form, always optional. */
        'gender',
        'date_of_birth',
        'password',
        'slug',
        'partner_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'otp_fixed_code_encrypted',
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'avatar',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password_set_at' => 'datetime',
            'date_of_birth' => 'date',
            'dashboard_blocked_at' => 'datetime',
            'otp_fixed_code_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** True only inside {@see self::setMemberPassword()}. */
    public bool $settingMemberPassword = false;

    /** Staff sign in to the dashboard with their password: the member screens never check or change it. */
    public function canUseMemberPassword(): bool
    {
        return ! $this->roles()->exists();
    }

    /** Whether this account may sign in to the app / website with a password. */
    public function hasMemberPassword(): bool
    {
        return $this->password_set_at !== null && $this->canUseMemberPassword();
    }

    public function setMemberPassword(string $password): void
    {
        $this->settingMemberPassword = true;

        try {
            $this->forceFill(['password' => $password, 'password_set_at' => now()])->save();
        } finally {
            $this->settingMemberPassword = false;
        }
    }

    /**
     * Get the options for generating the slug.
     */
    public function getSlugOptions(): SlugOptions
    {
        // The slug is the public URL key for a member (/admin/user/membership/{slug}).
        // It is minted once on create and frozen after that, so renaming a member
        // never breaks existing links, bookmarks or QR codes pointing at them.
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * Get the memberships for the user.
     */
    /** Whether this member signs in with a fixed code right now (set, and not past its expiry). */
    /**
     * Store (or clear, with null) this member's fixed login code. Verification uses the HASH; the encrypted
     * copy exists only so the super admin can read back what they typed.
     */
    public function setFixedLoginCode(?string $code, $expiresAt, ?int $adminId): void
    {
        $this->forceFill([
            'otp_fixed_code' => null,
            'otp_fixed_code_hash' => $code === null ? null : \Illuminate\Support\Facades\Hash::make($code),
            'otp_fixed_code_encrypted' => $code === null ? null : \Illuminate\Support\Facades\Crypt::encryptString($code),
            'otp_fixed_code_length' => $code === null ? null : strlen($code),
            'otp_fixed_code_expires_at' => $code === null ? null : $expiresAt,
            'otp_fixed_code_set_by' => $code === null ? null : $adminId,
        ])->save();
    }

    /** The code as typed, only for codes set after the encrypted copy existed; null otherwise. */
    public function fixedLoginCodeValue(): ?string
    {
        if (! $this->hasActiveFixedCode() || empty($this->otp_fixed_code_encrypted)) {
            return null;
        }

        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($this->otp_fixed_code_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    public function hasActiveFixedCode(): bool
    {
        return $this->otp_fixed_code_hash !== null
            && ($this->otp_fixed_code_expires_at === null || $this->otp_fixed_code_expires_at->isFuture());
    }

    /** Members whose fixed code is set and not expired. */
    public function scopeWithActiveFixedCode($query)
    {
        return $query->whereNotNull('otp_fixed_code_hash')
            ->where(fn ($q) => $q->whereNull('otp_fixed_code_expires_at')->orWhere('otp_fixed_code_expires_at', '>', now()));
    }

    public function memberships()
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Partner attached to an admin user. Drives the `manage partner memberships`
     * scope: when set, that admin can only see/manage memberships whose
     * partner_id matches this one.
     */
    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Get the active membership for the user.
     */
    public function membership()
    {
        return $this->hasOne(Membership::class)->where('is_active', true)->latest();
    }

    /**
     * Scope a query to only include users with memberships.
     */
    public function scopeWithMemberships($query)
    {
        return $query->whereHas('memberships');
    }

    /**
     * Scope a query to filter users by search term (name or email).
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        });
    }

    /**
     * Scope a query to only include users with active memberships.
     */
    public function scopeWithActiveMemberships($query)
    {
        return $query->whereHas('memberships', function ($q) {
            $q->where('is_active', true);
        });
    }

    /**
     * Scope a query to only include users with only inactive memberships (no active ones).
     */
    public function scopeWithInactiveMemberships($query)
    {
        return $query->whereHas('memberships', function ($q) {
            $q->where('is_active', false);
        })->whereDoesntHave('memberships', function ($q) {
            $q->where('is_active', true);
        });
    }

    /**
     * Scope a query to only include trashed users with memberships (including trashed memberships).
     */
    public function scopeWithTrashedMemberships($query)
    {
        return $query->whereHas('memberships', function ($q) {
            $q->withTrashed();
        });
    }

    /**
     * Scope a query to only include trashed users with active memberships (including trashed).
     */
    public function scopeWithTrashedActiveMemberships($query)
    {
        return $query->whereHas('memberships', function ($q) {
            $q->withTrashed()->where('is_active', true);
        });
    }

    /**
     * Scope a query to only include trashed users with inactive memberships (including trashed).
     */
    public function scopeWithTrashedInactiveMemberships($query)
    {
        return $query->whereHas('memberships', function ($q) {
            $q->withTrashed()->where('is_active', false);
        });
    }

    public function merchantStores()
    {
        return $this->belongsToMany(\App\Models\Store::class, 'store_user')
            ->withPivot(['role', 'status', 'permissions'])
            ->withTimestamps();
    }

    public function activeMerchantStores()
    {
        return $this->merchantStores()->wherePivot('status', 'active');
    }
}

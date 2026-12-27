<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Finds the account a merchant types at sign-in: username, email or phone.
 * Kept apart from the controller so the lookup can change without touching the rest of the API.
 * Safe to deploy before the `username` migration has run: without the column it only matches email / phone, as before.
 */
class MerchantLogin
{
    public const USERNAME_RULE = '/^[A-Za-z0-9][A-Za-z0-9._-]{2,39}$/';

    public static function hasUsernames(): bool
    {
        static $has = null;

        return $has ??= Schema::hasColumn('users', 'username');
    }

    public static function find(string $login): ?User
    {
        $login = trim($login);
        if ($login === '') {
            return null;
        }

        $query = User::query()->where(function ($q) use ($login) {
            $q->where('email', $login)->orWhere('phone', $login);
            if (self::hasUsernames() && preg_match(self::USERNAME_RULE, $login)) {
                $q->orWhere('username', mb_strtolower($login));
            }
        });

        // A phone/email match is preferred over a username match if (very unlikely) both exist.
        return $query->orderByRaw('CASE WHEN email = ? OR phone = ? THEN 0 ELSE 1 END', [$login, $login])->first();
    }
}

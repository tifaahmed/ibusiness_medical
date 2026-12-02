<?php

namespace App\Support;

use App\Models\User;

/**
 * The password a member signs in with on the app and the website (the SMS code is always the other way in).
 *
 * Only a password that was CHOSEN counts (`users.password_set_at`): older rows hold the card number or a random string.
 * Staff accounts never use it — their password opens the dashboard, so a member screen must neither check nor change it.
 */
final class MemberPassword
{
    public const MIN = 4;

    public const MAX = 12;

    /** Wrong tries against one account before password sign-in pauses (the SMS code keeps working). */
    public const MAX_ATTEMPTS = 5;

    public const LOCK_SECONDS = 900;

    /**
     * Rules for a password a MEMBER chooses: 4 to 12 characters, anything they like (owner 2026-12-01).
     *
     * @return list<string> validation rules
     */
    public static function rules(): array
    {
        return ['string', 'min:'.self::MIN, 'max:'.self::MAX];
    }

    /** For passwords STAFF type: the phone or a card number is not counted as one the member chose. */
    public static function isGuessable(User $user, string $password): bool
    {
        $typed = preg_replace('/[\s\-+]+/', '', PhoneNumbers::foldDigits($password));
        $national = PhoneNumbers::national((string) $user->phone);
        $known = array_filter([
            $user->phone, $national, $national === null ? null : ltrim($national, '0'), $national === null ? null : '2'.$national,
            ...$user->memberships()->pluck('membership_number')->all(),
        ], 'filled');

        return in_array($typed, $known, true) || count(array_unique(mb_str_split($password))) === 1;
    }
}

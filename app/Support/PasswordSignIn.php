<?php

namespace App\Support;

use App\Models\MemberExtraCard;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * The one check behind every place that accepts a password at sign-in.
 *
 * A card number is printed on the card and typed at counters, so it is never accepted as a password — old imports and the
 * old "add member" form stored it as one. And someone who holds a card (and is not staff) signs in with a password only if
 * they CHOSE it (`password_set_at`); everyone else uses the SMS code.
 */
final class PasswordSignIn
{
    public static function allows(User $user, string $password): bool
    {
        if (self::isCardNumber($user, $password)) {
            return false;
        }

        if ($user->password_set_at === null && self::isPlainMember($user) && $user->memberships()->withTrashed()->exists()) {
            return false;
        }

        return Hash::check($password, (string) $user->password);
    }

    /** No staff role and no store: the account exists for the member screens only. */
    public static function isPlainMember(User $user): bool
    {
        return ! $user->roles()->exists() && ! $user->activeMerchantStores()->exists();
    }

    /** Any card of this person or their family: live, deleted or extra. */
    public static function isCardNumber(User $user, string $password): bool
    {
        $typed = [trim($password), preg_replace('/[\s\-]+/', '', PhoneNumbers::foldDigits($password))];
        $typed = array_values(array_unique(array_filter($typed, 'filled')));

        if ($typed === []) {
            return false;
        }

        $own = Membership::withTrashed()->where('user_id', $user->id)->get(['id', 'parent_membership_id']);
        $primaryIds = $own->pluck('parent_membership_id')->filter()->merge($own->pluck('id'))->unique();
        $ids = Membership::withTrashed()->whereIn('id', $primaryIds)->orWhereIn('parent_membership_id', $primaryIds)->pluck('id');

        if ($ids->isEmpty()) {
            return false;
        }

        return Membership::withTrashed()->whereIn('id', $ids)->whereIn('membership_number', $typed)->exists()
            || MemberExtraCard::query()->whereIn('membership_id', $ids)->whereIn('card_number', $typed)->exists();
    }
}

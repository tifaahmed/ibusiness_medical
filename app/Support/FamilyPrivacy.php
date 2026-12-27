<?php

namespace App\Support;

use App\Models\Membership;
use App\Models\User;

/**
 * What one person on a family card may see of the others.
 *
 * The owner (primary holder) sees everything about their own card. A relative sees the owner's phone in full (to call)
 * and everyone else's masked, and only their own points. A relative still waiting or refused sees themselves and the
 * owner's name. A card someone left shows names only.
 */
final class FamilyPrivacy
{
    public const OWNER = 'owner';

    public const RELATIVE = 'relative';

    public const WAITING = 'waiting';

    /** The viewer's place on the card whose primary holder is `$head`; null when they are not on it. */
    public static function role(?User $viewer, Membership $head): ?string
    {
        if ($viewer === null) {
            return null;
        }

        if ($head->user_id === $viewer->id) {
            return self::OWNER;
        }

        $own = Membership::query()->where('user_id', $viewer->id)->where('parent_membership_id', $head->id)->first();

        if ($own === null) {
            return null;
        }

        return in_array($own->approval_status, ['pending', 'rejected'], true) ? self::WAITING : self::RELATIVE;
    }

    /** «01012345675» → «010••••••75». */
    public static function mask(?string $phone): ?string
    {
        if ($phone === null || mb_strlen($phone) < 6) {
            return $phone === null || $phone === '' ? $phone : '••••••';
        }

        return mb_substr($phone, 0, 3).'••••••'.mb_substr($phone, -2);
    }

    /**
     * The card opened by its number, as a member of the family may read it.
     *
     * @param  array<string, mixed>  $data  a resolved `Guest\MembershipResource`
     * @return array<string, mixed>
     */
    public static function forLookup(array $data, ?User $viewer, Membership $card): array
    {
        $head = $card->parent_membership_id ? Membership::query()->find($card->parent_membership_id) : $card;
        $role = $head ? self::role($viewer, $head) : null;

        if ($role === self::OWNER) {
            return $data;
        }

        // Only what names a person on the card: never their ID, e-mail, birth date or payments.
        $people = collect($data['family_members'] ?? [])
            ->filter(fn (array $p) => $role !== self::WAITING || self::isViewer($p['id'] ?? null, $viewer))
            ->map(function (array $p) use ($viewer) {
                $p = array_intersect_key($p, array_flip(['id', 'membership_id', 'membership_number', 'name', 'relationship', 'relationship_label', 'phone', 'photo_url', 'is_active', 'approval_status', 'state']));
                if (! self::isViewer($p['id'] ?? null, $viewer)) {
                    $p['phone'] = self::mask($p['phone'] ?? null);
                }

                return $p;
            })->values()->all();

        $data['family_members'] = $people;

        if (isset($data['user']) && is_array($data['user']) && $card->user_id !== $viewer?->id) {
            $data['user']['email'] = null;
            // The owner's number is for calling them; another relative's own card shows theirs masked.
            if ($card->id !== $head?->id) {
                $data['user']['phone'] = self::mask($data['user']['phone'] ?? null);
            }
        }

        if ($role === self::WAITING) {
            $data = array_merge($data, ['usages' => [], 'total_paid' => 0, 'card_layouts' => [], 'card_url' => null]);
            if (isset($data['user']) && is_array($data['user']) && $card->user_id !== $viewer?->id) {
                $data['user']['phone'] = null;
                $data['user']['avatar_url'] = null;
            }
        }

        return $data;
    }

    private static function isViewer(mixed $membershipId, ?User $viewer): bool
    {
        return $viewer !== null && $membershipId !== null
            && Membership::query()->whereKey($membershipId)->where('user_id', $viewer->id)->exists();
    }
}

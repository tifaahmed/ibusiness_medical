<?php

namespace App\Support;

use App\Models\Membership;
use Illuminate\Http\Request;

/**
 * Who is looking at a card opened by its number.
 *
 * A card number is short and guessable, so it proves nothing: names, phones and
 * usage are answered only to a signed-in member of the SAME family card.
 */
final class CardViewer
{
    public static function isFamily(Request $request, Membership $card): bool
    {
        $user = $request->user('sanctum');
        if ($user === null) {
            return false;
        }

        $family = $card->parent_membership_id ?: $card->id;

        return Membership::where('user_id', $user->id)
            ->get(['id', 'parent_membership_id'])
            ->contains(fn (Membership $own) => ($own->parent_membership_id ?: $own->id) === $family);
    }

    /**
     * What anyone holding a card number may read: validity, plan and expiry. Never the person.
     *
     * @param  array<string, mixed>  $data  a resolved `Guest\MembershipResource`
     * @return array<string, mixed>
     */
    public static function redact(array $data): array
    {
        return array_merge($data, [
            'job_title' => null,
            'company_name' => null,
            'user' => ['id' => null, 'name' => '', 'email' => null, 'phone' => null, 'avatar_url' => null],
            'family_members' => [],
            'total_paid' => 0,
            'usages' => [],
            'partner' => null,
            'card_layouts' => [],
            'card_url' => null,
        ]);
    }
}

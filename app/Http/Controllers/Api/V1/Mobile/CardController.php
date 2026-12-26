<?php

namespace App\Http\Controllers\Api\V1\Mobile;

use App\Http\Controllers\Api\V1\Mobile\Concerns\RespondsCompactly;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "See my card" by membership number, no sign-in — the app's second way in.
 *
 * The number is a guessable key, so without a sign-in the answer says only
 * whether the card is valid, its plan and its expiry: `holder` is empty and
 * `members` is [] (the keys stay for app builds already installed). Throttled
 * at the route, and repeated unknown numbers are blocked.
 */
class CardController extends Controller
{
    use RespondsCompactly;

    public function show(Request $request, string $number): JsonResponse
    {
        $membership = Membership::visible()
            ->matchingNumber($number)
            ->with('user:id,name,phone')
            ->first();

        abort_unless($membership, 404);

        // Names only for a signed-in member of this family card (see CardViewer).
        $family = \App\Support\CardViewer::isFamily($request, $membership);

        $head = $membership->parent_membership_id ? $membership->parent : $membership;
        $waiting = \App\Support\FamilyPrivacy::role($request->user('sanctum'), $head) === \App\Support\FamilyPrivacy::WAITING;

        $members = ! $family || $waiting ? [] : $membership->relatives()
            ->with('user:id,name')
            ->where('is_active', true)
            ->orderBy('created_at')
            ->get(['id', 'user_id', 'relationship'])
            ->map(fn ($m) => ['id' => $m->id, 'name' => (string) $m->user?->name, 'relationship' => \App\Enums\FamilyMember\RelationshipEnum::tryFrom((string) $m->relationship)?->label() ?? (string) $m->relationship])
            ->values()
            ->all();

        // Never cached publicly: it is one person's card, keyed by a guessable number.
        return $this->respond($request, [
            'number' => $membership->membership_number,
            'active' => (bool) ($membership->is_active ?? false),
            // trial / trial_expired / active / expired, the price, and how to buy or call — see `MembershipStatus`.
            'status' => \App\Support\MembershipStatus::forCard($membership),
            'valid_from' => $membership->registration_date?->format('Y-m-d'),
            'valid_to' => $membership->expiration_date?->format('Y-m-d'),
            /* Only whether a phone is attached (never which): a card without one is asked to add it. */
            'has_phone' => \App\Support\PhoneNumbers::national((string) $membership->user?->phone) !== null,
            'holder' => $family ? (string) ($membership->user?->name ?? '') : '',
            'members' => $members,
        ], 0)->header('Cache-Control', 'private, no-store');
    }
}

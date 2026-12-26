<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Enums\FamilyMember\RelationshipEnum;
use App\Http\Controllers\Controller;
use App\Models\LoyaltyTransaction;
use App\Models\Membership;
use App\Models\User;
use App\Support\FamilyPrivacy;
use App\Services\Loyalty\QuizBadges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The family a member belongs to, seen from the inside: every person on the card with their phone, card number,
 * loyalty points and earned badges. A relative sees the card they belong to (the primary holder first); a primary
 * member sees their own card, and — if they used to be a relative before paying — the card they came from as `former`.
 * Everyone in a group sees the others (that is the point of a family card), and nobody outside it sees any of it.
 */
class FamilyOverviewController extends Controller
{
    public function __construct(private readonly QuizBadges $badges) {}

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $me = $user->memberships()->latest('id')->first();

        if (! $me instanceof Membership) {
            return response()->json(['data' => ['role' => null, 'current' => [], 'former' => [], 'former_label' => null]]);
        }

        $isRelative = $me->isRelative();
        $headId = $isRelative ? $me->parent_membership_id : $me->id;

        return response()->json(['data' => [
            'role' => $isRelative ? 'relative' : 'primary',
            'current' => $this->seenBy($this->group($headId, $me), $me),
            // The old family stays visible after paying: the card the member came from and the people still on it.
            'former' => $me->former_parent_membership_id ? $this->namesOnly($this->group((int) $me->former_parent_membership_id, $me)) : [],
            'can_add_relatives' => ! $isRelative,
        ]]);
    }

    /**
     * The owner sees the whole card. A relative sees the owner's phone, their own, the rest masked, and only their own
     * points. A relative still waiting or refused sees themselves and the owner's name.
     *
     * @param  list<array<string, mixed>>  $people
     * @return list<array<string, mixed>>
     */
    private function seenBy(array $people, Membership $me): array
    {
        if (! $me->isRelative()) {
            return $people;
        }

        if (in_array($me->approval_status, ['pending', 'rejected'], true)) {
            return array_values(array_map(
                fn (array $p) => $p['is_me'] ? $p : $this->nameOnly($p),
                array_filter($people, fn (array $p) => $p['is_me'] || $p['is_primary']),
            ));
        }

        return array_map(function (array $p) {
            if ($p['is_me']) {
                return $p;
            }

            return array_merge($p, ['points' => 0, 'phone' => $p['is_primary'] ? $p['phone'] : FamilyPrivacy::mask($p['phone'])]);
        }, $people);
    }

    /**
     * A card someone left: who is on it, and nothing else.
     *
     * @param  list<array<string, mixed>>  $people
     * @return list<array<string, mixed>>
     */
    private function namesOnly(array $people): array
    {
        return array_map(fn (array $p) => $p['is_me'] ? $p : $this->nameOnly($p), $people);
    }

    /**
     * @param  array<string, mixed>  $p
     * @return array<string, mixed> the same keys, so older apps keep drawing the row
     */
    private function nameOnly(array $p): array
    {
        return array_merge($p, [
            'phone' => null, 'phone_verified' => false, 'avatar_url' => null, 'membership_number' => '', 'points' => 0, 'badges' => [],
            'national_id' => null, 'date_of_birth' => null, 'state' => null, 'is_trial' => false, 'expires_on' => null,
            'approval_status' => null, 'rejection_reason' => null, 'fee_type' => null, 'card_has_back' => false,
        ]);
    }

    /** @return list<array<string, mixed>> the primary holder first, then the relatives */
    private function group(?int $headId, Membership $me): array
    {
        if (! $headId) {
            return [];
        }

        $head = Membership::query()->with('user')->find($headId);

        if (! $head instanceof Membership) {
            return [];
        }

        $people = collect([$head])->merge(
            Membership::query()->with('user')->where('parent_membership_id', $head->id)->orderBy('id')->get(),
        )->unique('id');

        // The National ID and birth date are the card owner's to see on their OWN family; a relative looking at the
        // card they belong to (or the one they left) sees names, phones, points and badges only.
        $ownerView = ! $me->isRelative() && $head->id === $me->id;

        return $people->map(fn (Membership $m) => $this->person($m, $m->id === $head->id, $m->id === $me->id, $ownerView))->values()->all();
    }

    /** @return array<string, mixed> */
    private function person(Membership $m, bool $isHead, bool $isMe, bool $ownerView = false): array
    {
        $user = $m->user;
        $relationship = $m->relationship ? RelationshipEnum::tryFrom($m->relationship) : null;
        $earned = $user ? collect($this->badges->catalog($user->id)['badges'])->where('earned', true) : collect();

        return [
            'id' => $m->id,
            'name' => $user?->name,
            'phone' => $user?->phone,
            'phone_verified' => $user?->phone_verified_at !== null,
            'avatar_url' => $user ? get_image_url($user, 'avatar') : null,
            'membership_number' => $m->membership_number,
            'is_primary' => $isHead,
            'is_me' => $isMe,
            'relationship' => $m->relationship,
            'relationship_label' => $relationship?->label(),
            'is_active' => (bool) $m->is_active,
            'approval_status' => $m->approval_status,
            'rejection_reason' => $m->rejection_reason,
            // The card's own state (the backend decides; `Membership::state()`): a relative on a TRIAL card shows `trial` until the trial ends,
            // then `expired`. The date is the relative's own end date when it has one (a trial relative carries the primary's), else the card's.
            'state' => $m->state(),
            'is_trial' => $m->state() === Membership::STATE_TRIAL,
            'expires_on' => ($m->expiration_date ?? $m->governingCard()->expiration_date)?->format('Y-m-d'),
            // The owner may complete / remove their relatives from the app (never themselves).
            'editable' => $ownerView && ! $isHead,
            'national_id' => $ownerView ? $m->national_id : null,
            /* `free` = staff made this relative free (never asked to pay); `paid` or null otherwise. */
            'fee_type' => $m->relative_fee_type,
            /* False = the admin switched this card's back off. */
            'card_has_back' => \App\Services\CardGenerationService::hasBackFor($m),
            'date_of_birth' => $ownerView ? $user?->date_of_birth?->format('Y-m-d') : null,
            'points' => $user ? LoyaltyTransaction::balanceOf($user->id) : 0,
            'badges' => $earned->map(fn ($b) => ['title' => $b['title'] ?? ($b['key'] ?? ''), 'icon' => $b['icon'] ?? null, 'quiz' => $b['quiz'] ?? null])->values()->all(),
        ];
    }
}

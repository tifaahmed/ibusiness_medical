<?php

namespace App\Http\Controllers\Api\V1\Partner;

use App\Http\Controllers\Controller;
use App\Http\Resources\Partner\PartnerMembershipResource;
use App\Models\Membership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membership lookup for partner properties.
 *
 * One GET, one membership number, the card summary back as JSON. The caller is
 * another server holding the shared key — see `VerifyPartnerApiKey`.
 */
class MembershipController extends Controller
{
    public function show(Request $request, string $membershipNumber): JsonResponse
    {
        $membership = Membership::query()
            ->visible()
            ->with([
                'user',
                'company',
                'relatives' => fn ($query) => $query
                    ->with('user')
                    ->where('is_active', true)
                    ->orderBy('created_at'),
                /*
                 * The member's own addresses, with the governorate and city
                 * names the resource translates for the caller's locale.
                 */
                'addresses' => fn ($query) => $query
                    ->with(['governorate', 'city'])
                    ->orderBy('created_at'),
            ])
            /*
             * Slug as well as number: the slug is what the member sees in their
             * own card URL, so it is what they are most likely to paste in.
             * The scope is shared with `Membership::earnsMemberPrice()`, so a
             * number this answers for is a number an order prices for.
             */
            ->matchingNumber($membershipNumber)
            ->first();

        if (! $membership) {
            return response()->json([
                'message' => __('home.member_card_modal.not_found'),
            ], Response::HTTP_NOT_FOUND);
        }

        $data = (new PartnerMembershipResource($membership))->resolve($request);

        // The website shows this page to anyone: the person is answered only when it forwards a family member's sign-in.
        if (! \App\Support\CardViewer::isFamily($request, $membership)) {
            $data = array_merge($data, ['member' => null, 'family_members' => [], 'addresses' => [], 'job_title' => null, 'company_name' => null]);
        } else {
            $head = $membership->parent_membership_id ? $membership->parent : $membership;
            $role = \App\Support\FamilyPrivacy::role($request->user('sanctum'), $head);

            if ($role !== \App\Support\FamilyPrivacy::OWNER) {
                // Birth dates are the owner's to see; a waiting relative gets the owner's name only.
                $data['family_members'] = $role === \App\Support\FamilyPrivacy::WAITING
                    ? []
                    : collect($data['family_members'])->map(fn (array $p) => array_merge($p, ['date_of_birth' => null]))->all();
                $data['addresses'] = [];
                if ($role === \App\Support\FamilyPrivacy::WAITING && isset($data['member']['name'])) {
                    $data['member'] = array_merge(array_fill_keys(array_keys($data['member']), null), ['name' => $data['member']['name']]);
                }
            }
        }

        return response()->json(['data' => $data])->header('Cache-Control', 'private, no-store');
    }
}

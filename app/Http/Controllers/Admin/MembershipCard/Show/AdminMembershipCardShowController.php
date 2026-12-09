<?php

namespace App\Http\Controllers\Admin\MembershipCard\Show;

use App\Http\Controllers\Concerns\ScopesByMembershipCardCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Http\Resources\Admin\MembershipCard\Show\AdminMembershipCardShowResource;
use App\Models\Membership;
use App\Models\MembershipCard;
use App\Models\Partner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminMembershipCardShowController extends BaseController
{
    use ScopesByMembershipCardCreator;

    public function __invoke(Request $request, MembershipCard $card): Response
    {
        $this->assertCanManageCard($card);
        $ids = $card->membership_ids ?: [];

        $memberships = Membership::withTrashed()
            ->whereIn('id', $ids)
            ->with([
                'user:id,name,email,phone,slug',
                'partner:id,title',
                'governorate:id,name',
                'city:id,name',
                'company:id,name',
                'relatives' => fn ($q) => $q->with('user')->orderBy('id'),
            ])
            ->orderByRaw('CAST(membership_number AS UNSIGNED) ASC')
            ->get();

        $card->setRelation('loadedMemberships', $memberships);
        $card->setAttribute('unissuedNumbers', $this->unissued($card, $memberships));
        $card->load(['creator:id,name,email', 'media']);
        $card->load('cardTemplate');

        // All memberships in a batch share the same partner_id by construction,
        // so the first one is enough to drive the card preview.
        $partnerId = $memberships->first()?->partner_id;
        $partner = $partnerId ? Partner::find($partnerId) : null;
        $partnerPayload = $partner ? [
            'id' => $partner->id,
            'title' => $partner->title,
            'image' => $partner->image ?: null,
            'card_x' => $partner->card_x,
            'card_y' => $partner->card_y,
            'card_scale' => $partner->card_scale,
        ] : null;

        return Inertia::render('Admin/MembershipCard/Show', [
            'card' => (new AdminMembershipCardShowResource($card))->resolve($request),
            'partner' => $partnerPayload,
            'cardTemplate' => $card->cardTemplate,
            // Every physical design the batch can be switched to (soft designs are for screens only).
            'physicalTemplates' => \App\Models\CardTemplate::physical()->orderBy('id')->get(['id', 'name', 'status'])
                ->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'status' => $t->status->value])->values(),
            'canManageTemplate' => $request->user()->canAny(['create membership card patches', 'create own membership card patches', 'create partner membership card patches']),
            'cardPrint' => \App\Support\CardPrint::forBatch($card),
        ]);
    }

    /**
     * Numbers the batch reserves that no membership holds yet — printed cards nobody has been given. They are not rows
     * in `memberships` (a batch creates none), so they are listed from the batch's own range.
     *
     * @return array<int, string>
     */
    private function unissued(MembershipCard $card, $memberships): array
    {
        $held = $memberships->pluck('membership_number')->map(fn ($n) => (string) $n)->flip();
        $taken = [];
        foreach (array_chunk(\App\Support\BatchNumbers::numbersOf($card), 1000) as $chunk) {
            foreach (Membership::withTrashed()->whereIn('membership_number', $chunk)->pluck('membership_number') as $n) {
                $taken[(string) $n] = true;
            }
        }

        return array_values(array_filter(\App\Support\BatchNumbers::numbersOf($card), fn ($n) => ! isset($held[$n]) && ! isset($taken[$n])));
    }
}

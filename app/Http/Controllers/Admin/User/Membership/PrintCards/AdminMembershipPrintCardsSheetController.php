<?php

namespace App\Http\Controllers\Admin\User\Membership\PrintCards;

use App\Http\Controllers\Concerns\ScopesByMembershipCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\CardLayout;
use App\Models\CardSheetTemplate;
use App\Models\CardTemplate;
use App\Models\Membership;
use App\Models\Partner;
use App\Support\CardPrint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Step 2 of printing members' cards: put the chosen members on A4 sheets (a sheet design of 8 or 10 per page) and choose a design for all of
 * them or for each one. Read-only: nothing is saved, the PDF is built in the browser like every other card PDF here.
 */
class AdminMembershipPrintCardsSheetController extends BaseController
{
    use ScopesByMembershipCreator;

    public const MAX_CARDS = 500;

    public function page(Request $request): Response
    {
        $standard = CardPrint::toArray();

        return Inertia::render('Admin/User/Membership/PrintCardsSheet', [
            'sheets' => CardSheetTemplate::orderBy('id')->get()->map(function ($t) use ($standard) {
                $l = is_array($t->layout) ? $t->layout : [];
                $print = array_merge(['width' => $standard['width'], 'height' => $standard['height']], is_array($l['print'] ?? null) ? $l['print'] : []);
                $print['back_width'] = $print['width'];
                $print['back_height'] = $print['height'];

                return ['id' => $t->id, 'name' => $t->name, 'per_page' => CardPrint::normalizeSheet($l)['per_page'], 'print' => $print + ['sheet' => CardPrint::normalizeSheet($l)]];
            })->values(),
            // The batch layout setting, offered as "Standard" so printing still works before any sheet design exists.
            'standard' => $standard,
            'templates' => CardTemplate::physical()->orderBy('id')->get(),
            'maxCards' => self::MAX_CARDS,
        ]);
    }

    /** The chosen members with what a card is drawn from: number, partner and, when the member has one, the design made for them alone. */
    public function data(Request $request): JsonResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_CARDS], 'ids.*' => ['integer']]);

        $query = Membership::query()->whereIn('id', $data['ids'])->with('user:id,name,phone');
        $this->applyMembershipScope($query);
        $members = $query->get()->keyBy('id');

        $partners = Partner::whereIn('id', $members->pluck('partner_id')->filter()->unique())->get()->keyBy('id');
        $own = CardLayout::whereIn('membership_id', $members->keys())->where('mode', 'full')->get()->keyBy('membership_id');
        $custom = array_flip(CardLayout::customisedMembershipIds());

        $rows = [];
        foreach ($data['ids'] as $id) { // keep the order the admin chose
            $m = $members->get($id);
            if (! $m) {
                continue;
            }
            $p = $partners->get($m->partner_id);
            $cl = isset($custom[$m->id]) ? $own->get($m->id) : null;
            $rows[] = [
                'id' => $m->id,
                'membership_number' => (string) $m->membership_number,
                'slug' => $m->slug,
                'name' => $m->user?->name,
                'partner' => $p ? ['id' => $p->id, 'title' => $p->title, 'image' => $p->image ?: null, 'card_x' => $p->card_x, 'card_y' => $p->card_y, 'card_scale' => $p->card_scale] : null,
                'own_design' => $cl ? [
                    'card_template_id' => $cl->card_template_id,
                    'layout' => $cl->layout,
                    'field_values' => $cl->field_values,
                    'overrides' => array_filter([
                        'qr' => $cl->qr_x !== null ? ['x' => (float) $cl->qr_x, 'y' => (float) $cl->qr_y, 'scale' => (float) $cl->qr_scale] : null,
                        'fields' => $cl->fields_x !== null ? ['x' => (float) $cl->fields_x, 'y' => (float) $cl->fields_y, 'scale' => (float) $cl->fields_scale] : null,
                        'partner' => $cl->partner_x !== null ? ['x' => (float) $cl->partner_x, 'y' => (float) $cl->partner_y, 'scale' => (float) $cl->partner_scale] : null,
                    ]),
                ] : null,
            ];
        }

        return response()->json(['members' => $rows]);
    }
}

<?php

namespace App\Http\Controllers\Admin\MembershipCard\Sheet;

use App\Http\Controllers\Concerns\ScopesByMembershipCardCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\Membership;
use App\Models\CardSheetTemplate;
use App\Models\MembershipCard;
use App\Models\Partner;
use App\Support\CardPrint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The sheet editor: shows the A4 sheet with the first 10 cards of a batch in their real design and lets the admin move and
 * size every card (drag, or type centimetres). One button saves the whole layout — position and size of EACH card plus the
 * pin strip and margins — as the single `card_sheet_layout` setting, which every PDF (fronts, backs, mirror, batch) then uses.
 */
class AdminMembershipCardSheetController extends BaseController
{
    use ScopesByMembershipCardCreator;

    public function show(Request $request, MembershipCard $card): Response
    {
        $this->assertCanManageCard($card);

        // 10 is the sheet's rule; a couple more are loaded in case the printed size lets more fit.
        $ids = array_slice($card->membership_ids ?: [], 0, 12);
        $memberships = Membership::withTrashed()->whereIn('id', $ids)
            ->orderByRaw('CAST(membership_number AS UNSIGNED) ASC')->get(['id', 'membership_number', 'slug']);

        $card->load('cardTemplate');
        $partner = ($pid = Membership::withTrashed()->whereIn('id', $card->membership_ids ?: [0])->value('partner_id')) ? Partner::find($pid) : null;

        return Inertia::render('Admin/MembershipCard/SheetEditor', [
            'card' => [
                'id' => $card->id,
                'batch_name' => $card->batch_name,
                'display_prefix' => $card->display_prefix,
                'display_groups' => $card->display_groups,
                'layout_overrides' => $card->layout_overrides,
                'partner_logo_url' => $card->getFirstMediaUrl('partner_logo') ?: null,
                'memberships' => $memberships->isNotEmpty()
                    ? $memberships->map(fn ($m) => ['id' => $m->id, 'membership_number' => $m->membership_number, 'slug' => $m->slug])->values()
                    // A batch with no member yet only reserves its numbers: draw placeholders from those numbers, so the
                    // layout can still be edited. The layout is one setting for every batch, so nothing here is saved per member.
                    : collect(array_slice(\App\Support\BatchNumbers::numbersOf($card), 0, 12))
                        ->map(fn ($n) => ['id' => null, 'membership_number' => (string) $n, 'slug' => strtolower((string) $n)])->values(),
            ],
            'partner' => $partner ? ['id' => $partner->id, 'title' => $partner->title, 'image' => $partner->image ?: null, 'card_x' => $partner->card_x, 'card_y' => $partner->card_y, 'card_scale' => $partner->card_scale] : null,
            'cardTemplate' => $card->cardTemplate,
            'cardPrint' => CardPrint::toArray(),
            'cutFrame' => CardPrint::cutFrame(),
            'sheetTemplates' => CardSheetTemplate::orderBy('name')->get(['id', 'name', 'layout'])->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'layout' => $t->layout])->values(),
            // Saving is a write: the same permissions as creating a batch (the page itself only needs a view permission).
            'canSave' => $request->user()->canAny(['create membership card patches', 'create own membership card patches', 'create partner membership card patches']),
        ]);
    }

    public function save(Request $request, MembershipCard $card): RedirectResponse
    {
        $this->assertCanManageCard($card);
        $data = $request->validate($this->layoutRules());

        try {
            // The card sizes first (the sheet's own maths reads them), then the layout — one Save keeps both.
            if (is_array($data['print'] ?? null)) {
                CardPrint::savePrint($data['print']);
            }
            $clean = CardPrint::saveSheet($data);
            CardPrint::setDefaultSheetId(0); // saved by hand from a batch: the batch layout is its own again
        } catch (\Throwable $e) {
            Log::error('Failed to save the card sheet layout', ['card_id' => $card->id, 'error_message' => $e->getMessage(), 'error_trace' => $e->getTraceAsString()]);

            return back()->withErrors(['error' => 'Failed to save the sheet layout. Please try again.']);
        }

        Log::info('Card sheet layout saved', ['card_id' => $card->id, 'by' => $request->user()?->id, 'cards' => count($clean['cards'])]);

        return back()->with('success', 'Sheet layout saved. Every PDF built from now on uses it.');
    }

    /** The cut frame (cutter size) is remembered on its own, so it is never typed again; it does not touch the layout or the PDF. */
    public function saveCutFrame(Request $request, MembershipCard $card): RedirectResponse
    {
        $this->assertCanManageCard($card);
        $data = $request->validate(['on' => ['nullable', 'boolean'], 'width' => ['nullable', 'numeric', 'min:0.5', 'max:40'], 'height' => ['nullable', 'numeric', 'min:0.5', 'max:40']]);

        try {
            CardPrint::saveCutFrame($data);
        } catch (\Throwable $e) {
            Log::error('Failed to save the cut frame', ['card_id' => $card->id, 'error_message' => $e->getMessage(), 'error_trace' => $e->getTraceAsString()]);

            return back()->withErrors(['error' => 'Could not save the cut frame.']);
        }

        return back();
    }

    /** Save the editor's current layout under a name (a preset). It does not change the active layout — Save does that. */
    public function storeTemplate(Request $request, MembershipCard $card): RedirectResponse
    {
        $this->assertCanManageCard($card);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']] + $this->layoutRules());

        try {
            $layout = CardPrint::normalizeSheet($data);
            $layout['print'] = $this->cleanPrint($data['print'] ?? []);
            CardSheetTemplate::create(['name' => trim($data['name']), 'layout' => $layout, 'created_by' => $request->user()?->id]);
        } catch (\Throwable $e) {
            Log::error('Failed to save a card sheet template', ['card_id' => $card->id, 'error_message' => $e->getMessage(), 'error_trace' => $e->getTraceAsString()]);

            return back()->withErrors(['error' => 'Failed to save the template. Please try again.']);
        }

        return back()->with('success', 'Template saved.');
    }

    /** Soft delete (the row stays in the table). */
    public function destroyTemplate(Request $request, MembershipCard $card, CardSheetTemplate $template): RedirectResponse
    {
        $this->assertCanManageCard($card);
        $template->delete();
        Log::info('Card sheet template deleted', ['template_id' => $template->id, 'by' => $request->user()?->id]);

        return back()->with('success', 'Template deleted.');
    }

    private function cleanPrint(array $p): array
    {
        $out = [];
        foreach (['width', 'height', 'back_width', 'back_height'] as $k) {
            if (isset($p[$k]) && is_numeric($p[$k]) && (float) $p[$k] > 0) {
                $out[$k] = round(max(1.0, min(28.0, (float) $p[$k])), 2);
            }
        }

        return $out;
    }

    private function layoutRules(): array
    {
        return [
            'top_reserve' => ['nullable', 'numeric'],
            'side_margin' => ['nullable', 'numeric'],
            'pin_y' => ['nullable', 'numeric'],
            'guides' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'in:8,10'],
            'pin_dx' => ['nullable', 'numeric'], 'gap_x' => ['nullable', 'numeric'], 'gap_y' => ['nullable', 'numeric'], 'line_mode' => ['nullable', 'in:long,both'], 'line_mm' => ['nullable', 'numeric'], 'line_dark' => ['nullable', 'numeric'],
            'h_lines' => ['nullable', 'array', 'max:12'],
            'h_lines.*' => ['nullable', 'numeric'],
            'v_lines' => ['nullable', 'array', 'max:4'],
            'v_lines.*' => ['nullable', 'numeric'],
            'print' => ['nullable', 'array'],
            'print.width' => ['nullable', 'numeric'],
            'print.height' => ['nullable', 'numeric'],
            'print.back_width' => ['nullable', 'numeric'],
            'print.back_height' => ['nullable', 'numeric'],
            'cards' => ['nullable', 'array', 'max:40'],
            'cards.*' => ['nullable', 'array'],
            'cards.*.dx' => ['nullable', 'numeric'],
            'cards.*.dy' => ['nullable', 'numeric'],
            'cards.*.w' => ['nullable', 'numeric'],
            'cards.*.h' => ['nullable', 'numeric'],
        ];
    }
}

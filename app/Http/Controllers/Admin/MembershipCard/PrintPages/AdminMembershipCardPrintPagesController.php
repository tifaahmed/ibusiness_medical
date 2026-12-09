<?php

namespace App\Http\Controllers\Admin\MembershipCard\PrintPages;

use App\Http\Controllers\Concerns\ScopesByMembershipCardCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\Membership;
use App\Models\MembershipCard;
use App\Models\MembershipCardPrintMark;
use App\Models\Partner;
use App\Support\BatchNumbers;
use App\Support\CardPrint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The print pages of a batch: the A4 sheets the batch prints on, viewable as one PDF, with a record of which sheets were printed
 * ("done printing") and a way to take it back per sheet or per file. Nothing is ever deleted: taking back stamps `undone_at`.
 */
class AdminMembershipCardPrintPagesController extends BaseController
{
    use ScopesByMembershipCardCreator;

    public function show(Request $request, MembershipCard $card): Response
    {
        $this->assertCanManageCard($card);

        $memberships = Membership::withTrashed()->whereIn('id', $card->membership_ids ?: [])
            ->orderByRaw('CAST(membership_number AS UNSIGNED) ASC')->get(['id', 'membership_number', 'slug']);

        $card->load('cardTemplate');
        $partner = ($pid = Membership::withTrashed()->whereIn('id', $card->membership_ids ?: [0])->value('partner_id')) ? Partner::find($pid) : null;

        $marks = MembershipCardPrintMark::with('printer:id,name')->where('membership_card_id', $card->id)
            ->orderByDesc('id')->limit(1000)->get()
            ->map(fn ($m) => [
                'id' => $m->id, 'run_id' => $m->run_id, 'mode' => $m->mode, 'sheet_no' => $m->sheet_no,
                'from_number' => $m->from_number, 'to_number' => $m->to_number,
                'printed_by' => $m->printer?->name, 'printed_at' => $m->printed_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                'undone' => $m->undone_at !== null,
            ])->values();

        return Inertia::render('Admin/MembershipCard/PrintPages', [
            'card' => [
                'id' => $card->id,
                'batch_name' => $card->batch_name,
                'display_prefix' => $card->display_prefix,
                'display_groups' => $card->display_groups,
                'layout_overrides' => $card->layout_overrides,
                'partner_logo_url' => $card->getFirstMediaUrl('partner_logo') ?: null,
                'memberships' => $memberships->isNotEmpty()
                    ? $memberships->map(fn ($m) => ['id' => $m->id, 'membership_number' => $m->membership_number, 'slug' => $m->slug])->values()
                    : collect(BatchNumbers::numbersOf($card))->map(fn ($n) => ['id' => null, 'membership_number' => (string) $n, 'slug' => strtolower((string) $n)])->values(),
            ],
            'partner' => $partner ? ['id' => $partner->id, 'title' => $partner->title, 'image' => $partner->image ?: null, 'card_x' => $partner->card_x, 'card_y' => $partner->card_y, 'card_scale' => $partner->card_scale] : null,
            'cardTemplate' => $card->cardTemplate,
            'cardPrint' => CardPrint::forBatch($card),
            'marks' => $marks,
            'mode' => in_array($request->query('mode'), MembershipCardPrintMark::MODES, true) ? $request->query('mode') : 'both',
            'canMark' => $request->user()->canAny(['create membership card patches', 'create own membership card patches', 'create partner membership card patches']),
        ]);
    }

    /** "Done printing": one file (run) holding the sheets shown. Sheets already printed in that mode are skipped, not doubled. */
    public function mark(Request $request, MembershipCard $card): RedirectResponse
    {
        $this->assertCanManageCard($card);
        $data = $request->validate([
            'mode' => ['required', Rule::in(MembershipCardPrintMark::MODES)],
            'sheets' => ['required', 'array', 'min:1', 'max:500'],
            'sheets.*.no' => ['required', 'integer', 'min:1', 'max:100000'],
            'sheets.*.from' => ['nullable', 'string', 'max:40'],
            'sheets.*.to' => ['nullable', 'string', 'max:40'],
        ]);

        try {
            $runId = (string) Str::uuid();
            $made = 0;
            DB::transaction(function () use ($card, $data, $request, $runId, &$made) {
                $already = MembershipCardPrintMark::active()->where('membership_card_id', $card->id)->where('mode', $data['mode'])->lockForUpdate()->pluck('sheet_no')->all();
                foreach ($data['sheets'] as $s) {
                    if (in_array((int) $s['no'], $already, true)) {
                        continue;
                    }
                    $already[] = (int) $s['no'];
                    MembershipCardPrintMark::create([
                        'membership_card_id' => $card->id, 'run_id' => $runId, 'mode' => $data['mode'], 'sheet_no' => (int) $s['no'],
                        'from_number' => $s['from'] ?? null, 'to_number' => $s['to'] ?? null,
                        'printed_by' => $request->user()?->id, 'printed_at' => now(),
                    ]);
                    $made++;
                }
            });
        } catch (\Throwable $e) {
            Log::error('Failed to record a printed file', ['card_id' => $card->id, 'error_message' => $e->getMessage(), 'error_trace' => $e->getTraceAsString()]);

            return back()->withErrors(['error' => 'Could not record the printing. Please try again.']);
        }

        Log::info('Card batch sheets marked printed', ['card_id' => $card->id, 'mode' => $data['mode'], 'sheets' => $made, 'by' => $request->user()?->id]);

        return back()->with($made ? 'success' : 'error', $made ? "Marked {$made} sheet(s) as printed." : 'Those sheets were already marked as printed.');
    }

    /** Take printing back: one sheet (`mark_id`) or a whole file (`run_id`: every sheet of that "done printing" press). Rows stay, stamped. */
    public function undo(Request $request, MembershipCard $card): RedirectResponse
    {
        $this->assertCanManageCard($card);
        $data = $request->validate(['mark_id' => ['nullable', 'integer'], 'run_id' => ['nullable', 'string', 'max:36']]);
        if (empty($data['mark_id']) && empty($data['run_id'])) {
            return back()->withErrors(['error' => 'Nothing chosen to take back.']);
        }

        $q = MembershipCardPrintMark::active()->where('membership_card_id', $card->id);
        ! empty($data['mark_id']) ? $q->where('id', $data['mark_id']) : $q->where('run_id', $data['run_id']);
        $n = $q->update(['undone_at' => now(), 'undone_by' => $request->user()?->id]);

        Log::info('Card batch printing taken back', ['card_id' => $card->id, 'rows' => $n, 'by' => $request->user()?->id, 'input' => $data]);

        return back()->with('success', $n ? "Took back {$n} sheet(s)." : 'Nothing to take back.');
    }
}

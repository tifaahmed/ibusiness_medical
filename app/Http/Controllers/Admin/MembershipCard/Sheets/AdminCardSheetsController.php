<?php

namespace App\Http\Controllers\Admin\MembershipCard\Sheets;

use App\Http\Controllers\Controller as BaseController;
use App\Enums\Card\SheetPerPageEnum;
use App\Models\CardSheetTemplate;
use App\Models\CardTemplate;
use App\Support\CardPrint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Sheets": the A4 sheet designs (any number, each for 8 or 10 cards per page) kept as named `card_sheet_templates`. A sheet design holds the
 * printed card size, the position/size of every card, the cut lines and the pin mark. They are used when printing members' cards, and the
 * ones saved from a batch's sheet editor appear here too. Nothing here touches the batch layout setting (`card_sheet_layout`).
 */
class AdminCardSheetsController extends BaseController
{
    private const CAN_CREATE = ['create membership card patches', 'create own membership card patches', 'create partner membership card patches'];

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/MembershipCard/Sheets/Index', [
            'sheets' => CardSheetTemplate::orderBy('id')->get()->map(fn ($t) => $this->row($t))->values(),
            'defaultId' => CardPrint::defaultSheetId(),
            'canManage' => $request->user()->canAny(self::CAN_CREATE),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeWrite($request);
        $data = $request->validate(['name' => ['nullable', 'string', 'max:120'], 'per_page' => ['nullable', 'integer', Rule::in(SheetPerPageEnum::values())]]);

        $layout = CardPrint::normalizeSheet(['per_page' => (int) ($data['per_page'] ?? SheetPerPageEnum::default()->value)]);
        $layout['print'] = $this->currentPrint();
        $t = CardSheetTemplate::create(['name' => trim((string) ($data['name'] ?? '')) !== '' ? trim($data['name']) : 'Sheet '.(CardSheetTemplate::withTrashed()->max('id') + 1), 'layout' => $layout, 'created_by' => $request->user()?->id]);
        Log::info('Card sheet design created', ['id' => $t->id, 'by' => $request->user()?->id]);

        return redirect()->route('admin.card-sheets.edit', $t->id)->with('success', 'Sheet created — choose 8 or 10 per page, set it up and press Save.');
    }

    /** Batches print with this sheet from now on (it is copied into the batch layout; saving the sheet again keeps it in step). */
    public function makeDefault(Request $request, CardSheetTemplate $sheet): RedirectResponse
    {
        $this->authorizeWrite($request);
        CardPrint::applySheetAsDefault($sheet);
        Log::info('Card sheet design set as the batch default', ['id' => $sheet->id, 'by' => $request->user()?->id]);

        return back()->with('success', "Batches now print with “{$sheet->name}”.");
    }

    public function duplicate(Request $request, CardSheetTemplate $sheet): RedirectResponse
    {
        $this->authorizeWrite($request);
        $copy = CardSheetTemplate::create(['name' => mb_substr($sheet->name, 0, 108).' (copy)', 'layout' => $sheet->layout, 'created_by' => $request->user()?->id]);

        return redirect()->route('admin.card-sheets.edit', $copy->id)->with('success', 'Sheet duplicated.');
    }

    public function edit(Request $request, CardSheetTemplate $sheet): Response
    {
        $layout = is_array($sheet->layout) ? $sheet->layout : [];
        $print = $this->cleanPrint($layout['print'] ?? []) + $this->currentPrint();
        $samples = collect(range(0, 11))->map(fn ($i) => ['id' => null, 'membership_number' => (string) (100001 + $i), 'slug' => (string) (100001 + $i)])->values();

        return Inertia::render('Admin/MembershipCard/SheetEditor', [
            'card' => ['id' => null, 'batch_name' => $sheet->name, 'display_prefix' => null, 'display_groups' => null, 'layout_overrides' => null, 'partner_logo_url' => null, 'memberships' => $samples],
            'partner' => null,
            // A sheet made for one card design keeps showing that design (and its 8/10 count) — neither can be switched inside it.
            'cardTemplate' => (! empty($layout['card_template_id']) ? CardTemplate::find($layout['card_template_id']) : null) ?? CardTemplate::physical()->orderBy('id')->first(),
            'cardPrint' => $print + ['sheet' => CardPrint::normalizeSheet($layout)],
            'cutFrame' => CardPrint::cutFrame(),
            'sheetTemplates' => [],
            'sheetDesign' => ['id' => $sheet->id, 'name' => $sheet->name, 'locked' => ! empty($layout['card_template_id'])],
            'canSave' => $request->user()->canAny(self::CAN_CREATE),
        ]);
    }

    public function update(Request $request, CardSheetTemplate $sheet): RedirectResponse
    {
        $this->authorizeWrite($request);
        $data = $request->validate(['name' => ['nullable', 'string', 'max:120']] + $this->rules());

        try {
            $old = is_array($sheet->layout) ? $sheet->layout : [];
            if (! empty($old['card_template_id'])) { // a sheet made for a card design keeps its design and its 8 / 10
                $data['per_page'] = $old['per_page'] ?? $data['per_page'] ?? 10;
            }
            $layout = CardPrint::normalizeSheet($data);
            if (! empty($old['card_template_id'])) {
                $layout['card_template_id'] = (int) $old['card_template_id'];
            }
            $layout['print'] = $this->cleanPrint($data['print'] ?? []);
            $sheet->update(['name' => trim((string) ($data['name'] ?? '')) !== '' ? trim($data['name']) : $sheet->name, 'layout' => $layout]);
            if (CardPrint::defaultSheetId() === (int) $sheet->id) {
                CardPrint::applySheetAsDefault($sheet->fresh());
            }
        } catch (\Throwable $e) {
            Log::error('Failed to save a card sheet design', ['id' => $sheet->id, 'error_message' => $e->getMessage(), 'error_trace' => $e->getTraceAsString()]);

            return back()->withErrors(['error' => 'Could not save the sheet. Please try again.']);
        }
        Log::info('Card sheet design saved', ['id' => $sheet->id, 'by' => $request->user()?->id]);

        return back()->with('success', 'Sheet saved.');
    }

    /** The cutter-size frame of the sheet editor (shared setting, same as the batch editor's). */
    public function cutFrame(Request $request): RedirectResponse
    {
        $this->authorizeWrite($request);
        $data = $request->validate(['on' => ['nullable', 'boolean'], 'width' => ['nullable', 'numeric', 'min:0.5', 'max:40'], 'height' => ['nullable', 'numeric', 'min:0.5', 'max:40']]);
        CardPrint::saveCutFrame($data);

        return back();
    }

    /** Soft delete: the row stays in the table. */
    public function destroy(Request $request, CardSheetTemplate $sheet): RedirectResponse
    {
        $this->authorizeWrite($request);
        $sheet->delete();
        Log::info('Card sheet design deleted', ['id' => $sheet->id, 'by' => $request->user()?->id]);

        return redirect()->route('admin.card-sheets.index')->with('success', 'Sheet deleted.');
    }

    private function row(CardSheetTemplate $t): array
    {
        $l = is_array($t->layout) ? $t->layout : [];
        $p = $l['print'] ?? [];

        $ct = ! empty($l['card_template_id']) ? CardTemplate::find($l['card_template_id']) : null;

        return [
            'id' => $t->id,
            'name' => $t->name,
            'design_name' => $ct ? (is_array($ct->name ?? null) ? reset($ct->name) : ($ct->name ?? null)) : null,
            'image' => $ct?->card_empty_url,
            'per_page' => SheetPerPageEnum::tryFromAny($l['per_page'] ?? null)->value,
            'width' => isset($p['width']) ? (float) $p['width'] : null,
            'height' => isset($p['height']) ? (float) $p['height'] : null,
            'updated_at' => $t->updated_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
        ];
    }

    private function authorizeWrite(Request $request): void
    {
        abort_unless($request->user()->canAny(self::CAN_CREATE), 403);
    }

    private function currentPrint(): array
    {
        $p = CardPrint::toArray();

        return ['width' => $p['width'], 'height' => $p['height'], 'back_width' => $p['width'], 'back_height' => $p['height']];
    }

    private function cleanPrint(array $p): array
    {
        $out = [];
        foreach (['width', 'height'] as $k) {
            if (isset($p[$k]) && is_numeric($p[$k]) && (float) $p[$k] > 0) {
                $out[$k] = round(max(1.0, min(28.0, (float) $p[$k])), 2);
            }
        }
        if (isset($out['width'], $out['height'])) { // the back is always the front's size
            $out['back_width'] = $out['width'];
            $out['back_height'] = $out['height'];
        }

        return $out;
    }

    private function rules(): array
    {
        return [
            'top_reserve' => ['nullable', 'numeric'], 'side_margin' => ['nullable', 'numeric'], 'pin_y' => ['nullable', 'numeric'], 'pin_dx' => ['nullable', 'numeric'],
            'gap_x' => ['nullable', 'numeric'], 'gap_y' => ['nullable', 'numeric'], 'line_mode' => ['nullable', 'in:long,both'], 'line_mm' => ['nullable', 'numeric'], 'line_dark' => ['nullable', 'numeric'], 'guides' => ['nullable', 'boolean'], 'per_page' => ['nullable', 'integer', Rule::in(SheetPerPageEnum::values())],
            'h_lines' => ['nullable', 'array', 'max:12'], 'h_lines.*' => ['nullable', 'numeric'],
            'v_lines' => ['nullable', 'array', 'max:4'], 'v_lines.*' => ['nullable', 'numeric'],
            'print' => ['nullable', 'array'], 'print.width' => ['nullable', 'numeric'], 'print.height' => ['nullable', 'numeric'],
            'print.back_width' => ['nullable', 'numeric'], 'print.back_height' => ['nullable', 'numeric'],
            'cards' => ['nullable', 'array', 'max:40'], 'cards.*' => ['nullable', 'array'],
            'cards.*.dx' => ['nullable', 'numeric'], 'cards.*.dy' => ['nullable', 'numeric'], 'cards.*.w' => ['nullable', 'numeric'], 'cards.*.h' => ['nullable', 'numeric'],
        ];
    }
}

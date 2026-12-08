<?php

namespace App\Http\Controllers\Admin\PatchDesign;

use App\Enums\CardTemplate\CardTemplateStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\CardTemplate;
use App\Support\PatchDesigns;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The "Patch card design" page: one place that decides the design of every membership card patch.
 */
class AdminPatchDesignController extends Controller
{
    public function index(): Response
    {
        $defaults = PatchDesigns::defaults();

        $designs = CardTemplate::physical()->orderBy('id')->get()->map(fn (CardTemplate $t) => [
            'id' => $t->id,
            'name' => $t->name,
            'status' => $t->status->value,
            'batches' => PatchDesigns::batchesOn($t->id),
            'defaults' => array_keys(array_filter($defaults, fn ($id) => $id === $t->id)),
        ])->values();

        return Inertia::render('Admin/PatchDesign/Index', [
            'designs' => $designs,
            'defaults' => $defaults,
            'statuses' => CardTemplateStatusEnum::options(),
            'batchesTotal' => \App\Models\MembershipCard::count(),
        ]);
    }

    /** Which design a NEW batch starts with, per status (no partner / with partner). */
    public function setDefault(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', CardTemplateStatusEnum::values())],
            'card_template_id' => ['nullable', 'integer', 'exists:card_templates,id'],
        ]);

        $status = CardTemplateStatusEnum::from($data['status']);
        $templateId = $data['card_template_id'] ?? null;

        if ($templateId !== null && ! CardTemplate::physical()->whereKey($templateId)->exists()) {
            return back()->withErrors(['card_template_id' => 'Pick a physical card design.']);
        }

        try {
            PatchDesigns::setDefault($status, $templateId);
        } catch (\Throwable $e) {
            Log::error('Failed to save the default patch design', [
                'status' => $status->value,
                'card_template_id' => $templateId,
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
            ]);

            return back()->withErrors(['card_template_id' => 'Could not save the default. Please try again.']);
        }

        Log::info('Default patch design changed', ['status' => $status->value, 'card_template_id' => $templateId, 'by' => $request->user()?->id]);

        return back()->with('success', 'Default saved. New batches start with it.');
    }

    /** Move every batch printed with one design to another. Each batch's own design is only ever changed here, on request. */
    public function move(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_card_template_id' => ['required', 'integer', 'exists:card_templates,id'],
            'to_card_template_id' => ['required', 'integer', 'different:from_card_template_id', 'exists:card_templates,id'],
        ]);

        $from = CardTemplate::physical()->find($data['from_card_template_id']);
        $to = CardTemplate::physical()->find($data['to_card_template_id']);
        if (! $from || ! $to) {
            return back()->withErrors(['to_card_template_id' => 'Both designs must be physical cards.']);
        }

        try {
            $moved = DB::transaction(fn () => PatchDesigns::moveBatches($from->id, $to->id));
        } catch (\Throwable $e) {
            Log::error('Failed to move batches to another patch design', [
                'from_card_template_id' => $from->id,
                'to_card_template_id' => $to->id,
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
            ]);

            return back()->withErrors(['to_card_template_id' => 'Could not move the batches. Nothing was changed.']);
        }

        Log::info('Batches moved to another patch design', [
            'from_card_template_id' => $from->id,
            'to_card_template_id' => $to->id,
            'batches' => $moved,
            'by' => $request->user()?->id,
        ]);

        return back()->with('success', "{$moved} batch(es) now use “{$to->name}”.");
    }
}

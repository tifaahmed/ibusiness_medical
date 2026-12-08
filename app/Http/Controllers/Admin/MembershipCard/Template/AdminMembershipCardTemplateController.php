<?php

namespace App\Http\Controllers\Admin\MembershipCard\Template;

use App\Http\Controllers\Concerns\ScopesByMembershipCardCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\CardTemplate;
use App\Models\MembershipCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Switch which PHYSICAL card design a batch is printed and viewed with.
 *
 * Only the batch's `card_template_id` changes. Nothing else on the batch, its
 * memberships or its PDF is touched; the other physical designs stay as they are.
 * Soft designs are refused here: a batch is printed, and the soft card is for screens.
 */
class AdminMembershipCardTemplateController extends BaseController
{
    use ScopesByMembershipCardCreator;

    public function update(Request $request, MembershipCard $card): RedirectResponse
    {
        $this->assertCanManageCard($card);

        $data = $request->validate([
            'card_template_id' => ['required', 'integer', 'exists:card_templates,id'],
        ]);

        $template = CardTemplate::physical()->find($data['card_template_id']);
        if (! $template) {
            return back()->withErrors(['card_template_id' => 'Pick a physical card design.']);
        }

        $from = $card->card_template_id;

        try {
            $card->forceFill(['card_template_id' => $template->id])->save();
        } catch (\Throwable $e) {
            Log::error('Failed to switch the card design of a batch', [
                'card_id' => $card->id,
                'from_template_id' => $from,
                'to_template_id' => $template->id,
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
            ]);

            return back()->withErrors(['card_template_id' => 'Could not switch the design. Please try again.']);
        }

        Log::info('Batch card design switched', [
            'card_id' => $card->id,
            'from_template_id' => $from,
            'to_template_id' => $template->id,
            'by' => $request->user()?->id,
        ]);

        return back()->with('success', 'Card design switched.');
    }
}

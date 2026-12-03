<?php

namespace App\Http\Controllers\Admin\MembershipCard\Delete;

use App\Http\Controllers\Admin\MembershipCard\Actions\Delete\DeleteMembershipCardBatchAction;
use App\Http\Controllers\Concerns\ScopesByMembershipCardCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\MembershipCard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Deletes several batches at once. Each batch is checked on its own: a batch with a completed card, one the admin may not
 * manage, or one that fails is SKIPPED and named in the reply; the rest are deleted.
 */
class AdminMembershipCardBulkDeleteController extends BaseController
{
    use ScopesByMembershipCardCreator;

    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'exists:membership_card_patches,id'],
        ]);

        $deleted = [];
        $skipped = [];

        foreach (array_unique($data['ids']) as $id) {
            $card = MembershipCard::find($id);
            if (! $card) {
                continue;
            }
            $label = $card->batch_name ?: "#{$card->id}";

            try {
                $this->assertCanManageCard($card);
            } catch (AuthorizationException) {
                $skipped[] = "{$label} (not yours to delete)";

                continue;
            }

            if (DeleteMembershipCardBatchAction::hasCompletedCards($card)) {
                $skipped[] = "{$label} (has completed cards)";

                continue;
            }

            try {
                (new DeleteMembershipCardBatchAction)->execute($card);
                $deleted[] = $label;
            } catch (\Throwable $e) {
                Log::error('Bulk delete of a membership card batch failed', [
                    'card_id' => $card->id,
                    'error_message' => $e->getMessage(),
                    'error_trace' => $e->getTraceAsString(),
                ]);
                $skipped[] = "{$label} (failed)";
            }
        }

        Log::info('Bulk delete of membership card batches', [
            'deleted' => count($deleted),
            'skipped' => count($skipped),
            'by' => $request->user()?->id,
        ]);

        if (! $deleted) {
            return back()->with('error', 'No batch was deleted. Skipped: '.implode(', ', $skipped).'.');
        }

        $message = count($deleted).' batch(es) deleted.';
        if ($skipped) {
            $message .= ' Kept: '.implode(', ', $skipped).'.';
        }

        return back()->with('success', $message);
    }
}

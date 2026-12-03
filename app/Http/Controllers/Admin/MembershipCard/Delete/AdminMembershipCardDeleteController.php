<?php

namespace App\Http\Controllers\Admin\MembershipCard\Delete;

use App\Http\Controllers\Admin\MembershipCard\Actions\Delete\DeleteMembershipCardBatchAction;
use App\Http\Controllers\Concerns\ScopesByMembershipCardCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\MembershipCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminMembershipCardDeleteController extends BaseController
{
    use ScopesByMembershipCardCreator;

    public function __invoke(Request $request, MembershipCard $card): RedirectResponse
    {
        $this->assertCanManageCard($card);

        if (DeleteMembershipCardBatchAction::hasCompletedCards($card)) {
            return back()->with('error', 'This batch has completed cards, so it cannot be deleted.');
        }

        try {
            $purged = (new DeleteMembershipCardBatchAction)->execute($card);
        } catch (\Throwable $e) {
            Log::error('Failed to delete a membership card batch', [
                'card_id' => $card->id,
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
            ]);

            return back()->with('error', 'Could not delete the batch. Nothing was changed.');
        }

        $msg = $purged > 0
            ? "Batch deleted. {$purged} not-completed membership(s) were permanently removed."
            : 'Batch deleted.';

        return redirect()
            ->route('admin.membership-card-patches.list')
            ->with('success', $msg);
    }
}

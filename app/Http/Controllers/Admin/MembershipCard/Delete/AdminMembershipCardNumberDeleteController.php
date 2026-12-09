<?php

namespace App\Http\Controllers\Admin\MembershipCard\Delete;

use App\Http\Controllers\Concerns\ScopesByMembershipCardCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\Membership;
use App\Models\MembershipCard;
use App\Support\BatchNumbers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Remove ONE number (a card nobody completed yet) from a batch. The number only leaves the batch's own list — no membership is
 * touched, and a number any membership holds (even a deleted one) is refused. A random batch drops it from its list; a
 * sequential one steps over it (`skipped_numbers`) so the range stays consistent. `quantity` goes down by one.
 */
class AdminMembershipCardNumberDeleteController extends BaseController
{
    use ScopesByMembershipCardCreator;

    public function __invoke(Request $request, MembershipCard $card): RedirectResponse
    {
        $this->assertCanManageCard($card);
        $data = $request->validate(['number' => ['required', 'string', 'max:44']]);
        $number = (string) $data['number'];

        try {
            $error = DB::transaction(function () use ($card, $number) {
                $card = MembershipCard::whereKey($card->id)->lockForUpdate()->firstOrFail();
                if (! BatchNumbers::covers($card, $number)) {
                    return 'That number is not in this batch.';
                }
                if (Membership::withTrashed()->where('membership_number', $number)->exists()) {
                    return 'A membership holds this number, so the card is not deleted here.';
                }
                if ((int) $card->quantity <= 1) {
                    return 'A batch needs at least one card. Delete the whole batch instead.';
                }

                $digit = (int) substr($number, strlen((string) ($card->prefix ?? '')));
                if (! empty($card->number_list)) {
                    $list = array_values(array_filter(array_map('intval', $card->number_list), fn ($d) => $d !== $digit));
                    sort($list);
                    $card->number_list = $list;
                    $card->start_number = $list[0];
                } else {
                    $card->skipped_numbers = array_values(array_unique(array_merge(BatchNumbers::skipped($card), [$digit])));
                }
                $card->quantity = (int) $card->quantity - 1;
                $card->save();

                return null;
            });
        } catch (\Throwable $e) {
            Log::error('Failed to delete a card number from a batch', ['card_id' => $card->id, 'number' => $number, 'error_message' => $e->getMessage(), 'error_trace' => $e->getTraceAsString()]);

            return back()->withErrors(['error' => 'Could not delete the card. Please try again.']);
        }

        if ($error) {
            return back()->withErrors(['error' => $error]);
        }

        Log::info('Card number removed from a batch', ['card_id' => $card->id, 'number' => $number, 'by' => $request->user()?->id]);

        return back()->with('success', "Card {$number} deleted from the batch.");
    }
}

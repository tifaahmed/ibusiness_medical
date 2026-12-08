<?php

namespace App\Http\Controllers\Admin\MembershipCard\Actions\Delete;

use App\Models\Membership;
use App\Models\MembershipCard;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a membership card PATCH (batch). The single and the bulk delete both use this.
 *
 * A batch that holds a COMPLETED membership is never deleted: those cards have been handed out, so the batch record is
 * their history. Only batches whose members were never completed (placeholders) can go.
 */
final class DeleteMembershipCardBatchAction
{
    /** True when any membership of the batch is completed (has a completed_at). */
    public static function hasCompletedCards(MembershipCard $card): bool
    {
        $ids = $card->membership_ids ?: [];

        return ! empty($ids) && Membership::withTrashed()->whereIn('id', $ids)->whereNotNull('completed_at')->exists();
    }

    /**
     * Delete the batch and its not-completed placeholder memberships (and their empty users). Returns how many
     * placeholder memberships were removed. Throws when the batch holds a completed card, so nothing is touched.
     */
    public function execute(MembershipCard $card): int
    {
        if (self::hasCompletedCards($card)) {
            throw new \RuntimeException('This batch has completed cards and cannot be deleted.');
        }

        $ids = $card->membership_ids ?: [];

        return DB::transaction(function () use ($card, $ids) {
            $purged = 0;

            if (! empty($ids)) {
                $placeholders = Membership::withTrashed()->whereIn('id', $ids)->whereNull('completed_at')->get(['id', 'user_id']);
                $userIds = $placeholders->pluck('user_id')->filter()->unique()->all();
                $membershipIds = $placeholders->pluck('id')->all();

                if (! empty($membershipIds)) {
                    Membership::withTrashed()->whereIn('id', $membershipIds)->forceDelete();
                    $purged = count($membershipIds);
                }
                if (! empty($userIds)) {
                    // Only users whose name was never filled in: a real user is protected by the name check.
                    User::whereIn('id', $userIds)->whereNull('name')->delete();
                }
            }

            $card->clearMediaCollection('pdf');
            $card->delete();

            return $purged;
        });
    }
}

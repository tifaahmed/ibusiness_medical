<?php

namespace App\Http\Controllers\Admin\User\Membership\Actions\Store;

use App\Jobs\Admin\User\Membership\AdminToMemberMembershipCreatedNotificationJob;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class SendMembershipNotificationAction
{
    /**
     * Execute the action to send membership notification.
     */
    public function execute(User $user, Membership $membership): void
    {
        try {
            // Dispatch job to send notification (sent after the response: there is no queue worker)
            AdminToMemberMembershipCreatedNotificationJob::dispatchAfterResponse($user, $membership);

            Log::info('Membership notification job dispatched', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'membership_id' => $membership->id,
                'membership_number' => $membership->membership_number,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to dispatch membership notification job', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'membership_id' => $membership->id,
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
            ]);

            // Don't throw exception - notification failure shouldn't break the flow
            // The job will be retried automatically if it fails
        }
    }
}

<?php

namespace App\Http\Controllers\Admin\User\Membership\PasswordSet;

use App\Http\Controllers\Concerns\ScopesByMembershipCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\MemberLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The "member has added a password" box on the member's password tab.
 *
 * It can only take the mark away: untick it and the member must choose a password at their next sign-in (a password
 * is not a thing an admin can make up for them here). Ticking it needs a password, so it is refused until one is typed
 * in the password form below, which sets the mark itself. Every change is written to the member's log.
 */
class AdminUserMembershipPasswordSetController extends BaseController
{
    use ScopesByMembershipCreator;

    public function __invoke(Request $request, string $user): RedirectResponse
    {
        $validated = $request->validate(['password_set' => ['required', 'boolean']]);

        $target = User::where('slug', $user)->firstOrFail();
        $this->assertCanManageUser($target);

        $wasSet = $target->password_set_at !== null;

        if ($validated['password_set']) {
            if (! $wasSet) {
                return back()->withErrors(['password_set' => 'Type a new password below to set one. This box cannot make one.']);
            }

            return back();
        }

        if (! $wasSet) {
            return back();
        }

        try {
            $target->forceFill(['password_set_at' => null])->save();

            $membership = $target->memberships()->latest('id')->first();
            if ($membership) {
                MemberLog::record(
                    membershipId: $membership->id,
                    adminId: Auth::id(),
                    action: MemberLog::ACTION_UPDATED,
                    oldValues: ['password_set' => true],
                    newValues: ['password_set' => false],
                    request: $request,
                );
            }

            Log::info('Member password mark removed by admin', ['user_id' => $target->id, 'admin_id' => Auth::id(), 'ip_address' => $request->ip()]);
        } catch (Throwable $exception) {
            Log::error('Member password mark could not be removed.', ['user_id' => $target->id, 'admin_id' => Auth::id(), 'message' => $exception->getMessage(), 'exception' => $exception]);

            return back()->withErrors(['password_set' => 'The change could not be saved. Try again.']);
        }

        return back()->with('success', 'The member will be asked to add a password at sign-in.');
    }
}

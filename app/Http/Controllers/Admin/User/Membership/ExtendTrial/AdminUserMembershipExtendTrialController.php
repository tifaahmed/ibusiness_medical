<?php

namespace App\Http\Controllers\Admin\User\Membership\ExtendTrial;

use App\Actions\Membership\ExtendTrialCard;
use App\Http\Controllers\Concerns\ScopesByMembershipCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin button: give a trial card one week or one month more (see ExtendTrialCard).
 * Validation errors go back to the form as usual; anything unexpected is logged with context and shown as a flash error.
 */
class AdminUserMembershipExtendTrialController extends BaseController
{
    use ScopesByMembershipCreator;

    public function __invoke(Request $request, string $userSlug): RedirectResponse
    {
        $validated = $request->validate([
            'days' => ['required', 'integer', Rule::in(ExtendTrialCard::ALLOWED_DAYS)],
            'from' => ['required', 'string', Rule::in(ExtendTrialCard::fromOptions())],
        ]);

        $user = User::query()->where('slug', $userSlug)->firstOrFail();
        $this->assertCanManageUser($user);

        // The SAME card the edit form shows (AdminUserMembershipEditController: active first, then newest), so the
        // button never changes a card that is not on the screen.
        $membership = $user->memberships()->orderByDesc('is_active')->orderByDesc('created_at')->first();

        if ($membership === null || $membership->plan !== Membership::PLAN_TRIAL) {
            return back()->with('error', __('admin.member.trial_extend_not_trial'));
        }

        try {
            $updated = app(ExtendTrialCard::class)->handle(
                $membership,
                (int) $validated['days'],
                $validated['from'],
                Auth::id(),
            );
        } catch (ValidationException $e) {
            // A refusal (e.g. "from today" would end a running trial earlier) must reach the admin: the member
            // form does not draw validation errors for this button, so it goes out as a flash error.
            return back()->with('error', collect($e->errors())->flatten()->first() ?? __('admin.member.trial_extend_failed'));
        } catch (\Throwable $e) {
            Log::error('Could not extend the trial.', [
                'route' => $request->path(),
                'membership_id' => $membership->id,
                'days' => $validated['days'],
                'from' => $validated['from'],
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->with('error', __('admin.member.trial_extend_failed'));
        }

        return back()->with('success', __('admin.member.trial_extended', [
            'date' => $updated->trial_ends_at?->toDateString(),
        ]));
    }
}

<?php

namespace App\Http\Controllers\Admin\User\Membership\FamilyMember\Payment;

use App\Actions\Membership\RecordRelativePayment;
use App\Http\Controllers\Concerns\FindsRelatives;
use App\Http\Controllers\Concerns\ScopesByMembershipCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Support\RelativeFee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminFamilyMemberPaymentController extends BaseController
{
    use FindsRelatives;
    use ScopesByMembershipCreator;

    public function __invoke(Request $request, RecordRelativePayment $record, string $user, string $membership, string $familyMember): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', Rule::in([RelativeFee::PLAN_MONTH, RelativeFee::PLAN_YEAR])],
            'amount' => ['required', 'numeric', 'min:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $relative = $this->findRelative($user, $membership, $familyMember);

        try {
            $record->handle($relative, $data['plan'], round((float) $data['amount'], 2), $data['notes'] ?? null, Auth::id(), $request);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Failed to record a relative payment', [
                'family_member_id' => $relative->id, 'plan' => $data['plan'], 'error_message' => $e->getMessage(), 'error_trace' => $e->getTraceAsString(),
            ]);

            return back()->withErrors(['error' => 'Failed to record the payment. Please try again.']);
        }

        return redirect()->route('admin.user.membership.edit', $user)->with('success', 'Payment recorded.');
    }
}

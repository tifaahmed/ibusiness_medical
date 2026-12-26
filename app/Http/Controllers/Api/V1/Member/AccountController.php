<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Actions\Account\AnonymiseAccount;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * `DELETE /account` — the member erases their own account. What goes and what stays is in `AnonymiseAccount`.
 */
class AccountController extends Controller
{
    public function destroy(Request $request, AnonymiseAccount $erase): JsonResponse
    {
        $request->validate(['confirm' => ['required', 'accepted']]);

        /** @var User $member */
        $member = $request->user();

        try {
            $removed = $erase->handle($member, $request);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Throwable $e) {
            Log::error('Account deletion failed', ['user_id' => $member->id, 'exception' => $e]);

            return response()->json(['success' => false, 'message' => 'Could not delete the account. Please contact customer service.'], 500);
        }

        return response()->json(['success' => true, 'message' => 'Account deleted.', 'data' => ['removed_relatives' => $removed]]);
    }
}

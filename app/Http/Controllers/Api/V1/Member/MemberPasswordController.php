<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MemberPassword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * A signed-in member sets or changes the password they sign in with. Only the NEW password is asked for (owner decision
 * 2026-12-01): being signed in — by the SMS code or the old password — is the proof.
 */
class MemberPasswordController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->canUseMemberPassword()) {
            return response()->json(['reason' => 'staff_account', 'message' => __('auth.staff_password')], Response::HTTP_FORBIDDEN);
        }

        $data = $request->validate(['password' => ['required', ...MemberPassword::rules()]]);

        if (\App\Support\PasswordSignIn::isCardNumber($user, $data['password'])) {
            return response()->json(['message' => 'مينفعش رقم الكارت يبقى كلمة السر.', 'errors' => ['password' => ['مينفعش رقم الكارت يبقى كلمة السر.']]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->setMemberPassword($data['password']);
        RateLimiter::clear('member-password:'.$user->id);
        Log::info('Member password changed.', ['user_id' => $user->id, 'ip' => $request->ip()]);

        return response()->json(['data' => ['has_password' => true]]);
    }
}

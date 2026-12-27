<?php

namespace App\Http\Controllers\Api\V1\Mobile;

use App\Http\Controllers\Api\V1\Partner\OtpAuthController;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Otp\MemberOtp;
use App\Support\MemberPassword;
use App\Support\PhoneNumbers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signing in with a phone number or a card number and the member's password. «Try another way» is the SMS code
 * (`OtpAuthController` / `CardLoginController`), which also covers a forgotten password. A password proves nothing
 * about the phone, so it never marks it verified. Used by the app (`/mobile/auth/password`) and, key-gated, by the website.
 */
class PasswordLoginController extends Controller
{
    public function __construct(private MemberOtp $otp, private OtpAuthController $signIn) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required_without:card_number', 'nullable', 'string', 'max:32'],
            'card_number' => ['required_without:phone', 'nullable', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $byCard = filled($data['card_number'] ?? null);

        if (! $byCard && PhoneNumbers::national((string) $data['phone']) === null) {
            return response()->json(['reason' => 'invalid_phone', 'message' => __('auth.otp.invalid_phone')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user = $byCard ? CardLoginController::findCard(trim((string) $data['card_number']))?->user : $this->otp->findMember((string) $data['phone']);

        if (! $byCard && config('privacy.phone_check_neutral') && (! $user instanceof User || ! $user->hasMemberPassword())) {
            return $this->unknownPhone((string) $data['phone']);
        }

        if (! $user instanceof User || ! $user->hasMemberPassword()) {
            return response()->json(['reason' => 'no_password', 'message' => __('auth.no_member_password')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Counted per account, so neither changing the address nor switching phone ↔ card number gives more guesses.
        $key = 'member-password:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, MemberPassword::MAX_ATTEMPTS)) {
            return $this->locked($key);
        }

        if (! \App\Support\PasswordSignIn::allows($user, $data['password'])) {
            RateLimiter::hit($key, MemberPassword::LOCK_SECONDS);
            Log::warning('Member password sign-in failed.', ['user_id' => $user->id, 'by' => $byCard ? 'card' : 'phone', 'ip' => $request->ip()]);

            if (RateLimiter::tooManyAttempts($key, MemberPassword::MAX_ATTEMPTS)) {
                return $this->locked($key);
            }

            return response()->json([
                'reason' => 'invalid_password', 'message' => __('auth.member_password_wrong'),
                'attempts_left' => RateLimiter::remaining($key, MemberPassword::MAX_ATTEMPTS),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        RateLimiter::clear($key);

        return $this->signIn->signedIn($user);
    }

    /** A phone with no account or no password answers like a wrong password, with its own count of tries. */
    private function unknownPhone(string $phone): JsonResponse
    {
        $key = 'member-password-phone:'.PhoneNumbers::national($phone);
        RateLimiter::hit($key, MemberPassword::LOCK_SECONDS);

        if (RateLimiter::tooManyAttempts($key, MemberPassword::MAX_ATTEMPTS)) {
            return $this->locked($key);
        }

        return response()->json([
            'reason' => 'invalid_password', 'message' => __('auth.member_password_wrong'),
            'attempts_left' => RateLimiter::remaining($key, MemberPassword::MAX_ATTEMPTS),
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    private function locked(string $key): JsonResponse
    {
        return response()->json([
            'reason' => 'too_many_attempts', 'message' => __('auth.otp.too_many_attempts'), 'retry_after' => RateLimiter::availableIn($key),
        ], Response::HTTP_TOO_MANY_REQUESTS);
    }
}

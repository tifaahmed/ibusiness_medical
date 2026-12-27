<?php

namespace App\Http\Middleware;

use App\Enums\User\UserPermissionEnum;
use Closure;
use Illuminate\Http\Request;

/** Recording a usage on a card is for an authorized provider: a signed-in account holding a usage permission. */
class EnsureUsageProvider
{
    public static function allows(Request $request): bool
    {
        if (! config('privacy.usage_needs_provider')) {
            return true;
        }

        $user = $request->user('sanctum') ?: $request->user();

        return (bool) $user?->canAny([UserPermissionEnum::MANAGE_MEMBERSHIP_USAGES, UserPermissionEnum::MANAGE_OWN_MEMBERSHIP_USAGES]);
    }

    public function handle(Request $request, Closure $next): mixed
    {
        if (self::allows($request)) {
            return $next($request);
        }

        if ($request->user() === null && $request->user('sanctum') === null) {
            return $request->expectsJson() || $request->is('api/*')
                ? response()->json(['message' => 'Sign in with a provider account.', 'reason' => 'provider_only'], 401)
                : redirect()->guest(route('login'));
        }

        abort(403);
    }
}

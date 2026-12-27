<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops one address from walking through card numbers.
 *
 * Only MISSES are counted (404, or the lookup's 422), so a member (or many members behind one mobile
 * carrier address) opening real cards is never slowed by it.
 */
class ThrottleCardGuessing
{
    public const MAX_MISSES_PER_HOUR = 20;

    public function handle(Request $request, Closure $next): Response
    {
        $key = 'card-miss:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_MISSES_PER_HOUR)) {
            return response()->json(['message' => 'Too many attempts. Please try again later.'], 429)
                ->header('Retry-After', (string) RateLimiter::availableIn($key));
        }

        $response = $next($request);

        // `/membership/lookup` answers an unknown number with a 422, every other card route with a 404.
        $missed = $response->getStatusCode() === 404
            || ($response->getStatusCode() === 422 && $request->is('api/v1/membership/lookup'));

        if ($missed) {
            if (RateLimiter::hit($key, 3600) === self::MAX_MISSES_PER_HOUR) {
                Log::warning('Card number guessing limit reached.', ['route' => $request->route()?->getName(), 'ip' => $request->ip()]);
            }
        }

        return $response;
    }
}

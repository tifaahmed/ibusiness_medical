<?php

namespace App\Http\Controllers\Api\V1\Mobile\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The mobile app's response envelope.
 *
 * - Unescaped unicode: Arabic costs 2 bytes a letter instead of the 6 that
 *   `\uXXXX` escapes take, which is most of the payload on a text-heavy list.
 * - No ETag and no `304`: the host's CDN answered a repeat request with an
 *   empty `304` from its own cache, and the app reads the body of every list.
 * - `Cache-Control: public`, short `max-age` plus `stale-while-revalidate`, so
 *   going back to a screen paints from cache instantly and refreshes behind it.
 */
trait RespondsCompactly
{
    /**
     * @param  array<mixed>  $payload
     */
    protected function respond(Request $request, array $payload, int $maxAge = 60): JsonResponse
    {
        $response = response()->json($payload, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $response->headers->set(
            'Cache-Control',
            "public, max-age={$maxAge}, stale-while-revalidate=".($maxAge * 5),
        );
        $response->headers->set('Vary', 'Accept-Language, X-Locale');

        // No `isNotModified()` here: a 304 with an empty body breaks the app's list screens
        // (stores, facilities, shop), which read the body. Always answer 200 with the full list.

        return $response;
    }
}

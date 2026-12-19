<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Debug trail of every mobile-app API call, written to `storage/logs/mobile-api.log`.
 *
 * Off unless `MOBILE_API_DEBUG=true` in .env (then `php artisan config:cache`).
 * Turn it off again once the problem is found: the file grows with every call.
 *
 * What it writes: method, path, status, time taken, response size, the query
 * parameters (values only for a short list of harmless filters; location and
 * search text are reduced to "present" / length), the NAMES of the body fields
 * and the top-level shape of a JSON answer (keys and item counts).
 * It never writes tokens, phone numbers, national IDs, passwords, GPS values or
 * response contents.
 */
class LogMobileApiRequests
{
    /** Query keys whose VALUE is safe to read back. Everything else is name-only. */
    private const SAFE_QUERY_VALUES = [
        'page', 'per_page', 'sort', 'radius_km', 'type', 'category_id', 'governorate_id', 'city_id',
        'status', 'mode', 'plan', 'kind', 'channel', 'payment_type', 'member_type', 'source',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('logging.mobile_api_debug') || ! $request->is('api/v1/mobile/*')) {
            return $next($request);
        }

        $started = microtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            // The exception handler answers later, outside this pipeline: log the 500 here and let it pass on.
            $this->write($request, 500, $started, null, $e);
            throw $e;
        }

        $this->write($request, $response->getStatusCode(), $started, $response, null);

        return $response;
    }

    private function write(Request $request, int $status, float $started, ?Response $response, ?Throwable $exception): void
    {
        try {
            $context = [
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
                'route' => $request->route()?->getName(),
                'status' => $status,
                'ms' => (int) round((microtime(true) - $started) * 1000),
                'user_id' => $request->user('sanctum')?->id,
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 160),
                'query' => $this->query($request),
                'body_fields' => $request->isMethod('GET') ? [] : array_keys($request->except(['password', 'password_confirmation', 'token', 'otp', 'code'])),
            ];

            if ($response !== null) {
                $context['bytes'] = strlen((string) $response->getContent());
                $context['answer'] = $this->shape($response);
            }

            if ($exception !== null) {
                $context['exception'] = get_class($exception);
                $context['exception_message'] = mb_substr($exception->getMessage(), 0, 300);
            }

            Log::channel('mobile_api')->info("{$context['method']} {$context['path']} {$status} {$context['ms']}ms", $context);
        } catch (Throwable $e) {
            // A debug line must never cost the caller its answer.
            Log::warning('LogMobileApiRequests could not write', ['error' => $e->getMessage()]);
        }
    }

    /** @return array<string, mixed> */
    private function query(Request $request): array
    {
        $out = [];
        foreach ($request->query() as $key => $value) {
            if (in_array($key, ['lat', 'lng'], true)) {
                $out[$key] = 'present';
            } elseif (in_array($key, self::SAFE_QUERY_VALUES, true)) {
                $out[$key] = is_scalar($value) ? (string) $value : 'array';
            } elseif (is_string($value)) {
                $out[$key] = 'len:'.mb_strlen($value);
            } else {
                $out[$key] = is_array($value) ? 'array:'.count($value) : 'set';
            }
        }

        return $out;
    }

    /** @return array<string, mixed>|string */
    private function shape(Response $response): array|string
    {
        if (! $response instanceof JsonResponse) {
            return $response->headers->get('Content-Type', 'unknown');
        }

        $data = $response->getData(true);
        if (! is_array($data)) {
            return 'scalar';
        }

        $shape = ['keys' => array_keys($data)];
        if (isset($data['data'])) {
            $shape['data'] = is_array($data['data']) ? (array_is_list($data['data']) ? 'list:'.count($data['data']) : 'object') : gettype($data['data']);
        }
        if (isset($data['message']) && is_string($data['message'])) {
            $shape['message'] = mb_substr($data['message'], 0, 160);
        }
        if (isset($data['reason']) && is_string($data['reason'])) {
            $shape['reason'] = $data['reason'];
        }

        return $shape;
    }
}

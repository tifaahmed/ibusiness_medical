<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tells the iCafe storefront that products / offers / orders changed, so it refreshes its stored
 * copy right away instead of waiting for the daily pull. A signed POST (HMAC-SHA256 of the body in
 * `X-Icafe-Signature`), sent AFTER the admin's response, short timeout, never throws: a storefront
 * that is down must not break a save. No URL configured = nothing is sent.
 */
class IcafeWebhook
{
    public static function notify(string $type): void
    {
        $url = config('services.icafe.webhook_url');
        $secret = config('services.icafe.webhook_secret');
        if (! is_string($url) || $url === '' || ! is_string($secret) || $secret === '') {
            return;
        }

        // A bulk save fires many events: one ping per type per two seconds is enough.
        if (! Cache::add('icafe-webhook:'.$type, 1, 2)) {
            return;
        }

        dispatch(function () use ($url, $secret, $type) {
            $body = json_encode(['type' => $type, 'at' => now()->toAtomString()]);
            try {
                Http::timeout(3)->withBody($body, 'application/json')
                    ->withHeaders(['X-Icafe-Signature' => 'sha256='.hash_hmac('sha256', $body, $secret)])
                    ->post($url);
            } catch (\Throwable $e) {
                Log::warning('iCafe webhook failed', ['type' => $type, 'error' => $e->getMessage()]);
            }
        })->afterResponse();
    }
}

<?php

$origins = array_values(array_filter(array_map('trim', explode(',', (string) env(
    'CORS_ALLOWED_ORIGINS',
    'http://localhost:4174,http://127.0.0.1:4174'
)))));

// The Deilar app (Capacitor) calls the API from inside the phone: Android is `https://localhost`, iOS `capacitor://localhost`.
// They are part of the product, so a server's CORS_ALLOWED_ORIGINS must not be able to drop them.
$appOrigins = ['https://localhost', 'capacitor://localhost'];

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Use explicit origins when credentials are needed (merchant SPA / Sanctum).
    'allowed_origins' => env('CORS_ALLOW_ALL_ORIGINS', false) ? ['*'] : array_values(array_unique([...$origins, ...$appOrigins])),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => (bool) env('CORS_SUPPORTS_CREDENTIALS', true),
];

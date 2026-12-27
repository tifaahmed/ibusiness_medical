<?php

return [
    /* Card images carry the holder's name: only the signed-in family gets them. Off = the old public behaviour. */
    'card_images_family_only' => (bool) env('CARD_IMAGES_FAMILY_ONLY', true),
    /* Every /orders/{code} action on an account's order needs that account's token. Off = the code alone, as before. */
    'account_orders_need_owner' => (bool) env('ACCOUNT_ORDERS_NEED_OWNER', true),
    /* Fixed login codes (per member, or the global one while SMS is off) work only for the demo review accounts. */
    'fixed_codes_demo_only' => (bool) env('OTP_FIXED_CODES_DEMO_ONLY', env('APP_ENV') === 'production'),
    'demo_review_phones' => array_values(array_filter(array_map('trim', explode(',', (string) env('DEMO_REVIEW_PHONES', ''))))),
    /* Daily retention job (`privacy:prune-logs`). It deletes and masks for good: off until a backup exists and it is wanted. */
    /* phone-check answers the same for every number (no «this phone has a card»). Old apps then sign in by SMS code. */
    'phone_check_neutral' => (bool) env('PHONE_CHECK_NEUTRAL', true),

    /* A guest's order opens with its code AND the phone it was placed with (header X-Order-Phone). */
    'guest_orders_need_phone' => (bool) env('GUEST_ORDERS_NEED_PHONE', true),
    /* The printable invoice opens only from a link the system itself handed out (or for signed-in staff). */
    'invoice_signed_links' => (bool) env('INVOICE_SIGNED_LINKS', true),

    /* Recording a usage on a card: authorized providers only. */
    'usage_needs_provider' => (bool) env('USAGE_NEEDS_PROVIDER', true),

    /*
     * How long an erased phone's hash is kept (months), and the key it is made with. The key is its own secret, never
     * APP_KEY: changing it forgets every hash, and without it nothing is remembered.
     */
    'erased_phone_months' => (int) env('ERASED_PHONE_MONTHS', 12),
    'erased_phone_key' => env('ERASED_PHONE_KEY'),

    'prune_logs' => (bool) env('PRIVACY_PRUNE_LOGS', false),
];

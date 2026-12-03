<?php

return [
    'bad_national_id' => 'The national ID must be 14 digits starting with 2 or 3.',
    'national_id_taken' => 'This national ID already belongs to another card. Please contact customer service.',
    'password_guessable' => 'The password cannot be your phone number, card number or one repeated character.',
    'no_member_password' => 'This account has no password yet. Sign in with a code.',
    'staff_password' => 'Staff passwords are changed from the dashboard.',
    'member_password_wrong' => 'The password is not right.',

    // Shown when a signed-in account has no area it can be sent to (no admin
    // role and no membership page), so the session is ended and the visitor is
    // returned to the login screen.
    'no_landing_page' => 'Your account has no page to open yet. Please sign in again or contact support.',

    /*
     * The storefront's phone login, answered to the Deilar site over the
     * key-gated partner API. Every one of these travels back as `message`
     * beside a machine-readable `reason`, so the partner can show its own
     * wording and fall back to these when it has none.
     */
    'otp' => [
        'invalid_phone' => 'That does not look like a phone number.',
        'unknown_phone' => 'We could not find a membership with that phone number.',
        'unknown_card' => 'We could not find a card with that number.',
        'card_no_phone' => 'This card has no phone number yet. Add one to sign in.',
        'card_has_phone' => 'This card already has a phone number. It cannot be changed here.',
        'phone_taken' => 'This phone number already belongs to another account.',
        'cooldown' => 'A code has already been sent. Please wait before asking for another.',
        'not_configured' => 'Phone sign-in is switched off at the moment.',
        'send_failed' => 'The code could not be sent. Please try again shortly.',
        'sent' => 'A verification code has been sent.',
        'sent_fixed' => 'Enter your verification code to continue.',
        'invalid_code' => 'That code is not correct.',
        'expired_code' => 'That code has expired. Please ask for a new one.',
        'too_many_attempts' => 'Too many incorrect codes. Please ask for a new one.',
        'verified' => 'Signed in successfully.',
    ],
];

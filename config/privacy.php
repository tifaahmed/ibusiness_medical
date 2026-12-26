<?php

return [
    /* Card images carry the holder's name: only the signed-in family gets them. Off = the old public behaviour. */
    'card_images_family_only' => (bool) env('CARD_IMAGES_FAMILY_ONLY', true),
    /* Every /orders/{code} action on an account's order needs that account's token. Off = the code alone, as before. */
    'account_orders_need_owner' => (bool) env('ACCOUNT_ORDERS_NEED_OWNER', true),
];

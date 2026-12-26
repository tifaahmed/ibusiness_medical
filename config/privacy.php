<?php

return [
    /* Card images carry the holder's name: only the signed-in family gets them. Off = the old public behaviour. */
    'card_images_family_only' => (bool) env('CARD_IMAGES_FAMILY_ONLY', true),
];

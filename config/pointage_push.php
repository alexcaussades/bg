<?php

return [
    'public_key' => env('POINTAGE_VAPID_PUBLIC_KEY'),
    'private_key' => env('POINTAGE_VAPID_PRIVATE_KEY'),
    'subject' => env('POINTAGE_VAPID_SUBJECT', 'mailto:admin@localhost'),
];

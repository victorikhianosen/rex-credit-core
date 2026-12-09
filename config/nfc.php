<?php

return [
    'pin_max_attempts' => env('NFC_PIN_MAX_ATTEMPTS', 3),
    'pin_lock_minutes' => env('NFC_PIN_LOCK_MINUTES', 15),
    'min_interval_seconds' => env('NFC_MIN_INTERVAL_SECONDS', 2),
    'replay_window' => env('NFC_REPLAY_WINDOW', 10),
    'rate_limit_max'   => env('NFC_RATE_LIMIT_MAX', 10),
    'rate_limit_decay' => env('NFC_RATE_LIMIT_DECAY', 10),
    'encryption_key'   => env('ENCRYPTION_KEY', ''),
    'iv'               => env('IV', ''),
];

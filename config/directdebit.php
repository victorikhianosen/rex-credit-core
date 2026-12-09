<?php

return [
    // fake: an in-memory provider for local work and tests. remita: the live client, which needs credentials
    // and is not wired yet, so the portal hides auto-debit until it is.
    'driver' => env('DIRECT_DEBIT_DRIVER', 'remita'),

    // A failed collection is tried again on a later day, up to this many times per installment.
    'max_attempts' => (int) env('DIRECT_DEBIT_MAX_ATTEMPTS', 3),

    'collect_at' => env('DIRECT_DEBIT_COLLECT_AT', '06:00'),
];

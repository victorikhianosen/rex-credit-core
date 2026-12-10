<?php

/*
| Merged over Laravel's built-in config/logging.php defaults ("channels" is merged
| key-by-key), so stack/single/daily/stderr etc. still exist. Only the app's own
| channels are added here — the code writes to them with Log::channel('...').
*/

return [

    'channels' => [
        // Every inbound HTTP request/response (App\Http\Middleware\LogHttpTraffic).
        'http' => [
            'driver' => 'daily',
            'path' => storage_path('logs/http.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
        ],

        // Outbound calls to partner APIs and inbound BaaS webhooks (App\Support\ExternalApiLogger).
        // Path must stay external-api.log: that's the daily-rotated name both the
        // existing log history and the /my-logs viewer's glob expect.
        'external' => [
            'driver' => 'daily',
            'path' => storage_path('logs/external-api.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
        ],

        // NGX offer subscriptions (OfferController).
        'offers' => [
            'driver' => 'daily',
            'path' => storage_path('logs/offers.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
        ],
    ],

];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | RexCore is a server-rendered admin app and no longer exposes a browser-
    | facing JSON API (that surface moved to the rexmobileapp backend), so
    | cross-origin access is denied by default. If a specific first-party
    | origin ever needs it, set CORS_ALLOWED_ORIGINS to a comma-separated
    | allowlist — never "*".
    |
    */

    'paths' => ['sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'Authorization', 'X-CSRF-TOKEN'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];

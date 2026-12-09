<?php

return [

    /*
    |--------------------------------------------------------------------------
    | JWT time to live
    |--------------------------------------------------------------------------
    |
    | Specify the length of time (in minutes) that the token will be valid for.
    | Defaults to 1 minute here for testing.
    |
    */

    'ttl' => env('JWT_TTL', 120), // default to 2 hours

    /*
    |--------------------------------------------------------------------------
    | Refresh time to live
    |--------------------------------------------------------------------------
    |
    | Specify the length of time (in minutes) that the token can be refreshed.
    | Default is 2 weeks.
    |
    */

    'refresh_ttl' => env('JWT_REFRESH_TTL', 20160), // default to 2 weeks

    // ... keep the rest of the default jwt config here ...
];

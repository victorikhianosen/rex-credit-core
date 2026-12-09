<?php

/*
 * Fixed values in the IPO subscriptions CSV export
 * (admin/ipo-subscriptions → Export). CH's transaction webhook carries none of
 * these, so they are set here — change them in .env, no deploy needed.
 */
return [
    'currency' => env('IPO_EXPORT_CURRENCY', 'NGN'),
    'tenant_name' => env('IPO_EXPORT_TENANT_NAME', 'Rex Microfinance Bank'),
    'maker_name' => env('IPO_EXPORT_MAKER_NAME', 'Telya'),
    'checker_name' => env('IPO_EXPORT_CHECKER_NAME', 'Bright'),

    // Right Name for a first-time investor: no CHN when subscribing, so CH
    // opened a new CSCS account for them. Blank for everyone else.
    'first_time_right_name' => env('IPO_EXPORT_FIRST_TIME_RIGHT_NAME', 'Primary Offer'),
];

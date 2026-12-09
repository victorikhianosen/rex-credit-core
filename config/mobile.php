<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mobile App Version Enforcement
    |--------------------------------------------------------------------------
    |
    | min_version  — below this, the app is blocked and a forced update is
    |               returned (HTTP 426). Set to the lowest version that is
    |               still safe/functional.
    |
    | current_version — the latest released version. Clients below this (but
    |               at or above min_version) receive a soft-update nudge in
    |               every API response: { "update_available": true }.
    |
    | enabled      — set APP_VERSION_CHECK_ENABLED=false to bypass entirely.
    |
    */

    'enabled'         => env('APP_VERSION_CHECK_ENABLED', true),
    'min_version'     => env('APP_MIN_VERSION', '1.0.0'),
    'current_version' => env('APP_CURRENT_VERSION', '1.0.0'),

];

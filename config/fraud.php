<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Location-based fraud detection
    |--------------------------------------------------------------------------
    */

    // Radius in km beyond which a login location is treated as "new"
    'location_radius_km' => env('FRAUD_LOCATION_RADIUS_KM', 50),

    // Minutes before a location OTP expires
    'location_otp_ttl_minutes' => env('FRAUD_LOCATION_OTP_TTL', 10),

    // Minimum minutes between repeated login-location log entries per borrower
    'location_log_interval_minutes' => env('FRAUD_LOCATION_LOG_INTERVAL', 60),
];

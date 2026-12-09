<?php

/*
| Merged over Laravel's built-in config/auth.php defaults (guards, providers and
| passwords are merged key-by-key), so the default `web` guard for staff (User)
| still exists — only the borrower-facing guards are added here.
*/

return [

    'guards' => [
        // Mobile/API borrowers: stateless JWT (php-open-source-saver/jwt-auth).
        'borrower' => [
            'driver' => 'jwt',
            'provider' => 'borrowers',
        ],

        // Web customer portal: session login for borrowers (see PortalGuard middleware).
        'portal' => [
            'driver' => 'session',
            'provider' => 'portal_borrowers',
        ],
    ],

    'providers' => [
        'borrowers' => [
            'driver' => 'eloquent',
            'model' => App\Models\Borrower::class,
        ],

        // Registered in AuthServiceProvider: Eloquent provider without the CompanyScope,
        // so a borrower can sign in before a company context exists.
        'portal_borrowers' => [
            'driver' => 'portal_eloquent',
            'model' => App\Models\Borrower::class,
        ],
    ],

    'passwords' => [
        'borrowers' => [
            'provider' => 'borrowers',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    // Require2FA middleware and UserController@login check this to decide whether
    // staff must set up/verify Google Authenticator. Set TWO_FA_ENABLED=false in
    // .env to turn 2FA off for all admin/staff users.
    'two_fa_enabled' => env('TWO_FA_ENABLED', true),

];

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

];

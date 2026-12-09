<?php

use Illuminate\Support\ServiceProvider;

/*
| Only what differs from Laravel's built-in config/app.php defaults lives here —
| Laravel 12 merges this file over its framework defaults, so name, env, debug,
| url, key, timezone, etc. all still come from the environment (.env / stack.env).
|
| This app still uses the classic bootstrap/app.php + RouteServiceProvider layout,
| so its own service providers must be listed here or none of its routes load.
*/

return [

    'providers' => ServiceProvider::defaultProviders()->merge([
        App\Providers\AppServiceProvider::class,
        App\Providers\ApprovalServiceProvider::class,
        App\Providers\AuthServiceProvider::class,
        App\Providers\BroadcastServiceProvider::class,
        App\Providers\EventServiceProvider::class,
        App\Providers\RouteServiceProvider::class,
    ])->toArray(),

];

<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Portal limits are per action: a plain throttle:N,M shares one counter per user (or IP) across every
        // route that uses it, so an upload would eat into the allowance for requesting a tier.
        $perIp = fn (string $name, int $perMinute) => RateLimiter::for($name, fn (Request $r) => Limit::perMinute($perMinute)->by($name . '|' . $r->ip()));
        $perUser = fn (string $name, int $perMinute) => RateLimiter::for($name, fn (Request $r) => Limit::perMinute($perMinute)->by($name . '|' . ($r->user()?->getAuthIdentifier() ?? $r->ip())));

        $perIp('website-loan-form', 10);
        $perIp('quick-form-check', 40);
        $perIp('portal-login', 10);
        $perIp('portal-register', 10);
        $perIp('portal-code', 10);
        $perIp('portal-resend', 5);
        $perIp('portal-reset-send', 5);
        $perUser('portal-upload', 20);
        $perUser('portal-sensitive', 5);

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            // The customer portal: borrowers sign in here to apply for and follow their loans.
            Route::middleware(['web', 'portal', 'set.channel:web'])
                ->prefix('portal')
                ->name('portal.')
                ->group(base_path('routes/portal.php'));
        });
    }
}

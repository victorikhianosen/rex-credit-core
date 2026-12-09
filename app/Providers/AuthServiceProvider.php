<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use App\Auth\PortalUserProvider;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Auth::provider('portal_eloquent', function ($app, array $config) {
            return new PortalUserProvider($app->make(Hasher::class), $config['model']);
        });
    }
}

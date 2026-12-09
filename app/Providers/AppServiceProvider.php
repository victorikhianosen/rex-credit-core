<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Services\BankResolverService;
use App\Services\FileUploadService;
use App\Services\OutwardTransferService;
use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use App\Services\VirtualAccounts\Adapters\PaystackAdapter;
// use App\Services\VirtualAccounts\Adapters\WemaAdapter;
// use App\Services\VirtualAccounts\Adapters\ProvidusAdapter;
use App\Services\VirtualAccounts\Adapters\RexBankAdapter;
use App\Services\VirtualAccounts\Adapters\RexAppAdapter;
use App\Services\VirtualAccounts\Adapters\BaasPartnerAdapter;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\HttpBaasGateway;
use App\Services\Baas\FakeBaasGateway;
use App\Services\DirectDebit\DirectDebitProvider;
use App\Services\DirectDebit\FakeDirectDebitProvider;
use App\Services\DirectDebit\UnconfiguredDirectDebitProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->registerEncrypterWithTolerantPreviousKeys();

        $this->app->singleton(FileUploadService::class);
        $this->app->singleton(BankResolverService::class);
        $this->app->singleton(OutwardTransferService::class);

        $this->app->bind(BaasGateway::class, function ($app) {
            return config('baas.driver') === 'fake'
                ? $app->make(FakeBaasGateway::class)
                : $app->make(HttpBaasGateway::class);
        });

        $this->app->bind(VirtualAccountProviderInterface::class, function ($app) {
            $provider = config('virtualaccounts.default'); // e.g. "paystack"

            return match ($provider) {
                'paystack'  => $app->make(PaystackAdapter::class),
                // 'wema'      => $app->make(WemaAdapter::class),
                // 'providus'  => $app->make(ProvidusAdapter::class),
                'rexbank'   => $app->make(RexBankAdapter::class),
                'rexapp'    => $app->make(RexAppAdapter::class),
                'baas'      => $app->make(BaasPartnerAdapter::class),
                default     => $app->make(PaystackAdapter::class), // fallback
            };
        });

        // 'remita' (the default) is an unconfigured stub until its client and credentials exist —
        // see config/directdebit.php and UnconfiguredDirectDebitProvider.
        $this->app->singleton(DirectDebitProvider::class, function ($app) {
            return config('directdebit.driver') === 'fake'
                ? $app->make(FakeDirectDebitProvider::class)
                : $app->make(UnconfiguredDirectDebitProvider::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        \Illuminate\Support\Facades\Http::globalMiddleware(\App\Support\ExternalApiLogger::middleware());

        // @canDelete ... @endcanDelete — shows delete buttons only to staff
        // holding records_delete (Super Admin always does). Routes are guarded
        // separately by RequireDeletePermission; this just hides the button.
        Blade::if('canDelete', fn () => (bool) auth()->user()?->staff?->hasPermission('records_delete'));

        // Fail safe: never serve debug output (stack traces, env dumps) from a
        // production deploy, even if APP_DEBUG was left on by mistake. Force it
        // off at runtime and record the misconfiguration instead of crashing.
        if ($this->app->environment('production') && config('app.debug')) {
            config(['app.debug' => false]);
            Log::critical('APP_DEBUG was enabled in production; forced off at runtime. Fix the environment file.');
        }
    }

    /**
     * Laravel's own 'encrypter' singleton validates every APP_PREVIOUS_KEYS entry eagerly and
     * throws if one is malformed — which would break every encrypt()/decrypt() call app-wide
     * over a single bad rotation key. App\Casts\SafeEncrypted already tolerates malformed
     * previous keys for its own lookups; this makes the shared config('app.previous_keys')
     * list just as tolerant for Laravel's native encrypter/decrypter.
     */
    private function registerEncrypterWithTolerantPreviousKeys(): void
    {
        $this->app->singleton('encrypter', function ($app) {
            $config = $app->make('config')->get('app');
            $parseKey = fn (string $key) => str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7)) : $key;

            $previousKeys = array_values(array_filter(
                array_map($parseKey, $config['previous_keys'] ?? []),
                fn ($key) => \Illuminate\Encryption\Encrypter::supported($key, $config['cipher']),
            ));

            return (new \Illuminate\Encryption\Encrypter($parseKey($config['key']), $config['cipher']))
                ->previousKeys($previousKeys);
        });
    }
}

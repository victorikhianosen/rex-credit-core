<?php

namespace App\Http;

use App\Http\Middleware\ProfileMiddleware;
use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
        // \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\AuditTrail::class,
            \App\Http\Middleware\Require2FA::class,
            \App\Http\Middleware\RequireDeletePermission::class,
            \App\Http\Middleware\PageVisitLogger::class,
            \App\Http\Middleware\LogHttpTraffic::class,
        ],

        'api' => [
            // \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class . ':api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\AuditTrail::class,
            \App\Http\Middleware\CheckAppVersion::class,
            \App\Http\Middleware\DecryptRequestPayload::class,
            \App\Http\Middleware\EncryptResponsePayload::class,
            \App\Http\Middleware\SanitizeApiErrorResponses::class,
            \App\Http\Middleware\LogHttpTraffic::class,
        ],
    ];

    /**
     * The application's middleware aliases.
     *
     * Aliases may be used instead of class names to conveniently assign middleware to routes and groups.
     *
     * @var array<string, class-string|string>
     */
    protected $middlewareAliases = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'precognitive' => \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
        'signed' => \App\Http\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'profile' => ProfileMiddleware::class,
        'permission' => \App\Http\Middleware\PermissionMiddleware::class,
        'db.explorer' => \App\Http\Middleware\DbExplorerAccess::class,
        'check.api.secret' => \App\Http\Middleware\CheckApiSecret::class,
        'resolve.tenant' => \App\Http\Middleware\ResolveTenant::class,
        'idempotency' => \App\Http\Middleware\IdempotencyMiddleware::class,
        'validate.api.headers' => \App\Http\Middleware\ValidateApiHeaders::class,
        'dual.auth' => \App\Http\Middleware\DualAuthMiddleware::class,
        'pos.bearer' => \App\Http\Middleware\PosBearerAuth::class,
        'statement.parser.key'   => \App\Http\Middleware\EnsureStatementParserKey::class,
        'borrower.second_factor' => \App\Http\Middleware\BorrowerSecondFactor::class,
        'app.version'            => \App\Http\Middleware\CheckAppVersion::class,
        'set.channel'            => \App\Http\Middleware\SetChannelMiddleware::class,
        'dual.control'           => \App\Http\Middleware\DualControl::class,
        'portal'                 => \App\Http\Middleware\PortalGuard::class,
        'portal.auth'            => \App\Http\Middleware\PortalAuthenticate::class,
    ];
}

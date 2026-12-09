<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Require2FA
{
    private const EXEMPT_PREFIXES = [
        '/2fa',
        '/login',
        '/logout',
        '/forgot_password',
        '/reset_password',
        '/verify',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (!config('auth.two_fa_enabled', true)) {
            return $next($request);
        }

        if (!auth()->check()) {
            return $next($request);
        }

        $path = '/' . ltrim($request->path(), '/');

        foreach (self::EXEMPT_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return $next($request);
            }
        }

        $user = auth()->user();

        // Force setup if TOTP has never been configured
        if ($user->needsTotpSetup()) {
            return redirect('/2fa/setup');
        }

        // Force OTP entry if setup done but not yet verified this session
        if ($user->hasTotpEnabled() && !session('2fa_verified')) {
            return redirect('/2fa/verify');
        }

        return $next($request);
    }
}

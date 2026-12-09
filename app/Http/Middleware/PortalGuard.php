<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Makes the borrower session the default guard for every portal request.
 *
 * CompanyScope filters on auth()->user()->company_id, so a signed-in borrower is scoped to their own
 * company exactly like staff are. Without this the default (staff) guard sees nobody, and scoped
 * models would return every company's rows. The previous default is put back afterwards so nothing
 * outside a portal request can inherit it.
 */
class PortalGuard
{
    public function handle(Request $request, Closure $next): mixed
    {
        $previous = Auth::getDefaultDriver();
        Auth::shouldUse('portal');

        try {
            return $next($request);
        } finally {
            Auth::shouldUse($previous);
        }
    }
}

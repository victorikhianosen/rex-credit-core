<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signed-in borrowers only; a closed or restricted account is signed out on its next request. */
class PortalAuthenticate
{
    public function handle(Request $request, Closure $next): mixed
    {
        $borrower = Auth::guard('portal')->user();

        if (! $borrower) {
            return redirect()->guest(route('portal.login'));
        }

        if (in_array($borrower->status, ['inactive', 'pnd', 'blocked'], true)) {
            Auth::guard('portal')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')
                ->withErrors(['email' => 'This account is restricted. Please contact support.']);
        }

        // A temporary password is for one thing only: choosing a real one.
        if ($borrower->password_reset_required && ! $request->routeIs('portal.password.change', 'portal.password.change.store', 'portal.logout')) {
            return redirect()->route('portal.password.change');
        }

        return $next($request);
    }
}

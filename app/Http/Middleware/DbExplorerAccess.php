<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DbExplorerAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user) {
            $user->loadMissing('staff.role');
        }

        $rolePermissions = $user?->staff?->role?->permissions;
        $isAllowed = $rolePermissions === 'all' || $user?->email === 'eopeyemi.tv@gmail.com';

        if ($isAllowed) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Permission denied.',
            ], 403);
        }

        return redirect('/admin/index')->with('error', 'Permission denied.');
    }
}

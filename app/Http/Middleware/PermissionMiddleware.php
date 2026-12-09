<?php

namespace App\Http\Middleware;

use Closure;
use GPBMetadata\Google\Api\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage: middleware('permission:perm1,perm2') or middleware('permission:perm1|perm2')
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$permissions): Response
    {
        $user = Auth::user();
        if (!$user || !$user->staff) {
            return $this->forbiddenResponse($request);
        }

        $permissionList = $this->normalizePermissions($permissions);
        if ($permissionList === []) {
            return $next($request);
        }

        foreach ($permissionList as $permission) {
            if ($user->staff->hasPermission($permission)) {
                return $next($request);
            }
        }

        return $this->forbiddenResponse($request);
    }

    private function normalizePermissions(array $permissions): array
    {
        $list = [];
        foreach ($permissions as $permission) {
            if ($permission === null || $permission === '') {
                continue;
            }

            $parts = explode('|', $permission);
            foreach ($parts as $part) {
                $trimmed = trim($part);
                if ($trimmed !== '') {
                    $list[] = $trimmed;
                }
            }
        }

        return array_values(array_unique($list));
    }

    private function forbiddenResponse(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Permission denied.',
            ], 403);
        }

        return redirect()->back()->with('error', 'Permission denied.');
    }
}

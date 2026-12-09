<?php

namespace App\Http\Middleware;

use App\Services\AuditLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PageVisitLogger
{
    private const SKIP_PREFIXES = [
        '/admin/audit_management',
        '/admin/log-viewer',
        '/2fa',
        '/login',
        '/logout',
        '/charts',
        '/notifications',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only log GET requests for authenticated staff (not AJAX, not API)
        if (!auth()->check()
            || $request->method() !== 'GET'
            || $request->ajax()
            || $request->expectsJson()
        ) {
            return $response;
        }

        $path = '/' . ltrim($request->path(), '/');

        foreach (self::SKIP_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return $response;
            }
        }

        // Deduplicate: only log each canonical path once per login session
        $visited = session('visited_pages', []);
        if (in_array($path, $visited, true)) {
            return $response;
        }

        $visited[] = $path;
        session(['visited_pages' => $visited]);

        app(AuditLogService::class)->log([
            'action'   => 'page_visit',
            'category' => 'navigation',
            'severity' => 'low',
            'message'  => 'Visited ' . $path,
        ], $request);

        return $response;
    }
}

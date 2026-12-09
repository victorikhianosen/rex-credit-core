<?php

namespace App\Http\Middleware;

use App\Services\AuditLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuditTrail
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (!$request->user() && !auth('borrower')->check()) {
            return $response;
        }

        $logger = app(AuditLogService::class);

        // Only intercept actions (mutating methods, or GET links like /delete_loan/{id})
        // The controller already wrote a descriptive entry for this request
        if (!$logger->isAuditableAction($request) || $logger->shouldSkip($request) || $logger->wasLogged($request)) {
            return $response;
        }

        $outcome = $logger->describeOutcome($request, $response->getStatusCode());
        $input = $logger->sanitizedInput($request);

        $message = strtoupper($request->method()) . ' ' . $request->path();
        if ($input) {
            $message .= ' (' . collect($input)->map(fn ($v, $k) => $k . '=' . (is_bool($v) ? var_export($v, true) : $v))->implode(', ') . ')';
        }
        $message .= ' — ' . ucfirst($outcome['outcome']) . ($outcome['feedback'] ? ': ' . $outcome['feedback'] : '');

        $logger->log([
            'status_code' => $response->getStatusCode(),
            'message'     => Str::limit($message, 1000),
            'meta'        => [
                'outcome'      => $outcome['outcome'],
                'feedback'     => $outcome['feedback'],
                'input'        => $input,
                'route'        => optional($request->route())->getName(),
                'route_action' => optional($request->route())->getActionName(),
                'route_params' => optional($request->route())->parameters(),
            ],
        ], $request);

        return $response;
    }
}

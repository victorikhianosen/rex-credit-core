<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces mobile app version requirements.
 *
 * Only runs when the x-appversion header is present (mobile clients).
 * Web clients are ignored.
 *
 * Forced update  — client version < APP_MIN_VERSION  → HTTP 426, request blocked.
 * Soft update    — APP_MIN_VERSION <= client < APP_CURRENT_VERSION
 *                  → request allowed, response gets { "update_available": true }.
 * Up to date     — client version >= APP_CURRENT_VERSION → no change.
 */
class CheckAppVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $clientVersion = $request->header('x-appversion');

        // No header = web client or old mobile without the header — skip
        if (! $clientVersion || ! config('mobile.enabled', true)) {
            return $next($request);
        }

        $minVersion     = config('mobile.min_version', '1.0.0');
        $currentVersion = config('mobile.current_version', '1.0.0');

        // Forced update — version is too old to be allowed through
        if (version_compare($clientVersion, $minVersion, '<')) {
            return response()->json([
                'status'           => 'error',
                'message'          => 'Your app version is no longer supported. Please update to continue.',
                'error_code'       => 'FORCED_UPDATE',
                'update_required'  => true,
                'update_available' => true,
                'min_version'      => $minVersion,
                'current_version'  => $currentVersion,
            ], 426); // 426 Upgrade Required
        }

        $response = $next($request);

        // Soft update — version works but is not the latest
        if (version_compare($clientVersion, $currentVersion, '<')) {
            $this->injectUpdateFlag($response, $currentVersion);
        }

        return $response;
    }

    private function injectUpdateFlag(Response $response, string $currentVersion): void
    {
        $content = $response->getContent();
        if (! $content) {
            return;
        }

        $body = json_decode($content, true);
        if (! is_array($body)) {
            return;
        }

        $body['update_available']    = true;
        $body['latest_version']      = $currentVersion;

        $response->setContent(json_encode($body));
    }
}

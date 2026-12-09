<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applied AFTER auth:borrower to enforce the second factor.
 *
 * Mobile (x-device-id header present) → requires device_verified claim on JWT.
 * Web  (no x-device-id)               → requires totp_verified  claim on JWT.
 *
 * This middleware is only applied to fully-protected routes. The 2FA/device
 * verification endpoints themselves sit under auth:borrower WITHOUT this
 * middleware, so a pre-auth token can still reach them.
 */
class BorrowerSecondFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('auth.borrower_second_factor_enabled', true)) {
            return $next($request);
        }

        $payload = JWTAuth::parseToken()->getPayload();

        if ($request->hasHeader('x-device-id')) {
            // Mobile path
            if ($payload->get('device_verified') !== true) {
                return response()->json([
                    'status'  => 'device_verification_required',
                    'message' => 'Please verify your device before continuing.',
                ], 403);
            }
        } else {
            // Web path
            if ($payload->get('totp_verified') !== true) {
                return response()->json([
                    'status'  => 'totp_required',
                    'message' => '2FA verification is required.',
                ], 403);
            }
        }

        return $next($request);
    }
}

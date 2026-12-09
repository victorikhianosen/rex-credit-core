<?php

namespace App\Http\Middleware;

use App\Models\PosToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Carbon;

class PosBearerAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization');

        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return $this->unauthorized('Missing or malformed Authorization header');
        }

        $token = trim(str_replace('Bearer', '', $authHeader));
        if ($token === '') {
            return $this->unauthorized('Missing bearer token');
        }

        $tokenHash = hash('sha256', $token);
        $posToken = PosToken::where('token_hash', $tokenHash)->first();

        if (!$posToken) {
            return $this->unauthorized('Invalid or expired token');
        }

        if ($posToken->expires_at && $posToken->expires_at->isPast()) {
            return $this->unauthorized('Token expired');
        }

        $serialNo = $request->input('serialNo') ?? $request->query('serialNo');
        if ($serialNo && $serialNo !== $posToken->serial_no) {
            return $this->unauthorized('Token does not match serial number');
        }

        $posToken->last_used_at = Carbon::now();
        $posToken->save();

        $request->merge([
            'company_id' => $posToken->company_id,
            'serial_no' => $posToken->serial_no,
        ]);

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json([
            'responseCode' => '97',
            'responseMessage' => $message,
            'entityCode' => null,
            'data' => null,
        ], 401);
    }
}

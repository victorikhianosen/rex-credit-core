<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;

class SocketTokenController extends Controller
{
    use ApiResponse;

    public function issue()
    {
        $borrower = auth()->guard('borrower')->user();
        $secret   = config('socket.jwt_secret');

        if (empty($secret)) {
            return $this->error('Socket service is not configured.', 503);
        }

        $now   = time();
        $token = $this->buildJwt([
            'sub'        => (string) $borrower->id,
            'company_id' => (string) $borrower->company_id,
            'iat'        => $now,
            'exp'        => $now + 1800, // 30 minutes
        ], $secret);

        return $this->success(['socket_token' => $token]);
    }

    private function buildJwt(array $payload, string $secret): string
    {
        $header = $this->b64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body   = $this->b64url(json_encode($payload));
        $sig    = $this->b64url(hash_hmac('sha256', "{$header}.{$body}", $secret, true));

        return "{$header}.{$body}.{$sig}";
    }

    private function b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

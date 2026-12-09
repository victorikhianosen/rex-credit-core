<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\IdempotencyKey;

class IdempotencyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $key = $request->header('Idempotency-Key');

        if (!$key) {
            return response()->json([
                'status' => 'error',
                'message' => 'Idempotency-Key header required'
            ], 400);
        }

        // Check if key exists
        $existing = IdempotencyKey::where('key', $key)->first();
        if ($existing) {
            return response()->json(json_decode($existing->response_payload, true));
        }

        if ($existing && $existing->request_payload !== json_encode($request->all())) {
            return response()->json([
                'status' => 'error',
                'message' => 'Idempotency-Key already used with a different request payload'
            ], 422);
        }

        // Process request normally
        $response = $next($request);

        // Save new key + response
        IdempotencyKey::create([
            'key' => $key,
            'endpoint' => $request->path(),
            'request_payload' => json_encode($request->all()),
            'response_payload' => $response->getContent(),
        ]);

        return $response;
    }
}

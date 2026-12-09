<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\ApiKey;

class CheckApiSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization');

        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['error' => 'Missing or malformed Authorization header'], 401);
        }

        $token = trim(str_replace('Bearer', '', $authHeader));

        // Validate token exists in DB
        $apiKey = ApiKey::where('secret_key', $token)->first();

        if (!$apiKey) {
            return response()->json(['error' => 'Invalid or unauthorized token'], 401);
        }

        // Bind the resolved tenant to the request
        $request->merge([
            'api_key_id' => $apiKey->id,
            'company_id' => $apiKey->company_id,
            'branch_id' => $apiKey->branch_id,
        ]);
        $request->attributes->set('company_id', $apiKey->company_id);
        $request->attributes->set('branch_id', $apiKey->branch_id);

        return $next($request);
    }
}

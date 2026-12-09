<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStatementParserKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredKey = (string) config('statement_parser.api_key');
        if ($configuredKey === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Statement parser API key is not configured.',
            ], 500);
        }

        $providedKey = (string) $request->header('X-Statement-Parser-Key', '');
        if ($providedKey === '' || !hash_equals($configuredKey, $providedKey)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid or missing statement parser key.',
            ], 401);
        }

        return $next($request);
    }
}

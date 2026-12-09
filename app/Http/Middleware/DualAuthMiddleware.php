<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DualAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // 1️⃣ Check if the request has API header credentials
        if ($request->hasHeader('x-client-id') && $request->hasHeader('x-client-secret')) {
            // Run your existing header validation logic
            $clientId = $request->header('x-client-id');
            $clientSecret = $request->header('x-client-secret');
            $sourceCode = $request->header('x-source-code');

            $company = \App\Models\Company::where('business_reg_number', $sourceCode)
                ->where('secret_key', $clientSecret)
                ->where('public_key', $clientId)
                ->first();

            if (!$company) {
                return response()->json(['error' => 'Invalid API credentials.'], 401);
            }

            // Optional: attach tenant info if using multi-tenancy
            $request->attributes->set('company', $company);

            // API Key Auth successful — proceed
            return $next($request);
        }


        // 2️⃣ Otherwise, check if borrower is authenticated
        if (Auth::guard('borrower')->check()) {
            //  Borrower token valid — proceed
            return $next($request);
        }

        // 3️⃣ Neither API headers nor borrower token found
        return response()->json(['error' => 'Unauthorized'], 401);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;

class ValidateApiHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $clientId = $request->header('x-client-id');
        $clientSecret = $request->header('x-client-secret');
        $sourceCode = $request->header('x-source-code');

        if (!$clientId || !$clientSecret || !$sourceCode) {
            return response()->json([
                'responseCode' => '96',
                'responseMessage' => 'Missing required headers: client_id, client_secret, source_code',
                'entityCode' => null,
                'data' => null,
            ], 400);
        }

        // 🔍 Check in companies table
        $company = DB::table('companies')
            ->where('business_reg_number', $sourceCode)
            ->where('secret_key', $clientSecret)
            ->where('public_key', $clientId)
            ->first();

        if (!$company) {
            //check env for credentials
            $envClientId = config('services.rexapp.x_client_id');
            $envClientSecret = config('services.rexapp.x_client_secret');
            $envSourceCode = config('services.rexapp.x_source_code');
            if($clientId === $envClientId && $clientSecret === $envClientSecret && $sourceCode === $envSourceCode) {
                // Attach dummy company info for env credentials
                $request->merge(['company_id' => 9]);
                $request->attributes->set('company', (object)[
                    'id' => 'env',
                    'business_reg_number' => $envSourceCode,
                    'secret_key' => $envClientSecret,
                    'public_key' => $envClientId,
                ]);
                return $next($request);
            }



            return response()->json([
                'responseCode' => '97',
                'responseMessage' => 'Invalid API credentials',
                'entityCode' => null,
                'data' => null,
            ], 401);
        }

        //  Attach company info for downstream use
        $request->merge(['company_id' => $company->id]);
        $request->attributes->set('company', $company);

        return $next($request);
    }
}

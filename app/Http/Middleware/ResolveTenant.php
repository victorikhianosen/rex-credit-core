<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        // Pull from headers (or subdomain/JWT in your setup)
        $companyId = $request->header('X-Company-ID');
        $branchId  = $request->header('X-Branch-ID');

        if (!$companyId) {
            return response()->json([
                'message' => 'Missing tenant header: X-Company-ID'
            ], 400);
        }

        // Make available on the request
        $request->attributes->set('company_id', (int)$companyId);
        if ($branchId) {
            $request->attributes->set('branch_id', (int)$branchId);
        }

        // If your CompanyScope needs a static/context value, set it here:
        app()->instance('tenant.company_id', (int)$companyId);

        return $next($request);
    }
}

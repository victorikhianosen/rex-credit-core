<?php

namespace App\Http\Controllers;

use App\Models\AccountGlMapping;
use App\Models\Company;
use App\Models\SavingsProduct;
use App\Scopes\CompanyScope;
use App\Services\Baas\InboundCreditPoster;
use Illuminate\View\View;

/**
 * One-click, proactive run of InboundCreditPoster::ensureMapping() (the same self-heal the BaaS
 * credit path now runs automatically on demand) for every savings product in every company, so
 * gaps are fixed ahead of the next real webhook instead of only when one happens to hit them.
 * Deliberately unauthenticated, same as /my-logs. Safe to run again: a product that's already
 * mapped is left alone.
 */
class FixGlMappingController extends Controller
{
    public function run(InboundCreditPoster $poster): View
    {
        $companyIds = Company::withoutGlobalScope(CompanyScope::class)->pluck('id');
        $results = $companyIds->flatMap(fn (int $companyId) => $this->fixCompany($companyId, $poster))->values();

        return view('fix-gl-mapping', ['results' => $results]);
    }

    /** @return array<array{company_id:int, product_id:int, action:string, coa_id:?int}> */
    private function fixCompany(int $companyId, InboundCreditPoster $poster): array
    {
        $products = SavingsProduct::withoutGlobalScope(CompanyScope::class)->where('company_id', $companyId)->pluck('id');
        if ($products->isEmpty()) {
            return [];
        }

        $mapped = AccountGlMapping::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)->where('product_type', 'savings')
            ->whereNotNull('control_gl')->whereNotNull('bank_gl')
            ->pluck('product_id');

        return $products->diff($mapped)->map(function (int $productId) use ($companyId, $poster) {
            $mapping = $poster->ensureMapping($companyId, $productId);

            return [
                'company_id' => $companyId,
                'product_id' => $productId,
                'action' => $mapping ? 'fixed' : 'no_chart_of_accounts',
                'coa_id' => $mapping?->control_gl,
            ];
        })->all();
    }
}

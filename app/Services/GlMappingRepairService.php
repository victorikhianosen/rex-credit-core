<?php

namespace App\Services;

use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use App\Models\LoanProduct;
use App\Models\SavingsProduct;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-click fix for "GL mapping not found for this ... product" — additive only,
 * never touches a mapping that already has control_gl/interest_receivable_gl set.
 *
 * For each company with products of a given type missing a usable mapping, reuses
 * an existing same-company mapping of that type as the template if one exists;
 * otherwise creates a dedicated pair of chart_of_accounts for that company and
 * points every gap at it. Covers every product type that needs a GL mapping to
 * disburse/post: loan, savings, target_savings, fixed_deposit.
 */
class GlMappingRepairService
{
    /** @return array{companies_fixed:int, products_fixed:string[], skipped:string[]} */
    public function repairAll(): array
    {
        $summary = ['companies_fixed' => 0, 'products_fixed' => [], 'skipped' => []];

        $byType = [
            'loan' => LoanProduct::all(),
            'savings' => SavingsProduct::where('account_type', 'savings')->get(),
            'target_savings' => SavingsProduct::where('account_type', 'target_savings')->get(),
            'fixed_deposit' => SavingsProduct::where('account_type', 'fixed_deposit')->get(),
        ];

        $fixedCompanies = [];

        foreach ($byType as $productType => $products) {
            $result = $this->repairProductType($productType, $products);
            $summary['products_fixed'] = array_merge($summary['products_fixed'], $result['products_fixed']);
            $summary['skipped'] = array_merge($summary['skipped'], $result['skipped']);
            foreach ($result['companies'] as $companyId) {
                $fixedCompanies[$companyId] = true;
            }
        }

        $summary['companies_fixed'] = count($fixedCompanies);

        return $summary;
    }

    public function repairLoanMappings(): array
    {
        $result = $this->repairProductType('loan', LoanProduct::all());

        return [
            'companies_fixed' => count($result['companies']),
            'products_fixed' => $result['products_fixed'],
            'skipped' => $result['skipped'],
        ];
    }

    /** @param  Collection<int, LoanProduct|SavingsProduct>  $products */
    private function repairProductType(string $productType, Collection $products): array
    {
        $out = ['products_fixed' => [], 'skipped' => [], 'companies' => []];

        foreach ($products->groupBy('company_id') as $companyId => $companyProducts) {
            if (! $companyId) {
                continue;
            }

            $mappings = AccountGlMapping::where('product_type', $productType)
                ->where('company_id', $companyId)
                ->get()
                ->keyBy('product_id');

            $requiresInterest = $productType === 'loan';

            $missing = $companyProducts->filter(function ($product) use ($mappings, $requiresInterest) {
                $m = $mappings->get($product->id);
                if (! $m || ! $m->control_gl) {
                    return true;
                }

                return $requiresInterest && ! $m->interest_receivable_gl;
            });

            if ($missing->isEmpty()) {
                continue;
            }

            [$controlGl, $interestGl] = $this->templateFor($companyId, $mappings, $requiresInterest);

            if (! $controlGl || ($requiresInterest && ! $interestGl)) {
                [$controlGl, $interestGl] = $this->createAccounts($companyId, $productType, $requiresInterest);
            }

            if (! $controlGl || ($requiresInterest && ! $interestGl)) {
                $out['skipped'][] = "Company {$companyId} ({$productType}): no branch/chart-of-accounts base to create from.";
                continue;
            }

            foreach ($missing as $product) {
                $branchId = $mappings->get($product->id)->branch_id ?? $product->branch_id ?? $companyId;

                $values = ['branch_id' => $branchId, 'control_gl' => $controlGl];
                if ($requiresInterest) {
                    $values['interest_receivable_gl'] = $interestGl;
                } else {
                    // Savings/target savings/fixed deposit: inbound crediting also needs
                    // a bank_gl leg (InboundCreditPoster), so set it alongside control_gl.
                    $values['bank_gl'] = $mappings->get($product->id)->bank_gl ?? $controlGl;
                }

                AccountGlMapping::updateOrCreate(
                    ['product_type' => $productType, 'product_id' => $product->id, 'company_id' => $companyId],
                    $values
                );

                $out['products_fixed'][] = "Company {$companyId} / " . ucwords(str_replace('_', ' ', $productType)) . " Product #{$product->id}";
            }

            $out['companies'][] = $companyId;
        }

        return $out;
    }

    /** An existing, same-company mapping of this product type already wired up — safe to copy. */
    private function templateFor(int $companyId, $mappings, bool $requiresInterest): array
    {
        $template = $mappings->first(function ($m) use ($companyId, $requiresInterest) {
            if (! $m->control_gl || ($requiresInterest && ! $m->interest_receivable_gl)) {
                return false;
            }
            $control = ChartOfAccount::find($m->control_gl);
            if (! $control || $control->company_id != $companyId) {
                return false;
            }
            if ($requiresInterest) {
                $interest = ChartOfAccount::find($m->interest_receivable_gl);

                return $interest && $interest->company_id == $companyId;
            }

            return true;
        });

        return $template ? [$template->control_gl, $template->interest_receivable_gl] : [null, null];
    }

    /** A fresh, dedicated pair of GL accounts for this company/product type. */
    private function createAccounts(int $companyId, string $productType, bool $requiresInterest): array
    {
        $anyAsset = ChartOfAccount::where('company_id', $companyId)->orderBy('id')->first();
        if (! $anyAsset) {
            return [null, null];
        }

        $branchId = $anyAsset->branch_id;
        $label = ucwords(str_replace('_', ' ', $productType));

        return DB::transaction(function () use ($companyId, $branchId, $anyAsset, $label, $requiresInterest) {
            $nextCode = (int) ChartOfAccount::where('company_id', $companyId)->max('code') + 1;

            $control = ChartOfAccount::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'code' => $nextCode,
                'name' => "{$label} Receivable",
                'type' => $anyAsset->type,
                'group' => $anyAsset->group,
                'cash_flow_type' => $anyAsset->cash_flow_type,
                'branch_ids' => $anyAsset->branch_ids,
                'status' => 'editable',
                'bring_forward' => 'yes',
            ]);

            $interestId = null;
            if ($requiresInterest) {
                $interest = ChartOfAccount::create([
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'code' => $nextCode + 1,
                    'name' => "Interest Receivable - {$label}",
                    'type' => $anyAsset->type,
                    'group' => $anyAsset->group,
                    'cash_flow_type' => $anyAsset->cash_flow_type,
                    'branch_ids' => $anyAsset->branch_ids,
                    'status' => 'editable',
                    'bring_forward' => 'yes',
                ]);
                $interestId = $interest->id;
            }

            return [$control->id, $interestId];
        });
    }
}

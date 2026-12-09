<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\LoanProduct;
use App\Scopes\CompanyScope;
use App\Services\Portal\BusinessLoanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Every company needs its own LoanProduct for each of the 3 portal business loan types
 * (working_capital, invoice_discounting, contract_financing) — BusinessLoanService::product()
 * matches a company's LoanProduct by slugifying loan_product_name, and with none, applicants
 * get "This loan is not open for applications yet" at the loan-type step. Companion to
 * LoanFormSchemaSeeder, which seeds the (global, not company-scoped) form schema side of the
 * same requirement. Safe to run again: a type a company already has is left alone.
 */
class LoanProductSeeder extends Seeder
{
    private const DEFAULT_RATE = 5.0;

    public function run(): void
    {
        $companyIds = Company::withoutGlobalScope(CompanyScope::class)->pluck('id');
        $created = 0;

        foreach ($companyIds as $companyId) {
            $existing = LoanProduct::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId)
                ->get(['loan_product_name']);

            foreach (array_keys(BusinessLoanService::TYPES) as $type) {
                $has = $existing->contains(fn (LoanProduct $p) => Str::slug((string) $p->loan_product_name, '_') === $type);
                if ($has) {
                    continue;
                }

                // company_id isn't in LoanProduct::$fillable, so it must be set explicitly —
                // a plain ::create(['company_id' => ...]) silently drops it.
                $product = new LoanProduct([
                    'loan_product_name' => $type,
                    'default_loan_interest' => self::DEFAULT_RATE,
                ]);
                $product->company_id = $companyId;
                $product->save();
                $created++;
            }
        }

        $this->command?->info("LoanProductSeeder: created {$created} missing loan product(s) across " . $companyIds->count() . ' companies.');
    }
}

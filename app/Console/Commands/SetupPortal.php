<?php

namespace App\Console\Commands;

use App\Models\AccountGlMapping;
use App\Models\LoanFormSchema;
use App\Models\LoanProduct;
use App\Models\SavingsProduct;
use App\Scopes\CompanyScope;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Gets a company ready for the customer portal: the business loan forms, a loan product per business loan
 * type, and a check that the Rex Channels wallet product exists. Safe to run again; nothing that exists is
 * changed.
 */
class SetupPortal extends Command
{
    protected $signature = 'rexcredit:setup-portal
        {--company= : company id (default REXCREDIT_COMPANY_ID)}
        {--like= : loan product id to copy the accounting setup (GL mapping) from}
        {--interest=5 : monthly interest rate for the new loan products, in percent}';

    protected $description = 'Prepare a company for the customer portal (business loan products and forms)';

    public const TYPES = ['working_capital', 'invoice_discounting', 'contract_financing'];

    public function handle(): int
    {
        $companyId = (int) ($this->option('company') ?: config('rexcredit.company_id'));
        $this->info("Company {$companyId}");

        $missingForms = collect(self::TYPES)->reject(fn ($t) => LoanFormSchema::where('loan_type', $t)->exists());
        if ($missingForms->isNotEmpty()) {
            $this->warn('Loan forms missing for: ' . $missingForms->implode(', ') . '. Run php artisan migrate first.');
        } else {
            $this->line('  loan forms: present');
        }

        $wallet = config('rexcredit.savings_product', 'Rex Channels');
        if (SavingsProduct::withoutGlobalScope(CompanyScope::class)->where('company_id', $companyId)->where('product_name', $wallet)->exists()) {
            $this->line("  wallet product \"{$wallet}\": present");
        } else {
            $this->error("  wallet product \"{$wallet}\" does not exist for this company; registration cannot open wallets until it does.");
        }

        $like = $this->option('like')
            ? LoanProduct::withoutGlobalScope(CompanyScope::class)->find($this->option('like'))
            : $this->defaultModel($companyId);

        foreach (self::TYPES as $type) {
            $existing = LoanProduct::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId)->where('loan_product_name', $type)->first();

            if ($existing) {
                $this->line("  loan product {$type}: present (#{$existing->id})");
                $this->warnIfUnmapped($existing);
                continue;
            }

            $product = $this->create($companyId, $type, $like);
            $this->info("  loan product {$type}: created (#{$product->id}) at " . $this->option('interest') . '% a month');
            $this->warnIfUnmapped($product);
        }

        return self::SUCCESS;
    }

    /** The company's own loan product that already has accounting set up, to copy from. */
    private function defaultModel(int $companyId): ?LoanProduct
    {
        $mapped = AccountGlMapping::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)->where('product_type', 'loan')->pluck('product_id');

        return LoanProduct::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)->whereIn('id', $mapped)->orderBy('id')->first();
    }

    private function create(int $companyId, string $type, ?LoanProduct $like): LoanProduct
    {
        return DB::transaction(function () use ($companyId, $type, $like) {
            $attributes = $like
                ? collect($like->getAttributes())->except(['id', 'created_at', 'updated_at', 'deleted_at'])->all()
                : $this->defaults();

            $product = new LoanProduct();
            $product->forceFill(array_merge($attributes, [
                'company_id' => $companyId,
                'loan_product_name' => $type,
                'default_loan_interest' => (float) $this->option('interest'),
            ]))->save();

            $mapping = $like ? AccountGlMapping::withoutGlobalScope(CompanyScope::class)
                ->where('product_type', 'loan')->where('product_id', $like->id)->first() : null;

            if ($mapping) {
                $copy = $mapping->replicate();
                $copy->forceFill(['product_id' => $product->id, 'company_id' => $companyId])->save();
            }

            return $product;
        });
    }

    private function defaults(): array
    {
        return [
            'set_release_date' => 0,
            'disbursed_by' => 'cash,cheque,wire transfer,online transfer',
            'minimum_principal_amount' => 1000,
            'maximum_principal_amount' => 50000000,
            'interest_method' => 'flat_rate',
            'interest_type' => 'percentage',
            'loan_interest_period' => 'Month',
            'minimum_loan_interest' => 0,
            'maximum_loan_interest' => 12,
            'loan_duration_period' => 'Months',
            'minimum_loan_duration' => 1,
            'default_loan_duration' => 6,
            'maximum_loan_duration' => 24,
            'repayment_cycle' => '4,3,14',
            'minimum_number_of_repayments' => 0,
            'default_number_of_repayments' => 1,
            'max_no_of_repayments' => 24,
            'repayment_order' => 'Fees,Principal,Interest,Penalty',
            'interest_charged_in_loan_schedule' => 'charge_interest_normally',
            'principal_charged_in_loan_schedule' => 'charge_principal_normally',
        ];
    }

    private function warnIfUnmapped(LoanProduct $product): void
    {
        $mapped = AccountGlMapping::withoutGlobalScope(CompanyScope::class)
            ->where('product_type', 'loan')->where('product_id', $product->id)->exists();

        if (! $mapped) {
            $this->warn("    #{$product->id} has no loan GL mapping: it cannot be disbursed until finance maps it (Accounting > GL mapping), or re-run with --like=<a mapped loan product id>.");
        }
    }
}

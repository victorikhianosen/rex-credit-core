<?php

namespace App\Console\Commands;

use App\Models\AccountGlMapping;
use App\Models\ChartOfAccount;
use App\Models\Savings;
use App\Models\SavingsProduct;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcileSavingsControlGl extends Command
{
    protected $signature = 'reconcile:savings-control-gl
                            {--company_id= : Company ID (defaults to authenticated/session context if available)}
                            {--product_id= : Savings product ID}
                            {--gl_code= : Control GL code (optional, auto-resolved from mapping)}
                            {--date_to= : Reconcile journals up to this date (Y-m-d). Defaults to all-time}
                            {--tolerance=0.01 : Allowed difference before failing strict mode}
                            {--strict : Exit with non-zero code if difference exceeds tolerance}
                            {--show=20 : Number of suspect journal rows to display}';

    protected $description = 'Reconcile savings product balances vs control GL net and show suspect rows.';

    public function handle(): int
    {
        $companyId = (int) ($this->option('company_id') ?: (auth()->user()->company_id ?? 0));
        if ($companyId <= 0) {
            $this->error('company_id is required.');
            return Command::FAILURE;
        }

        $productId = (int) ($this->option('product_id') ?: 0);
        if ($productId <= 0) {
            $this->error('product_id is required.');
            return Command::FAILURE;
        }

        $product = SavingsProduct::query()
            ->where('company_id', $companyId)
            ->where('id', $productId)
            ->first();

        if (!$product) {
            $this->error("Savings product {$productId} not found for company {$companyId}.");
            return Command::FAILURE;
        }

        $mapping = AccountGlMapping::query()
            ->where('company_id', $companyId)
            ->where('product_type', 'savings')
            ->where('product_id', $productId)
            ->first();

        if (!$mapping || empty($mapping->control_gl)) {
            $this->error("Savings control GL mapping not found for product {$productId}.");
            return Command::FAILURE;
        }

        $glCode = (string) ($this->option('gl_code') ?: '');
        $coaQuery = ChartOfAccount::query()
            ->where('company_id', $companyId)
            ->whereNull('deleted_at');

        if ($glCode !== '') {
            $coaQuery->where('code', $glCode);
        } else {
            $coaQuery->where('id', (int) $mapping->control_gl);
        }

        $coa = $coaQuery->first();
        if (!$coa) {
            $this->error('Control GL account not found.');
            return Command::FAILURE;
        }

        $dateTo = $this->option('date_to') ? (string) $this->option('date_to') : null;
        $show = max(1, (int) ($this->option('show') ?: 20));
        $tolerance = (float) $this->option('tolerance');

        $savingsBase = Savings::query()
            ->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('savings_product_id', $productId)
            ->whereNull('deleted_at');

        $ledgerSum = (float) (clone $savingsBase)->sum('ledger_balance');
        $availableSum = (float) (clone $savingsBase)->sum('available_balance');
        $overdraftSum = (float) (clone $savingsBase)->sum('overdraft_balance');
        $overdraftFeesSum = (float) (clone $savingsBase)->sum('overdraft_fees');
        $accountCount = (int) (clone $savingsBase)->count();

        $journalsBase = DB::table('journals')
            ->where('journals.company_id', $companyId)
            ->where('journals.coa_id', $coa->id)
            ->when($dateTo, function ($q) use ($dateTo) {
                $q->whereDate('journal_date', '<=', $dateTo);
            });

        $jr = (clone $journalsBase)
            ->selectRaw('COALESCE(SUM(credit_amount),0) as credit_sum, COALESCE(SUM(debit_amount),0) as debit_sum')
            ->first();

        $glNet = (float) ($jr->credit_sum ?? 0) - (float) ($jr->debit_sum ?? 0);
        $difference = round($glNet - $ledgerSum, 2);

        $byLinkType = (clone $journalsBase)
            ->selectRaw("COALESCE(link_type, '(null)') as link_type, COUNT(*) as row_count, ROUND(COALESCE(SUM(credit_amount - debit_amount),0),2) as net")
            ->groupBy('link_type')
            ->orderByDesc('row_count')
            ->get();

        $suspects = (clone $journalsBase)
            ->leftJoin('savings as s', 's.id', '=', 'journals.link_id')
            ->select(
                'journals.id',
                'journals.journal_date',
                'journals.batch_ref',
                'journals.link_type',
                'journals.link_id',
                'journals.description',
                'journals.narration',
                'journals.debit_amount',
                'journals.credit_amount',
                DB::raw('(journals.credit_amount - journals.debit_amount) as net'),
                's.savings_product_id',
                's.account_number'
            )
            ->where(function ($q) use ($productId) {
                $q->where(function ($q2) use ($productId) {
                    $q2->where('journals.link_type', 'savings')
                        ->where(function ($q3) use ($productId) {
                            $q3->whereNull('s.id')->orWhere('s.savings_product_id', '<>', $productId);
                        });
                })->orWhere(function ($q2) {
                    $q2->whereNull('journals.link_type')->orWhere('journals.link_type', '<>', 'savings');
                });
            })
            ->orderByDesc('journals.id')
            ->limit($show)
            ->get();

        $this->info("Company: {$companyId}");
        $this->info("Product: {$product->id} - {$product->product_name}");
        $this->info("Control GL: {$coa->id} ({$coa->code}) {$coa->name}");
        if ($dateTo) {
            $this->line("Date To: {$dateTo}");
        }

        $this->newLine();
        $this->line("Accounts: {$accountCount}");
        $this->line('Ledger Sum: ' . number_format($ledgerSum, 2, '.', ','));
        $this->line('Available Sum: ' . number_format($availableSum, 2, '.', ','));
        $this->line('Overdraft Sum: ' . number_format($overdraftSum, 2, '.', ','));
        $this->line('Overdraft Fees Sum: ' . number_format($overdraftFeesSum, 2, '.', ','));
        $this->line('GL Net (Credit-Debit): ' . number_format($glNet, 2, '.', ','));
        $this->line('Difference (GL - Ledger): ' . number_format($difference, 2, '.', ','));

        $this->newLine();
        $this->info('Net by link_type on control GL:');
        $this->table(
            ['link_type', 'rows', 'net'],
            $byLinkType->map(function ($r) {
                return [
                    (string) $r->link_type,
                    (int) $r->row_count,
                    number_format((float) $r->net, 2, '.', ','),
                ];
            })->all()
        );

        if ($suspects->isNotEmpty()) {
            $this->newLine();
            $this->warn("Recent suspect rows (not clearly linked to this savings product):");
            $this->table(
                ['id', 'date', 'link_type', 'link_id', 'acct', 'prod', 'debit', 'credit', 'net', 'batch_ref'],
                $suspects->map(function ($r) {
                    return [
                        (int) $r->id,
                        (string) $r->journal_date,
                        (string) ($r->link_type ?? '(null)'),
                        (string) ($r->link_id ?? ''),
                        (string) ($r->account_number ?? ''),
                        (string) ($r->savings_product_id ?? ''),
                        number_format((float) $r->debit_amount, 2, '.', ','),
                        number_format((float) $r->credit_amount, 2, '.', ','),
                        number_format((float) $r->net, 2, '.', ','),
                        (string) ($r->batch_ref ?? ''),
                    ];
                })->all()
            );
        }

        if ($this->option('strict') && abs($difference) > $tolerance) {
            $this->error("Reconciliation failed: |difference| > tolerance ({$tolerance}).");
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}

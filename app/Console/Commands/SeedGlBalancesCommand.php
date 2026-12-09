<?php

namespace App\Console\Commands;

use App\Models\ChartOfAccount;
use App\Models\Company;
use App\Models\GlBalance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-time seeding command — run in a maintenance window BEFORE going live
 * with append-only journals.
 *
 * It reads the last known business date per company, aggregates journal
 * totals for that date, and writes the opening gl_balances row so every
 * subsequent EOD has a valid opening_balance to build on.
 *
 * Usage:
 *   php artisan gl:seed-balances
 *   php artisan gl:seed-balances --company=3          # single company
 *   php artisan gl:seed-balances --date=2026-05-24    # explicit seed date
 */
class SeedGlBalancesCommand extends Command
{
    protected $signature = 'gl:seed-balances
                            {--company= : Seed only this company_id}
                            {--date=    : Override seed date (Y-m-d); defaults to company business_date}';

    protected $description = 'One-time: seed gl_balances from existing journal history for all companies.';

    public function handle(): int
    {
        $onlyCompany  = $this->option('company') ? (int) $this->option('company') : null;
        $overrideDate = $this->option('date');

        $companies = Company::withoutGlobalScopes()
            ->when($onlyCompany, fn($q) => $q->where('id', $onlyCompany))
            ->get(['id', 'company_name', 'business_date']);

        if ($companies->isEmpty()) {
            $this->error('No companies found.');
            return self::FAILURE;
        }

        foreach ($companies as $company) {
            $seedDate = $overrideDate ?? ($company->business_date
                ? \Carbon\Carbon::parse($company->business_date)->toDateString()
                : now()->toDateString());

            $this->info("Seeding company [{$company->id}] {$company->company_name} for date {$seedDate}...");

            $this->seedForCompany((int) $company->id, $seedDate);
        }

        $this->info('Done. gl_balances seeded successfully.');
        return self::SUCCESS;
    }

    private function seedForCompany(int $companyId, string $seedDate): void
    {
        // ── All-time totals from journals up to and including seedDate ───────────
        // We build cumulative totals (not just one day) so the closing on seedDate
        // represents the true running balance at that point in time.
        $journalTotals = DB::table('journals')
            ->select('coa_id')
            ->selectRaw('SUM(debit_amount)  AS total_debit')
            ->selectRaw('SUM(credit_amount) AS total_credit')
            ->where('company_id', $companyId)
            ->whereDate('journal_date', '<=', $seedDate)
            ->whereNull('deleted_at')
            ->groupBy('coa_id')
            ->get()
            ->keyBy('coa_id');

        $coas = ChartOfAccount::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->select(['id', 'code', 'debit_balance', 'credit_balance'])
            ->get();

        $now  = now();
        $rows = [];

        foreach ($coas as $coa) {
            $code          = (string) ($coa->code ?? '');
            $isDebitNormal = GlBalance::isDebitNormal($code);

            // Opening on the seed date = zero (or the COA's pre-system opening balance)
            $seedDebit  = (float) ($coa->debit_balance  ?? 0);
            $seedCredit = (float) ($coa->credit_balance ?? 0);
            $opening    = $isDebitNormal
                ? $seedDebit - $seedCredit
                : $seedCredit - $seedDebit;

            $totalDebit  = isset($journalTotals[$coa->id])
                ? (float) $journalTotals[$coa->id]->total_debit
                : 0.0;
            $totalCredit = isset($journalTotals[$coa->id])
                ? (float) $journalTotals[$coa->id]->total_credit
                : 0.0;

            $closing = GlBalance::computeClosing($opening, $totalDebit, $totalCredit, $isDebitNormal);

            $rows[] = [
                'coa_id'          => $coa->id,
                'company_id'      => $companyId,
                'balance_date'    => $seedDate,
                'opening_balance' => round($opening,     4),
                'total_debit'     => round($totalDebit,  4),
                'total_credit'    => round($totalCredit, 4),
                'closing_balance' => round($closing,     4),
                'status'          => 'closed',
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        if (empty($rows)) {
            $this->warn("  No COAs found for company {$companyId}.");
            return;
        }

        // Delete all existing gl_balance rows up to and including the seed date.
        // The seed row stores CUMULATIVE all-time journal totals, so any prior daily
        // EOD rows for the same dates are now redundant and would cause double-counting
        // when the trial balance does SUM(total_debit) across all rows.
        $deleted = DB::table('gl_balances')
            ->where('company_id', $companyId)
            ->where('balance_date', '<=', $seedDate)
            ->delete();

        if ($deleted > 0) {
            $this->line("  → removed {$deleted} stale gl_balance rows up to {$seedDate}.");
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('gl_balances')->insert($chunk);
        }

        $this->line("  → wrote " . count($rows) . " rows for company {$companyId}.");
    }
}

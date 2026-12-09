<?php

namespace App\Jobs;

use App\Models\GlBalance;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Runs at EOD after all parallel loan/deposit/savings posting jobs finish.
 *
 * For every COA that belongs to this company it writes one row to gl_balances:
 *   - opening_balance = yesterday's closing_balance (or COA seed balance if no prior row)
 *   - total_debit / total_credit = SUM of today's journal entries
 *   - closing_balance = opening ± net movement (sign depends on COA normal side)
 *
 * COAs with no activity today get a carry-forward row (zero movement, closing = opening)
 * so that tomorrow always has a valid opening to read from (Bug 2 fix).
 */
class CaptureGlDailyBalanceSnapshotJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries   = 3;

    protected string $businessDate;
    protected int    $companyId;

    public function __construct(string $businessDate, int $companyId)
    {
        $this->businessDate = $businessDate;
        $this->companyId    = $companyId;
    }

    public function handle(): void
    {
        DB::disableQueryLog();
        Log::info('CaptureGlDailyBalanceSnapshotJob: started', [
            'company_id'    => $this->companyId,
            'business_date' => $this->businessDate,
        ]);

        $today     = $this->businessDate;
        $yesterday = \Carbon\Carbon::parse($today)->subDay()->toDateString();
        $now       = now();

        // ── 1. Aggregate all journal activity for today ─────────────────────────
        $activityRows = DB::table('journals')
            ->select('coa_id')
            ->selectRaw('SUM(debit_amount)  AS total_debit')
            ->selectRaw('SUM(credit_amount) AS total_credit')
            ->where('company_id', $this->companyId)
            ->whereDate('journal_date', '=', $today)
            ->whereNull('deleted_at')
            ->groupBy('coa_id')
            ->get()
            ->keyBy('coa_id');

        $activeCoas = $activityRows->keys()->all();

        // ── 2. Load all COAs for this company ────────────────────────────────────
        $allCoas = DB::table('chart_of_accounts')
            ->where('company_id', $this->companyId)
            ->whereNull('deleted_at')
            ->select(['id', 'code', 'debit_balance', 'credit_balance'])
            ->get()
            ->keyBy('id');

        // ── 3. Fetch yesterday's closing balances in bulk ────────────────────────
        $yesterdayClosings = DB::table('gl_balances')
            ->where('company_id', $this->companyId)
            ->where('balance_date', $yesterday)
            ->pluck('closing_balance', 'coa_id')
            ->map(fn($v) => (float) $v);

        // ── 4. Build upsert rows ─────────────────────────────────────────────────
        $rows = [];

        foreach ($allCoas as $coaId => $coa) {
            $code         = (string) ($coa->code ?? '');
            $isDebitNormal = GlBalance::isDebitNormal($code);

            // Opening: yesterday's closing, or COA seed balance on first-ever day
            if ($yesterdayClosings->has($coaId)) {
                $opening = (float) $yesterdayClosings->get($coaId);
            } else {
                // Fallback to chart_of_accounts seed balance (debit-normal: debit - credit)
                $seedDebit  = (float) ($coa->debit_balance  ?? 0);
                $seedCredit = (float) ($coa->credit_balance ?? 0);
                $opening    = $isDebitNormal
                    ? $seedDebit - $seedCredit
                    : $seedCredit - $seedDebit;
            }

            $totalDebit  = 0.0;
            $totalCredit = 0.0;

            if (isset($activityRows[$coaId])) {
                $totalDebit  = (float) $activityRows[$coaId]->total_debit;
                $totalCredit = (float) $activityRows[$coaId]->total_credit;
            }

            $closing = GlBalance::computeClosing($opening, $totalDebit, $totalCredit, $isDebitNormal);

            $rows[] = [
                'coa_id'          => $coaId,
                'company_id'      => $this->companyId,
                'balance_date'    => $today,
                'opening_balance' => round($opening,  4),
                'total_debit'     => round($totalDebit,  4),
                'total_credit'    => round($totalCredit, 4),
                'closing_balance' => round($closing, 4),
                'status'          => 'closed',
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        if (empty($rows)) {
            Log::info('CaptureGlDailyBalanceSnapshotJob: no COAs found, nothing to write.', [
                'company_id' => $this->companyId,
            ]);
            return;
        }

        // ── 5. Bulk upsert in chunks of 500 ─────────────────────────────────────
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('gl_balances')->upsert(
                $chunk,
                ['coa_id', 'company_id', 'balance_date'],
                ['opening_balance', 'total_debit', 'total_credit', 'closing_balance', 'status', 'updated_at']
            );
        }

        Log::info('CaptureGlDailyBalanceSnapshotJob: completed', [
            'company_id'    => $this->companyId,
            'business_date' => $today,
            'coas_written'  => count($rows),
            'coas_active'   => count($activeCoas),
        ]);
    }
}

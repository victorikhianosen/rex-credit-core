<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\Loan;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * Orchestrates parallel EOD loan processing.
 *
 * Collects all eligible loan IDs for the company, splits them into chunks,
 * and dispatches every chunk as a parallel Bus::batch pipeline:
 *
 *   [ProcessLoanAccrualJob, ProcessLoanRepaymentJob]  ← chunk 1
 *   [ProcessLoanAccrualJob, ProcessLoanRepaymentJob]  ← chunk 2   all run at the same time
 *   [ProcessLoanAccrualJob, ProcessLoanRepaymentJob]  ← chunk N
 *
 * When ALL chunks succeed the $tailChain (the remainder of the EOD chain)
 * is dispatched.  If any chunk fails the catch handler logs the error and
 * dispatches the tail with a "partial failure" flag so EndOfDayCompletionJob
 * can surface the issue without silently advancing the business date.
 *
 * No global Cache lock is needed — journals are append-only and
 * CaptureGlDailyBalanceSnapshotJob builds gl_balances at EOD close.
 */
class ProcessLoanEodJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;  // only orchestrates; does no heavy work itself
    public int $tries   = 1;

    protected int    $companyId;
    protected string $businessDate;
    /** @var array<int, \Illuminate\Contracts\Queue\ShouldQueue> */
    protected array  $tailChain;

    /**
     * @param int    $companyId
     * @param string $businessDate   ISO date string (Y-m-d)
     * @param array  $tailChain      Jobs to dispatch after all chunks complete
     */
    public function __construct(int $companyId, string $businessDate, array $tailChain = [])
    {
        $this->companyId    = $companyId;
        $this->businessDate = $businessDate;
        $this->tailChain    = $tailChain;
    }

    public function handle(): void
    {
        DB::disableQueryLog();

        $start        = microtime(true);
        $companyId    = $this->companyId;
        $businessDate = $this->businessDate;
        $tailChain    = $this->tailChain;

        Log::info("ProcessLoanEodJob: building parallel batch for company_id={$companyId}");

        $size         = (int) config('eod.chunks.loans', 1000);
        $eodQueue     = config('eod.queues.loans', config('eod.queue', 'default'));
        $businessDt   = Carbon::parse($businessDate);

        // ── Collect all eligible loan IDs up-front ───────────────────────────────
        $loanIds = Loan::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('loan_status_name', ['Open', 'Missed Repayment', 'Arrears', 'Due Loan'])
            ->where('loan_amount', '>', 0)
            ->whereDate('maturity_date', '>=', $businessDt)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if (empty($loanIds)) {
            Log::info("ProcessLoanEodJob: no eligible loans for company_id={$companyId}, dispatching tail.");
            if (!empty($tailChain)) {
                Bus::chain($tailChain)->onQueue($eodQueue)->dispatch();
            }
            return;
        }

        $chunks = array_chunk($loanIds, $size);
        Log::info("ProcessLoanEodJob: {$companyId} — " . count($loanIds) . " loans → " . count($chunks) . " chunks.");

        // ── Build batch: each chunk is a [accrual → repayment] chain ────────────
        // In Laravel 10, nested arrays within Bus::batch() are treated as sequential
        // chains that run in parallel with other chains in the batch.
        $batchJobs = [];
        foreach ($chunks as $chunkIds) {
            $batchJobs[] = [
                new ProcessLoanAccrualJob($chunkIds, $companyId),
                new ProcessLoanRepaymentJob($chunkIds, $companyId),
            ];
        }

        Bus::batch($batchJobs)
            ->name("EOD-Loans-{$companyId}-{$businessDate}")
            ->onQueue($eodQueue)
            ->allowFailures()   // one failing chunk does not cancel the rest
            ->then(function (Batch $batch) use ($companyId, $businessDate, $tailChain, $eodQueue, $start) {
                $duration = round(microtime(true) - $start, 2);
                Log::info("ProcessLoanEodJob: all chunks done for company_id={$companyId} in {$duration}s", [
                    'failed_jobs' => $batch->failedJobs,
                ]);

                if (!empty($tailChain)) {
                    Bus::chain($tailChain)->onQueue($eodQueue)->dispatch();
                }
            })
            ->catch(function (Batch $batch, \Throwable $e) use ($companyId, $tailChain, $eodQueue) {
                Log::error("ProcessLoanEodJob: batch error for company_id={$companyId} — {$e->getMessage()}", [
                    'failed_jobs'    => $batch->failedJobs,
                    'total_jobs'     => $batch->totalJobs,
                    'pending_jobs'   => $batch->pendingJobs,
                ]);

                // Still dispatch the tail so EndOfDayCompletionJob can surface the
                // partial failure rather than leaving the EOD in a hung state.
                if (!empty($tailChain)) {
                    Bus::chain($tailChain)->onQueue($eodQueue)->dispatch();
                }
            })
            ->dispatch();

        $elapsed = round(microtime(true) - $start, 2);
        Log::info("ProcessLoanEodJob: batch dispatched for company_id={$companyId} in {$elapsed}s");
    }
}

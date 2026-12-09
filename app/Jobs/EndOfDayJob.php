<?php

namespace App\Jobs;

use App\Jobs\CaptureGlDailyBalanceSnapshotJob;
use App\Models\Company;
use App\Models\User;
use App\Services\Notifications\NotificationSocketService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Pure orchestrator — does zero heavy processing.
 * Builds a Bus::chain of EOD stage jobs and dispatches it.
 * Each stage runs in its own process with isolated memory.
 * The chain stops automatically if any stage fails, keeping
 * the business date un-advanced until all stages succeed.
 */
class EndOfDayJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;
    public int $tries   = 1;

    protected int $companyId;

    public function __construct(int $companyId)
    {
        $this->companyId = $companyId;
    }

    public function handle(): void
    {

        $company = Company::withoutGlobalScopes()->find($this->companyId);
        if (!$company) {
            Log::error("EndOfDayJob: company_id={$this->companyId} not found. Chain not dispatched.");
            return;
        }

        $businessDate = Carbon::parse($company->business_date);
        $isMonthEnd   = $businessDate->isSameDay($businessDate->copy()->endOfMonth());
        $startedAt    = now()->toDateTimeString();
        $eodQueue     = config('eod.queue', 'default');

        //dispatch ProcessSavingsAccrualsJob here
        // Bus::dispatch(new RunMonthlyDepreciationJob($this->companyId));
        // Bus::dispatch(new ProcessSavingsAccrualsJob($this->companyId));
        // dd('stopped');


        Log::info("EndOfDayJob: building EOD chain", [
            'company_id'   => $this->companyId,
            'company_name' => $company->company_name,
            'business_date' => $businessDate->toDateString(),
            'is_month_end' => $isMonthEnd,
            'queue'        => $eodQueue,
        ]);

        $tables = [
            'borrowers',
            'fixed_deposits',
            'interest_accruals',
            'interest_accruals_details',
            'journals',
            'schedules',
            'loans',
            'loan_account_transactions',
            'loan_applications',
            'notifications',
            'assets',
            'repayments',
            'savings',
            'savings_transactions',
            'treasury_bills',
            'migrations',
            'gl_balances'
        ];

        // ── Tail chain: runs AFTER all parallel loan chunks finish ───────────────
        // ProcessLoanEodJob dispatches these via Bus::batch()->then() once every
        // loan chunk has successfully committed its journals (Bug 4 fix).
        $tailChain = [
            // Loan repayments are booked by now: take the same money from the BaaS wallets.
            new SweepLoanCollectionsJob($this->companyId, $businessDate->toDateString()),
            new ProcessFixedDepositEODJob($this->companyId),
            new ProcessTargetSavingsEODJob($this->companyId),
            new ProcessPlacementEODJob($this->companyId),
            new ProcessTreasuryBillsEODJob($this->companyId),
            new ProcessBankTreasuryBillsEODJob($this->companyId),
        ];

        // Loan DPD snapshot — always runs; fixes live DPD and writes daily snapshot.
        // Must come before ProcessLoanProvisioningJob so the GL posting reads accurate values.
        $tailChain[] = new CaptureLoanDailySnapshotJob($businessDate->toDateString(), $this->companyId);

        // Month-end only stages — inserted after the loan snapshot
        if ($isMonthEnd) {
            $tailChain[] = new ProcessLoanProvisioningJob([], $this->companyId, $businessDate->toDateString());
            $tailChain[] = new RunMonthlyDepreciationJob($this->companyId);
            $tailChain[] = new PostSavingsInterestJob($this->companyId, $businessDate->toDateString());
            $tailChain[] = new ProcessCOTJob($this->companyId, $businessDate->toDateString());
            $tailChain[] = new ProcessMessagingBillingJob($this->companyId, $businessDate->format('Y-m'));
            Log::info("EndOfDayJob: month-end stages added for company_id={$this->companyId}");
        }

        // GL + savings snapshots and completion — always last
        $tailChain[] = new CaptureGlDailyBalanceSnapshotJob($businessDate->toDateString(), $this->companyId);
        $tailChain[] = new CaptureDailySavingsBalanceSnapshotJob($businessDate->toDateString(), $this->companyId);
        // $tailChain[] = new CaptureDailyCustomerBalanceSnapshotJob($businessDate->toDateString(), $this->companyId);
        // After every posting stage and the GL snapshot; in gate mode a failure stops the date advancing.
        $tailChain[] = new RunGlIntegrityCheckJob($this->companyId, $businessDate->toDateString());
        $tailChain[] = new EndOfDayCompletionJob($this->companyId, $businessDate->toDateString(), $startedAt);

        // ── Pre-loan chain (sequential) ─────────────────────────────────────────
        // ProcessLoanEodJob is last: it dispatches the parallel loan batch and
        // triggers $tailChain via the batch's ->then() callback when all chunks done.
        $chain = array_values(array_filter([
            config('eod.backup_before_run', true) ? new BackupFactoryResetJob($tables, $this->companyId) : null,
            new ProcessSavingsAccrualsJob($this->companyId),
            new ProcessLoanEodJob($this->companyId, $businessDate->toDateString(), $tailChain),
        ]));

        $companyId   = $this->companyId;
        $companyName = $company->company_name;

        Bus::chain($chain)
            ->onQueue($eodQueue)
            ->catch(function (\Throwable $e) use ($companyId, $companyName) {
                Log::error("EndOfDayJob: chain failed for {$companyName} (company_id={$companyId}) — business date NOT advanced.", [
                    'error' => $e->getMessage(),
                    'file'  => $e->getFile(),
                    'line'  => $e->getLine(),
                ]);

                $company = Company::withoutGlobalScopes()->find($companyId);
                $user    = $company && $company->user_id ? User::find($company->user_id) : null;

                // Socket popup — EOD failed
                if ($user) {
                    try {
                        app(NotificationSocketService::class)->emit(
                            'eod-completed',
                            [
                                'success'           => false,
                                'message'           => "EOD failed for {$companyName}: " . $e->getMessage(),
                                'new_business_date' => '',
                                'duration'          => '',
                                'user_id'           => $user->id,
                            ],
                            'admin-user-' . $user->id,
                        );
                    } catch (\Throwable $socketEx) {
                        Log::warning("EndOfDayJob: chain-fail socket notify failed", ['error' => $socketEx->getMessage()]);
                    }
                }

                // Email — EOD failed
                if ($user && $user->email) {
                    $subject = "EOD FAILED - {$companyName}";
                    $content = "<p>EOD chain failed for <strong>{$companyName}</strong>.</p>"
                        . "<p>Error: {$e->getMessage()}</p>"
                        . "<p>The business date has <strong>not</strong> been advanced. Please investigate and re-run EOD.</p>";
                    tribearcSendMail($subject, $content, $user->email);
                }
            })
            ->dispatch();

        Log::info("EndOfDayJob: chain dispatched", [
            'company_id'  => $companyId,
            'stage_count' => count($chain),
            'queue'       => $eodQueue,
        ]);

        // Notify user EOD has started — fires immediately after chain is dispatched
        $user = $company->user_id ? User::find($company->user_id) : null;
        if ($user) {
            try {
                app(NotificationSocketService::class)->emit(
                    'eod-started',
                    [
                        'started_at' => $startedAt,
                        'user_id'    => $user->id,
                    ],
                    'admin-user-' . $user->id,
                );
            } catch (\Throwable $e) {
                Log::warning("EndOfDayJob: eod-started socket notify failed", ['error' => $e->getMessage()]);
            }
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error("EndOfDayJob: orchestrator itself failed for company_id={$this->companyId}", [
            'error' => $e->getMessage(),
            'file'  => $e->getFile(),
            'line'  => $e->getLine(),
        ]);
    }
}

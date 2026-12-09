<?php

namespace App\Jobs;

use App\Services\DaysPastDueCalculator;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Runs at EOD after all loan accrual and repayment jobs have committed.
 *
 * For every open loan in the company it:
 *   1. Recalculates days_past_due, past_due_date, and provision_status
 *      using DaysPastDueCalculator (canonical schedule-date algorithm).
 *   2. Updates the live loans table so the values are accurate immediately.
 *   3. Writes one immutable row per loan into loan_daily_snapshots so that
 *      provisioning can be queried as-at any historical date.
 */
class CaptureLoanDailySnapshotJob implements ShouldQueue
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

        Log::info('CaptureLoanDailySnapshotJob: started', [
            'company_id'    => $this->companyId,
            'business_date' => $this->businessDate,
        ]);

        $asAt           = Carbon::parse($this->businessDate);
        $now            = now();
        $totalProcessed = 0;

        DB::table('loans')
            ->select([
                'id', 'company_id', 'branch_id', 'borrower_id',
                'loan_status_name', 'maturity_date',
                'total_outstanding_amount', 'total_outstanding_principal',
                'principal_balance', 'accrued_interest',
                'loan_arrears', 'past_due_principal', 'past_due_interest',
            ])
            ->where('company_id', $this->companyId)
            ->whereIn('loan_status_name', ['Open', 'Missed Repayment', 'Arrears', 'Due Loan', 'Past Maturity'])
            ->orderBy('id')
            ->chunkById(200, function ($loans) use ($asAt, $now, &$totalProcessed) {
                $loanIds = $loans->pluck('id')->all();

                // Load only this chunk's schedules — keeps memory flat regardless of total loan count
                $schedulesByLoan = DB::table('schedules')
                    ->select(['id', 'loan_id', 'repayment_date', 'status', 'due_amount'])
                    ->whereIn('loan_id', $loanIds)
                    ->get()
                    ->groupBy('loan_id');

                $loanUpdates  = [];
                $snapshotRows = [];

                foreach ($loans as $loan) {
                    $loanId    = $loan->id;
                    $schedules = $schedulesByLoan->get($loanId, collect());

                    $isFullyPaid = $schedules->isNotEmpty()
                        && $schedules->every(fn($s) => $s->status === 'completed');

                    $dpd = DaysPastDueCalculator::calculate($schedules, $asAt);

                    $newStatusName = DaysPastDueCalculator::loanStatusName(
                        $schedules,
                        $asAt,
                        $isFullyPaid,
                        $loan->maturity_date
                    );

                    $pastDueFlag = $dpd['days_past_due'] > 0;

                    $loanUpdates[] = [
                        'id'               => $loanId,
                        'days_past_due'    => $dpd['days_past_due'],
                        'past_due_date'    => $dpd['past_due_date'],
                        'provision_status' => $dpd['provision_status'],
                        'description'      => $dpd['provision_status'],
                        'past_due'         => $pastDueFlag,
                        'loan_status_name' => $newStatusName,
                        'updated_at'       => $now,
                    ];

                    $snapshotRows[] = [
                        'loan_id'               => $loanId,
                        'company_id'            => $loan->company_id,
                        'branch_id'             => $loan->branch_id,
                        'borrower_id'           => $loan->borrower_id,
                        'snapshot_date'         => $this->businessDate,
                        'days_past_due'         => $dpd['days_past_due'],
                        'past_due_date'         => $dpd['past_due_date'],
                        'provision_status'      => $dpd['provision_status'],
                        'loan_status_name'      => $newStatusName,
                        'past_due'              => $pastDueFlag,
                        'outstanding_balance'   => $loan->total_outstanding_amount   ?? 0,
                        'outstanding_principal' => $loan->total_outstanding_principal ?? 0,
                        'principal_balance'     => $loan->principal_balance           ?? 0,
                        'accrued_interest'      => $loan->accrued_interest            ?? 0,
                        'loan_arrears'          => $loan->loan_arrears                ?? 0,
                        'past_due_principal'    => $loan->past_due_principal          ?? 0,
                        'past_due_interest'     => $loan->past_due_interest           ?? 0,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ];
                }

                foreach ($loanUpdates as $row) {
                    DB::table('loans')->where('id', $row['id'])->update([
                        'days_past_due'    => $row['days_past_due'],
                        'past_due_date'    => $row['past_due_date'],
                        'provision_status' => $row['provision_status'],
                        'description'      => $row['description'],
                        'past_due'         => $row['past_due'],
                        'loan_status_name' => $row['loan_status_name'],
                        'updated_at'       => $row['updated_at'],
                    ]);
                }

                DB::table('loan_daily_snapshots')->upsert(
                    $snapshotRows,
                    ['loan_id', 'company_id', 'snapshot_date'],
                    [
                        'days_past_due', 'past_due_date', 'provision_status',
                        'loan_status_name', 'past_due',
                        'outstanding_balance', 'outstanding_principal',
                        'principal_balance', 'accrued_interest',
                        'loan_arrears', 'past_due_principal', 'past_due_interest',
                        'updated_at',
                    ]
                );

                $totalProcessed += count($loanUpdates);
            });

        Log::info('CaptureLoanDailySnapshotJob: completed', [
            'company_id'      => $this->companyId,
            'business_date'   => $this->businessDate,
            'loans_processed' => $totalProcessed,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('CaptureLoanDailySnapshotJob: failed', [
            'company_id'    => $this->companyId,
            'business_date' => $this->businessDate,
            'error'         => $e->getMessage(),
            'file'          => $e->getFile(),
            'line'          => $e->getLine(),
        ]);
    }
}

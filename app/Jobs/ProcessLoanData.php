<?php

namespace App\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProcessLoanData implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $loanIds;
    public $businessDate;
    public $companyId;

    public function __construct(array $loanIds, ?int $companyId = null)
    {
        $this->loanIds = $loanIds;
        $this->companyId = $companyId;
        if (empty($companyId)) {
            \Log::warning('ProcessLoanData: missing company_id, falling back to today for business date.');
        }
        $this->businessDate = business_date($companyId);
    }

    public function handle()
    {
        collect($this->loanIds)->chunk(500)->each(function ($chunkedIds) {
            $this->processLoanChunk($chunkedIds->toArray());
        });
    }

    private function processLoanChunk(array $loanIds): void
    {
        $schedulesData  = $this->getSchedulesData($loanIds);
        $repaymentsData = $this->getRepaymentsData($loanIds);
        $loanBaseData   = $this->getLoanBaseData($loanIds);

        $updates = [];

        foreach ($loanIds as $loanId) {
            $loanSchedules  = $schedulesData->get($loanId, collect());
            $loanRepayments = $repaymentsData->get($loanId, collect())->groupBy('schedule_id');
            $loanBase       = $loanBaseData[$loanId] ?? null;

            if (!$loanBase) continue;

            $updates[] = $this->calculateLoanFields($loanId, $loanSchedules, $loanRepayments, $loanBase);
        }

        $this->bulkUpdateLoans($updates);
    }

    // Returns Collection keyed by loan_id — each value is a Collection of schedule rows.
    private function getSchedulesData(array $loanIds): \Illuminate\Support\Collection
    {
        return DB::table('schedules')
            ->whereIn('loan_id', $loanIds)
            ->whereNull('deleted_at')
            ->select(['id', 'loan_id', 'repayment_date', 'status', 'due_amount'])
            ->get()
            ->groupBy('loan_id');
    }

    // Returns Collection keyed by loan_id — each value is a Collection of repayment rows.
    private function getRepaymentsData(array $loanIds): \Illuminate\Support\Collection
    {
        return DB::table('repayments')
            ->whereIn('loan_id', $loanIds)
            ->where('status', 'approved')
            ->select(['loan_id', 'schedule_id', 'total_amount_paid'])
            ->get()
            ->groupBy('loan_id');
    }

    // Returns plain array keyed by loan_id — each value is a stdClass.
    private function getLoanBaseData(array $loanIds): array
    {
        return DB::table('loans')
            ->whereIn('id', $loanIds)
            ->select([
                'id',
                'loan_account_number',
                'loan_amount',
                'borrower_id',
                'application_id',
                'past_due_principal',
                'past_due_interest',
                'repayment_cycle',
            ])
            ->get()
            ->keyBy('id')
            ->toArray();
    }

    /**
     * Mirrors LoanProvisioningReportService::computeForLoan() exactly.
     *
     * Source of truth for each field:
     *   - past_due / loan_arrears  → past_due_principal + past_due_interest on loans table
     *                                (owned by SavingsLedgerService, already net of payments)
     *   - days_past_due            → arrears ÷ instalment → anchor schedule → diffInDays
     *   - past_due_date            → anchor schedule's repayment_date
     *   - last_payment_amount      → sum of approved repayments against the anchor schedule
     *   - next_repayment_date      → earliest pending schedule with date >= businessDate
     */
    private function calculateLoanFields(
        int $loanId,
        \Illuminate\Support\Collection $loanSchedules,
        \Illuminate\Support\Collection $loanRepayments,
        object $loanBase
    ): array {
        $now = Carbon::parse($this->businessDate);

        $pastSchedules   = [];
        $nextPendingDate = null;

        foreach ($loanSchedules as $schedule) {
            $repDate = Carbon::parse($schedule->repayment_date);

            if ($repDate->lt($now)) {
                $pastSchedules[] = $schedule;
            }

            if ($schedule->status === 'pending' && $repDate->gte($now)) {
                if (!$nextPendingDate || $repDate->lt($nextPendingDate)) {
                    $nextPendingDate = $repDate;
                }
            }
        }

        // Newest-first — required for anchor index lookup
        usort($pastSchedules, fn($a, $b) => strcmp($b->repayment_date, $a->repayment_date));

        $loanArrears       = (float) ($loanBase->past_due_principal ?? 0)
                           + (float) ($loanBase->past_due_interest  ?? 0);
        $daysPastDue       = 0;
        $anchorDate        = null;
        $lastPaymentAmount = 0;

        if ($loanArrears > 0 && !empty($pastSchedules)) {
            $instalment = (float) ($loanSchedules
                ->sortBy('repayment_date')
                ->first(fn($s) => (float) $s->due_amount > 0)
                ?->due_amount ?? 0);

            if ($instalment > 0) {
                $missedCount = (int) ceil(round($loanArrears / $instalment, 2));
                $anchorIndex = min(max(0, $missedCount - 1), count($pastSchedules) - 1);
                $anchor      = $pastSchedules[$anchorIndex] ?? null;

                if ($anchor) {
                    $anchorDate        = $anchor->repayment_date;
                    $daysPastDue       = (int) Carbon::parse($anchorDate)->diffInDays($now, true);
                    $lastPaymentAmount = $loanRepayments->has($anchor->id)
                        ? (float) $loanRepayments[$anchor->id]->sum('total_amount_paid')
                        : 0;
                }
            }
        }

        // No arrears: anchor is simply the most recent past schedule
        if ($loanArrears <= 0 && !empty($pastSchedules)) {
            $latest            = $pastSchedules[0];
            $anchorDate        = $latest->repayment_date;
            $lastPaymentAmount = $loanRepayments->has($latest->id)
                ? (float) $loanRepayments[$latest->id]->sum('total_amount_paid')
                : 0;
        }

        return [
            'id'                  => $loanId,
            'loan_account_number' => $loanBase->loan_account_number,
            'application_id'      => $loanBase->application_id,
            'borrower_id'         => $loanBase->borrower_id,
            'loan_amount'         => $loanBase->loan_amount,
            'last_payment_amount' => round($lastPaymentAmount, 2),
            'next_repayment_date' => $nextPendingDate?->toDateString(),
            'past_due'            => round($loanArrears, 2),
            'loan_arrears'        => round($loanArrears, 2),
            'past_due_date'       => $anchorDate,
            'days_past_due'       => $daysPastDue,
            'updated_at'          => now()->toDateString(),
        ];
    }

    private function bulkUpdateLoans(array $updates): void
    {
        if (empty($updates)) return;

        DB::table('loans')->upsert(
            $updates,
            ['id'],
            [
                'last_payment_amount',
                'next_repayment_date',
                'past_due',
                'loan_arrears',
                'past_due_date',
                'days_past_due',
                'updated_at',
            ]
        );

        \Log::info('ProcessLoanData: updated ' . count($updates) . ' loans.');
    }
}

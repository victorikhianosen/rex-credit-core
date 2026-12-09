<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ScheduleAnomalyService
{
    private const EXCESS_TOLERANCE = 0.50;
    private const CHUNK_SIZE       = 500;

    /**
     * Scan all active loans and return anomalous ones where
     * SUM(schedules.loan_amount) > loans.loan_amount.
     *
     * The first $extraCount schedules (sorted ascending by repayment_date,
     * status-agnostic) are flagged for zeroing. The last schedule (collector)
     * is always protected.
     *
     * @return array  [
     *   'loan_id', 'loan_account_number', 'borrower_name',
     *   'loan_amount', 'schedule_sum', 'excess',
     *   'schedules_to_zero' => [['id','repayment_date','status','loan_amount'], ...]
     * ][]
     */
    public function detect(int $companyId): array
    {
        $results = [];

        DB::table('loans')
            ->where('loans.company_id', $companyId)
            ->join('borrowers', 'loans.borrower_id', '=', 'borrowers.id')
            ->select([
                DB::raw('loans.id as id'),
                'loans.loan_account_number',
                'loans.loan_amount',
                DB::raw("CONCAT(borrowers.first_name,' ',borrowers.last_name) as borrower_name"),
            ])
            ->orderBy('loans.id')
            ->chunkById(self::CHUNK_SIZE, function ($loanRows) use (&$results) {
                $loanIds = $loanRows->pluck('id')->all();

                // Load all non-deleted schedules for this chunk, all statuses
                $schedulesByLoan = DB::table('schedules')
                    ->whereIn('loan_id', $loanIds)
                    ->whereNull('deleted_at')
                    ->select(['id', 'loan_id', 'repayment_date', 'status',
                              'loan_amount', 'interest_repayment', 'due_amount'])
                    ->orderBy('repayment_date')
                    ->get()
                    ->groupBy('loan_id');

                foreach ($loanRows as $loan) {
                    $schedules = $schedulesByLoan->get($loan->id, collect());

                    if ($schedules->count() < 2) {
                        continue;
                    }

                    $scheduleSum = $schedules->sum(fn($s) => (float) $s->loan_amount);
                    $excess      = $scheduleSum - (float) $loan->loan_amount;

                    if ($excess <= self::EXCESS_TOLERANCE) {
                        continue;
                    }

                    // Standard installment: median of non-last, non-zero schedules
                    $allSorted     = $schedules->values(); // already sorted ascending
                    $nonLast       = $allSorted->slice(0, $allSorted->count() - 1);
                    $nonZeroAmts   = $nonLast
                        ->map(fn($s) => (float) $s->loan_amount)
                        ->filter(fn($a) => $a > 0)
                        ->sort()
                        ->values();

                    if ($nonZeroAmts->isEmpty()) {
                        continue;
                    }

                    $mid             = (int) floor($nonZeroAmts->count() / 2);
                    $standardAmt     = $nonZeroAmts->count() % 2 === 1
                        ? $nonZeroAmts[$mid]
                        : ($nonZeroAmts[$mid - 1] + $nonZeroAmts[$mid]) / 2;

                    if ($standardAmt <= 0) {
                        continue;
                    }

                    $extraCount = (int) round($excess / $standardAmt);
                    $extraCount = max(0, min($extraCount, $allSorted->count() - 1));

                    if ($extraCount === 0) {
                        continue;
                    }

                    // Take first $extraCount schedules from the top (status-agnostic)
                    $toZero = $allSorted->take($extraCount)->map(fn($s) => [
                        'id'             => $s->id,
                        'repayment_date' => $s->repayment_date,
                        'status'         => $s->status,
                        'loan_amount'    => (float) $s->loan_amount,
                    ])->values()->all();

                    $results[] = [
                        'loan_id'             => $loan->id,
                        'loan_account_number' => $loan->loan_account_number,
                        'borrower_name'       => $loan->borrower_name,
                        'loan_amount'         => (float) $loan->loan_amount,
                        'schedule_sum'        => round($scheduleSum, 2),
                        'excess'              => round($excess, 2),
                        'schedules_to_zero'   => $toZero,
                    ];
                }
            }, 'loans.id', 'id');

        return $results;
    }

    /**
     * Zero out the confirmed schedule IDs.
     * Returns the number of rows updated.
     */
    public function persist(array $scheduleIds): int
    {
        if (empty($scheduleIds)) {
            return 0;
        }

        return DB::table('schedules')
            ->whereIn('id', $scheduleIds)
            ->update([
                'loan_amount'        => 0,
                'interest_repayment' => 0,
                'due_amount'         => 0,
                'updated_at'         => now(),
            ]);
    }
}

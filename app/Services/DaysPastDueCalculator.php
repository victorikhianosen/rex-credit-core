<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Canonical days_past_due calculation.
 *
 * Algorithm:
 *   1. From the loan's schedules, find all that are PENDING and whose
 *      repayment_date is on or before the reference date.
 *   2. If none exist → loan is current: DPD = 0, past_due_date = null.
 *   3. Otherwise → anchor on the OLDEST such schedule's repayment_date.
 *      DPD = diffInDays(anchor, reference_date).
 *
 * This replaces the previous arrears-division proxy which broke on partial
 * payments and variable instalment amounts.
 */
class DaysPastDueCalculator
{
    /**
     * @param Collection $schedules  All schedules for ONE loan (pre-loaded by caller).
     *                               Each item must have: repayment_date, status.
     * @param Carbon     $asAt       Reference date (business date).
     *
     * @return array{
     *   days_past_due: int,
     *   past_due_date: string|null,
     *   provision_status: string,
     * }
     */
    /**
     * @param array<int> $completedIds  Schedule IDs to treat as completed regardless of their
     *                                   stored status. Passed as a pre-flipped lookup for O(1) checks.
     */
    public static function calculate(Collection $schedules, Carbon $asAt, array $completedIds = []): array
    {
        $completedLookup = !empty($completedIds) ? array_flip($completedIds) : [];
   
        $overdue = $schedules->filter(function ($schedule) use ($asAt, $completedLookup) {

            if (isset($completedLookup[$schedule->id])) {
                return false;
            }
            return $schedule->status === 'pending'
                && Carbon::parse($schedule->repayment_date)->lte($asAt) && $schedule->due_amount > 0;
        });


        if ($overdue->isEmpty()) {
            return [
                'days_past_due'   => 0,
                'past_due_date'   => null,
                'provision_status' => 'Performing',
            ];
        }

        $oldest      = $overdue->sortBy('repayment_date')->first();
        $anchorDate  = Carbon::parse($oldest->repayment_date);
        // +1 because the repayment date itself counts as Day 1 of past due.
        $daysPastDue = (int) $anchorDate->diffInDays($asAt, true) + 1;

        return [
            'days_past_due'   => $daysPastDue,
            'past_due_date'   => $anchorDate->toDateString(),
            'provision_status' => self::classify($daysPastDue),
        ];
    }

    public static function classify(int $days): string
    {
        return match (true) {
            $days === 0  => 'Performing',
            $days <= 30  => 'Pass & Watch',
            $days <= 60  => 'Sub Standard',
            $days <= 90  => 'Doubtful',
            default      => 'Lost',
        };
    }

    /**
     * Derive loan_status_name from schedule analysis.
     * Runs on pre-loaded schedules so no extra queries are made.
     */
    public static function loanStatusName(
        Collection $schedules,
        Carbon $asAt,
        bool $isFullyPaid,
        ?string $maturityDate
    ): string {
        if ($isFullyPaid) {
            return 'Fully Paid';
        }

        if ($maturityDate && Carbon::parse($maturityDate)->lt($asAt) && !$isFullyPaid) {
            return 'Past Maturity';
        }

        $hasMissed = $schedules->contains(function ($s) use ($asAt) {
            return $s->status === 'pending'
                && Carbon::parse($s->repayment_date)->lt($asAt);
        });

        $hasDueToday = $schedules->contains(function ($s) use ($asAt) {
            return $s->status === 'pending'
                && Carbon::parse($s->repayment_date)->isSameDay($asAt);
        });

        if ($hasMissed) {
            return 'Missed Repayment';
        }

        if ($hasDueToday) {
            return 'Due Loan';
        }

        return 'Open';
    }
}

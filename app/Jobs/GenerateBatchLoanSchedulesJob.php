<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GenerateBatchLoanSchedulesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    protected $loanIds;
    protected $companyId;
    protected $branchId;
    protected $userId;

    /**
     * Create a new job instance.
     */
    public function __construct(array $loanIds, int $companyId)
    {
        $this->loanIds   = $loanIds;
        $this->companyId = $companyId;
    }

    public function handle(): void
    {
        $companyId = $this->companyId;
        $branchId  = $this->branchId;
        $loanIds   = $this->loanIds;

        // Only reconnect when running standalone from the queue.
        // Skip if called via dispatchSync inside an existing transaction.
        if (DB::transactionLevel() === 0) {
            DB::reconnect();
        }

        Log::info("⚡ Starting GenerateBatchLoanSchedulesJob: company={$companyId}, count=" . count($loanIds));

        $today = business_date($companyId); // compute ONCE

        Loan::withoutGlobalScopes()
            ->whereIn('id', $loanIds)
            ->where('company_id', $companyId)
            ->chunk(200, function ($loans) use ($today, $companyId, $branchId) {

                $scheduleBuffer = [];
                $repaymentBuffer = [];
                $loanUpdates = [];
                $accrualUpdates = [];
                $detailInserts = [];

                foreach ($loans as $loan) {
                    try {

                        // Build input once
                        $loanData = [
                            'loan_principal_amount'  => $loan->loan_amount,
                            'loan_released_date'     => $loan->loan_release_date,
                            'loan_maturity_date'     => $loan->maturity_date,
                            'loan_interest_method'   => $loan->interest_method,
                            'loan_interest_type'     => $loan->interest_type,
                            'loan_interest'          => $loan->loan_interest_rate,
                            'loan_interest_period'   => $loan->loan_interest_period,
                            'loan_duration'          => $loan->loan_duration,
                            'loan_duration_period'   => $loan->loan_duration_period,
                            'loan_payment_scheme_id' => $loan->repayment_cycle,
                            'loan_num_of_repayments' => $loan->number_of_repayments,
                            'company_id'             => $loan->company_id,
                        ];

                        $result = getRepaymentSchedule($loanData);

                        if (empty($result['schedules'])) {
                            Log::warning("⚠ No repayment schedule generated for loan {$loan->id}");
                            continue;
                        }

                        // If loan.principal_balance differs from the sum of future schedule principal
                        // amounts by more than 10, adjust the last future schedule to cover the
                        // exact remainder. This handles migration loans where the outstanding balance
                        // does not divide evenly into equal installments.
                        // Interest on the adjusted schedule is scaled proportionally to principal.
                        $remainingIndexes = [];
                        foreach ($result['schedules'] as $idx => $schedule) {
                            if ($schedule['repayment_date'] > $today) {
                                $remainingIndexes[] = $idx;
                            }
                        }

                        //let's remove this for now and see its not messing with some loan schedules
                        // if (!empty($remainingIndexes)) {
                        //     $remainingPrincipalTotal = 0.0;
                        //     foreach ($remainingIndexes as $idx) {
                        //         $remainingPrincipalTotal += (float)($result['schedules'][$idx]['loan_amount'] ?? 0);
                        //     }

                        //     $principalBalance        = round((float) $loan->principal_balance, 2);
                        //     $remainingPrincipalTotal = round($remainingPrincipalTotal, 2);
                        //     $diff                    = abs($principalBalance - $remainingPrincipalTotal);

                        //     if ($diff > 10) {
                        //         $lastRemainingIdx     = end($remainingIndexes);
                        //         $baseMonthlyPrincipal = (float) ($result['schedules'][$lastRemainingIdx]['loan_amount'] ?? 0);
                        //         $baseMonthlyInterest  = (float) ($result['schedules'][$lastRemainingIdx]['interest_repayment'] ?? 0);

                        //         if ($baseMonthlyPrincipal > 0) {
                        //             // Exact principal for the last schedule = outstanding balance
                        //             // minus all other remaining installments
                        //             $sumOtherRemaining = 0.0;
                        //             foreach ($remainingIndexes as $idx) {
                        //                 if ($idx !== $lastRemainingIdx) {
                        //                     $sumOtherRemaining += (float) ($result['schedules'][$idx]['loan_amount'] ?? 0);
                        //                 }
                        //             }

                        //             $exactLastPrincipal = round($principalBalance - $sumOtherRemaining, 2);
                        //             $interestFactor     = $exactLastPrincipal / $baseMonthlyPrincipal;
                        //             $exactLastInterest  = round($baseMonthlyInterest * $interestFactor, 2);

                        //             $result['schedules'][$lastRemainingIdx]['loan_amount']        = $exactLastPrincipal;
                        //             $result['schedules'][$lastRemainingIdx]['interest_repayment'] = $exactLastInterest;
                        //             $result['schedules'][$lastRemainingIdx]['due_amount']         = round($exactLastPrincipal + $exactLastInterest, 2);
                        //         }
                        //     }
                        // }



                        // Normalize to Y-m-d once — past_due_date is stored as DATETIME so it carries
                        // a time component ('2025-12-02 00:00:00'). Comparing a plain date string
                        // against it with < would make equal dates evaluate as less-than (shorter
                        // string is lexicographically less), incorrectly marking them as completed.
                        $pastDueDateStr = substr((string) $loan->past_due_date, 0, 10);

                        // Find last repayment date that has passed
                        $lastPastSchedule = null;

                        // Insert all schedules as 'pending'. Status is corrected afterwards
                        // by LoanProvisioningReportService (called from mergeBatchSchedules
                        // in ProcessBulkLoansJob, or from EOD for regular loans).
                        foreach ($result['schedules'] as $schedule) {
                            if ($schedule['repayment_date'] <= $today) {
                                $lastPastSchedule = $schedule;
                            }

                            $scheduleBuffer[] = [
                                'loan_id'            => $loan->id,
                                'installment'        => $schedule['installment'],
                                'repayment_date'     => $schedule['repayment_date'],
                                'due_amount'         => $schedule['due_amount'],
                                'principal_balance'  => $schedule['principal_balance'],
                                'interest_repayment' => $schedule['interest_repayment'],
                                'loan_amount'        => $schedule['loan_amount'],
                                'branch_id'          => $branchId ?? $loan->branch_id,
                                'company_id'         => $companyId,
                                'status'             => 'pending',
                                'created_at'         => now(),
                                'updated_at'         => now(),
                            ];
                        }

                        // Calculate accrued interest from last past schedule to today
                        $accruedInterest = !empty($loan->accrued_interest) ? $loan->accrued_interest : 0;
                        if ($lastPastSchedule) {
                            $daysSinceLastDue = (int) Carbon::parse($lastPastSchedule['repayment_date'])->diffInDays($today, true);
                            $dailyAccrual = $lastPastSchedule['interest_repayment'] / 30; // daily interest
                            $accruedInterest = $dailyAccrual * $daysSinceLastDue;

                            $startDate = $lastPastSchedule['repayment_date'];
                            $annualRatePercent = $dailyAccrual * 365;
                            $dailyInterest = $dailyAccrual;
                            $newTotalAccrued = $accruedInterest;
                            $newNoOfDays = $daysSinceLastDue;

                            // Collect bulk update for accrual summary
                            $accrualUpdates[] = [
                                'link_id' => $loan->id,
                                'link_type' => 'loan',
                                'borrower_id' => $loan->borrower_id,
                                'start_date' => $startDate,
                                'interest_per_annum' => $annualRatePercent,
                                'interest_per_day' => $dailyInterest,
                                'daily_accrued_interest' => $newTotalAccrued,
                                'company_id' => $loan->company_id,
                                'branch_id' => $loan->branch_id,
                                'no_of_days' => $newNoOfDays,
                                'last_accrual_date' => $today,
                                'status' => 'processed',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];


                            // Collect bulk insert for details
                            $detailInserts[] = [
                                'link_id' => $loan->id,
                                'link_type' => 'loan',
                                'borrower_id' => $loan->borrower_id,
                                'balance' => $loan->loan_amount,
                                'daily_accrued_interest' => $dailyInterest,
                                'total_accrued_interest' => $newTotalAccrued,
                                'interest_rate_per_annum' => $annualRatePercent,
                                'no_of_days' => $newNoOfDays,
                                'accrual_date' => $today,
                                'month' => substr($today, 0, 7),
                                'company_id' => $loan->company_id,
                                'branch_id' => $loan->branch_id,
                                'status' => 'posted',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }

                        $lastSchedule = end($result['schedules']);
                        $loanUpdates[] = [
                            'id'            => $loan->id,
                            'maturity_date' => $lastSchedule['repayment_date'],
                            'accrued_interest' => $accruedInterest,
                            'updated_at'    => now(),
                        ];

                        // Flush at 200 rows to stay within cloud max_allowed_packet
                        if (count($scheduleBuffer) >= 200) {
                            DB::table('schedules')->insert($scheduleBuffer);
                            $scheduleBuffer = [];
                        }
                        // if (count($repaymentBuffer) >= 5000) {
                        //     DB::table('repayments')->insert($repaymentBuffer);
                        //     $repaymentBuffer = [];
                        // }
                    } catch (\Throwable $e) {
                        Log::error("❌ Error processing loan {$loan->id}: " . $e->getMessage());
                    }
                }

                // Final bulk inserts
                if ($scheduleBuffer) {
                    DB::table('schedules')->insert($scheduleBuffer);
                }
                // if ($repaymentBuffer) {
                //     DB::table('repayments')->insert($repaymentBuffer);
                // }

                // Bulk update loan maturity dates
                if (!empty($loanUpdates)) {
                    $chunks = array_chunk($loanUpdates, 1000);
                    foreach ($chunks as $chunk) {
                        foreach ($chunk as $update) {
                            Loan::withoutGlobalScopes()->where('id', $update['id'])->update([
                                'maturity_date' => $update['maturity_date'],
                                'updated_at'    => $update['updated_at'],
                                'accrued_interest' => $update['accrued_interest']
                            ]);
                        }
                    }
                }

                if (!empty($accrualUpdates)) {
                    foreach (array_chunk($accrualUpdates, 200) as $chunk) {
                        DB::table('interest_accruals')->upsert(
                            $chunk,
                            ['link_id', 'link_type'],
                            [
                                'borrower_id',
                                'start_date',
                                'interest_per_annum',
                                'interest_per_day',
                                'daily_accrued_interest',
                                'company_id',
                                'branch_id',
                                'no_of_days',
                                'last_accrual_date',
                                'status',
                                'updated_at'
                            ]
                        );
                    }
                }

                if (!empty($detailInserts)) {
                    foreach (array_chunk($detailInserts, 200) as $chunk) {
                        DB::table('interest_accruals_details')->insertOrIgnore($chunk);
                    }
                }
            });

        Log::info("✅ Completed GenerateBatchLoanSchedulesJob for company_id={$companyId}");
    }
}

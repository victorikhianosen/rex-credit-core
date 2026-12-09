<?php

namespace App\Jobs;

use App\Models\Loan;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\AccountGlMapping;
use App\Services\ChartOfAccountService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;


class ProcessLoanAccrualJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    protected array $loanIds;
    protected int $companyId;

    public function __construct(array $loanIds, int $companyId)
    {
        $this->loanIds = $loanIds;
        $this->companyId = $companyId;
    }

    public function handle(): void
    {
        DB::disableQueryLog();

        $today = business_date($this->companyId) ?? Carbon::today()->toDateString();
        $now = Carbon::parse($today)->startOfDay();

        // Load all loans in one query
        $loans = Loan::withoutGlobalScopes()
            ->select([
                'id',
                'loan_account_number',
                'borrower_id',
                'company_id',
                'branch_id',
                'loan_amount',
                'principal_balance',
                'past_due_principal',
                'past_due_interest',
                'accrued_interest',
                'loan_interest_rate',
                'loan_interest_period',
                'interest_start_date',
                'repayment_cycle',
                'loan_product_id',
                'interest_method',
                'balloon_repayment_amount',
                'total_outstanding_amount',
                'total_outstanding_principal',
                'loan_release_date',
                'loan_arrears'
            ])
            ->with([
                'loanProduct:id,loan_product_name',
                'borrower:id,first_name,last_name',
            ])
            ->whereIn('id', $this->loanIds)
            ->where('company_id', $this->companyId)
            ->get();

        if ($loans->isEmpty()) return;

        // Prefetch all accruals for this chunk in one query (unique per link_id + link_type)
        $existingAccruals = InterestAccrual::withoutGlobalScopes()
            ->select(['link_id', 'daily_accrued_interest', 'no_of_days', 'start_date', 'last_accrual_date'])
            ->whereIn('link_id', $this->loanIds)
            ->where('link_type', 'loan')
            ->get()
            ->keyBy('link_id');

        $accrualUpdates = [];
        $detailInserts = [];
        $journalRows = [];
        $loanUpdates = [];

        foreach ($loans as $loan) {
            try {
                // Skip if not yet in interest period
                if ($loan->interest_start_date) {
                    try {
                        $interestStart = Carbon::createFromFormat(
                            'd-M-y',
                            $loan->interest_start_date
                        )->startOfDay();
                    } catch (\Throwable $e) {
                        $interestStart = Carbon::parse($loan->interest_start_date)->startOfDay();
                    }
                    if ($now->lt($interestStart)) {
                        continue;
                    }
                }

                // Principal used for accrual
                $principal = floatval($loan->loan_amount);
                if ($principal <= 0) continue;

                $previousAccrual = $existingAccruals->get($loan->id);

                if ($previousAccrual && Carbon::parse($previousAccrual->last_accrual_date)->isSameDay($today)) {
                    continue; // already accrued today
                }

                // Rate normalization
                if (null == $loan->daily_interest_rate || $loan->daily_interest_rate <= 0) {
                    $rawRate = floatval($loan->loan_interest_rate ?? 0.0);
                    if ($rawRate <= 0) continue;

                    $period = strtolower(trim($loan->loan_interest_period ?? 'year'));
                    $annualRatePercent = match ($period) {
                        'day', 'daily' => $rawRate * 365,
                        'week', 'weekly' => $rawRate * 52,
                        'month', 'monthly' => $rawRate * 12,
                        default => $rawRate
                    };

                    if ($period == 'day' || $period == 'daily') {
                        $dailyInterest = round(($principal * ($rawRate / 100)), 6);
                    } elseif ($period == 'week' || $period == 'weekly') {
                        $dailyInterest = round(($principal * ($rawRate / 100)) / 7, 6);
                    } elseif ($period == 'month' || $period == 'monthly') {
                        $dailyInterest = round(($principal * ($rawRate / 100)) / 30, 6);
                    } elseif ($period == 'year' || $period == 'annual' || $period == 'annum') {
                        $dailyInterest = round(($principal * ($annualRatePercent / 100)) / 365, 6);
                    }
                } else {
                    $dailyInterest = $loan->daily_interest_rate;
                }

                if ($dailyInterest <= 0) continue;


                // 
                // dd($period, $annualRatePercent, $principal, $dailyInterest);
                if (!empty($previousAccrual) && $previousAccrual->no_of_days < 30) {

                    $prevTotal = $previousAccrual?->daily_accrued_interest ?? 0.0;
                    $prevDays = $previousAccrual?->no_of_days ?? 0;
                    $startDate = $previousAccrual?->start_date ?? $today;
               
                } elseif (empty($previousAccrual) && !empty($loan->accrued_interest)) {

                    $prevTotal =  $loan->accrued_interest;
                    $prevDays = ($loan->accrued_interest / $dailyInterest)-1;
                    $startDate = $loan->interest_start_date ?: ($loan->loan_release_date ?: $today);

                } else {

                    $prevTotal =  0;
                    $prevDays = 0;
                    $startDate = $today;
                }
                if (empty($startDate)) {
                    if (empty($loan->loan_release_date)) {
                        Log::warning('ProcessLoanAccrualJob: loan_release_date missing', [
                            'loan_id' => $loan->id,
                            'loan_account_number' => $loan->loan_account_number,
                            'company_id' => $loan->company_id,
                            'branch_id' => $loan->branch_id,
                        ]);
                    }
                    $startDate = $loan->interest_start_date ?: ($loan->loan_release_date ?: $today);
                   
                }
                
                $startDate = Carbon::parse($startDate)->format('Y-m-d');

                $newTotalAccrued = $prevTotal + $dailyInterest;
                $newNoOfDays = $prevDays + 1;
                $newballoon = $loan->principal_balance + $newTotalAccrued;
                // dd($newTotalAccrued);

                $loanUpdates[] = [
                    'id' => $loan->id,
                    'accrued_interest' => $newTotalAccrued,
                    'loan_account_number' => $loan->loan_account_number,
                    "application_id" => $loan->application_id ?? $loan->loan_account_number,
                    "borrower_id" => $loan->borrower_id,
                    "branch_id" => $loan->branch_id,
                    "loan_amount" => $loan->loan_amount,
                    "past_due_principal" => $loan->past_due_principal,
                    "past_due_interest" => $loan->past_due_interest,
                    "total_outstanding_principal" => $loan->total_outstanding_principal,
                    "loan_arrears" => $loan->loan_arrears ?? 0,
                    "total_outstanding_amount" => (float)$loan->total_outstanding_principal +  (float)$loan->past_due_interest + (float)$newTotalAccrued,
                    "last_payment_amount" => $loan->last_payment_amount ?? 0.0,
                    "loan_interest_period" => $loan->loan_interest_period,
                    "loan_duration_period" => $loan->loan_duration_period ?? 'Months',
                    "company_id"    => $loan->company_id,
                    'balloon_repayment_amount' => $newballoon,
                    'days_to_maturity' => DB::raw("DATEDIFF(maturity_date, '{$now->format('Y-m-d')}')"),
                    'days_past_maturity' => DB::raw("DATEDIFF(NOW(), maturity_date)"),
                ];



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

                // Journal entry rows
                $LoanGlMapping = Cache::remember("loan_gl_map:{$loan->loan_product_id}:{$loan->company_id}", 120, function () use ($loan) {
                    return AccountGlMapping::withoutGlobalScopes()
                        ->where('product_id', $loan->loan_product_id)
                        ->where('product_type', 'loan')
                        ->where('company_id', $loan->company_id)
                        ->first();
                });

                if ($LoanGlMapping) {
                    $narration = "Daily Interest Accrual for Loan #{$loan->loan_account_number} / {$loan->borrower->first_name} {$loan->borrower->last_name}";
                    $journalRows[] = [
                        'coa_id' => $LoanGlMapping->interest_receivable_gl,
                        'debit_amount' => $dailyInterest,
                        'credit_amount' => 0,
                        'narration' => $narration,
                        'journal_date' => $today,
                        'description' => 'InterestAccrual - Debit Interest Receivable' . $narration,
                        'link_id' => $loan->id,
                        'link_type' => 'loan',
                        'type' => 'debit',
                        'company_id' => $loan->company_id,
                        'branch_id' => $loan->branch_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'status' => 'approved'
                    ];

                    $journalRows[] = [
                        'coa_id' => $LoanGlMapping->interest_income_gl,
                        'credit_amount' => $dailyInterest,
                        'debit_amount' => 0,
                        'narration' => $narration,
                        'journal_date' => $today,
                        'description' => 'InterestAccrual - Credit Interest Income' . $narration,
                        'link_id' => $loan->id,
                        'link_type' => 'loan',
                        'type' => 'credit',
                        'company_id' => $loan->company_id,
                        'branch_id' => $loan->branch_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'status' => 'approved'
                    ];
                }
            } catch (\Throwable $e) {
                Log::error("ProcessLoanAccrualJob loan_id={$loan->id} failed: {$e->getMessage()}");
            }
        }

        // === Bulk Operations ===
        DB::transaction(function () use ($accrualUpdates, $detailInserts, $loanUpdates) {
            // Upsert accruals
            if (!empty($accrualUpdates)) {
                DB::table('interest_accruals')->upsert(
                    $accrualUpdates,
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


           
            if (!empty($loanUpdates)) {
                // dd($loanUpdates);
                // Bulk update loans upsert
                DB::table('loans')->upsert(
                    $loanUpdates,
                    ['id'], // unique key
                    [
                        'accrued_interest',
                        'total_outstanding_principal',
                        'total_outstanding_amount',
                        'last_payment_amount',
                        'loan_interest_period',
                        'loan_duration_period',
                        'loan_amount',
                        'past_due_principal',
                        'past_due_interest',
                        'branch_id',
                        'company_id',
                        'application_id',
                        'borrower_id',
                        'balloon_repayment_amount',
                        'updated_at'
                    ]
                );
            }

            // Insert details
            if (!empty($detailInserts)) {
                DB::table('interest_accruals_details')->insertOrIgnore($detailInserts);
            }
        });

        // dd($journalRows);
        if (!empty($journalRows)) {
            PostJournalEntriesJob::dispatchSync($journalRows, true, (int) $this->companyId, (string) $today, 'LOAN');
        }

        Log::info("ProcessLoanAccrualJob: processed " . count($this->loanIds) . " loans in one batch");
    }
}


// class ProcessLoanAccrualJob implements ShouldQueue
// {
//     use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

//     public int $loanId;
//     public int $tries = 3;
//     public int $timeout = 120;

//     public function __construct(int $loanId)
//     {
//         $this->loanId = $loanId;
//     }

//     // public function handle(): void
//     {
//         // reduce memory footprint
//         if (method_exists(DB::class, 'disableQueryLog')) {
//             DB::disableQueryLog();
//         }


//         $now = Carbon::now();
//         $today = $now->toDateString();

//         // Load loan with minimal relations used for narration / checks
//         $loan = Loan::select([
//             'id',
//             'loan_account_number',
//             'borrower_id',
//             'company_id',
//             'branch_id',
//             'loan_amount',
//             'principal_balance',
//             'past_due_principal',
//             'past_due_interest',
//             'accrued_interest',
//             'loan_interest_rate',
//             'loan_interest_period',
//             'interest_start_date',
//             'repayment_cycle',
//             'loan_product_id',
//             'interest_method'
//         ])
//             ->with(['borrower:id,first_name,last_name', 'loanProduct:id,loan_product_name'])
//             ->where('id', $this->loanId)
//             ->first();

//         if (!$loan) {
//             Log::warning("ProcessLoanAccrualJob: Loan not found (id={$this->loanId})");
//             return;
//         }

//         // Skip if interest hasn't started yet
//         if (!empty($loan->interest_start_date) && $now->lt(Carbon::parse($loan->interest_start_date))) {
//             Log::info("ProcessLoanAccrualJob: interest not started for loan {$loan->id}");
//             return;
//         }

//         // compute principal used for accrual
//         $principal = $this->getPrincipalForAccrual($loan);
//         // dd($principal, $loan->loan_amount);
//         if ($principal <= 0) {
//             // Log::debug("ProcessLoanAccrualJob: principal <= 0 for loan {$loan->id}, skipping");
//             return;
//         }

//         // fetch previous accrual once (we'll use it to decide whether we already ran today)
//         $previousAccrual = InterestAccrual::select(['daily_accrued_interest', 'no_of_days', 'start_date', 'last_accrual_date'])
//             ->where('link_id', $loan->id)
//             ->where('link_type', 'loan')
//             ->latest('last_accrual_date')
//             ->first();

//         // skip if already accrued today
//         if ($previousAccrual && Carbon::parse($previousAccrual->last_accrual_date)->toDateString() === $today) {
//             Log::debug("ProcessLoanAccrualJob: already accrued today for loan {$loan->id}");
//             return;
//         }

//         // interest rate and period handling
//         $rawRate = (float) ($loan->loan_interest_rate ?? 0.0);
//         $period = strtolower(trim($loan->loan_interest_period ?? 'year')); // day/week/month/year

//         if ($rawRate <= 0) {
//             Log::debug("ProcessLoanAccrualJob: zero interest rate for loan {$loan->id}");
//             return;
//         }

//         // Convert provided rate to annual percent
//         switch ($period) {
//             case 'day':
//             case 'daily':
//                 // assume provided is daily percent (e.g. 0.05 => 0.05% per day) -> annualize
//                 $annualRatePercent = $rawRate * 365;
//                 break;
//             case 'week':
//             case 'weekly':
//                 $annualRatePercent = $rawRate * 52;
//                 break;
//             case 'month':
//             case 'monthly':
//                 $annualRatePercent = $rawRate * 12;
//                 break;
//             default:
//                 // assume 'year' or unknown -> treat as annual
//                 $annualRatePercent = $rawRate;
//                 break;
//         }

//         // compute daily interest (annual / 365)
//         $dailyInterest = ($principal * ($annualRatePercent / 100.0)) / 365.0;
//         $dailyInterest = round($dailyInterest, 6); // business precision

//         if ($dailyInterest <= 0) {
//             Log::debug("ProcessLoanAccrualJob: computed zero daily interest for loan {$loan->id}");
//             return;
//         }

//         // small transaction: upsert accrual summary + insert detail + update loan totals
//         try {
//             DB::transaction(function () use ($loan, $previousAccrual, $dailyInterest, $annualRatePercent, $today, $principal) {

//                 $previousTotal = $previousAccrual ? floatval($previousAccrual->daily_accrued_interest) : 0.0;
//                 $previousDays = $previousAccrual ? intval($previousAccrual->no_of_days) : 0;

//                 $newTotalAccrued = $previousTotal + $dailyInterest;
//                 $newNoOfDays = $previousDays + 1;
//                 $startDate = $previousAccrual ? $previousAccrual->start_date : $today;

//                 // upsert the master accrual row
//                 InterestAccrual::updateOrCreate(
//                     ['link_id' => $loan->id, 'link_type' => 'loan'],
//                     [
//                         'borrower_id' => $loan->borrower_id,
//                         'start_date' => $startDate,
//                         'interest_per_annum' => $annualRatePercent,
//                         'interest_per_day' => $dailyInterest,
//                         'daily_accrued_interest' => $newTotalAccrued,
//                         'company_id' => $loan->company_id,
//                         'branch_id' => $loan->branch_id,
//                         'no_of_days' => $newNoOfDays,
//                         'last_accrual_date' => $today,
//                         'status' => 'processed',
//                     ]
//                 );

//                 // insert detail - use insertIgnore pattern if concurrency possible; here single create is fine since we checked earlier
//                 InterestAccrualDetails::create([
//                     'link_id' => $loan->id,
//                     'link_type' => 'loan',
//                     'borrower_id' => $loan->borrower_id,
//                     'balance' => $principal,
//                     'daily_accrued_interest' => $dailyInterest,
//                     'total_accrued_interest' => $newTotalAccrued,
//                     'interest_rate_per_annum' => $annualRatePercent,
//                     'no_of_days' => $newNoOfDays,
//                     'accrual_date' => $today,
//                     'month' => substr($today, 0, 7),
//                     'company_id' => $loan->company_id,
//                     'branch_id' => $loan->branch_id,
//                     'status' => 'posted',
//                 ]);

//                 // reload loan row for update and update summary fields
//                 $loanFresh = Loan::where('id', $loan->id)->lockForUpdate()->first();

//                 $loanFresh->accrued_interest = (floatval($loanFresh->accrued_interest ?? 0) + $dailyInterest);

//                 $principalBalance = floatval($loanFresh->principal_balance ?? $loanFresh->loan_amount ?? 0);
//                 $pastDuePrincipal = floatval($loanFresh->past_due_principal ?? 0);
//                 $pastDueInterest = floatval($loanFresh->past_due_interest ?? 0);

//                 $loanFresh->total_outstanding_principal = $principalBalance + $pastDuePrincipal;
//                 $loanFresh->loan_arrears = $loanFresh->total_outstanding_principal
//                     + $pastDueInterest
//                     + $loanFresh->accrued_interest;

//                 $loanFresh->total_outstanding_amount = $loanFresh->loan_arrears;

//                 $loanFresh->save();
//             }, 3); // small retry attempts on deadlock
//         } catch (\Throwable $ex) {
//             Log::error("ProcessLoanAccrualJob: DB transaction failed for loan {$loan->id}: " . $ex->getMessage());
//             return;
//         }

//         // Prepare and dispatch a journal row to the journal queue (deferred)
//         try {
//             // Try short-cached mapping lookup (cache per mapping id for 60s)
//             $cacheKey = "loan_gl_mapping:{$loan->loan_product_id}";
//             $LoanGlMapping = Cache::remember($cacheKey, 60, function () use ($loan) {
//                 return AccountGlMapping::where('product_id', $loan->loan_product_id)
//                     ->where('product_type', 'loan')
//                     ->first();
//             });

//             if ($LoanGlMapping) {
//                 $narration = "Daily Interest Accrual for Loan #{$loan->loan_account_number}";

//                 $journalRow[] = [
//                     'debit_amount' => $dailyInterest,
//                     'coa_id' => $LoanGlMapping->interest_receivable_gl ?? $LoanGlMapping->control_gl,'narration' => $narration,
//                     'journal_date' => $today,
//                     'description' => 'InterestAccrual',
//                     'link_id' => $loan->id,
//                     'link_type' => 'loan',
//                     'company_id' => $loan->company_id,
//                     'branch_id' => $loan->branch_id,
//                     'created_at' => now(),
//                     'updated_at' => now(),
//                     'status'=>'approved'
//                 ];

//                 $journalRow[] = [
//                     'credit_amount' => $dailyInterest,
//                     'coa_id' => $LoanGlMapping->interest_income_gl ?? $LoanGlMapping->income_gl ?? $LoanGlMapping->control_gl,
//                     'narration' => $narration,
//                     'journal_date' => $today,
//                     'description' => 'InterestAccrual',
//                     'link_id' => $loan->id,
//                     'link_type' => 'loan',
//                     'company_id' => $loan->company_id,
//                     'branch_id' => $loan->branch_id,
//                     'created_at' => now(),
//                     'updated_at' => now(),
//                     'status' => 'approved'
//                 ];

//                 // Dispatch job to insert journal rows in bulk (PostJournalEntriesJob)
//                 PostJournalEntriesJob::dispatch($journalRow)->onQueue('journals');
//             } else {
//                 Log::warning("ProcessLoanAccrualJob: No GL mapping found for loan_product_id={$loan->loan_product_id} (loan {$loan->id})");
//             }
//         } catch (\Throwable $e) {
//             // do not rollback accruals for journal failures; log and proceed
//             Log::error("ProcessLoanAccrualJob: failed to enqueue journal for loan {$loan->id}: {$e->getMessage()}");
//         }

//         Log::info("ProcessLoanAccrualJob: Accrued " . number_format($dailyInterest, 6) . " for loan {$loan->id}");
//     }


//     /**
//      * Minimal principal calculation for accruals.
//      * Adapt this to your business logic — e.g., principal_balance vs outstanding principal.
//      */
//     protected function getPrincipalForAccrual($loan): float
//     {
//         // Prefer principal_balance if present
//         $principal = $loan->interest_method=='flat_rate' ?  floatval($loan->loan_amount) : $loan->principal_balance;
//         // dd($principal, $loan);
//         // Subtract any principal already paid or negative values
//         if ($principal <= 0) {
//             return 0.0;
//         }

//         return $principal;
//     }
// }

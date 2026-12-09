<?php

namespace App\Jobs;

use App\Services\SavingsLedgerService;
use App\Models\Savings;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\AccountGlMapping;
use App\Models\SavingsTransaction;
use App\Models\SavingsProduct;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PostSavingsInterestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    protected $companyId;
    protected $businessDate;

    public function __construct($companyId, $businessDate = null)
    {
        $this->companyId = $companyId;
        $this->businessDate = $businessDate ?? now();
    }

    public function handle()
    {
        DB::reconnect();
        Log::info("PostSavingsInterestJob: started", ["company_id" => $this->companyId, "business_date" => $this->businessDate]);
        $businessDate = Carbon::parse($this->businessDate);
        $targetMonthStart = $businessDate->copy()->startOfMonth();
        $targetMonthEnd   = $businessDate->copy()->endOfMonth();
        $targetMonthKey   = $targetMonthStart->format('Y-m');
        $maxMonthlyCustomerWithdrawals = (int) config('eod.savings_interest.max_monthly_customer_withdrawals', 3);
        $maxMonthlyCustomerWithdrawals = max(0, $maxMonthlyCustomerWithdrawals);

        // Only run on the last day of the month
        if (!$businessDate->isSameDay($targetMonthEnd)) {
            Log::info("PostSavingsInterestJob: skipped — not end of month (business_date={$businessDate->toDateString()})");
            return;
        }

        $chunkSize = 500; //  adjust as needed for memory limits

        // Prefetch all GL mappings for savings products
        $glMappings = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('company_id', $this->companyId)
            ->get()
            ->keyBy('product_id');
        $savingsProducts = SavingsProduct::withoutGlobalScopes()
            ->where('company_id', $this->companyId)
            ->get(['id', 'withholding_tax_rate', 'max_withdrawal_count', 'interest_rate_per_annum'])
            ->keyBy('id');

        Log::info("EOD Savings interest posting started for company_id={$this->companyId}", [
            'target_month' => $targetMonthKey,
            'max_monthly_customer_withdrawals' => $maxMonthlyCustomerWithdrawals,
        ]);

        // Process all active savings accounts for this company
        Savings::withoutGlobalScopes()
            ->where('status', 'Active')
            ->where('company_id', $this->companyId)
            ->orderBy('id')
            ->chunkById($chunkSize, function ($accounts) use ($glMappings, $savingsProducts, $targetMonthStart, $targetMonthEnd, $targetMonthKey, $maxMonthlyCustomerWithdrawals) {
                DB::reconnect();

                // dd($accounts);

                $savingsEvents = [];
                $journalRows = [];
                $accrualIdsToUpdate = [];
                $now = business_date($this->companyId) ?? Carbon::today()->toDateString();
                $batchRef = uniqid('SAV-INT-');
                $savingsIds = $accounts->pluck('id')->all();

                // Bulk-fetch daily detail rows for this month — one row per account per day.
                // Using interest_accruals_details (not the summary interest_accruals) so we sum
                // only this month's entries, not the running cumulative total.
                $accrualsByAccount = InterestAccrualDetails::withoutGlobalScopes()
                    ->where('link_type', 'savings')
                    ->where('status', 'pending')
                    ->whereIn('link_id', $savingsIds)
                    ->where('month', $targetMonthKey)
                    ->get()
                    ->groupBy('link_id');

                // Count customer-initiated debits in bulk to avoid N+1 queries.
                $customerDebitCounts = SavingsTransaction::query()
                    ->withoutGlobalScopes()
                    ->selectRaw('savings_id, COUNT(*) as tx_count')
                    ->where('company_id', $this->companyId)
                    ->whereIn('savings_id', $savingsIds)
                    ->where('transaction_type', 'debit')
                    ->whereBetween('transaction_date', [
                        $targetMonthStart->toDateString(),
                        $targetMonthEnd->toDateString(),
                    ])
                    // exclude known system-generated debit patterns
                    ->where(function ($query) {
                        $query->whereNull('reference')
                            ->orWhere(function ($q) {
                                $q->where('reference', 'not like', 'FD-EOD-%')
                                    ->where('reference', 'not like', 'SAV-INT-%')
                                    ->where('reference', 'not like', 'REV-%');
                            });
                    })
                    ->where(function ($query) {
                        $query->whereNull('transaction_description')
                            ->orWhere(function ($q) {
                                $q->where('transaction_description', 'not like', '%Interest Posting%')
                                    ->where('transaction_description', 'not like', '%WHT%')
                                    ->where('transaction_description', 'not like', '%Overdraft Debit%')
                                    ->where('transaction_description', 'not like', '%Loan Repayment%')
                                    ->where('transaction_description', 'not like', '%Monthly FD Interest%');
                            });
                    })
                    ->groupBy('savings_id')
                    ->pluck('tx_count', 'savings_id');

                foreach ($accounts as $savings) {
                    $gl = $glMappings->get($savings->savings_product_id);
                    if (!$gl) continue;

                    $product = $savingsProducts->get($savings->savings_product_id);
                    $effectiveRate = (float)($savings->interest_rate_per_annum ?? 0) > 0
                        ? (float)$savings->interest_rate_per_annum
                        : (float)($product?->interest_rate_per_annum ?? 0);
                    if ($effectiveRate <= 0) continue;

                    $accruedRecords = $accrualsByAccount->get($savings->id, collect());

                    if ($accruedRecords->isEmpty()) continue;

                    $accruedInterest = $accruedRecords->sum('daily_accrued_interest');

                    if ($accruedInterest <= 0) continue;

                    $description = 'Interest Posting - ' . $savings->account_number;
                    $accrualIdsToUpdate = array_merge(
                        $accrualIdsToUpdate,
                        $accruedRecords->pluck('id')->toArray()
                    );

                    $customerDebitCount = (int) ($customerDebitCounts[$savings->id] ?? 0);

                    $productMaxWithdrawals = $product?->max_withdrawal_count;
                    $threshold = ($productMaxWithdrawals !== null)
                        ? (int) $productMaxWithdrawals
                        : $maxMonthlyCustomerWithdrawals;

                    if ($customerDebitCount > $threshold) {
                        Log::info('Savings interest skipped due to withdrawal frequency threshold.', [
                            'company_id' => $this->companyId,
                            'savings_id' => $savings->id,
                            'borrower_id' => $savings->borrower_id,
                            'counted_withdrawals' => $customerDebitCount,
                            'threshold' => $threshold,
                            'source' => $productMaxWithdrawals !== null ? 'product' : 'global_config',
                            'month' => $targetMonthKey,
                        ]);
                    }

                    // they don't get interest if they have withdrawn more than the threshold or have zero balance
                    if ($customerDebitCount <= $threshold && $savings->available_balance > 0) {
                        $savingsEvents[] = [
                            'borrower_id' => $savings->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'credit',
                            'amount' => $accruedInterest,
                            'second_leg_coa_id' => $gl->interest_payable_gl,
                            'transaction_date' => $now,
                            'description' => 'Interest Posting',
                            'narration' => $description,
                            'reference' => $savings->account_number,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'category' => 'interest_posting',
                            'data' => [
                                'source' => 'system',
                                'source_job' => self::class,
                                'reason' => 'monthly_interest_posting',
                            ],
                        ];

                        $whtRate = (float)($product->withholding_tax_rate ?? 10);
                        $whtAmount = round($accruedInterest * ($whtRate / 100), 2);
                        if ($whtAmount > 0 && !empty($gl->wht_gl)) {
                            $savingsEvents[] = [
                                'borrower_id' => $savings->borrower_id,
                                'savings_id' => $savings->id,
                                'direction' => 'debit',
                                'amount' => $whtAmount,
                                'second_leg_coa_id' => (int)$gl->wht_gl,
                                'transaction_date' => $now,
                                'description' => 'WHT on Interest Posting',
                                'narration' => 'WHT on ' . $description,
                                'reference' => $savings->account_number,
                                'company_id' => $savings->company_id,
                                'branch_id' => $savings->branch_id,
                                'link_id' => $savings->id,
                                'link_type' => 'savings',
                                'category' => 'wht',
                                'data' => [
                                    'source' => 'system',
                                    'source_job' => self::class,
                                    'reason' => 'monthly_interest_wht',
                                ],
                            ];
                        }
                    } else {
                        //  BELOW INTEREST THRESHOLD — Expense recognition only
                        $journalRows[] = [
                            'type' => 'debit',
                            'description' => 'interest_posting',
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'debit_amount' => $accruedInterest,
                            'journal_date' => $now,
                            'narration' => $description,
                            'coa_id' => $gl->interest_payable_gl,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];

                        $journalRows[] = [
                            'type' => 'credit',
                            'description' => 'interest_posting',
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'credit_amount' => $accruedInterest,
                            'journal_date' => $now,
                            'narration' => $description,
                            'coa_id' => $gl->interest_expense_gl,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                //  Bulk inserts for performance
                if (!empty($savingsEvents)) {
                    app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                        'now' => now()->toDateTimeString(),
                        'batch_ref' => $batchRef,
                    ]);
                }

                if (!empty($journalRows)) {
                    app(SavingsLedgerService::class)->post($journalRows);
                }

                if (!empty($accrualIdsToUpdate)) {
                    InterestAccrualDetails::withoutGlobalScopes()
                        ->whereIn('id', $accrualIdsToUpdate)
                        ->update(['status' => 'posted']);

                    InterestAccrual::withoutGlobalScopes()
                        ->whereIn('link_id', $savingsIds)
                        ->where('link_type', 'savings')
                        ->where('status', 'pending')
                        ->update(['status' => 'processed']);
                }
            });

        Log::info("EOD Savings interest posting completed for company_id={$this->companyId}");

        
    }
}

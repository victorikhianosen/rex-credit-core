<?php

namespace App\Jobs;

use App\Models\Savings;
use App\Models\AccountGlMapping;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\SavingsProduct;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessSavingsAccrualsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $timeout = 3600;
    public int $tries = 1;

    protected $companyId;

    /**
     * Create a new job instance.
     */
    public function __construct($companyId)
    {
        $this->companyId = $companyId;
    }


    public function handle()
    {
        DB::disableQueryLog();

        Log::info("ProcessSavingsAccrualsJob: started for company_id={$this->companyId}");
        $today = business_date($this->companyId) ?? Carbon::today()->toDateString();
        $batchSize = (int) config('eod.chunks.savings_accruals', 1000);

        $start = microtime(true);
        Log::info("Starting savings interest accrual for company_id={$this->companyId}");

        // Prefetch GL mappings
        $glMappings = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('company_id', $this->companyId)
            ->get()
            ->keyBy('product_id');

        // Process in chunks for memory efficiency
        //Bright said remove the active status filter to include dormant accounts that may have balance and accrue interest
        Savings::withoutGlobalScopes()
            ->with(['borrower:id,first_name,last_name'])
            ->where('company_id', $this->companyId)
            ->where('status', '!=', 'closed')
            ->where('available_balance', '>', 0)
            ->select([
                'id',
                'borrower_id',
                'savings_product_id',
                'available_balance',
                'interest_rate_per_annum',
                'account_number',
                'company_id',
                'branch_id',
            ])
            ->chunkById($batchSize, function ($savingsChunk) use ($glMappings, $today) {

                $savingsIds = $savingsChunk->pluck('id')->toArray();
                $productIds = $savingsChunk->pluck('savings_product_id')->unique()->filter()->values()->all();
                $productRates = SavingsProduct::withoutGlobalScopes()
                    ->whereIn('id', $productIds)
                    ->pluck('interest_rate_per_annum', 'id')
                    ->toArray();

                // Prefetch accruals for these accounts
                $existingAccruals = InterestAccrual::withoutGlobalScopes()
                    ->whereIn('link_id', $savingsIds)
                    ->where('link_type', 'savings')
                    ->get()
                    ->keyBy('link_id');

                // Prefetch existing details for today's date
                $existingDetails = InterestAccrualDetails::withoutGlobalScopes()
                    ->whereIn('link_id', $savingsIds)
                    ->where('link_type', 'savings')
                    ->whereDate('accrual_date', $today)
                    ->pluck('id', 'link_id')
                    ->toArray();

                $accrualRows = [];
                $detailRows = [];
                $journalRows = [];
                $nowTs = now();

                foreach ($savingsChunk as $savings) {
                    try {

                    // dd($savingsChunk);

                        $productRate = $productRates[$savings->savings_product_id] ?? null;

                        // Skip accounts that don't qualify
                        if (
                            (empty($savings->interest_rate_per_annum) && empty($productRate)) ||
                            ((float) $savings->interest_rate_per_annum <= 0 && (float) $productRate <= 0) ||
                            ($savings->available_balance <= 0)
                        ) {
                            continue;
                        }

                        $rateperannum = $savings->interest_rate_per_annum ?: $productRate;

                        // Skip if GL mapping missing
                        $glMapping = $glMappings[$savings->savings_product_id] ?? null;
                        if (!$glMapping) continue;

                        $previousAccrual = $existingAccruals[$savings->id] ?? null;

                        
                        // Skip if already accrued today
                        if (
                            $previousAccrual &&
                            Carbon::parse($previousAccrual->last_accrual_date)->toDateString() === $today
                        ) {
                            continue;
                        }

                        // Skip if already has detail for today (extra safety)
                        if (isset($existingDetails[$savings->id])) continue;

                        // Calculate interest
                        $interestRate = $rateperannum / 100;
                        $dailyInterest = round(($savings->available_balance * $interestRate) / 365, 6);

                        $previousTotal = $previousAccrual->daily_accrued_interest ?? 0;
                        $previousDays = $previousAccrual->no_of_days ?? 0;
                        $newTotal = $previousTotal + $dailyInterest;
                        $newDays = $previousDays + 1;

                        // Build accrual summary (upsert)
                        $accrualRows[] = [
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'borrower_id' => $savings->borrower_id,
                            'start_date' => $previousAccrual->start_date ?? $today,
                            'interest_per_annum' => $dailyInterest * 365,
                            'interest_per_day' => $dailyInterest,
                            'daily_accrued_interest' => $newTotal,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'no_of_days' => $newDays,
                            'last_accrual_date' => $today,
                            'status' => 'pending',
                            'updated_at' => $nowTs,
                            'created_at' => $previousAccrual ? $previousAccrual->created_at : $nowTs,
                        ];

                        // Build detail row (insertOrIgnore)
                        $detailRows[] = [
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'borrower_id' => $savings->borrower_id,
                            'balance' => $savings->available_balance,
                            'daily_accrued_interest' => $dailyInterest,
                            'total_accrued_interest' => $newTotal,
                            'interest_rate_per_annum' => $savings->interest_rate_per_annum,
                            'no_of_days' => $newDays,
                            'accrual_date' => $today,
                            'month' => date('Y-m', strtotime($today)), // suppose to financial date $today
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'status' => 'pending',
                            'created_at' => $nowTs,
                            'updated_at' => $nowTs,
                        ];

                        // Build journal entries to defer
                        $narration = "Daily Interest - {$savings->account_number} - " .
                            "{$savings->borrower->first_name} {$savings->borrower->last_name}";

                        $journalRows[] = [
                            'debit_amount' => $dailyInterest,
                            'coa_id' => $glMapping->interest_expense_gl,
                            'narration' => $narration,
                            'journal_date' => $today,
                            'description' => 'InterestAccrual',
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'type' => 'debit',
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'created_at' => $nowTs,
                            'updated_at' => $nowTs,
                            'status' => 'approved',
                        ];

                        $journalRows[] = [
                            'credit_amount' => $dailyInterest,
                            'coa_id' => $glMapping->interest_payable_gl,
                            'narration' => $narration,
                            'journal_date' => $today,
                            'description' => 'InterestAccrual',
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'type' => 'credit',
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'created_at' => $nowTs,
                            'updated_at' => $nowTs,
                            'status' => 'approved',
                        ];
                    } catch (\Throwable $e) {
                        Log::error("Accrual error for savings_id={$savings->id}: {$e->getMessage()}");
                    }
                }

                // dd($journalRows, $accrualRows, $detailRows);

                // Bulk insert / upsert for the chunk
                if (!empty($accrualRows)) {
                    InterestAccrual::upsert(
                        $accrualRows,
                        ['link_id', 'link_type'],
                        [
                            'daily_accrued_interest',
                            'no_of_days',
                            'last_accrual_date',
                            'interest_per_day',
                            'interest_per_annum',
                            'status',
                            'updated_at'
                        ]
                    );
                }

                if (!empty($detailRows)) {
                    DB::table('interest_accruals_details')->insertOrIgnore($detailRows);
                }

                if (!empty($journalRows)) {
                    PostJournalEntriesJob::dispatchSync($journalRows, true, (int) $this->companyId, (string) $today, 'SAV');
                }

                Log::info("Processed chunk: " . count($savingsChunk) . " accounts");
            });

        Log::info("Savings interest accrual completed for company_id={$this->companyId} in " . round(microtime(true) - $start, 2) . "s");
    }
}

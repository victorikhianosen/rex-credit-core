<?php

namespace App\Jobs;

use App\Models\TreasuryBill;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Services\SavingsLedgerService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Bus\Batchable;

class ProcessTreasuryBillsEODJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $timeout = 3600;
    public int $tries = 1;

    protected int $chunkSize;
    protected $companyId;

    public function __construct($companyId)
    {
        $this->chunkSize = (int) config('eod.chunks.treasury_bills', 1000);
        $this->companyId = $companyId;
    }

    public function handle(): void
    {
        if (method_exists(DB::class, 'disableQueryLog')) {
            DB::disableQueryLog();
        }

        $start = microtime(true);
        Log::info("TreasuryBillsEOD: Starting processing (chunkSize={$this->chunkSize})");

        $today = business_date($this->companyId)
            ? Carbon::parse(business_date($this->companyId))->toDateString()
            : Carbon::today()->toDateString();

        try {
            TreasuryBill::where('status', 'active')
                ->where('owner', 'customer')
                ->where('company_id', $this->companyId)
                ->whereDate('start_date', '<=', $today)
                ->whereDate('maturity_date', '>=', $today)
                ->select([
                    'id',
                    'amount',
                    'face_value',
                    'purchase_price',
                    'discount_rate',
                    'interest_rate',
                    'start_date',
                    'maturity_date',
                    'description',
                    'company_id',
                    'branch_id',
                    'owner',
                    'owner_id',
                    'gl_configuration',
                    'duration_days',
                ])
                ->orderBy('id')
                ->chunkById($this->chunkSize, function ($tbills) use ($today) {
                    Log::info('TreasuryBillsEOD: Processing chunk', ['count' => $tbills->count(), 'business_day' => $today]);

                    $tbillIds = $tbills->pluck('id')->toArray();
                    if (empty($tbillIds)) {
                        return;
                    }

                    // Delete any existing accrual details for today (in case of rerun)
                    InterestAccrualDetails::whereIn('link_id', $tbillIds)
                        ->where('link_type', 'TBill')
                        ->whereDate('accrual_date', $today)
                        ->delete();

                    $accrualUpserts = [];
                    $detailRows = [];
                    $journalRows = [];
                    $savingsEvents = [];
                    $nowTs = now();
                    $batchRef = uniqid('TBILL-EOD-');

                    foreach ($tbills as $tbill) {
                        try {
                            if ($tbill->start_date && Carbon::parse($tbill->start_date)->greaterThan($today)) {
                                continue;
                            }

                            $glConfig = $tbill->gl_configuration ?? [];

                            if (!$glConfig || !isset($glConfig['control_gl'])) {
                                Log::warning("TreasuryBillsEOD: Missing GL configuration for tbill_id={$tbill->id}");
                                continue;
                            }

                            // Treasury Bill discount amortization for customer T-Bills
                            // The bank owes the customer: face_value - purchase_price as interest expense
                            // This is amortized daily over the tenor
                            $faceValue = floatval($tbill->face_value ?? $tbill->amount);
                            $purchasePrice = floatval($tbill->purchase_price ?? $tbill->amount);
                            $totalDiscount = $faceValue - $purchasePrice;

                            $startDate = Carbon::parse($tbill->start_date);
                            $maturityDate = Carbon::parse($tbill->maturity_date);
                            $totalDays = (int) $startDate->diffInDays($maturityDate, true);

                            if ($totalDays <= 0 || $totalDiscount <= 0) {
                                continue;
                            }

                            $dailyAmortization = round($totalDiscount / $totalDays, 2);

                            // Get or initialize accrual record
                            $existingAccrual = InterestAccrual::where('link_type', 'TBill')
                                ->where('link_id', $tbill->id)
                                ->first();

                            $prevTotal = $existingAccrual ? floatval($existingAccrual->daily_accrued_interest) : 0;
                            $prevDays = $existingAccrual ? intval($existingAccrual->no_of_days) : 0;

                            // On maturity day, adjust the last accrual to close any rounding gap
                            $maturityCheck = Carbon::parse($tbill->maturity_date);
                            $isMaturityDay = $maturityCheck->isSameDay($today) || $maturityCheck->lessThan($today);
                            if ($isMaturityDay) {
                                $dailyAmortization = round($totalDiscount - $prevTotal, 2);
                            }

                            $newTotal = $prevTotal + $dailyAmortization;
                            $newDays = $prevDays + 1;

                            // Upsert master accrual record
                            $accrualUpserts[] = [
                                'link_id' => $tbill->id,
                                'link_type' => 'TBill',
                                'borrower_id' => $tbill->owner_id,
                                'start_date' => $tbill->start_date,
                                'interest_per_annum' => $tbill->discount_rate ?? $tbill->interest_rate,
                                'interest_per_day' => $dailyAmortization,
                                'daily_accrued_interest' => $newTotal,
                                'company_id' => $tbill->company_id,
                                'branch_id' => $tbill->branch_id,
                                'no_of_days' => $newDays,
                                'last_accrual_date' => $today,
                                'status' => 'pending',
                                'created_at' => $nowTs,
                                'updated_at' => $nowTs,
                            ];

                            // Daily accrual detail
                            $detailRows[] = [
                                'link_id' => $tbill->id,
                                'link_type' => 'TBill',
                                'borrower_id' => $tbill->owner_id,
                                'balance' => $purchasePrice,
                                'daily_accrued_interest' => $dailyAmortization,
                                'total_accrued_interest' => $newTotal,
                                'interest_rate_per_annum' => $tbill->discount_rate ?? $tbill->interest_rate,
                                'no_of_days' => $newDays,
                                'accrual_date' => $today,
                                'month' => Carbon::parse($today)->format('Y-m'),
                                'company_id' => $tbill->company_id,
                                'branch_id' => $tbill->branch_id,
                                'status' => 'pending',
                                'created_at' => $nowTs,
                                'updated_at' => $nowTs,
                            ];

                            // Daily discount amortization journal entries for customer T-Bills
                            // DR: Interest Expense GL, CR: Interest Payable GL
                            if ($dailyAmortization > 0 && isset($glConfig['interest_expense_gl']) && isset($glConfig['interest_payable_gl'])) {
                                $narration = "T-Bill Discount Amortization #{$tbill->id} - {$tbill->description}";

                                $journalRows[] = [
                                    'debit_amount' => $dailyAmortization,
                                    'credit_amount' => 0,
                                    'coa_id' => $glConfig['interest_expense_gl'],
                                    'narration' => $narration,
                                    'journal_date' => $today,
                                    'description' => 'T-Bill Discount Amortization',
                                    'link_id' => $tbill->id,
                                    'link_type' => 'TBill',
                                    'company_id' => $tbill->company_id,
                                    'branch_id' => $tbill->branch_id,
                                    'created_at' => $nowTs,
                                    'updated_at' => $nowTs,
                                    'status' => 'approved',
                                    'type' => 'debit',
                                ];

                                $journalRows[] = [
                                    'credit_amount' => $dailyAmortization,
                                    'debit_amount' => 0,
                                    'coa_id' => $glConfig['interest_payable_gl'],
                                    'narration' => $narration,
                                    'journal_date' => $today,
                                    'description' => 'T-Bill Discount Amortization',
                                    'link_id' => $tbill->id,
                                    'link_type' => 'TBill',
                                    'company_id' => $tbill->company_id,
                                    'branch_id' => $tbill->branch_id,
                                    'created_at' => $nowTs,
                                    'updated_at' => $nowTs,
                                    'status' => 'approved',
                                    'type' => 'credit',
                                ];
                            }

                            // Check for maturity
                            if ($isMaturityDay) {
                                Log::info("TreasuryBillsEOD: Processing maturity for tbill_id={$tbill->id}");

                                $savings = Savings::where('borrower_id', $tbill->owner_id)->first();
                                if (!$savings) {
                                    Log::warning("TreasuryBillsEOD: Missing savings account for maturity tbill_id={$tbill->id}");
                                    continue;
                                }

                                $savingsGL = AccountGlMapping::where('product_type', 'savings')
                                    ->where('product_id', $savings->savings_product_id)
                                    ->first();

                                if (!$savingsGL || !$savingsGL->control_gl) {
                                    Log::warning("TreasuryBillsEOD: Missing savings GL for maturity tbill_id={$tbill->id}");
                                    continue;
                                }

                                $maturityNarration = "T-Bill Maturity #{$tbill->id} - {$tbill->description}";

                                // At maturity: pay customer the face_value
                                // Credit customer's savings account with face_value
                                $savingsEvents[] = [
                                    'borrower_id' => $savings->borrower_id,
                                    'savings_id' => $savings->id,
                                    'direction' => 'credit',
                                    'amount' => $faceValue,
                                    'second_leg_coa_id' => $glConfig['control_gl'],
                                    'transaction_date' => $today,
                                    'description' => $maturityNarration,
                                    'narration' => $maturityNarration,
                                    'reference' => 'TBILL-MAT-' . $tbill->id,
                                    'company_id' => $savings->company_id,
                                    'branch_id' => $savings->branch_id,
                                    'link_id' => $tbill->id,
                                    'link_type' => 'TBill',
                                    'apply_holds' => false,
                                ];

                                // Journal entries for maturity:
                                // DR: T-Bill GL (control_gl) with purchase_price (close the liability)
                                $journalRows[] = [
                                    'debit_amount' => $purchasePrice,
                                    'credit_amount' => 0,
                                    'coa_id' => $glConfig['control_gl'],
                                    'narration' => $maturityNarration . ' - Principal',
                                    'journal_date' => $today,
                                    'description' => 'T-Bill Maturity Principal',
                                    'link_id' => $tbill->id,
                                    'link_type' => 'TBill',
                                    'company_id' => $tbill->company_id,
                                    'branch_id' => $tbill->branch_id,
                                    'created_at' => $nowTs,
                                    'updated_at' => $nowTs,
                                    'status' => 'approved',
                                    'type' => 'debit',
                                ];

                                // DR: Interest Payable GL with total accrued discount (close the payable)
                                if ($newTotal > 0 && isset($glConfig['interest_payable_gl'])) {
                                    $journalRows[] = [
                                        'debit_amount' => $newTotal,
                                        'credit_amount' => 0,
                                        'coa_id' => $glConfig['interest_payable_gl'],
                                        'narration' => $maturityNarration . ' - Discount Settlement',
                                        'journal_date' => $today,
                                        'description' => 'T-Bill Maturity Discount Settlement',
                                        'link_id' => $tbill->id,
                                        'link_type' => 'TBill',
                                        'company_id' => $tbill->company_id,
                                        'branch_id' => $tbill->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'debit',
                                    ];
                                }

                                // CR: Customer Savings GL with face_value (customer receives full amount)
                                $journalRows[] = [
                                    'credit_amount' => $faceValue,
                                    'debit_amount' => 0,
                                    'coa_id' => $savingsGL->control_gl,
                                    'narration' => $maturityNarration,
                                    'journal_date' => $today,
                                    'description' => 'T-Bill Maturity Payout',
                                    'link_id' => $tbill->id,
                                    'link_type' => 'TBill',
                                    'company_id' => $tbill->company_id,
                                    'branch_id' => $tbill->branch_id,
                                    'created_at' => $nowTs,
                                    'updated_at' => $nowTs,
                                    'status' => 'approved',
                                    'type' => 'credit',
                                ];

                                // Mark T-Bill as matured
                                DB::table('treasury_bills')->where('id', $tbill->id)->update([
                                    'status' => 'matured',
                                    'updated_at' => $nowTs
                                ]);
                            }
                        } catch (\Throwable $e) {
                            Log::error("TreasuryBillsEOD: Error processing tbill_id={$tbill->id}: {$e->getMessage()}");
                            continue;
                        }
                    }

                    // Bulk DB operations per chunk
                    if (!empty($accrualUpserts)) {
                        DB::table('interest_accruals')->upsert(
                            $accrualUpserts,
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

                    if (!empty($detailRows)) {
                        DB::table('interest_accruals_details')->insert($detailRows);
                    }

                    if (!empty($journalRows)) {
                        DB::table('journals')->insert($journalRows);
                    }

                    if (!empty($savingsEvents)) {
                        app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                            'batch_ref' => $batchRef,
                            'now' => $today . ' ' . now()->format('H:i:s'),
                        ]);
                    }
                });

            $elapsed = round(microtime(true) - $start, 2);
            Log::info("TreasuryBillsEOD: Completed in {$elapsed}s");
        } catch (\Throwable $e) {
            Log::error("TreasuryBillsEOD: Fatal error - {$e->getMessage()}", [
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}

<?php

namespace App\Jobs;

use App\Models\TreasuryBill;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Bus\Batchable;

class ProcessBankTreasuryBillsEODJob implements ShouldQueue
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
        Log::info("BankTreasuryBillsEOD: Starting processing (chunkSize={$this->chunkSize})");

        $today = business_date($this->companyId)
            ? Carbon::parse(business_date($this->companyId))->toDateString()
            : Carbon::today()->toDateString();

        try {
            TreasuryBill::where('status', 'active')
                ->where('owner', 'bank')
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
                    Log::info('BankTreasuryBillsEOD: Processing chunk', ['count' => $tbills->count(), 'business_day' => $today]);

                    $tbillIds = $tbills->pluck('id')->toArray();
                    if (empty($tbillIds)) {
                        return;
                    }

                    // Delete any existing accrual details for today (in case of rerun)
                    InterestAccrualDetails::whereIn('link_id', $tbillIds)
                        ->where('link_type', 'TBillBank')
                        ->whereDate('accrual_date', $today)
                        ->delete();

                    $accrualUpserts = [];
                    $detailRows = [];
                    $journalRows = [];
                    $nowTs = now();

                    foreach ($tbills as $tbill) {
                        try {
                            if ($tbill->start_date && Carbon::parse($tbill->start_date)->greaterThan($today)) {
                                continue;
                            }

                            $glConfig = $tbill->gl_configuration ?? [];

                            if (!$glConfig || !isset($glConfig['control_gl']) || !isset($glConfig['interest_receivable_gl']) || !isset($glConfig['interest_income_gl'])) {
                                Log::warning("BankTreasuryBillsEOD: Missing GL configuration for tbill_id={$tbill->id}");
                                continue;
                            }

                            // Treasury Bill discount amortization
                            // Total discount = face_value - purchase_price (this is the total income)
                            // Daily amortization = total_discount / total_days_in_tenor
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
                            $existingAccrual = InterestAccrual::where('link_type', 'TBillBank')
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
                                'link_type' => 'TBillBank',
                                'borrower_id' => null,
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
                                'link_type' => 'TBillBank',
                                'borrower_id' => null,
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

                            // Daily discount amortization journal entries
                            // DR: Interest Receivable GL, CR: Interest Income GL
                            if ($dailyAmortization > 0) {
                                $narration = "Bank T-Bill Discount Amortization #{$tbill->id} - {$tbill->description}";

                                $journalRows[] = [
                                    'debit_amount' => $dailyAmortization,
                                    'credit_amount' => 0,
                                    'coa_id' => $glConfig['interest_receivable_gl'],
                                    'narration' => $narration,
                                    'journal_date' => $today,
                                    'description' => 'Bank T-Bill Discount Amortization',
                                    'link_id' => $tbill->id,
                                    'link_type' => 'TBillBank',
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
                                    'coa_id' => $glConfig['interest_income_gl'],
                                    'narration' => $narration,
                                    'journal_date' => $today,
                                    'description' => 'Bank T-Bill Discount Amortization',
                                    'link_id' => $tbill->id,
                                    'link_type' => 'TBillBank',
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
                                Log::info("BankTreasuryBillsEOD: Processing maturity for tbill_id={$tbill->id}");

                                $maturityNarration = "Bank T-Bill Maturity #{$tbill->id} - {$tbill->description}";

                                if (isset($glConfig['bank_gl'])) {
                                    // At maturity: receive face_value
                                    // DR: Bank GL with face_value (cash received)
                                    $journalRows[] = [
                                        'debit_amount' => $faceValue,
                                        'credit_amount' => 0,
                                        'coa_id' => $glConfig['bank_gl'],
                                        'narration' => $maturityNarration,
                                        'journal_date' => $today,
                                        'description' => 'Bank T-Bill Maturity Receipt',
                                        'link_id' => $tbill->id,
                                        'link_type' => 'TBillBank',
                                        'company_id' => $tbill->company_id,
                                        'branch_id' => $tbill->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'debit',
                                    ];

                                    // CR: T-Bill GL (control_gl) with purchase_price (close the asset)
                                    $journalRows[] = [
                                        'credit_amount' => $purchasePrice,
                                        'debit_amount' => 0,
                                        'coa_id' => $glConfig['control_gl'],
                                        'narration' => $maturityNarration,
                                        'journal_date' => $today,
                                        'description' => 'Bank T-Bill Maturity Receipt',
                                        'link_id' => $tbill->id,
                                        'link_type' => 'TBillBank',
                                        'company_id' => $tbill->company_id,
                                        'branch_id' => $tbill->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'credit',
                                    ];

                                    // CR: Interest Receivable GL with total accrued discount (close receivable)
                                    if ($newTotal > 0) {
                                        $journalRows[] = [
                                            'credit_amount' => $newTotal,
                                            'debit_amount' => 0,
                                            'coa_id' => $glConfig['interest_receivable_gl'],
                                            'narration' => $maturityNarration . ' - Discount Settlement',
                                            'journal_date' => $today,
                                            'description' => 'Bank T-Bill Maturity Discount Settlement',
                                            'link_id' => $tbill->id,
                                            'link_type' => 'TBillBank',
                                            'company_id' => $tbill->company_id,
                                            'branch_id' => $tbill->branch_id,
                                            'created_at' => $nowTs,
                                            'updated_at' => $nowTs,
                                            'status' => 'approved',
                                            'type' => 'credit',
                                        ];
                                    }
                                } else {
                                    Log::warning("BankTreasuryBillsEOD: Missing bank_gl for maturity processing tbill_id={$tbill->id}");
                                }

                                // Mark T-Bill as matured
                                DB::table('treasury_bills')->where('id', $tbill->id)->update([
                                    'status' => 'matured',
                                    'updated_at' => $nowTs
                                ]);
                            }
                        } catch (\Throwable $e) {
                            Log::error("BankTreasuryBillsEOD: Error processing tbill_id={$tbill->id}: {$e->getMessage()}");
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
                });

            $elapsed = round(microtime(true) - $start, 2);
            Log::info("BankTreasuryBillsEOD: Completed in {$elapsed}s");
        } catch (\Throwable $e) {
            Log::error("BankTreasuryBillsEOD: Fatal error - {$e->getMessage()}", [
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}

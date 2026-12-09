<?php

namespace App\Jobs;


use App\Models\FixedDeposit;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Services\ChartOfAccountService;
use App\Services\FixedDepositLedgerService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessFixedDepositMigrate implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public int $timeout = 3600;
    public int $tries = 1;

    // Optional override for chunk size (default 1000)
    protected int $chunkSize;
    protected $companyId;

    public function __construct($companyId)
    {
        $this->chunkSize = 500;
        $this->companyId = $companyId;
    }


    /**
     * @param Carbon|null $accruedThrough Last day (inclusive) to accrue up to — the
     *        Mifos last-accrued date when migrating. Defaults to the day before the
     *        business date.
     */
    public function handleSingle(FixedDeposit $fd, ?Carbon $accruedThrough = null): void
    {
        $today = business_date($fd->company_id)
            ? Carbon::parse(business_date($fd->company_id))->toDateString()
            : Carbon::today()->toDateString();

        $startDate = Carbon::parse($fd->start_date);
        // Accrue every day before $todayDate (exclusive upper bound).
        $todayDate = $accruedThrough
            ? $accruedThrough->copy()->startOfDay()->addDay()
            : Carbon::parse($today);

        if ($startDate->greaterThanOrEqualTo($todayDate)) {
            return;
        }

        $dailyInterest = round((floatval($fd->interest_rate ?? 0) / 100.0 * $fd->amount) / 365.0, 6);
        if ($dailyInterest <= 0) {
            return;
        }

        $gl = AccountGlMapping::withoutGlobalScopes()->where('product_id', $fd->savings_product_id)->where('company_id', $fd->company_id)->first();
        if (!$gl) {
            Log::warning("FD handleSingle: missing GL mapping for fd_id={$fd->id}");
            return;
        }

        $nowTs     = now();
        $detailRows = [];
        $totalAccrued = 0.0;
        $dayCount  = 0;

        // For drop_interest_monthly FDs, previous months' interest was already paid out,
        // so only accrue from the 1st of the current month forward.
        // For all other types (end_of_contract, upfront), accrue from the original start date.
        $accrualStart = ($fd->interest_payment_type === 'drop_interest_monthly')
            ? $todayDate->copy()->startOfMonth()
            : $startDate->copy();

        // If accrual start is after or equal to today (e.g. FD booked this month), nothing to accrue
        if ($accrualStart->greaterThanOrEqualTo($todayDate)) {
            return;
        }

        $cursor = $accrualStart->copy();

        while ($cursor->lessThan($todayDate)) {
            $dayCount++;
            $totalAccrued = round($totalAccrued + $dailyInterest, 2);

            $detailRows[] = [
                'link_id'                 => $fd->id,
                'link_type'               => 'FixedDeposit',
                'borrower_id'             => $fd->owner === 'customer' ? $fd->owner_id : null,
                'balance'                 => $fd->amount,
                'daily_accrued_interest'  => $dailyInterest,
                'total_accrued_interest'  => $totalAccrued,
                'interest_rate_per_annum' => $fd->interest_rate,
                'no_of_days'              => $dayCount,
                'accrual_date'            => $cursor->toDateString(),
                'month'                   => $cursor->format('Y-m'),
                'company_id'              => $fd->company_id,
                'branch_id'               => $fd->branch_id,
                'status'                  => 'pending',
                'created_at'              => $nowTs,
                'updated_at'              => $nowTs,
            ];

            $cursor->addDay();
        }

        if (empty($detailRows)) {
            return;
        }

        // Upsert master accrual record
        DB::table('interest_accruals')->upsert(
            [[
                'link_id'                => $fd->id,
                'link_type'              => 'FixedDeposit',
                'borrower_id'            => $fd->owner === 'customer' ? $fd->owner_id : null,
                'start_date'             => $accrualStart->toDateString(),
                'interest_per_annum'     => $fd->interest_rate,
                'interest_per_day'       => $dailyInterest,
                'daily_accrued_interest' => $totalAccrued,
                'company_id'             => $fd->company_id,
                'branch_id'              => $fd->branch_id,
                'no_of_days'             => $dayCount,
                'last_accrual_date'      => $todayDate->copy()->subDay()->toDateString(),
                'status'                 => 'pending',
                'created_at'             => $nowTs,
                'updated_at'             => $nowTs,
            ]],
            ['link_id', 'link_type'],
            ['borrower_id', 'start_date', 'interest_per_annum', 'interest_per_day', 'daily_accrued_interest', 'company_id', 'branch_id', 'no_of_days', 'last_accrual_date', 'status', 'updated_at']
        );

        // Insert detail rows (one per day) for audit trail
        foreach (array_chunk($detailRows, 1000) as $chunk) {
            InterestAccrualDetails::insertOrIgnore($chunk);
        }

        // Stamp total on the FD itself
        $fd->total_interest_accrued = $totalAccrued;
        $fd->save();

        // Post one aggregated GL catch-up entry — skip for upfront (already paid at creation)
        if ($fd->interest_payment_type !== 'upfront' && $totalAccrued > 0) {
            $narration = "Backdated FD Interest Accrual #{$fd->fd_account_no} ({$dayCount} days)";
            $batchRef  = 'FD-BACKDATE-' . $fd->id . '-' . (int)(microtime(true) * 1000);

            app(FixedDepositLedgerService::class)->post([
                [
                    'debit_amount'  => $totalAccrued,
                    'credit_amount' => 0,
                    'coa_id'        => $gl->interest_expense_gl,
                    'narration'     => $narration,
                    'journal_date'  => $today,
                    'description'   => $narration,
                    'link_id'       => $fd->id,
                    'link_type'     => 'FixedDeposit',
                    'company_id'    => $fd->company_id,
                    'branch_id'     => $fd->branch_id,
                    'batch_ref'     => $batchRef,
                    'created_at'    => $nowTs,
                    'updated_at'    => $nowTs,
                    'status'        => 'approved',
                    'type'          => 'debit',
                ],
                [
                    'credit_amount' => $totalAccrued,
                    'debit_amount'  => 0,
                    'coa_id'        => $gl->interest_payable_gl,
                    'narration'     => $narration,
                    'journal_date'  => $today,
                    'description'   => $narration,
                    'link_id'       => $fd->id,
                    'link_type'     => 'FixedDeposit',
                    'company_id'    => $fd->company_id,
                    'branch_id'     => $fd->branch_id,
                    'batch_ref'     => $batchRef,
                    'created_at'    => $nowTs,
                    'updated_at'    => $nowTs,
                    'status'        => 'approved',
                    'type'          => 'credit',
                ],
            ]);
        }

        Log::info("FD handleSingle: backdated accrual complete", [
            'fd_id'   => $fd->id,
            'days'    => $dayCount,
            'total'   => $totalAccrued,
        ]);
    }

    public function handle(): void
    {
        if (DB::transactionLevel() === 0) {
            DB::reconnect();
        }

        // memory & logging optimizations
        if (method_exists(DB::class, 'disableQueryLog')) {
            DB::disableQueryLog();
        }

        Log::info(" FixedDepositEOD: Starting processing (chunkSize={$this->chunkSize})");

        if (empty($this->companyId)) {
            Log::warning('ProcessFixedDepositMigrate: missing company_id, falling back to today for business date.');
        }
        $today = business_date($this->companyId)
            ? Carbon::parse(business_date($this->companyId))->toDateString()
            : Carbon::today()->toDateString();

        try {
            // Process only active fixed deposits that are not yet matured (including those maturing today)
            // withoutGlobalScopes() also drops the soft-delete scope — skip archived plans.
            FixedDeposit::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('company_id', $this->companyId)
                ->where('status', 'active')
                ->whereDate('maturity_date', '>=', $today)
                ->select([
                    'id',
                    'amount',
                    'interest_rate',
                    'start_date',
                    'maturity_date',
                    'deposit_description',
                    'company_id',
                    'branch_id',
                    'owner',
                    'owner_id',
                    'savings_product_id',
                    'withholding_tax_rate',
                    'roll_over_option', // ensure this column exists
                    'duration_days', // or fallback to compute
                    'interest_payment_type',
                    'total_interest_accrued',
                    'fd_account_no'
                ])
                ->orderBy('id')
                ->chunkById($this->chunkSize, function ($deposits) use ($today) {

                    $depositIds = $deposits->pluck('id')->toArray();



                    foreach ($deposits as $d) {
                        try {
                            $fd = $d;
                            // Calculate daily interest rate
                            $interestRateDecimal = floatval($fd->interest_rate ?? 0) / 100.0;
                            $dailyInterest = ($fd->amount * $interestRateDecimal) / 365.0;
                            $dailyInterest = round($dailyInterest, 6);
                           

                            if ($dailyInterest <= 0) {
                                continue;
                            }

                            $startDate = Carbon::parse($d->start_date);
                            $todayDate = Carbon::parse($today);

                            // For drop_interest_monthly, previous months are already paid out —
                            // count days from the 1st of the current month only.
                            $effectiveStartDate = ($d->interest_payment_type === 'drop_interest_monthly')
                                ? $todayDate->copy()->startOfMonth()
                                : $startDate->copy();

                            // Total days since effective start
                            $daysSinceStart = (int) $effectiveStartDate->diffInDays($todayDate, true);

                            // Number of FULL 30-day cycles completed
                            $completedCycles = intdiv($daysSinceStart, 30);

                            // Last payout date = effectiveStart + (cycles × 30 days)
                            $lastInterestPaidDate = $effectiveStartDate->copy()->addDays($completedCycles * 30);

                            // Guard: never allow payout date in the future
                            if ($lastInterestPaidDate->greaterThanOrEqualTo($todayDate)) {
                                continue;
                            }
                            // dd($fd,$dailyInterest);
                            
                            $newTotal = $fd->total_interest_accrued ?? 0;

                            if ($d->interest_payment_type === 'upfront') {
                                $newDays = $fd->duration_days; //fully paid, don't accrue
                                $newTotal = $dailyInterest * $fd->duration_days;
                            }elseif ($d->interest_payment_type === 'drop_interest_monthly') {
                                $newDays = (int) $lastInterestPaidDate->diffInDays($todayDate, true) + 1;
                            }else{
                                $newDays = (int) $startDate->diffInDays($todayDate, true) + 1;
                            }
                            
                            // dd($fd, $startDate->toDateString(), $lastInterestPaidDate->toDateString(), $newDays);
                           
                            // Upsert master accruals (interest_accruals)
                            $accrualUpserts[] = [
                                'link_id' => $d->id,
                                'link_type' => 'FixedDeposit',
                                'borrower_id' => $d->owner === 'customer' ? $d->owner_id : null,
                                'start_date' => $startDate->toDateString(),
                                'interest_per_annum' => $d->interest_rate,
                                'interest_per_day' => $dailyInterest,
                                'daily_accrued_interest' => $newTotal,
                                'company_id' => $d->company_id,
                                'branch_id' => $d->branch_id,
                                'no_of_days' => $newDays,
                                'last_accrual_date' => $todayDate->toDateString(),
                                'status' => 'pending',
                                'created_at' => $today,
                                'updated_at' => $today,
                                
                            ];

                            // Add daily accrual detail
                            $detailRows[] = [
                                'link_id' => $d->id,
                                'link_type' => 'FixedDeposit',
                                'borrower_id' => $d->owner === 'customer' ? $d->owner_id : null,
                                'balance' => $d->amount,
                                'daily_accrued_interest' => $dailyInterest,
                                'total_accrued_interest' => $newTotal,
                                'interest_rate_per_annum' => $d->interest_rate,
                                'no_of_days' => $newDays,
                                'accrual_date' => $todayDate->toDateString(),
                                'month' => $todayDate->format('Y-m'),
                                'company_id' => $d->company_id,
                                'branch_id' => $d->branch_id,
                                'status' => 'pending',
                                'created_at' => $today,
                                'updated_at' => $today,
                            ];


                        } catch (\Throwable $e) {
                            Log::error("FD EOD per-deposit error for id {$d->id}: {$e->getMessage()}");
                            continue;
                        }
                    } // end foreach deposits

                    // dd($accrualUpserts, $todayDate->toDateString());

                    // dd($accrualUpserts, $detailRows);
                    // ********* Bulk DB operations per chunk *********
                    if (!empty($accrualUpserts)) {
                        DB::table('interest_accruals')->upsert(
                            $accrualUpserts,
                            ['link_id', 'link_type'],
                            ['borrower_id', 'start_date', 'interest_per_annum', 'interest_per_day', 'daily_accrued_interest', 'company_id', 'branch_id', 'no_of_days', 'last_accrual_date', 'status', 'updated_at']
                        );
                        Log::info("FD EOD: upserted " . count($accrualUpserts) . " accrual masters");
                    }

                    if (!empty($detailRows)) {
                        foreach (array_chunk($detailRows, 1000) as $chunkDetails) {
                            InterestAccrualDetails::insertOrIgnore($chunkDetails);
                        }
                        Log::info("FD EOD: inserted (or ignored) " . count($detailRows) . " accrual details");
                    }


                    Log::info(" FixedDepositEOD: chunk completed.");
                });

            Log::info(" FixedDepositEOD: Completed all chunks successfully.");
        } catch (\Throwable $e) {
            Log::error("FixedDepositEOD master failure: {$e->getMessage()} on line {$e->getLine()}");
            throw $e; // let supervisor handle retries
        }
    }
}

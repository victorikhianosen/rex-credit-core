<?php

namespace App\Jobs;

use App\Models\FixedDeposit;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Services\Notifications\NotificationService;
use App\Services\SavingsLedgerService;
use App\Support\EodBatchRef;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Bus\Batchable;
use App\Http\Helpers\JournalHelper;

class ProcessFixedDepositEODJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $timeout = 3600;
    public int $tries = 1;

    // Optional override for chunk size (default 1000)
    protected int $chunkSize;
    protected $companyId;
    protected string $accountType;

    public function __construct($companyId, string $accountType = 'fixed_deposit')
    {
        $this->chunkSize = (int) config('eod.chunks.fixed_deposits', 1000);
        $this->companyId = $companyId;
        $this->accountType = $accountType;
    }


    public function handle(): void
    {
        // Flush stale business-date cache so this job always reads the current
        // business_date from DB, not a value cached by a prior job in this worker.
        JournalHelper::$businessDateCache = [];

        // memory & logging optimizations
        if (method_exists(DB::class, 'disableQueryLog')) {
            DB::disableQueryLog();
        }

        $start = microtime(true);
        Log::info(" FixedDepositEOD: Starting processing for {$this->accountType} (chunkSize={$this->chunkSize})");

        $today = business_date($this->companyId)
            ? Carbon::parse(business_date($this->companyId))->toDateString()
            : Carbon::today()->toDateString();

        // Log::info(" FixedDepositEOD: Processing for business date {$today}");

        try {
            // Process only active fixed deposits that are not yet matured (including those maturing today)
            FixedDeposit::where('status', 'active')
                ->where('account_type', $this->accountType)
                ->whereDate('start_date', '<=', $today)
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
                    'roll_over_option',
                    'duration_days',
                    'interest_payment_type',
                    'total_interest_accrued',
                    'fd_account_no'
                ])
                ->orderBy('id')
                ->chunkById($this->chunkSize, function ($deposits) use ($today) {

                    $depositIds = $deposits->pluck('id')->toArray();
                    if (empty($depositIds)) {
                        return;
                    }

                    // dd($deposits);

                    // Prefetch latest accrual per deposit (if any)
                    $latestAccruals = InterestAccrual::select('interest_accruals.*')
                        ->join(
                            DB::raw("(SELECT link_id, MAX(last_accrual_date) AS max_date
                                    FROM interest_accruals
                                    WHERE link_type = 'FixedDeposit' AND link_id IN (" . implode(',', $depositIds) . ")
                                    GROUP BY link_id) t"),
                            function ($join) {
                                $join->on('interest_accruals.link_id', '=', 't.link_id')
                                    ->on('interest_accruals.last_accrual_date', '=', 't.max_date');
                            }
                        )
                        ->get()
                        ->keyBy('link_id');

                    // Preload GL mappings
                    $mappingProductIds = $deposits->pluck('savings_product_id')->unique()->toArray();
                    // dd($mappingProductIds, $deposits);
                    $glMappings = AccountGlMapping::whereIn('product_id', $mappingProductIds)
                        // ->where('product_type', 'fixed_deposit')
                        ->get()
                        ->keyBy('product_id');

                    InterestAccrualDetails::whereIn('link_id', $depositIds)
                        ->where('link_type', 'FixedDeposit')
                        ->whereDate('accrual_date', $today)
                        ->delete();




                    // Prepare batch arrays
                    $accrualUpserts = [];
                    $detailRows = [];
                    $journalRows = [];
                    $savingsEvents = [];
                    $externalJournalRows = [];

                    $nowTs = now();
                    $batchRef = uniqid('FD-EOD-');

                    // track monthly accrual totals so we can "drop" monthly interest when needed
                    $monthlyAccruedByDeposit = []; // [depositId]['YYYY-MM'] => amount

                    // dd($deposits);
                    foreach ($deposits as $d) {

                        try {

                            // Skip deposits that haven't started yet
                            if ($d->start_date && Carbon::parse($d->start_date)->greaterThan($today)) {
                                continue;
                            }

                            $gl = $glMappings->get($d->savings_product_id);
                            if (!$gl) {
                                Log::warning("FD EOD: missing GL mapping for {$this->accountType} id={$d->id}");
                                continue;
                            }

                            // Compute daily interest (annual rate -> daily)
                            $interestRateDecimal = floatval($d->interest_rate ?? 0) / 100.0;
                            $dailyInterest = ($d->amount * $interestRateDecimal) / 365.0;
                            $dailyInterest = round($dailyInterest, 6);
                            if ($dailyInterest <= 0) {
                                continue;
                            }

                            // Prefetched previous accrual (if any)
                            $prev = $latestAccruals->get($d->id);


                            // Determine the first date we need to accrue from:
                            // If NO prev -> start from start_date (backdated accrual allowed)
                            // If prev exists -> accrue only for today (one day) to avoid re-accruing history.
                            if ($prev) {
                                // start from next day after last accrual
                                $lastAccrualDate = Carbon::parse($prev->last_accrual_date)->addDay();

                                // dd($prev, $lastAccrualDate->toDateString(), $lastAccrualDate->greaterThan($today));
                                // If lastAccrualDate > today, nothing to do
                                if ($lastAccrualDate->greaterThan($today)) {
                                    continue;
                                }
                                // Only accrue for today (limit to 1 day)
                                $daysToAccrue = 1;
                            } else {
                                // First accrual: start from start_date (not today-1, which could pre-date the FD)
                                $startDate = Carbon::parse($d->start_date);
                                $lastAccrualDate = $startDate->copy();
                                $todayDate = Carbon::parse($today);
                                $prevDays = (int) $startDate->diffInDays($todayDate, true);
                                // Do NOT pre-add $dailyInterest here — the loop adds it
                                $prevTotal = floatval($d->total_interest_accrued ?? 0);
                                $daysToAccrue = 1;
                            }

                            // Get previous totals
                            $prevTotal = $prev ? floatval($prev->daily_accrued_interest) : $prevTotal;
                            $prevDays  = $prev ? intval($prev->no_of_days) : $prevDays;
                            $startDate = $prev ? $prev->start_date : $d->start_date;
                            $newTotal = $prevTotal;
                            // dd($daysToAccrue, $prev, $lastAccrualDate, $newTotal);
                            // Accrue per day (either for whole backdated period OR just for today)
                            for ($i = 0; $i < $daysToAccrue; $i++) {
                                $accrualDate = $lastAccrualDate->copy()->addDays($i);
                                // guard: never go beyond today
                                if ($accrualDate->greaterThan(Carbon::parse($today))) {
                                    break;
                                }

                                $newDays = $prevDays + $i + 1;
                                // $newTotal = $prevTotal + ($dailyInterest * ($i + 1));
                                $newTotal +=  round($dailyInterest, 2);

                                // Upsert master accruals (interest_accruals)
                                $accrualUpserts[] = [
                                    'link_id' => $d->id,
                                    'link_type' => 'FixedDeposit',
                                    'borrower_id' => $d->owner_id,
                                    'start_date' => $startDate,
                                    'interest_per_annum' => $d->interest_rate,
                                    'interest_per_day' => $dailyInterest,
                                    'daily_accrued_interest' => $newTotal,
                                    'company_id' => $d->company_id,
                                    'branch_id' => $d->branch_id,
                                    'no_of_days' => $newDays,
                                    'last_accrual_date' => $accrualDate->toDateString(),
                                    'status' => 'pending',
                                    'created_at' => $nowTs,
                                    'updated_at' => $nowTs,
                                ];

                                // Add daily accrual detail
                                $detailRows[] = [
                                    'link_id' => $d->id,
                                    'link_type' => 'FixedDeposit',
                                    'borrower_id' => $d->owner_id,
                                    'balance' => $d->amount,
                                    'daily_accrued_interest' => $dailyInterest,
                                    'total_accrued_interest' => $newTotal,
                                    'interest_rate_per_annum' => $d->interest_rate,
                                    'no_of_days' => $newDays,
                                    'accrual_date' => $accrualDate->toDateString(),
                                    'month' => $accrualDate->format('Y-m'),
                                    'company_id' => $d->company_id,
                                    'branch_id' => $d->branch_id,
                                    'status' => 'pending',
                                    'created_at' => $nowTs,
                                    'updated_at' => $nowTs,
                                ];

                                // accumulate monthly totals for this deposit
                                $monthKey = $accrualDate->format('Y-m');
                                if (!isset($monthlyAccruedByDeposit[$d->id])) {
                                    $monthlyAccruedByDeposit[$d->id] = [];
                                }
                                if (!isset($monthlyAccruedByDeposit[$d->id][$monthKey])) {
                                    $monthlyAccruedByDeposit[$d->id][$monthKey] = 0.0;
                                }
                                $monthlyAccruedByDeposit[$d->id][$monthKey] = $newTotal;

                                $prefix = $this->accountType === 'target_savings' ? 'TS' : 'FD';
                                $narration = "{$prefix} Daily Interest #{$prefix} {$d->fd_account_no} - {$d->amount} - {$d->borrower->first_name} {$d->borrower->last_name}";

                                //if interest_payment_type is upfront, post differnetly
                                if ($d->interest_payment_type === 'upfront') {
                                    // Journal entries for each accrued day (debit expense, credit payable)

                                    //Bright said no daily accrual for now in order to match and compare with BankOne,
                                    //Since we are already posting to the customer's account the full interest at migration
                                    //we will come to this later to do it the correct way.
                                    // $journalRows[] = [
                                    //     'debit_amount' => $dailyInterest,
                                    //     'credit_amount' => 0,
                                    //     'coa_id' => $gl->interest_expense_gl,
                                    //     'narration' => $narration,
                                    //     'journal_date' => $today,
                                    //     'description' => 'InterestAccrual',
                                    //     'link_id' => $d->id,
                                    //     'link_type' => 'FixedDeposit',
                                    //     'company_id' => $d->company_id,
                                    //     'branch_id' => $d->branch_id,
                                    //     'created_at' => $nowTs,
                                    //     'updated_at' => $nowTs,
                                    //     'status' => 'approved',
                                    //     'type' => 'debit',
                                    // ];

                                    // $journalRows[] = [
                                    //     'credit_amount' => $dailyInterest,
                                    //     'debit_amount' => 0,
                                    //     'coa_id' => 3417, // Fixed Deposit Upfront Interest Payable GL hardcoded for now
                                    //     'narration' => $narration,
                                    //     'journal_date' =>$today,
                                    //     'description' => 'InterestAccrual',
                                    //     'link_id' => $d->id,
                                    //     'link_type' => 'FixedDeposit',
                                    //     'company_id' => $d->company_id,
                                    //     'branch_id' => $d->branch_id,
                                    //     'created_at' => $nowTs,
                                    //     'updated_at' => $nowTs,
                                    //     'status' => 'approved',
                                    //     'type' => 'credit',
                                    // ];

                                } else {
                                    // Journal entries for each accrued day (debit expense, credit payable)

                                    $journalRows[] = [
                                        'debit_amount' => $dailyInterest,
                                        'credit_amount' => 0,
                                        'coa_id' => $gl->interest_expense_gl,
                                        'narration' => $narration,
                                        'journal_date' => $today,
                                        'description' => $narration . ' Interest Accrual',
                                        'link_id' => $d->id,
                                        'link_type' => 'FixedDeposit',
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'debit',
                                    ];

                                    $journalRows[] = [
                                        'credit_amount' => $dailyInterest,
                                        'debit_amount' => 0,
                                        'coa_id' => $gl->interest_payable_gl,
                                        'narration' => $narration,
                                        'journal_date' => $today,
                                        'description' => $narration . 'InterestAccrual',
                                        'link_id' => $d->id,
                                        'link_type' => 'FixedDeposit',
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'credit',
                                    ];
                                }
                            } // end per-day loop

                            // dd($monthlyAccruedByDeposit, $accrualUpserts);
                            // update FD record's total_interest_accrued (store last computed total)
                            $d->total_interest_accrued = $newTotal ?? ($prevTotal);
                            $d->save(); //restore


                            // === Monthly drop: if member use drop_interest_monthly and today is end of business month, process monthly interest drop ===
                            // check business_date endOfMonth
                            $isBusinessMonthEnd = Carbon::parse(business_date($d->company_id))->endOfMonth()->toDateString() === $today;
                            if ($d->interest_payment_type === 'drop_interest_monthly' && $isBusinessMonthEnd) {
                                $monthKey = Carbon::parse($today)->format('Y-m');
                                $monthlyAmount = $monthlyAccruedByDeposit[$d->id][$monthKey] ?? 0.0;

                                // dd($monthlyAmount, $monthKey, $monthlyAccruedByDeposit);

                                if ($monthlyAmount > 0) {
                                    // Post monthly interest into customer's savings account (apply WHT)
                                    $savings = Savings::where('borrower_id', $d->owner_id)->first();
                                    $savingsGL = $savings ? AccountGlMapping::where('product_type', 'savings')->where('product_id', $savings->savings_product_id)->first() : null;
                                    //  dd($savings, $savingsGL,  $d->owner_id);
                                    if ($savings && $savingsGL) {
                                        $whtRate = !empty($d->withholding_tax_rate) &&  $d->withholding_tax_rate > 1 ?  ($d->withholding_tax_rate / 100) : 0.10;
                                        $wht = round($monthlyAmount * $whtRate, 2);
                                        $net = $monthlyAmount - $wht;

                                        $narr = "Monthly FD Interest Drop {$d->fd_account_no} - MonthlyAmount:{$monthlyAmount} - {$d->borrower->first_name} {$d->borrower->last_name}";
                                        $savingsEvents[] = [
                                            'borrower_id' => $savings->borrower_id,
                                            'savings_id' => $savings->id,
                                            'direction' => 'credit',
                                            'amount' => $monthlyAmount,
                                            'skip_second_leg' => true,
                                            'transaction_date' => $today,
                                            'description' => "Monthly FD Interest Drop -  {$d->fd_account_no}",
                                            'narration' => $narr,
                                            'reference' => $d->fd_account_no,
                                            'company_id' => $savings->company_id,
                                            'branch_id' => $savings->branch_id,
                                            'link_id' => $d->id,
                                            'link_type' => 'FixedDeposit',
                                        ];

                                        $externalJournalRows[] = [
                                            'debit_amount' => $monthlyAmount,
                                            'credit_amount' => 0,
                                            'coa_id' => $gl->interest_payable_gl,
                                            'narration' => $narr,
                                            'journal_date' => $today,
                                            'description' => "Monthly FD Interest Drop -  {$d->fd_account_no}",
                                            'link_id' => $d->id,
                                            'link_type' => 'FixedDeposit',
                                            'company_id' => $savings->company_id,
                                            'branch_id' => $savings->branch_id,
                                            'created_at' => $nowTs,
                                            'updated_at' => $nowTs,
                                            'status' => 'approved',
                                            'type' => 'debit',
                                            'batch_ref' => $d->fd_account_no,
                                        ];

                                        if ($wht > 0) {
                                            $savingsEvents[] = [
                                                'borrower_id' => $savings->borrower_id,
                                                'savings_id' => $savings->id,
                                                'direction' => 'debit',
                                                'amount' => $wht,
                                                'skip_second_leg' => true,
                                                'transaction_date' => $today,
                                                'description' => "WHT on Monthly FD Interest - {$d->fd_account_no}",
                                                'narration' => "WHT on {$narr}",
                                                'reference' => $d->fd_account_no,
                                                'company_id' => $savings->company_id,
                                                'branch_id' => $savings->branch_id,
                                                'link_id' => $d->id,
                                                'link_type' => 'FixedDeposit',
                                            ];

                                            $externalJournalRows[] = [
                                                'debit_amount' => 0,
                                                'credit_amount' => $wht,
                                                'coa_id' => (int) $gl->wht_gl,
                                                'narration' => "WHT on {$narr}",
                                                'journal_date' => $today,
                                                'description' => "WHT on Monthly FD Interest - {$d->fd_account_no}",
                                                'link_id' => $d->id,
                                                'link_type' => 'FixedDeposit',
                                                'company_id' => $savings->company_id,
                                                'branch_id' => $savings->branch_id,
                                                'created_at' => $nowTs,
                                                'updated_at' => $nowTs,
                                                'status' => 'approved',
                                                'type' => 'credit',
                                                'batch_ref' => $d->fd_account_no,
                                            ];
                                        }

                                        // dd($savingsEvents);
                                        // mark monthly accrual details for that month as 'posted' or 'dropped' if desired
                                        InterestAccrualDetails::where('link_id', $d->id)
                                            ->where('link_type', 'FixedDeposit')
                                            ->where('month', $monthKey)
                                            ->update(['status' => 'posted']);

                                        // balances and journals handled by SavingsLedgerService
                                    }
                                }
                            } // end monthly drop

                            // handle maturity: if matured today or before, process according to roll_over_option
                            $maturityMinusOne = Carbon::parse($d->maturity_date)->subDay();

                            if ($maturityMinusOne->isSameDay($today) || $maturityMinusOne->lessThan($today)) {
                                Log::info("FD EOD: processing maturity for fixed_deposit_id={$d->id}");
                                // prepare maturity processing now (not only mark for update)
                                $maturityNarration = "FD Maturity - {$d->fd_account_no} - {$d->deposit_description}";



                                $savings = Savings::where('borrower_id', $d->owner_id)->first();
                                if (!$savings) {
                                    Log::warning("FD EOD: missing savings account for maturity processing for fixed_deposit_id={$d->id}");
                                    continue;
                                }
                                $savingsGL = $savings ? AccountGlMapping::where('product_type', 'savings')->where('product_id', $savings->savings_product_id)->first() : null;
                                if (!$savingsGL) {
                                    Log::warning("FD EOD: missing savings GL mapping for maturity processing for fixed_deposit_id={$d->id}");
                                    continue;
                                }

                                $principal = $d->amount;
                                // The latest accrued total (prefer master accrual if exists)
                                $latestAccrualTotal = $newTotal;
                                // $prevAcc = InterestAccrual::where('link_type', 'FixedDeposit')->where('link_id', $d->id)->orderBy('last_accrual_date', 'desc')->first();
                                // if ($prevAcc) {
                                //     $latestAccrualTotal = floatval($prevAcc->daily_accrued_interest);
                                // } else {
                                //     // fallback to $d->total_interest_accrued
                                //     $latestAccrualTotal = floatval($d->total_interest_accrued ?? 0);
                                // }
                                $interest = round($latestAccrualTotal, 2);
                                $bal = ($savings->available_balance ?? 0);



                                // decide how to process based on interest_payment_type
                                if ($d->interest_payment_type == 'end_of_contract') {


                                    Log::info("FD EOD: processing maturity with End of Contract interest payment for fixed_deposit_id={$d->id}");

                                    //first close the old FD before creating new transactions
                                    if ($savings && $savingsGL) {
                                        $whtRate =  !empty($d->withholding_tax_rate) && $d->withholding_tax_rate > 0 ? ($d->withholding_tax_rate / 100) : 0.10;
                                        $wht = round($interest * $whtRate, 2);

                                        $savingsEvents[] = [
                                            'borrower_id' => $savings->borrower_id,
                                            'savings_id' => $savings->id,
                                            'direction' => 'credit',
                                            'amount' => $principal,
                                            'skip_second_leg' => true,
                                            'transaction_date' => $today,
                                            'description' => $maturityNarration,
                                            'narration' => $maturityNarration,
                                            'reference' => $d->fd_account_no,
                                            'company_id' => $savings->company_id,
                                            'branch_id' => $savings->branch_id,
                                            'link_id' => $d->id,
                                            'link_type' => 'FixedDeposit',
                                        ];

                                        $externalJournalRows[] = [
                                            'debit_amount' => $principal,
                                            'credit_amount' => 0,
                                            'coa_id' => (int) $gl->control_gl,
                                            'narration' => $maturityNarration,
                                            'journal_date' => $today,
                                            'description' => $maturityNarration,
                                            'link_id' => $d->id,
                                            'link_type' => 'FixedDeposit',
                                            'company_id' => $savings->company_id,
                                            'branch_id' => $savings->branch_id,
                                            'created_at' => $nowTs,
                                            'updated_at' => $nowTs,
                                            'status' => 'approved',
                                            'type' => 'debit',
                                            'batch_ref' => $d->fd_account_no,
                                        ];



                                        if ($interest > 0) {
                                            $savingsEvents[] = [
                                                'borrower_id' => $savings->borrower_id,
                                                'savings_id' => $savings->id,
                                                'direction' => 'credit',
                                                'amount' => $interest,
                                                'skip_second_leg' => true,
                                                'transaction_date' => $today,
                                                'description' => $maturityNarration . ' (interest payout)',
                                                'narration' => $maturityNarration,
                                                'reference' => $d->fd_account_no,
                                                'company_id' => $savings->company_id,
                                                'branch_id' => $savings->branch_id,
                                                'link_id' => $d->id,
                                                'link_type' => 'FixedDeposit',
                                            ];

                                            $externalJournalRows[] = [
                                                'debit_amount' => $interest,
                                                'credit_amount' => 0,
                                                'coa_id' => (int) $gl->interest_payable_gl,
                                                'narration' => $maturityNarration,
                                                'journal_date' => $today,
                                                'description' => $maturityNarration . ' (interest payout)',
                                                'link_id' => $d->id,
                                                'link_type' => 'FixedDeposit',
                                                'company_id' => $savings->company_id,
                                                'branch_id' => $savings->branch_id,
                                                'created_at' => $nowTs,
                                                'updated_at' => $nowTs,
                                                'status' => 'approved',
                                                'type' => 'debit',
                                                'batch_ref' => $d->fd_account_no,
                                            ];

                                            // WHT debit
                                            if ($wht > 0) {
                                                $savingsEvents[] = [
                                                    'borrower_id' => $savings->borrower_id,
                                                    'savings_id' => $savings->id,
                                                    'direction' => 'debit',
                                                    'amount' => $wht,
                                                    'skip_second_leg' => true,
                                                    'transaction_date' => $today,
                                                    'description' => 'WHT Charges for ' . $maturityNarration,
                                                    'narration' => $maturityNarration,
                                                    'reference' => $d->fd_account_no,
                                                    'company_id' => $savings->company_id,
                                                    'branch_id' => $savings->branch_id,
                                                    'link_id' => $d->id,
                                                    'link_type' => 'FixedDeposit',
                                                ];

                                                $externalJournalRows[] = [
                                                    'debit_amount' => 0,
                                                    'credit_amount' => $wht,
                                                    'coa_id' => (int) $gl->wht_gl,
                                                    'narration' => $maturityNarration,
                                                    'journal_date' => $today,
                                                    'description' => 'WHT Charges for ' . $maturityNarration,
                                                    'link_id' => $d->id,
                                                    'link_type' => 'FixedDeposit',
                                                    'company_id' => $savings->company_id,
                                                    'branch_id' => $savings->branch_id,
                                                    'created_at' => $nowTs,
                                                    'updated_at' => $nowTs,
                                                    'status' => 'approved',
                                                    'type' => 'credit',
                                                    'batch_ref' => $d->fd_account_no,
                                                ];
                                            }
                                        }

                                        //close the old FD
                                        $d->status = 'matured';
                                        $d->save();
                                    }
                                    ///end of closing old FD

                                } elseif ($d->interest_payment_type == 'upfront') {
                                    Log::info("FD EOD: processing maturity with Upfront interest payment for fixed_deposit_id={$d->id}");
                                    // only principal will drop into savings
                                    $bal = $bal + $principal;

                                    if ($savings && $savingsGL) {
                                        $savingsEvents[] = [
                                            'borrower_id' => $savings->borrower_id,
                                            'savings_id' => $savings->id,
                                            'direction' => 'credit',
                                            'amount' => $principal,
                                            'skip_second_leg' => true,
                                            'transaction_date' => $today,
                                            'description' => $maturityNarration,
                                            'narration' => $maturityNarration,
                                            'reference' => $d->fd_account_no,
                                            'company_id' => $savings->company_id,
                                            'branch_id' => $savings->branch_id,
                                            'link_id' => $d->id,
                                            'link_type' => 'FixedDeposit',
                                        ];

                                        $externalJournalRows[] = [
                                            'debit_amount' => $principal,
                                            'credit_amount' => 0,
                                            'coa_id' => (int) $gl->control_gl,
                                            'narration' => $maturityNarration,
                                            'journal_date' => $today,
                                            'description' => $maturityNarration,
                                            'link_id' => $d->id,
                                            'link_type' => 'FixedDeposit',
                                            'company_id' => $savings->company_id,
                                            'branch_id' => $savings->branch_id,
                                            'created_at' => $nowTs,
                                            'updated_at' => $nowTs,
                                            'status' => 'approved',
                                            'type' => 'debit',
                                            'batch_ref' => $d->fd_account_no,
                                        ];
                                    }
                                }


                                //decide on roll over option
                                if ($d->roll_over_option == 'only_principal') {
                                    Log::info("FD EOD: maturity roll_over_option=only_principal for fixed_deposit_id={$d->id}");
                                    // pay interest (net of WHT) to savings; roll principal only into a NEW FD for same term


                                    // Create new FD for principal only
                                    $termDays = $d->duration_days ?? (int) Carbon::parse($d->start_date)->diffInDays(Carbon::parse($d->maturity_date), true);
                                    //increase today by 1 day to avoid same-day maturity issues on next round of accruals
                                    $startDate = Carbon::parse($today)->addDay()->toDateString();
                                    $newFd = FixedDeposit::create([
                                        'amount' => $principal,
                                        'fd_account_no' => uniqid(),
                                        'interest_rate' => $d->interest_rate,
                                        'start_date' => $startDate,
                                        'maturity_date' => Carbon::parse($startDate)->addDays($termDays)->toDateString(),
                                        'deposit_description' => 'Rollover principal only for FD #' . $d->fd_account_no,
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'owner' => $d->owner,
                                        'owner_id' => $d->owner_id,
                                        'savings_product_id' => $d->savings_product_id,
                                        'status' => 'active',
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'withholding_tax_rate' => !empty($d->withholding_tax_rate) ? $d->withholding_tax_rate : 0.10,
                                        'roll_over_option' => $d->roll_over_option,
                                        'duration_days' => $termDays,
                                        'interest_payment_type' => $d->interest_payment_type,
                                        'user_id' => $d->user_id,
                                    ]);

                                    $savingsEvents[] = [
                                        'borrower_id' => $savings->borrower_id,
                                        'savings_id' => $savings->id,
                                        'direction' => 'debit',
                                        'amount' => $principal,
                                        'skip_second_leg' => true,
                                        'transaction_date' => $startDate,
                                        'description' => 'Rollover of principal to new FD - ' . $maturityNarration,
                                        'narration' => $maturityNarration,
                                        'reference' => $newFd->fd_account_no,
                                        'company_id' => $savings->company_id,
                                        'branch_id' => $savings->branch_id,
                                        'link_id' => $d->id,
                                        'link_type' => 'FixedDeposit',
                                    ];

                                    $externalJournalRows[] = [
                                        'debit_amount' => 0,
                                        'credit_amount' => $principal,
                                        'coa_id' => (int) $gl->control_gl,
                                        'narration' => $maturityNarration,
                                        'journal_date' => $startDate,
                                        'description' => 'Rollover of principal to new FD - ' . $maturityNarration,
                                        // The rolled principal now belongs to the new deposit.
                                        'link_id' => $newFd->id,
                                        'link_type' => 'FixedDeposit',
                                        'company_id' => $savings->company_id,
                                        'branch_id' => $savings->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'credit',
                                        'batch_ref' => $newFd->fd_account_no,
                                    ];
                                } elseif ($d->roll_over_option == 'roll_over_with_interest') {
                                    Log::info("FD EOD: maturity roll_over_option=roll_over_with_interest for fixed_deposit_id={$d->id}");
                                    // roll principal + interest into a new FD (less WHT) - create new FD with amount = principal + interest

                                    $whtRate = !empty($d->withholding_tax_rate) ? ($d->withholding_tax_rate / 100) : 0.10;
                                    $wht = round($interest * $whtRate, 2);
                                    //$interest
                                    $net_interest = $interest - $wht;

                                    // $savingsEvents[] = [
                                    //     'borrower_id' => $savings->borrower_id,
                                    //     'savings_id' => $savings->id,
                                    //     'direction' => 'credit',
                                    //     'amount' => $principal,
                                    //     'second_leg_coa_id' => $gl->control_gl,
                                    //     'transaction_date' => $today,
                                    //     'description' => $maturityNarration,
                                    //     'narration' => $maturityNarration,
                                    //     'reference' => $d->fd_account_no,
                                    //     'company_id' => $savings->company_id,
                                    //     'branch_id' => $savings->branch_id,
                                    //     'link_id' => $d->id,
                                    //     'link_type' => 'FixedDeposit',
                                    // ];



                                    // if ($interest > 0) {
                                    //     $savingsEvents[] = [
                                    //         'borrower_id' => $savings->borrower_id,
                                    //         'savings_id' => $savings->id,
                                    //         'direction' => 'credit',
                                    //         'amount' => $interest,
                                    //         'second_leg_coa_id' => $gl->interest_payable_gl,
                                    //         'transaction_date' => $today,
                                    //         'description' => $maturityNarration . ' (interest payout)',
                                    //         'narration' => $maturityNarration,
                                    //         'reference' => $d->fd_account_no,
                                    //         'company_id' => $savings->company_id,
                                    //         'branch_id' => $savings->branch_id,
                                    //         'link_id' => $d->id,
                                    //         'link_type' => 'FixedDeposit',
                                    //     ];

                                    //     // WHT debit
                                    //     if ($wht > 0 ) {
                                    //         $savingsEvents[] = [
                                    //             'borrower_id' => $savings->borrower_id,
                                    //             'savings_id' => $savings->id,
                                    //             'direction' => 'debit',
                                    //             'amount' => $wht,
                                    //             'second_leg_coa_id' => (int)$gl->wht_gl,
                                    //             'transaction_date' => $today,
                                    //             'description' => 'WHT Charges for ' . $maturityNarration,
                                    //             'narration' => $maturityNarration,
                                    //             'reference' => $d->fd_account_no,
                                    //             'company_id' => $savings->company_id,
                                    //             'branch_id' => $savings->branch_id,
                                    //             'link_id' => $d->id,
                                    //             'link_type' => 'FixedDeposit',
                                    //         ];
                                    //     }
                                    // }




                                    //----------------down here------------//




                                    $newPrincipalAmount = round($principal + $net_interest, 2);
                                    $termDays = $d->duration_days ?? (int) Carbon::parse($d->start_date)->diffInDays(Carbon::parse($d->maturity_date), true);
                                    $startDate = Carbon::parse($today)->addDay()->toDateString();
                                    $newFd = FixedDeposit::create([
                                        'amount' => $newPrincipalAmount,
                                        'fd_account_no' => uniqid(),
                                        'interest_rate' => $d->interest_rate,
                                        'start_date' => $startDate,
                                        'maturity_date' => Carbon::parse($startDate)->addDays($termDays)->toDateString(),
                                        'deposit_description' => $d->deposit_description . ' - Rollover principal+interest',
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'owner' => $d->owner,
                                        'owner_id' => $d->owner_id,
                                        'savings_product_id' => $d->savings_product_id,
                                        'status' => 'active',
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'withholding_tax_rate' => $d->withholding_tax_rate,
                                        'roll_over_option' => $d->roll_over_option,
                                        'duration_days' => $termDays,
                                        'interest_payment_type' => $d->interest_payment_type,
                                        'user_id' => $d->user_id,
                                    ]);

                                    $savingsEvents[] = [
                                        'borrower_id' => $savings->borrower_id,
                                        'savings_id' => $savings->id,
                                        'direction' => 'debit',
                                        'amount' => $newPrincipalAmount,
                                        'skip_second_leg' => true,
                                        'transaction_date' => $startDate,
                                        'description' => 'Rollover of principal with Interest to new FD - ' . $newFd->fd_account_no,
                                        'narration' => 'Roll Over to new FD - ' . $newFd->fd_account_no,
                                        'reference' => $newFd->fd_account_no,
                                        'company_id' => $savings->company_id,
                                        'branch_id' => $savings->branch_id,
                                        'link_id' => $d->id,
                                        'link_type' => 'FixedDeposit',
                                    ];

                                    $externalJournalRows[] = [
                                        'debit_amount' => 0,
                                        'credit_amount' => $newPrincipalAmount,
                                        'coa_id' => (int) $gl->control_gl,
                                        'narration' => 'Roll Over to new FD - ' . $newFd->fd_account_no,
                                        'journal_date' => $startDate,
                                        'description' => 'Rollover of principal with Interest to new FD - ' . $newFd->fd_account_no,
                                        // The rolled amount now belongs to the new deposit.
                                        'link_id' => $newFd->id,
                                        'link_type' => 'FixedDeposit',
                                        'company_id' => $savings->company_id,
                                        'branch_id' => $savings->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'credit',
                                        'batch_ref' => $newFd->fd_account_no,
                                    ];
                                } else {
                                    // no_rollover or unknown -> pay principal and interest to savings and apply WHT on interest
                                    //already handled by closing the FD above.

                                } // end roll over branch


                                // mark original FD as matured
                                DB::table('fixed_deposits')->where('id', $d->id)->update([
                                    'status' => 'matured',
                                    'terminated_at' => $today,
                                    'paid_at' => $today,
                                    'updated_at' => $nowTs
                                ]);

                                // balances handled by SavingsLedgerService
                            } // end maturity
                        } catch (\Throwable $e) {
                            Log::error("FD EOD per-deposit error for id {$d->id}: {$e->getMessage()}");
                            continue;
                        }
                    } // end foreach deposits


                    // dd($depositIds, $deposits, $accrualUpserts,$journalRows);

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

                    if (!empty($journalRows)) {
                        foreach (array_chunk($journalRows, 1000) as $jrChunk) {
                            PostJournalEntriesJob::dispatchSync($jrChunk, true, (int) $this->companyId, (string) $today, $this->accountType === 'target_savings' ? 'TS' : 'FD');
                        }
                    }


                    // dd($savingsEvents, !empty($savingsEvents));
                    if (!empty($savingsEvents)) {
                        $module = $this->accountType === 'target_savings' ? 'TS' : 'FD';
                        $savingsEvents = $this->prefixEodReferencesForSavingsEvents($savingsEvents, (int) $this->companyId, (string) $today, $module);
                        $externalJournalRows = $this->prefixEodBatchRefsForJournalRows($externalJournalRows, (int) $this->companyId, (string) $today, $module);

                        app(SavingsLedgerService::class)->postBatchWithExternalRows($savingsEvents, $externalJournalRows, [
                            'now' => $nowTs->toDateTimeString(),
                            'batch_ref' => EodBatchRef::make((int) $this->companyId, (string) $today, $module, $batchRef),
                            'eod_prefix' => true,
                            'eod_company_id' => (int) $this->companyId,
                            'eod_business_date' => (string) $today,
                            'eod_module' => $module,
                        ]);
                        Log::info("FD EOD: posted " . count($savingsEvents) . " savings ledger events");

                        // Push notifications — aggregate net credit per borrower, then dispatch (non-blocking).
                        try {
                            $netCreditByBorrower = [];
                            foreach ($savingsEvents as $ev) {
                                $bid = (int) ($ev['borrower_id'] ?? 0);
                                if (! $bid) {
                                    continue;
                                }
                                $delta = (float) ($ev['amount'] ?? 0);
                                if (($ev['direction'] ?? '') === 'credit') {
                                    $netCreditByBorrower[$bid] = ($netCreditByBorrower[$bid] ?? 0.0) + $delta;
                                } elseif (($ev['direction'] ?? '') === 'debit') {
                                    $netCreditByBorrower[$bid] = ($netCreditByBorrower[$bid] ?? 0.0) - $delta;
                                }
                            }
                            $label = $this->accountType === 'target_savings' ? 'Target Savings' : 'Fixed Deposit';
                            foreach ($netCreditByBorrower as $borrowerId => $net) {
                                if ($net <= 0) {
                                    continue;
                                }
                                $formatted = '₦' . number_format($net, 2);
                                NotificationService::push(
                                    $borrowerId,
                                    "{$label} Credit",
                                    "{$formatted} {$label} credit posted to your account.",
                                    ['type' => 'credit', 'uri' => '/transactions'],
                                );
                            }
                        } catch (\Throwable $pushEx) {
                            Log::warning("FD EOD: push notification failed", ['error' => $pushEx->getMessage()]);
                        }
                    }

                    Log::info(" FixedDepositEOD: chunk completed.");
                });

            Log::info(" FixedDepositEOD: Completed {$this->accountType} chunks successfully in " . round(microtime(true) - $start, 2) . "s");
        } catch (\Throwable $e) {
            Log::error("FixedDepositEOD {$this->accountType} master failure: {$e->getMessage()} on line {$e->getLine()}");
            throw $e;
        }
    }

    private function prefixEodReferencesForSavingsEvents(array $events, int $companyId, string $businessDate, string $module): array
    {
        foreach ($events as $index => $event) {
            $reference = (string) ($event['reference'] ?? $event['link_id'] ?? 'AUTO');
            $events[$index]['reference'] = EodBatchRef::make($companyId, $businessDate, $module, $reference);
        }

        return $events;
    }

    private function prefixEodBatchRefsForJournalRows(array $rows, int $companyId, string $businessDate, string $module): array
    {
        foreach ($rows as $index => $row) {
            $original = (string) ($row['batch_ref'] ?? $row['link_id'] ?? 'AUTO');
            $rows[$index]['batch_ref'] = EodBatchRef::make($companyId, $businessDate, $module, $original);
        }

        return $rows;
    }
}

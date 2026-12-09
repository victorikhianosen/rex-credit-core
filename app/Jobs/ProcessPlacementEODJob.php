<?php

namespace App\Jobs;

use App\Models\FixedDeposit;
use App\Models\InterestAccrual;
use App\Models\InterestAccrualDetails;
use App\Models\AccountGlMapping;
use App\Models\Savings;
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

class ProcessPlacementEODJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $timeout = 3600;
    public int $tries = 1;

    // Optional override for chunk size (default 1000)
    protected int $chunkSize;
    protected $companyId;

    public function __construct($companyId)
    {
        $this->chunkSize = (int) config('eod.chunks.placements', 1000);
        $this->companyId = $companyId;
    }


    public function handle(): void
    {
        JournalHelper::$businessDateCache = [];

        // memory & logging optimizations
        if (method_exists(DB::class, 'disableQueryLog')) {
            DB::disableQueryLog();
        }

        $start = microtime(true);
        Log::info(" PlacementEOD: Starting processing (chunkSize={$this->chunkSize})");

        $today = business_date($this->companyId)
            ? Carbon::parse(business_date($this->companyId))->toDateString()
            : Carbon::today()->toDateString();

        // Log::info(" FixedDepositEOD: Processing for business date {$today}");

        try {
            // Process only active fixed deposits that are not yet matured (including those maturing today)
            FixedDeposit::where('status', 'active')
                ->where('account_type', 'placement')
                ->whereDate('start_date', '<=', $today)
                ->whereDate('maturity_date', '>=', $today)
                ->where(function ($query) {
                    $query->where('interest_payment_type', '!=', 'upfront')
                        ->orWhereNull('interest_payment_type');
                })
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
                    Log::info('data', ['deposits' => $deposits, 'business_day' => $today]);
                    // dd($deposits);

                    $depositIds = $deposits->pluck('id')->toArray();
                    if (empty($depositIds)) {
                        return;
                    }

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

                    // Preload GL mappings (savings_product_id stores the AccountGlMapping.id for placements)
                    $mappingIds = $deposits->pluck('savings_product_id')->unique()->toArray();
                    $glMappings = AccountGlMapping::whereIn('id', $mappingIds)
                        ->get()
                        ->keyBy('id');

                    InterestAccrualDetails::whereIn('link_id', $depositIds)
                        ->where('link_type', 'FixedDeposit')
                        ->whereDate('accrual_date', $today)
                        ->delete();

                    // Prepare batch arrays
                    $accrualUpserts = [];
                    $detailRows = [];
                    $journalRows = [];
                    $savingsEvents = [];

                    $nowTs = now();
                    $batchRef = uniqid('PL-EOD-');

                    // track monthly accrual totals so we can "drop" monthly interest when needed
                    $monthlyAccruedByDeposit = []; // [depositId]['YYYY-MM'] => amount

                    foreach ($deposits as $d) {
                        try {

                            // Skip deposits that haven't started yet
                            if ($d->start_date && Carbon::parse($d->start_date)->greaterThan($today)) {
                                continue;
                            }

                            $gl = $glMappings->get($d->savings_product_id); // savings_product_id = AccountGlMapping.id for placements
                            // dd($glMappings, $gl,$glMappings->get($d->savings_product_id), $deposits);
                            if (!$gl) {
                                Log::warning("Placement EOD: missing GL mapping for fixed_deposit_id={$d->id}");
                                continue;
                            }

                            // Validate required GL fields for interest accrual journal entries
                            $missingGlFields = [];
                            if (empty($gl->interest_receivable_gl)) $missingGlFields[] = 'interest_receivable_gl';
                            if (empty($gl->interest_income_gl)) $missingGlFields[] = 'interest_income_gl';
                            if (!empty($missingGlFields)) {
                                Log::warning("Placement EOD: GL mapping (id={$gl->id}) missing required fields [" . implode(', ', $missingGlFields) . "] for fixed_deposit_id={$d->id}. Skipping.");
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
                                $lastAccrualDate = Carbon::parse($today)->copy()->subDay();
                                $startDate = Carbon::parse($d->start_date);
                                $todayDate = Carbon::parse($today);
                                $prevDays = (int) $startDate->diffInDays($todayDate, true) - 1;
                                $prevTotal = floatval($d->total_interest_accrued);
                                $daysToAccrue =  1;
                            }

                            // Get previous totals


                            $prevTotal = $prev ? floatval($prev->daily_accrued_interest) : $prevTotal;
                            $prevDays  = $prev ? intval($prev->no_of_days) : $prevDays;
                            $startDate = $prev ? $prev->start_date : $d->start_date;
                            $newTotal = $prevTotal;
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
                                $monthlyAccruedByDeposit[$d->id][$monthKey] += $dailyInterest;

                                $narration = "Placement Daily Interest Accrual #{$d->fd_account_no} - {$d->amount}";

                                // For placements: DR Interest Receivable, CR Interest Income

                                if ($d->interest_payment_type !== 'upfront') {
                                    // Debit: Interest Receivable (Asset)
                                    $journalRows[] = [
                                        'debit_amount' => $dailyInterest,
                                        'credit_amount' => 0,
                                        'coa_id' => $gl->interest_receivable_gl,
                                        'narration' => $narration,
                                        'journal_date' => $today,
                                        'description' => 'InterestAccrual',
                                        'link_id' => $d->id,
                                        'link_type' => 'FixedDeposit',
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'debit',
                                    ];

                                    // Credit: Interest Income
                                    $journalRows[] = [
                                        'credit_amount' => $dailyInterest,
                                        'debit_amount' => 0,
                                        'coa_id' => $gl->interest_income_gl,
                                        'narration' => $narration,
                                        'journal_date' => $today,
                                        'description' => 'InterestAccrual',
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
                            }

                            // dd($journalRows, $accrualUpserts);
                            // update FD record's total_interest_accrued (store last computed total)
                            $d->total_interest_accrued = $newTotal ?? ($prevTotal);
                            $d->save();

                            // === Monthly drop: if placement uses drop_interest_monthly and today is end of business month ===
                            $isBusinessMonthEnd = Carbon::parse(business_date($d->company_id))->endOfMonth()->toDateString() === $today;
                            if ($d->roll_over_option === 'drop_interest_monthly' && $isBusinessMonthEnd) {
                                $monthKey = Carbon::parse($today)->format('Y-m');
                                $monthlyAmount = $monthlyAccruedByDeposit[$d->id][$monthKey] ?? 0.0;
                                if ($monthlyAmount > 0) {

                                    $whtRate = ($d->withholding_tax_rate / 100) ?? 0.10;
                                    $wht = round($monthlyAmount * $whtRate, 2);
                                    $netInterest = $monthlyAmount - $wht;

                                    $narr = "Monthly Placement Interest Payout #{$d->fd_account_no}";


                                    // DR: Bank GL (net cash received)
                                    $journalRows[] = [
                                        'debit_amount' => $netInterest,
                                        'credit_amount' => 0,
                                        'coa_id' => $gl->bank_gl ?? $gl->control_gl,
                                        'narration' => $narr,
                                        'journal_date' => $today,
                                        'description' => 'Monthly Placement Interest Payout',
                                        'link_id' => $d->id,
                                        'link_type' => 'FixedDeposit',
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'debit',
                                    ];

                                    // DR: WHT Receivable (tax withheld by payer)
                                    if ($wht > 0) {
                                        $journalRows[] = [
                                            'debit_amount' => $wht,
                                            'credit_amount' => 0,
                                            'coa_id' => $gl->wht_receivable_gl ?? $gl->wht_gl,
                                            'narration' => $narr,
                                            'journal_date' => $today,
                                            'description' => 'Monthly Placement Interest Payout',
                                            'link_id' => $d->id,
                                            'link_type' => 'FixedDeposit',
                                            'company_id' => $d->company_id,
                                            'branch_id' => $d->branch_id,
                                            'created_at' => $nowTs,
                                            'updated_at' => $nowTs,
                                            'status' => 'approved',
                                            'type' => 'debit',
                                        ];
                                    }

                                    // CR: Interest Receivable (full amount = net + WHT)
                                    $journalRows[] = [
                                        'credit_amount' => $monthlyAmount,
                                        'debit_amount' => 0,
                                        'coa_id' => $gl->interest_receivable_gl ?? $gl->interest_payable_gl,
                                        'narration' => $narr,
                                        'journal_date' => $today,
                                        'description' => 'Monthly Placement Interest Payout',
                                        'link_id' => $d->id,
                                        'link_type' => 'FixedDeposit',
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'credit',
                                    ];

                                    // Mark monthly accrual details as 'paid'
                                    InterestAccrualDetails::where('link_id', $d->id)
                                        ->where('link_type', 'FixedDeposit')
                                        ->where('month', $monthKey)
                                        ->update(['status' => 'paid']);
                                }
                            }

                            // handle maturity: if matured today or before, process according to roll_over_option
                            $maturityMinusOne = Carbon::parse($d->maturity_date)->subDay();

                            if ($maturityMinusOne->isSameDay($today) || $maturityMinusOne->lessThan($today)) {
                                Log::info("Placement EOD: processing maturity for fixed_deposit_id={$d->id}");
                                $maturityNarration = "Placement Maturity #{$d->fd_account_no}";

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

                                // decide how to process based on interest_payment_type
                                if ($d->interest_payment_type == 'end_of_contract') {
                                    Log::info("Placement EOD: processing maturity with End of Contract interest payment for fixed_deposit_id={$d->id}");

                                    $whtRate = ($d->withholding_tax_rate / 100);
                                    $wht = round($interest * $whtRate, 2);
                                    $netInterest = $interest - $wht;

                                    // Principal payout: DR Bank GL, CR Placement GL
                                    $journalRows[] = [
                                        'debit_amount' => $principal,
                                        'credit_amount' => 0,
                                        'coa_id' => $gl->bank_gl,
                                        'narration' => $maturityNarration . ' - Principal',
                                        'journal_date' => $today,
                                        'description' => 'Placement Maturity Principal Payout',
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
                                        'credit_amount' => $principal,
                                        'debit_amount' => 0,
                                        'coa_id' => $gl->control_gl,
                                        'narration' => $maturityNarration . ' - Principal',
                                        'journal_date' => $today,
                                        'description' => 'Placement Maturity Principal Payout',
                                        'link_id' => $d->id,
                                        'link_type' => 'FixedDeposit',
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'status' => 'approved',
                                        'type' => 'credit',
                                    ];

                                    // Interest payout: One transaction with 3 legs
                                    if ($interest > 0) {
                                        // DR: Bank GL (net cash received)
                                        $journalRows[] = [
                                            'debit_amount' => $netInterest,
                                            'credit_amount' => 0,
                                            'coa_id' => $gl->bank_gl,
                                            'narration' => $maturityNarration . ' - Interest',
                                            'journal_date' => $today,
                                            'description' => 'Placement Maturity Interest Payout',
                                            'link_id' => $d->id,
                                            'link_type' => 'FixedDeposit',
                                            'company_id' => $d->company_id,
                                            'branch_id' => $d->branch_id,
                                            'created_at' => $nowTs,
                                            'updated_at' => $nowTs,
                                            'status' => 'approved',
                                            'type' => 'debit',
                                        ];

                                        // DR: WHT Receivable (tax withheld by payer)
                                        if ($wht > 0) {
                                            $journalRows[] = [
                                                'debit_amount' => $wht,
                                                'credit_amount' => 0,
                                                'coa_id' => $gl->wht_receivable_gl,
                                                'narration' => $maturityNarration . ' - Interest',
                                                'journal_date' => $today,
                                                'description' => 'Placement Maturity Interest Payout',
                                                'link_id' => $d->id,
                                                'link_type' => 'FixedDeposit',
                                                'company_id' => $d->company_id,
                                                'branch_id' => $d->branch_id,
                                                'created_at' => $nowTs,
                                                'updated_at' => $nowTs,
                                                'status' => 'approved',
                                                'type' => 'debit',
                                            ];
                                        }

                                        // CR: Interest Receivable (full amount = net + WHT)
                                        $journalRows[] = [
                                            'credit_amount' => $interest,
                                            'debit_amount' => 0,
                                            'coa_id' => $gl->interest_receivable_gl,
                                            'narration' => $maturityNarration . ' - Interest',
                                            'journal_date' => $today,
                                            'description' => 'Placement Maturity Interest Payout',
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

                                    // Close the old placement
                                    $d->status = 'matured';
                                    $d->save();
                                } elseif ($d->interest_payment_type == 'upfront') {
                                    Log::info("Placement EOD: processing maturity with Upfront interest payment for fixed_deposit_id={$d->id}");
                                    // Interest was paid upfront, only return principal

                                    // Principal payout: DR Bank GL, CR Placement GL
                                    $journalRows[] = [
                                        'debit_amount' => $principal,
                                        'credit_amount' => 0,
                                        'coa_id' => $gl->bank_gl ?? $gl->control_gl,
                                        'narration' => $maturityNarration . ' - Principal',
                                        'journal_date' => $today,
                                        'description' => 'Placement Maturity Principal Payout (Upfront)',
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
                                        'credit_amount' => $principal,
                                        'debit_amount' => 0,
                                        'coa_id' => $gl->control_gl,
                                        'narration' => $maturityNarration . ' - Principal',
                                        'journal_date' => $today,
                                        'description' => 'Placement Maturity Principal Payout (Upfront)',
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


                                // Decide on roll over option
                                if ($d->roll_over_option == 'only_principal') {
                                    Log::info("Placement EOD: maturity roll_over_option=only_principal for fixed_deposit_id={$d->id}");
                                    // Interest is paid out (handled above), principal rolls into new placement

                                    // Create new placement for principal only
                                    $termDays = $d->duration_days ?? (int) Carbon::parse($d->start_date)->diffInDays(Carbon::parse($d->maturity_date), true);
                                    // Ensure termDays is always positive (minimum 1 day)
                                    if (!$termDays || $termDays <= 0) {
                                        Log::warning("Placement EOD: termDays invalid ({$termDays}) for fixed_deposit_id={$d->id}, defaulting to 30 days");
                                        $termDays = 30;
                                    }
                                    $newFd = FixedDeposit::create([
                                        'amount' => $principal,
                                        'fd_account_no' => uniqid(),
                                        'interest_rate' => $d->interest_rate,
                                        'start_date' => $today,
                                        'maturity_date' => Carbon::parse($today)->addDays($termDays)->toDateString(),
                                        'deposit_description' => 'Rollover principal only for Placement #' . $d->fd_account_no,
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'owner' => $d->owner,
                                        'owner_id' => $d->owner_id,
                                        'savings_product_id' => $d->savings_product_id,
                                        'account_type' => 'placement',
                                        'status' => 'active',
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'withholding_tax_rate' => $d->withholding_tax_rate,
                                        'roll_over_option' => $d->roll_over_option,
                                        'duration_days' => $termDays,
                                        'interest_payment_type' => $d->interest_payment_type,
                                        'user_id' => $d->user_id,
                                    ]);

                                    Log::info("Placement EOD: Created rollover placement #{$newFd->fd_account_no} for principal {$principal}");
                                } elseif ($d->roll_over_option == 'roll_over_with_interest') {
                                    Log::info("Placement EOD: maturity roll_over_option=roll_over_with_interest for fixed_deposit_id={$d->id}");
                                    // Roll principal + interest into a new placement (less WHT)

                                    $whtRate = ($d->withholding_tax_rate / 100) ?? 0.10;
                                    $wht = round($interest * $whtRate, 2);
                                    $net_interest = $interest - $wht;

                                    // WHT deducted before rollover: DR WHT Receivable, CR Interest Receivable
                                    if ($wht > 0) {
                                        $journalRows[] = [
                                            'debit_amount' => $wht,
                                            'credit_amount' => 0,
                                            'coa_id' => $gl->wht_receivable_gl ?? $gl->wht_gl,
                                            'narration' => "WHT deduction on {$maturityNarration}",
                                            'journal_date' => $today,
                                            'description' => 'WHT on Placement Interest before Rollover',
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
                                            'credit_amount' => $wht,
                                            'debit_amount' => 0,
                                            'coa_id' => $gl->interest_receivable_gl ?? $gl->interest_payable_gl,
                                            'narration' => "WHT deduction on {$maturityNarration}",
                                            'journal_date' => $today,
                                            'description' => 'WHT on Placement Interest before Rollover',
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

                                    $newPrincipalAmount = round($principal + $net_interest, 2);
                                    $termDays = $d->duration_days ?? (int) Carbon::parse($d->start_date)->diffInDays(Carbon::parse($d->maturity_date), true);
                                    // Ensure termDays is always positive (minimum 1 day)
                                    if (!$termDays || $termDays <= 0) {
                                        Log::warning("Placement EOD: termDays invalid ({$termDays}) for fixed_deposit_id={$d->id}, defaulting to 30 days");
                                        $termDays = 30;
                                    }
                                    $newFd = FixedDeposit::create([
                                        'amount' => $newPrincipalAmount,
                                        'fd_account_no' => uniqid(),
                                        'interest_rate' => $d->interest_rate,
                                        'start_date' => $today,
                                        'maturity_date' => Carbon::parse($today)->addDays($termDays)->toDateString(),
                                        'deposit_description' => $d->deposit_description . ' - Rollover principal+interest',
                                        'company_id' => $d->company_id,
                                        'branch_id' => $d->branch_id,
                                        'owner' => $d->owner,
                                        'owner_id' => $d->owner_id,
                                        'savings_product_id' => $d->savings_product_id,
                                        'account_type' => 'placement',
                                        'status' => 'active',
                                        'created_at' => $nowTs,
                                        'updated_at' => $nowTs,
                                        'withholding_tax_rate' => $d->withholding_tax_rate,
                                        'roll_over_option' => $d->roll_over_option,
                                        'duration_days' => $termDays,
                                        'interest_payment_type' => $d->interest_payment_type,
                                        'user_id' => $d->user_id,
                                    ]);

                                    Log::info("Placement EOD: Created rollover placement #{$newFd->fd_account_no} with principal+interest {$newPrincipalAmount}");
                                } else {
                                    // no_rollover or unknown -> principal and interest already paid out above
                                } // end roll over branch

                                // Mark original placement as matured
                                DB::table('fixed_deposits')->where('id', $d->id)->update([
                                    'status' => 'matured',
                                    'terminated_at' => $today,
                                    'paid_at' => $today,
                                    'updated_at' => $nowTs
                                ]);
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
                            PostJournalEntriesJob::dispatchSync($jrChunk, true, (int) $this->companyId, (string) $today, 'PLACEMENT');
                        }
                    }

                    if (!empty($savingsEvents)) {
                        app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                            'now' => $nowTs->toDateTimeString(),
                            'batch_ref' => EodBatchRef::make((int) $this->companyId, (string) $today, 'PLACEMENT', $batchRef),
                            'eod_prefix' => true,
                            'eod_company_id' => (int) $this->companyId,
                            'eod_business_date' => (string) $today,
                            'eod_module' => 'PLACEMENT',
                        ]);
                        Log::info("FD EOD: posted " . count($savingsEvents) . " savings ledger events");
                    }

                    Log::info(" FixedDepositEOD: chunk completed.");
                });

            Log::info(" FixedDepositEOD: Completed all chunks successfully in " . round(microtime(true) - $start, 2) . "s");
        } catch (\Throwable $e) {
            Log::error("FixedDepositEOD master failure: {$e->getMessage()} on line {$e->getLine()}");
            throw $e;
        }
    }
}

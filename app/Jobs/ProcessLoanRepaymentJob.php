<?php

namespace App\Jobs;

use App\Services\LoanLedgerService;
use App\Models\AccountGlMapping;
use App\Models\Loan;
use App\Models\Schedule;
use App\Models\Savings;
use App\Models\Repayment;
use App\Services\SavingsLedgerService;
use App\Support\EodBatchRef;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ProcessLoanRepaymentJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    protected array $loanIds;
    protected int $companyId;
    public int $tries = 1;
    public int $timeout = 600;

    /** @var array<int,int>|null collect exactly these installments, whatever their date (a staff-requested collection) */
    protected ?array $scheduleIds;

    public function __construct(array $loanIds, int $companyId, ?array $scheduleIds = null)
    {
        $this->loanIds = $loanIds;
        $this->companyId = $companyId;
        $this->scheduleIds = $scheduleIds;
    }

    public function handle(): void
    {
        if (method_exists(DB::class, 'disableQueryLog')) {
            DB::disableQueryLog();
        }

        if (empty($this->companyId)) {
            Log::warning('ProcessLoanRepaymentJob: missing company_id, falling back to today for business date.');
        }
        $now = business_date($this->companyId)
            ? Carbon::parse(business_date($this->companyId))
            : Carbon::now();

        // Prefetch loans (only fields needed)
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
                'total_outstanding_amount',
                'paid_principal',
                'application_id',
                'paid_interest',
                'paid_principal',
                'due_principal',
                'due_interest',
                'loan_arrears',
                'loan_duration_period',
                'number_of_repayments',
                'interest_amount',
                'days_past_due',
            ])
            ->whereIn('id', $this->loanIds)
            ->where('company_id', $this->companyId)
            ->get()
            ->keyBy('id');

        if ($loans->isEmpty()) {
            Log::info("ProcessLoanRepaymentChunkJob: no loans in chunk");
            return;
        }

        $today = now()->format('Y-m-d');
        if ($loans->isNotEmpty()) {
            $firstLoan = $loans->first(); // get the first loan
            $companyId = $firstLoan->company_id;
            $today = business_date($companyId) ?? now()->format('Y-m-d');
        }

        // Pre-compute once — avoid repeated Company::find() calls inside the per-loan loop.
        $ts = $today ? Carbon::parse($today) : Carbon::today();

        // Prefetch savings for all borrowers in chunk
        $borrowerIds = $loans->pluck('borrower_id')->unique()->filter()->values()->toArray();
        $savingsMap = Savings::withoutGlobalScopes()
            ->whereIn('borrower_id', $borrowerIds)
            ->where('company_id', $this->companyId)
            ->get()
            ->keyBy('borrower_id');

        // Prefetch borrower names to avoid lazy-loading inside the loop.
        $borrowerNames = DB::table('borrowers')
            ->whereIn('id', $borrowerIds)
            ->selectRaw('id, CONCAT(first_name, " ", last_name) as full_name')
            ->pluck('full_name', 'id');

        // Prefetch the first pending schedule per loan (due <= today)
        $schedules = Schedule::withoutGlobalScopes()
            ->select(['id', 'loan_id', 'repayment_date', 'due_amount', 'interest_repayment', 'loan_amount', 'principal_balance', 'status', 'company_id'])
            ->whereIn('loan_id', $this->loanIds)
            ->where('status', 'pending')
            ->when(
                $this->scheduleIds !== null,
                fn ($q) => $q->whereIn('id', $this->scheduleIds),
                fn ($q) => $q->whereDate('repayment_date', '=', $today),
            )
            ->orderBy('repayment_date', 'asc')
            ->get()
            ->groupBy('loan_id')
            ->map(fn($col) => $col->first());
        

        // Prefetch recent repayments for schedules in this chunk (approved & hold)
        $scheduleIds = $schedules->pluck('id')->filter()->values()->toArray();
        // dd($schedules);
        $repaymentsBySchedule = [];
        if (!empty($scheduleIds)) {
            $repays = Repayment::withoutGlobalScopes()
                ->whereIn('schedule_id', $scheduleIds)
                ->whereIn('status', ['approved', 'hold'])
                ->get()
                ->groupBy('schedule_id');
            foreach ($repays as $sid => $group) {
                $repaymentsBySchedule[$sid] = $group;
            }
        }

        // Precache GL mappings per loan_product_id and savings_product_id as needed
        $loanProductIds = $loans->pluck('loan_product_id')->unique()->filter()->values()->toArray();
        $loanGlMap = AccountGlMapping::withoutGlobalScopes()
            ->whereIn('product_id', $loanProductIds)
            ->where('product_type', 'loan')
            ->where('company_id', $this->companyId)
            ->get()
            ->keyBy('product_id');

        // We'll build per-chunk bulk arrays for tables that can be safely inserted in bulk
        // But for correctness we will perform the critical updates/inserts in per-loan transactions

        $bulkUpdates = [];
       

        // Process each loan in-memory but perform DB writes inside per-loan transaction
        foreach ($loans as $loan) {

            $externalRows = [];

            // if($loan->id==16197) dd($loan, $schedules->get($loan->id));
            // guard in case loan removed in between
            try {

                // Skip interest start not reached
                if (!empty($loan->interest_start_date) && $now->lt($loan->interest_start_date)) {
                    continue;
                }


                // get schedule for this loan (if any)
                $loanSchedule = $schedules->get($loan->id);
                if (!$loanSchedule) {
                    continue; // nothing due
                }

                // quick idempotency check: is schedule already fully paid?
                $alreadyPaidSum = array_sum(
                    ($repaymentsBySchedule[$loanSchedule->id] ?? collect())->pluck('total_amount_paid')->toArray()
                );
                if ($alreadyPaidSum >= floatval($loanSchedule->due_amount)) {
                    continue; // already handled
                }


                // find savings for borrower
                $savings = $savingsMap->get($loan->borrower_id);
                if (!$savings) {
                    Log::warning("ProcessLoanRepaymentChunkJob: missing savings for borrower {$loan->borrower_id} (loan {$loan->id})");
                    continue;
                }

                // Cache GL mapping (loan product)
                $LoanGlMapping = $loanGlMap->get($loan->loan_product_id) ?? null;
                // Cache savings product GL mapping if needed (lazy)
                $SavingGlMapping = null;
                if ($savings->savings_product_id) {
                    $SavingGlMapping = Cache::remember("gl:savings_product:{$savings->savings_product_id}:{$this->companyId}", 120, function () use ($savings) {
                        return AccountGlMapping::withoutGlobalScopes()
                            ->where('product_id', $savings->savings_product_id)
                            ->where('product_type', 'savings')
                            ->where('company_id', $savings->company_id)
                            ->first();
                    });
                }

                if (!$LoanGlMapping) {
                    Log::warning("ProcessLoanRepaymentChunkJob: GL mapping missing for Loan (loan {$loan->id})");
                    continue;
                }

                if (!$SavingGlMapping) {
                    Log::warning("ProcessLoanRepaymentChunkJob: GL mapping missing for savings  (savings {$savings->id})");
                    continue;
                }


                // local numeric values
                $savingsBalance = (float) $savings->available_balance;
                $dueAmount = (float) $loanSchedule->due_amount;
                $interestRepayment = (float) $loanSchedule->interest_repayment;
                $principalAmount = (float) $loanSchedule->loan_amount;
                $monthlyPrincipal = (!empty($loan->number_of_repayments) && (float)$loan->number_of_repayments > 0)
                    ? ((float)$loan->loan_amount / (float)$loan->number_of_repayments)
                    : $principalAmount;
                $monthlyInterest = (!empty($loan->number_of_repayments) && (float)$loan->number_of_repayments > 0)
                    ? ((float)($loan->interest_amount ?? 0) / (float)$loan->number_of_repayments)
                    : $interestRepayment;
                $isMergedSchedule = $principalAmount > $monthlyPrincipal && $interestRepayment > $monthlyInterest;
                $mergedInterest = $interestRepayment;
                $movedInterest = max(0.0, $mergedInterest - $monthlyInterest);

                // Prepare narration & reference
                $borrowerName = $borrowerNames->get($loan->borrower_id, 'Unknown');
                $narrationBase = "Loan Repayment for {$borrowerName} #{$loan->loan_account_number}";
                $reference = EodBatchRef::make((int) $this->companyId, (string) $today, 'LOAN', bin2hex(random_bytes(4)));

                // Start per-loan transaction to ensure consistency (lock rows for update)
                DB::beginTransaction();
                try {
                    // Lock savings row and loan row for update to avoid concurrent modifications
                    $savingsRow = DB::table('savings')->where('id', $savings->id)->lockForUpdate()->first();
                    $loanRow = DB::table('loans')->where('id', $loan->id)->lockForUpdate()->first();

                    // Recompute current balance after lock (in case modified)
                    $savingsBalance = (float) ($savingsRow->available_balance ?? $savingsBalance);

                    // Re-check idempotency on DB side (approved repayments sum)
                    $approvedSum = (float) DB::table('repayments')
                        ->where('schedule_id', $loanSchedule->id)
                        ->where('status', 'approved')
                        ->sum('total_amount_paid');

                    if ($approvedSum >= $dueAmount) {
                        DB::commit();
                        continue; // already processed by another worker
                    }


                    //for merged adjusted schedules, post this first

                    if ($isMergedSchedule) {
                        //Log the interest receivable
                        $externalRows[] = [
                            'coa_id' => $LoanGlMapping->interest_receivable_gl,
                            'narration' => $narrationBase,
                            'debit_amount' => $movedInterest,
                            'credit_amount' => 0,
                            'type' => 'debit',
                            'journal_date' => $ts->toDateString(),
                            'description' => $narrationBase . ' (Interest Overdue)',
                            'link_id' => $loan->id,
                            'link_type' => 'loan',
                            'company_id' => $loan->company_id,
                            'branch_id' => $loan->branch_id,
                            'batch_ref' => $reference,
                            'status' => 'approved',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        $externalRows[] = [
                            'coa_id' => $LoanGlMapping->interest_income_gl,
                            'narration' => $narrationBase,
                            'debit_amount' => 0,
                            'credit_amount' => $movedInterest,
                            'type' => 'credit',
                            'journal_date' => $ts->toDateString(),
                            'description' => $narrationBase . ' (Interest Suspense)',
                            'link_id' => $loan->id,
                            'link_type' => 'loan',
                            'company_id' => $loan->company_id,
                            'branch_id' => $loan->branch_id,
                            'batch_ref' => $reference,
                            'status' => 'approved',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

               

                    // dd($dueAmount , $savingsBalance , $interestRepayment);
                    // ------ CASE B: No money at all(cannot pay interest) ------
                    if ($dueAmount > $savingsBalance && $savingsBalance <= 0 && $savingsBalance < $interestRepayment) {
                        // No savings transactions (no debit)
                       
                        $newSavingsBalance = $savingsBalance - $principalAmount; // no change
                        $principal_hold = uniqid();

                        // pending hold repayment for principal
                        DB::table('repayments')->insert([
                            'schedule_id' => $loanSchedule->id,
                            'loan_id' => $loan->id,
                            'collection_date' => $ts->toDateString(),
                            'borrower_id' => $loan->borrower_id,
                            'collected_by' => 'system',
                            'description' => 'principal_amount',
                            'repayment_method' => 'automated',
                            'total_amount_paid' => round($principalAmount, 2),
                            'branch_id' => $loan->branch_id,
                            'company_id' => $loan->company_id,
                            'paid_interest' => 0,
                            'paid_principal' => $principalAmount,
                            'status' => 'principal_hold',
                            'receipt' => $principal_hold,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // interest: move to interest_in_suspense_gl (debit income, credit suspense)

                        $interest_hold = uniqid();
                        DB::table('repayments')->insert([
                            'schedule_id' => $loanSchedule->id,
                            'loan_id' => $loan->id,
                            'collection_date' => $ts->toDateString(),
                            'borrower_id' => $loan->borrower_id,
                            'collected_by' => 'system',
                            'description' => 'interest_amount',
                            'repayment_method' => 'automated',
                            'total_amount_paid' => round($interestRepayment, 2),
                            'branch_id' => $loan->branch_id,
                            'company_id' => $loan->company_id,
                            'paid_interest' => $interestRepayment,
                            'paid_principal' => 0,
                            'status' => 'interest_hold',
                            'receipt' => $interest_hold,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);


                        $newSavingsBalance = $newSavingsBalance - $interestRepayment; // no change


                        $paidPrincipal =  0;
                        $paidInterest =  0;
                        $duePrincipal = $principalAmount;
                        $dueInterest = $interestRepayment;

                        $updatedMetrics = calculateLoanMetrics(
                            $loan,
                            $paidPrincipal,
                            $paidInterest,
                            $duePrincipal,
                            $dueInterest,
                            $today
                        );

                        $bulkUpdates['loan_updates'][] = $updatedMetrics;

                        $bulkUpdates['schedule_updates'][] = [
                            'id' => $loanSchedule->id,
                            'due_amount' => $loanSchedule->due_amount - $paidPrincipal - $paidInterest,
                            'paid_principal' => $loanSchedule->paid_principal + $paidPrincipal,
                            'paid_interest' => $loanSchedule->paid_interest + $paidInterest,
                            'loan_id' => $loanSchedule->loan_id,
                            'interest_repayment' => $loanSchedule->interest_repayment,
                            'company_id' => $loan->company_id,
                            'repayment_date' => $loanSchedule->repayment_date,
                            'due_amount' => $loanSchedule->due_amount,
                            'principal_balance' => $loanSchedule->principal_balance,
                            'loan_amount' => $loanSchedule->loan_amount,
                            'status' => $loanSchedule->status,
                        ];

                        // Post to savings ledger service to create the necessary journal entries

                        $savingsEvents = [
                            [
                                'borrower_id' => $savings->borrower_id,
                                'savings_id' => $savings->id,
                                'direction' => 'debit',
                                'amount' => $principalAmount,
                                'loan_related' => true,
                                'principal_due' => $principalAmount,
                                'interest_due' => 0,
                                'loan_id' => $loan->id,
                                'second_leg_coa_id' => $LoanGlMapping->control_gl,
                                'transaction_date' => $ts->toDateString(),
                                'description' => $narrationBase . ' (Principal Hold Repayment)',
                                'narration' => $narrationBase,
                                'reference' => $reference,
                                'company_id' => $savings->company_id,
                                'branch_id' => $savings->branch_id,
                                'link_id' => $savings->id,
                                'link_type' => 'savings',
                                'status_id' => 'principal_hold',
                                'receipt' => $principal_hold,
                                'force_savings_debit' => true,
                            ],
                        ];

                        $savingsEvents[] = [
                            'borrower_id' => $savings->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'debit',
                            'amount' => $interestRepayment,
                            'loan_related' => true,
                            'interest_due' => $interestRepayment,
                            'principal_due' => 0,
                            'loan_id' => $loan->id,
                            'second_leg_coa_id' => $LoanGlMapping->interest_receivable_gl,
                            'transaction_date' => $ts->toDateString(),
                            'description' => $narrationBase . ' (Interest Hold Repayment)',
                            'narration' => $narrationBase,
                            'reference' => $reference,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'status_id' => 'interest_hold',
                            'receipt' => $interest_hold,
                            'force_savings_debit' => true,
                        ];

                        // dd('full interest payment', $savingsEvents ,$externalRows);

                        app(SavingsLedgerService::class)->postBatchWithExternalRows($savingsEvents, $externalRows, [
                            'skip_transaction' => false,
                            'now' => $ts->toDateTimeString(),
                            'batch_ref' => $reference,
                            'eod_prefix' => true,
                            'eod_company_id' => (int) $this->companyId,
                            'eod_business_date' => (string) $today,
                            'eod_module' => 'LOAN',
                        ]);


                        DB::commit();
                        continue;
                    }

                    // ------ CASE A: Partial Interest payment - cover part interest (interest-partial payment) ------
                    elseif ($dueAmount > $savingsBalance && $savingsBalance > 0 && $savingsBalance < $interestRepayment) {
                        //  dd('partial interest payment', $externalRows);

                        // debit savings for interest
                        $newSavingsBalance = $savingsBalance - $interestRepayment; //take everything in the account
                        $ledgerBalance = $newSavingsBalance;

                        $paidPrincipal = 0;
                        $paidInterest =  $savingsBalance;
                        $leftInterest = $interestRepayment - $paidInterest;
                        $duePrincipal = $principalAmount; //this is already due now
                        $dueInterest = $interestRepayment; //becaause it is fully paid.
                        $savingsEvents = [];


                        // Insert savings transaction (single)
                        $interest_hold = uniqid();
                        DB::table('repayments')->insert([
                            'schedule_id' => $loanSchedule->id,
                            'loan_id' => $loan->id,
                            'collection_date' => $ts->toDateString(),
                            'borrower_id' => $loan->borrower_id,
                            'collected_by' => 'system',
                            'description' => 'interest_amount',
                            'repayment_method' => 'automated',
                            'total_amount_paid' => round($leftInterest, 2),
                            'branch_id' => $loan->branch_id,
                            'company_id' => $loan->company_id,
                            'paid_interest' => $leftInterest,
                            'paid_principal' => 0,
                            'status' => 'interest_hold',
                            'receipt' => $interest_hold,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);


                        //debit the customer savings of interestRepayment
                        //debit the savings control GL of interestRepayment

                        //post paidInterest into Interest receivable 
                        //post leftInterest into Interest Overdue 
                        //post leftInterest into Interest Suspense

                        // create approved repayment for paid interest portion
                        DB::table('repayments')->insertGetId([
                            'schedule_id' => $loanSchedule->id,
                            'loan_id' => $loan->id,
                            'collection_date' => $ts->toDateString(),
                            'borrower_id' => $loan->borrower_id,
                            'collected_by' => 'system',
                            'description' => $narrationBase . ' (Paid Interest)',
                            'repayment_method' => 'automated',
                            'total_amount_paid' => round($paidInterest, 2),
                            'branch_id' => $savings->branch_id,
                            'company_id' => $savings->company_id,
                            'paid_interest' => $paidInterest,
                            'status' => 'approved',
                            'created_at' => $ts->toDateString(),
                            'updated_at' => $ts->toDateString(),
                        ]);

                        //this is the paid interest portion goes straight to Savings control GL  and interest receivable GL because it is already paid

                        $savingsEvents[] = [
                            'borrower_id' => $savings->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'debit',
                            'amount' => $paidInterest,
                            'second_leg_coa_id' => $LoanGlMapping->interest_receivable_gl,
                            'transaction_date' => $ts->toDateString(),
                            'description' => $narrationBase . ' (Paid Interest)',
                            'narration' => $narrationBase,
                            'reference' => $reference,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'link_id' =>  $savings->id,
                            'link_type' => 'savings',
                        ];



                        // Paid interest and overdue interest postings are handled via SavingsLedgerService.

                        //this the overdue principal portion
                        $principal_hold = uniqid();

                        $newSavingsBalance = $newSavingsBalance - $principalAmount; // no change

                        // pending hold repayment for principal
                        DB::table('repayments')->insert([
                            'schedule_id' => $loanSchedule->id,
                            'loan_id' => $loan->id,
                            'collection_date' => $ts->toDateString(),
                            'borrower_id' => $loan->borrower_id,
                            'collected_by' => 'system',
                            'description' => 'principal_amount',
                            'repayment_method' => 'automated',
                            'total_amount_paid' => round($principalAmount, 2),
                            'branch_id' => $loan->branch_id,
                            'company_id' => $loan->company_id,
                            'paid_interest' => 0,
                            'paid_principal' => $principalAmount,
                            'status' => 'principal_hold',
                            'receipt' => $principal_hold,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);


                        //this is interest portion hold repayment goes to interest overdue and interest suspense and interest income with second leg as interest receivable

                        $savingsEvents[] = [
                            'borrower_id' => $savings->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'debit',
                            'amount' => $leftInterest,
                            'loan_related' => true,
                            'interest_due' => $leftInterest,
                            'principal_due' => 0,
                            'loan_id' => $loan->id,
                            'second_leg_coa_id' => $LoanGlMapping->interest_receivable_gl,
                            'transaction_date' => $ts->toDateString(),
                            'description' => $narrationBase . ' (Interest Hold Repayment)',
                            'narration' => $narrationBase,
                            'reference' => $reference,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'status_id' => 'interest_hold',
                            'receipt' => $interest_hold,
                            'force_savings_debit' => true,
                        ];



                        //this is the principal portion hold repayment goes to principal overdue in SavingLedgerService
                        $savingsEvents[] = [
                            'borrower_id' => $savings->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'debit',
                            'amount' => $principalAmount,
                            'loan_related' => true,
                            'principal_due' => $principalAmount,
                            'interest_due' => 0,
                            'loan_id' => $loan->id,
                            'second_leg_coa_id' => $LoanGlMapping->control_gl,
                            'transaction_date' => $ts->toDateString(),
                            'description' => $narrationBase . ' (Principal Hold Repayment)',
                            'narration' => $narrationBase,
                            'reference' => $reference,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'link_id' =>  $savings->id,
                            'link_type' => 'savings',
                            'status_id' => 'principal_hold',
                            'receipt' => $principal_hold,
                            'force_savings_debit' => true,
                        ];

                        if (!empty($externalRows)) {
                            app(SavingsLedgerService::class)->postBatchWithExternalRows($savingsEvents, $externalRows, [
                                'skip_transaction' => false,
                                'now' => $ts->toDateTimeString(),
                                'batch_ref' => $reference,
                                'eod_prefix' => true,
                                'eod_company_id' => (int) $this->companyId,
                                'eod_business_date' => (string) $today,
                                'eod_module' => 'LOAN',
                            ]);
                        } else {
                            app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                                'skip_transaction' => false,
                                'now' => $ts->toDateTimeString(),
                                'batch_ref' => $reference,
                                'eod_prefix' => true,
                                'eod_company_id' => (int) $this->companyId,
                                'eod_business_date' => (string) $today,
                                'eod_module' => 'LOAN',
                            ]);
                        }


                        $paidPrincipal =  0;
                        $paidInterest =  $paidInterest;
                        $duePrincipal = $principalAmount;
                        $dueInterest = $interestRepayment;

                        
                        $updatedMetrics = calculateLoanMetrics(
                            $loan,
                            $paidPrincipal,
                            $paidInterest,
                            $duePrincipal,
                            $dueInterest,
                            $today
                        );

                        $bulkUpdates['loan_updates'][] = $updatedMetrics;

                        $bulkUpdates['schedule_updates'][] = [
                            'id' => $loanSchedule->id,
                            'due_amount' => $loanSchedule->due_amount - $paidPrincipal - $paidInterest,
                            'paid_principal' => $loanSchedule->paid_principal + $paidPrincipal,
                            'paid_interest' => $loanSchedule->paid_interest + $paidInterest,
                            'loan_id' => $loanSchedule->loan_id,
                            'interest_repayment' => $loanSchedule->interest_repayment,
                            'company_id' => $loan->company_id,
                            'repayment_date' => $loanSchedule->repayment_date,
                            'due_amount' => $loanSchedule->due_amount,
                            'principal_balance' => $loanSchedule->principal_balance,
                            'loan_amount' => $loanSchedule->loan_amount,
                            'status' => $loanSchedule->status,
                        ];


                        DB::commit();
                        continue;
                    }

                    // ------ CASE A: Partial payment - cover interest but not principal (interest-partial payment) ------
                    elseif ($dueAmount > $savingsBalance && $savingsBalance >= $interestRepayment) {
                        //  dd('full interest payment', $externalRows);

                        // debit savings for interest — bcmath to avoid IEEE 754 drift
                        $newSavingsBalance = (float) bcsub(sprintf('%.4f', $savingsBalance), sprintf('%.4f', $interestRepayment), 4);
                        $ledgerBalance = $newSavingsBalance;

                        $paidPrincipal = 0;
                        $paidInterest =  $interestRepayment;
                        $duePrincipal = $principalAmount; //this is already due now
                        $dueInterest = $interestRepayment; //becaause it is fully paid.
                        $savingsEvents = [];
                        $partialprincipalAmount = 0;

                        // create approved repayment for interest
                        DB::table('repayments')->insertGetId([
                            'schedule_id' => $loanSchedule->id,
                            'loan_id' => $loan->id,
                            'collection_date' => $ts->toDateString(),
                            'borrower_id' => $loan->borrower_id,
                            'collected_by' => 'system',
                            'description' => $narrationBase . ' (Paid Interest)',
                            'repayment_method' => 'automated',
                            'total_amount_paid' => round($interestRepayment, 2),
                            'branch_id' => $savings->branch_id,
                            'company_id' => $savings->company_id,
                            'paid_interest' => $interestRepayment,
                            'status' => 'approved',
                            'created_at' => $ts->toDateString(),
                            'updated_at' => $ts->toDateString(),
                        ]);


                        //goes straight to Savings control GL  and interest receivable GL because it is already paid
                        $savingsEvents[] = [
                            'borrower_id' => $savings->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'debit',
                            'amount' => round($interestRepayment, 2),
                            'second_leg_coa_id' => $LoanGlMapping->interest_receivable_gl,
                            'transaction_date' => $ts->toDateString(),
                            'description' => $narrationBase . ' (Paid Interest)',
                            'narration' => $narrationBase,
                            'reference' => $reference,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                        ];


                        //if small money remain, take it before creating hold
                        if ($newSavingsBalance > 0 && $newSavingsBalance < $principalAmount) {
                            $partialprincipalAmount = $newSavingsBalance;
                            $newSavingsBalance = (float) bcsub(sprintf('%.4f', $newSavingsBalance), sprintf('%.4f', $partialprincipalAmount), 4);

                            $paidPrincipal = $partialprincipalAmount;
                            $duePrincipal = $principalAmount; //overwrite if part principal was paid

                            //this is the paid principal portion goes straight to Savings control GL
                            //and Loan Control GL because it is already paid
                            $savingsEvents[] = [
                                'borrower_id' => $savings->borrower_id,
                                'savings_id' => $savings->id,
                                'direction' => 'debit',
                                'amount' => round($partialprincipalAmount, 2),
                                'second_leg_coa_id' => $LoanGlMapping->control_gl,
                                'transaction_date' => $ts->toDateString(),
                                'description' => $narrationBase . ' (Partially Paid Principal)',
                                'narration' => $narrationBase,
                                'reference' => $reference,
                                'company_id' => $savings->company_id,
                                'branch_id' => $savings->branch_id,
                                'link_id' =>  $savings->id,
                                'link_type' => 'savings',
                            ];


                            // create approved repayment for interest
                            DB::table('repayments')->insertGetId([
                                'schedule_id' => $loanSchedule->id,
                                'loan_id' => $loan->id,
                                'collection_date' => $ts->toDateString(),
                                'borrower_id' => $loan->borrower_id,
                                'collected_by' => 'system',
                                'description' => $narrationBase . ' (Partially Paid Principal)',
                                'repayment_method' => 'automated',
                                'total_amount_paid' => round($partialprincipalAmount, 2),
                                'branch_id' => $savings->branch_id,
                                'company_id' => $savings->company_id,
                                'paid_principal' => $partialprincipalAmount,
                                'status' => 'approved',
                                'created_at' => $ts->toDateString(),
                                'updated_at' => $ts->toDateString(),
                            ]);

                            //reduce balloon repayemnt amount
                            // update_balloon_repayment($loan, $partialprincipalAmount, 'decrease', 'principal');

                        }



                        // bcmath subtraction then sub-kobo tolerance guard.
                        // A residual < 0.005 is a schedule rounding artefact, not real money —
                        // the outstanding balance is carried as past_due_principal on the loan side.
                        $principalAmount = (float) bcsub(sprintf('%.4f', $principalAmount), sprintf('%.4f', $partialprincipalAmount), 4);
                        if ($principalAmount < 0.005) {
                            $principalAmount = 0.0;
                        }

                        if ($principalAmount > 0) {
                            $principal_hold =  uniqid();
                            // create pending (hold) repayment for principal
                            DB::table('repayments')->insert([
                                'schedule_id' => $loanSchedule->id,
                                'loan_id' => $loan->id,
                                'collection_date' => $ts->toDateString(),
                                'borrower_id' => $loan->borrower_id,
                                'collected_by' => 'system',
                                'description' => 'principal_amount',
                                'paid_interest' => 0,
                                'paid_principal' => $principalAmount,
                                'repayment_method' => 'automated',
                                'total_amount_paid' => round($principalAmount, 2),
                                'branch_id' => $loan->branch_id,
                                'company_id' => $loan->company_id,
                                'status' => 'principal_hold',
                                'receipt' => $principal_hold,
                                'created_at' => $ts->toDateString(),
                                'updated_at' => $ts->toDateString(),
                            ]);

                            $newSavingsBalance = (float) bcsub(sprintf('%.4f', $newSavingsBalance), sprintf('%.4f', $principalAmount), 4);

                            //this is the principal portion hold repayment goes to principal overdue in SavingLedgerService
                            $savingsEvents[] = [
                                'borrower_id' => $savings->borrower_id,
                                'savings_id' => $savings->id,
                                'direction' => 'debit',
                                'amount' => round($principalAmount, 2),
                                'loan_related' => true,
                                'principal_due' => round($principalAmount, 2),
                                'interest_due' => 0,
                                'loan_id' => $loan->id,
                                'second_leg_coa_id' => $LoanGlMapping->control_gl,
                                'transaction_date' => $ts->toDateString(),
                                'description' => $narrationBase . ' (Principal Hold Repayment)',
                                'narration' => $narrationBase,
                                'reference' => $reference,
                                'company_id' => $savings->company_id,
                                'branch_id' => $savings->branch_id,
                                'link_id' => $savings->id,
                                'link_type' => 'savings',
                                'status_id' => 'principal_hold',
                                'receipt' => $principal_hold,
                                'force_savings_debit' => true,
                            ];
                        }

                        $updatedMetrics = calculateLoanMetrics(
                            $loan,
                            $paidPrincipal,
                            $paidInterest,
                            $duePrincipal,
                            $dueInterest,
                            $today
                        );

                        $bulkUpdates['loan_updates'][] = $updatedMetrics;

                        $bulkUpdates['schedule_updates'][] = [
                            'id' => $loanSchedule->id,
                            'due_amount' => $loanSchedule->due_amount - $paidPrincipal - $paidInterest,
                            'paid_principal' => $loanSchedule->paid_principal + $paidPrincipal,
                            'paid_interest' => $loanSchedule->paid_interest + $paidInterest,
                            'loan_id' => $loanSchedule->loan_id,
                            'interest_repayment' => $loanSchedule->interest_repayment,
                            'company_id' => $loan->company_id,
                            'repayment_date' => $loanSchedule->repayment_date,
                            'due_amount' => $loanSchedule->due_amount,
                            'principal_balance' => $loanSchedule->principal_balance,
                            'loan_amount' => $loanSchedule->loan_amount,
                            'status' => $loanSchedule->status,
                        ];

                        app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                            'skip_transaction' => false,
                            'now' => $ts->toDateTimeString(),
                            'batch_ref' => $reference,
                            'eod_prefix' => true,
                            'eod_company_id' => (int) $this->companyId,
                            'eod_business_date' => (string) $today,
                            'eod_module' => 'LOAN',
                        ]);

                        DB::commit();
                        continue;
                    }

                    // ------ CASE C: Full payment available (savings >= dueAmount) ------
                    elseif ($savingsBalance >= $dueAmount) {

                        // First, settle any hold repayments (approve & debit savings) in chronological order
                        $pendingHoldSum = Repayment::withoutGlobalScopes()
                            ->where('borrower_id', $savings->borrower_id)
                            ->whereIn('status', ['principal_hold', 'interest_hold'])
                            ->sum('total_amount_paid');

                        if ($pendingHoldSum > 0) {

                            $savingsBalance = handlePendingHolds($savings, 'Hold Reversal', $today, $today, $savingsBalance);
                        }

                        // After processing holds, ensure enough balance to pay the schedule
                        if ($savingsBalance < $dueAmount) {
                            // Not enough after holds - treat as partial and continue (we already handled partial above earlier)
                            DB::commit();
                            continue;
                        }


                        $paidPrincipal =  $duePrincipal = $principalAmount;
                        $paidInterest = $dueInterest = $interestRepayment;
                        $savingsEvents = [];


                        // Debit savings by principal and interest via SavingsLedgerService
                    
                        $updatedMetrics = calculateLoanMetrics(
                            $loan,
                            $paidPrincipal,
                            $paidInterest,
                            $duePrincipal,
                            $dueInterest,
                            $today
                        );

                        $bulkUpdates['loan_updates'][] = $updatedMetrics;

                        $bulkUpdates['schedule_updates'][] = [
                            'id' => $loanSchedule->id,
                            'paid_principal' => $loanSchedule->paid_principal + $paidPrincipal,
                            'paid_interest' => $loanSchedule->paid_interest + $paidInterest,
                            'loan_id' => $loanSchedule->loan_id,
                            'interest_repayment' => $loanSchedule->interest_repayment,
                            'company_id' => $loan->company_id,
                            'repayment_date' => $loanSchedule->repayment_date,
                            'due_amount' => $loanSchedule->due_amount,
                            'principal_balance' => $loanSchedule->principal_balance,
                            'loan_amount' => $loanSchedule->loan_amount,
                            'status' => $loanSchedule->status,
                        ];


                        $savingsEvents[] = [
                            'borrower_id' => $savings->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'debit',
                            'amount' => $principalAmount,
                            'second_leg_coa_id' => $LoanGlMapping->control_gl,
                            'transaction_date' => $ts->toDateString(),
                            'description' => $narrationBase . ' (Principal Repayment)',
                            'narration' => $narrationBase,
                            'reference' => $reference,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                        ];


                        $savingsEvents[] = [
                            'borrower_id' => $savings->borrower_id,
                            'savings_id' => $savings->id,
                            'direction' => 'debit',
                            'amount' => $interestRepayment,
                            'second_leg_coa_id' => $LoanGlMapping->interest_receivable_gl,
                            'transaction_date' => $ts->toDateString(),
                            'description' => $narrationBase . ' (Interest Repayment)',
                            'narration' => $narrationBase,
                            'reference' => $reference,
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'link_id' =>  $savings->id,
                            'link_type' => 'savings',
                        ];


                        app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                            'skip_transaction' => false,
                            'now' => $ts->toDateTimeString(),
                            'batch_ref' => $reference,
                            'eod_prefix' => true,
                            'eod_company_id' => (int) $this->companyId,
                            'eod_business_date' => (string) $today,
                            'eod_module' => 'LOAN',
                        ]);

                        // create single approved repayment for the full due amount
                        DB::table('repayments')->insert([
                            'schedule_id' => $loanSchedule->id,
                            'loan_id' => $loan->id,
                            'collection_date' => $ts->toDateString(),
                            'borrower_id' => $loan->borrower_id,
                            'collected_by' => 'system',
                            'description' => 'Loan Repayment',
                            'repayment_method' => 'automated',
                            'total_amount_paid' => round($dueAmount, 2),
                            'branch_id' => $savings->branch_id,
                            'company_id' => $savings->company_id,
                            'status' => 'approved',
                            'paid_principal' => $principalAmount,
                            'paid_interest' => $interestRepayment,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Mark schedule completed
                        DB::table('schedules')->where('id', $loanSchedule->id)->update([
                            'status' => 'completed',
                            'updated_at' => now(),
                        ]);

                        DB::commit();
                        continue;
                    }


                    //if all the schedules are paid, mark loan as closed
                    $remainingSchedules = DB::table('schedules')
                        ->where('loan_id', $loan->id)
                        ->where('status', 'pending')
                        ->count();
                    if ($remainingSchedules == 0) {
                        $loan->update([
                            'days_past_due' => 0,
                            'loan_status' => 'closed', // closed
                            'loan_status_name' => 'Fully Paid',
                            'provision_status' => 'Performing',
                            'description' => 'Performing',
                            'loan_title' => 'Loan Closed at ' . now(),
                        ]);
                    }

                    // default: nothing matched
                    DB::commit();
                } catch (\Throwable $txEx) {
                    DB::rollBack();
                    Log::error("ProcessLoanRepaymentChunkJob: transaction failed for loan {$loan->id} - {$txEx->getMessage()}");
                    // continue to next loan; do not fail whole chunk
                    continue;
                }
            } catch (\Throwable $e) {
                Log::error("ProcessLoanRepaymentChunkJob: processing failed for loan {$loan->id} - {$e->getMessage()}");
                // continue to next loan
                continue;
            } // end per-loan try
        } // end foreach loans

        // dd(business_date(), $bulkUpdates, $principalAmount, $interestRepayment , $dueInterest, $duePrincipal);
        // Bulk insert accumulated journals at the end of chunk
        try {
            // Update loans
            if (!empty($bulkUpdates['loan_updates'])) {
                $firstRecord = $bulkUpdates['loan_updates'][0];
                $allFields = array_keys($firstRecord);
                $updateFields = array_filter($allFields, fn($field) => $field !== 'id');
                DB::table('loans')->upsert(
                    $bulkUpdates['loan_updates'],
                    ['id'],
                    array_values($updateFields)
                );
            }

            if (!empty($bulkUpdates['schedule_updates'])) {
                $firstRecord = $bulkUpdates['schedule_updates'][0];
                $allFields = array_keys($firstRecord);
                $updateFields = array_filter($allFields, fn($field) => $field !== 'id');
                DB::table('schedules')->upsert(
                    $bulkUpdates['schedule_updates'],
                    ['id'],
                    array_values($updateFields)
                );
            }
        } catch (\Throwable $je) {
            Log::error("ProcessLoanRepaymentChunkJob: bulk journal insert failed - {$je->getMessage()}");
        }

        $this->completePaidInstallments($bulkUpdates['schedule_updates'] ?? []);

        Log::info("ProcessLoanRepaymentChunkJob: completed chunk for " . count($this->loanIds) . " loans.");
    }

    /**
     * Mark an installment completed once its principal and interest are both fully paid,
     * whichever branch above collected it, and close any loan left with nothing pending.
     * Installments still carrying a principal or interest hold stay pending.
     *
     * @param array<int, array<string, mixed>> $scheduleUpdates
     */
    private function completePaidInstallments(array $scheduleUpdates): void
    {
        $scheduleIds = array_values(array_unique(array_filter(array_column($scheduleUpdates, 'id'))));
        if (empty($scheduleIds)) {
            return;
        }

        try {
            $paid = DB::table('schedules as s')
                ->whereIn('s.id', $scheduleIds)
                ->where('s.status', 'pending')
                ->whereRaw('ROUND(s.paid_principal + s.paid_interest, 2) >= ROUND(s.loan_amount + s.interest_repayment, 2)')
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))->from('repayments as r')
                        ->whereColumn('r.schedule_id', 's.id')
                        ->whereIn('r.status', ['principal_hold', 'interest_hold']);
                })
                ->get(['s.id', 's.loan_id']);

            if ($paid->isEmpty()) {
                return;
            }

            DB::table('schedules')->whereIn('id', $paid->pluck('id'))->update([
                'status' => 'completed',
                'updated_at' => now(),
            ]);

            foreach ($paid->pluck('loan_id')->unique() as $loanId) {
                $pending = DB::table('schedules')->where('loan_id', $loanId)->where('status', 'pending')->count();
                if ($pending === 0) {
                    DB::table('loans')->where('id', $loanId)->update([
                        'days_past_due' => 0,
                        'loan_status' => 'closed',
                        'loan_status_name' => 'Fully Paid',
                        'provision_status' => 'Performing',
                        'description' => 'Performing',
                        'loan_title' => 'Loan Closed at ' . now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::error("ProcessLoanRepaymentChunkJob: completing paid installments failed - {$e->getMessage()}");
        }
    }
}

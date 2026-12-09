<?php

namespace App\Http\Controllers;

use App\Models\Savings;
use App\Models\Journal;
use App\Models\SavingsTransaction;
use App\Models\AccountGlMapping;
use App\Models\InterestAccrual;
use App\Models\Loan;
use App\Models\JournalEntry;
use App\Models\InterestAccrualDetails;
use App\Models\Schedule;
use App\Models\Repayment;
use App\Models\FixedDeposit;
use App\Models\LoanAccountTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Borrower;
use App\Models\User;

use App\Services\ChartOfAccountService;
use App\Services\FileUploadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Aws\Rekognition\RekognitionClient;
use Illuminate\Support\Facades\Storage;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CronController extends Controller
{
    public function processInterest()
    {
        try {

            DB::transaction(function () {

                //BEGIN SAVINGS ACCRUALS PROCESSING
                {
                    // Get all active savings accounts with available balance
                    $savingsAccounts = Savings::where('status', 'active')
                        ->where('available_balance', '>', 0)
                        ->get();

                    if ($savingsAccounts->count() == 0) {
                        return response()->json(['success' => true, 'message' => 'No savings accounts found']);
                    }

                    foreach ($savingsAccounts as $savings) {
                        // Skip accounts below minimum balance for interest
                        if ($savings->available_balance < $savings->minimum_balance_for_interest) {
                            continue;
                        }
                        // Skip accounts with zero or null interest rate
                        if ($savings->interest_rate_per_annum == 0 || $savings->interest_rate_per_annum == null || $savings->interest_rate_per_annum == '') {
                            continue;
                        }

                        // Calculate daily interest
                        $interestRate = $savings->interest_rate_per_annum / 100;
                        $dailyInterest = ($savings->available_balance * $interestRate) / 365;

                        // Get GL mappings
                        $glMapping = AccountGlMapping::where('product_id', $savings->savings_product_id)
                            ->where('product_type', 'savings')
                            ->first();

                        if (!$glMapping) {
                            continue;
                        }

                        // Check if interest already accrued today
                        $existingAccrual = InterestAccrual::where('link_id', $savings->id)
                            ->where('link_type', 'savings')
                            ->whereDate('last_accrual_date', now())
                            ->first();

                        if ($existingAccrual) {
                            continue;
                        }

                        // Fetch previous accrual record (if any)
                        $previousAccrual = InterestAccrual::where('link_id', $savings->id)
                            ->where('link_type', 'savings')
                            ->latest('last_accrual_date')
                            ->first();

                        // Calculate new values based on previous accruals
                        $previousTotalAccruedInterest = $previousAccrual ? $previousAccrual->daily_accrued_interest : 0;
                        $previousNoOfDays = $previousAccrual ? $previousAccrual->no_of_days : 0;

                        $newTotalAccruedInterest = $previousTotalAccruedInterest + $dailyInterest;
                        $newNoOfDays = $previousNoOfDays + 1;

                        // Update or create in interest_accruals table
                        $interestAccrual = InterestAccrual::updateOrCreate(
                            ['link_id' => $savings->id, 'link_type' => 'savings'],
                            [
                                'borrower_id' => $savings->borrower_id,
                                'start_date' => $previousAccrual ? $previousAccrual->start_date : now(),
                                'interest_per_annum' => $dailyInterest * 365,
                                'interest_per_day' => $dailyInterest,
                                'daily_accrued_interest' => $newTotalAccruedInterest,
                                'company_id' => $savings->company_id,
                                'branch_id' => $savings->branch_id,
                                'no_of_days' => $newNoOfDays,
                                'last_accrual_date' => now(),
                                'status' => 'pending',
                            ]
                        );

                        // Insert into new savings_interest_accruals breakdown table
                        InterestAccrualDetails::create([
                            'link_id' => $savings->id,
                            'link_type' => 'savings',
                            'borrower_id' => $savings->borrower_id,
                            'balance' => $savings->available_balance,
                            'daily_accrued_interest' => $dailyInterest,
                            'total_accrued_interest' => $newTotalAccruedInterest,
                            'interest_rate_per_annum' => $savings->interest_rate_per_annum ?? 0,
                            'no_of_days' => $newNoOfDays,
                            'accrual_date' => now(),
                            'month' => now()->format('Y-m'), // YYYY-MM format
                            'company_id' => $savings->company_id,
                            'branch_id' => $savings->branch_id,
                            'status' => 'pending',
                        ]);

                        // Create journal entry
                        $chartOfAccountService = new ChartOfAccountService;
                        $narration = 'Daily Interest - ' . $savings->account_number .  " - " . $savings->borrower->first_name . " " . $savings->borrower->last_name;
                        $chartOfAccountService->addJournalEntry(
                            $dailyInterest,
                            $glMapping->interest_expense_gl,
                            $glMapping->interest_payable_gl,
                            $narration,
                            now(),
                            'InterestAccrual',
                            $savings->id,
                            'savings',
                            $savings->id,
                            'savings'
                        );
                    }
                }
                //END OF SAVINGS ACCRUALS PROCESSING


                //PROCESS LOANS
                {
                    //Get all active loans
                    $loans = Loan::where('loan_status_name', ['Open', 'current'])
                        ->where('loan_amount', '>', 0)
                        ->get();

                    $today = Carbon::today();

                    if ($loans->count() == 0) {
                        return response()->json(['success' => true, 'message' => 'No loans found']);
                    }

                    foreach ($loans as $loan) {

                        //1 Accrue loan interest.
                        //2 Process due repayments (full, partial, or overdue).
                        //3 Apply penalties for missed payments.
                        //4 Move non-performing loans to higher-risk categories.

                        // Skip loans in grace period
                        if ($loan->interest_start_date != null && Carbon::now()->lt($loan->interest_start_date)) {
                            continue;
                        }

                        // Calculate daily interest
                        //check if repayment_cycle is monthly, weekly, daily to know how to calculate daily interest
                        if ($loan->repayment_cycle == 'monthly') {
                            $interestRate = $loan->loan_interest_rate / 100; // Monthly interest rate
                            $dailyInterest = ($loan->loan_amount * $interestRate) / 30;
                            $interest_rate_per_annum = $interestRate * 12;
                        } elseif ($loan->repayment_cycle == 'weekly') {
                            $interestRate = $loan->loan_interest_rate / 100; // Weekly interest rate
                            $dailyInterest = ($loan->loan_amount * $interestRate) / 7;
                            $interest_rate_per_annum = $interestRate * 52;
                        } elseif ($loan->repayment_cycle == 'daily') {
                            $interestRate = $loan->loan_interest_rate / 100; // Daily interest rate
                            $dailyInterest = ($loan->loan_amount * $interestRate);
                            $interest_rate_per_annum = $interestRate * 365;
                        } else {
                            $interestRate = $loan->loan_interest_rate / 100; // Default to Monthly interest rate
                            $dailyInterest = ($loan->loan_amount * $interestRate) / 30;
                            $interest_rate_per_annum = $interestRate * 12;
                        }


                        $savings = Savings::where('borrower_id', $loan->borrower_id)->first();
                        if (!$savings) continue;

                        // Fetch Loan GL Mapping
                        $LoanGlMapping = AccountGlMapping::where("product_id", $loan->loan_product_id)
                            ->where("product_type", "loan")
                            ->first();

                        $SavingGlMapping = AccountGlMapping::where("product_id", $savings->savings_product_id)->where("product_type", "savings")->first();


                        if (!$LoanGlMapping) {
                            continue;
                        }


                        //PROCESS LOAN ACCRUALS
                        {

                            $this->processLoanAccrual($loan);
                        }


                        //PROCESS LOAN REPAYMENT
                        {

                            if ($loan) {
                                // Fetch the first pending loan schedule
                                $loanSchedule = Schedule::where("loan_id", $loan->id)
                                    ->where("status", "pending")
                                    ->whereDate("repayment_date", "<=", now()) // Only pick schedules that are due
                                    ->first();

                                // if($loanSchedule) dd($loanSchedule);

                                $savingsbalance = $savings->available_balance;

                                if ($LoanGlMapping && $SavingGlMapping && $loanSchedule) {
                                    Log::info('' . $loan->loan_account_number . ' - Processing Loan Repayment');


                                    if ($loanSchedule && $loanSchedule->due_amount > $savingsbalance  && $savingsbalance >= $loanSchedule->interest_repayment) {
                                        //If the customer has partial moeny to pay and savings balance can pay interest
                                        Log::info('' . $loan->loan_account_number . ' - Customer has partial money to pay');
                                        // Take the Interest first and then send principal to principal overdue
                                        // Debit the customer savings account
                                        $savingsAccount = new SavingsTransaction();
                                        $savingsAccount->borrower_id = $savings->borrower_id;
                                        $savingsAccount->savings_id = $savings->id;
                                        $savingsAccount->transaction_type = 'debit';
                                        $savingsAccount->transaction_amount = $loanSchedule->interest_repayment;
                                        $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                                        $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                                        $savingsAccount->transaction_description = 'Loan Interest Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;
                                        // $savingsAccount->coa_id = $SavingGlMapping->control_gl;
                                        $savingsAccount->balance =  $savingsbalance - $loanSchedule->interest_repayment;
                                        $savingsAccount->debit = $loanSchedule->interest_repayment;
                                        $savingsAccount->company_id = $savings->company_id;
                                        $savingsAccount->branch_id = $savings->branch_id;
                                        $savingsAccount->save();

                                        //update the savings account balance
                                        $savings->available_balance = $savingsbalance - $loanSchedule->interest_repayment;
                                        $savings->ledger_balance =  $savingsbalance - $loanSchedule->interest_repayment;
                                        $savings->save();

                                        //Make A Journal Entry
                                        //Debit the customer savings account of the interest amount and credit income receivables
                                        $chartOfAccountService = new ChartOfAccountService;
                                        $narration = 'Loan Interest Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;

                                        $chartOfAccountService->addJournalEntry($loanSchedule->interest_repayment, $SavingGlMapping->control_gl, $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $savings->id, 'savings',  $loan->id, 'loan');

                                        //log repayment for the interest paid
                                        $repayment = Repayment::create([
                                            "schedule_id" => $loanSchedule->id,
                                            "loan_id" => $loan->id,
                                            "collection_date" => now(),
                                            "borrower_id" => $loan->borrower_id,
                                            "collected_by" => 'system',
                                            "description" => $narration,
                                            "repayment_method" => 'automated',
                                            "total_amount_paid" => convertFloat($loanSchedule->interest_repayment),
                                            "branch_id" => $savings->branch_id,
                                            "company_id" => $savings->company_id,
                                            'status' => 'approved'
                                        ]);

                                        //then treat principal as if customer has no money
                                        //Debit the Principal Overdue	Credit the Loan account
                                        // Credit the customer loan account
                                        $loanAccount = new LoanAccountTransaction();
                                        $loanAccount->loan_id = $loan->id;
                                        $loanAccount->transaction_type = 'Repayment';
                                        $loanAccount->amount = $loanSchedule->loan_amount;
                                        $loanAccount->transaction_date = now();
                                        $loanAccount->reference = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                        $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;  // Debit the control GL account
                                        $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;   // Credit the customer savings account
                                        $loanAccount->balance_after += $loanSchedule->loan_amount;
                                        $loanAccount->company_id = $loan->company_id;
                                        $loanAccount->branch_id = $loan->branch_id;
                                        $loanAccount->save();

                                        $chartOfAccountService->addJournalEntry($loanSchedule->loan_amount, $LoanGlMapping->principal_overdue_gl, $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $loan->id, 'loan');

                                        //create a pending repayment that will be released when customer has money
                                        $repayment = Repayment::create([
                                            "schedule_id" => $loanSchedule->id,
                                            "loan_id" => $loan->id,
                                            "collection_date" => now(),
                                            "borrower_id" => $loan->borrower_id,
                                            "collected_by" => 'system',
                                            "description" => 'Principal Overdue',
                                            "repayment_method" => 'automated',
                                            "total_amount_paid" => convertFloat($loanSchedule->loan_amount),
                                            "branch_id" => $loan->branch_id,
                                            "company_id" => $loan->company_id,
                                            'status' => 'hold'
                                        ]);
                                    } elseif ($loanSchedule && $loanSchedule->due_amount > convertFloat($savingsbalance) && $savingsbalance < convertFloat($loanSchedule->interest_repayment)) {
                                        //Customer has no money at all to pay and cannot even pay interest
                                        Log::info('' . $loan->loan_account_number . ' - Customer has no money to pay');
                                        // Credit the customer loan account
                                        $loanAccount = new LoanAccountTransaction();
                                        $loanAccount->loan_id = $loan->id;
                                        $loanAccount->transaction_type = 'Repayment';
                                        $loanAccount->amount = $loanSchedule->loan_amount;
                                        $loanAccount->transaction_date = now();
                                        $loanAccount->reference = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                        $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;  // Debit the control GL account
                                        $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;   // Credit the customer savings account
                                        $loanAccount->balance_after += $loanSchedule->loan_amount;
                                        $loanAccount->company_id = $loan->company_id;
                                        $loanAccount->branch_id = $loan->branch_id;
                                        $loanAccount->save();

                                        //Make A Journal Entry
                                        $chartOfAccountService = new ChartOfAccountService;
                                        $narration = 'Loan Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;

                                        // Debit the Principal Overdue	Credit the Loan account
                                        $chartOfAccountService->addJournalEntry($loanSchedule->loan_amount, $LoanGlMapping->principal_overdue_gl, $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $loan->id, 'loan');

                                        //create a pending repayment that will be released when customer has money
                                        $repayment = Repayment::create([
                                            "schedule_id" => $loanSchedule->id,
                                            "loan_id" => $loan->id,
                                            "collection_date" => now(),
                                            "borrower_id" => $loan->borrower_id,
                                            "collected_by" => 'system',
                                            "description" => 'Principal-Overdue',
                                            "repayment_method" => 'automated',
                                            "total_amount_paid" => convertFloat($loanSchedule->loan_amount),
                                            "branch_id" => $loan->branch_id,
                                            "company_id" => $loan->company_id,
                                            'status' => 'hold'
                                        ]);

                                        // Debit interest income (Specific Product)	Credit the interest in suspense  (Specific Product)
                                        $chartOfAccountService->addJournalEntry(convertFloat($loanSchedule->interest_repayment), $LoanGlMapping->interest_income_gl, $LoanGlMapping->interest_in_suspense_gl, $narration, now(), 'Repayment', $loan->id, 'loan');

                                        //create a pending repayment that will be released when customer has money
                                        $repayment = Repayment::create([
                                            "schedule_id" => $loanSchedule->id,
                                            "loan_id" => $loan->id,
                                            "collection_date" => now(),
                                            "borrower_id" => $loan->borrower_id,
                                            "collected_by" => 'system',
                                            "description" => 'Income-Suspense-overdue-receivable',
                                            "repayment_method" => 'automated',
                                            "total_amount_paid" => convertFloat($loanSchedule->interest_repayment),
                                            "branch_id" => $loan->branch_id,
                                            "company_id" => $loan->company_id,
                                            'status' => 'hold'
                                        ]);

                                        // Debit interest overdue  (Specific Product)	Credit interest receivable  (Specific Product)
                                        $chartOfAccountService->addJournalEntry(convertFloat($loanSchedule->interest_repayment), $LoanGlMapping->interest_overdue_gl, $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $loan->id, 'loan');
                                    } elseif ($loanSchedule && $savingsbalance >= convertFloat($loanSchedule->due_amount)) {
                                        //customer has full money to pay
                                        //check if there is pending repayment in overdue or suspense, if yes, reverse those ones first
                                        Log::info('' . $loan->loan_account_number . ' - Customer has full money to pay');

                                        $hold_repayment = Repayment::where('borrower_id', $loan->borrower_id)->where('status', 'hold')->get();
                                        if ($hold_repayment->isNotEmpty()) {
                                            foreach ($hold_repayment as $hold) {
                                                //debit the customer savings account and approve repayment
                                                Log::info('' . $loan->loan_account_number . ' - Processing Pending Repayment for hold repayment #' . $hold->id);

                                                //To repay Principal 	 Debit the customer savings account	Credit the principal overdue
                                                if ($hold->description == 'Principal Overdue') {
                                                    // Debit the customer savings account
                                                    $savingsAccount = new SavingsTransaction();
                                                    $savingsAccount->borrower_id = $savings->borrower_id;
                                                    $savingsAccount->savings_id = $savings->id;
                                                    $savingsAccount->transaction_type = 'debit';
                                                    $savingsAccount->transaction_amount = $hold->total_amount_paid;
                                                    $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                                                    $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                                                    $savingsAccount->transaction_description = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                                    // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                                                    $savingsAccount->balance =  $savingsbalance - $hold->total_amount_paid;
                                                    $savingsAccount->debit = $hold->total_amount_paid;
                                                    $savingsAccount->company_id = $savings->company_id;
                                                    $savingsAccount->branch_id = $savings->branch_id;
                                                    $savingsAccount->save();

                                                    //update the savings account balance
                                                    $savings->available_balance = $savingsbalance - $hold->total_amount_paid;
                                                    $savings->ledger_balance =  $savingsbalance - $hold->total_amount_paid;
                                                    $savings->save();


                                                    //Make A Journal Entry
                                                    $chartOfAccountService = new ChartOfAccountService;
                                                    $narration = 'Loan Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;
                                                    //($amount, $debit_coa_id, $credit_coa_id, $narration, $date,  $category, $debit_link_id=null, $debit_link_type=null , $credit_link_id=null, $credit_link_type=null, $tax_rate=0)
                                                    $chartOfAccountService->addJournalEntry($hold->total_amount_paid, $SavingGlMapping->control_gl, $LoanGlMapping->principal_overdue_gl, $narration, now(), 'Repayment', $savings->id, 'savings',  $loan->id, 'loan');

                                                    //approve the repayment
                                                    $hold->status = 'approved';
                                                    $hold->save();
                                                }

                                                if ($hold->description == 'Income-Suspense-overdue-receivable') {

                                                    //To repay interest: Debit interest in suspense (Specific Product)	 Credit interest income  (Specific Product)

                                                    $chartOfAccountService = new ChartOfAccountService;
                                                    $narration = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                                    $chartOfAccountService->addJournalEntry($hold->total_amount_paid, $LoanGlMapping->interest_in_suspense_gl, $LoanGlMapping->interest_income_gl, $narration, now(), 'Repayment', $loan->id, 'loan');


                                                    // To repay interest	Debit the customer savings account.	Credit interest overdue
                                                    // Debit the customer savings account
                                                    $savingsAccount = new SavingsTransaction();
                                                    $savingsAccount->borrower_id = $savings->borrower_id;
                                                    $savingsAccount->savings_id = $savings->id;
                                                    $savingsAccount->transaction_type = 'debit';
                                                    $savingsAccount->transaction_amount = $hold->total_amount_paid;
                                                    $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                                                    $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                                                    $savingsAccount->transaction_description = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                                    // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                                                    $savingsAccount->balance =  $savingsbalance - $hold->total_amount_paid;
                                                    $savingsAccount->debit = $hold->total_amount_paid;
                                                    $savingsAccount->company_id = $savings->company_id;
                                                    $savingsAccount->branch_id = $savings->branch_id;
                                                    $savingsAccount->save();

                                                    //update the savings account balance
                                                    $savings->available_balance = $savingsbalance - $hold->total_amount_paid;
                                                    $savings->ledger_balance =  $savingsbalance - $hold->total_amount_paid;
                                                    $savings->save();

                                                    $chartOfAccountService = new ChartOfAccountService;
                                                    $narration = 'Loan Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;
                                                    $chartOfAccountService->addJournalEntry($hold->total_amount_paid, $SavingGlMapping->control_gl, $LoanGlMapping->interest_overdue_gl, $narration, now(), 'Repayment', $savings->id, 'savings',  $loan->id, 'loan');

                                                    //approve the repayment
                                                    $hold->status = 'approved';
                                                    $hold->save();
                                                }
                                            }
                                        } else {
                                            Log::info('' . $loan->loan_account_number . ' - Customer has full money, process repayment normally');
                                            //customer has full money to pay
                                            // Credit the customer loan account
                                            $loanAccount = new LoanAccountTransaction();
                                            $loanAccount->loan_id = $loan->id;
                                            $loanAccount->transaction_type = 'Repayment';
                                            $loanAccount->amount = $loanSchedule->loan_amount;
                                            $loanAccount->transaction_date = now();
                                            $loanAccount->reference = 'Loan Principal Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;
                                            $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;  // Debit the control GL account
                                            $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;   // Credit the customer savings account
                                            $loanAccount->balance_after += $loanSchedule->loan_amount;
                                            $loanAccount->company_id = $savings->company_id;
                                            $loanAccount->branch_id = $savings->branch_id;
                                            $loanAccount->save();


                                            // Debit the customer savings account
                                            $savingsAccount = new SavingsTransaction();
                                            $savingsAccount->borrower_id = $savings->borrower_id;
                                            $savingsAccount->savings_id = $savings->id;
                                            $savingsAccount->transaction_type = 'debit';
                                            $savingsAccount->transaction_amount = $loanSchedule->loan_amount;
                                            $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                                            $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                                            $savingsAccount->transaction_description = 'Loan Principal Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;
                                            // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                                            $savingsAccount->balance =  $savingsbalance - $loanSchedule->loan_amount;
                                            $savingsAccount->debit = $loanSchedule->loan_amount;
                                            $savingsAccount->company_id = $savings->company_id;
                                            $savingsAccount->branch_id = $savings->branch_id;
                                            $savingsAccount->save();

                                            //update the savings account balance
                                            $savings->available_balance = $savingsbalance - $loanSchedule->loan_amount;
                                            $savings->ledger_balance =  $savingsbalance - $loanSchedule->loan_amount;
                                            $savings->save();

                                            //reduce the savings balance
                                            $savingsbalance -= $loanSchedule->loan_amount;

                                            //Make A Journal Entry
                                            $chartOfAccountService = new ChartOfAccountService;
                                            $narration = 'Loan Principal Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;

                                            $chartOfAccountService->addJournalEntry($loanSchedule->loan_amount, $SavingGlMapping->control_gl, $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $savings->id, 'savings',  $loan->id, 'loan');


                                            //Pay the interest
                                            // Credit the interest receivable for this Loan product
                                            // Debit the customer savings account

                                            $savingsAccount = new SavingsTransaction();
                                            $savingsAccount->borrower_id = $savings->borrower_id;
                                            $savingsAccount->savings_id = $savings->id;
                                            $savingsAccount->transaction_type = 'debit';
                                            $savingsAccount->transaction_amount = $loanSchedule->interest_repayment;
                                            $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                                            $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                                            $savingsAccount->transaction_description = 'Loan Interest Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;
                                            // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                                            $savingsAccount->balance =  $savingsbalance - $loanSchedule->interest_repayment;
                                            $savingsAccount->debit = $loanSchedule->interest_repayment;
                                            $savingsAccount->company_id = $savings->company_id;
                                            $savingsAccount->branch_id = $savings->branch_id;
                                            $savingsAccount->save();

                                            //update the savings account balance
                                            $savings->available_balance = $savingsbalance - $loanSchedule->interest_repayment;
                                            $savings->ledger_balance =  $savingsbalance - $loanSchedule->interest_repayment;
                                            $savings->save();

                                            //Make A Journal Entry
                                            $chartOfAccountService = new ChartOfAccountService;
                                            $narration = 'Loan Interest Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;

                                            $chartOfAccountService->addJournalEntry($loanSchedule->interest_repayment, $SavingGlMapping->control_gl, $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $savings->id, 'savings');


                                            //create a repayment
                                            $repayment = Repayment::create([
                                                "schedule_id" => $loanSchedule->id,
                                                "loan_id" => $loan->id,
                                                "collection_date" => now(),
                                                "borrower_id" => $loan->borrower_id,
                                                "collected_by" => 'system',
                                                "description" => 'Loan Repayment',
                                                "repayment_method" => 'automated',
                                                "total_amount_paid" => convertFloat($loanSchedule->due_amount),
                                                "branch_id" => $savings->branch_id,
                                                "company_id" => $savings->company_id,
                                                'status' => 'approved'
                                            ]);

                                            $loanSchedule->status = 'completed';
                                            $loanSchedule->save();
                                        }

                                        Log::info('' . $loan->loan_account_number . ' - Loan Repayment Processed Successfully');
                                    }
                                }


                                //update schedule status, if all repayments for that schedule is fully paid
                                if ($loanSchedule) {
                                    // Update schedule status if fully paid
                                    $allRepaymentsForThisSchedule = Repayment::where("schedule_id", $loanSchedule->id)->where('status', 'approved')->sum("total_amount_paid");
                                    if ($allRepaymentsForThisSchedule >= $loanSchedule->due_amount) {
                                        $loanSchedule->status = "completed";
                                        $loanSchedule->save();
                                    }
                                }
                            }


                            // Update loan metrics after repayment
                            $totalPaid = Repayment::where("loan_id", $loan->id)->sum("total_amount_paid");
                            $balanceDue = max(0, $loan->total_outstanding_amount - $totalPaid);

                            // Update loan status if fully paid
                            $loanStatus = $balanceDue == 0 ? "fully paid" : "open";


                            // === NEW SECTION: Update PAR metrics after repayment ===
                            $pastDuePrincipal = Schedule::where("loan_id", $loan->id)
                                ->where("status", "pending")
                                ->where("repayment_date", "<", now())
                                ->sum("loan_amount");

                            $pastDueInterest = Schedule::where("loan_id", $loan->id)
                                ->where("status", "pending")
                                ->where("repayment_date", "<", now())
                                ->sum("interest_repayment");

                            $dueInterest = Schedule::where("loan_id", $loan->id)
                                ->where("status", "pending")
                                ->where("repayment_date", ">=", now())
                                ->sum("interest_repayment");

                            $nextRepaymentDate = Schedule::where("loan_id", $loan->id)
                                ->where("status", "pending")
                                ->orderBy("repayment_date", "asc")
                                ->value("repayment_date");

                            $pastDueDate = Schedule::where("loan_id", $loan->id)
                                ->where("status", "pending")
                                ->where("repayment_date", "<", now())
                                ->orderBy("repayment_date", "asc")
                                ->value("repayment_date");

                            $lastRepayment = Repayment::where("loan_id", $loan->id)
                                ->where("status", "approved")
                                ->orderBy("collection_date", "desc")
                                ->first();

                            $lastPaymentAmount = $lastRepayment?->total_amount_paid ?? 0;
                            $lastPaymentDate   = $lastRepayment?->collection_date;

                            $totalOutstandingPrincipal = $loan->principal_balance + $pastDuePrincipal;

                            // Save computed metrics into loan
                            Loan::withoutPastDueGuard(function () use (
                                $loan,
                                $pastDuePrincipal,
                                $pastDueInterest,
                                $dueInterest,
                                $totalOutstandingPrincipal,
                                $pastDueDate,
                                $lastPaymentAmount,
                                $lastPaymentDate,
                                $nextRepaymentDate,
                                $totalPaid,
                                $balanceDue,
                                $loanStatus
                            ) {
                                $loan->update([
                                    "past_due_principal"          => $pastDuePrincipal,
                                    "past_due_interest"           => $pastDueInterest,
                                    "due_interest"                => $dueInterest,
                                    "total_outstanding_principal" => $totalOutstandingPrincipal,
                                    "past_due_date"               => $pastDueDate,
                                    "last_payment_amount"         => $lastPaymentAmount,
                                    "last_repayment"              => $lastPaymentDate,
                                    "next_repayment_date"         => $nextRepaymentDate,
                                    "paid_principal"              => $totalPaid,
                                    "principal_balance"           => $balanceDue,
                                    "status"                      => $loanStatus, // Update the status
                                ]);
                            });
                        }


                        //HANDLE LOAN PROVISIONING STATUS
                        {
                            $isFullyPaid = true;
                            $hasDueToday = false;
                            $hasMissedRepayment = false;
                            $hasArrears = false;
                            $pastMaturity = false;

                            $today = Carbon::today();
                            $earliestMissedRepaymentDate = null;

                            foreach ($loan->Schedules as $schedule) {
                                $repaymentStatus = $schedule->status;
                                $repaymentDate = Carbon::parse($schedule->repayment_date);
                                Log::info('Processing Loan Provisioning Status for Loan #' . $loan->loan_account_number . ' - Repayment Date: ' . $repaymentDate->toDateString() . ' - Status: ' . $repaymentStatus);

                                // Condition 1: Check if fully paid
                                if ($repaymentStatus !== 'completed') {
                                    $isFullyPaid = false;
                                }

                                // Condition 2: Check if any repayment is due today
                                if ($repaymentDate->isToday() && $repaymentStatus === 'pending') {
                                    $hasDueToday = true;
                                }

                                // Condition 3: Check for missed repayments (7-day overdue and still pending)
                                if ($repaymentDate->lessThan($today) && (int) $repaymentDate->diffInDays($today, true) <= 7 && $repaymentStatus === 'pending') {
                                    $hasMissedRepayment = true;
                                }

                                // Condition 4: Check for arrears (partial payment but not fully paid)
                                $scheduleRepayments = $loan->Repayments->where('schedule_id', $schedule->id);
                                if ($scheduleRepayments) {
                                    $totalPaidForSchedule = $scheduleRepayments->sum('due_amount');
                                    if ($repaymentDate->lessThan($today) && $totalPaidForSchedule > 0 && $totalPaidForSchedule < $schedule->due_amount) {
                                        $hasArrears = true;
                                    }
                                }

                                // Track the earliest missed repayment date
                                if ($repaymentDate->lessThan(Carbon::today()) && $repaymentStatus === 'pending') {
                                    if (!$earliestMissedRepaymentDate || $repaymentDate->lessThan($earliestMissedRepaymentDate)) {
                                        $earliestMissedRepaymentDate = $repaymentDate;
                                    }
                                }
                            }

                            // Condition 5: Check for past maturity
                            if ($loan->maturity_date && Carbon::parse($loan->maturity_date)->lessThan($today) && !$isFullyPaid) {
                                $pastMaturity = true;
                            }

                            // **Assign loan status based on highest severity**
                            if ($pastMaturity) {
                                $loan->loan_status = 30; // Past Maturity
                                $loan->loan_status_name = 'Past Maturity';
                            } elseif ($hasArrears) {
                                $loan->loan_status = 29; // Arrears
                                $loan->loan_status_name = 'Arrears';
                            } elseif ($hasMissedRepayment) {
                                $loan->loan_status = 28; // Missed Repayment
                                $loan->loan_status_name = 'Missed Repayment';
                            } elseif ($hasDueToday) {
                                $loan->loan_status = 27; // Due Today
                                $loan->loan_status_name = 'Due Loan';
                            } elseif ($isFullyPaid) {
                                $loan->loan_status = 25; // Fully Paid
                                $loan->loan_status_name = 'Fully Paid';
                            } else {
                                $loan->loan_status = 21; // Still Open
                                $loan->loan_status_name = 'Open';
                            }



                            //SET THE Loan Provisioning status
                            // If a missed repayment exists, calculate days past due
                            if ($earliestMissedRepaymentDate) {
                                $daysPastDue = (int) $earliestMissedRepaymentDate->diffInDays(Carbon::today(), true);
                                $loan->days_past_due = $daysPastDue;
                                $loan->past_due = true;
                            } else {
                                $loan->days_past_due =  $daysPastDue = 0;
                                $loan->past_due = false;
                            }

                            //if daysoverdue -
                            /*
                            0 Days Overdue - Performing
                            1 - 30 : Pass and watch
                            31 - 60 : Substandard
                            61 - 90 : Doubtful
                            > 90 : Lost

                            */

                            /*
                            Principal Bal - principal yet to fall due,
                            Past due principal - that is due and unpaid
                            Total outstanding principal - principal bal + past due principal

                            Past due interest - interest yet to fall due
                            Due

                            */

                            /* = Posting is done once a month -
                            1% of total outstanding principal - for all performing loans is provisioned
                            5% of total outstanding principal - Pass and watch
                            20%  - Substandard
                            50% - Doubtful
                            100% - Lost


                            past_due = Loan Arrears
                            principal_balance = principal balance
                            days_past_due = days overdue
                            paid_principal = Paid Principal
                            accrued_interest = interest receivable
                            total_outstanding_amount = Total Outstanding Amount
                            last_repayment = last repayment date


                            Principal Balance - principal that is yet to fall due
                            Past Due Principal - principal that is due and unpaid
                            Total Outstanding Principal - Principal Balance + Past Due Principal
                            Past Due Interest - interest that is due and unpaid
                            Total Outstanding Amount - total outstanding principal + past due interest
                            Loan Arrears - total amount of repayment that is due since inception
                            Paid Principal - total principal paid since inception
                            Paid Interest - total interest paid since inception
                            Due Interest - interest that is due whether paid and unpaid
                            Interest Receivable - Total sum of daily accrual interest, Once its due, the amount will go to paid interest or past due interest
                            Days Overdue - no of days after repayment is due
                            Today's Date - Past Due Date


                            */


                            // **Determine provisioning status**
                            if (($daysPastDue >= 0 && $daysPastDue <= 30) || $loan->loan_status = 25) {
                                $loan->description = 'Performing Loan';
                            } elseif ($daysPastDue >= 31 && $daysPastDue <= 60) {
                                $loan->description = 'Pass & Watch Loan';
                            } elseif ($daysPastDue >= 61 && $daysPastDue <= 90) {
                                $loan->description = 'Substandard Loan';
                            } elseif ($daysPastDue >= 91 && $daysPastDue <= 180) {
                                $loan->description = 'Doubtful Loan';
                            } else {
                                $loan->description = 'Lost Loan';
                            }

                            $loan->save(); // Save the updated status

                            Log::info('Processed Loan Provisioning Status for Loan #' . $loan->loan_account_number . ' - Status: ' . $loan->loan_status_name . ' - Description: ' . $loan->description);
                        }
                    }
                }



                //PROCESS FIXED DEPOSIT INTEREST ACCRUALS
                {
                    // Get all active fixed deposit accounts
                    $fixedDeposits = FixedDeposit::where('status', 'active')->get();
                    // dd($fixedDeposits);

                    foreach ($fixedDeposits as $fixedDeposit) {
                        $glMapping = AccountGlMapping::where('product_id', $fixedDeposit->id)
                            ->where('product_type', 'FixedDeposit')
                            ->first();

                        if (!$glMapping) {
                            continue;
                        }

                        // Check if account meets conditions for interest posting
                        if (Carbon::parse($fixedDeposit->start_date)->isYesterday()) {
                            // Calculate daily interest
                            $interestRate = $fixedDeposit->interest_rate / 100;
                            $dailyInterest = ($fixedDeposit->amount * $interestRate) / 30;

                            // Check if interest already accrued today
                            $existingAccrual = InterestAccrual::where('link_id', $fixedDeposit->id)
                                ->where('link_type', 'FixedDeposit')
                                ->whereDate('last_accrual_date', now())
                                ->first();

                            if ($existingAccrual) {
                                continue;
                            }

                            // Fetch previous accrual record (if any)
                            $previousAccrual = InterestAccrual::where('link_id', $fixedDeposit->id)
                                ->where('link_type', 'FixedDeposit')
                                ->latest('last_accrual_date')
                                ->first();

                            // Calculate new values based on previous accruals
                            $previousTotalAccruedInterest = $previousAccrual ? $previousAccrual->daily_accrued_interest : 0;
                            $previousNoOfDays = $previousAccrual ? $previousAccrual->no_of_days : 0;

                            $newTotalAccruedInterest = $previousTotalAccruedInterest + $dailyInterest;
                            $newNoOfDays = $previousNoOfDays + 1;

                            // Update or create in interest_accruals table
                            $interestAccrual = InterestAccrual::updateOrCreate(
                                ['link_id' => $fixedDeposit->id, 'link_type' => 'FixedDeposit'],
                                [
                                    'borrower_id' => $fixedDeposit->owner == 'customer' ? $fixedDeposit->owner_id : null,
                                    'start_date' => $previousAccrual ? $previousAccrual->start_date : now(),
                                    'interest_per_annum' => $dailyInterest * 365,
                                    'interest_per_day' => $dailyInterest,
                                    'daily_accrued_interest' => $newTotalAccruedInterest,
                                    'company_id' => $fixedDeposit->company_id,
                                    'branch_id' => $fixedDeposit->branch_id,
                                    'no_of_days' => $newNoOfDays,
                                    'last_accrual_date' => now(),
                                    'status' => 'pending',
                                ]
                            );

                            // Insert into new savings_interest_accruals breakdown table
                            InterestAccrualDetails::create([
                                'link_id' => $fixedDeposit->id,
                                'link_type' => 'fixedDeposit',
                                'borrower_id' =>  $fixedDeposit->owner == 'customer' ? $fixedDeposit->owner_id : null,
                                'balance' => $fixedDeposit->amount,
                                'daily_accrued_interest' => $dailyInterest,
                                'total_accrued_interest' => $newTotalAccruedInterest,
                                'interest_rate_per_annum' => $fixedDeposit->interest_rate * 12,
                                'no_of_days' => $newNoOfDays,
                                'accrual_date' => now(),
                                'month' => now()->format('Y-m'), // YYYY-MM format
                                'company_id' => $fixedDeposit->company_id,
                                'branch_id' => $fixedDeposit->branch_id,
                                'status' => 'pending',
                            ]);

                            // Create journal entry
                            $chartOfAccountService = new ChartOfAccountService;
                            $narration = 'Daily Interest - ' . $fixedDeposit->deposit_description;
                            $chartOfAccountService->addJournalEntry(
                                $dailyInterest,
                                $glMapping->interest_expense_gl,
                                $glMapping->interest_payable_gl,
                                $narration,
                                now(),
                                'InterestAccrual',
                                $fixedDeposit->id,
                                'fixedDeposit',
                                $fixedDeposit->id,
                                'fixedDeposit'
                            );
                        }
                    }

                    //handle fixed deposit maturity posting below

                }
            });

            return response()->json(['success' => true, 'message' => 'Interest processing completed']);
        } catch (\Exception $e) {
            // Log the error message

            Log::error($e->getMessage(), ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Error processing interest: ' . $e->getMessage()
            ], 500);
        }
    }

    public function postInterest()
    {
        try {

            DB::transaction(function () {
                //POST SAVINGS ACCRUED INTERESTS FIRST
                if (Carbon::today()->format('d') == '01') { //run first day of the month for savings account

                    // Get all active savings accounts
                    $savingsAccounts = Savings::where('status', 'active')->get();

                    foreach ($savingsAccounts as $savings) {
                        $glMapping = AccountGlMapping::where('product_id', $savings->savings_product_id)
                            ->where('product_type', 'savings')
                            ->first();


                        if (!$glMapping) {
                            continue;
                        }
                        // dd($glMapping);

                        // Check if account meets conditions for interest posting
                        if ($savings->available_balance >= $savings->minimum_balance_for_interest) {
                            // Get total accrued interest from journal entries for this savings account for last month

                            $accruedInterestRecords = InterestAccrual::where('link_id', $savings->id)
                                ->where('link_type', 'savings')
                                ->where('status', 'pending')
                                ->where('start_date', '>=', now()->subMonth()->startOfMonth())
                                ->get();

                            $accruedInterest = $accruedInterestRecords->sum('daily_accrued_interest');
                            // dd($accruedInterest, $accruedInterestRecords);

                            if ($accruedInterest > 0) {
                                // Create transaction for interest posting
                                $transaction = new SavingsTransaction();
                                $transaction->savings_id = $savings->id;
                                $transaction->borrower_id = $savings->borrower_id;
                                $transaction->transaction_type = 'credit';
                                $transaction->transaction_amount = $accruedInterest;
                                $transaction->transaction_date = now();
                                $transaction->transaction_time = now();
                                $transaction->transaction_description = 'Interest Posting';
                                $transaction->credit = $accruedInterest;
                                $transaction->balance = $savings->available_balance + $accruedInterest;
                                $transaction->company_id = $savings->company_id;
                                $transaction->branch_id = $savings->branch_id;
                                // $transaction->coa_id = $glMapping->control_gl;
                                $transaction->status_id = 1;

                                $transaction->save();

                                // Journal entry to debit Interest Payable
                                Journal::create([
                                    'type' => 'debit',
                                    'description' => 'interest_posting',
                                    'link_id' => $savings->id,
                                    'link_type' => 'savings',
                                    'debit_amount' => $accruedInterest,
                                    'journal_date' => now(),
                                    'narration' => 'Interest Posting - ' . $savings->account_number,
                                    'coa_id' => $glMapping->interest_payable_gl,
                                    'company_id' => $savings->company_id,
                                    'branch_id' => $savings->branch_id,
                                ]);

                                // Journal entry to credit Savings Account
                                Journal::create([
                                    'type' => 'credit',
                                    'description' => 'interest_posting',
                                    'link_id' => $savings->id,
                                    'link_type' => 'savings',
                                    'credit_amount' => $accruedInterest,
                                    'journal_date' => now(),
                                    'narration' => 'Interest Posting - ' . $savings->account_number,
                                    'coa_id' => $glMapping->control_gl,
                                    'company_id' => $savings->company_id,
                                    'branch_id' => $savings->branch_id,
                                ]);

                                // Update savings balance
                                $savings->available_balance += $accruedInterest;
                                $savings->ledger_balance += $accruedInterest;
                                $savings->save();
                            }
                        } else {

                            $accruedInterestRecords = InterestAccrual::where('link_id', $savings->id)
                                ->where('link_type', 'savings')
                                ->where('status', 'pending')
                                ->where('start_date', '>=', now()->subMonth()->startOfMonth())
                                ->get();

                            $accruedInterest = $accruedInterestRecords->sum('daily_accrued_interest');


                            if ($accruedInterest > 0) {
                                // Debit Interest Payable
                                Journal::create([
                                    'type' => 'debit',
                                    'description' => 'interest_posting',
                                    'link_id' => $savings->id,
                                    'link_type' => 'savings',
                                    'debit_amount' => $accruedInterest,
                                    'journal_date' => now(),
                                    'narration' => 'Interest posting - ' . $savings->account_number,
                                    'coa_id' => $glMapping->interest_payable_gl,
                                    'company_id' => $savings->company_id,
                                    'branch_id' => $savings->branch_id,
                                ]);

                                // Credit Interest Expense (posting)
                                Journal::create([
                                    'type' => 'credit',
                                    'description' => 'interest_posting',
                                    'link_id' => $savings->id,
                                    'link_type' => 'savings',
                                    'credit_amount' => $accruedInterest,
                                    'journal_date' => now(),
                                    'narration' => 'Interest posting - ' . $savings->account_number,
                                    'coa_id' => $glMapping->interest_expense_gl,
                                    'company_id' => $savings->company_id,
                                    'branch_id' => $savings->branch_id,
                                ]);
                            }
                        }

                        if ($accruedInterest > 0) {
                            // Update all matching records to 'posted'
                            $accruedInterestRecords->each(function ($record) {
                                $record->update(['status' => 'processed']);
                            });
                        }
                    }
                    //END OF SAVINGS ACCRUALS POSTING
                }


                //POST ALL FIXED DEPOSIT INTERST ACCRUED AT MATURITY
                {
                    // Get all active savings accounts
                    $fixedDeposits = FixedDeposit::where('status', 'active')->get();

                    foreach ($fixedDeposits as $fixedDeposit) {
                        $glMapping = AccountGlMapping::where('product_id', $fixedDeposit->id)
                            ->where('product_type', 'FixedDeposit')
                            ->first();


                        if (!$glMapping) {
                            continue;
                        }

                        // Check if today is the maturity date
                        if (Carbon::parse($fixedDeposit->maturity_date)->equalTo(Carbon::today())) {
                            // Process maturity-related actions

                            // Get total accrued interest from journal entries for this savings account for last month

                            $accruedInterestRecords = InterestAccrual::where('link_id', $fixedDeposit->id)
                                ->where('link_type', 'FixedDeposit')
                                ->where('status', 'pending')
                                ->where('start_date', '>=', now()->subMonth()->startOfMonth())
                                ->get();

                            $accruedInterest = $accruedInterestRecords->sum('daily_accrued_interest');
                            // dd($accruedInterest, $accruedInterestRecords);

                            if ($accruedInterest > 0 && $fixedDeposit->owner == 'customer') {
                                $savings = Savings::where('borrower_id', $fixedDeposit->owner_id)->first();
                                if (!$savings) {
                                    continue;
                                }
                                $SavingGlMapping = AccountGlMapping::where("product_id", $savings->savings_product_id)->where("product_type", "savings")->first();

                                // Create transaction for interest posting
                                $transaction = new SavingsTransaction();
                                $transaction->savings_id = $fixedDeposit->id;
                                $transaction->borrower_id = $fixedDeposit->owner_id ?? null;
                                $transaction->transaction_type = 'credit';
                                $transaction->transaction_amount = $accruedInterest;
                                $transaction->transaction_date = now();
                                $transaction->transaction_time = now();
                                $transaction->transaction_description = 'Fixed Deposit Interest Posting';
                                $transaction->credit = $accruedInterest;
                                $transaction->balance = $savings->available_balance + $accruedInterest;
                                $transaction->company_id = $fixedDeposit->company_id;
                                $transaction->branch_id = $fixedDeposit->branch_id;
                                // $transaction->coa_id = $glMapping->control_gl;
                                $transaction->status_id = 1;

                                $transaction->save();

                                $narration = "Interest Accrual for Fixed Deposit #  $fixedDeposit->id";
                                $chartOfAccountService->addJournalEntry($accruedInterest, $fixedDeposit->interest_payable_gl,  $SavingGlMapping->control_gl, $narration, now(), 'InterestAccrual', $fixedDeposit->id, 'fixedDeposit', $savings->id, 'savings');

                                // Update fixedDeposit balance
                                $savings->available_balance += $accruedInterest;
                                $savings->ledger_balance += $accruedInterest;
                                $savings->save();


                                // Create transaction for principal posting
                                $principal = $fixedDeposit->amount;

                                $transaction = new SavingsTransaction();
                                $transaction->savings_id = $fixedDeposit->id;
                                $transaction->borrower_id = $fixedDeposit->owner_id ?? null;
                                $transaction->transaction_type = 'credit';
                                $transaction->transaction_amount = $principal;
                                $transaction->transaction_date = now();
                                $transaction->transaction_time = now();
                                $transaction->transaction_description = 'Fixed Deposit Interest Posting';
                                $transaction->credit = $principal;
                                $transaction->balance = $savings->available_balance + $principal;
                                $transaction->company_id = $fixedDeposit->company_id;
                                $transaction->branch_id = $fixedDeposit->branch_id;
                                // $transaction->coa_id = $glMapping->control_gl;
                                $transaction->status_id = 1;

                                $transaction->save();

                                $narration = "Principal for Fixed Deposit #  $fixedDeposit->id";
                                $chartOfAccountService->addJournalEntry($principal, $fixedDeposit->interest_payable_gl,  $SavingGlMapping->control_gl, $narration, now(), 'InterestAccrual', $fixedDeposit->id, 'fixedDeposit', $savings->id, 'savings');

                                // Update fixedDeposit balance
                                $savings->available_balance += $principal;
                                $savings->ledger_balance += $principal;
                                $savings->save();
                            }
                        }


                        if ($accruedInterest > 0) {
                            // Update all matching records to 'posted'
                            $accruedInterestRecords->each(function ($record) {
                                $record->update(['status' => 'processed']);
                            });
                        }
                    }
                }
            });

            return response()->json(['success' => true, 'message' => 'Interest posting completed']);
        } catch (\Exception $e) {

            Log::error($e->getMessage(), ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Error posting interest: ' . $e->getMessage()
            ], 500);
        }
    }


    protected function processLoanAccrual($loan)
    {
        // skip if interest hasn't started yet
        if ($loan->interest_start_date && Carbon::now()->lt(Carbon::parse($loan->interest_start_date))) {
            return;
        }

        // compute principal to use for accrual
        $principal = $this->getPrincipalForAccrual($loan);
        if ($principal <= 0) {
            // nothing to accrue
            return;
        }

        // Convert interest rate to daily accrual
        // Assume loan->loan_interest_rate is an annual percentage (e.g. 12 for 12%)
        // dailyInterest = principal * (annualRate / 100) / 365
        $annualRatePercent = floatval($loan->loan_interest_rate ?? 0);
        $dailyInterest = ($principal * ($annualRatePercent / 100)) / 365.0;

        // if you want to account for repayment_cycle (monthly/weekly), you could adjust here
        // but using annual/365 is standard and consistent across cycles.

        $today = Carbon::today();

        // Prevent duplicate accruals for same loan same day
        $existingAccrualSameDay = InterestAccrual::where('link_id', $loan->id)
            ->where('link_type', 'loan')
            ->whereDate('last_accrual_date', $today)
            ->first();

        if ($existingAccrualSameDay) {
            // already accrued today
            return;
        }

        DB::transaction(function () use ($loan, $dailyInterest, $today, $annualRatePercent, $principal) {
            // Get previous accrual to carry forward totals
            $previousAccrual = InterestAccrual::where('link_id', $loan->id)
                ->where('link_type', 'loan')
                ->latest('last_accrual_date')
                ->first();

            $previousTotal = $previousAccrual ? floatval($previousAccrual->daily_accrued_interest) : 0;
            $previousDays = $previousAccrual ? intval($previousAccrual->no_of_days) : 0;
            $newTotalAccrued = $previousTotal + $dailyInterest;
            $newNoOfDays = $previousDays + 1;

            // Update or create master accrual row
            $accrual = InterestAccrual::updateOrCreate(
                ['link_id' => $loan->id, 'link_type' => 'loan'],
                [
                    'borrower_id' => $loan->borrower_id,
                    'start_date' => $previousAccrual ? $previousAccrual->start_date : $today->toDateString(),
                    'interest_per_annum' => $annualRatePercent,
                    'interest_per_day' => $dailyInterest,
                    'daily_accrued_interest' => $newTotalAccrued,
                    'company_id' => $loan->company_id,
                    'branch_id' => $loan->branch_id,
                    'no_of_days' => $newNoOfDays,
                    'last_accrual_date' => $today,
                    'status' => 'pending',
                ]
            );

            // Add detail record for today
            InterestAccrualDetails::create([
                'link_id' => $loan->id,
                'link_type' => 'loan',
                'borrower_id' => $loan->borrower_id,
                'balance' => $principal,
                'daily_accrued_interest' => $dailyInterest,
                'total_accrued_interest' => $newTotalAccrued,
                'interest_rate_per_annum' => $annualRatePercent,
                'no_of_days' => $newNoOfDays,
                'accrual_date' => $today,
                'month' => $today->format('Y-m'),
                'company_id' => $loan->company_id,
                'branch_id' => $loan->branch_id,
                'status' => 'pending',
            ]);

            // Update loan fields that depend on accruals
            // accrued_interest = accumulated accrued interest on the loan
            // interest_receivable: keep in sync with accrued_interest (business rule)
            // total_outstanding_amount: principal balance + accrued interest + fees (approx)
            // total_outstanding_principal: principal_balance + past_due_principal (if these exist)
            $loanFresh = Loan::lockForUpdate()->find($loan->id); // reload for update

            $loanFresh->accrued_interest = ($loanFresh->accrued_interest ?? 0) + $dailyInterest;
            // interest_receivable = total sum of daily accruals (align with your definition)
            $loanFresh->interest_receivable = ($loanFresh->interest_receivable ?? 0) + $dailyInterest;

            // recompute total outstanding amount fields
            $principalBalance = floatval($loanFresh->principal_balance ?? $loanFresh->principal_balance ?? $loanFresh->loan_amount ?? 0);
            $pastDuePrincipal = floatval($loanFresh->past_due_principal ?? 0);
            $pastDueInterest = floatval($loanFresh->past_due_interest ?? 0);

            // total outstanding principal = principal balance + past due principal
            $loanFresh->total_outstanding_principal = $principalBalance + $pastDuePrincipal;

            // total outstanding amount = total outstanding principal + past due interest + accrued_interest + unpaid fees
            $loanFresh->loan_arrears = ($loanFresh->total_outstanding_principal ?? 0)
                + $pastDueInterest
                + ($loanFresh->accrued_interest ?? 0)
                + ($loanFresh->unpaid_fees ?? 0);

            // total_outstanding_amount existing field — keep it consistent
            $loanFresh->total_outstanding_amount = $loanFresh->loan_arrears;

            // Save loan
            $loanFresh->save();

            // Optional: create GL journal entry (debit receivable credit income) — you had chartOfAccountService in your snippet
            try {
                $LoanGlMapping = AccountGlMapping::where("product_id", $loan->loan_product_id)
                    ->where("product_type", "loan")
                    ->first();

                if ($LoanGlMapping) {
                    $chartOfAccountService = new ChartOfAccountService();
                    $narration = "Daily Interest Accrual for Loan #{$loanFresh->loan_account_number}";
                    $chartOfAccountService->addJournalEntry(
                        $dailyInterest,
                        $LoanGlMapping->interest_receivable_gl,
                        $LoanGlMapping->interest_income_gl,
                        $narration,
                        now(),
                        'InterestAccrual',
                        $loanFresh->id,
                        'loan',
                        $loanFresh->id,
                        'loan'
                    );
                }
            } catch (\Throwable $e) {
                Log::error("Failed to create GL journal for loan {$loanFresh->id}: {$e->getMessage()}");
                // don't rollback accrual for GL failure; decide policy based on your needs
            }
        }); // transaction end

        Log::info("Accrued {$dailyInterest} for loan {$loan->loan_account_number} (loan id {$loan->id})");
    }


    public function recomputePARReports()
    {
        $today = Carbon::today();

        // Process loans per company → branch → loan
        $companies = Loan::select('company_id')->distinct()->pluck('company_id');

        foreach ($companies as $companyId) {
            Log::info("=== Starting PAR Recalculation for Company #{$companyId} ===");

            $branches = Loan::where('company_id', $companyId)
                ->select('branch_id')
                ->distinct()
                ->pluck('branch_id');

            foreach ($branches as $branchId) {
                Log::info("== Processing Branch #{$branchId} for Company #{$companyId} ==");

                Loan::with(['Schedules', 'Repayments'])
                    ->where('company_id', $companyId)
                    ->where('branch_id', $branchId)
                    ->chunk(100, function ($loans) use ($today) {
                        foreach ($loans as $loan) {
                            try {
                                Log::info("= Recomputing PAR Fields for Loan #{$loan->loan_account_number} =");

                                // --- Past Due Principal & Interest ---
                                $pastDuePrincipal = $loan->Schedules
                                    ->where('status', 'pending')
                                    ->where('repayment_date', '<', $today)
                                    ->sum('loan_amount');

                                $pastDueInterest = $loan->Schedules
                                    ->where('status', 'pending')
                                    ->where('repayment_date', '<', $today)
                                    ->sum('interest_repayment');

                                // --- Due Interest ---
                                $dueInterest = $loan->Schedules
                                    ->where('repayment_date', '<=', $today)
                                    ->sum('interest_repayment');

                                // --- Next repayment date ---
                                $nextRepaymentDate = $loan->Schedules
                                    ->where('status', 'pending')
                                    ->sortBy('repayment_date')
                                    ->pluck('repayment_date')
                                    ->first();

                                // --- Past due date ---
                                $pastDueDate = $loan->Schedules
                                    ->where('status', 'pending')
                                    ->where('repayment_date', '<', $today)
                                    ->sortBy('repayment_date')
                                    ->pluck('repayment_date')
                                    ->first();

                                // --- Repayments info ---
                                $lastRepayment = $loan->Repayments
                                    ->where('status', 'approved')
                                    ->sortByDesc('collection_date')
                                    ->first();

                                $lastPaymentAmount = $lastRepayment?->total_amount_paid ?? 0;
                                $lastPaymentDate   = $lastRepayment?->collection_date;

                                // --- Outstanding calculations ---
                                $totalOutstandingPrincipal = $loan->principal_balance + $pastDuePrincipal;
                                $totalOutstandingAmount    = $totalOutstandingPrincipal + $pastDueInterest;

                                // --- Days overdue ---
                                $daysOverdue = $pastDueDate ? (int) Carbon::parse($pastDueDate)->diffInDays($today, true) : 0;

                                // --- Paid amounts ---
                                $paidPrincipal = $loan->Repayments->sum('loan_amount');
                                $paidInterest  = $loan->Repayments->sum('interest_amount');

                                // --- Loan Arrears ---
                                $totalDueSoFar = $loan->Schedules
                                    ->where('repayment_date', '<=', $today)
                                    ->sum('due_amount');
                                $totalPaidSoFar = $loan->Repayments->sum('total_amount_paid');
                                $loanArrears = max(0, $totalDueSoFar - $totalPaidSoFar);

                                $data = [
                                    "past_due_principal"          => $pastDuePrincipal,
                                    "past_due_interest"           => $pastDueInterest,
                                    "due_interest"                => $dueInterest,
                                    "total_outstanding_principal" => $totalOutstandingPrincipal,
                                    "total_outstanding_amount"    => $totalOutstandingAmount,
                                    "past_due_date"               => $pastDueDate,
                                    "days_overdue"                => $daysOverdue,
                                    "last_payment_amount"         => $lastPaymentAmount,
                                    "last_payment_date"           => $lastPaymentDate,
                                    "next_repayment_date"         => $nextRepaymentDate,
                                    "loan_arrears"                => $loanArrears,
                                ];

                                dd($data);

                                // --- Update Loan ---
                                Loan::withoutPastDueGuard(function () use (
                                    $loan,
                                    $pastDuePrincipal,
                                    $pastDueInterest,
                                    $dueInterest,
                                    $totalOutstandingPrincipal,
                                    $totalOutstandingAmount,
                                    $pastDueDate,
                                    $daysOverdue,
                                    $lastPaymentAmount,
                                    $lastPaymentDate,
                                    $nextRepaymentDate,
                                    $paidPrincipal,
                                    $paidInterest,
                                    $loanArrears
                                ) {
                                    $loan->update([
                                        "past_due_principal"                  => $pastDuePrincipal,
                                        "past_due_interest"                   => $pastDueInterest,
                                        "due_interest"                        => $dueInterest,
                                        "total_outstanding_principal"         => $totalOutstandingPrincipal,
                                        "total_outstanding_amount"            => $totalOutstandingAmount,
                                        "past_due_date"                       => $pastDueDate,
                                        "days_past_due"                       => $daysOverdue,
                                        "last_payment_amount"                 => $lastPaymentAmount,
                                        "last_repayment"                      => $lastPaymentDate,
                                        "next_repayment_date"                 => $nextRepaymentDate,
                                        "paid_principal"                      => $paidPrincipal,
                                        "paid_interest"                       => $paidInterest,
                                        "loan_arrears"                        => $loanArrears,
                                    ]);
                                });

                                Log::info("✔ Loan #{$loan->loan_account_number} PAR updated", $data);
                            } catch (\Exception $e) {
                                Log::error("❌ Error recomputing PAR for Loan #{$loan->loan_account_number}: " . $e->getMessage());
                            }
                        }
                    });
            }

            Log::info("=== Completed PAR Recalculation for Company #{$companyId} ===");
        }

        Log::info("=== Finished Recomputing PAR for All Companies ===");
    }













    function check_later()
    {
        //process due repayments
        {
            // Handle Loan Repayments for Due Loans
            if ($loan->loan_status_name == 'Open') {

                if ($savings) {
                    $customerSavingsBalance = $savings->available_balance;
                } else {
                    $customerSavingsBalance = 0;
                }

                //get the due repayment schedule or where status pending
                $repaymentSchedule = Schedule::where('loan_id', $loan->id)
                    ->where('repayment_date', '<=', now()->toDateString()) // Due today or in the past
                    ->where('status', 'pending') // Still unpaid
                    ->first();

                if ($repaymentSchedule) {
                    $totalDue = $repaymentSchedule->due_amount;
                } else {
                    $totalDue = 0; //no repayment due today
                    // continue;
                }


                if ($customerSavingsBalance >= $totalDue) {
                    // Full repayment

                    // Create transaction for
                    $transaction = new SavingsTransaction();
                    $transaction->savings_id = $savings->id;
                    $transaction->borrower_id = $savings->borrower_id;
                    $transaction->transaction_type = 'debit';
                    $transaction->transaction_amount = $totalDue;
                    $transaction->transaction_date = now();
                    $transaction->transaction_time = now();
                    $transaction->transaction_description = 'Loan Repayment';
                    $transaction->debit = $totalDue;
                    $transaction->balance = $savings->available_balance - $totalDue;
                    $transaction->company_id = $savings->company_id;
                    $transaction->branch_id = $savings->branch_id;
                    // $transaction->coa_id = $glMapping->control_gl;
                    $transaction->status_id = 1;
                    $transaction->save();

                    // Update savings balance
                    $savings->available_balance -= $totalDue;
                    $savings->ledger_balance -= $totalDue;
                    $savings->save();

                    //create a repayment
                    $repayment = Repayment::create([
                        "schedule_id" => $repaymentSchedule->id,
                        "loan_id" => $loan->id,
                        "collection_date" => now(),
                        "borrower_id" => $loan->borrower_id,
                        "collected_by" => 'system',
                        "description" => 'Principal Overdue',
                        "repayment_method" => 'automated',
                        "total_amount_paid" => convertFloat($totalDue),
                        "branch_id" => $savings->branch_id,
                        "company_id" => $savings->company_id,
                        'status' => 'approved'
                    ]);

                    //Repay that installment
                    $repaymentSchedule->status = 'completed';
                    $repaymentSchedule->save();

                    // Debit customer savings account, Credit loan account (principal)
                    $narration = "Loan Repayment for Loan #{$loan->id}";
                    $chartOfAccountService->addJournalEntry($totalDue, $SavingGlMapping->control_gl,  $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $savings->id, 'savings', $loan->id, 'loan');

                    // Debit customer savings account, Credit interest receivable
                    $narration = "Interest Repayment for Loan #{$loan->id}";
                    $chartOfAccountService->addJournalEntry($loan->accrued_interest, $SavingGlMapping->control_gl,  $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $savings->id, 'savings', $loan->id, 'loan');
                } elseif ($customerSavingsBalance > 0) {
                    // Partial repayment

                    $interestToRepay = min($amountAvailable, $loan->accrued_interest);

                    // Create transaction for
                    $transaction = new SavingsTransaction();
                    $transaction->savings_id = $savings->id;
                    $transaction->borrower_id = $savings->borrower_id;
                    $transaction->transaction_type = 'debit';
                    $transaction->transaction_amount = $interestToRepay;
                    $transaction->transaction_date = now();
                    $transaction->transaction_time = now();
                    $transaction->transaction_description = 'Loan Repayment';
                    $transaction->debit = $interestToRepay;
                    $transaction->balance = $savings->available_balance - $interestToRepay;
                    $transaction->company_id = $savings->company_id;
                    $transaction->branch_id = $savings->branch_id;
                    // $transaction->coa_id = $glMapping->control_gl;
                    $transaction->status_id = 1;
                    $transaction->save();

                    // Update savings balance
                    $savings->available_balance -= $interestToRepay;
                    $savings->ledger_balance -= $interestToRepay;
                    $savings->save();


                    // Repay interest first
                    $narration = "Partial Interest Repayment for Loan #{$loan->id}";
                    $chartOfAccountService->addJournalEntry($interestToRepay, $SavingGlMapping->control_gl,  $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $savings->id, 'savings', $loan->id, 'loan');


                    // If money left, repay principal
                    $remainingBalance = $amountAvailable - $interestToRepay;
                    if ($remainingBalance > 0) {

                        // Create transaction for
                        $transaction = new SavingsTransaction();
                        $transaction->savings_id = $savings->id;
                        $transaction->borrower_id = $savings->borrower_id;
                        $transaction->transaction_type = 'debit';
                        $transaction->transaction_amount = $remainingBalance;
                        $transaction->transaction_date = now();
                        $transaction->transaction_time = now();
                        $transaction->transaction_description = 'Loan Repayment';
                        $transaction->debit = $remainingBalance;
                        $transaction->balance = $savings->available_balance - $remainingBalance;
                        $transaction->company_id = $savings->company_id;
                        $transaction->branch_id = $savings->branch_id;
                        // $transaction->coa_id = $glMapping->control_gl;
                        $transaction->status_id = 1;
                        $transaction->save();

                        // Update savings balance
                        $savings->available_balance -= $remainingBalance;
                        $savings->ledger_balance -= $remainingBalance;
                        $savings->save();

                        $narration = "Partial Principal Repayment for Loan #{$loan->id}";
                        $chartOfAccountService->addJournalEntry($remainingBalance, $SavingGlMapping->control_gl,  $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $savings->id, 'savings', $loan->id, 'loan');
                    }

                    //create a pending repayment that will be released when customer has money
                    $repayment = Repayment::create([
                        "schedule_id" => $loanSchedule->id,
                        "loan_id" => $loan->id,
                        "collection_date" => now(),
                        "borrower_id" => $loan->borrower_id,
                        "collected_by" => 'system',
                        "description" => 'Income-Suspense-overdue-receivable',
                        "repayment_method" => 'automated',
                        "total_amount_paid" => convertFloat($loanSchedule->interest_repayment),
                        "branch_id" => $savings->branch_id,
                        "company_id" => $savings->company_id,
                        'status' => 'hold'
                    ]);

                    //Repay that installment
                    $repaymentSchedule->paid_principal = $remainingBalance + $interestToRepay;
                    $repaymentSchedule->status = 'partial';
                    $repaymentSchedule->save();
                } else {

                    // Customer has no money, move loan to overdue treatment
                    $narration = "Missed Repayment - Principal Overdue for Loan #{$loan->id}";
                    $chartOfAccountService->addJournalEntry($repaymentSchedule->loan_amount, $LoanGlMapping->principal_overdue_gl,  $LoanGlMapping->control_gl, $narration, now(), 'Repayment',  $loan->id, 'loan', $loan->id, 'loan');


                    $interestToRepay = $repaymentSchedule->interest_repayment;

                    $narration =  "Missed Interest Repayment for Loan #{$loan->id}";
                    $chartOfAccountService->addJournalEntry($interestToRepay, $LoanGlMapping->interest_income_gl,  $LoanGlMapping->interest_in_suspense_gl, $narration, now(), 'Repayment',  $loan->id, 'loan', $loan->id, 'loan');


                    $narration =  "Missed Interest Repayment for Loan #{$loan->id}";
                    $chartOfAccountService->addJournalEntry($interestToRepay, $LoanGlMapping->interest_overdue__gl,  $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment',  $loan->id, 'loan', $loan->id, 'loan');

                    //Repay that installment
                    $repaymentSchedule->status = 'missed';
                    $repaymentSchedule->save();
                }
            }

            // Handle Loan Liquidation
            if ($loan->loan_status_name == 'liquidation') {
                $totalPrincipal = $loan->principal_balance; // Full principal
                $totalInterest = InterestAccrual::where('loan_id', $loan->id)->sum('daily_accrued_interest'); // Total accrued interest

                $chartOfAccountService = new ChartOfAccountService;
                $narration = "Loan Liquidation for Loan #{$loan->loan_account_number}";
                $chartOfAccountService->addJournalEntry($totalPrincipal,  $SavingGlMapping->control_gl,  $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $savings->id, 'savings', $loan->id, 'loan');

                // Debit customer savings account, Credit interest receivable
                $narration =  "Interest Repayment for Loan Liquidation #{$loan->id}";
                $chartOfAccountService->addJournalEntry($totalInterest,  $SavingGlMapping->control_gl,  $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $savings->id, 'savings', $loan->id, 'loan');

                // Mark loan as paid off
                $loan->loan_status_name = 'closed';
                $loan->save();
            }

            // Handle Loan Maturity
            if ($loan->loan_status_name == 'maturity') {
                $finalRepayment = $loan->due_amount;
                $totalInterest = $repaymentSchedule->interest_repayment;

                // Debit customer savings account, Credit loan account (principal)
                Journal::create([
                    'type' => 'debit',
                    'description' => "Final Repayment for Loan #{$loan->id}",
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'debit_amount' => $finalRepayment,
                    'journal_date' => now(),
                    'narration' => "Final Repayment for Loan #{$loan->loan_account_number}",
                    'coa_id' => $SavingGlMapping->control_gl,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                ]);
                Journal::create([
                    'type' => 'credit',
                    'description' => "Final Repayment for Loan #{$loan->id}",
                    'link_id' => $loan->id,
                    'link_type' => 'loan',
                    'credit_amount' => $finalRepayment,
                    'journal_date' => now(),
                    'narration' => "Final Repayment for Loan #{$loan->loan_account_number}",
                    'coa_id' => $LoanGlMapping->control_gl,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                ]);

                // Debit customer savings account, Credit interest receivable
                Journal::create([
                    'type' => 'debit',
                    'description' => "Interest Repayment for Final Repayment #{$loan->id}",
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'debit_amount' => $totalInterest,
                    'journal_date' => now(),
                    'coa_id' => $SavingGlMapping->control_gl,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                ]);
                Journal::create([
                    'type' => 'credit',
                    'description' => "Interest Repayment for Final Repayment #{$loan->id}",
                    'link_id' => $loan->id,
                    'link_type' => 'loan',
                    'credit_amount' => $totalInterest,
                    'journal_date' => now(),
                    'coa_id' => $LoanGlMapping->interest_receivable_gl,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                ]);

                // Close the loan
                $loan->loan_status_name = 'closed';
                $loan->save();
            }
        }
    }



    public function pay_view()
    {
        session(['phone' => '09023434346']); //
        // dd('asdfd');//

        $customer = Borrower::with('savings')->where('phone', session('phone'))->first();
        if (!$customer) {
            return response()->json(['message' => 'Customer not found!', 'success' => false], 400);
        }

        return view('cash.pay', compact('customer'));
    }

    public function merchant()
    {

        return view('cash.merchant');
    }

    public function pay_merchant(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'merchant_id' => 'required|string',
            'user_id' => 'required',
            // 'amount' => 'required|numeric|min:1',
        ]);


        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'validation failed', 'data' => $validator->errors()], 422);
        }

        Log::info('pay_merchant called', [
            'merchant_id' => $request->input('merchant_id'),
            'user_id' => $request->input('user_id'),
        ]);

        return response()->json(['message' => 'Payment successful!'], 200);

        // try {
        //Receiver Check
        $savings = Savings::where('borrower_id', $request->merchant_id)->first();
        if (!$savings) {
            return response()->json(['message' => 'User not found'], 404);
        }

        //Sender check
        $payer = Borrower::find($request->user_id);
        if (!$payer) {
            return response()->json(['message' => 'Payer not found'], 404);
        }

        $spayer =  Savings::where('borrower_id', $payer->id)->first();
        if (!$spayer) {
            return response()->json(['message' => 'Payer not found'], 404);
        }
        // Save transaction
        // Credit the receiver savings account
        $savingsAccount = new SavingsTransaction();
        $savingsAccount->borrower_id = $savings->borrower_id;
        $savingsAccount->savings_id = $savings->id;
        $savingsAccount->transaction_type = 'credit';
        $savingsAccount->transaction_amount = $request->amount;
        $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
        $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
        // $savingsAccount->coa_id = 0;  // Credit the control GL account
        $savingsAccount->balance += $request->amount;
        $savingsAccount->credit = $request->amount;
        $savingsAccount->company_id = $savings->company_id;
        $savingsAccount->branch_id = $savings->branch_id;
        $savingsAccount->transaction_description = "CREDIT ALERT Acc: $payer->account_number. Amt: N$request->amount. Bal:  $savingsAccount->balance. Descr:  $payer->first_name . ' ' . $payer->last_name. Date: now()";
        $savingsAccount->save();

        //update the savings account balance
        $savings->available_balance += $request->amount;
        $savings->ledger_balance +=  $request->amount;
        $savings->save();




        // Debit the sender savings account
        $savings = $spayer;
        $savingsAccount = new SavingsTransaction();
        $savingsAccount->borrower_id = $savings->borrower_id;
        $savingsAccount->savings_id = $savings->id;
        $savingsAccount->transaction_type = 'debit';
        $savingsAccount->transaction_amount = $request->amount;
        $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
        $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
        // $savingsAccount->coa_id = 0;  // Credit the control GL account
        $savingsAccount->balance -= $request->amount;
        $savingsAccount->credit = $request->amount;
        $savingsAccount->company_id = $savings->company_id;
        $savingsAccount->branch_id = $savings->branch_id;
        $savingsAccount->transaction_description = "DEBIT ALERT Acc: $payer->account_number. Amt: N$request->amount. Bal:  $savingsAccount->balance. Descr:  $savings->borrower->first_name . ' ' . $savings->borrower->last_name. Date: now()";
        $savingsAccount->save();

        //update the savings account balance
        $savings->available_balance -= $request->amount;
        $savings->ledger_balance -=  $request->amount;
        $savings->save();


        // Notify merchant via SMS
        // $this->sendSmsNotification($request->merchant_id, $request->amount);

        return response()->json(['message' => 'Payment successful!', 'transaction' => $savings], 200);
        // } catch (\Exception $e) {
        //     Log::error('Payment Processing Error: ' . $e->getMessage());
        //     return response()->json(['message' => 'Payment failed!'], 500);
        // }
    }

    private function sendSmsNotification($merchant_id, $amount)
    {
        $merchant = User::where('merchant_id', $merchant_id)->first();
        if (!$merchant) return;

        $phone = $merchant->phone;  // Assume merchant phone number is stored
        $message = "You have received a payment of ₦{$amount}. Thank you for using our service.";

        // Use an SMS API (e.g., Twilio, Termii, or SmartSMSSolutions)
        Http::post('https://api.smsprovider.com/send', [
            'to' => $phone,
            'message' => $message,
            'api_key' => config('services.sms.api_key'),
        ]);
    }


    public function whatsapp_listen()
    {

        Log::info("message received");
        $data = json_decode(file_get_contents('php://input'), true);
        Log::info($data);
        return response()->json(['message' => 'Received successful!'], 200);
    }


    public function onboard()
    {



        return view('cash.onboard');
    }

    public function sendOTP(Request $request)
    {
        //check if bvn does not exist
        $exist = Borrower::where('phone', $request->phone)->first();
        if ($exist) {
            return response()->json(['message' => 'Phone number already exists', 'success' => false], 400);
        }

        // Simulate OTP sending
        $otp = rand(100000, 999999);
        session(['otp' => $otp, 'phone' => $request->phone]);

        return response()->json(['message' => "$otp OTP sent to {$request->phone}", 'success' => true], 200);
    }



    public function signup(Request $request)
    {

        if ($request->isMethod('post')) {
            //check if phone number not already existing for customer
            $exist1 = Borrower::where('phone', $request->phone)->first();
            $exist2 = Savings::where('account_number', $request->phone)->first();
            if ($exist1 || $exist2) {
                return redirect('/signup')->with('error', 'Phone number already exists');
            }


            //send otp
            $otp = rand(100000, 999999);
            // use Cache session
            session(['otp' => $otp, 'phone' => $request->phone]);

            $phone = $request->phone;

            return view('cash.signup', compact('phone', 'otp'));
        }

        $phone = null;

        return view('cash.signup', compact('phone'));
    }

    public function verifyOTP(Request $request)
    {
        if (session('otp') == $request->otp && session('phone') == base64_decode($request->jar)) {
            return redirect('/register-user')->with('success', 'Phone verified successfully');
        }

        return redirect('/signup')->with('error', 'OTP verification failed!');
    }


    public function liveness_check(Request $request)
    {

        if ($request->isMethod('post')) {
            $validator = Validator::make($request->all(), [
                'firstname' => 'required|string|max:255',
                'lastname' => 'required|string|max:255',
                'bvn_field' => 'required|string|max:11',
                'phone' => 'required|regex:/^0\d{10}$/',
                'pwd_field' => 'required|string',
            ], [
                'phone.regex' => 'Must be exactly 11 digits and start with 0.',
            ]);

            // dd($request->all());

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            //check if bvn does not exist
            $bvn = Borrower::where('unique_number', $request->bvn)->first();
            if ($bvn) {
                return redirect()->back()->with('message', 'BVN already exists');
            }


            //save everything into session
            session(['firstname' => $request->firstname, 'lastname' => $request->lastname, 'bvn' => $request->bvn_field, 'phone' => $request->phone, 'pin' => $request->pwd_field]);


            return view('cash.liveness', compact('request'));
        }


        $phone = session('phone');
        return view('cash.register', compact('phone'));
    }


    public function registerUser(Request $request)
    {

        if ($request->isMethod('post')) {

            //read request from session and merge

            $request->merge(session()->all());

            $validator = Validator::make($request->all(), [
                'capturedImage' => 'required',
                'firstname' => 'required|string|max:255',
                'lastname' => 'required|string|max:255',
                'bvn' => 'required|string|max:11',
                'phone' => 'required|regex:/^0\d{10}$/',
                'pin' => 'required|string|max:24',
            ], [
                'phone.regex' => 'Must be exactly 11 digits and start with 0.',
            ]);


            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            $phone = $request->phone;
            if (!str_starts_with($phone, '+234')) {
                // Remove leading zero if present
                $phone = ltrim($phone, '0');
                $phone = '+234' . $phone;
            }

            // Merge updated phone number back into the request
            $request->merge(['phone' => $phone]);

            // dd($request->all());

            //check if bvn does not exist
            $bvn = Borrower::where('unique_number', $request->bvn)->first();
            if ($bvn) {
                // dd($bvn);
                // return redirect()->back()->with('error', 'BVN already exists');
            }

            // Save live image
            $imagePath = "live_images/" . uniqid() . ".png";
            $imagePath = app(FileUploadService::class)->put($imagePath, base64_decode(explode(',', $request->capturedImage)[1]));

            // Fetch BVN image (Simulated, in real case fetch from DB/API)
            $bvnImagePath = storage_path("app/public/bvn_images/{$request->bvn}.jpg");

            if (file_exists($bvnImagePath)) {
                $bvnImage = file_get_contents($bvnImagePath);
            } else {
                // dd($bvn);
                return redirect()->back()->with('error', 'BVN image not found!');
            }

            // AWS Rekognition setup
            $rekognition = new RekognitionClient([
                'region'      => config('services.rekognition.region'),
                'version'     => 'latest',
                'credentials' => [
                    'key'    => config('services.rekognition.key'),
                    'secret' => config('services.rekognition.secret'),
                ]
            ]);

            // Compare live image with BVN image
            $result = $rekognition->compareFaces([
                'SourceImage' => ['Bytes' => file_get_contents($bvnImagePath)],
                'TargetImage' => ['Bytes' => app(FileUploadService::class)->get($imagePath)],
            ]);

            // Check if similarity score is high enough
            if (!empty($result['FaceMatches']) && $result['FaceMatches'][0]['Similarity'] > 85) {
                $customer = Borrower::updateOrCreate(
                    ['unique_number' => $request->bvn], // Search condition
                    [
                        'first_name' => $request->firstname,
                        'last_name'  => $request->lastname,
                        'phone'      => $request->phone,
                        'photo'      => $imagePath,
                        'credit_score' => 'verified',
                        'working_status' => 'active',
                        'title' => Hash::make($request->pin),
                        'description' => json_encode($result['FaceMatches'][0]),
                        'company_id' => 1,
                        'branch_id' => 1
                    ]
                );

                if ($customer) {

                    $exist = Savings::where('borrower_id', $customer->id)->first();
                    if ($exist && $exist->account_number) {
                        // return redirect()->back()->with('error', 'Account already exists!');
                    }

                    //create the account number
                    $url = config('services.paystack.payment_url') . "/virtual_terminal";
                    // dd($url);

                    $fields = [
                        "name" => "$request->firstname $request->lastname",
                        "destinations" => [
                            ["target" => "$request->phone", "+2347080009967"]
                        ]
                    ];

                    $fields_string = json_encode($fields);

                    //open connection
                    $ch = curl_init();

                    //set the url, number of POST vars, POST data
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_string);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                        "Authorization: Bearer " . config('services.paystack.secret_key'),
                        "Content-Type: application/json",
                    ));

                    //So that curl_exec returns the contents of the cURL; rather than echoing it
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                    //execute post
                    $result = json_decode(curl_exec($ch), true);
                    // dd($result);
                    if ($result && $result['status']) {
                        $account_number = $result['data']['paymentMethods'][0]['account_number'];

                        //create savings account
                        $savings = Savings::updateOrCreate(
                            ['borrower_id' => $customer->id], // Search condition
                            [
                                'account_number' => $account_number,
                                'account_type' => 'savings',
                                'available_balance' => 0,
                                'ledger_balance' => 0,
                                'status' => 'active',
                                'company_id' => 1,
                                'branch_id' => 1,
                                'savings_product_id' => 1,
                                'paystack_response' => json_encode($result['data']),
                                'paystack_code' => $result['data']['code']
                            ]
                        );

                        //send the account detials via sms and email to the customer
                        // $this->sendAccountDetails($customer, $savings);

                        return redirect('/login')->with('success', 'Registration successful!');
                    } else {
                        return redirect()->back()->with('error', 'Registration failed!');
                    }
                }
            } else {
                return redirect()->back()->with('error', 'Facial recognition failed! Please try again.');
            }
        }

        return view('cash.register');
    }


    public function signin(Request $request)
    {

        if ($request->isMethod('post')) {
            $validator = Validator::make($request->all(), [
                'phone' => 'required|regex:/^0\d{10}$/',
                'pin' => 'required|string',
            ], [
                'phone.regex' => 'Must be exactly 11 digits and start with 0.',
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            $phone = $request->phone;
            if (!str_starts_with($phone, '+234')) {
                // Remove leading zero if present
                $phone = ltrim($phone, '0');
                $phone = '+234' . $phone;
            }

            // Merge updated phone number back into the request
            $request->merge(['phone' => $phone]);
            // dd($request);
            $customer = Borrower::where('phone', $request->phone)->first();

            if (!$customer) {
                return redirect()->back()->with('error', 'Customer not found!');
            }
            //   dd($customer, Hash::check($request->pin, $customer->title));
            //check if the pin is correct
            if (!Hash::check($request->pin, $customer->title)) {
                return redirect()->back()->with('error', 'Invalid PIN!');
            }

            //check if the customer has a savings account
            $savings = Savings::where('borrower_id', $customer->id)->first();
            if (!$savings) {
                return redirect()->back()->with('error', 'Account not found!');
            }

            //keep values in session
            //remove the pin
            unset($customer->title);
            //remove pin from session
            session(['pin' => '', 'otp' => '', 'phone' => '']);
            session(['borrower' => $customer, 'savings' => $savings]);

            // dd(session()->all());

            return redirect('/dashboard');
        }

        return view('cash.login');
    }


    public function dashboard(Request $request)
    {

        $customer = session('borrower');
        $savings = session('savings');

        if (!$customer || !$savings) {
            return redirect('/login')->with('error', 'Session expired!');
        }

        return view('cash.dashboard', compact('customer', 'savings'));
    }










    //End of day postings

    // Daily Interest Accrual on Savings Accounts
    // Daily Interest Accrual on Loans Accounts
    // Daily Interest Accrual on Fixed Deposit Accounts
    // Daily Interest Accrual on Treasury Bill Accounts
    // Daily Interest Accrual on Placement Accounts

    // Check for Overdraft Charges	Accrue the charges based on the rates
    // Repayments and Maturity on Loans,
    // Maturity of Fixed Deposit, Placements, TBills
    // Penalty on Late Loan Payment
    // Status updates on Loans - Pass and watch

    public function runEndOfDay()
    {
        DB::beginTransaction();
        try {
            $this->accrueInterest();
            $this->processOverdraftCharges();
            $this->processLoanRepayments();
            $this->processMaturity();
            $this->applyLoanPenalties();
            $this->updateLoanStatuses();

            DB::commit();
            Log::info("EOD processing completed successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("EOD processing failed: " . $e->getMessage());
        }
    }

    // 1. Accrue Daily Interest
    private function accrueInterest()
    {
        $date = Carbon::today();

        // Loans Interest Accrual
        $loans = Loan::where('status', 'active')->get();
        foreach ($loans as $loan) {
            $interest = ($loan->balance * $loan->interest_rate / 100) / 365;
            Journal::create([
                'debit_gl' => 'Interest Accrued GL',
                'credit_gl' => 'Interest Income GL',
                'amount' => $interest,
                'description' => "Daily Loan Interest Accrual for Loan #{$loan->id}",
                'date' => $date,
            ]);
        }

        // Savings, T-Bills, Placements, Fixed Deposits Interest Accrual
        $this->accrueInterestForAccounts(SavingAccount::class, "Savings");
        $this->accrueInterestForAccounts(TreasuryBill::class, "T-Bills");
        $this->accrueInterestForAccounts(Placement::class, "Placements");
        $this->accrueInterestForAccounts(FixedDeposit::class, "Fixed Deposits");
    }

    private function accrueInterestForAccounts($model, $type)
    {
        $accounts = $model::where('status', 'active')->get();
        foreach ($accounts as $account) {
            $interest = ($account->balance * $account->interest_rate / 100) / 365;
            JournalEntry::create([
                'debit_gl' => 'Interest Accrued GL',
                'credit_gl' => 'Interest Payable GL',
                'amount' => $interest,
                'description' => "Daily Interest Accrual for {$type} #{$account->id}",
                'date' => Carbon::today(),
            ]);
        }
    }


    // 2. Process Overdraft Charges
    private function processOverdraftCharges()
    {
        $accounts = SavingAccount::where('balance', '<', 0)->get();
        foreach ($accounts as $account) {
            $charge = abs($account->balance) * 0.02; // Example: 2% overdraft charge

            JournalEntry::create([
                'debit_gl' => 'Overdraft Charges Receivable',
                'credit_gl' => 'Overdraft Charges Income',
                'amount' => $charge,
                'description' => "Overdraft Charge for Account #{$account->id}",
                'date' => Carbon::today(),
            ]);
        }
    }

    // 3. Process Loan Repayments
    private function processLoanRepayments()
    {
        $loans = Loan::where('next_repayment_date', Carbon::today())->get();
        foreach ($loans as $loan) {
            $repaymentAmount = $loan->monthly_repayment;

            JournalEntry::create([
                'debit_gl' => 'Customer Loan Repayment Account',
                'credit_gl' => 'Loan Principal Account',
                'amount' => $repaymentAmount,
                'description' => "Loan Repayment for Loan #{$loan->id}",
                'date' => Carbon::today(),
            ]);
        }
    }

    // 4. Process Maturity of Fixed Deposits, Placements, and T-Bills
    private function processMaturity()
    {
        $this->matureAccounts(FixedDeposit::class, "Fixed Deposit");
        $this->matureAccounts(Placement::class, "Placement");
        $this->matureAccounts(TreasuryBill::class, "T-Bills");
    }

    private function matureAccounts($model, $type)
    {
        $accounts = $model::where('maturity_date', Carbon::today())->where('status', 'active')->get();
        foreach ($accounts as $account) {
            JournalEntry::create([
                'debit_gl' => "{$type} Account",
                'credit_gl' => 'Customer Account',
                'amount' => $account->balance + $account->accrued_interest,
                'description' => "{$type} Maturity for Account #{$account->id}",
                'date' => Carbon::today(),
            ]);
            $account->update(['status' => 'matured']);
        }
    }

    // 5. Apply Penalty for Late Loan Payments
    private function applyLoanPenalties()
    {
        $loans = Loan::where('status', 'overdue')->get();
        foreach ($loans as $loan) {
            $penalty = $loan->overdue_amount * 0.05; // Example: 5% penalty charge

            JournalEntry::create([
                'debit_gl' => 'Loan Penalty Receivable',
                'credit_gl' => 'Loan Penalty Income',
                'amount' => $penalty,
                'description' => "Late Payment Penalty for Loan #{$loan->id}",
                'date' => Carbon::today(),
            ]);
        }
    }

    // 6. Update Loan Statuses
    private function updateLoanStatuses()
    {
        $loans = Loan::where('loan_status_name', ['Open', 'current'])
            ->where('loan_amount', '>', 0)
            ->get();

        $today = Carbon::today();

        if ($loans->count() == 0) {
            return response()->json(['success' => true, 'message' => 'No loans found']);
        }

        foreach ($loans as $loan) { {
                $isFullyPaid = true;
                $hasDueToday = false;
                $hasMissedRepayment = false;
                $hasArrears = false;
                $pastMaturity = false;

                $today = Carbon::today();
                $earliestMissedRepaymentDate = null;

                foreach ($loan->Schedules as $schedule) {
                    $repaymentStatus = $schedule->status;
                    $repaymentDate = Carbon::parse($schedule->repayment_date);

                    // Condition 1: Check if fully paid
                    if ($repaymentStatus !== 'completed') {
                        $isFullyPaid = false;
                    }

                    // Condition 2: Check if any repayment is due today
                    if ($repaymentDate->isToday() && $repaymentStatus === 'pending') {
                        $hasDueToday = true;
                    }

                    // Condition 3: Check for missed repayments (7-day overdue and still pending)
                    if ($repaymentDate->lessThan($today) && (int) $repaymentDate->diffInDays($today, true) <= 7 && $repaymentStatus === 'pending') {
                        $hasMissedRepayment = true;
                    }

                    // Condition 4: Check for arrears (partial payment but not fully paid)
                    $scheduleRepayments = $loan->Repayments->where('schedule_id', $schedule->id);
                    if ($scheduleRepayments) {
                        $totalPaidForSchedule = $scheduleRepayments->sum('due_amount');
                        if ($repaymentDate->lessThan($today) && $totalPaidForSchedule > 0 && $totalPaidForSchedule < $schedule->due_amount) {
                            $hasArrears = true;
                        }
                    }

                    // Track the earliest missed repayment date
                    if ($repaymentDate->lessThan(Carbon::today()) && $repaymentStatus === 'pending') {
                        if (!$earliestMissedRepaymentDate || $repaymentDate->lessThan($earliestMissedRepaymentDate)) {
                            $earliestMissedRepaymentDate = $repaymentDate;
                        }
                    }
                }

                // Condition 5: Check for past maturity
                if ($loan->maturity_date && Carbon::parse($loan->maturity_date)->lessThan($today) && !$isFullyPaid) {
                    $pastMaturity = true;
                }

                // **Assign loan status based on highest severity**
                if ($pastMaturity) {
                    $loan->loan_status = 30; // Past Maturity
                    $loan->loan_status_name = 'Past Maturity';
                } elseif ($hasArrears) {
                    $loan->loan_status = 29; // Arrears
                    $loan->loan_status_name = 'Arrears';
                } elseif ($hasMissedRepayment) {
                    $loan->loan_status = 28; // Missed Repayment
                    $loan->loan_status_name = 'Missed Repayment';
                } elseif ($hasDueToday) {
                    $loan->loan_status = 27; // Due Today
                    $loan->loan_status_name = 'Due Loan';
                } elseif ($isFullyPaid) {
                    $loan->loan_status = 25; // Fully Paid
                    $loan->loan_status_name = 'Fully Paid';
                } else {
                    $loan->loan_status = 21; // Still Open
                    $loan->loan_status_name = 'Open';
                }



                //SET THE Loan Provisioning status
                // If a missed repayment exists, calculate days past due
                if ($earliestMissedRepaymentDate) {
                    $daysPastDue = (int) $earliestMissedRepaymentDate->diffInDays(Carbon::today(), true);
                    $loan->days_past_due = $daysPastDue;
                    $loan->past_due = true;
                } else {
                    $loan->days_past_due = 0;
                    $loan->past_due = false;
                }



                // **Determine provisioning status**
                if (($daysPastDue >= 0 && $daysPastDue <= 30) || $loan->loan_status == 25) {
                    $loan->description = 'Performing Loan';
                } elseif ($daysPastDue >= 31 && $daysPastDue <= 60) {
                    $loan->description = 'Pass & Watch Loan';
                } elseif ($daysPastDue >= 61 && $daysPastDue <= 90) {
                    $loan->description = 'Substandard Loan';
                } elseif ($daysPastDue >= 91 && $daysPastDue <= 180) {
                    $loan->description = 'Doubtful Loan';
                } else {
                    $loan->description = 'Lost Loan';
                }


                $loan->save(); // Save the updated status
            }
        }
    }
}

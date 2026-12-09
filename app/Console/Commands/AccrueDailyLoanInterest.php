<?php

namespace App\Console\Commands;
use App\Services\ChartOfAccountService;
use Illuminate\Console\Command;
use Carbon\Carbon;
use App\Models\Loan;
use App\Models\Savings;
use App\Models\AccountGlMapping;
use App\Models\Journal;
use App\Models\InterestAccrual;
use App\Models\Schedule;

class AccrueDailyLoanInterest extends Command
{
    protected $signature = 'loans:accrue-interest';
    protected $description = 'Accrue daily interest on active loans';

    // protected $signature = 'accrue:daily-loan-interest';

    
    public function handle() 
    {
        $today = Carbon::today();
        $loans = Loan::where('loan_status_name','Open')->get(); //means open loans


        // dd($loans);

        //21 - Open Loans
        //27 - Due Loans
        //28 - Missed Repayment
        //25- fully repaid


        //if the loan is not Due, just do daily interest accrual, 
        //which is Debit interest receivables account	Credit interest income account 


        //if the loan is Due, and customer has money in savings account, do repayment
        //which is To repay principal	Debit the customer savings account	Credit the Loan Account
        //To repay interest	Debit the customer savings account	Credit the interest receivable




        //if the Loan is Due, and customer has no money in savings account, do repayment
        //wwhich is To repay principal	Debit the Principal Overdue	Credit the Loan account 
        //To repay interest	Debit interest income	Credit the interest in suspense
        //To repay interest	Debit interest overdue	Credit interest receivable


        //if the Loan is Due and customer has partial money in savings account, do partial repayment,
        //which is Take the money and settle the interest first before principal. 	
        //a. Take whatever amount is there, and repay interest first: Credit the interest receivable and Debit the customer savings account	
        //b. whatever amount is owed: treat as customer has no money flow.	



        //if the Loan is Due Loan and customer has now has money in savings account, do repayment
        //When customer has money to now repay later	To repay Principal 	 Debit the customer savings account	Credit the principal overdue
        //To repay interest: The portion suspended: 	Debit interest in suspense	 Credit interest income
        //To repay interest	Debit the customer savings account.	Credit interest overdue

        

        foreach ($loans as $loan) {
            // Compute daily interest
            $dailyInterest = $dailyInterest = round((($loan->loan_interest_rate / 100) * $loan->loan_amount) / 365, 3);

            $savings = Savings::where('borrower_id', $loan->borrower_id)->first();
            if(!$savings) continue; 

            // Fetch Loan GL Mapping
            $LoanGlMapping = AccountGlMapping::where("product_id", $loan->loan_product_id)
                ->where("product_type", "loan")
                ->first();
            $SavingGlMapping = AccountGlMapping::where("product_id", $savings->savings_product_id)->where("product_type", "savings")->first();
            // dd($loan->loan_interest_rate, $dailyInterest,  in_array($loan->loan_status, [21, 27]));

            // Handle Interest Accrual
            if ($dailyInterest > 0 && in_array($loan->loan_status, [21, 27])) {

                $acc = InterestAccrual::where('link_id',$loan->id)->where('link_type','loan')->first();
                if($acc){
                    $acc->update([
                        'no_of_days' => $acc->no_of_days + 1,
                        'daily_accrued_interest' => $acc->daily_accrued_interest + $acc->interest_per_day,
                        'last_accrual_date' => now(),
                        'status' => 'pending',
                    ]);
                   
                }else{
                    $acc = new InterestAccrual;
                    $acc->link_type = 'savings';
                    $acc->link_id = $savings->id; 
                    $acc->borrower_id = $savings->borrower_id;
                    $acc->start_date =	now();
                    $acc->interest_per_annum = $dailyInterest * 365;
                    $acc->interest_per_day =  $dailyInterest;
                    $acc->daily_accrued_interest=  0;
                    $acc->last_accrual_date	= now();
                    $acc->company_id = $savings->company_id;
                    $acc->branch_id = $savings->branch_id;
                    $acc->no_of_days = 0;
                    $acc->daily_accrued_interest = $acc->daily_accrued_interest + $acc->interest_per_day;
                    $acc->last_accrual_date = now();
                    $acc->status = 'pending';
                    $acc->save();
                }
                

                if ($LoanGlMapping) {
                    // Debit interest receivables account
                    // Credit interest income account

                    $chartOfAccountService = new ChartOfAccountService;
                    $narration = "Daily Interest Accrual for Loan #  $loan->loan_account_number";
                    $chartOfAccountService->addJournalEntry( $dailyInterest, $LoanGlMapping->interest_receivable_gl,  $LoanGlMapping->interest_income_gl, $narration, now(), 'InterestAccrual', $loan->id, 'loan', $loan->id, 'loan'); 

                }

                $this->info('Loan Interest Accrual completed successfully.');
            }

            // Handle Loan Repayments for Due Loans
            if ($loan->loan_status == 27) {
               
                if($savings){
                    $customerSavingsBalance = $savings->available_balance;
                }else{
                    $customerSavingsBalance = 0;
                }

                //get the due repayment schedule or where status pending
                $repaymentSchedule = Schedule::where('loan_id', $loan->id)
                    ->where('repayment_date', $today)
                    ->where('status', 'pending')
                    ->first();
                if($repaymentSchedule){
                    $totalDue = $repaymentSchedule->due_amount;
                }else{
                    $totalDue = 0; //no repayment due today
                    continue;
                }


                if ($customerSavingsBalance >= $totalDue) {
                    // Full repayment
                    $completed = $this->processFullRepayment($totalDue, $loan, $savings, $LoanGlMapping, $SavingGlMapping);
                    if($completed){
                        $repaymentSchedule->status = 'completed';
                        $repaymentSchedule->save();
                    }

                } elseif ($customerSavingsBalance > 0) {
                    // Partial repayment
                    $this->processPartialRepayment($customerSavingsBalance, $loan, $savings, $LoanGlMapping, $SavingGlMapping);
                } else {
                    // Customer has no money, move loan to overdue treatment
                    $this->processMissedRepayment($repaymentSchedule, $loan, $savings, $LoanGlMapping, $SavingGlMapping);
                }
            }

            // Handle Loan Liquidation
            if ($loan->loan_status == 'liquidation') {
                $totalPrincipal = $loan->principal_balance; // Full principal
                $totalInterest = InterestAccrual::where('loan_id', $loan->id)->sum('daily_accrued_interest'); // Total accrued interest

                $chartOfAccountService = new ChartOfAccountService;
                $narration = "Loan Liquidation for Loan #{$loan->loan_account_number}";
                $chartOfAccountService->addJournalEntry($totalPrincipal,  $SavingGlMapping->control_gl,  $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $savings->id, 'savings', $loan->id, 'loan'); 

                // Debit customer savings account, Credit interest receivable
                $narration =  "Interest Repayment for Loan Liquidation #{$loan->id}";
                $chartOfAccountService->addJournalEntry( $totalInterest,  $SavingGlMapping->control_gl,  $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $savings->id, 'savings', $loan->id, 'loan'); 

                // Mark loan as paid off
                $loan->loan_status = 'fully_paid';
                $loan->save();
            }

            // Handle Loan Maturity
            if ($loan->loan_status == 'maturity') {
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
                    'company_id' => auth()->user()->company_id,
                    'branch_id' => auth()->user()->branch_id,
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
                    'company_id' => auth()->user()->company_id,
                    'branch_id' => auth()->user()->branch_id,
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
                    'company_id' => auth()->user()->company_id,
                    'branch_id' => auth()->user()->branch_id,
                ]);
                Journal::create([
                    'type' => 'credit',
                    'description' => "Interest Repayment for Final Repayment #{$loan->id}",
                    'link_id' => $loan->id,
                    'link_type' => 'loan',
                    'credit_amount' => $totalInterest,
                    'journal_date' => now(),
                    'coa_id' => $LoanGlMapping->interest_receivable_gl,
                    'company_id' => auth()->user()->company_id,
                    'branch_id' => auth()->user()->branch_id,
                ]);

                // Close the loan
                $loan->loan_status = 'closed';
                $loan->save();
            }
        }

        $this->info('End of Day completed successfully.');
    }
    

    // Function to process full repayment
    private function processFullRepayment($totalDue, $loan, $savings,  $LoanGlMapping, $SavingsGlMapping)
    {

        // Debit customer savings account, Credit loan account (principal)
        Journal::create([
            'type' => 'debit',
            'description' => "Loan Repayment for Loan #{$loan->id}",
            'link_id' => $savings->id,
            'link_type' => 'savings',
            'debit_amount' => $totalDue,
            'journal_date' => now(),
            'coa_id' => $SavingsGlMapping->control_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);
        Journal::create([
            'type' => 'credit',
            'description' => "Loan Repayment for Loan #{$loan->id}",
            'link_id' => $loan->id,
            'link_type' => 'loan',
            'credit_amount' => $totalDue,
            'journal_date' => now(),
            'coa_id' => $LoanGlMapping->control_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);

        // Debit customer savings account, Credit interest receivable
        Journal::create([
            'type' => 'debit',
            'description' => "Interest Repayment for Loan #{$loan->id}",
            'link_id' => $savings->id,
            'link_type' => 'savings',
            'debit_amount' => $loan->accrued_interest,
            'journal_date' => now(),
            'coa_id' => $SavingGlMapping->control_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);
        Journal::create([
            'type' => 'credit',
            'description' => "Interest Repayment for Loan #{$loan->id}",
            'link_id' => $loan->id,
            'link_type' => 'loan',
            'credit_amount' => $loan->accrued_interest,
            'journal_date' => now(),
            'coa_id' => $LoanGlMapping->interest_receivable_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);
    }

    // Function to process partial repayment
    private function processPartialRepayment($amountAvailable, $loan, $savings, $LoanGlMapping, $SavingGlMapping)
    {
        // Repay interest first
        $interestToRepay = min($amountAvailable, $loan->accrued_interest);
        Journal::create([
            'type' => 'debit',
            'description' => "Partial Interest Repayment for Loan #{$loan->id}",
            'debit_amount' => $interestToRcustomer_savings_glepay,
            'coa_id' => $SavingGlMapping->control_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);
        Journal::create([
            'type' => 'credit',
            'description' => "Partial Interest Repayment for Loan #{$loan->id}",
            'credit_amount' => $interestToRepay,
            'coa_id' => $LoanGlMapping->interest_receivable_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);
        
        // If money left, repay principal
        $remainingBalance = $amountAvailable - $interestToRepay;
        if ($remainingBalance > 0) {
            Journal::create([
                'type' => 'debit',
                'description' => "Partial Principal Repayment for Loan #{$loan->id}",
                'debit_amount' => $remainingBalance,
                'coa_id' => $SavingGlMapping->control_gl,
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
            ]);
            Journal::create([
                'type' => 'credit',
                'description' => "Partial Principal Repayment for Loan #{$loan->id}",
                'credit_amount' => $remainingBalance,
                'coa_id' => $LoanGlMapping->control_gl,
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
            ]);
        }
    }

    // Function to process missed repayment
    private function processMissedRepayment($repaymentSchedule, $loan, $savings, $LoanGlMapping, $SavingGlMapping)
    {
        Journal::create([
            'type' => 'debit',
            'description' => "Missed Repayment - Principal Overdue for Loan #{$loan->id}",
            'debit_amount' => $repaymentSchedule->loan_amount,
            'coa_id' => $LoanGlMapping->principal_overdue_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);
        Journal::create([
            'type' => 'credit',
            'description' => "Missed Repayment - Loan Account for Loan #{$loan->id}",
            'credit_amount' => $repaymentSchedule->loan_amount,
            'coa_id' => $LoanGlMapping->control_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);

        $interestToRepay = $repaymentSchedule->interest_repayment;

        Journal::create([
            'type' => 'debit',
            'description' => "Interest Repayment for Loan #{$loan->id}",
            'debit_amount' => $interestToRepay,
            'coa_id' => $LoanGlMapping->interest_income_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);
        Journal::create([
            'type' => 'credit',
            'description' => "Partial Interest Repayment for Loan #{$loan->id}",
            'credit_amount' => $interestToRepay,
            'coa_id' => $LoanGlMapping->interest_in_suspense_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);


        Journal::create([
            'type' => 'debit',
            'description' => "Interest Repayment for Loan #{$loan->id}",
            'debit_amount' => $interestToRepay,
            'coa_id' => $LoanGlMapping->interest_overdue__gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);
        Journal::create([
            'type' => 'credit',
            'description' => "Partial Interest Repayment for Loan #{$loan->id}",
            'credit_amount' => $interestToRepay,
            'coa_id' => $LoanGlMapping->interest_receivable_gl,
            'company_id' => auth()->user()->company_id,
            'branch_id' => auth()->user()->branch_id,
        ]);
    }

}

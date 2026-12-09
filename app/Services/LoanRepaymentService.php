<?php
namespace App\Services;

use App\Events\LoanRepaymentSucceeded;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Schedule;
use App\Models\SavingsTransaction;
use App\Models\LoanAccountTransaction;
use App\Models\Repayment;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class LoanRepaymentService
{
    use ApiResponse;

    public function processRepayment($loan, $savings, $amount)
    {
   
        // Fetch Loan GL Mapping
        $LoanGlMapping = AccountGlMapping::where("product_id", $loan->loan_product_id)
            ->where("product_type", "loan")
            ->first();

        $SavingGlMapping = AccountGlMapping::where("product_id", $savings->savings_product_id)->where("product_type", "savings")->first();


        if (!$LoanGlMapping) {
            return $this->error('Loan GL Mapping not found!');
        }


        if (!$SavingGlMapping) {
            return $this->error('Savings GL Mapping not found!');
        }

        $loanSchedule = Schedule::where("loan_id", $loan->id)
            ->where("status", "pending")
            ->first();

        $savingsbalance = $savings->available_balance;
        // dd($savings);

        if ($LoanGlMapping && $SavingGlMapping && $loanSchedule) {
            Log::info($loan->loan_account_number . ' - Processing Loan Repayment');

            if ($savingsbalance >= $loanSchedule->due_amount) {
                // Full payment
                $this->payFull($loan, $savings, $loanSchedule, $LoanGlMapping, $SavingGlMapping, $savingsbalance);
            }else{
                return $this->error('Insufficient fund in savings account!');
            }

            // if ($loanSchedule->due_amount > $savingsbalance && $savingsbalance >= $loanSchedule->interest_repayment) {
            //     // Partial payment, pay interest
            //     $this->payInterestOnly($loan, $savings, $loanSchedule, $LoanGlMapping, $SavingGlMapping, $savingsbalance);
            // } elseif ($loanSchedule->due_amount > $savingsbalance && $savingsbalance < $loanSchedule->interest_repayment) {
            //     // No money to pay
            //     dd($SavingGlMapping);
            //     $this->noMoneyToPay($loan, $loanSchedule, $LoanGlMapping, $SavingGlMapping);
            // }

            // Update schedule status if fully paid
            $allRepayments = Repayment::where("schedule_id", $loanSchedule->id)->where('status','approved')->sum("total_amount_paid");
            if ($allRepayments >= $loanSchedule->due_amount) {
                $loanSchedule->status = "completed";
                $loanSchedule->save();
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

            $borrower = Borrower::find($loan->borrower_id);
            if ($borrower) {
                event(new LoanRepaymentSucceeded(
                    borrower:           $borrower,
                    loan:               $loan,
                    amountPaid:         (float) $amount,
                    outstandingBalance: (float) $loan->principal_balance,
                ));
            }

            return $this->success('Repayment completed successfully!');
        }

       return $this->error('Loan repayment not processed!');
    }

   
    private function payInterestOnly($loan, $savings, $loanSchedule, $LoanGlMapping, $SavingGlMapping, $savingsbalance)
    {
        Log::info($loan->loan_account_number . ' - Customer has partial money to pay');
        $narration = 'Loan Interest Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;

        // Debit savings for interest
        $savingsAccount = new SavingsTransaction();
        $savingsAccount->borrower_id = $savings->borrower_id;
        $savingsAccount->savings_id = $savings->id;
        $savingsAccount->transaction_type = 'debit';
        $savingsAccount->transaction_amount = $loanSchedule->interest_repayment;
        $savingsAccount->transaction_date = Carbon::now()->format('Y-m-d');
        $savingsAccount->transaction_time  = Carbon::now()->format('H:i:s');
        $savingsAccount->transaction_description = $narration;
        $savingsAccount->balance =  $savingsbalance - $loanSchedule->interest_repayment;
        $savingsAccount->debit = $loanSchedule->interest_repayment;
        $savingsAccount->company_id = $savings->company_id;
        $savingsAccount->branch_id = $savings->branch_id;
        $savingsAccount->save();

        // Update savings balance
        $savings->available_balance = $savingsbalance - $loanSchedule->interest_repayment;
        $savings->ledger_balance = $savingsbalance - $loanSchedule->interest_repayment;
        $savings->save();

        // Journal entry: Debit savings, credit interest receivable
        $chartOfAccountService = new \App\Services\ChartOfAccountService;
        $chartOfAccountService->addJournalEntry(
            $loanSchedule->interest_repayment,
            $SavingGlMapping->control_gl,
            $LoanGlMapping->interest_receivable_gl,
            $narration,
            Carbon::now(),
            'Repayment',
            $savings->id,
            'savings',
            $loan->id,
            'loan'
        );

        // Log repayment for interest paid
        Repayment::create([
            "schedule_id" => $loanSchedule->id,
            "loan_id" => $loan->id,
            "collection_date" => Carbon::now(),
            "borrower_id" => $loan->borrower_id,
            "collected_by" => 'system',
            "description" => $narration,
            "repayment_method" => 'automated',
            "total_amount_paid" => convertFloat($loanSchedule->interest_repayment),
            "branch_id" => $savings->branch_id,
            "company_id" => $savings->company_id,
            'status' => 'approved'
        ]);

        // Treat principal as overdue
        $loanAccount = new LoanAccountTransaction();
        $loanAccount->loan_id = $loan->id;
        $loanAccount->transaction_type = 'Repayment';
        $loanAccount->amount = $loanSchedule->loan_amount;
        $loanAccount->transaction_date = Carbon::now();
        $loanAccount->reference = 'Loan Repayment for loan #' . $loan->loan_account_number;
        $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;
        $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;
        $loanAccount->balance_after += $loanSchedule->loan_amount;
        $loanAccount->company_id = $loan->company_id;
        $loanAccount->branch_id = $loan->branch_id;
        $loanAccount->save();

        $chartOfAccountService->addJournalEntry(
            $loanSchedule->loan_amount,
            $LoanGlMapping->principal_overdue_gl,
            $LoanGlMapping->control_gl,
            $narration,
            Carbon::now(),
            'Repayment',
            $loan->id,
            'loan'
        );

        // Create pending repayment for principal
        Repayment::create([
            "schedule_id" => $loanSchedule->id,
            "loan_id" => $loan->id,
            "collection_date" => Carbon::now(),
            "borrower_id" => $loan->borrower_id,
            "collected_by" => 'system',
            "description" => 'Principal Overdue',
            "repayment_method" => 'automated',
            "total_amount_paid" => convertFloat($loanSchedule->loan_amount),
            "branch_id" => $loan->branch_id,
            "company_id" => $loan->company_id,
            'status' => 'hold'
        ]);

        return true;
    }

    private function noMoneyToPay($loan, $loanSchedule, $LoanGlMapping, $SavingGlMapping)
    {
        Log::info($loan->loan_account_number . ' - Customer has no money to pay');
        $narration = 'Loan Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;
        $loanAccount->loan_id = $loan->id;
        $loanAccount->transaction_type = 'Repayment';
        $loanAccount->amount = $loanSchedule->loan_amount;
        $loanAccount->transaction_date = Carbon::now();
        $loanAccount->reference = $narration;
        $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;
        $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;
        $loanAccount->balance_after += $loanSchedule->loan_amount;
        $loanAccount->company_id = $loan->company_id;
        $loanAccount->branch_id = $loan->branch_id;
        $loanAccount->save();

        $chartOfAccountService = new \App\Services\ChartOfAccountService;
        $chartOfAccountService->addJournalEntry(
            $loanSchedule->loan_amount,
            $LoanGlMapping->principal_overdue_gl,
            $LoanGlMapping->control_gl,
            $narration,
            Carbon::now(),
            'Repayment',
            $loan->id,
            'loan'
        );

        // Pending repayment for principal
        Repayment::create([
            "schedule_id" => $loanSchedule->id,
            "loan_id" => $loan->id,
            "collection_date" => Carbon::now(),
            "borrower_id" => $loan->borrower_id,
            "collected_by" => 'system',
            "description" => 'Principal-Overdue',
            "repayment_method" => 'automated',
            "total_amount_paid" => convertFloat($loanSchedule->loan_amount),
            "branch_id" => $loan->branch_id,
            "company_id" => $loan->company_id,
            'status' => 'hold'
        ]);

        // Journal: Debit interest income, credit interest in suspense
        $chartOfAccountService->addJournalEntry(
            convertFloat($loanSchedule->interest_repayment),
            $LoanGlMapping->interest_income_gl,
            $LoanGlMapping->interest_in_suspense_gl,
            $narration,
            Carbon::now(),
            'Repayment',
            $loan->id,
            'loan'
        );

        // Pending repayment for interest
        Repayment::create([
            "schedule_id" => $loanSchedule->id,
            "loan_id" => $loan->id,
            "collection_date" => Carbon::now(),
            "borrower_id" => $loan->borrower_id,
            "collected_by" => 'system',
            "description" => 'Income-Suspense-overdue-receivable',
            "repayment_method" => 'automated',
            "total_amount_paid" => convertFloat($loanSchedule->interest_repayment),
            "branch_id" => $loan->branch_id,
            "company_id" => $loan->company_id,
            'status' => 'hold'
        ]);

        // Journal: Debit interest overdue, credit interest receivable
        $chartOfAccountService->addJournalEntry(
            convertFloat($loanSchedule->interest_repayment),
            $LoanGlMapping->interest_overdue_gl,
            $LoanGlMapping->interest_receivable_gl,
            $narration,
            Carbon::now(),
            'Repayment',
            $loan->id,
            'loan'
        );

        return true;
    }

    private function payFull($loan, $savings, $loanSchedule, $LoanGlMapping, $SavingGlMapping, $savingsbalance)
    {
        Log::info($loan->loan_account_number . ' - Customer has full money to pay');
        $narration = 'Loan Principal Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;

        // Check for pending repayments
        $hold_repayment = Repayment::where('borrower_id', $loan->borrower_id)->where('status','hold')->get();
        $chartOfAccountService = new \App\Services\ChartOfAccountService;

        if ($hold_repayment->isNotEmpty()) {
            foreach ($hold_repayment as $hold) {
                // Principal Overdue
                if ($hold->description == 'Principal Overdue') {
                    $savingsAccount = new SavingsTransaction();
                    $savingsAccount->borrower_id = $savings->borrower_id;
                    $savingsAccount->savings_id = $savings->id;
                    $savingsAccount->transaction_type = 'debit';
                    $savingsAccount->transaction_amount = $hold->total_amount_paid;
                    $savingsAccount->transaction_date = Carbon::now()->format('Y-m-d');
                    $savingsAccount->transaction_time  = Carbon::now()->format('H:i:s');
                    $savingsAccount->transaction_description = 'Loan Repayment for loan #' . $loan->loan_account_number;
                    $savingsAccount->balance = $savingsbalance - $hold->total_amount_paid;
                    $savingsAccount->debit = $hold->total_amount_paid;
                    $savingsAccount->company_id = $savings->company_id;
                    $savingsAccount->branch_id = $savings->branch_id;
                    $savingsAccount->save();

                    $savings->available_balance = $savingsbalance - $hold->total_amount_paid;
                    $savings->ledger_balance = $savingsbalance - $hold->total_amount_paid;
                    $savings->save();

                    $chartOfAccountService->addJournalEntry(
                        $hold->total_amount_paid,
                        $SavingGlMapping->control_gl,
                        $LoanGlMapping->principal_overdue_gl,
                        $narration,
                        Carbon::now(),
                        'Repayment',
                        $savings->id,
                        'savings',
                        $loan->id,
                        'loan'
                    );

                    $hold->status = 'approved';
                    $hold->save();
                }

                // Income-Suspense-overdue-receivable
                if ($hold->description == 'Income-Suspense-overdue-receivable') {
                    $chartOfAccountService->addJournalEntry(
                        $hold->total_amount_paid,
                        $LoanGlMapping->interest_in_suspense_gl,
                        $LoanGlMapping->interest_income_gl,
                        $narration,
                        Carbon::now(),
                        'Repayment',
                        $loan->id,
                        'loan'
                    );

                    $savingsAccount = new SavingsTransaction();
                    $savingsAccount->borrower_id = $savings->borrower_id;
                    $savingsAccount->savings_id = $savings->id;
                    $savingsAccount->transaction_type = 'debit';
                    $savingsAccount->transaction_amount = $hold->total_amount_paid;
                    $savingsAccount->transaction_date = Carbon::now()->format('Y-m-d');
                    $savingsAccount->transaction_time  = Carbon::now()->format('H:i:s');
                    $savingsAccount->transaction_description = 'Loan Repayment for loan #' . $loan->loan_account_number;
                    $savingsAccount->balance = $savingsbalance - $hold->total_amount_paid;
                    $savingsAccount->debit = $hold->total_amount_paid;
                    $savingsAccount->company_id = $savings->company_id;
                    $savingsAccount->branch_id = $savings->branch_id;
                    $savingsAccount->save();

                    $savings->available_balance = $savingsbalance - $hold->total_amount_paid;
                    $savings->ledger_balance = $savingsbalance - $hold->total_amount_paid;
                    $savings->save();

                    $chartOfAccountService->addJournalEntry(
                        $hold->total_amount_paid,
                        $SavingGlMapping->control_gl,
                        $LoanGlMapping->interest_overdue_gl,
                        $narration,
                        Carbon::now(),
                        'Repayment',
                        $savings->id,
                        'savings',
                        $loan->id,
                        'loan'
                    );

                    $hold->status = 'approved';
                    $hold->save();
                }
            }
        } else {
            // Normal full repayment
            $loanAccount = new LoanAccountTransaction();
            $loanAccount->loan_id = $loan->id;
            $loanAccount->transaction_type = 'Repayment';
            $loanAccount->amount = $loanSchedule->loan_amount;
            $loanAccount->transaction_date = Carbon::now();
            $loanAccount->reference = $narration;
            $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;
            $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;
            $loanAccount->balance_after += $loanSchedule->loan_amount;
            $loanAccount->company_id = $savings->company_id;
            $loanAccount->branch_id = $savings->branch_id;
            $loanAccount->save();

            // Debit savings for principal
            $savingsAccount = new SavingsTransaction();
            $savingsAccount->borrower_id = $savings->borrower_id;
            $savingsAccount->savings_id = $savings->id;
            $savingsAccount->transaction_type = 'debit';
            $savingsAccount->transaction_amount = $loanSchedule->loan_amount;
            $savingsAccount->transaction_date = Carbon::now()->format('Y-m-d');
            $savingsAccount->transaction_time  = Carbon::now()->format('H:i:s');
            $savingsAccount->transaction_description = $narration;
            $savingsAccount->balance = $savingsbalance - $loanSchedule->loan_amount;
            $savingsAccount->debit = $loanSchedule->loan_amount;
            $savingsAccount->company_id = $savings->company_id;
            $savingsAccount->branch_id = $savings->branch_id;
            $savingsAccount->save();

            $savings->available_balance = $savingsbalance - $loanSchedule->loan_amount;
            $savings->ledger_balance = $savingsbalance - $loanSchedule->loan_amount;
            $savings->save();

            $savingsbalance -= $loanSchedule->loan_amount;

            $chartOfAccountService->addJournalEntry(
                $loanSchedule->loan_amount,
                $SavingGlMapping->control_gl,
                $LoanGlMapping->control_gl,
                $narration,
                Carbon::now(),
                'Repayment',
                $savings->id,
                'savings',
                $loan->id,
                'loan'
            );

            // Pay interest
            $interestNarration = 'Loan Interest Repayment for loan #' . $loan->loan_account_number . " - " . $loan->borrower->first_name . " " . $loan->borrower->last_name;
            $savingsAccount = new SavingsTransaction();
            $savingsAccount->borrower_id = $savings->borrower_id;
            $savingsAccount->savings_id = $savings->id;
            $savingsAccount->transaction_type = 'debit';
            $savingsAccount->transaction_amount = $loanSchedule->interest_repayment;
            $savingsAccount->transaction_date = Carbon::now()->format('Y-m-d');
            $savingsAccount->transaction_time  = Carbon::now()->format('H:i:s');
            $savingsAccount->transaction_description = $interestNarration;
            $savingsAccount->balance = $savingsbalance - $loanSchedule->interest_repayment;
            $savingsAccount->debit = $loanSchedule->interest_repayment;
            $savingsAccount->company_id = $savings->company_id;
            $savingsAccount->branch_id = $savings->branch_id;
            $savingsAccount->save();

            $savings->available_balance = $savingsbalance - $loanSchedule->interest_repayment;
            $savings->ledger_balance = $savingsbalance - $loanSchedule->interest_repayment;
            $savings->save();

            $chartOfAccountService->addJournalEntry(
                $loanSchedule->interest_repayment,
                $SavingGlMapping->control_gl,
                $LoanGlMapping->interest_receivable_gl,
                $interestNarration,
                Carbon::now(),
                'Repayment',
                $savings->id,
                'savings'
            );

            Repayment::create([
                "schedule_id" => $loanSchedule->id,
                "loan_id" => $loan->id,
                "collection_date" => Carbon::now(),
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
        Log::info($loan->loan_account_number . ' - Loan Repayment Processed Successfully');

        return true;
    }



}

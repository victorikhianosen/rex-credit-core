<?php

namespace App\Services;

use App\Services\LoanLedgerService;
use App\Models\AccountGlMapping;
use App\Models\Loan;
use App\Models\Savings;
use App\Models\Schedule;
use App\Services\SavingsLedgerService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LoanClosureService
{
    public function closeLoanById(int $loanId, array $data): string
    {
        $fees = (float)($data['fees'] ?? 0);
        $defaultInterest = (float)($data['default_interest'] ?? 0);
        $principalOverride = $data['principal'] ?? null;
        $requireOutstanding = $data['require_outstanding'] ?? true;
        $reference = $data['reference'] ?? bin2hex(random_bytes(4));

        return DB::transaction(function () use (
            $loanId,
            $fees,
            $defaultInterest,
            $principalOverride,
            $requireOutstanding,
            $reference
        ) {
            $loanQuery = Loan::where('id', $loanId);
            if ($requireOutstanding) {
                $loanQuery->where(function ($q) {
                    $q->where('principal_balance', '>', 0)
                        ->orWhere('loan_arrears', '>', 0);
                });
            }



            $loan = $loanQuery->lockForUpdate()->first();
            if (!$loan || $loan->loan_status == 'closed') {
                throw new \RuntimeException('Loan not found or already closed.');
            }

            $savings = Savings::where('borrower_id', $loan->borrower_id)
                ->lockForUpdate()
                ->first();

            if (!$savings) {
                throw new \RuntimeException("Savings account not found for borrower {$loan->borrower_id}.");
            }

            $LoanGlMapping = AccountGlMapping::where('product_type', 'loan')
                ->where('product_id', $loan->loan_product_id)
                ->first();

            $SavingGlMapping = AccountGlMapping::where('product_id', $savings->savings_product_id)
                ->where('product_type', 'savings')
                ->first();

            if (!$LoanGlMapping || !$SavingGlMapping) {
                Log::warning("CloseLoan: GL mapping missing for loan {$loan->id} or savings {$savings->id}.");
                throw new \RuntimeException('GL mapping missing for loan closure.');
            }

            $principalAmount = $principalOverride !== null ? (float)$principalOverride : (float)$loan->principal_balance;
            $accruedInterest = (float)$loan->accrued_interest;
            $totalDue = $principalAmount + $fees + $defaultInterest;

            $available = number_format((float)$savings->available_balance, 2, '.', '');
            $due = number_format((float)$totalDue, 2, '.', '');

            // dd($available, $defaultInterest, $accruedInterest, $due, $principalAmount, bccomp($available, $due, 2) < 0);
            if (bccomp($available, $due, 2) < 0) {
                throw new \RuntimeException('Insufficient balance to close loan.');
            }

            $businessDate = business_date($loan->company_id);
            $ts = Carbon::parse($businessDate);

            $narrationBase = "Loan Closure for {$loan->borrower->first_name} {$loan->borrower->last_name} #{$loan->loan_account_number}";

            $loanSchedule = Schedule::where('loan_id', $loan->id)
                ->orderBy('repayment_date', 'desc')
                ->first();

            if (!$loanSchedule) {
                throw new \RuntimeException("Loan schedule not found for loan {$loan->id}.");
            }

            $savingsEvents = [
                [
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
                    'apply_holds' => false,
                    'status' => 'approved',
                ],

                [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'debit',
                    'amount' => $defaultInterest,
                    'second_leg_coa_id' => $LoanGlMapping->interest_income_gl,
                    'transaction_date' => $ts->toDateString(),
                    'description' => $narrationBase . ' (Interest Repayment)',
                    'narration' => $narrationBase,
                    'reference' => $reference,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'apply_holds' => false,
                    'status' => 'approved',
                ],

            ];


            if ($fees > 0) {
                if (empty($LoanGlMapping->fees_gl)) {
                    throw new \RuntimeException('Loan fee GL mapping is missing for loan closure.');
                }

                $savingsEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'debit',
                    'amount' => $fees,
                    'second_leg_coa_id' => $LoanGlMapping->fees_gl,
                    'transaction_date' => $ts->toDateString(),
                    'description' => $narrationBase . ' (Fees)',
                    'narration' => $narrationBase,
                    'reference' => $reference,
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'apply_holds' => false,
                    'status' => 'approved',
                ];
            }


            DB::table('repayments')->insert([
                'schedule_id' => $loanSchedule->id,
                'loan_id' => $loan->id,
                'collection_date' => $ts->toDateString(),
                'borrower_id' => $loan->borrower_id,
                'collected_by' => 'system',
                'description' => 'Loan Repayment',
                'repayment_method' => 'automated',
                'total_amount_paid' => round($totalDue, 2),
                'branch_id' => $savings->branch_id,
                'company_id' => $savings->company_id,
                'status' => 'approved',
                'paid_principal' => $principalAmount,
                'paid_interest' => $defaultInterest,
                'created_at' => $businessDate,
                'updated_at' => $businessDate,
            ]);

            DB::table('schedules')->where('loan_id', $loan->id)->update([
                'status' => 'completed',
                'updated_at' => $businessDate,
            ]);

            $journalRows = [];


            //credit interest receivable and debit interest income - accrued interest = 33450
            //debit customer and credit interest income - default interest

            if ($defaultInterest > 0) {

                $journalRows[] = [
                    'branch_id' => $loan->branch_id,
                    'coa_id' => $LoanGlMapping->interest_income_gl,
                    'company_id' => $loan->company_id,
                    'borrower_id' => $loan->borrower_id,
                    'debit_amount' => $accruedInterest,
                    'credit_amount' => 0,
                    'description' => 'Reversal of Interest' . $narrationBase,
                    'type' => 'debit',
                    'journal_date' => $ts->toDateString(),
                    'narration' => $narrationBase . ' (Reversal of Loan Accrual)',
                    'link_id' => $loan->id,
                    'link_type' => 'loan',
                    'status' => 'approved',
                    'created_at' => $businessDate,
                    'updated_at' => $businessDate,
                ];

                $journalRows[] = [
                    'branch_id' => $loan->branch_id,
                    'coa_id' => $LoanGlMapping->interest_receivable_gl,
                    'company_id' => $loan->company_id,
                    'borrower_id' => $loan->borrower_id,
                    'debit_amount' => 0,
                    'credit_amount' => $accruedInterest,
                    'description' => 'Repayment' . $narrationBase,
                    'type' => 'credit',
                    'journal_date' => $ts->toDateString(),
                    'narration' => $narrationBase . ' (Reversal of Loan Accrual)',
                    'link_id' => $loan->id,
                    'link_type' => 'loan',
                    'status' => 'approved',
                    'created_at' => $businessDate,
                    'updated_at' => $businessDate,
                ];
                
            }

            // dd($savingsEvents, $journalRows);

            // dd($savingsEvents);
            app(SavingsLedgerService::class)->postBatch($savingsEvents, [
                'batch_ref' => $reference,
                'now' => $businessDate . ' ' . $ts->format('H:i:s'),
            ]);

            if (!empty($journalRows)) {
                // Log::info("Posting " . count($journalRows) . " journal entries for loan closure of loan_id={$loan->id}");
                app(LoanLedgerService::class)->post($journalRows);
            }

            $loan->update([
                'principal_balance' => 0,
                'loan_arrears' => 0,
                'total_outstanding_amount' => 0,
                'total_outstanding_principal' => 0,
                'due_interest' => (float)$loan->due_interest + $defaultInterest,
                'due_principal' => (float)$loan->due_principal + $principalAmount,
                'paid_interest' => (float)$loan->paid_interest + $defaultInterest,
                'paid_principal' => (float)$loan->paid_principal + $principalAmount,
                'loan_status' => 'closed',
                'loan_status_name' => 'Fully Paid',
                'provision_status' => 'Performing',
                'description' => 'Performing',
                'loan_title' => 'Loan Closed at ' . $businessDate,
            ]);

            // All done
            // save the code down here

            return 'Loan closed successfully.';
        });
    }
}

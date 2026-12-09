<?php

namespace App\Services;

use App\Models\AccountGlMapping;
use App\Models\BaasTransaction;
use App\Services\Baas\LoanCashMovements;
use App\Models\Loan;
use App\Models\LoanAccountTransaction;
use App\Models\LoanFee;
use App\Models\LoanFeesValue;
use App\Models\LoanStatusHistory;
use App\Models\Schedule;
use App\Models\Savings;
use App\Models\User;
use App\Services\SavingsLedgerService;
use RuntimeException;

final class LoanService
{
    /**
     * Credit the customer's BaaS wallet with what they will receive, before the loan is booked.
     * Call it BEFORE opening a database transaction; createSingleLoan() then refuses to book a
     * loan whose funds are not at BaaS. Returns null when loans do not move money via BaaS.
     */
    public function fundDisbursement(array $data, User $user, Savings $savings): ?BaasTransaction
    {
        $cash = app(LoanCashMovements::class);
        if (! $cash->enabled()) {
            return null;
        }

        $principal = (float) str_replace(',', '', (string) ($data['loan_principal_amount'] ?? 0));
        $net = number_format($principal - $this->upfrontFees($data, $principal, $user), 2, '.', '');

        return $cash->fundDisbursement($savings, (string) $data['loan_account_number'], $net, $user->company_id);
    }

    /** The fees debited from the customer at disbursement; mirrors what disburseAndPost() will post. */
    private function upfrontFees(array $data, float $principal, User $user): float
    {
        $mapping = AccountGlMapping::where('product_id', $data['loan_product_id'] ?? null)
            ->where('product_type', 'loan')
            ->first();
        if (! $mapping || $mapping->fees_gl == null) {
            return 0.0;
        }

        $total = 0.0;
        foreach (LoanFee::where('company_id', $user->company_id)->get() as $fee) {
            $value = $data['loan_fee_id_' . $fee->id] ?? null;
            if (is_numeric($value) && (float) $value > 0) {
                $total += round($principal * ((float) $value / 100), 2);
            }
        }

        return $total;
    }

    public function createSingleLoan(array $data, User $user, Savings $savings): Loan
    {
        $principal = str_replace(',', '', $data['loan_principal_amount'] ?? 0);
        $rawRate = $data['loan_interest'] ?? 0.0;

        $period = strtolower(trim($data['loan_interest_period'] ?? 'year'));
        $annualRatePercent = match ($period) {
            'day', 'daily' => $rawRate * 365,
            'week', 'weekly' => $rawRate * 52,
            'month', 'monthly' => $rawRate * 12,
            default => $rawRate
        };

        $interestRateDecimal = floatval($rawRate) / 100;
        $interestAmount = 0;
        $dailyInterest = 0;

        if ($period == 'day' || $period == 'daily') {
            $interestAmount = $principal * floatval($interestRateDecimal);
            $dailyInterest = round(($principal * ($rawRate / 100)), 6);
        } elseif ($period == 'week' || $period == 'weekly') {
            $interestAmount = $principal * floatval($interestRateDecimal) * 7;
            $dailyInterest = round(($principal * ($rawRate / 100)) / 7, 6);
        } elseif ($period == 'month' || $period == 'monthly') {
            $interestAmount = $principal * floatval($interestRateDecimal);
            $dailyInterest = round(($principal * ($rawRate / 100)) / 30, 6);
        } elseif ($period == 'year' || $period == 'annual' || $period == 'annum') {
            $interestAmount = $principal * floatval($interestRateDecimal);
            $dailyInterest = round(($principal * ($annualRatePercent / 100)) / 365, 6);
        }

        // Generate application ID (or reuse provided)
        $latestApplication = Loan::latest('application_id')->first();
        $newApplicationId = $latestApplication ? $latestApplication->application_id + 1 : 10001;
        $applicationId = $data['application_id'] ?? ($data['loan_application_id'] ?? $newApplicationId);

        $loan = new Loan();
        $loan->loan_account_number = $data['loan_account_number'] ?? null;
        $loan->application_id = $applicationId;
        $loan->borrower_id = $data['borrower_id'] ?? null;
        $loan->loan_amount = $principal;
        $loan->disbursement_date = $data['loan_released_date'] ?? null;
        $loan->loan_release_date = $data['loan_released_date'] ?? null;
        $loan->interest_method = $data['loan_interest_method'] ?? null;
        $loan->interest_type = $data['loan_interest_type'] ?? null;
        $loan->interest_amount = $interestAmount;
        $loan->loan_interest_rate = $data['loan_interest'] ?? null;
        $loan->loan_duration = $data['loan_duration'] ?? null;
        $loan->loan_duration_period = $data['loan_duration_period'] ?? null;
        $loan->repayment_cycle = $data['loan_payment_scheme_id'] ?? null;
        $loan->number_of_repayments = $data['loan_num_of_repayments'] ?? null;
        $loan->loan_account_balance = $data['dea_cash_bank_account'] ?? null;
        $loan->loan_status = $data['loan_status_id'] ?? null;
        $loan->loan_product_id = $data['loan_product_id'] ?? null;
        $loan->loan_status_name = $data['loan_status_name'] ?? 'Open';
        $loan->loan_interest_period = $data['loan_interest_period'] ?? 'Month';
        $loan->daily_interest_amount = $dailyInterest;

        // Interest fields
        $loan->accrued_interest = 0;
        $loan->paid_interest = 0;
        $loan->due_interest = 0;
        $loan->last_payment_amount = 0;

        $loan->branch_id = $user->branch_id;
        $loan->company_id = $user->company_id;
        $loan->loan_title = $data['loan_title'] ?? null;
        if (isset($data['loan_description'])) {
            $loan->description = $data['loan_description'];
        } elseif (isset($data['description'])) {
            $loan->description = $data['description'];
        }

        $loan->ippis = $data['ippis'] ?? null;
        $loan->mda = $data['mda'] ?? null;
        $loan->account_officer_id = $data['account_officer_id'] ?? null;

        $loan->save();

        $this->createScheduleAndUpdateLoan($loan, $data, $user);
        $this->storeLoanFees($loan, $data, $user);

        if ($this->isLoanOpen($loan)) {
            $this->disburseAndPost($loan, $savings, $data, $user);
        }

        return $loan;
    }

    private function createScheduleAndUpdateLoan(Loan $loan, array $data, User $user): void
    {
        $totalDueAmount = 0;
        $balloonRepaymentAmount = 0;
        $balanceAmount = str_replace(',', '', $data['loan_principal_amount'] ?? 0);
        $amountPaid = 0;
        $amortizationDue = 0;

        $scheduleData = $data;
        $scheduleData['company_id'] = $user->company_id;
        $repayments = getRepaymentSchedule($scheduleData);
        $schedules = $repayments['schedules'] ?? [];

        foreach ($schedules as $key => $schedule) {
            $dueAmount = round($schedule['due_amount'], 2);
            $principalAmount = round($schedule['loan_amount'], 2);
            $interestRepayment = round($schedule['interest_repayment'], 2);
            $principalBalance = round($schedule['principal_balance'], 2);

            Schedule::create([
                'loan_id' => $loan->id,
                'repayment_date' => $schedule['repayment_date'],
                'due_amount' => $dueAmount,
                'principal_balance' => $principalBalance,
                'interest_repayment' => $interestRepayment,
                'loan_amount' => $principalAmount,
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
            ]);

            $totalDueAmount += $dueAmount;
            $amortizationDue += $principalAmount;

            if ($key + 1 == count($schedules)) {
                $balloonRepaymentAmount = $balanceAmount;
                $loan->maturity_date = $schedule['repayment_date'];
            }
        }

        $loan->total_outstanding_amount = $totalDueAmount;
        $loan->balloon_repayment_amount = $balloonRepaymentAmount;
        $loan->principal_balance = $balanceAmount;
        $loan->total_outstanding_principal = $balanceAmount;
        $loan->amortization_due = $amortizationDue;
        $loan->paid_principal = $amountPaid;

        $loan->next_repayment_date = calculateNextRepaymentDate($loan);
        $loan->days_past_due = 0;
        $loan->days_past_maturity = 0;
        $loan->days_to_maturity = $loan->maturity_date ? (int) now()->diffInDays($loan->maturity_date, false) : null;
        $loan->past_due = 0;
        $loan->past_due_principal = 0;
        $loan->past_due_interest = 0;
        $loan->loan_arrears = 0;

        Loan::withoutPastDueGuard(function () use ($loan) {
            $loan->save();
        });

        LoanStatusHistory::create([
            'loan_id' => $loan->id,
            'branch_id' => $user->branch_id,
            'company_id' => $user->company_id,
        ]);
    }

    private function storeLoanFees(Loan $loan, array $data, User $user): void
    {
        $loanFeeIds = array_filter(array_keys($data), function ($key) {
            return strpos($key, 'loan_fee_id_') === 0;
        });

        $loanFeeIds = array_map(function ($key) {
            return str_replace('loan_fee_id_', '', $key);
        }, $loanFeeIds);

        $loanFees = LoanFee::whereIn('id', $loanFeeIds)->get();

        if ($loanFees->isEmpty()) {
            return;
        }

        foreach ($loanFees as $loanFee) {
            $feeValue = $data['loan_fee_id_' . $loanFee->id] ?? null;
            if ($feeValue !== '' && $feeValue !== null) {
                LoanFeesValue::create([
                    'loan_id' => $loan->id,
                    'loan_fees_id' => $loanFee->id,
                    'value' => $feeValue,
                    'branch_id' => $user->branch_id,
                    'company_id' => $user->company_id,
                ]);
            }
        }
    }

    private function disburseAndPost(Loan $loan, Savings $savings, array $data, User $user): void
    {
        $loanGlMapping = AccountGlMapping::where('product_id', $loan->loan_product_id)
            ->where('product_type', 'loan')
            ->first();

        $savingGlMapping = AccountGlMapping::where('product_id', $savings->savings_product_id)
            ->where('product_type', 'savings')
            ->first();

        if (!$loanGlMapping) {
            throw new RuntimeException('GL mapping not found for this loan product.');
        }

        if (!$savingGlMapping) {
            throw new RuntimeException('GL mapping not found for this savings product.');
        }

        if ($loanGlMapping->control_gl == null || $savingGlMapping->control_gl == null) {
            throw new RuntimeException('Please set the GL mapping for this loan and savings product.');
        }

        app(LoanCashMovements::class)->assertFunded((string) $loan->loan_account_number);

        $loanAccount = new LoanAccountTransaction();
        $loanAccount->loan_id = $loan->id;
        $loanAccount->transaction_type = 'debit';
        $loanAccount->amount = $loan->loan_amount;
        $loanAccount->transaction_date = business_date();
        $loanAccount->reference = 'Loan Disbursement for loan #' . $loan->loan_account_number;
        $loanAccount->gl_debit_coa_id = $loanGlMapping->control_gl;
        $loanAccount->gl_credit_coa_id = $savingGlMapping->control_gl ?? null;
        $loanAccount->balance_after = $loan->loan_amount;
        $loanAccount->company_id = $user->company_id;
        $loanAccount->branch_id = $user->branch_id;
        $loanAccount->save();

        $loangl = $data['dea_cash_bank_account'] ?? $loanGlMapping->control_gl;
        $batchRef = 'LOAN' . $loan->id . '-' . (int) (microtime(true) * 1000);
        $today = business_date();
        $events = [
            [
                'borrower_id' => $loan->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'credit',
                'amount' => $loan->loan_amount,
                'second_leg_coa_id' => $loangl,
                'transaction_date' => $today,
                'description' => 'Loan Disbursement for loan #' . $loan->loan_account_number,
                'narration' => 'Loan Disbursement for loan #' . $loan->loan_account_number,
                'reference' => $batchRef,
                'company_id' => $loan->company_id,
                'branch_id' => $loan->branch_id,
                'loan_id' => $loan->id,
                'link_id' => $savings->id,
                'link_type' => 'savings',
                'apply_holds' => true,
                'skip_overdraft' => false,
            ],
        ];

        $loanfees = LoanFee::where('company_id', $user->company_id)->get();
        if ($loanfees->isEmpty()) {
            app(SavingsLedgerService::class)->postBatch($events, [
                'batch_ref' => $batchRef,
                'now' => now()->toDateTimeString(),
            ]);
            app(LoanCashMovements::class)->markDisbursementPosted($loan);
            return;
        }

        foreach ($loanfees as $fee) {
            $feeValue = LoanFeesValue::where('loan_id', $loan->id)
                ->where('loan_fees_id', $fee->id)
                ->first();

            if (!$feeValue || $feeValue->value <= 0) {
                continue;
            }

            if ($loanGlMapping->fees_gl == null) {
                continue;
            }

            $feeAmount = $loan->loan_amount * ($feeValue->value / 100);
            $events[] = [
                'borrower_id' => $loan->borrower_id,
                'savings_id' => $savings->id,
                'direction' => 'debit',
                'amount' => $feeAmount,
                'second_leg_coa_id' => $fee->control_gl,
                'transaction_date' => $today,
                'description' => 'Loan Fees for loan #' . $loan->loan_account_number,
                'narration' => 'Loan Fees for loan #' . $loan->loan_account_number,
                'reference' => $batchRef,
                'company_id' => $loan->company_id,
                'branch_id' => $loan->branch_id,
                'loan_id' => $loan->id,
                'link_id' => $savings->id,
                'link_type' => 'savings',
            ];
        }

        app(SavingsLedgerService::class)->postBatch($events, [
            'batch_ref' => $batchRef,
            'now' => now()->toDateTimeString(),
        ]);

        app(LoanCashMovements::class)->markDisbursementPosted($loan);
    }

    private function isLoanOpen(Loan $loan): bool
    {
        return $loan->loan_status == 21 || $loan->loan_status_name == 'Open';
    }
}

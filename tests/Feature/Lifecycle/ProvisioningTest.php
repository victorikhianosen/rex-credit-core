<?php

namespace Tests\Feature\Lifecycle;

use App\Jobs\CaptureLoanDailySnapshotJob;
use App\Jobs\ProcessLoanProvisioningJob;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Savings;
use App\Services\LoanProvisioningReportService;
use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** Month-end loan provisioning posts balanced journals at the regulatory rates, once per month. */
class ProvisioningTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private Tenant $tenant;
    private int $productId;
    private array $provisionGl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create();
        $this->productId = $this->tenant->loanProduct();
        $this->provisionGl = $this->tenant->provisioningGl();
        $this->actingAs($this->tenant->user);
    }

    private function disburse(): Loan
    {
        $borrowerId = $this->tenant->borrower();
        $savings = Savings::withoutGlobalScopes()->find($this->tenant->savings($borrowerId, 'Rex Channels', 0));

        return app(LoanService::class)->createSingleLoan([
            'borrower_id' => $borrowerId, 'loan_product_id' => $this->productId, 'loan_account_number' => '0099000555',
            'loan_principal_amount' => '300000', 'loan_released_date' => $this->tenant->businessDate,
            'loan_interest_method' => 'flat_rate', 'loan_interest_type' => 'percentage', 'loan_interest' => '5',
            'loan_interest_period' => 'Month', 'loan_duration' => 2, 'loan_duration_period' => 'Months',
            'loan_payment_scheme_id' => 'monthly', 'loan_num_of_repayments' => 2, 'loan_status_name' => 'Open', 'loan_title' => 'Loan',
        ], $this->tenant->user, $savings);
    }

    private function setBusinessDate(string $date): void
    {
        DB::table('companies')->where('id', $this->tenant->companyId)->update(['business_date' => $date]);
    }

    private function provisionAt(string $date): void
    {
        $this->setBusinessDate($date);
        CaptureLoanDailySnapshotJob::dispatchSync($date, $this->tenant->companyId);
        ProcessLoanProvisioningJob::dispatchSync([], $this->tenant->companyId, $date);
    }

    /** Net credit on a provisioning GL (what the provision stands at). */
    private function glNet(string $codeKey): float
    {
        $id = $this->provisionGl[config("eod.provisioning.{$codeKey}")];

        return (float) DB::table('journals')->where('coa_id', $id)
            ->selectRaw('COALESCE(SUM(credit_amount),0) - COALESCE(SUM(debit_amount),0) AS net')->value('net');
    }

    private function expenseNet(): float
    {
        $id = $this->provisionGl[config('eod.provisioning.expense_gl_code')];

        return (float) DB::table('journals')->where('coa_id', $id)
            ->selectRaw('COALESCE(SUM(debit_amount),0) - COALESCE(SUM(credit_amount),0) AS net')->value('net');
    }

    private function monthEnd(Carbon $from): string
    {
        return $from->copy()->endOfMonth()->toDateString();
    }

    public function test_a_performing_loan_attracts_the_one_percent_general_provision(): void
    {
        $this->disburse();

        $this->provisionAt($this->monthEnd(now()));

        $this->assertEqualsWithDelta(3000, $this->glNet('general_gl_code'), 0.05, '1% of the 300,000 outstanding');
        $this->assertEquals(0, $this->glNet('specific_gl_code'));
        $this->assertEqualsWithDelta(3000, $this->expenseNet(), 0.05, 'the same amount is charged as expense');
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_provisioning_runs_only_on_the_last_day_of_the_month(): void
    {
        $this->disburse();
        $notMonthEnd = now()->startOfMonth()->addDays(2)->toDateString();
        if ($notMonthEnd === $this->monthEnd(now())) {
            $this->markTestSkipped('degenerate month');
        }

        $this->provisionAt($notMonthEnd);

        $this->assertEquals(0, $this->glNet('general_gl_code'));
        $this->assertSame(0, DB::table('journals')->where('batch_ref', 'like', 'PROVISION-%')->count());
    }

    public function test_running_the_same_month_again_replaces_the_provision_instead_of_doubling_it(): void
    {
        $this->disburse();
        $date = $this->monthEnd(now());

        $this->provisionAt($date);
        $this->provisionAt($date);

        $this->assertEqualsWithDelta(3000, $this->glNet('general_gl_code'), 0.05);
        $this->assertEqualsWithDelta(3000, $this->expenseNet(), 0.05);
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_the_next_month_reverses_the_last_and_provides_afresh(): void
    {
        $this->disburse();
        $this->provisionAt($this->monthEnd(now()));

        $next = $this->monthEnd(now()->addMonthNoOverflow());
        $this->provisionAt($next);

        // The loan's first installment is overdue by now (nothing collected it), so it may have moved
        // bucket. Whatever the bucket, the books carry one month's provision: what the report computes
        // for that date, with last month's already reversed.
        $service = app(LoanProvisioningReportService::class);
        $totals = $service->computeProvisionTotals($service->getComputedMap($this->tenant->companyId, true), $this->tenant->companyId);
        $this->assertEqualsWithDelta(
            $totals['general_provision'] + $totals['specific_provision'],
            $this->glNet('general_gl_code') + $this->glNet('specific_gl_code'),
            0.05,
        );
        $this->assertEqualsWithDelta($this->glNet('general_gl_code') + $this->glNet('specific_gl_code'), $this->expenseNet(), 0.05);
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_the_report_totals_agree_with_what_was_posted(): void
    {
        $this->disburse();
        $date = $this->monthEnd(now());
        $this->provisionAt($date);

        $service = app(LoanProvisioningReportService::class);
        $totals = $service->computeProvisionTotals($service->getComputedMap($this->tenant->companyId, true), $this->tenant->companyId);

        $this->assertEqualsWithDelta($totals['general_provision'], $this->glNet('general_gl_code'), 0.05);
        $this->assertEqualsWithDelta($totals['specific_provision'], $this->glNet('specific_gl_code'), 0.05);
    }

    public function test_an_overdue_loan_is_moved_into_a_higher_bucket_and_gets_a_specific_provision(): void
    {
        $loan = $this->disburse();
        $savings = Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->first();
        // The customer spends the loan, so the first installment cannot be collected and goes on hold.
        app(\App\Services\SavingsLedgerService::class)->postBatch([[
            'borrower_id' => $savings->borrower_id, 'savings_id' => $savings->id, 'direction' => 'debit', 'amount' => 300000,
            'second_leg_coa_id' => $this->tenant->gl['10100001'], 'transaction_date' => $this->tenant->businessDate,
            'description' => 'spend', 'narration' => 'spend', 'reference' => 'SPEND-1', 'company_id' => $savings->company_id,
            'branch_id' => $savings->branch_id, 'link_id' => $savings->id, 'link_type' => 'savings',
        ]], ['batch_ref' => 'SPEND-1']);
        $due = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->value('repayment_date');
        $this->setBusinessDate($due);
        \App\Jobs\ProcessLoanRepaymentJob::dispatchSync([$loan->id], $this->tenant->companyId);

        // A month end well past the due date: the loan has been overdue for 30+ days.
        $this->provisionAt($this->monthEnd(Carbon::parse($due)->addDays(45)));

        $this->assertGreaterThan(0, $this->glNet('specific_gl_code'), 'a non-performing loan carries a specific provision');
        $status = DB::table('loans')->where('id', $loan->id)->value('provision_status');
        $this->assertNotSame('Performing', $status);
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }
}

<?php

namespace Tests\Feature\Lifecycle;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\Savings;
use App\Services\LoanService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * RexCredit end to end, inside this app: a public form files an application, staff turn
 * it into a loan, the loan disburses, schedules, repays and accrues, and the books balance.
 */
class LoanLifecycleTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private Tenant $tenant;
    private int $loanProductId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create();
        $this->loanProductId = $this->tenant->loanProduct();
        config(['rexcredit.company_id' => $this->tenant->companyId]);
    }

    private function personalForm(array $override = []): array
    {
        return array_merge([
            'first_name' => 'Ada', 'last_name' => 'Obi', 'phone' => '08012345678', 'email' => 'ada.obi@example.com',
            'employment_type' => 'Private', 'employer' => 'Acme Ltd', 'net_pay' => 250000,
            'loan_amount' => 300000, 'tenor' => 6, 'purpose' => 'School fees',
            'bank_name' => 'GTBank', 'account_name' => 'Ada Obi', 'account_number' => '0123456789',
            'photo' => UploadedFile::fake()->image('me.jpg'), 'id_card' => UploadedFile::fake()->image('id.jpg'),
        ], $override);
    }

    // ── 1. the public form ───────────────────────────────────────────────────

    public function test_a_personal_loan_form_files_a_pending_application_under_the_rexcredit_company(): void
    {
        $this->withSession(['loan_verified' => ['email' => 'ada.obi@example.com', 'at' => now()->timestamp]])->post('/loans/personal', $this->personalForm())->assertRedirect();

        $app = LoanApplication::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->first();
        $this->assertNotNull($app, 'the application was saved');
        $this->assertSame('pending', $app->status);
        $this->assertSame($this->tenant->companyId, (int) $app->company_id);
        $this->assertEquals(300000, (float) $app->loan_amount);
    }

    // ── 2. staff turn it into a disbursed loan ───────────────────────────────

    private function fileApplication(): LoanApplication
    {
        $this->withSession(['loan_verified' => ['email' => 'ada.obi@example.com', 'at' => now()->timestamp]])->post('/loans/personal', $this->personalForm())->assertRedirect();

        return LoanApplication::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->firstOrFail();
    }

    /** @return array{0:Borrower,1:Savings} */
    private function customer(): array
    {
        $borrowerId = $this->tenant->borrower();
        $savingsId = $this->tenant->savings($borrowerId, 'Rex Channels', 0);

        return [Borrower::withoutGlobalScopes()->find($borrowerId), Savings::withoutGlobalScopes()->find($savingsId)];
    }

    private function loanInput(int $borrowerId, int $applicationId, array $override = []): array
    {
        return array_merge([
            'borrower_id' => $borrowerId,
            'loan_application_id' => $applicationId,
            'loan_product_id' => $this->loanProductId,
            'loan_account_number' => '0099000001',
            'loan_principal_amount' => '300000',
            'loan_released_date' => $this->tenant->businessDate,
            'loan_interest_method' => 'flat_rate',
            'loan_interest_type' => 'percentage',
            'loan_interest' => '5',
            'loan_interest_period' => 'Month',
            'loan_duration' => 6,
            'loan_duration_period' => 'Months',
            'loan_payment_scheme_id' => 'monthly',
            'loan_num_of_repayments' => 6,
            'loan_status_name' => 'Open',
            'loan_title' => 'Personal loan',
        ], $override);
    }

    private function disburse(array $override = []): Loan
    {
        $this->actingAs($this->tenant->user);
        $application = $this->fileApplication();
        [$borrower, $savings] = $this->customer();

        return app(LoanService::class)->createSingleLoan(
            $this->loanInput($borrower->id, $application->id, $override),
            $this->tenant->user,
            $savings,
        );
    }

    public function test_a_loan_is_created_from_the_application_with_its_schedule(): void
    {
        $application = null;
        $loan = $this->disburse();
        $application = LoanApplication::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->first();

        $this->assertSame((int) $application->id, (int) $loan->application_id, 'the loan points back at its application');
        $this->assertEquals(300000, (float) $loan->loan_amount);

        $schedules = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->get();
        $this->assertCount(6, $schedules);
        $this->assertEqualsWithDelta(300000, $schedules->sum('loan_amount'), 0.05, 'principal repayments add up to the loan');
        $this->assertGreaterThan(0, $schedules->sum('interest_repayment'));
    }

    public function test_disbursing_credits_the_customer_and_journals_balance(): void
    {
        $loan = $this->disburse();

        $savings = Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->first();
        $this->assertEquals(300000, (float) $savings->ledger_balance, 'customer received the loan');

        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertControlGlMatchesBalances($this->tenant, 'Rex Channels');
        $this->assertSavingsReconciles($savings->id);

        $portfolio = DB::table('journals')->where('coa_id', $this->tenant->gl['10300001'])
            ->selectRaw('COALESCE(SUM(debit_amount),0) - COALESCE(SUM(credit_amount),0) AS net')->value('net');
        $this->assertEquals(300000, (float) $portfolio, 'loan portfolio GL carries the principal');
    }

    // ── 3. end of day: accrual and automatic collection ──────────────────────

    private function setBusinessDate(string $date): void
    {
        DB::table('companies')->where('id', $this->tenant->companyId)->update(['business_date' => $date]);
    }

    private function runLoanEod(Loan $loan): void
    {
        $ids = [$loan->id];
        \App\Jobs\ProcessLoanAccrualJob::dispatchSync($ids, $this->tenant->companyId);
        \App\Jobs\ProcessLoanRepaymentJob::dispatchSync($ids, $this->tenant->companyId);
    }

    public function test_end_of_day_accrues_interest_into_the_books(): void
    {
        $loan = $this->disburse();
        $this->setBusinessDate(now()->addDay()->toDateString());

        $this->runLoanEod($loan);

        $accrued = DB::table('journals')->where('coa_id', $this->tenant->gl['40400001'])
            ->selectRaw('COALESCE(SUM(credit_amount),0) - COALESCE(SUM(debit_amount),0) AS net')->value('net');
        $this->assertGreaterThan(0, (float) $accrued, 'interest income was recognised');
        $receivable = DB::table('journals')->where('coa_id', $this->tenant->gl['10300002'])
            ->selectRaw('COALESCE(SUM(debit_amount),0) - COALESCE(SUM(credit_amount),0) AS net')->value('net');
        $this->assertEqualsWithDelta((float) $accrued, (float) $receivable, 0.01, 'income is matched by interest receivable');
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_end_of_day_collects_an_installment_that_falls_due(): void
    {
        $loan = $this->disburse();
        $first = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->first();
        $this->setBusinessDate($first->repayment_date);

        $this->runLoanEod($loan);

        $savings = Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->first();
        $this->assertEqualsWithDelta(300000 - (float) $first->due_amount, (float) $savings->ledger_balance, 0.01, 'installment debited from the customer');
        $this->assertSame('completed', DB::table('schedules')->where('id', $first->id)->value('status'));
        $this->assertNotNull(DB::table('repayments')->where('loan_id', $loan->id)->first(), 'a repayment record exists');
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertControlGlMatchesBalances($this->tenant, 'Rex Channels');
        $this->assertSavingsReconciles($savings->id);
    }

    public function test_running_end_of_day_again_does_not_collect_the_same_installment_twice(): void
    {
        $loan = $this->disburse();
        $first = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->first();
        $this->setBusinessDate($first->repayment_date);

        $this->runLoanEod($loan);
        $afterFirst = (float) Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->value('ledger_balance');
        $this->setBusinessDate(\Carbon\Carbon::parse($first->repayment_date)->addDay()->toDateString());
        $this->runLoanEod($loan);

        $afterSecond = (float) Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->value('ledger_balance');
        $this->assertEqualsWithDelta($afterFirst, $afterSecond, 0.01, 'the same installment was collected again');
        $this->assertSame(1, DB::table('repayments')->where('loan_id', $loan->id)->count());
    }

    public function test_every_installment_is_collected_and_the_loan_closes_when_fully_repaid(): void
    {
        // Two installments keep this fast; the schedule maths is the same for six.
        $loan = $this->disburse(['loan_duration' => 2, 'loan_num_of_repayments' => 2]);
        $savings = Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->first();
        // The customer tops up so every installment can be covered (2 x 165,000 = 330,000).
        $this->assertSame('posted', app(\App\Services\Baas\InboundCreditPoster::class)->post([
            'reference' => 'TOPUP-1', 'account_number' => $savings->account_number, 'amount' => '100000.00',
        ])['outcome']);

        foreach (DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->get() as $installment) {
            $this->setBusinessDate($installment->repayment_date);
            $this->runLoanEod($loan);
        }

        $this->assertSame(2, DB::table('schedules')->where('loan_id', $loan->id)->where('status', 'completed')->count());
        $this->assertSame(0, DB::table('schedules')->where('loan_id', $loan->id)->where('status', 'pending')->count());
        $this->assertSame('Fully Paid', DB::table('loans')->where('id', $loan->id)->value('loan_status_name'));
        $this->assertEqualsWithDelta(300000 + 100000 - 330000, (float) Savings::withoutGlobalScopes()->find($savings->id)->ledger_balance, 0.05);
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertControlGlMatchesBalances($this->tenant, 'Rex Channels');
        $this->assertSavingsReconciles($savings->id);

        $portfolio = DB::table('journals')->where('coa_id', $this->tenant->gl['10300001'])
            ->selectRaw('COALESCE(SUM(debit_amount),0) - COALESCE(SUM(credit_amount),0) AS net')->value('net');
        $this->assertEqualsWithDelta(0, (float) $portfolio, 0.05, 'the whole principal has been repaid out of the loan portfolio GL');
    }

    // ── 4. a staff member collects an installment by hand ────────────────────

    private function collectByHand(Loan $loan, string $amount)
    {
        DB::table('roles')->where('id', $this->tenant->roleId)->update(['permissions' => 'all']);

        return $this->actingAs($this->tenant->user)->post('/repayments/add_repayment/'.$loan->id, [
            'add_repayment' => 1, 'loan_id' => $loan->id, 'repayment_collected_date' => $this->tenant->businessDate,
            'repayment_method_id' => 'transfer', 'repayment_amount' => $amount, 'repayment_collector_id' => $this->tenant->staffId,
        ]);
    }

    public function test_staff_can_collect_the_next_installment_by_hand(): void
    {
        $loan = $this->disburse();
        $first = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->first();

        $response = $this->collectByHand($loan, (string) $first->due_amount);

        $response->assertSessionHas('success');
        $this->assertSame('completed', DB::table('schedules')->where('id', $first->id)->value('status'));
        $repayments = DB::table('repayments')->where('loan_id', $loan->id)->get();
        $this->assertGreaterThan(0, $repayments->count());
        $this->assertSame('transfer', $repayments->first()->repayment_method, 'the staff member\'s method is recorded');
        $savings = Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->first();
        $this->assertEqualsWithDelta(300000 - (float) $first->due_amount, (float) $savings->ledger_balance, 0.01);
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertControlGlMatchesBalances($this->tenant, 'Rex Channels');
        $this->assertSavingsReconciles($savings->id);
    }

    public function test_a_wrong_amount_is_refused_and_nothing_is_collected(): void
    {
        $loan = $this->disburse();

        $response = $this->collectByHand($loan, '1000');

        $response->assertSessionHas('error');
        $this->assertSame(0, DB::table('repayments')->where('loan_id', $loan->id)->count());
        $this->assertEquals(300000, (float) Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->value('ledger_balance'));
    }

    public function test_a_short_balance_puts_the_shortfall_on_hold_instead_of_failing(): void
    {
        $loan = $this->disburse();
        $savings = Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->first();
        app(\App\Services\SavingsLedgerService::class)->postBatch([[
            'borrower_id' => $savings->borrower_id, 'savings_id' => $savings->id, 'direction' => 'debit', 'amount' => 290000,
            'second_leg_coa_id' => $this->tenant->gl['10100001'], 'transaction_date' => $this->tenant->businessDate,
            'description' => 'spend', 'narration' => 'spend', 'reference' => 'SPEND-1', 'company_id' => $savings->company_id,
            'branch_id' => $savings->branch_id, 'link_id' => $savings->id, 'link_type' => 'savings',
        ]], ['batch_ref' => 'SPEND-1']);
        $first = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->first();

        $response = $this->collectByHand($loan, (string) $first->due_amount);

        $response->assertSessionHas('success');
        $fresh = Savings::withoutGlobalScopes()->find($savings->id);
        $this->assertEquals(0, (float) $fresh->ledger_balance, 'the ledger does not go negative');
        $this->assertEquals(-55000, (float) $fresh->available_balance, 'available shows what is still owed');
        $this->assertGreaterThan(0, DB::table('repayments')->where('loan_id', $loan->id)->whereIn('status', ['principal_hold', 'interest_hold'])->count());
        $this->assertTrialBalanceZero($this->tenant->companyId);

        // Asking again while it waits for funds is refused rather than collected twice.
        $again = $this->collectByHand($loan, (string) $first->due_amount);
        $again->assertSessionHas('error');
        $this->assertEquals(-55000, (float) Savings::withoutGlobalScopes()->find($savings->id)->available_balance);
    }
}

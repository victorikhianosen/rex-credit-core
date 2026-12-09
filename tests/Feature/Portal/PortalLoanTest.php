<?php

namespace Tests\Feature\Portal;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\FakeBaasGateway;
use App\Services\LoanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** A disbursed loan, seen and paid from the portal. The books must balance after every payment. */
class PortalLoanTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private Tenant $tenant;
    private Borrower $borrower;
    private Savings $savings;
    private Loan $loan;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->app->instance(BaasGateway::class, new FakeBaasGateway());
        $this->tenant = Tenant::create();
        config(['rexcredit.company_id' => $this->tenant->companyId]);
        $productId = $this->tenant->loanProduct();

        $borrowerId = $this->tenant->borrower([
            'first_name' => 'Kemi', 'last_name' => 'Ade', 'email' => 'kemi@example.com', 'phone' => '08055550000',
            'password' => Hash::make('Secret123'), 'status' => 'active',
        ]);
        $savingsId = $this->tenant->savings($borrowerId, 'Rex Channels', 0, ['account_number' => '1000000099', 'account_name' => 'Kemi Ade']);
        $this->borrower = Borrower::withoutGlobalScopes()->find($borrowerId);
        $this->savings = Savings::withoutGlobalScopes()->find($savingsId);

        $applicationId = DB::table('loan_applications')->insertGetId([
            'first_name' => 'Kemi', 'last_name' => 'Ade', 'status' => 'approved', 'loan_type' => 'working_capital', 'loan_amount' => 300000,
            'tenor' => 6, 'borrower_id' => $borrowerId, 'company_id' => $this->tenant->companyId, 'savings_id' => $savingsId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->tenant->user);
        $this->loan = app(LoanService::class)->createSingleLoan([
            'borrower_id' => $borrowerId, 'loan_application_id' => $applicationId, 'loan_product_id' => $productId,
            'loan_account_number' => '0099000001', 'loan_principal_amount' => '300000', 'loan_released_date' => $this->tenant->businessDate,
            'loan_interest_method' => 'flat_rate', 'loan_interest_type' => 'percentage', 'loan_interest' => '5', 'loan_interest_period' => 'Month',
            'loan_duration' => 6, 'loan_duration_period' => 'Months', 'loan_payment_scheme_id' => 'monthly', 'loan_num_of_repayments' => 6,
            'loan_status_name' => 'Open', 'loan_title' => 'Working capital',
        ], $this->tenant->user, $this->savings);
        DB::table('loan_applications')->where('id', $applicationId)->update(['loan_id' => $this->loan->id]);

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123']);
    }

    private function wallet(): Savings
    {
        return Savings::withoutGlobalScopes()->find($this->savings->id);
    }

    private function firstInstallment(): object
    {
        return DB::table('schedules')->where('loan_id', $this->loan->id)->orderBy('repayment_date')->first();
    }

    public function test_the_loan_shows_its_balance_schedule_and_repayment_account(): void
    {
        $this->get('/portal/loans')->assertOk()->assertSee('Working capital')->assertSee('0099000001');

        $this->get("/portal/loans/{$this->loan->id}")->assertOk()
            ->assertSee('Repayment schedule')
            ->assertSee('1000000099')
            ->assertSee(number_format((float) $this->firstInstallment()->due_amount, 2))
            ->assertSee('Pay now');
    }

    public function test_one_customer_cannot_open_anothers_loan(): void
    {
        $this->tenant->borrower(['email' => 'mallory@example.com', 'phone' => '08099998888', 'password' => Hash::make('Secret123'), 'status' => 'active']);
        $this->post('/portal/logout');
        $this->post('/portal/login', ['identifier' => 'mallory@example.com', 'password' => 'Secret123']);

        $this->get("/portal/loans/{$this->loan->id}")->assertRedirect(route('portal.loans.index'));
        $this->post("/portal/loans/{$this->loan->id}/pay")->assertRedirect(route('portal.loans.index'));
        $this->get('/portal/loans')->assertOk()->assertDontSee('0099000001');
        $this->assertSame('pending', DB::table('schedules')->where('id', $this->firstInstallment()->id)->value('status'));
    }

    public function test_paying_now_takes_the_installment_from_the_wallet_and_the_books_balance(): void
    {
        $first = $this->firstInstallment();
        $before = (float) $this->wallet()->ledger_balance;

        $this->post("/portal/loans/{$this->loan->id}/pay")->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertSame('completed', DB::table('schedules')->where('id', $first->id)->value('status'));
        $this->assertEqualsWithDelta($before - (float) $first->due_amount, (float) $this->wallet()->ledger_balance, 0.01);
        $this->assertGreaterThan(0, DB::table('repayments')->where('loan_id', $this->loan->id)->count());
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertControlGlMatchesBalances($this->tenant, 'Rex Channels');
        $this->assertSavingsReconciles($this->savings->id);
    }

    public function test_paying_twice_in_a_row_collects_two_different_installments_never_the_same_one(): void
    {
        $this->post("/portal/loans/{$this->loan->id}/pay")->assertSessionHasNoErrors();
        $this->post("/portal/loans/{$this->loan->id}/pay")->assertSessionHasNoErrors();

        $done = DB::table('schedules')->where('loan_id', $this->loan->id)->where('status', 'completed')->count();
        $this->assertSame(2, $done);
        $this->assertSame(2, DB::table('repayments')->where('loan_id', $this->loan->id)->distinct()->count('schedule_id'));
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertSavingsReconciles($this->savings->id);
    }

    public function test_a_wallet_that_cannot_cover_the_installment_is_not_charged_or_put_on_hold(): void
    {
        DB::table('savings')->where('id', $this->savings->id)->update(['available_balance' => 100, 'ledger_balance' => 100]);

        $this->post("/portal/loans/{$this->loan->id}/pay")->assertSessionHasErrors('loan');

        $this->assertEqualsWithDelta(100, (float) $this->wallet()->ledger_balance, 0.001);
        $this->assertSame(0, DB::table('repayments')->where('loan_id', $this->loan->id)->count());
        $this->assertSame('pending', DB::table('schedules')->where('id', $this->firstInstallment()->id)->value('status'));
    }

    public function test_an_installment_already_waiting_for_funds_is_not_collected_again(): void
    {
        $first = $this->firstInstallment();
        DB::table('repayments')->insert([
            'loan_id' => $this->loan->id, 'schedule_id' => $first->id, 'borrower_id' => $this->borrower->id, 'company_id' => $this->tenant->companyId,
            'branch_id' => $this->tenant->branchId, 'status' => 'principal_hold', 'total_amount_paid' => 0, 'collected_by' => 0, 'repayment_method' => 'transfer', 'installment' => 1,
            'collection_date' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get("/portal/loans/{$this->loan->id}")->assertOk()->assertSee('waiting for funds');
        $this->post("/portal/loans/{$this->loan->id}/pay")->assertSessionHasErrors('loan');
        $this->assertSame(1, DB::table('repayments')->where('loan_id', $this->loan->id)->count());
    }

    public function test_the_application_shows_as_disbursed(): void
    {
        $application = LoanApplication::withoutGlobalScopes()->where('loan_id', $this->loan->id)->firstOrFail();
        $this->get("/portal/applications/{$application->id}")->assertOk()->assertSee('Approved and disbursed');
    }
}

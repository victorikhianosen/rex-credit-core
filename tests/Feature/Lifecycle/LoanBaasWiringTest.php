<?php

namespace Tests\Feature\Lifecycle;

use App\Models\BaasTransaction;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\BaasReconciler;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use App\Services\Baas\FakeBaasGateway;
use App\Services\Baas\LoanCashMovements;
use App\Services\LoanService;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** Loan money goes through BaaS; the books and the customer's wallet must agree at every step. */
class LoanBaasWiringTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private const ACCOUNT = '5555000777';

    private FakeBaasGateway $baas;
    private Tenant $tenant;
    private int $productId;
    private Borrower $borrower;
    private Savings $savings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->baas = new FakeBaasGateway();
        $this->baas->fundMaster('5000000.00');
        $this->baas->openAccount('Ada Obi', '0.00', self::ACCOUNT);
        $this->baas->openAccount('Parent Account', '500000.00', '9601000015');
        $this->app->instance(BaasGateway::class, $this->baas);
        config(['baas.reconcile_min_age_minutes' => 0, 'baas.reconcile_not_found_after_minutes' => 0, 'baas.parent_account' => '9601000015']);

        $this->tenant = Tenant::create();
        $this->productId = $this->tenant->loanProduct();
        $this->actingAs($this->tenant->user);

        $borrowerId = $this->tenant->borrower();
        $this->borrower = Borrower::withoutGlobalScopes()->find($borrowerId);
        $this->savings = Savings::withoutGlobalScopes()->find(
            $this->tenant->savings($borrowerId, 'Rex Channels', 0, ['account_number' => self::ACCOUNT])
        );
    }

    private function input(array $override = []): array
    {
        return array_merge([
            'borrower_id' => $this->borrower->id, 'loan_product_id' => $this->productId,
            'loan_account_number' => '0099000777', 'loan_principal_amount' => '300000',
            'loan_released_date' => $this->tenant->businessDate, 'loan_interest_method' => 'flat_rate',
            'loan_interest_type' => 'percentage', 'loan_interest' => '5', 'loan_interest_period' => 'Month',
            'loan_duration' => 2, 'loan_duration_period' => 'Months', 'loan_payment_scheme_id' => 'monthly',
            'loan_num_of_repayments' => 2, 'loan_status_name' => 'Open', 'loan_title' => 'Loan',
        ], $override);
    }

    private function disburse(array $override = []): Loan
    {
        $service = app(LoanService::class);
        $data = $this->input($override);
        $service->fundDisbursement($data, $this->tenant->user, $this->savings);

        return $service->createSingleLoan($data, $this->tenant->user, $this->savings);
    }

    private function books(): string
    {
        return number_format((float) Savings::withoutGlobalScopes()->find($this->savings->id)->ledger_balance, 2, '.', '');
    }

    private function setBusinessDate(string $date): void
    {
        DB::table('companies')->where('id', $this->tenant->companyId)->update(['business_date' => $date]);
    }

    public function test_disbursing_credits_the_wallet_at_baas_and_the_books_agree(): void
    {
        $loan = $this->disburse();

        $this->assertSame('300000.00', $this->baas->balance(self::ACCOUNT));
        $this->assertSame('300000.00', $this->books());
        $tx = BaasTransaction::where('reference', 'LD-0099000777')->first();
        $this->assertSame(BaasTransaction::POSTED, $tx->status);
        $this->assertSame('loan_disbursement', $tx->type);
        $this->assertSame($loan->id, (int) $tx->loan_id);
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->baas->assertConserved();
    }

    public function test_a_loan_cannot_be_booked_when_its_funds_never_reached_baas(): void
    {
        $data = $this->input();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('not been credited at BaaS');
        app(LoanService::class)->createSingleLoan($data, $this->tenant->user, $this->savings);
    }

    public function test_when_baas_refuses_to_fund_no_money_moves_and_nothing_is_booked(): void
    {
        $this->baas->rejectNext('INSUFFICIENT_MASTER_BALANCE');

        try {
            app(LoanService::class)->fundDisbursement($this->input(), $this->tenant->user, $this->savings);
            $this->fail('expected BaaS to refuse');
        } catch (BaasRejectedException $e) {
            $this->assertSame('INSUFFICIENT_MASTER_BALANCE', $e->errorCode);
        }

        $this->assertSame('0.00', $this->baas->balance(self::ACCOUNT));
        $this->assertSame(0, Loan::withoutGlobalScopes()->count());
        $this->assertSame(BaasTransaction::FAILED, BaasTransaction::where('reference', 'LD-0099000777')->value('status'));
    }

    public function test_a_lost_answer_does_not_fund_the_loan_twice_when_the_form_is_resubmitted(): void
    {
        $this->baas->dropResponseNext();
        try {
            app(LoanService::class)->fundDisbursement($this->input(), $this->tenant->user, $this->savings);
            $this->fail('expected an unknown outcome');
        } catch (BaasUnknownOutcomeException) {
        }
        $this->assertSame('300000.00', $this->baas->balance(self::ACCOUNT), 'BaaS did fund it');

        $loan = $this->disburse(); // same loan account number

        $this->assertSame('300000.00', $this->baas->balance(self::ACCOUNT), 'funded once, not twice');
        $this->assertSame('300000.00', $this->books());
        $this->assertSame(BaasTransaction::POSTED, BaasTransaction::where('reference', 'LD-0099000777')->value('status'));
        $this->assertNotNull($loan->id);
    }

    public function test_upfront_fees_are_taken_from_what_the_wallet_receives(): void
    {
        $feeId = DB::table('loan_fees')->insertGetId([
            'company_id' => $this->tenant->companyId, 'branch_id' => $this->tenant->branchId,
            'name' => 'Processing fee', 'control_gl' => $this->tenant->gl['40400002'],
            'fee_calculation_type' => 'percentage', 'fee_percentage_of' => 'principal', 'deductable_fees' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->disburse(['loan_fee_id_'.$feeId => '2']); // 2% of 300,000 = 6,000

        $this->assertSame('294000.00', $this->baas->balance(self::ACCOUNT), 'wallet receives principal less the fee');
        $this->assertSame('294000.00', $this->books());
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_end_of_day_collects_the_installment_from_the_wallet_as_well(): void
    {
        $loan = $this->disburse();
        $first = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->first();
        $this->setBusinessDate($first->repayment_date);

        \App\Jobs\ProcessLoanRepaymentJob::dispatchSync([$loan->id], $this->tenant->companyId);
        $before = $this->baas->balance(self::ACCOUNT);
        $this->assertSame('300000.00', $before, 'books have moved, cash has not yet');

        (new \App\Jobs\SweepLoanCollectionsJob($this->tenant->companyId, $first->repayment_date))->handle(app(LoanCashMovements::class));

        $expected = number_format(300000 - (float) $first->due_amount, 2, '.', '');
        $this->assertSame($expected, $this->baas->balance(self::ACCOUNT), 'wallet debited the installment');
        $this->assertSame($expected, $this->books(), 'books and wallet agree');
        $collections = BaasTransaction::where('type', 'loan_collection')->get();
        $this->assertCount(1, $collections);
        $this->assertSame(BaasTransaction::POSTED, $collections->first()->status);
        $this->baas->assertConserved();
    }

    public function test_sweeping_twice_never_debits_the_wallet_twice(): void
    {
        $loan = $this->disburse();
        $first = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->first();
        $this->setBusinessDate($first->repayment_date);
        \App\Jobs\ProcessLoanRepaymentJob::dispatchSync([$loan->id], $this->tenant->companyId);
        $cash = app(LoanCashMovements::class);

        $cash->sweepCollections($this->tenant->companyId, $first->repayment_date);
        $after = $this->baas->balance(self::ACCOUNT);
        $second = $cash->sweepCollections($this->tenant->companyId, $first->repayment_date);

        $this->assertSame($after, $this->baas->balance(self::ACCOUNT));
        $this->assertSame(1, $second['already']);
        $this->assertSame(0, $second['debited']);
    }

    public function test_a_collection_baas_could_not_take_is_recorded_and_shows_up_as_drift(): void
    {
        $loan = $this->disburse();
        $first = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->first();
        $this->setBusinessDate($first->repayment_date);
        \App\Jobs\ProcessLoanRepaymentJob::dispatchSync([$loan->id], $this->tenant->companyId);

        $this->baas->rejectNext('INSUFFICIENT_BALANCE');
        $stats = app(LoanCashMovements::class)->sweepCollections($this->tenant->companyId, $first->repayment_date);

        $this->assertSame(1, $stats['failed']);
        $this->assertSame(BaasTransaction::FAILED, BaasTransaction::where('type', 'loan_collection')->value('status'));
        $parity = app(BaasReconciler::class)->checkParity([self::ACCOUNT]);
        $this->assertSame('drift', $parity['accounts'][0]['status'], 'books paid, wallet did not');

        // The next sweep tries again and, once BaaS accepts, the two sides agree.
        app(LoanCashMovements::class)->sweepCollections($this->tenant->companyId, $first->repayment_date);
        $this->assertSame('match', app(BaasReconciler::class)->checkParity([self::ACCOUNT])['accounts'][0]['status']);
    }

    public function test_funds_at_baas_with_no_loan_booked_are_flagged_for_a_person(): void
    {
        app(LoanService::class)->fundDisbursement($this->input(), $this->tenant->user, $this->savings); // staff never finished the form

        $report = app(BaasReconciler::class)->reconcileMovements(0);

        $item = collect($report['items'])->firstWhere('reference', 'LD-0099000777');
        $this->assertSame('needs_attention', $item['result']);
        $this->assertStringContainsString('same loan account number', $item['detail']);
    }

    // ── a wallet that cannot cover the installment ───────────────────────────

    /** The customer spends all but 10,000 of the loan, at the books and at BaaS. */
    private function spendDownTo10k(): Loan
    {
        $loan = $this->disburse();
        app(\App\Services\SavingsLedgerService::class)->postBatch([[
            'borrower_id' => $this->savings->borrower_id, 'savings_id' => $this->savings->id, 'direction' => 'debit',
            'amount' => 290000, 'second_leg_coa_id' => $this->tenant->gl['10100001'], 'transaction_date' => $this->tenant->businessDate,
            'description' => 'spend', 'narration' => 'spend', 'reference' => 'SPEND-1', 'company_id' => $this->savings->company_id,
            'branch_id' => $this->savings->branch_id, 'link_id' => $this->savings->id, 'link_type' => 'savings',
        ]], ['batch_ref' => 'SPEND-1']);
        $this->baas->debit(self::ACCOUNT, '290000.00', 'SPEND-1');
        config(['baas.loans_enabled_since' => now()->subDay()->toDateTimeString()]);

        return $loan;
    }

    private function runEodFor(Loan $loan): string
    {
        $due = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->value('repayment_date');
        $this->setBusinessDate($due);
        \App\Jobs\ProcessLoanRepaymentJob::dispatchSync([$loan->id], $this->tenant->companyId);
        (new \App\Jobs\SweepLoanCollectionsJob($this->tenant->companyId, $due))->handle(app(LoanCashMovements::class));

        return $due;
    }

    private function balances(): array
    {
        $s = Savings::withoutGlobalScopes()->find($this->savings->id);

        return [(float) $s->available_balance, (float) $s->ledger_balance];
    }

    public function test_a_short_wallet_goes_negative_in_available_only_and_baas_gives_up_only_what_it_had(): void
    {
        $loan = $this->spendDownTo10k();

        $this->runEodFor($loan);

        [$available, $ledger] = $this->balances();
        $this->assertEquals(-155000, $available, 'available goes negative by the unpaid part of the 165,000 installment');
        $this->assertEquals(0, $ledger, 'the ledger does not');
        $this->assertSame('0.00', $this->baas->balance(self::ACCOUNT), 'BaaS gave up the 10,000 it had, and no more');
        $this->assertSame('match', app(BaasReconciler::class)->checkParity([self::ACCOUNT])['accounts'][0]['status']);
        $this->assertSame(0, BaasTransaction::where('reference', 'like', 'HS-REP-%')->count(), 'a hold has not moved cash');
        $this->baas->assertConserved();
    }

    public function test_money_arriving_later_clears_the_negative_and_the_wallet_gives_back_what_the_holds_took(): void
    {
        $loan = $this->spendDownTo10k();
        $this->runEodFor($loan);

        $payload = $this->baas->inboundCredit(self::ACCOUNT, '200000.00', 'IN-LATE');
        $result = app(\App\Services\Baas\InboundCreditPoster::class)->post([
            'reference' => 'IN-LATE', 'account_number' => self::ACCOUNT, 'amount' => '200000.00', 'originator_name' => $payload['originator_name'],
        ]);

        $this->assertSame('posted', $result['outcome']);
        [$available, $ledger] = $this->balances();
        $this->assertEquals(45000, $available, 'the negative is recovered');
        $this->assertEquals(45000, $ledger);
        $this->assertSame('45000.00', $this->baas->balance(self::ACCOUNT), 'the wallet paid the held 155,000 out of the 200,000 it received');
        $this->assertSame(2, BaasTransaction::where('reference', 'like', 'HS-REP-%')->where('status', BaasTransaction::POSTED)->count());
        $this->assertSame('match', app(BaasReconciler::class)->checkParity([self::ACCOUNT])['accounts'][0]['status']);
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->baas->assertConserved();

        // Sweeping again collects nothing more.
        $again = app(LoanCashMovements::class)->sweepHoldSettlements();
        $this->assertSame(0, $again['debited']);
        $this->assertSame('45000.00', $this->baas->balance(self::ACCOUNT));
    }

    public function test_holds_settled_before_go_live_are_never_collected_from_a_wallet(): void
    {
        $loan = $this->spendDownTo10k();
        $this->runEodFor($loan);
        $this->baas->inboundCredit(self::ACCOUNT, '200000.00', 'IN-LATE');
        config(['baas.loans_enabled_since' => now()->addDay()->toDateTimeString()]); // go-live is later than these repayments

        app(\App\Services\Baas\InboundCreditPoster::class)->post(['reference' => 'IN-LATE', 'account_number' => self::ACCOUNT, 'amount' => '200000.00']);

        $this->assertSame('200000.00', $this->baas->balance(self::ACCOUNT), 'untouched');
        $this->assertSame(0, BaasTransaction::where('reference', 'like', 'HS-REP-%')->count());
    }

    public function test_an_inflow_that_only_part_settles_a_hold_leaves_the_wallet_ahead_until_the_hold_clears(): void
    {
        $loan = $this->spendDownTo10k();
        $this->runEodFor($loan);
        $poster = app(\App\Services\Baas\InboundCreditPoster::class);

        // 100,000 clears the 5,000 interest hold and part of the 150,000 principal hold.
        $this->baas->inboundCredit(self::ACCOUNT, '100000.00', 'IN-PART');
        $poster->post(['reference' => 'IN-PART', 'account_number' => self::ACCOUNT, 'amount' => '100000.00']);

        [$available, $ledger] = $this->balances();
        $this->assertEquals(-55000, $available, 'the principal hold is 55,000 short of cleared');
        $this->assertEquals(0, $ledger);
        $this->assertSame('95000.00', $this->baas->balance(self::ACCOUNT), 'only the fully settled interest hold has been taken so far');
        $this->assertSame('in_flight', app(BaasReconciler::class)->checkParity([self::ACCOUNT])['accounts'][0]['status'], 'explained by the open hold, not drift');

        // The rest arrives; the principal hold clears and one debit brings the wallet in line.
        $this->baas->inboundCredit(self::ACCOUNT, '100000.00', 'IN-REST');
        $poster->post(['reference' => 'IN-REST', 'account_number' => self::ACCOUNT, 'amount' => '100000.00']);

        [$available, $ledger] = $this->balances();
        $this->assertEquals(45000, $available);
        $this->assertEquals(45000, $ledger);
        $this->assertSame('45000.00', $this->baas->balance(self::ACCOUNT));
        $this->assertSame('match', app(BaasReconciler::class)->checkParity([self::ACCOUNT])['accounts'][0]['status']);
        $this->baas->assertConserved();
    }

    public function test_collecting_an_installment_by_hand_takes_the_money_from_the_wallet_too(): void
    {
        $loan = $this->disburse();
        $first = DB::table('schedules')->where('loan_id', $loan->id)->orderBy('repayment_date')->first();
        DB::table('roles')->where('id', $this->tenant->roleId)->update(['permissions' => 'all']);

        $response = $this->actingAs($this->tenant->user)->post('/repayments/add_repayment/'.$loan->id, [
            'add_repayment' => 1, 'loan_id' => $loan->id, 'repayment_collected_date' => $this->tenant->businessDate,
            'repayment_method_id' => 'transfer', 'repayment_amount' => (string) $first->due_amount, 'repayment_collector_id' => $this->tenant->staffId,
        ]);

        $response->assertSessionHas('success');
        $expected = number_format(300000 - (float) $first->due_amount, 2, '.', '');
        $this->assertSame($expected, $this->books());
        $this->assertSame($expected, $this->baas->balance(self::ACCOUNT), 'the wallet followed the books');
        $this->assertSame('match', app(BaasReconciler::class)->checkParity([self::ACCOUNT])['accounts'][0]['status']);
        $this->baas->assertConserved();
    }
}

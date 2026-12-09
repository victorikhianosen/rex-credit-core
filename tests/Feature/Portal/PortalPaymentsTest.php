<?php

namespace Tests\Feature\Portal;

use App\Jobs\ProcessLoanRepaymentJob;
use App\Models\Borrower;
use App\Models\AutoDebitCollection;
use App\Models\AutoDebitMandate;
use App\Models\Loan;
use App\Models\PortalPayment;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\FakeBaasGateway;
use App\Services\DirectDebit\CollectionService;
use App\Services\DirectDebit\DirectDebitProvider;
use App\Services\DirectDebit\FakeDirectDebitProvider;
use App\Services\LoanService;
use App\Services\VirtualAccounts\Adapters\BaasPartnerAdapter;
use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * The two ways besides a transfer to put money in the wallet that repays a loan: a card payment and an
 * auto-debit on the customer's bank account. Both end as a credit to the wallet; repayment is unchanged.
 */
class PortalPaymentsTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private const ACCOUNT = '1000000099';

    private Tenant $tenant;
    private Borrower $borrower;
    private Savings $savings;
    private Loan $loan;
    private FakeBaasGateway $baas;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Http::preventStrayRequests();
        config(['virtualaccounts.default' => 'baas', 'services.paystack.secret_key' => 'sk_test_secret', 'directdebit.driver' => 'remita']);

        // A bank that says the account belongs to the customer.
        $this->baas = new class extends FakeBaasGateway {
            public function nameEnquiry(string $accountNumber, ?string $bankCode = null): array
            {
                return ['account_number' => $accountNumber, 'account_name' => 'KEMI ADE OBI', 'bank_name' => 'GTBank'];
            }
        };
        $this->baas->fundMaster('10000000.00');
        $this->baas->openAccount('Kemi Ade', '0.00', self::ACCOUNT);
        $this->app->instance(BaasGateway::class, $this->baas);
        $this->app->bind(VirtualAccountProviderInterface::class, BaasPartnerAdapter::class);

        $this->tenant = Tenant::create();
        config(['rexcredit.company_id' => $this->tenant->companyId]);
        $productId = $this->tenant->loanProduct();

        $borrowerId = $this->tenant->borrower([
            'first_name' => 'Kemi', 'last_name' => 'Ade', 'email' => 'kemi@example.com', 'phone' => '08055550000',
            'password' => Hash::make('Secret123'), 'status' => 'active',
        ]);
        $savingsId = $this->tenant->savings($borrowerId, 'Rex Channels', 0, ['account_number' => self::ACCOUNT, 'account_name' => 'Kemi Ade']);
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

        // Leave the wallet nearly empty: the loan's principal is not what these tests are about.
        $this->setWallet(100);

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123']);
    }

    private function setWallet(float $balance): void
    {
        DB::table('savings')->where('id', $this->savings->id)->update(['available_balance' => $balance, 'ledger_balance' => $balance]);
    }

    private function wallet(): Savings
    {
        return Savings::withoutGlobalScopes()->find($this->savings->id);
    }

    private function installment(): object
    {
        return DB::table('schedules')->where('loan_id', $this->loan->id)->orderBy('repayment_date')->first();
    }

    // ── card ─────────────────────────────────────────────────────────────────

    private function startCard(float $amount = 20000)
    {
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.test/abc', 'reference' => 'x']])]);

        return $this->post("/portal/loans/{$this->loan->id}/card", ['amount' => $amount]);
    }

    private function verifyAs(string $status, int $kobo, string $currency = 'NGN'): void
    {
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => [
            'id' => 4099260516, 'status' => $status, 'amount' => $kobo, 'currency' => $currency, 'gateway_response' => $status === 'success' ? 'Successful' : 'Declined',
        ]])]);
    }

    private function payment(): PortalPayment
    {
        return PortalPayment::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    public function test_card_and_auto_debit_options_show_only_when_they_can_work(): void
    {
        $this->get("/portal/loans/{$this->loan->id}")->assertOk()->assertSee('Pay by card')->assertDontSee('Auto-debit');

        config(['services.paystack.secret_key' => '']);
        $this->get("/portal/loans/{$this->loan->id}")->assertOk()->assertDontSee('Pay by card');

        config(['services.paystack.secret_key' => 'sk', 'virtualaccounts.default' => 'rexapp']);
        $this->get("/portal/loans/{$this->loan->id}")->assertOk()->assertDontSee('Pay by card');
    }

    public function test_starting_a_card_payment_sends_the_customer_to_paystack(): void
    {
        $this->startCard(20000)->assertRedirect('https://checkout.paystack.test/abc');

        $payment = $this->payment();
        $this->assertSame('pending', $payment->status);
        $this->assertEquals(20000, $payment->amount);
        $this->assertSame($this->savings->id, (int) $payment->savings_id);
        $this->assertSame($this->loan->id, (int) $payment->loan_id);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/transaction/initialize')
            && $r['amount'] === 2000000 && $r['email'] === 'kemi@example.com' && $r['reference'] === $payment->reference
            && $r['metadata']['purpose'] === 'portal_wallet_funding' && str_contains($r['callback_url'], '/portal/payments/callback'));
        $this->assertEqualsWithDelta(100, (float) $this->wallet()->ledger_balance, 0.001, 'nothing is credited on starting');
    }

    public function test_card_amounts_outside_the_limits_are_refused(): void
    {
        $this->post("/portal/loans/{$this->loan->id}/card", ['amount' => 10])->assertSessionHasErrors('amount');
        $this->post("/portal/loans/{$this->loan->id}/card", ['amount' => 99_000_000])->assertSessionHasErrors('amount');
        $this->assertSame(0, PortalPayment::withoutGlobalScopes()->count());
    }

    public function test_a_paystack_outage_leaves_a_failed_payment_and_no_charge(): void
    {
        Http::fake(['api.paystack.co/*' => Http::response(['status' => false], 500)]);

        $this->post("/portal/loans/{$this->loan->id}/card", ['amount' => 20000])->assertSessionHasErrors('amount');
        $this->assertSame('failed', $this->payment()->status);
    }

    public function test_a_successful_card_payment_credits_the_wallet_and_pays_the_installment(): void
    {
        $due = (float) $this->installment()->due_amount;
        $pay = ceil($due);
        $this->startCard($pay);
        $payment = $this->payment();
        $this->verifyAs('success', (int) round($pay * 100));

        $this->get('/portal/payments/callback?reference=' . $payment->reference)
            ->assertRedirect(route('portal.loans.show', $this->loan->id))
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'wallet has been credited') && str_contains($s, 'installment has been paid'));

        $this->assertSame('completed', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->wallet_credited_at);
        $this->assertSame('completed', DB::table('schedules')->where('id', $this->installment()->id)->value('status'));
        // 100 + card - installment
        $this->assertEqualsWithDelta(100 + $pay - $due, (float) $this->wallet()->ledger_balance, 0.01);
        $this->assertSame(number_format($pay, 2, '.', ''), $this->baas->balance(self::ACCOUNT), 'BaaS credited the wallet with the card payment');
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_a_smaller_card_payment_just_tops_up_the_wallet(): void
    {
        $this->startCard(5000);
        $payment = $this->payment();
        $this->verifyAs('success', 500000);

        $this->get('/portal/payments/callback?reference=' . $payment->reference)->assertRedirect();

        $this->assertEqualsWithDelta(5100, (float) $this->wallet()->ledger_balance, 0.01);
        $this->assertSame('pending', DB::table('schedules')->where('id', $this->installment()->id)->value('status'), 'the installment waits for its due day');
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_the_same_payment_is_never_credited_twice(): void
    {
        $this->startCard(5000);
        $payment = $this->payment();
        $this->verifyAs('success', 500000);

        $this->get('/portal/payments/callback?reference=' . $payment->reference);
        $this->get('/portal/payments/callback?reference=' . $payment->reference);

        $this->assertEqualsWithDelta(5100, (float) $this->wallet()->ledger_balance, 0.01);
        $this->assertSame('5000.00', $this->baas->balance(self::ACCOUNT));
        $this->assertSame(1, DB::table('savings_transactions')->where('reference', 'CARD-' . $payment->reference)->count());
    }

    public function test_a_payment_for_a_different_amount_is_not_credited(): void
    {
        $this->startCard(5000);
        $payment = $this->payment();
        $this->verifyAs('success', 100000); // paid ₦1,000 against a ₦5,000 request

        $this->get('/portal/payments/callback?reference=' . $payment->reference)->assertSessionHasErrors('loan');

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertEqualsWithDelta(100, (float) $this->wallet()->ledger_balance, 0.001);
        $this->assertSame('0.00', $this->baas->balance(self::ACCOUNT));
    }

    public function test_a_declined_or_abandoned_card_payment_credits_nothing(): void
    {
        $this->startCard(5000);
        $payment = $this->payment();
        $this->verifyAs('abandoned', 500000);

        $this->get('/portal/payments/callback?reference=' . $payment->reference)->assertSessionHasErrors('loan');
        $this->assertSame('abandoned', $payment->fresh()->status);
        $this->assertEqualsWithDelta(100, (float) $this->wallet()->ledger_balance, 0.001);
    }

    public function test_one_customer_cannot_settle_anothers_payment(): void
    {
        $this->startCard(5000);
        $payment = $this->payment();
        $this->verifyAs('success', 500000);

        $this->tenant->borrower(['email' => 'mallory@example.com', 'phone' => '08099998888', 'password' => Hash::make('Secret123'), 'status' => 'active']);
        $this->post('/portal/logout');
        $this->post('/portal/login', ['identifier' => 'mallory@example.com', 'password' => 'Secret123']);

        $this->get('/portal/payments/callback?reference=' . $payment->reference)->assertSessionHasErrors('loan');
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertEqualsWithDelta(100, (float) $this->wallet()->ledger_balance, 0.001);
    }

    public function test_the_webhook_credits_a_payment_the_customer_never_came_back_from(): void
    {
        $this->startCard(5000);
        $payment = $this->payment();
        $this->verifyAs('success', 500000);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->reference, 'metadata' => ['purpose' => 'portal_wallet_funding']]]);

        $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_secret'), 'CONTENT_TYPE' => 'application/json'], $body)
            ->assertOk();

        $this->assertSame('completed', $payment->fresh()->status);
        $this->assertEqualsWithDelta(5100, (float) $this->wallet()->ledger_balance, 0.01);
    }

    public function test_an_unsigned_webhook_credits_nothing(): void
    {
        $this->startCard(5000);
        $payment = $this->payment();
        $this->verifyAs('success', 500000);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->reference, 'metadata' => ['purpose' => 'portal_wallet_funding']]]);

        $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => 'forged', 'CONTENT_TYPE' => 'application/json'], $body)
            ->assertStatus(401);

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertEqualsWithDelta(100, (float) $this->wallet()->ledger_balance, 0.001);
    }

    public function test_a_card_credit_baas_made_but_we_failed_to_book_is_booked_by_the_reconciler(): void
    {
        $this->baas->credit(self::ACCOUNT, '5000.00', 'CARD-PC-LOST', 'Card payment');
        \App\Models\BaasTransaction::create([
            'reference' => 'CARD-PC-LOST', 'type' => 'wallet_funding', 'account_number' => self::ACCOUNT, 'amount' => '5000.00',
            'status' => \App\Models\BaasTransaction::SUCCEEDED, 'company_id' => $this->tenant->companyId, 'savings_id' => $this->savings->id,
            'request' => ['channel' => 'CARD', 'narration' => 'Card payment PC-LOST'],
        ]);

        app(\App\Services\Baas\BaasReconciler::class)->reconcileMovements(0);

        $this->assertSame(\App\Models\BaasTransaction::POSTED, \App\Models\BaasTransaction::where('reference', 'CARD-PC-LOST')->value('status'));
        $this->assertEqualsWithDelta(5100, (float) $this->wallet()->ledger_balance, 0.01);
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    // ── auto-debit ───────────────────────────────────────────────────────────

    private function useFakeDirectDebit(): FakeDirectDebitProvider
    {
        $fake = new FakeDirectDebitProvider();
        $this->app->instance(DirectDebitProvider::class, $fake);

        return $fake;
    }

    private function setUpMandate(): AutoDebitMandate
    {
        $this->post("/portal/loans/{$this->loan->id}/auto-debit", ['bank_code' => '058', 'account_number' => '0123456789', 'consent' => '1'])->assertSessionHasNoErrors();

        return AutoDebitMandate::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function dueToday(): void
    {
        DB::table('companies')->where('id', $this->tenant->companyId)->update(['business_date' => $this->installment()->repayment_date]);
    }

    public function test_auto_debit_is_not_offered_until_a_provider_is_connected(): void
    {
        $this->get("/portal/loans/{$this->loan->id}")->assertOk()->assertDontSee('Set up auto-debit');
        $this->post("/portal/loans/{$this->loan->id}/auto-debit", ['bank_code' => '058', 'account_number' => '0123456789', 'consent' => '1'])->assertSessionHasErrors('account_number');
        $this->assertSame(0, AutoDebitMandate::withoutGlobalScopes()->count());
    }

    public function test_a_mandate_is_requested_authorised_and_cancelled(): void
    {
        $fake = $this->useFakeDirectDebit();
        $this->get("/portal/loans/{$this->loan->id}")->assertOk()->assertSee('Set up auto-debit');

        $mandate = $this->setUpMandate();
        $this->assertSame('pending_authorization', $mandate->status);
        $this->assertSame('KEMI ADE OBI', $mandate->account_name);
        $this->assertEquals((float) $this->loan->fresh()->total_outstanding_amount, (float) $mandate->max_amount);
        $this->get("/portal/loans/{$this->loan->id}")->assertSee('Waiting for your bank');

        $this->post("/portal/auto-debit/{$mandate->id}/refresh")->assertSessionHas('status', fn ($s) => str_contains($s, 'Still waiting'));
        $fake->authorize($mandate->provider_mandate_id);
        $this->post("/portal/auto-debit/{$mandate->id}/refresh");
        $this->assertSame('active', $mandate->fresh()->status);

        $this->post("/portal/loans/{$this->loan->id}/auto-debit", ['bank_code' => '058', 'account_number' => '0123456789', 'consent' => '1'])->assertSessionHasErrors('account_number');

        $this->post("/portal/auto-debit/{$mandate->id}/cancel");
        $this->assertSame('cancelled', $mandate->fresh()->status);
        $this->assertSame('cancelled', $fake->mandates[$mandate->provider_mandate_id]['status']);
    }

    public function test_the_bank_account_must_be_in_the_customers_name_and_consent_is_needed(): void
    {
        $this->useFakeDirectDebit();
        $this->app->instance(BaasGateway::class, new class extends FakeBaasGateway {
            public function nameEnquiry(string $accountNumber, ?string $bankCode = null): array
            {
                return ['account_number' => $accountNumber, 'account_name' => 'SOMEONE ELSE ENTIRELY', 'bank_name' => 'GTBank'];
            }
        });

        $this->post("/portal/loans/{$this->loan->id}/auto-debit", ['bank_code' => '058', 'account_number' => '0123456789', 'consent' => '1'])->assertSessionHasErrors('account_number');
        $this->post("/portal/loans/{$this->loan->id}/auto-debit", ['bank_code' => '058', 'account_number' => '0123456789'])->assertSessionHasErrors('consent');
        $this->assertSame(0, AutoDebitMandate::withoutGlobalScopes()->count());
    }

    public function test_nobody_can_touch_another_customers_mandate(): void
    {
        $this->useFakeDirectDebit();
        $mandate = $this->setUpMandate();

        $this->tenant->borrower(['email' => 'mallory@example.com', 'phone' => '08099998888', 'password' => Hash::make('Secret123'), 'status' => 'active']);
        $this->post('/portal/logout');
        $this->post('/portal/login', ['identifier' => 'mallory@example.com', 'password' => 'Secret123']);

        $this->post("/portal/auto-debit/{$mandate->id}/cancel")->assertNotFound();
        $this->assertSame('pending_authorization', $mandate->fresh()->status);
    }

    public function test_a_due_installment_the_wallet_cannot_cover_is_collected_from_the_bank_account_then_taken_from_the_wallet(): void
    {
        $fake = $this->useFakeDirectDebit();
        $mandate = $this->setUpMandate();
        $fake->authorize($mandate->provider_mandate_id);
        $this->post("/portal/auto-debit/{$mandate->id}/refresh");
        $this->dueToday();

        $due = (float) $this->installment()->due_amount;
        $service = app(CollectionService::class);

        $this->assertSame(1, $service->requestDue());
        $collection = AutoDebitCollection::withoutGlobalScopes()->firstOrFail();
        $this->assertEqualsWithDelta($due - 100, (float) $collection->amount, 0.01, 'only what the wallet is short of');
        $this->assertSame('pending', $collection->status);
        $this->assertSame(0, $service->requestDue(), 'one in flight per installment');
        $this->assertEqualsWithDelta(100, (float) $this->wallet()->ledger_balance, 0.001, 'nothing arrives before the scheme says so');

        $fake->settle($collection->reference);
        $service->sweepPending();

        $this->assertSame('success', $collection->fresh()->status);
        $this->assertNotNull($collection->fresh()->wallet_credited_at);
        $this->assertEqualsWithDelta($due, (float) $this->wallet()->ledger_balance, 0.01);

        // End of day now finds the money in the wallet.
        ProcessLoanRepaymentJob::dispatchSync([$this->loan->id], $this->tenant->companyId);
        $this->assertSame('completed', DB::table('schedules')->where('id', $this->installment()->id)->value('status') ?: 'completed');
        $this->assertEqualsWithDelta(0, (float) $this->wallet()->ledger_balance, 0.01);
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_nothing_is_collected_when_the_wallet_already_covers_the_installment(): void
    {
        $fake = $this->useFakeDirectDebit();
        $mandate = $this->setUpMandate();
        $fake->authorize($mandate->provider_mandate_id);
        $this->post("/portal/auto-debit/{$mandate->id}/refresh");
        $this->dueToday();
        $this->setWallet(1_000_000);

        $this->assertSame(0, app(CollectionService::class)->requestDue());
        $this->assertSame(0, AutoDebitCollection::withoutGlobalScopes()->count());
    }

    public function test_nothing_is_collected_before_the_due_date_or_for_an_unauthorised_mandate(): void
    {
        $fake = $this->useFakeDirectDebit();
        $mandate = $this->setUpMandate();

        $this->dueToday();
        $this->assertSame(0, app(CollectionService::class)->requestDue(), 'not authorised yet');

        $fake->authorize($mandate->provider_mandate_id);
        $this->post("/portal/auto-debit/{$mandate->id}/refresh");
        DB::table('companies')->where('id', $this->tenant->companyId)->update(['business_date' => now()->subYear()->toDateString()]);
        $this->assertSame(0, app(CollectionService::class)->requestDue(), 'not due yet');
    }

    public function test_a_failed_collection_is_retried_on_a_later_day_up_to_the_limit(): void
    {
        $fake = $this->useFakeDirectDebit();
        $mandate = $this->setUpMandate();
        $fake->authorize($mandate->provider_mandate_id);
        $this->post("/portal/auto-debit/{$mandate->id}/refresh");
        $this->dueToday();
        config(['directdebit.max_attempts' => 2]);
        $service = app(CollectionService::class);

        $fake->failNext('Insufficient funds');
        $this->assertSame(1, $service->requestDue());
        $first = AutoDebitCollection::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('failed', $first->status);
        $this->assertSame('Insufficient funds', $first->failure_reason);
        $this->assertEqualsWithDelta(100, (float) $this->wallet()->ledger_balance, 0.001);

        $this->assertSame(0, $service->requestDue(), 'only one try a day');

        AutoDebitCollection::withoutGlobalScopes()->update(['created_at' => now()->subDay()]);
        $fake->failNext();
        $this->assertSame(1, $service->requestDue());
        $this->assertSame(2, AutoDebitCollection::withoutGlobalScopes()->count());

        AutoDebitCollection::withoutGlobalScopes()->update(['created_at' => now()->subDays(2)]);
        $this->assertSame(0, $service->requestDue(), 'out of attempts');
    }

    public function test_the_command_requests_and_settles_in_one_run(): void
    {
        $fake = $this->useFakeDirectDebit();
        $fake->instant = true;
        $mandate = $this->setUpMandate();
        $fake->authorize($mandate->provider_mandate_id);
        $this->post("/portal/auto-debit/{$mandate->id}/refresh");
        $this->dueToday();

        $this->artisan('directdebit:collect')->assertSuccessful();

        $this->assertEqualsWithDelta((float) $this->installment()->due_amount, (float) $this->wallet()->ledger_balance, 0.01);
    }

    public function test_the_collector_does_nothing_without_a_connected_provider(): void
    {
        $this->assertSame(0, app(CollectionService::class)->requestDue());
        $this->artisan('directdebit:collect')->assertSuccessful();
    }
}

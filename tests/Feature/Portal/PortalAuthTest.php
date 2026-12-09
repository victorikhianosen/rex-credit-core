<?php

namespace Tests\Feature\Portal;

use App\Models\Borrower;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\FakeBaasGateway;
use App\Services\Portal\IdentityVerifier;
use App\Services\PublicLoan\ContactVerifier;
use App\Services\VirtualAccounts\Adapters\BaasPartnerAdapter;
use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Mockery\MockInterface;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** The customer portal's front door: register, log in, set a password. */
class PortalAuthTest extends TestCase
{
    use RefreshesTestDatabase;

    private Tenant $tenant;
    private FakeBaasGateway $baas;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->baas = new FakeBaasGateway();
        $this->app->instance(BaasGateway::class, $this->baas);
        $this->app->bind(VirtualAccountProviderInterface::class, BaasPartnerAdapter::class);

        $this->tenant = Tenant::create();
        config(['rexcredit.company_id' => $this->tenant->companyId]);
    }

    private function bvnPasses(bool $ok = true): void
    {
        $this->mock(IdentityVerifier::class, fn (MockInterface $m) => $m->shouldReceive('verifyBvn')
            ->andReturn(['ok' => $ok, 'message' => $ok ? 'Verification successful.' : 'The name does not match this BVN.']));
    }

    private function details(array $override = []): array
    {
        return array_merge([
            'first_name' => 'Ada', 'last_name' => 'Obi', 'phone' => '08012345678', 'email' => 'ada.obi@example.com',
            'bvn' => '22212345678', 'password' => 'Secret123', 'password_confirmation' => 'Secret123', 'terms' => '1',
        ], $override);
    }

    /** Fills the form and confirms the emailed code; returns the response of the final step. */
    private function register(array $override = [])
    {
        $details = $this->details($override);
        $this->post('/portal/register', $details)->assertRedirect(route('portal.register.verify'));
        $code = app(ContactVerifier::class)->send($details['email']); // the newest code replaces the one emailed

        return $this->post('/portal/register/verify', ['code' => $code]);
    }

    private function borrowerWithPassword(array $attributes = []): Borrower
    {
        $id = $this->tenant->borrower(array_merge([
            'first_name' => 'Kemi', 'last_name' => 'Ade', 'email' => 'kemi@example.com', 'phone' => '08055550000',
            'password' => Hash::make('Secret123'), 'status' => 'active', 'kyc_tier' => 1,
        ], $attributes));

        return Borrower::withoutGlobalScopes()->find($id);
    }

    // ── pages and guards ─────────────────────────────────────────────────────

    public function test_the_login_and_register_pages_render_and_the_dashboard_needs_a_login(): void
    {
        $this->get('/portal/login')->assertOk()->assertSee('Welcome back');
        $this->get('/portal/register')->assertOk()->assertSee('Create your account');
        $this->get('/portal/password/forgot')->assertOk();
        $this->get('/portal/dashboard')->assertRedirect(route('portal.login'));
    }

    public function test_a_staff_session_is_not_a_customer_session(): void
    {
        $this->actingAs($this->tenant->user)->get('/portal/dashboard')->assertRedirect(route('portal.login'));
    }

    public function test_a_customer_session_cannot_reach_the_staff_area(): void
    {
        $this->borrowerWithPassword();
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123'])->assertRedirect(route('portal.dashboard'));

        $this->get('/home')->assertRedirect(route('login'));
    }

    // ── registration ─────────────────────────────────────────────────────────

    public function test_registering_creates_a_tier_1_customer_with_a_rex_channels_wallet_from_baas(): void
    {
        $this->bvnPasses();

        $this->register()->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticated('portal');

        $borrower = Borrower::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->firstOrFail();
        $this->assertSame($this->tenant->companyId, (int) $borrower->company_id);
        $this->assertSame(1, (int) $borrower->kyc_tier);
        $this->assertSame('active', $borrower->status);
        $this->assertSame('22212345678', $borrower->bvn);
        $this->assertNotNull($borrower->bvn_hash);
        $this->assertTrue(Hash::check('Secret123', $borrower->password));

        $savings = Savings::withoutGlobalScopes()->where('borrower_id', $borrower->id)->firstOrFail();
        $this->assertSame($this->tenant->products['Rex Channels'], (int) $savings->savings_product_id);
        $this->assertSame('1', (string) $savings->account_tier);
        $this->assertNotEmpty($savings->account_number);
        $this->assertSame('0.00', number_format((float) $savings->ledger_balance, 2, '.', ''));

        $this->get('/portal/dashboard')->assertOk()->assertSee($savings->account_number)->assertSee('Tier 1');
    }

    public function test_a_wrong_code_does_not_register_anyone(): void
    {
        $this->bvnPasses();
        $this->post('/portal/register', $this->details())->assertRedirect();

        $this->post('/portal/register/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertSame(0, Borrower::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->count());
    }

    public function test_a_bvn_that_does_not_match_the_name_registers_nobody(): void
    {
        $this->bvnPasses(false);

        $this->register()->assertRedirect(route('portal.register'))->assertSessionHasErrors('bvn');
        $this->assertSame(0, Borrower::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->count());
    }

    public function test_an_existing_email_phone_or_bvn_is_sent_to_login_not_duplicated(): void
    {
        $this->bvnPasses();
        $this->borrowerWithPassword(['email' => 'ada.obi@example.com', 'phone' => '08099990000']);

        $this->post('/portal/register', $this->details())->assertSessionHasErrors('email');
        $this->post('/portal/register', $this->details(['email' => 'new@example.com', 'phone' => '08099990000']))->assertSessionHasErrors('phone');

        $this->tenant->borrower(['bvn' => '22299999999', 'bvn_hash' => \App\Support\IdentityHash::for('bvn', '22299999999'), 'email' => 'x@example.com', 'phone' => '08011112222']);
        $this->post('/portal/register', $this->details(['email' => 'new@example.com', 'phone' => '08077778888', 'bvn' => '22299999999']))->assertSessionHasErrors('bvn');
    }

    public function test_weak_passwords_and_missing_consent_are_refused(): void
    {
        $this->post('/portal/register', $this->details(['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->post('/portal/register', $this->details(['password_confirmation' => 'Different123']))->assertSessionHasErrors('password');
        $this->post('/portal/register', $this->details(['terms' => null]))->assertSessionHasErrors('terms');
    }

    public function test_a_baas_outage_keeps_the_registration_and_the_wallet_opens_on_the_next_visit(): void
    {
        $this->bvnPasses();
        $down = new class extends FakeBaasGateway {
            public bool $down = true;

            public function createAccount(string $firstName, string $lastName, ?string $email = null, ?string $phone = null): \App\Services\Baas\BaasAccount
            {
                if ($this->down) {
                    throw new \RuntimeException('BaaS is down');
                }

                return parent::createAccount($firstName, $lastName, $email, $phone);
            }
        };
        $this->app->instance(BaasGateway::class, $down);

        $this->register()->assertRedirect(route('portal.dashboard'));
        $borrower = Borrower::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->firstOrFail();
        $this->assertSame(0, Savings::withoutGlobalScopes()->where('borrower_id', $borrower->id)->count());

        $this->get('/portal/dashboard')->assertOk()->assertSee('being set up');

        $down->down = false;
        $this->get('/portal/dashboard')->assertOk();
        $this->assertSame(1, Savings::withoutGlobalScopes()->where('borrower_id', $borrower->id)->count());

        $this->get('/portal/dashboard')->assertOk();
        $this->assertSame(1, Savings::withoutGlobalScopes()->where('borrower_id', $borrower->id)->count(), 'a second visit must not open a second wallet');
    }

    // ── login ────────────────────────────────────────────────────────────────

    public function test_an_existing_customer_logs_in_with_email_or_phone(): void
    {
        $this->borrowerWithPassword();

        $this->post('/portal/login', ['identifier' => 'KEMI@example.com', 'password' => 'Secret123'])->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticated('portal');
        $this->post('/portal/logout')->assertRedirect(route('portal.login'));
        $this->assertGuest('portal');

        $this->post('/portal/login', ['identifier' => '+2348055550000', 'password' => 'Secret123'])->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticated('portal');
    }

    public function test_the_session_is_restored_on_the_next_request(): void
    {
        $this->borrowerWithPassword();
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123']);

        // A real next request starts with no user in memory: the customer comes back from the session alone.
        $this->app['auth']->forgetGuards();
        $this->get('/portal/dashboard')->assertOk()->assertSee('Hello, Kemi');
    }

    public function test_wrong_passwords_count_down_and_the_fourth_restricts_the_account(): void
    {
        $borrower = $this->borrowerWithPassword();
        cache()->forget('login_attempts_' . $borrower->id);

        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'nope'])->assertSessionHasErrors('identifier');
        $this->assertGuest('portal');
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'nope']);
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'nope']);
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'nope'])->assertSessionHasErrors('identifier');

        $this->assertSame('pnd', DB::table('borrowers')->where('id', $borrower->id)->value('status'));
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123'])->assertSessionHasErrors('identifier');
        $this->assertGuest('portal');

        cache()->forget('login_attempts_' . $borrower->id);
    }

    public function test_a_restricted_account_is_signed_out_on_its_next_request(): void
    {
        $borrower = $this->borrowerWithPassword();
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123']);
        $this->get('/portal/dashboard')->assertOk();

        DB::table('borrowers')->where('id', $borrower->id)->update(['status' => 'pnd']);
        $this->app['auth']->forgetGuards(); // a real next request starts with no cached user
        $this->get('/portal/dashboard')->assertRedirect(route('portal.login'));
    }

    public function test_an_unknown_login_gets_a_plain_failure(): void
    {
        $this->post('/portal/login', ['identifier' => 'nobody@example.com', 'password' => 'Secret123'])->assertSessionHasErrors('identifier');
    }

    // ── first-time access / forgot password ─────────────────────────────────

    public function test_a_customer_without_a_password_is_told_how_to_set_one(): void
    {
        $this->borrowerWithPassword(['password' => null]);

        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'whatever'])
            ->assertSessionHasErrors(['identifier' => 'You have not set a password yet. Use "Forgot password" to set one.']);
    }

    public function test_a_customer_from_a_loan_form_sets_a_password_with_an_emailed_code(): void
    {
        $borrower = $this->borrowerWithPassword(['password' => null, 'status' => 'pending']);

        $this->post('/portal/password/forgot', ['identifier' => '08055550000'])->assertRedirect(route('portal.password.reset'));
        $code = app(ContactVerifier::class)->send('kemi@example.com');

        $this->post('/portal/password/reset', ['code' => '111111', 'password' => 'NewSecret1', 'password_confirmation' => 'NewSecret1'])->assertSessionHasErrors('code');
        $this->post('/portal/password/reset', ['code' => $code, 'password' => 'NewSecret1', 'password_confirmation' => 'NewSecret1'])->assertRedirect(route('portal.login'));

        $this->assertTrue(Hash::check('NewSecret1', DB::table('borrowers')->where('id', $borrower->id)->value('password')));
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'NewSecret1'])->assertRedirect(route('portal.dashboard'));
        $this->assertSame(0, Savings::withoutGlobalScopes()->where('borrower_id', $borrower->id)->count(), 'no wallet until the BVN is verified');
    }

    public function test_a_customer_with_no_email_on_file_gets_the_code_by_sms_and_a_loan_form_email_is_never_used(): void
    {
        $sent = [];
        config(['services.sms.enabled' => true]);
        \App\Services\Sms\SmsService::setDriver(new class($sent) implements \App\Services\Sms\Contracts\SmsDriverInterface {
            public function __construct(public array &$sent) {}

            public function send(string $to, string $message): array
            {
                $this->sent[] = [$to, $message];

                return ['success' => true, 'status_code' => 200, 'message' => 'ok', 'raw' => null];
            }

            public function name(): string
            {
                return 'test';
            }
        });
        $borrower = $this->borrowerWithPassword(['email' => null, 'phone' => '07030674035']);

        // Someone typing an email from a loan application finds nothing: the account has none on file.
        $this->post('/portal/password/forgot', ['identifier' => 'applicant@example.com'])->assertRedirect(route('portal.password.reset'));
        $this->assertSame([], $sent);

        $this->post('/portal/password/forgot', ['identifier' => '07030674035'])->assertRedirect(route('portal.password.reset'));
        $this->assertCount(1, $sent);
        $this->assertSame('07030674035', $sent[0][0]);
        preg_match('/\b(\d{6})\b/', $sent[0][1], $m);

        $this->post('/portal/password/reset', ['code' => $m[1], 'password' => 'NewSecret1', 'password_confirmation' => 'NewSecret1'])->assertRedirect(route('portal.login'));
        $this->post('/portal/login', ['identifier' => '07030674035', 'password' => 'NewSecret1'])->assertRedirect(route('portal.dashboard'));
        \App\Services\Sms\SmsService::setDriver(new class implements \App\Services\Sms\Contracts\SmsDriverInterface {
            public function send(string $to, string $message): array { return ['success' => false, 'status_code' => 0, 'message' => '', 'raw' => null]; }
            public function name(): string { return 'off'; }
        });
    }

    public function test_asking_for_a_reset_does_not_reveal_whether_an_account_exists(): void
    {
        $known = $this->post('/portal/password/forgot', ['identifier' => 'kemi@example.com']);
        $this->borrowerWithPassword();
        $unknown = $this->post('/portal/password/forgot', ['identifier' => 'nobody@example.com']);

        $unknown->assertRedirect(route('portal.password.reset'))->assertSessionHas('status');
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
    }
}

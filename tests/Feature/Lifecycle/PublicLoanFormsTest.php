<?php

namespace Tests\Feature\Lifecycle;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\Savings;
use App\Services\LoanService;
use App\Services\PublicLoan\ContactVerifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** The website forms: prove the email, file under it, hand back a reference, and keep bots out. */
class PublicLoanFormsTest extends TestCase
{
    use RefreshesTestDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->tenant = Tenant::create();
        config(['rexcredit.company_id' => $this->tenant->companyId]);
    }

    private function verified(string $email = 'ada.obi@example.com'): array
    {
        return ['loan_verified' => ['email' => $email, 'at' => now()->timestamp]];
    }

    private function personalForm(array $override = []): array
    {
        return array_merge([
            'first_name' => 'Ada', 'last_name' => 'Obi', 'phone' => '08012345678', 'email' => 'ada.obi@example.com',
            'employment_type' => 'Private', 'employer' => 'Acme Ltd', 'net_pay' => 250000, 'loan_amount' => 300000, 'tenor' => 6,
            'bank_name' => 'GTBank', 'account_name' => 'Ada Obi', 'account_number' => '0123456789',
            'photo' => UploadedFile::fake()->image('me.jpg'), 'id_card' => UploadedFile::fake()->image('id.jpg'),
            '_loaded_at' => now()->subMinute()->timestamp,
        ], $override);
    }

    // ── verifying the email ──────────────────────────────────────────────────

    public function test_a_form_is_not_shown_until_the_email_is_verified(): void
    {
        foreach (['personal', 'public-sector', 'corporate', 'top-up'] as $type) {
            $this->get("/loans/{$type}")->assertRedirect(route('loans.verify', ['next' => $type]));
        }
    }

    public function test_every_form_and_the_verify_and_track_pages_render(): void
    {
        $this->get('/loans/verify?next=corporate')->assertOk()->assertSee('Send code');
        $this->get('/loans/track')->assertOk();

        foreach (['personal', 'public-sector', 'corporate', 'top-up'] as $type) {
            $this->withSession($this->verified())->get("/loans/{$type}")
                ->assertOk()
                ->assertSee('name="website"', false)
                ->assertSee('name="_loaded_at"', false)
                ->assertSee('ada.obi@example.com');
        }
    }

    public function test_a_code_is_emailed_and_the_right_code_unlocks_the_form(): void
    {
        $this->post('/loans/verify/send', ['email' => 'ada.obi@example.com', 'next' => 'personal'])->assertRedirect();
        $code = app(ContactVerifier::class)->send('ada.obi@example.com'); // the latest code replaces the earlier one

        $this->post('/loans/verify/confirm', ['email' => 'ada.obi@example.com', 'code' => $code, 'next' => 'personal'])
            ->assertRedirect('/loans/personal');

        $this->get('/loans/personal')->assertOk()->assertSee('ada.obi@example.com');
    }

    public function test_a_wrong_code_is_refused_and_five_wrong_guesses_burn_the_real_one(): void
    {
        $verifier = app(ContactVerifier::class);
        $code = $verifier->send('ada.obi@example.com');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/loans/verify/confirm', ['email' => 'ada.obi@example.com', 'code' => '000000', 'next' => 'personal'])
                ->assertSessionHasErrors('code');
        }
        $this->post('/loans/verify/confirm', ['email' => 'ada.obi@example.com', 'code' => $code, 'next' => 'personal'])
            ->assertSessionHasErrors('code');

        $this->get('/loans/personal')->assertRedirect();
    }

    // ── filing the application ───────────────────────────────────────────────

    public function test_an_unverified_post_files_nothing(): void
    {
        $this->post('/loans/personal', $this->personalForm())->assertRedirect(route('loans.verify', ['next' => 'personal']));

        $this->assertSame(0, LoanApplication::withoutGlobalScopes()->count());
    }

    public function test_a_verified_application_is_filed_under_the_verified_email_with_a_reference(): void
    {
        $response = $this->withSession($this->verified())->post('/loans/personal', $this->personalForm(['email' => 'someone.else@example.com']));

        $response->assertRedirect()->assertSessionHas('loan_reference');
        $app = LoanApplication::withoutGlobalScopes()->first();
        $this->assertSame('ada.obi@example.com', $app->email, 'filed under the verified email, not the typed one');
        $this->assertMatchesRegularExpression('/^LA-\d{6}-[A-Z0-9]{6}$/', $app->reference);
        $this->assertSame($app->reference, session('loan_reference'));
    }

    public function test_a_filled_honeypot_or_an_instant_post_files_nothing_but_looks_successful(): void
    {
        $this->withSession($this->verified())->post('/loans/personal', $this->personalForm(['website' => 'http://spam.example']))
            ->assertRedirect(route('loans.success', ['type' => 'personal']));
        $this->withSession($this->verified())->post('/loans/personal', $this->personalForm(['_loaded_at' => now()->timestamp]))
            ->assertRedirect(route('loans.success', ['type' => 'personal']));

        $this->assertSame(0, LoanApplication::withoutGlobalScopes()->count());
    }

    public function test_the_success_page_shows_the_reference(): void
    {
        $this->withSession($this->verified())->post('/loans/personal', $this->personalForm());
        $reference = LoanApplication::withoutGlobalScopes()->value('reference');

        $this->withSession($this->verified())->followingRedirects()
            ->post('/loans/personal', $this->personalForm(['email' => 'ada.obi@example.com', 'phone' => '08099999999']))
            ->assertSee('Your reference');
        $this->assertNotNull($reference);
    }

    // ── tracking ─────────────────────────────────────────────────────────────

    public function test_an_applicant_can_track_with_their_reference_and_email_only(): void
    {
        $this->withSession($this->verified())->post('/loans/personal', $this->personalForm());
        $reference = LoanApplication::withoutGlobalScopes()->value('reference');

        $this->post('/loans/track', ['reference' => $reference, 'email' => 'ada.obi@example.com'])->assertOk()->assertSee('Waiting for review');
        $this->post('/loans/track', ['reference' => $reference, 'email' => 'someone.else@example.com'])->assertOk()->assertSee('could not find');
        $this->post('/loans/track', ['reference' => 'LA-000000-NOPE00', 'email' => 'ada.obi@example.com'])->assertOk()->assertSee('could not find');
    }

    // ── top-up and renewal eligibility ───────────────────────────────────────

    private function customerWithLoan(array $loanState): void
    {
        $this->actingAs($this->tenant->user);
        $productId = $this->tenant->loanProduct();
        $borrowerId = $this->tenant->borrower(['email' => 'ada.obi@example.com']);
        $savings = Savings::withoutGlobalScopes()->find($this->tenant->savings($borrowerId, 'Rex Channels', 0));
        $loan = app(LoanService::class)->createSingleLoan([
            'borrower_id' => $borrowerId, 'loan_product_id' => $productId, 'loan_account_number' => '0099000321',
            'loan_principal_amount' => '300000', 'loan_released_date' => $this->tenant->businessDate,
            'loan_interest_method' => 'flat_rate', 'loan_interest_type' => 'percentage', 'loan_interest' => '5',
            'loan_interest_period' => 'Month', 'loan_duration' => 6, 'loan_duration_period' => 'Months',
            'loan_payment_scheme_id' => 'monthly', 'loan_num_of_repayments' => 6, 'loan_status_name' => 'Open', 'loan_title' => 'Loan',
        ], $this->tenant->user, $savings);
        DB::table('loans')->where('id', $loan->id)->update($loanState);
        auth()->logout();
    }

    private function topUpForm(string $kind = 'Top-up'): array
    {
        return [
            'first_name' => 'Ada', 'last_name' => 'Obi', 'loan_type' => $kind, 'loan_amount' => 500000, 'tenor' => 6,
            'email' => 'ada.obi@example.com', '_loaded_at' => now()->subMinute()->timestamp,
        ];
    }

    public function test_a_stranger_cannot_top_up(): void
    {
        $this->withSession($this->verified('nobody@example.com'))->post('/loans/top-up', $this->topUpForm() + [])->assertSessionHasErrors('loan_type');

        $this->assertSame(0, LoanApplication::withoutGlobalScopes()->count());
    }

    public function test_a_top_up_is_refused_until_enough_of_the_loan_is_repaid(): void
    {
        $this->customerWithLoan(['paid_principal' => 30000]); // 10%

        $this->withSession($this->verified())->post('/loans/top-up', $this->topUpForm())
            ->assertSessionHasErrors(['loan_type' => 'A top-up opens once you have repaid 50% of your current loan.']);
    }

    public function test_a_top_up_is_refused_while_anything_is_overdue(): void
    {
        $this->customerWithLoan(['paid_principal' => 200000, 'past_due_principal' => 1000, 'days_past_due' => 3]);

        $this->withSession($this->verified())->post('/loans/top-up', $this->topUpForm())->assertSessionHasErrors('loan_type');
    }

    public function test_an_eligible_customer_files_a_top_up_linked_to_their_loan(): void
    {
        $this->customerWithLoan(['paid_principal' => 200000, 'past_due_principal' => 0, 'past_due_interest' => 0, 'loan_arrears' => 0, 'days_past_due' => 0]);

        $this->withSession($this->verified())->post('/loans/top-up', $this->topUpForm())->assertSessionHasNoErrors();

        $app = LoanApplication::withoutGlobalScopes()->first();
        $this->assertNotNull($app->borrower_id);
        $this->assertSame('0099000321', json_decode($app->data, true)['existing_loan']['loan_account_number']);
        $this->assertNotNull($app->reference);
    }

    public function test_a_renewal_needs_a_fully_paid_loan_and_no_open_one(): void
    {
        $this->customerWithLoan(['loan_status_name' => 'Open']);
        $this->withSession($this->verified())->post('/loans/top-up', $this->topUpForm('Renewal'))
            ->assertSessionHasErrors('loan_type');

        DB::table('loans')->update(['loan_status_name' => 'Fully Paid']);
        $this->withSession($this->verified())->post('/loans/top-up', $this->topUpForm('Renewal'))->assertSessionHasNoErrors();
        $this->assertSame(1, LoanApplication::withoutGlobalScopes()->count());
    }
}

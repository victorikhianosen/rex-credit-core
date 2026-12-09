<?php

namespace Tests\Feature\Site;

use App\Models\Borrower;
use App\Models\LoanApplication;
use App\Services\PublicLoan\ContactVerifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** The public website: its pages, and the quick loan forms that file into loan_applications. */
class WebsiteTest extends TestCase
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

    private function file(string $name = 'doc.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name);
    }

    private function personalPayload(array $override = []): array
    {
        return array_merge([
            'first_name' => 'Ada', 'last_name' => 'Obi', 'bvn' => '22212345678', 'nin' => '12345678901',
            'date_of_birth' => '1990-04-02', 'gender' => 'Female', 'mobile' => '08012345678', 'email' => 'someone.else@example.com',
            'home_address' => '1 Marina', 'state' => 'Lagos', 'city' => 'Ikeja', 'lga' => 'Ikeja',
            'residential_status' => 'Rented', 'means_of_id' => 'NIN', 'id_number' => '12345678901',
            'marital_status' => 'Single', 'kin_full_name' => 'Ben Obi', 'kin_phone' => '08099999999', 'kin_relationship' => 'Brother',
            'educational_status' => 'BSc', 'employment_status' => 'Salaried', 'company_name' => 'Acme Ltd', 'industry' => 'Tech',
            'monthly_net_salary' => 250000, 'work_email' => 'ada@acme.example',
            'loan_amount' => 300000, 'loan_tenure' => 6, 'bank_name' => 'GTBank', 'account_name' => 'Ada Obi', 'account_number' => '0123456789',
            'confirmed' => '1',
            'passport_photo' => $this->file('me.jpg'), 'payslip' => $this->file('pay.jpg'),
        ], $override);
    }

    public function test_the_website_is_the_front_door_for_guests_and_staff(): void
    {
        $this->get('/')->assertOk()->assertSee('Rex');
        $this->get('/credit')->assertOk();
        $this->get('/rexcredit/business')->assertOk();
        $this->get('/rexcredit/personal')->assertOk();

        $this->actingAs($this->tenant->user)->get('/')->assertOk();
    }

    public function test_the_portal_and_admin_logins_are_in_the_footer_not_the_nav(): void
    {
        foreach (['/', '/credit', '/rexcredit/business'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            [$head, $footer] = array_pad(preg_split('/<footer/i', $html, 2), 2, '');

            $this->assertStringContainsString(route('portal.login'), $footer, "{$page}: customer portal link in the footer");
            $this->assertStringContainsString(route('login'), $footer, "{$page}: admin login link in the footer");
            $this->assertStringNotContainsString('>Customer portal<', $head, "{$page}: not in the nav");
            $this->assertStringNotContainsString('>Admin login<', $head);
            $this->assertStringNotContainsString('>Staff login<', $html);
        }
    }

    public function test_no_link_on_the_website_leaves_for_rexafrica_dot_com(): void
    {
        $pages = ['/', '/credit', '/rexcredit/business', '/rexcredit/personal', '/loans/verify', '/loans/track'];
        foreach (['personal-loan', 'public-loan', 'corporate-loan'] as $form) {
            $this->withSession($this->verified())->get("/rexcredit/{$form}")->assertOk();
            $pages[] = "/rexcredit/{$form}";
        }

        foreach ($pages as $page) {
            $html = $this->withSession($this->verified())->get($page)->getContent();
            preg_match_all('#href="(https?://[^"]*)"#i', $html, $m);
            $outbound = array_filter($m[1], fn ($u) => preg_match('#^https?://([a-z0-9-]+\.)*rexafrica\.com(/|$)#i', $u));

            $this->assertSame([], array_values($outbound), "{$page} links out to rexafrica.com");
        }
    }

    public function test_staff_dashboard_lives_at_home_and_needs_a_login(): void
    {
        $this->get('/home')->assertRedirect(route('login'));
        $this->get('/login')->assertOk();
    }

    public function test_credit_page_points_at_the_loan_forms(): void
    {
        $this->get('/credit')
            ->assertSee(route('personal-loan.show'), false)
            ->assertSee(route('public-loan.show'), false)
            ->assertSee(route('corporate-loan.show'), false)
            ->assertSee(route('loans.top-up'), false);
    }

    public function test_the_website_loan_forms_need_a_verified_email_first(): void
    {
        $this->postJson('/rexcredit/personal-loan', $this->personalPayload())->assertStatus(403)->assertJsonPath('success', false);

        $this->get('/rexcredit/personal-loan')->assertRedirect(route('loans.verify', ['next' => 'rexcredit-personal-loan']));
        $this->get('/rexcredit/public-loan')->assertRedirect(route('loans.verify', ['next' => 'rexcredit-public-loan']));
        $this->get('/rexcredit/corporate-loan')->assertRedirect(route('loans.verify', ['next' => 'rexcredit-corporate-loan']));

        foreach (['personal-loan', 'public-loan', 'corporate-loan'] as $page) {
            $this->withSession($this->verified())->get("/rexcredit/{$page}")->assertOk();
        }
    }

    public function test_verifying_returns_the_applicant_to_the_website_form(): void
    {
        $code = app(ContactVerifier::class)->send('ada.obi@example.com');

        $this->post('/loans/verify/confirm', ['email' => 'ada.obi@example.com', 'code' => $code, 'next' => 'rexcredit-personal-loan'])
            ->assertRedirect('/rexcredit/personal-loan');
    }

    public function test_a_personal_application_is_filed_under_the_verified_email_with_a_borrower(): void
    {
        $this->withSession($this->verified())
            ->postJson('/rexcredit/personal-loan', $this->personalPayload())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['application' => ['reference', 'loan_type', 'submission_date']]);

        $app = LoanApplication::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->firstOrFail();
        $this->assertSame('Personal', $app->loan_type);
        $this->assertSame($this->tenant->companyId, (int) $app->company_id);
        $this->assertEquals(300000, $app->loan_amount);
        $this->assertSame('08012345678', $app->phone);
        $this->assertNotEmpty($app->reference);

        $borrower = Borrower::withoutGlobalScopes()->findOrFail($app->borrower_id);
        $this->assertSame('ada.obi@example.com', $borrower->email);
        $this->assertSame('pending', $borrower->status);
        $this->assertSame(1, (int) $borrower->kyc_tier);
    }

    public function test_the_applicant_is_emailed_a_pending_receipt_with_the_reference(): void
    {
        $this->withSession($this->verified())->postJson('/rexcredit/personal-loan', $this->personalPayload())->assertOk()->assertJsonPath('application.status', 'Pending review');

        $reference = LoanApplication::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->value('reference');
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ApplicationReceived::class, function ($mail) use ($reference) {
            $html = $mail->render();

            return $mail->hasTo('ada.obi@example.com')
                && $mail->reference === $reference
                && str_contains($html, 'pending review') && str_contains($html, 'Personal Loan')
                && str_contains($html, '300,000.00') && str_contains($html, $reference);
        });
    }

    public function test_a_mail_server_that_is_down_does_not_fail_the_application(): void
    {
        \Illuminate\Support\Facades\Mail::shouldReceive('to')->andThrow(new \RuntimeException('554 Access denied'));

        $this->withSession($this->verified())->postJson('/rexcredit/personal-loan', $this->personalPayload())->assertOk()->assertJsonPath('success', true);
        $this->assertSame(1, LoanApplication::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->count());
    }

    public function test_a_second_application_reuses_the_borrower(): void
    {
        $this->withSession($this->verified())->postJson('/rexcredit/personal-loan', $this->personalPayload())->assertOk();
        $this->withSession($this->verified())->postJson('/rexcredit/personal-loan', $this->personalPayload([
            'passport_photo' => $this->file('me2.jpg'), 'payslip' => $this->file('pay2.jpg'),
        ]))->assertOk();

        $apps = LoanApplication::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->get();
        $this->assertCount(2, $apps);
        $this->assertCount(1, $apps->pluck('borrower_id')->unique());
        $this->assertSame(1, Borrower::withoutGlobalScopes()->where('company_id', $this->tenant->companyId)->where('email', 'ada.obi@example.com')->count());
    }

    public function test_the_loans_forms_also_create_the_borrower(): void
    {
        $this->withSession($this->verified('kemi@example.com'))->post('/loans/personal', [
            'first_name' => 'Kemi', 'last_name' => 'Ade', 'phone' => '08055555555', 'email' => 'kemi@example.com',
            'employment_type' => 'Private', 'employer' => 'Acme Ltd', 'net_pay' => 250000, 'loan_amount' => 300000, 'tenor' => 6,
            'bank_name' => 'GTBank', 'account_name' => 'Kemi Ade', 'account_number' => '0123456789',
            'photo' => $this->file('me.jpg'), '_loaded_at' => now()->subMinute()->timestamp,
        ])->assertRedirect();

        $app = LoanApplication::withoutGlobalScopes()->where('email', 'kemi@example.com')->firstOrFail();
        $this->assertNotNull($app->borrower_id);
    }

    public function test_invalid_input_comes_back_as_field_errors_in_the_websites_own_names(): void
    {
        $this->withSession($this->verified())
            ->postJson('/rexcredit/personal-loan', $this->personalPayload(['mobile' => '', 'loan_tenure' => 0]))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['mobile', 'loan_tenure'], 'errors');

        $this->assertSame(0, LoanApplication::withoutGlobalScopes()->count());
    }

    public function test_public_sector_form_files_its_loan_type(): void
    {
        $this->withSession($this->verified())->postJson('/rexcredit/public-loan', [
            'first_name' => 'Tunde', 'last_name' => 'Bello', 'bvn' => '22212345679', 'nin' => '12345678902',
            'date_of_birth' => '1985-01-01', 'mobile_number' => '08031111111', 'email' => 'x@example.com', 'home_address' => '2 Marina',
            'kin_first_name' => 'A', 'kin_last_name' => 'B', 'kin_mobile_number' => '08032222222', 'kin_email' => 'k@example.com', 'kin_home_address' => '3 Marina',
            'date_of_employment' => '2015-01-01', 'employee_type' => 'Permanent', 'employer' => 'MDA', 'ippis_number' => '12345', 'grade_level' => '10',
            'last_month_net_pay' => 200000, 'loan_amount_requested' => 500000, 'loan_tenure_months' => 12,
            'salary_account_number' => '0123456789', 'salary_bank' => 'GTBank', 'terms_accepted' => '1',
            'passport_photograph' => $this->file('p.jpg'), 'work_id_card' => $this->file('i.jpg'), 'bank_statement' => $this->file('b.jpg'),
            'last_payslip' => $this->file('s.jpg'), 'signature' => $this->file('g.jpg'),
        ])->assertOk()->assertJsonPath('success', true);

        $app = LoanApplication::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->firstOrFail();
        $this->assertSame('Public Sector', $app->loan_type);
        $this->assertNotNull($app->photo);
    }
}

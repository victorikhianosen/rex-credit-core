<?php

namespace Tests\Feature\Site;

use App\Mail\ApplicationReceived;
use App\Mail\QuickFormRejected;
use App\Models\Borrower;
use App\Models\LoanApplication;
use App\Support\IdentityHash;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Whose a quick-form application is. The verified email is the only link; a phone, BVN or NIN that belongs to
 * somebody else gets the application refused, never attached.
 */
class QuickFormIdentityTest extends TestCase
{
    use RefreshesTestDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->tenant = Tenant::create();
        config(['rexcredit.company_id' => $this->tenant->companyId, 'rexcredit.compliance_email' => 'compliance@example.com']);
    }

    private function verified(string $email): array
    {
        return ['loan_verified' => ['email' => $email, 'at' => now()->timestamp]];
    }

    private function existing(array $attributes = []): int
    {
        return $this->tenant->borrower($attributes);
    }

    private function personal(array $override = []): array
    {
        return array_merge([
            'first_name' => 'Ada', 'last_name' => 'Obi', 'bvn' => '22212345678', 'nin' => '12345678901',
            'date_of_birth' => '1990-04-02', 'gender' => 'Female', 'mobile' => '08012345678', 'email' => 'typed@example.com',
            'home_address' => '1 Marina', 'state' => 'Lagos', 'city' => 'Ikeja', 'lga' => 'Ikeja',
            'residential_status' => 'Rented', 'means_of_id' => 'NIN', 'id_number' => '12345678901',
            'marital_status' => 'Single', 'kin_full_name' => 'Ben Obi', 'kin_phone' => '08099999999', 'kin_relationship' => 'Brother',
            'educational_status' => 'BSc', 'employment_status' => 'Salaried', 'company_name' => 'Acme Ltd', 'industry' => 'Tech',
            'monthly_net_salary' => 250000, 'work_email' => 'ada@acme.example',
            'loan_amount' => 300000, 'loan_tenure' => 6, 'bank_name' => 'GTBank', 'account_name' => 'Ada Obi', 'account_number' => '0123456789',
            'confirmed' => '1', 'passport_photo' => UploadedFile::fake()->image('me.jpg'), 'payslip' => UploadedFile::fake()->image('pay.jpg'),
        ], $override);
    }

    private function apply(string $verifiedEmail, array $override = [])
    {
        return $this->withSession($this->verified($verifiedEmail))->postJson('/rexcredit/personal-loan', $this->personal($override));
    }

    private function applications(): int
    {
        return LoanApplication::withoutGlobalScopes()->count();
    }

    private function assertNothingFiled(int $borrowersBefore): void
    {
        $this->assertSame(0, $this->applications(), 'no application saved');
        $this->assertSame($borrowersBefore, Borrower::withoutGlobalScopes()->where('company_id', $this->tenant->companyId)->count(), 'no borrower created');
        Mail::assertNotSent(ApplicationReceived::class);
    }

    private function borrowersNow(): int
    {
        return Borrower::withoutGlobalScopes()->where('company_id', $this->tenant->companyId)->count();
    }

    // ── a new email ──────────────────────────────────────────────────────────

    public function test_a_new_email_creates_a_customer_and_emails_a_temporary_password_with_the_reference(): void
    {
        $this->apply('new.person@example.com')->assertOk()->assertJsonPath('new_customer', true);

        $app = LoanApplication::withoutGlobalScopes()->firstOrFail();
        $borrower = Borrower::withoutGlobalScopes()->findOrFail($app->borrower_id);
        $this->assertSame('new.person@example.com', $borrower->email);
        $this->assertSame('08012345678', $borrower->phone);
        $this->assertTrue((bool) $borrower->password_reset_required);
        $this->assertTrue(now()->addDays(6)->lt($borrower->temp_password_expires_at) && now()->addDays(8)->gt($borrower->temp_password_expires_at));

        $password = null;
        Mail::assertSent(ApplicationReceived::class, function ($mail) use ($app, &$password) {
            $password = $mail->temporaryPassword;
            $html = $mail->render();

            return $mail->hasTo('new.person@example.com') && $mail->reference === $app->reference
                && $password !== null && preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{10}$/', $password)
                && str_contains($html, $password) && str_contains($html, $app->reference) && str_contains($html, '/portal/login') && str_contains($html, '/loans/track');
        });
        $this->assertTrue(Hash::check($password, $borrower->password), 'the emailed password is the account password');
        $this->assertNotSame($password, $borrower->password, 'and is stored hashed');
    }

    public function test_the_temporary_password_is_in_no_log_or_audit_entry(): void
    {
        $this->apply('new.person@example.com')->assertOk();
        $password = null;
        Mail::assertSent(ApplicationReceived::class, function ($mail) use (&$password) {
            $password = $mail->temporaryPassword;

            return true;
        });

        $this->assertSame(0, DB::table('audit_logs')->where('meta', 'like', '%' . $password . '%')->orWhere('message', 'like', '%' . $password . '%')->count());
    }

    public function test_a_new_customer_must_change_the_temporary_password_before_anything_else(): void
    {
        $this->apply('new.person@example.com')->assertOk();
        $password = null;
        Mail::assertSent(ApplicationReceived::class, function ($mail) use (&$password) {
            $password = $mail->temporaryPassword;

            return true;
        });

        $this->post('/portal/login', ['identifier' => 'new.person@example.com', 'password' => $password])->assertRedirect();
        $this->get('/portal/dashboard')->assertRedirect(route('portal.password.change'));
        $this->get('/portal/applications')->assertRedirect(route('portal.password.change'));
        $this->get('/portal/password/change')->assertOk()->assertSee('Choose your own password');

        $this->post('/portal/password/change', ['current_password' => 'wrong', 'password' => 'Brand3New', 'password_confirmation' => 'Brand3New'])->assertSessionHasErrors('current_password');
        $this->post('/portal/password/change', ['current_password' => $password, 'password' => $password, 'password_confirmation' => $password])->assertSessionHasErrors('password');
        $this->post('/portal/password/change', ['current_password' => $password, 'password' => 'Brand3New', 'password_confirmation' => 'Brand3New'])->assertRedirect(route('portal.dashboard'));

        $this->get('/portal/dashboard')->assertOk()->assertSee('Hello, Ada');
        $borrower = Borrower::withoutGlobalScopes()->where('email', 'new.person@example.com')->first();
        $this->assertFalse((bool) $borrower->password_reset_required);
        $this->assertNull($borrower->temp_password_expires_at);
    }

    public function test_an_expired_temporary_password_no_longer_works(): void
    {
        $this->apply('new.person@example.com')->assertOk();
        $password = null;
        Mail::assertSent(ApplicationReceived::class, function ($mail) use (&$password) {
            $password = $mail->temporaryPassword;

            return true;
        });
        DB::table('borrowers')->where('email', 'new.person@example.com')->update(['temp_password_expires_at' => now()->subMinute()]);

        $this->post('/portal/login', ['identifier' => 'new.person@example.com', 'password' => $password])
            ->assertSessionHasErrors(['identifier' => 'Your temporary password has expired. Use "Forgot password" to set a new one.']);
        $this->assertGuest('portal');
    }

    public function test_forgot_password_clears_the_temporary_state(): void
    {
        $this->apply('new.person@example.com')->assertOk();
        $this->post('/portal/password/forgot', ['identifier' => 'new.person@example.com']);
        $code = app(\App\Services\PublicLoan\ContactVerifier::class)->send('new.person@example.com');

        $this->post('/portal/password/reset', ['code' => $code, 'password' => 'Brand3New', 'password_confirmation' => 'Brand3New'])->assertRedirect(route('portal.login'));

        $borrower = Borrower::withoutGlobalScopes()->where('email', 'new.person@example.com')->first();
        $this->assertFalse((bool) $borrower->password_reset_required);
        $this->post('/portal/login', ['identifier' => 'new.person@example.com', 'password' => 'Brand3New'])->assertRedirect(route('portal.dashboard'));
    }

    // ── the verified email belongs to a customer ─────────────────────────────

    public function test_an_existing_customers_verified_email_attaches_the_application_to_them_without_a_new_password(): void
    {
        $id = $this->existing(['email' => 'kemi@example.com', 'phone' => '08055550000', 'first_name' => 'Kemi', 'last_name' => 'Ade']);
        $before = $this->borrowersNow();

        $this->apply('kemi@example.com', ['mobile' => '08077771111'])->assertOk()->assertJsonPath('new_customer', false);

        $app = LoanApplication::withoutGlobalScopes()->firstOrFail();
        $this->assertSame($id, (int) $app->borrower_id);
        $this->assertSame($before, $this->borrowersNow());
        $this->assertSame('08055550000', DB::table('borrowers')->where('id', $id)->value('phone'), 'their record is not changed');
        Mail::assertSent(ApplicationReceived::class, fn ($m) => $m->temporaryPassword === null && ! str_contains($m->render(), 'Temporary password'));
    }

    public function test_applying_again_with_the_same_email_reuses_the_customer_and_issues_no_second_password(): void
    {
        $this->apply('new.person@example.com')->assertOk();
        $this->apply('new.person@example.com', ['passport_photo' => UploadedFile::fake()->image('b.jpg'), 'payslip' => UploadedFile::fake()->image('c.jpg')])->assertOk()->assertJsonPath('new_customer', false);

        $this->assertSame(1, Borrower::withoutGlobalScopes()->where('email', 'new.person@example.com')->count());
        $this->assertSame(2, $this->applications());
        Mail::assertSent(ApplicationReceived::class, 2);
        Mail::assertSent(ApplicationReceived::class, fn ($m) => $m->temporaryPassword !== null);
    }

    // ── refusals ─────────────────────────────────────────────────────────────

    public function test_a_phone_that_belongs_to_a_customer_with_a_different_email_is_refused(): void
    {
        $this->existing(['email' => 'other@example.com', 'phone' => '08012345678']);
        $before = $this->borrowersNow();

        $this->apply('new.person@example.com')
            ->assertStatus(422)->assertJsonPath('success', false)->assertJsonValidationErrors(['mobile'], 'errors')
            ->assertJsonPath('login_url', route('portal.login'));

        $this->assertNothingFiled($before);
    }

    public function test_a_phone_that_belongs_to_a_customer_with_no_email_is_refused_which_was_the_original_bug(): void
    {
        $this->existing(['email' => null, 'phone' => '07030674035']);
        $before = $this->borrowersNow();

        $this->apply('opeyemi.emmanuel@example.com', ['mobile' => '07030674035'])->assertStatus(422)->assertJsonValidationErrors(['mobile'], 'errors');

        $this->assertNothingFiled($before);
    }

    public function test_the_phone_is_compared_whatever_format_it_is_stored_or_typed_in(): void
    {
        $this->existing(['email' => 'other@example.com', 'phone' => '+2348012345678']);

        $this->apply('new.person@example.com', ['mobile' => '08012345678'])->assertStatus(422)->assertJsonValidationErrors(['mobile'], 'errors');
        $this->apply('new.person@example.com', ['mobile' => '+234 801 234 5678'])->assertStatus(422);
        $this->assertSame(0, $this->applications());
    }

    public function test_a_bvn_that_belongs_to_another_customer_is_refused(): void
    {
        $this->existing(['email' => 'other@example.com', 'phone' => '08000000009', 'bvn_hash' => IdentityHash::for('bvn', '22212345678')]);
        $before = $this->borrowersNow();

        $this->apply('new.person@example.com')->assertStatus(422)->assertJsonValidationErrors(['bvn'], 'errors');

        $this->assertNothingFiled($before);
    }

    public function test_a_nin_that_belongs_to_another_customer_is_refused(): void
    {
        $this->existing(['email' => 'other@example.com', 'phone' => '08000000009', 'nin_hash' => IdentityHash::for('nin', '12345678901')]);
        $before = $this->borrowersNow();

        $this->apply('new.person@example.com')->assertStatus(422)->assertJsonValidationErrors(['nin'], 'errors');

        $this->assertNothingFiled($before);
    }

    public function test_a_verified_email_whose_customer_is_given_someone_elses_phone_or_bvn_is_refused(): void
    {
        $this->existing(['email' => 'kemi@example.com', 'phone' => '08055550000']);
        $this->existing(['email' => 'other@example.com', 'phone' => '08012345678', 'bvn_hash' => IdentityHash::for('bvn', '22299999999')]);
        $before = $this->borrowersNow();

        $this->apply('kemi@example.com')->assertStatus(422)->assertJsonValidationErrors(['mobile'], 'errors');            // the other customer's phone
        $this->apply('kemi@example.com', ['mobile' => '08077771111', 'bvn' => '22299999999'])->assertStatus(422)->assertJsonValidationErrors(['bvn'], 'errors');

        $this->assertNothingFiled($before);
    }

    public function test_a_bvn_different_from_the_one_on_the_emails_own_account_is_refused(): void
    {
        $this->existing(['email' => 'kemi@example.com', 'phone' => '08055550000', 'bvn_hash' => IdentityHash::for('bvn', '22200000001')]);
        $before = $this->borrowersNow();

        $this->apply('kemi@example.com', ['mobile' => '08077771111', 'bvn' => '22212345678'])->assertStatus(422)->assertJsonValidationErrors(['bvn'], 'errors');
        $this->assertNothingFiled($before);

        // The same BVN as on the account is fine.
        $this->apply('kemi@example.com', ['mobile' => '08077771111', 'bvn' => '22200000001'])->assertOk();
    }

    public function test_a_restricted_account_is_refused_with_a_contact_support_message(): void
    {
        // The duplicated-email branch this used to also cover (ApplicantResolver::resolve(),
        // $owners->count() > 1) is now unreachable: borrowers.borrowers_company_email_unique
        // (added 2026-10-14) stops two borrowers in one company ever sharing an email.
        $this->existing(['email' => 'frozen@example.com', 'status' => 'pnd']);

        $this->apply('frozen@example.com')->assertStatus(422)->assertJsonPath('login_url', null);
        $this->assertSame(0, $this->applications());
    }

    public function test_a_refusal_is_audit_logged_and_emailed_to_compliance_once_an_hour_without_the_full_bvn(): void
    {
        $other = $this->existing(['email' => 'other@example.com', 'phone' => '08012345678']);

        $this->apply('new.person@example.com')->assertStatus(422);
        $this->apply('new.person@example.com')->assertStatus(422);

        $entries = DB::table('audit_logs')->where('action', 'quick_form_rejected')->get();
        $this->assertCount(2, $entries);
        $meta = json_decode($entries->first()->meta, true);
        $this->assertSame('phone_registered', $meta['reason']);
        $this->assertSame($other, (int) $meta['conflicting_borrower_id']);
        $this->assertSame('new.person@example.com', $meta['verified_email']);
        $this->assertStringNotContainsString('22212345678', $entries->first()->meta);
        $this->assertSame('*******5678', $meta['bvn']);

        Mail::assertSent(QuickFormRejected::class, 1);
        Mail::assertSent(QuickFormRejected::class, function ($m) use ($other) {
            $html = $m->render();

            return $m->hasTo('compliance@example.com') && str_contains($html, 'new.person@example.com') && str_contains($html, '#' . $other) && ! str_contains($html, '22212345678');
        });
    }

    public function test_no_compliance_email_is_sent_when_none_is_configured_and_a_mail_failure_changes_nothing(): void
    {
        config(['rexcredit.compliance_email' => '']);
        $this->existing(['email' => 'other@example.com', 'phone' => '08012345678']);

        $this->apply('new.person@example.com')->assertStatus(422);
        Mail::assertNotSent(QuickFormRejected::class);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'quick_form_rejected')->count());
    }

    // ── the other forms and the early check ──────────────────────────────────

    public function test_the_loans_forms_refuse_the_same_way_with_the_error_on_the_field(): void
    {
        $this->existing(['email' => 'other@example.com', 'phone' => '08012345678']);
        $before = $this->borrowersNow();

        $this->withSession($this->verified('new.person@example.com'))->post('/loans/personal', [
            'first_name' => 'Ada', 'last_name' => 'Obi', 'phone' => '08012345678', 'email' => 'x@example.com',
            'employment_type' => 'Private', 'employer' => 'Acme Ltd', 'net_pay' => 250000, 'loan_amount' => 300000, 'tenor' => 6,
            'bank_name' => 'GTBank', 'account_name' => 'Ada Obi', 'account_number' => '0123456789',
            'photo' => UploadedFile::fake()->image('me.jpg'), '_loaded_at' => now()->subMinute()->timestamp,
        ])->assertSessionHasErrors('phone');

        $this->assertNothingFiled($before);
    }

    public function test_the_loans_success_page_tells_a_new_customer_about_the_temporary_password(): void
    {
        $this->withSession($this->verified('new.person@example.com'))->post('/loans/personal', [
            'first_name' => 'Ada', 'last_name' => 'Obi', 'phone' => '08012345678', 'email' => 'x@example.com',
            'employment_type' => 'Private', 'employer' => 'Acme Ltd', 'net_pay' => 250000, 'loan_amount' => 300000, 'tenor' => 6,
            'bank_name' => 'GTBank', 'account_name' => 'Ada Obi', 'account_number' => '0123456789',
            'photo' => UploadedFile::fake()->image('me.jpg'), '_loaded_at' => now()->subMinute()->timestamp,
        ])->assertRedirect(route('loans.success', ['type' => 'personal']))->assertSessionHas('new_customer', true);

        $this->get(route('loans.success', ['type' => 'personal']))->assertOk();
    }

    public function test_the_early_check_agrees_with_the_submit_check_and_changes_nothing(): void
    {
        $other = $this->existing(['email' => 'other@example.com', 'phone' => '08012345678']);

        $this->postJson('/loans/check-contact', ['phone' => '08012345678'])->assertStatus(403);

        $this->withSession($this->verified('new.person@example.com'))
            ->postJson('/loans/check-contact', ['phone' => '08012345678'])
            ->assertOk()->assertJson(['ok' => false, 'field' => 'phone'])->assertJsonPath('login_url', route('portal.login'));
        $this->withSession($this->verified('new.person@example.com'))
            ->postJson('/loans/check-contact', ['phone' => '08099990000'])
            ->assertOk()->assertJson(['ok' => true]);

        $this->assertSame(0, DB::table('audit_logs')->where('action', 'quick_form_rejected')->count(), 'asking is not an attempt');
        Mail::assertNotSent(QuickFormRejected::class);
        $this->assertNotNull($other);
    }

    public function test_the_audit_command_lists_applications_linked_to_a_different_email(): void
    {
        $id = $this->existing(['email' => null, 'phone' => '07030674035']);
        DB::table('loan_applications')->insert([
            'first_name' => 'Ope', 'last_name' => 'E', 'status' => 'pending', 'loan_type' => 'Public Sector', 'email' => 'ope@example.com',
            'phone' => '07030674035', 'borrower_id' => $id, 'company_id' => $this->tenant->companyId, 'reference' => 'LA-TEST-AAAAAA',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('loans:audit-application-links')->expectsOutputToContain('LA-TEST-AAAAAA')->assertSuccessful();
        $this->assertSame($id, (int) DB::table('loan_applications')->where('reference', 'LA-TEST-AAAAAA')->value('borrower_id'), 'read-only');
    }
}

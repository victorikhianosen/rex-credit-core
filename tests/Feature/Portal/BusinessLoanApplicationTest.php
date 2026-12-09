<?php

namespace Tests\Feature\Portal;

use App\Models\Borrower;
use App\Models\LoanApplication;
use App\Models\LoanFile;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\FakeBaasGateway;
use App\Services\MyBankStatementService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Mockery\MockInterface;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Working capital, invoice discounting and LPO (contract financing): from "start" to "sent", through the
 * same loan_applications and loan_files rows the mobile app and the staff queue use.
 */
class BusinessLoanApplicationTest extends TestCase
{
    use RefreshesTestDatabase;

    private Tenant $tenant;
    private Borrower $borrower;
    private int $savingsId;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->app->instance(BaasGateway::class, new FakeBaasGateway());

        $this->tenant = Tenant::create();
        config(['rexcredit.company_id' => $this->tenant->companyId]);

        foreach (['working_capital' => 5.0, 'invoice_discounting' => 4.0, 'contract_financing' => 3.0] as $name => $rate) {
            $id = $this->tenant->loanProduct($name);
            DB::table('loan_products')->where('id', $id)->update(['default_loan_interest' => $rate]);
        }

        $id = $this->tenant->borrower([
            'first_name' => 'Kemi', 'last_name' => 'Ade', 'email' => 'kemi@example.com', 'phone' => '08055550000',
            'password' => Hash::make('Secret123'), 'status' => 'active', 'kyc_tier' => 2, 'customer_type' => 'individual',
        ]);
        $this->borrower = Borrower::withoutGlobalScopes()->find($id);
        $this->savingsId = $this->tenant->savings($id, 'Rex Channels', 50_000, ['account_number' => '1000000099']);

        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123']);
    }

    private function start(string $type = 'working_capital', array $override = [])
    {
        return $this->post('/portal/applications', array_merge([
            'loan_type' => $type, 'loan_amount' => 500000, 'tenor' => $type === 'contract_financing' ? '90 Days' : '6 Months',
            'purpose' => 'Stock for the festive season', 'savings_id' => $this->savingsId,
        ], $override));
    }

    private function application(): LoanApplication
    {
        return LoanApplication::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function pdf(string $name = 'doc.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 20, 'application/pdf');
    }

    private function guaranteePersonal(): array
    {
        return [
            'full_name' => 'Chidi Eze', 'email' => 'chidi@example.com', 'phone' => '08031112222', 'role' => 'Director',
            'valid_id_type' => 'NIN', 'valid_id_value' => '12345678901', 'signed_gurantee_letter' => $this->pdf('g.pdf'),
        ];
    }

    private function guaranteeCorporate(): array
    {
        return [
            'company_name' => 'Eze Holdings', 'rcnumber' => 'RC123', 'tax' => 'TIN123', 'business_address' => '1 Marina',
            'director_name' => 'Chidi Eze', 'director_email' => 'd@example.com', 'signed_gurantee_letter' => $this->pdf('c.pdf'),
        ];
    }

    private function fillWorkingCapital(int $id): void
    {
        $this->post("/portal/applications/{$id}/sections/financial_info", [
            'method' => 'bank_statement_upload', 'bank_name' => 'GTBank', 'bank_statement' => $this->pdf('stmt.pdf'),
        ])->assertSessionHasNoErrors();
        $this->post("/portal/applications/{$id}/sections/guarantee_corporate", $this->guaranteeCorporate())->assertSessionHasNoErrors();
        $this->post("/portal/applications/{$id}/sections/guarantees_personal", $this->guaranteePersonal())->assertSessionHasNoErrors();
        $this->post("/portal/applications/{$id}/sections/board_resolution_letter", ['board_resolution_upload' => $this->pdf('b.pdf')])->assertSessionHasNoErrors();
    }

    // ── choosing and starting ───────────────────────────────────────────────

    public function test_the_three_loans_are_offered_and_the_forms_load(): void
    {
        $this->get('/portal/applications/new')->assertOk()->assertSee('Working capital')->assertSee('Invoice discounting')->assertSee('LPO / contract financing');
        foreach (['working_capital', 'invoice_discounting', 'contract_financing'] as $type) {
            $this->get("/portal/applications/new/{$type}")->assertOk()->assertSee('Estimated repayment');
        }
        $this->get('/portal/applications/new/personal_loan')->assertRedirect(route('portal.applications.choose'));
    }

    public function test_the_estimate_uses_the_loan_products_rate(): void
    {
        $this->getJson('/portal/applications/quote?loan_type=working_capital&loan_amount=100000&tenor=6%20Months')
            ->assertOk()->assertJson(['rate' => 5.0, 'interest' => 30000.0, 'total' => 130000.0, 'monthly' => 21666.67]);

        // days are rounded up to whole months, as the application stores them
        $this->getJson('/portal/applications/quote?loan_type=contract_financing&loan_amount=100000&tenor=90%20Days')
            ->assertOk()->assertJson(['rate' => 3.0, 'interest' => 9000.0]);
    }

    public function test_starting_creates_a_draft_against_the_chosen_wallet(): void
    {
        $this->start()->assertRedirect();

        $app = $this->application();
        $this->assertSame('draft', $app->status);
        $this->assertSame('working_capital', $app->loan_type);
        $this->assertSame($this->borrower->id, (int) $app->borrower_id);
        $this->assertSame($this->tenant->companyId, (int) $app->company_id);
        $this->assertEquals(500000, $app->loan_amount);
        $this->assertSame(6, (int) $app->tenor);
        $this->assertSame($this->savingsId, (int) $app->savings_id);
        $this->assertSame('1000000099', $app->savings_account_no);
        $this->assertSame('Stock for the festive season', $app->purpose);
        $this->assertNotNull($app->loan_product);
        $this->assertNull($app->reference, 'a draft has nothing to quote yet');
    }

    public function test_an_lpo_in_days_is_stored_in_whole_months(): void
    {
        $this->start('contract_financing', ['tenor' => '150 Days'])->assertRedirect();
        $this->assertSame(5, (int) $this->application()->tenor);
        $this->assertSame('150 Days', $this->application()->data['loan_details']['tenor']);
    }

    public function test_a_wallet_below_the_minimum_cannot_start_an_application(): void
    {
        DB::table('savings')->where('id', $this->savingsId)->update(['available_balance' => 1000, 'ledger_balance' => 1000]);

        $this->start()->assertSessionHasErrors('savings_id');
        $this->assertSame(0, LoanApplication::withoutGlobalScopes()->count());
    }

    public function test_someone_elses_wallet_cannot_be_used(): void
    {
        $other = $this->tenant->borrower(['email' => 'o@example.com', 'phone' => '08011112222']);
        $theirs = $this->tenant->savings($other, 'Rex Channels', 90_000, ['account_number' => '1000000077']);

        $this->start('working_capital', ['savings_id' => $theirs])->assertSessionHasErrors('savings_id');
        $this->assertSame(0, LoanApplication::withoutGlobalScopes()->count());
    }

    public function test_a_loan_without_a_product_or_with_a_bad_type_cannot_start(): void
    {
        $this->start('personal_loan')->assertSessionHasErrors('loan_type');
        DB::table('loan_products')->where('loan_product_name', 'invoice_discounting')->delete();
        $this->start('invoice_discounting')->assertSessionHasErrors('loan_type');
        $this->start('working_capital', ['loan_amount' => 10])->assertSessionHasErrors('loan_amount');
        $this->start('working_capital', ['tenor' => '36 Months'])->assertSessionHasErrors('tenor');
    }

    // ── answering and sending ───────────────────────────────────────────────

    public function test_a_working_capital_application_is_completed_and_sent(): void
    {
        $this->start()->assertRedirect();
        $id = $this->application()->id;

        $this->post("/portal/applications/{$id}/submit")->assertSessionHasErrors('application');
        $this->assertSame('draft', $this->application()->status);

        $this->fillWorkingCapital($id);
        $this->get("/portal/applications/{$id}")->assertOk()->assertSee('Send application');

        $this->post("/portal/applications/{$id}/submit")->assertSessionHasNoErrors();

        $app = $this->application();
        $this->assertSame('pending', $app->status);
        $this->assertMatchesRegularExpression('/^LA-\d{6}-[A-Z0-9]{6}$/', $app->reference);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ApplicationReceived::class, fn ($m) => $m->hasTo('kemi@example.com') && $m->reference === $app->reference && $m->loanLabel === 'Working capital');
        $this->assertSame('GTBank', $app->bank_name);
        $this->assertSame(
            ['financial_info', 'guarantee_corporate', 'guarantees_personal', 'board_resolution_letter'],
            array_values(array_intersect(array_keys($app->data), ['financial_info', 'guarantee_corporate', 'guarantees_personal', 'board_resolution_letter'])),
        );
        $this->assertSame('Eze Holdings', $app->data['guarantee_corporate']['company_name']);
        $this->assertEqualsCanonicalizing(
            ['bank_statement', 'guarantee_corporate.signed_gurantee_letter', 'guarantees_personal.signed_gurantee_letter', 'board_resolution_upload'],
            LoanFile::where('loan_id', $app->id)->pluck('field_key')->all(),
            'every document is its own loan_files row, and the two guarantee letters do not replace each other',
        );
    }

    public function test_a_sent_application_can_no_longer_be_edited(): void
    {
        $this->start()->assertRedirect();
        $id = $this->application()->id;
        $this->fillWorkingCapital($id);
        $this->post("/portal/applications/{$id}/submit");

        $this->post("/portal/applications/{$id}/sections/board_resolution_letter", ['board_resolution_upload' => $this->pdf('x.pdf')])->assertSessionHasErrors('application');
        $this->get("/portal/applications/{$id}/sections/board_resolution_letter")->assertRedirect(route('portal.applications.show', $id));
    }

    public function test_required_answers_and_documents_are_enforced(): void
    {
        $this->start()->assertRedirect();
        $id = $this->application()->id;

        $this->post("/portal/applications/{$id}/sections/guarantee_corporate", ['company_name' => 'Eze Holdings'])
            ->assertSessionHasErrors(['rcnumber', 'tax', 'business_address', 'director_name', 'director_email', 'signed_gurantee_letter']);
        $this->post("/portal/applications/{$id}/sections/guarantees_personal", array_merge($this->guaranteePersonal(), ['valid_id_type' => 'Library card']))
            ->assertSessionHasErrors('valid_id_type');
        $this->post("/portal/applications/{$id}/sections/board_resolution_letter", ['board_resolution_upload' => UploadedFile::fake()->create('x.exe', 5)])
            ->assertSessionHasErrors('board_resolution_upload');
        $this->post("/portal/applications/{$id}/sections/financial_info", ['method' => 'carrier_pigeon'])->assertSessionHasErrors('method');
        $this->post("/portal/applications/{$id}/sections/nonsense", [])->assertSessionHasErrors();
    }

    public function test_a_document_already_sent_stays_when_the_section_is_saved_again(): void
    {
        $this->start()->assertRedirect();
        $id = $this->application()->id;
        $this->post("/portal/applications/{$id}/sections/guarantee_corporate", $this->guaranteeCorporate())->assertSessionHasNoErrors();
        $first = LoanFile::where('loan_id', $id)->where('field_key', 'guarantee_corporate.signed_gurantee_letter')->value('file');

        $changed = $this->guaranteeCorporate();
        unset($changed['signed_gurantee_letter']);
        $changed['director_name'] = 'Ngozi Eze';
        $this->post("/portal/applications/{$id}/sections/guarantee_corporate", $changed)->assertSessionHasNoErrors();

        $this->assertSame($first, LoanFile::where('loan_id', $id)->where('field_key', 'guarantee_corporate.signed_gurantee_letter')->value('file'));
        $this->assertSame(1, LoanFile::where('loan_id', $id)->where('field_key', 'guarantee_corporate.signed_gurantee_letter')->count());
        $this->assertSame('Ngozi Eze', $this->application()->data['guarantee_corporate']['director_name']);
    }

    public function test_the_bank_statement_can_be_linked_through_mybankstatement_and_the_secrets_are_not_kept(): void
    {
        $this->mock(MyBankStatementService::class, fn (MockInterface $m) => $m->shouldReceive('confirmStatement')->with('TKT-1', '1234')->andReturn(['ok' => true]));
        $this->start()->assertRedirect();
        $id = $this->application()->id;

        $this->post("/portal/applications/{$id}/sections/financial_info", [
            'method' => 'mbs', 'bank_name' => 'GTBank', 'account_number' => '0123456789', 'account_name' => 'Kemi Ade',
            'mbs_token' => 'TKT-1', 'mbs_pin' => '1234',
        ])->assertSessionHasNoErrors();

        $app = $this->application();
        $this->assertSame('mbs', $app->data['financial_info']['method']);
        $this->assertArrayNotHasKey('mbs_pin', $app->data['financial_info']);
        $this->assertArrayNotHasKey('mbs_token', $app->data['financial_info']);
        $this->assertSame('0123456789', $app->account_number);
        $this->assertTrue($this->progressOf($id)['financial_info']['complete']);
    }

    public function test_an_unconfirmed_statement_is_refused(): void
    {
        $this->mock(MyBankStatementService::class, fn (MockInterface $m) => $m->shouldReceive('confirmStatement')->andReturn(['ok' => false, 'message' => 'Wrong PIN']));
        $this->start()->assertRedirect();
        $id = $this->application()->id;

        $this->post("/portal/applications/{$id}/sections/financial_info", [
            'method' => 'mbs', 'bank_name' => 'GTBank', 'account_number' => '0123456789', 'account_name' => 'Kemi Ade',
            'mbs_token' => 'TKT-1', 'mbs_pin' => '0000',
        ])->assertSessionHasErrors('mbs_token');
        $this->assertArrayNotHasKey('financial_info', $this->application()->data);
    }

    private function progressOf(int $id): array
    {
        return app(\App\Services\Portal\BusinessLoanService::class)->progress(LoanApplication::withoutGlobalScopes()->find($id));
    }

    public function test_invoice_discounting_and_lpo_have_their_own_sections(): void
    {
        $this->start('invoice_discounting')->assertRedirect();
        $this->get('/portal/applications/' . $this->application()->id)
            ->assertOk()->assertSee('Contract Details')->assertSee('Domiciliation Letter')->assertDontSee('Board Resolution Letter');

        $this->start('contract_financing')->assertRedirect();
        $lpo = $this->application();
        $this->get("/portal/applications/{$lpo->id}")->assertOk()->assertSee('Collateral')->assertSee('Contract Details');
        $this->get("/portal/applications/{$lpo->id}/sections/contract_details")->assertOk()->assertSee('Contract Agreement')->assertSee('Board Resolution');

        $this->post("/portal/applications/{$lpo->id}/sections/collateral", [
            'collateral_type' => 'Vehicle', 'collateral_description' => 'Toyota Hilux 2021', 'proof_of_ownership' => $this->pdf('own.pdf'),
        ])->assertSessionHasNoErrors();
        $this->assertSame('Vehicle', $this->application()->data['collateral']['collateral_type']);
    }

    // ── the staff side ──────────────────────────────────────────────────────

    public function test_a_sent_application_opens_in_the_staff_review_screen_and_a_draft_does_not_queue(): void
    {
        $this->start()->assertRedirect();
        $id = $this->application()->id;
        $this->fillWorkingCapital($id);
        $this->post("/portal/applications/{$id}/submit");

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($this->tenant->user)
            ->get("/borrowers/loan_application?application_id={$id}")
            ->assertOk()
            ->assertSee('Kemi');

        $statuses = LoanApplication::withoutGlobalScopes()->pluck('status')->all();
        $this->assertSame(['pending'], $statuses, 'only a sent application is in the review queue');
    }

    // ── ownership and lifecycle ─────────────────────────────────────────────

    public function test_no_one_can_read_or_change_another_customers_application(): void
    {
        $this->start()->assertRedirect();
        $id = $this->application()->id;

        $otherId = $this->tenant->borrower(['email' => 'mallory@example.com', 'phone' => '08099998888', 'password' => Hash::make('Secret123'), 'status' => 'active']);
        $this->post('/portal/logout');
        $this->post('/portal/login', ['identifier' => 'mallory@example.com', 'password' => 'Secret123']);

        $this->get("/portal/applications/{$id}")->assertRedirect(route('portal.applications.index'));
        $this->get("/portal/applications/{$id}/sections/board_resolution_letter")->assertRedirect();
        $this->post("/portal/applications/{$id}/sections/board_resolution_letter", ['board_resolution_upload' => $this->pdf('x.pdf')])->assertSessionHasErrors('application');
        $this->post("/portal/applications/{$id}/submit")->assertSessionHasErrors('application');
        $this->delete("/portal/applications/{$id}")->assertSessionHasErrors('application');
        $this->assertSame(0, LoanFile::where('loan_id', $id)->count());
        $this->assertTrue(DB::table('loan_applications')->where('id', $id)->whereNull('deleted_at')->exists());
    }

    public function test_a_customer_in_another_company_sees_nothing_of_this_ones(): void
    {
        $this->start()->assertRedirect();
        $id = $this->application()->id;

        $other = Tenant::create();
        $otherBorrower = $other->borrower(['email' => 'zed@example.com', 'phone' => '08012340000', 'password' => Hash::make('Secret123'), 'status' => 'active']);
        config(['rexcredit.company_id' => $other->companyId]);
        $this->post('/portal/logout');
        $this->post('/portal/login', ['identifier' => 'zed@example.com', 'password' => 'Secret123']);

        $this->get('/portal/applications')->assertOk()->assertDontSee('Stock for the festive season');
        $this->get("/portal/applications/{$id}")->assertRedirect(route('portal.applications.index'));
    }

    public function test_a_draft_can_be_removed_and_a_sent_one_cancelled(): void
    {
        $this->start()->assertRedirect();
        $draft = $this->application()->id;
        $this->delete("/portal/applications/{$draft}")->assertSessionHasNoErrors();
        $this->assertFalse(DB::table('loan_applications')->where('id', $draft)->whereNull('deleted_at')->exists());

        $this->start()->assertRedirect();
        $id = $this->application()->id;
        $this->fillWorkingCapital($id);
        $this->post("/portal/applications/{$id}/submit");

        $this->delete("/portal/applications/{$id}")->assertSessionHasErrors('application');
        $this->post("/portal/applications/{$id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $this->application()->status);
        $this->delete("/portal/applications/{$id}")->assertSessionHasNoErrors();
    }

    public function test_an_application_staff_sent_back_can_be_updated_and_sent_again(): void
    {
        $this->start()->assertRedirect();
        $id = $this->application()->id;
        $this->fillWorkingCapital($id);
        $this->post("/portal/applications/{$id}/submit");
        DB::table('loan_applications')->where('id', $id)->update(['status' => 'update_required', 'feedback' => 'Please send a newer bank statement']);

        $this->get("/portal/applications/{$id}")->assertOk()->assertSee('Please send a newer bank statement');
        $this->post("/portal/applications/{$id}/sections/financial_info", [
            'method' => 'bank_statement_upload', 'bank_name' => 'GTBank', 'bank_statement' => $this->pdf('new.pdf'),
        ])->assertSessionHasNoErrors();
        $this->post("/portal/applications/{$id}/submit")->assertSessionHasNoErrors();

        $this->assertSame('pending', $this->application()->status);
    }

    public function test_the_dashboard_and_list_show_the_applications(): void
    {
        $this->start()->assertRedirect();

        $this->get('/portal/applications')->assertOk()->assertSee('Working capital')->assertSee('Not sent yet');
        $this->get('/portal/dashboard')->assertOk()->assertSee('Apply for a business loan');
    }
}

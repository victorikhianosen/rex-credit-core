<?php

namespace Tests\Feature\Portal;

use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Director;
use App\Models\KycDocument;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\FakeBaasGateway;
use App\Services\VirtualAccounts\Adapters\BaasPartnerAdapter;
use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** A customer's businesses: add one, send what its type needs, open its account. */
class PortalBusinessTest extends TestCase
{
    use RefreshesTestDatabase;

    private Tenant $tenant;
    private Borrower $borrower;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->app->instance(BaasGateway::class, new FakeBaasGateway());
        $this->app->bind(VirtualAccountProviderInterface::class, BaasPartnerAdapter::class);

        $this->tenant = Tenant::create();
        config(['rexcredit.company_id' => $this->tenant->companyId]);

        $id = $this->tenant->borrower([
            'first_name' => 'Kemi', 'last_name' => 'Ade', 'email' => 'kemi@example.com', 'phone' => '08055550000',
            'password' => Hash::make('Secret123'), 'status' => 'active', 'kyc_tier' => 2, 'customer_type' => 'individual',
        ]);
        $this->borrower = Borrower::withoutGlobalScopes()->find($id);
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123']);
    }

    private function add(array $override = [])
    {
        return $this->post('/portal/businesses', array_merge([
            'business_name' => 'kemi stores', 'business_type' => 'Not Registered', 'industry' => 'Retail',
            'business_address' => '1 Marina', 'city' => 'Ikeja', 'state' => 'Lagos',
        ], $override));
    }

    private function business(): BusinessApplication
    {
        return BusinessApplication::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function upload(int $id, string $type): void
    {
        $this->post("/portal/businesses/{$id}/documents", ['document_type' => $type, 'file' => UploadedFile::fake()->image("{$type}.jpg")])->assertSessionHasNoErrors();
    }

    public function test_adding_a_business_files_it_under_the_customer(): void
    {
        $this->add()->assertRedirect();

        $business = $this->business();
        $this->assertSame('Kemi Stores', $business->business_name);
        $this->assertSame($this->borrower->id, (int) $business->borrower_id);
        $this->assertSame($this->tenant->companyId, (int) $business->company_id);
        $this->get('/portal/businesses')->assertOk()->assertSee('Kemi Stores')->assertSee('No account yet');
        $this->get("/portal/businesses/{$business->id}")->assertOk()->assertSee('Utility Bill')->assertSee('Valid ID');
    }

    public function test_a_business_needs_a_name_and_a_known_type_and_is_not_added_twice_or_beyond_the_cap(): void
    {
        $this->add(['business_name' => ''])->assertSessionHasErrors('business_name');
        $this->add(['business_type' => 'Sole trader'])->assertSessionHasErrors('business_type');

        $this->add()->assertSessionHasNoErrors();
        $this->add(['business_name' => 'KEMI STORES'])->assertSessionHasErrors('business_name');

        $this->add(['business_name' => 'Two'])->assertSessionHasNoErrors();
        $this->add(['business_name' => 'Three'])->assertSessionHasNoErrors();
        $this->add(['business_name' => 'Four'])->assertSessionHasErrors('business_name');
        $this->assertSame(3, BusinessApplication::withoutGlobalScopes()->where('borrower_id', $this->borrower->id)->count());
    }

    public function test_the_account_opens_only_when_the_checklist_is_complete(): void
    {
        $this->add()->assertRedirect();
        $id = $this->business()->id;

        $this->post("/portal/businesses/{$id}/account")->assertSessionHasErrors('account');
        $this->assertSame(0, Savings::withoutGlobalScopes()->where('business_id', $id)->count());

        $this->upload($id, 'utility_bill');
        $this->post("/portal/businesses/{$id}/account")->assertSessionHasErrors('account');

        $this->upload($id, 'valid_id');
        $this->post("/portal/businesses/{$id}/account")->assertSessionHasNoErrors();

        $wallet = Savings::withoutGlobalScopes()->where('business_id', $id)->firstOrFail();
        $this->assertSame('business', $wallet->account_type);
        $this->assertSame($this->borrower->id, (int) $wallet->borrower_id);
        $this->assertNotEmpty($wallet->account_number);

        $this->post("/portal/businesses/{$id}/account")->assertSessionHasNoErrors();
        $this->assertSame(1, Savings::withoutGlobalScopes()->where('business_id', $id)->count(), 'asking twice never opens a second account');
        $this->get("/portal/businesses/{$id}")->assertOk()->assertSee($wallet->account_number);
    }

    public function test_a_business_with_an_account_can_no_longer_be_edited(): void
    {
        $this->add()->assertRedirect();
        $id = $this->business()->id;
        $this->post("/portal/businesses/{$id}", ['business_name' => 'Kemi Stores', 'business_type' => 'Not Registered', 'industry' => 'Wholesale'])->assertSessionHasNoErrors();
        $this->assertSame('Wholesale', $this->business()->industry);

        $this->upload($id, 'utility_bill');
        $this->upload($id, 'valid_id');
        $this->post("/portal/businesses/{$id}/account");

        $this->get("/portal/businesses/{$id}/edit")->assertRedirect(route('portal.businesses.show', $id));
        $this->post("/portal/businesses/{$id}", ['business_name' => 'Renamed', 'business_type' => 'Not Registered'])->assertSessionHasErrors('business');
        $this->assertSame('Kemi Stores', $this->business()->business_name);
    }

    public function test_a_limited_company_needs_a_director_and_its_registration_papers(): void
    {
        $this->add([
            'business_name' => 'Kemi Ltd', 'business_type' => 'Limited Liability', 'cac_regno' => 'RC123456',
            'date_of_incorporation' => '2020-01-01',
        ])->assertRedirect();
        $id = $this->business()->id;

        foreach (['cac_certificate', 'form_c02', 'form_c07', 'board_resolution'] as $doc) {
            $this->upload($id, $doc);
        }
        $this->post("/portal/businesses/{$id}/account")->assertSessionHasErrors('account'); // no director yet

        $this->post("/portal/businesses/{$id}/directors", [
            'first_name' => 'Chidi', 'last_name' => 'Eze', 'email' => 'chidi@example.com', 'phone' => '08031112222', 'bvn' => '22212345678',
            'shares_held' => 80, 'valid_id_type' => 'national_id', 'valid_id_file' => UploadedFile::fake()->image('id.jpg'),
            'dob' => '1980-05-05', 'gender' => 'male', 'nationality' => 'Nigerian', 'address' => '2 Marina',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, Director::where('business_application_id', $id)->count());

        $this->post("/portal/businesses/{$id}/account")->assertSessionHasNoErrors();
        $this->assertSame(1, Savings::withoutGlobalScopes()->where('business_id', $id)->count());
    }

    public function test_a_replaced_business_document_goes_back_to_pending(): void
    {
        $this->add()->assertRedirect();
        $id = $this->business()->id;
        $this->upload($id, 'utility_bill');
        KycDocument::where('business_id', $id)->update(['status' => 'rejected', 'remarks' => 'Blurry']);

        $this->upload($id, 'utility_bill');

        $doc = KycDocument::where('business_id', $id)->where('document_type', 'utility_bill')->get();
        $this->assertCount(1, $doc);
        $this->assertSame('pending', $doc->first()->status);
    }

    public function test_only_known_document_types_and_files_are_accepted(): void
    {
        $this->add()->assertRedirect();
        $id = $this->business()->id;

        $this->post("/portal/businesses/{$id}/documents", ['document_type' => 'passport', 'file' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasErrors('document_type');
        $this->post("/portal/businesses/{$id}/documents", ['document_type' => 'utility_bill', 'file' => UploadedFile::fake()->create('a.exe', 5)])->assertSessionHasErrors('file');
    }

    public function test_one_customer_cannot_see_or_change_anothers_business(): void
    {
        $this->add()->assertRedirect();
        $id = $this->business()->id;

        $this->tenant->borrower(['email' => 'mallory@example.com', 'phone' => '08099998888', 'password' => Hash::make('Secret123'), 'status' => 'active']);
        $this->post('/portal/logout');
        $this->post('/portal/login', ['identifier' => 'mallory@example.com', 'password' => 'Secret123']);

        $this->get("/portal/businesses/{$id}")->assertRedirect(route('portal.businesses.index'));
        $this->get("/portal/businesses/{$id}/edit")->assertRedirect(route('portal.businesses.index'));
        $this->post("/portal/businesses/{$id}", ['business_name' => 'Hijacked', 'business_type' => 'Not Registered'])->assertSessionHasErrors('business');
        $this->post("/portal/businesses/{$id}/documents", ['document_type' => 'utility_bill', 'file' => UploadedFile::fake()->image('a.jpg')])->assertRedirect(route('portal.businesses.index'));
        $this->post("/portal/businesses/{$id}/account")->assertRedirect(route('portal.businesses.index'));

        $this->assertSame('Kemi Stores', $this->business()->business_name);
        $this->assertSame(0, KycDocument::where('business_id', $id)->count());
        $this->get('/portal/businesses')->assertOk()->assertDontSee('Kemi Stores');
    }

    public function test_a_business_wallet_can_be_used_to_apply_for_a_loan(): void
    {
        foreach (['working_capital'] as $name) {
            $this->tenant->loanProduct($name);
        }
        $this->add()->assertRedirect();
        $id = $this->business()->id;
        $this->upload($id, 'utility_bill');
        $this->upload($id, 'valid_id');
        $this->post("/portal/businesses/{$id}/account");
        $wallet = Savings::withoutGlobalScopes()->where('business_id', $id)->firstOrFail();
        \Illuminate\Support\Facades\DB::table('savings')->where('id', $wallet->id)->update(['available_balance' => 20000, 'ledger_balance' => 20000]);

        $this->post('/portal/applications', [
            'loan_type' => 'working_capital', 'loan_amount' => 200000, 'tenor' => '6 Months', 'purpose' => 'Stock', 'savings_id' => $wallet->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($wallet->id, (int) \App\Models\LoanApplication::withoutGlobalScopes()->latest('id')->value('savings_id'));
    }
}

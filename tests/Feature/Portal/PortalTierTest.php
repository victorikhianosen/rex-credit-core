<?php

namespace Tests\Feature\Portal;

use App\Models\Borrower;
use App\Models\KycDocument;
use App\Models\KycTierRequest;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\FakeBaasGateway;
use App\Services\Portal\IdentityVerifier;
use App\Services\VirtualAccounts\Adapters\BaasPartnerAdapter;
use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Mockery\MockInterface;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Tier 1 at registration, Tier 2 when the profile is complete, Tier 3 when staff approve the documents.
 */
class PortalTierTest extends TestCase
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
            'password' => Hash::make('Secret123'), 'status' => 'active', 'kyc_tier' => 1, 'customer_type' => 'individual',
            'bvn' => 'x', 'unique_number' => '08055550000',
        ]);
        $this->borrower = Borrower::withoutGlobalScopes()->find($id);
        $this->tenant->savings($id, 'Rex Channels', 0, ['account_number' => '1000000099', 'account_tier' => '1', 'account_type' => 'individual']);

        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123']);
    }

    private function details(array $override = []): array
    {
        return array_merge([
            'dob' => '1990-04-02', 'gender' => 'female', 'address' => '1 Marina', 'city' => 'Ikeja', 'state' => 'Lagos',
            'id_type' => 'nin', 'id_value' => '12345678901',
        ], $override);
    }

    private function kin(): array
    {
        return ['first_name' => 'Ben', 'last_name' => 'Ade', 'relationship' => 'Brother', 'phone' => '08099999999'];
    }

    private function upload(string $type): void
    {
        $this->post('/portal/profile/documents', ['document_type' => $type, 'file' => UploadedFile::fake()->image("{$type}.jpg")])->assertSessionHasNoErrors();
    }

    private function fresh(): Borrower
    {
        return Borrower::withoutGlobalScopes()->find($this->borrower->id);
    }

    private function walletTier(): string
    {
        return (string) Savings::withoutGlobalScopes()->where('borrower_id', $this->borrower->id)->value('account_tier');
    }

    private function reachTier2(): void
    {
        $this->post('/portal/profile/details', $this->details());
        $this->post('/portal/profile/next-of-kin', $this->kin());
        $this->upload('photo');
    }

    public function test_the_profile_page_shows_the_ladder(): void
    {
        $this->get('/portal/profile')->assertOk()->assertSee('Personal details')->assertSee('Next of kin')->assertSee('Reach Tier 3');
    }

    public function test_a_customer_stays_at_tier_1_until_the_profile_is_complete(): void
    {
        $this->post('/portal/profile/details', $this->details())->assertSessionHasNoErrors();
        $this->post('/portal/profile/next-of-kin', $this->kin())->assertSessionHasNoErrors();

        $this->assertSame(1, (int) $this->fresh()->kyc_tier, 'a photograph is still missing');
        $this->assertSame('1', $this->walletTier());
    }

    public function test_completing_the_profile_raises_the_customer_and_their_wallet_to_tier_2(): void
    {
        $this->post('/portal/profile/details', $this->details());
        $this->post('/portal/profile/next-of-kin', $this->kin());
        $this->upload('photo');

        $this->assertSame(2, (int) $this->fresh()->kyc_tier);
        $this->assertSame('2', $this->walletTier());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'kyc_tier_changed')->where('subject_id', $this->borrower->id)->count());
    }

    public function test_details_are_validated(): void
    {
        $this->post('/portal/profile/details', $this->details(['dob' => now()->subYears(10)->toDateString()]))->assertSessionHasErrors('dob');
        $this->post('/portal/profile/details', $this->details(['id_type' => 'bvn']))->assertSessionHasErrors('id_type');
        $this->post('/portal/profile/next-of-kin', array_merge($this->kin(), ['phone' => 'abc']))->assertSessionHasErrors('phone');
        $this->post('/portal/profile/documents', ['document_type' => 'passport_of_the_moon', 'file' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasErrors('document_type');
        $this->post('/portal/profile/documents', ['document_type' => 'photo', 'file' => UploadedFile::fake()->create('a.exe', 10)])->assertSessionHasErrors('file');
    }

    public function test_tier_3_cannot_be_asked_for_early(): void
    {
        $this->post('/portal/profile/tier3')->assertSessionHasErrors('tier');           // still Tier 1

        $this->reachTier2();
        $this->post('/portal/profile/tier3')->assertSessionHasErrors('tier');           // no utility bill yet
        $this->assertSame(0, KycTierRequest::withoutGlobalScopes()->count());
    }

    public function test_a_tier_3_request_waits_for_staff_and_is_not_duplicated(): void
    {
        $this->reachTier2();
        $this->upload('utility_bill');

        $this->post('/portal/profile/tier3')->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(2, (int) $this->fresh()->kyc_tier, 'asking is not the same as being granted');
        $this->post('/portal/profile/tier3')->assertSessionHasErrors('tier');

        $this->assertSame(1, KycTierRequest::withoutGlobalScopes()->where('status', 'pending')->count());
        $this->get('/portal/profile')->assertOk()->assertSee('is with our team');
    }

    public function test_staff_approving_the_request_grants_tier_3(): void
    {
        $this->reachTier2();
        $this->upload('utility_bill');
        $this->post('/portal/profile/tier3');
        $request = KycTierRequest::withoutGlobalScopes()->firstOrFail();

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->tenant->user)
            ->post("/borrowers/kyc-review/tier-request/{$request->id}", ['decision' => 'approve', 'note' => 'Utility bill checked'])
            ->assertRedirect("/borrowers/kyc-review?borrower_id={$this->borrower->id}");

        $this->assertSame(3, (int) $this->fresh()->kyc_tier);
        $this->assertSame('3', $this->walletTier());
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertNotNull($request->fresh()->decided_at);
    }

    public function test_a_rejection_needs_a_reason_the_customer_can_read_and_they_can_ask_again(): void
    {
        $this->reachTier2();
        $this->upload('utility_bill');
        $this->post('/portal/profile/tier3');
        $request = KycTierRequest::withoutGlobalScopes()->firstOrFail();

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->tenant->user)
            ->post("/borrowers/kyc-review/tier-request/{$request->id}", ['decision' => 'reject'])
            ->assertSessionHasErrors('note');
        $this->post("/borrowers/kyc-review/tier-request/{$request->id}", ['decision' => 'reject', 'note' => 'Utility bill is older than 3 months'])
            ->assertRedirect();

        $this->assertSame(2, (int) $this->fresh()->kyc_tier);
        $this->assertSame('2', $this->walletTier());

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->post('/portal/login', ['identifier' => 'kemi@example.com', 'password' => 'Secret123']);
        $this->get('/portal/profile')->assertOk()->assertSee('Utility bill is older than 3 months');

        $this->upload('utility_bill');
        $this->post('/portal/profile/tier3')->assertSessionHasNoErrors();
        $this->assertSame(2, KycTierRequest::withoutGlobalScopes()->count());
    }

    public function test_a_replaced_document_goes_back_to_pending(): void
    {
        $this->upload('utility_bill');
        KycDocument::where('borrower_id', $this->borrower->id)->update(['status' => 'rejected', 'remarks' => 'Blurry']);

        $this->upload('utility_bill');

        $doc = KycDocument::where('borrower_id', $this->borrower->id)->where('document_type', 'utility_bill')->get();
        $this->assertCount(1, $doc);
        $this->assertSame('pending', $doc->first()->status);
        $this->assertNull($doc->first()->remarks);
    }

    public function test_a_customer_at_tier_3_or_higher_is_never_lowered(): void
    {
        DB::table('borrowers')->where('id', $this->borrower->id)->update(['kyc_tier' => 5]);

        $this->post('/portal/profile/details', $this->details());
        $this->post('/portal/profile/next-of-kin', $this->kin());
        $this->upload('photo');

        $this->assertSame(5, (int) $this->fresh()->kyc_tier);
        $this->post('/portal/profile/tier3')->assertSessionHasErrors('tier');
    }

    public function test_a_quick_form_customer_opens_a_wallet_by_verifying_their_bvn(): void
    {
        DB::table('savings')->where('borrower_id', $this->borrower->id)->delete();
        $this->mock(IdentityVerifier::class, fn (MockInterface $m) => $m->shouldReceive('verifyBvn')->andReturn(['ok' => true, 'message' => 'ok']));

        $this->get('/portal/dashboard')->assertOk()->assertSee('Open your wallet');
        $this->post('/portal/profile/bvn', ['bvn' => '22212345678'])->assertSessionHasNoErrors();

        $savings = Savings::withoutGlobalScopes()->where('borrower_id', $this->borrower->id)->firstOrFail();
        $this->assertSame('1', (string) $savings->account_tier);
        $this->assertSame($this->tenant->products['Rex Channels'], (int) $savings->savings_product_id);
    }

    public function test_a_bvn_that_belongs_to_someone_else_is_refused(): void
    {
        DB::table('savings')->where('borrower_id', $this->borrower->id)->delete();
        $this->mock(IdentityVerifier::class, fn (MockInterface $m) => $m->shouldNotReceive('verifyBvn'));
        $this->tenant->borrower(['bvn' => '22299999999', 'bvn_hash' => \App\Support\IdentityHash::for('bvn', '22299999999'), 'email' => 'other@example.com', 'phone' => '08011112222']);

        $this->post('/portal/profile/bvn', ['bvn' => '22299999999'])->assertSessionHasErrors('bvn');
        $this->assertSame(0, Savings::withoutGlobalScopes()->where('borrower_id', $this->borrower->id)->count());
    }
}

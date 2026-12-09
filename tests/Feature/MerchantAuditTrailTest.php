<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\User;
use App\Services\BusinessAccountService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/**
 * Merchant approval, rejection, deletion, edits and PND land in the audit trail,
 * each naming the staff member who performed it.
 */
class MerchantAuditTrailTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_100_003;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $this->withoutMiddleware();

        $this->user = new User([
            'first_name' => 'Tola',
            'last_name' => 'Auditor',
            'email' => 'tola-auditor+'.uniqid().'@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $this->user->password = bcrypt('secret');
        $this->user->save();
        $this->actingAs($this->user);

        $this->mock(BusinessAccountService::class)
            ->shouldReceive('validateChecklist')
            ->andReturn(['ok' => true, 'status' => 200, 'message' => 'Business checklist satisfied.']);
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function makeMerchant(string $status = 'submitted'): array
    {
        $borrowerId = DB::table('borrowers')->insertGetId([
            'first_name' => 'Ada',
            'last_name' => 'Merchant',
            'unique_number' => 'MRC-'.uniqid(),
            'company_id' => self::COMPANY_ID,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $businessId = DB::table('business_applications')->insertGetId([
            'borrower_id' => $borrowerId,
            'business_name' => 'Ada Stores',
            'business_address' => '1 Old Road',
            'status' => $status,
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('savings')->insert([
            'borrower_id' => $borrowerId,
            'business_id' => $businessId,
            'savings_product_id' => 0,
            'account_type' => 'business',
            'account_number' => '90'.random_int(10_000_000, 99_999_999),
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$borrowerId, $businessId];
    }

    private function auditEntry(string $action): ?object
    {
        return DB::table('audit_logs')->where('action', $action)->latest('id')->first();
    }

    private function assertPerformedByUser(object $log): void
    {
        $this->assertSame($this->user->id, (int) $log->user_id);
        $this->assertSame('Tola Auditor', json_decode($log->meta, true)['performed_by']['name']);
    }

    public function test_approval_is_logged_with_the_approver(): void
    {
        [, $businessId] = $this->makeMerchant();

        $this->post('/businesses/approve_business/'.base64_encode($businessId))->assertRedirect('/businesses');

        $log = $this->auditEntry('merchant_approved');
        $this->assertNotNull($log);
        $this->assertSame('merchants', $log->category);
        $this->assertSame(BusinessApplication::class, $log->subject_type);
        $this->assertSame($businessId, (int) $log->subject_id);
        $this->assertPerformedByUser($log);
    }

    public function test_rejection_is_logged_with_the_reason(): void
    {
        [, $businessId] = $this->makeMerchant();

        $this->post('/businesses/reject_business/'.base64_encode($businessId), ['reason' => 'CAC mismatch'])
            ->assertRedirect('/businesses');

        $log = $this->auditEntry('merchant_rejected');
        $this->assertNotNull($log);
        $this->assertSame('CAC mismatch', json_decode($log->meta, true)['reason']);
        $this->assertPerformedByUser($log);
    }

    public function test_deletion_is_refused_while_savings_are_tied_to_the_business(): void
    {
        [$borrowerId, $businessId] = $this->makeMerchant();

        $this->get('/businesses?business_action=delete&business_id='.base64_encode($businessId))
            ->assertRedirect('/businesses')
            ->assertSessionHas('error');

        $this->assertNull(BusinessApplication::withoutGlobalScopes()->find($businessId)->deleted_at);
        $this->assertNull(Borrower::withoutGlobalScopes()->find($borrowerId)->deleted_at);
        $this->assertNull($this->auditEntry('merchant_deleted'));
    }

    public function test_deleting_one_business_keeps_a_borrower_shared_with_another(): void
    {
        [$borrowerId, $businessId] = $this->makeMerchant();
        DB::table('savings')->where('business_id', $businessId)->delete();
        $otherId = DB::table('business_applications')->insertGetId([
            'borrower_id' => $borrowerId,
            'business_name' => 'Ada Second Shop',
            'status' => 'submitted',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/businesses?business_action=delete&business_id='.base64_encode($businessId))
            ->assertRedirect('/businesses')
            ->assertSessionHas('success');

        $this->assertNull(Borrower::withoutGlobalScopes()->find($borrowerId)->deleted_at);
        $this->assertNull(BusinessApplication::withoutGlobalScopes()->find($otherId)->deleted_at);
        $this->assertTrue((bool) json_decode($this->auditEntry('merchant_deleted')->meta, true)['borrower_retained']);
    }

    public function test_deletion_is_logged_with_a_redacted_snapshot(): void
    {
        [$borrowerId, $businessId] = $this->makeMerchant();
        DB::table('savings')->where('business_id', $businessId)->delete();
        Borrower::withoutGlobalScopes()->find($borrowerId)->forceFill(['bvn' => '22222222222'])->save();

        $this->get('/businesses?business_action=delete&business_id='.base64_encode($businessId))
            ->assertRedirect('/businesses');

        $log = $this->auditEntry('merchant_deleted');
        $this->assertNotNull($log);
        $this->assertSame('critical', $log->severity);
        $this->assertPerformedByUser($log);

        $snapshot = json_decode($log->meta, true)['deleted_data'];
        $this->assertSame('Ada Stores', $snapshot['business_application']['business_name']);
        $this->assertSame('[redacted]', $snapshot['borrower']['bvn']);
        $this->assertStringNotContainsString('22222222222', $log->meta);
    }

    public function test_pnd_is_logged_against_the_merchant(): void
    {
        [$borrowerId, $businessId] = $this->makeMerchant();

        $this->post('/borrowers/kyc-review/update-pnd-status', ['borrower_id' => $borrowerId, 'account_status' => 'pnd']);
        $this->post('/borrowers/kyc-review/update-pnd-status', ['borrower_id' => $borrowerId, 'account_status' => 'active']);

        $placed = $this->auditEntry('pnd_placed');
        $this->assertNotNull($placed);
        $this->assertSame('merchants', $placed->category);
        $this->assertSame($businessId, json_decode($placed->meta, true)['business_application_id']);
        $this->assertPerformedByUser($placed);

        $removed = $this->auditEntry('pnd_removed');
        $this->assertNotNull($removed);
        $this->assertEquals(['from' => 'pnd', 'to' => 'active'], array_intersect_key(json_decode($removed->meta, true), ['from' => 1, 'to' => 1]));
    }

    public function test_edit_is_logged_with_changed_fields(): void
    {
        [, $businessId] = $this->makeMerchant('approved');

        $this->post('/wizard/step3/'.base64_encode($businessId), [
            'nature_of_business' => 'Retail',
            'industry' => 'Commerce',
            'business_address' => '2 New Road',
            'years_in_business' => 3,
            'caution_fee_paid' => 'NO',
        ])->assertRedirect('/wizard/step4/'.base64_encode($businessId));

        $log = $this->auditEntry('merchant_updated');
        $this->assertNotNull($log);
        $this->assertSame('high', $log->severity);
        $this->assertPerformedByUser($log);

        $changes = json_decode($log->meta, true)['changes'];
        $this->assertEquals(['from' => '1 Old Road', 'to' => '2 New Road'], $changes['business_address']);
    }

    public function test_business_page_shows_who_performed_each_action(): void
    {
        [, $businessId] = $this->makeMerchant();
        $this->post('/businesses/approve_business/'.base64_encode($businessId));

        // withoutMiddleware() skips ShareErrorsFromSession, which the page relies on.
        view()->share('errors', new ViewErrorBag);

        $this->get('/businesses/'.base64_encode($businessId))
            ->assertOk()
            ->assertSee('Audit Trail')
            ->assertSee('Merchant Approved')
            ->assertSee('Tola Auditor');
    }
}

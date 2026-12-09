<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BusinessAccountService;
use App\Support\PermissionBlocks;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/**
 * Approving a business normally needs its document / KYC checklist satisfied. With the
 * businesses_approve_override permission, a reviewer can tick an override (reason mandatory)
 * to approve without that check. The account-number requirement is never skipped.
 */
class BusinessApprovalOverrideTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_100_007;

    private const SLUG = 'businesses_approve_override';

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $this->withoutMiddleware();

        // The checklist always fails: a required document is missing.
        $this->mock(BusinessAccountService::class)
            ->shouldReceive('validateChecklist')
            ->andReturn(['ok' => false, 'status' => 422, 'message' => 'Missing required document: cac_certificate']);
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function actAsStaff(bool $withOverride): void
    {
        $user = new User([
            'first_name' => 'Ops', 'last_name' => 'Reviewer',
            'email' => 'override-' . uniqid() . '@example.com', 'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->save();

        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Override Test Role ' . uniqid(), 'permissions' => '',
            'company_id' => self::COMPANY_ID, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('staffs')->insert([
            'user_id' => $user->id, 'role_id' => $roleId, 'email' => $user->email,
            'first_name' => 'Ops', 'last_name' => 'Staff', 'company_id' => self::COMPANY_ID,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($withOverride) {
            $permissionId = DB::table('permissions')->where('value', self::SLUG)->value('id');
            $this->assertNotNull($permissionId, 'Migration must have seeded ' . self::SLUG);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }

        $this->actingAs($user);
    }

    private function makeBusiness(bool $withAccount = true): int
    {
        $borrowerId = DB::table('borrowers')->insertGetId([
            'first_name' => 'Ada', 'last_name' => 'Merchant', 'unique_number' => 'OVR-' . uniqid(),
            'company_id' => self::COMPANY_ID, 'status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $businessId = DB::table('business_applications')->insertGetId([
            'borrower_id' => $borrowerId, 'business_name' => 'Ada Stores', 'status' => 'pending',
            'company_id' => self::COMPANY_ID, 'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($withAccount) {
            DB::table('savings')->insert([
                'borrower_id' => $borrowerId, 'business_id' => $businessId, 'savings_product_id' => 0,
                'account_type' => 'business', 'account_number' => '90' . random_int(10_000_000, 99_999_999),
                'company_id' => self::COMPANY_ID, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $businessId;
    }

    private function appStatus(int $businessId): string
    {
        return DB::table('business_applications')->where('id', $businessId)->value('status');
    }

    private function approve(int $businessId, array $data = [])
    {
        return $this->post('/businesses/approve_business/' . base64_encode($businessId), $data);
    }

    public function test_permission_is_seeded_and_in_operations_templates(): void
    {
        $this->assertDatabaseHas('permissions', ['value' => self::SLUG]);
        $this->assertContains(self::SLUG, PermissionBlocks::slugsFor('Operations Manager'));
        $this->assertContains(self::SLUG, PermissionBlocks::slugsFor('Operations Department'));
        $this->assertNotContains(self::SLUG, PermissionBlocks::slugsFor('Teller'));
    }

    public function test_without_the_override_an_incomplete_business_is_still_blocked(): void
    {
        $this->actAsStaff(true);
        $id = $this->makeBusiness();

        $this->approve($id)->assertSessionHas('error', 'Missing required document: cac_certificate');

        $this->assertSame('pending', $this->appStatus($id));
    }

    public function test_override_with_permission_and_reason_approves_and_audits_as_critical(): void
    {
        $this->actAsStaff(true);
        $id = $this->makeBusiness();

        $this->approve($id, ['override_checklist' => 1, 'override_reason' => 'Docs verified offline by ops'])
            ->assertRedirect('/businesses');

        $this->assertSame('approved', $this->appStatus($id));

        $log = DB::table('audit_logs')->where('action', 'merchant_approved')->where('subject_id', $id)->first();
        $this->assertNotNull($log);
        $this->assertSame('critical', $log->severity);
        $meta = json_decode($log->meta, true);
        $this->assertTrue($meta['override']);
        $this->assertSame('Docs verified offline by ops', $meta['override_reason']);
        $this->assertFalse($meta['checklist_ok']);
        $this->assertSame('Missing required document: cac_certificate', $meta['checklist_message']);
    }

    public function test_override_without_a_reason_is_rejected(): void
    {
        $this->actAsStaff(true);
        $id = $this->makeBusiness();

        $this->approve($id, ['override_checklist' => 1])->assertSessionHasErrors('override_reason');
        $this->approve($id, ['override_checklist' => 1, 'override_reason' => 'no'])->assertSessionHasErrors('override_reason');

        $this->assertSame('pending', $this->appStatus($id));
    }

    public function test_override_without_the_permission_is_refused(): void
    {
        $this->actAsStaff(false);
        $id = $this->makeBusiness();

        $this->approve($id, ['override_checklist' => 1, 'override_reason' => 'Trying anyway'])
            ->assertSessionHas('error');

        $this->assertSame('pending', $this->appStatus($id));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'merchant_approved', 'subject_id' => $id]);
    }

    public function test_override_never_skips_the_account_number_requirement(): void
    {
        $this->actAsStaff(true);
        $id = $this->makeBusiness(withAccount: false);

        $this->approve($id, ['override_checklist' => 1, 'override_reason' => 'Docs verified offline'])
            ->assertSessionHas('error');

        $this->assertSame('pending', $this->appStatus($id));
    }

    public function test_a_normal_approval_is_not_marked_as_an_override(): void
    {
        $this->actAsStaff(true);
        $this->mock(BusinessAccountService::class)
            ->shouldReceive('validateChecklist')
            ->andReturn(['ok' => true, 'status' => 200, 'message' => 'Business checklist satisfied.']);
        $id = $this->makeBusiness();

        $this->approve($id)->assertRedirect('/businesses');

        $log = DB::table('audit_logs')->where('action', 'merchant_approved')->where('subject_id', $id)->first();
        $this->assertSame('high', $log->severity);
        $this->assertArrayNotHasKey('override', json_decode($log->meta, true));
    }
}

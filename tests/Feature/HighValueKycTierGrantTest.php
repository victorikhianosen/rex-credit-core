<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * BorrowerController::update_tier — raising a customer into tiers 4–7 (which lift
 * rexmobileapp's amount-based fraud limits) needs borrowers_kyc_tier_high_value_grant
 * and a reason; every tier change is audit-logged.
 */
class HighValueKycTierGrantTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_600_001;

    private const SLUG = 'borrowers_kyc_tier_high_value_grant';

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $this->withoutMiddleware();
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function actAsStaff(bool $canGrantHighValue): void
    {
        $user = new User([
            'first_name' => 'Tier',
            'last_name' => 'Tester',
            'email' => 'tier-grant-tester+' . uniqid() . '@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->save();

        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Tier Test Role ' . uniqid(),
            'permissions' => '',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('staffs')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'email' => $user->email,
            'first_name' => 'Tier',
            'last_name' => 'Staff',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($canGrantHighValue) {
            $permissionId = DB::table('permissions')->where('value', self::SLUG)->value('id');
            $this->assertNotNull($permissionId, 'Migration must have seeded ' . self::SLUG);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }

        $this->actingAs($user);
    }

    private function makeBorrower(int $kycTier = 1): int
    {
        return DB::table('borrowers')->insertGetId([
            'first_name' => 'Tier',
            'last_name' => 'Borrower',
            'unique_number' => 'TIERUID' . uniqid(),
            'company_id' => self::COMPANY_ID,
            'kyc_tier' => $kycTier,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeSavings(int $borrowerId, string $accountType, string $accountTier): int
    {
        return DB::table('savings')->insertGetId([
            'borrower_id' => $borrowerId,
            'savings_product_id' => 1,
            'company_id' => self::COMPANY_ID,
            'account_type' => $accountType,
            'account_tier' => $accountTier,
            'account_number' => (string) random_int(1000000000, 1999999999),
            'available_balance' => 0,
            'ledger_balance' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function kycTier(int $borrowerId): int
    {
        return (int) DB::table('borrowers')->where('id', $borrowerId)->value('kyc_tier');
    }

    public function test_permission_is_seeded(): void
    {
        $this->assertDatabaseHas('permissions', ['value' => self::SLUG]);
    }

    public function test_staff_without_permission_cannot_grant_tier_4(): void
    {
        $this->actAsStaff(false);
        $borrowerId = $this->makeBorrower(3);

        $this->post('/borrowers/kyc-review/update-tier', [
            'borrower_id' => $borrowerId,
            'kyc_tier' => 4,
            'reason' => 'HNWI',
        ])->assertSessionHas('error');

        $this->assertSame(3, $this->kycTier($borrowerId));
    }

    public function test_staff_without_permission_can_still_set_tiers_1_to_3(): void
    {
        $this->actAsStaff(false);
        $borrowerId = $this->makeBorrower(1);

        $this->post('/borrowers/kyc-review/update-tier', [
            'borrower_id' => $borrowerId,
            'kyc_tier' => 3,
        ])->assertSessionHas('message');

        $this->assertSame(3, $this->kycTier($borrowerId));
        $this->assertDatabaseHas('audit_logs', ['action' => 'kyc_tier_changed', 'subject_id' => $borrowerId]);
    }

    public function test_staff_without_permission_can_lower_a_high_value_tier(): void
    {
        $this->actAsStaff(false);
        $borrowerId = $this->makeBorrower(6);

        $this->post('/borrowers/kyc-review/update-tier', [
            'borrower_id' => $borrowerId,
            'kyc_tier' => 4,
        ])->assertSessionHas('message');

        $this->assertSame(4, $this->kycTier($borrowerId));
    }

    public function test_grant_requires_a_reason_even_with_permission(): void
    {
        $this->actAsStaff(true);
        $borrowerId = $this->makeBorrower(3);

        $this->post('/borrowers/kyc-review/update-tier', [
            'borrower_id' => $borrowerId,
            'kyc_tier' => 5,
        ])->assertSessionHas('error');

        $this->assertSame(3, $this->kycTier($borrowerId));
    }

    public function test_permitted_grant_with_reason_succeeds_and_is_audited(): void
    {
        $this->actAsStaff(true);
        $borrowerId = $this->makeBorrower(3);

        $this->post('/borrowers/kyc-review/update-tier', [
            'borrower_id' => $borrowerId,
            'kyc_tier' => 5,
            'reason' => 'HNWI onboarding approved by compliance',
        ])->assertSessionHas('message');

        $this->assertSame(5, $this->kycTier($borrowerId));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'kyc_tier_high_value_granted',
            'subject_id' => $borrowerId,
            'severity' => 'critical',
        ]);
    }

    public function test_business_account_grant_is_gated_too(): void
    {
        $this->actAsStaff(false);
        $borrowerId = $this->makeBorrower(1);
        $savingsId = $this->makeSavings($borrowerId, 'business', '2');

        $this->post('/borrowers/kyc-review/update-tier', [
            'borrower_id' => $borrowerId,
            'savings_id' => $savingsId,
            'kyc_tier' => 4,
            'reason' => 'HNWI business',
        ])->assertSessionHas('error');

        $this->assertSame('2', DB::table('savings')->where('id', $savingsId)->value('account_tier'));
    }

    public function test_individual_account_edit_cannot_raise_personal_tier_past_the_gate(): void
    {
        // The account already sits at tier 5 but the borrower's own kyc_tier is 1;
        // re-saving 5 from the account page would lift kyc_tier to 5.
        $this->actAsStaff(false);
        $borrowerId = $this->makeBorrower(1);
        $savingsId = $this->makeSavings($borrowerId, 'individual', '5');

        $this->post('/borrowers/kyc-review/update-tier', [
            'borrower_id' => $borrowerId,
            'savings_id' => $savingsId,
            'kyc_tier' => 5,
            'reason' => 'resave',
        ])->assertSessionHas('error');

        $this->assertSame(1, $this->kycTier($borrowerId));
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regression test for the Edit/Delete/Close/Add Transaction/Regenerate/View
 * Statement controls on the savings account detail page
 * (view_savings_account.blade.php) being invisible to every role: the
 * controller has always gated them with $staff->hasPermission('edit_savings_
 * account') etc. directly in code, never via `permission:` route middleware
 * — the only thing PermissionCatalogService::reconcile() scans to
 * auto-populate the permissions table. So none of these 6 slugs existed as
 * a row at all, and hasPermission() can never match a slug with no row to
 * begin with, however a role is configured.
 *
 * This asserts the actual mechanism (Staff::hasPermission() against a role
 * that has/hasn't been granted the seeded permission) rather than rendering
 * the whole page, which pulls in loans/interest-accruals/borrower context
 * unrelated to this bug.
 */
class SavingsAccountPagePermissionsTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_500_001;

    private const SLUGS = [
        'edit_savings_account',
        'delete_savings_account',
        'close_savings_account',
        'add_savings_transaction',
        'regenerate_savings_account_number',
        'view_savings_statement',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function makeStaff(array $grantedSlugs): \App\Models\Staff
    {
        $user = new User([
            'first_name' => 'Savings',
            'last_name' => 'Tester',
            'email' => 'savings-perm-tester+' . uniqid() . '@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->save();

        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Test Role ' . uniqid(),
            'permissions' => '',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $staffId = DB::table('staffs')->insertGetId([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'email' => $user->email,
            'first_name' => 'Savings',
            'last_name' => 'Staff',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($grantedSlugs as $slug) {
            $permissionId = DB::table('permissions')->where('value', $slug)->value('id');
            $this->assertNotNull($permissionId, "Migration must have seeded '{$slug}'.");
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }

        return \App\Models\Staff::find($staffId);
    }

    public function test_all_six_slugs_are_seeded_permissions(): void
    {
        foreach (self::SLUGS as $slug) {
            $this->assertDatabaseHas('permissions', ['value' => $slug]);
        }
    }

    public function test_a_role_granted_the_permission_passes_hasPermission(): void
    {
        $staff = $this->makeStaff(self::SLUGS);

        foreach (self::SLUGS as $slug) {
            $this->assertTrue($staff->hasPermission($slug), "Expected hasPermission('{$slug}') to be true once granted.");
        }
    }

    public function test_a_role_without_the_permission_fails_hasPermission(): void
    {
        $staff = $this->makeStaff([]);

        foreach (self::SLUGS as $slug) {
            $this->assertFalse($staff->hasPermission($slug), "Expected hasPermission('{$slug}') to be false when not granted.");
        }
    }
}

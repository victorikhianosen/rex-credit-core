<?php

namespace Tests\Feature;

use App\Models\Staff;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Staff::hasPermission only answers from the staff member's OWN role. Its
 * value-or-name match used to be an ungrouped orWhere, which SQL reads as
 * "(this role AND value = X) OR name = X": any staff member passed a check
 * whenever any role anywhere held a permission named X.
 */
class StaffPermissionRoleScopeTest extends TestCase
{
    use DatabaseTransactions;

    private const COMPANY_ID = 9_600_002;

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

    private function staffWithRole(array $permissionIds = []): Staff
    {
        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Scope Test Role '.uniqid(),
            'permissions' => '',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($permissionIds as $permissionId) {
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }

        $staffId = DB::table('staffs')->insertGetId([
            'user_id' => random_int(900_000_000, 999_999_999), // hasPermission never reads the user
            'role_id' => $roleId,
            'email' => 'scope-test+'.uniqid().'@example.com',
            'first_name' => 'Scope',
            'last_name' => 'Tester',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Staff::withoutGlobalScopes()->findOrFail($staffId);
    }

    private function permission(string $name, string $value): int
    {
        return DB::table('permissions')->insertGetId([
            'name' => $name,
            'description' => "Scope test {$value}",
            'value' => $value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_a_permission_held_by_another_role_does_not_leak_through_its_name(): void
    {
        $suffix = uniqid();
        $permissionId = $this->permission("scope_name_{$suffix}", "scope_value_{$suffix}");

        $holder = $this->staffWithRole([$permissionId]);
        $outsider = $this->staffWithRole();

        $this->assertTrue($holder->hasPermission("scope_name_{$suffix}"));
        $this->assertFalse($outsider->hasPermission("scope_name_{$suffix}"), 'Matched a permission held only by another role');
    }

    public function test_value_and_name_both_still_match_the_staffs_own_role(): void
    {
        $suffix = uniqid();
        $permissionId = $this->permission("Scope Module {$suffix}", "scope_module_view_{$suffix}");
        $staff = $this->staffWithRole([$permissionId]);

        $this->assertTrue($staff->hasPermission("scope_module_view_{$suffix}"));
        $this->assertTrue($staff->hasPermission("Scope Module {$suffix}"));
        $this->assertTrue($staff->hasPermission($permissionId));
        $this->assertFalse($staff->hasPermission("scope_module_edit_{$suffix}"));
    }

    public function test_a_role_without_the_permission_is_refused_by_value(): void
    {
        $suffix = uniqid();
        $this->staffWithRole([$this->permission("Scope {$suffix}", "scope_value_{$suffix}")]);

        $this->assertFalse($this->staffWithRole()->hasPermission("scope_value_{$suffix}"));
    }
}

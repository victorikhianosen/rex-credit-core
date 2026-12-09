<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regression test for: creating a terminal with the "Status" field left blank
 * threw SQLSTATE[23000] "Column 'status' cannot be null". terminals.status has
 * a DB-level default of 'active', but Eloquent still sends the validated
 * array's explicit NULL for that key, which overrides the column default at
 * the SQL level — so it must be filled in server-side before create().
 */
class TerminalStoreTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_300_001;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        DB::table('permissions')->updateOrInsert(
            ['value' => 'borrowers_view_all'],
            ['name' => 'Borrowers', 'description' => 'borrowers_view_all', 'created_at' => now(), 'updated_at' => now()]
        );
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function actingAsStaffWithPermission(string $permissionValue): void
    {
        $user = new User([
            'first_name' => 'Terminal',
            'last_name' => 'Tester',
            'email' => 'terminal-tester+' . uniqid() . '@example.com',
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

        DB::table('staffs')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'email' => $user->email,
            'first_name' => 'Terminal',
            'last_name' => 'Staff',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permissionId = DB::table('permissions')->where('value', $permissionValue)->value('id');
        DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);

        $this->actingAs($user);
    }

    public function test_creating_a_terminal_with_blank_status_defaults_to_active(): void
    {
        $this->actingAsStaffWithPermission('borrowers_view_all');

        $serial = 'TEST-SERIAL-' . uniqid();

        $response = $this->post('/terminals', [
            'serial_no' => $serial,
            // status deliberately omitted — this is what crashed before the fix.
        ]);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect('/terminals');

        $status = DB::table('terminals')->where('serial_no', $serial)->value('status');
        $this->assertSame('active', $status);
    }

    public function test_creating_a_terminal_with_explicit_status_keeps_it(): void
    {
        $this->actingAsStaffWithPermission('borrowers_view_all');

        $serial = 'TEST-SERIAL-' . uniqid();

        $this->post('/terminals', [
            'serial_no' => $serial,
            'status' => 'inactive',
        ]);

        $status = DB::table('terminals')->where('serial_no', $serial)->value('status');
        $this->assertSame('inactive', $status);
    }
}

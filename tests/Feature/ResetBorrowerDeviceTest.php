<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PermissionBlocks;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/**
 * BorrowerController::resetDevice — clears borrowers.device_id so the next mobile login
 * goes through a device-change OTP. Gated by borrowers_reset_device, audit-logged.
 */
class ResetBorrowerDeviceTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_600_002;

    private const SLUG = 'borrowers_reset_device';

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

    private function actAsStaff(bool $allowed): void
    {
        $user = new User([
            'first_name' => 'Dev',
            'last_name' => 'Tester',
            'email' => 'device-reset-tester+' . uniqid() . '@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->save();

        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Device Test Role ' . uniqid(),
            'permissions' => '',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('staffs')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'email' => $user->email,
            'first_name' => 'Dev',
            'last_name' => 'Staff',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($allowed) {
            $permissionId = DB::table('permissions')->where('value', self::SLUG)->value('id');
            $this->assertNotNull($permissionId, 'Migration must have seeded ' . self::SLUG);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }

        $this->actingAs($user);
    }

    private function makeBorrower(?string $deviceId = 'CP2A.260805.005'): int
    {
        return DB::table('borrowers')->insertGetId([
            'first_name' => 'Dev',
            'last_name' => 'Borrower',
            'unique_number' => 'DEVUID' . uniqid(),
            'company_id' => self::COMPANY_ID,
            'device_id' => $deviceId,
            'device_platform' => 'Pixel 9 Pro XL-Android 17',
            'device_verified_at' => $deviceId ? now() : null,
            'session_version' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_permission_is_seeded(): void
    {
        $this->assertDatabaseHas('permissions', ['value' => self::SLUG]);
    }

    public function test_operations_starter_templates_include_the_permission(): void
    {
        $this->assertContains(self::SLUG, PermissionBlocks::slugsFor('Operations Department'));
        $this->assertContains(self::SLUG, PermissionBlocks::slugsFor('Operations Manager'));
        $this->assertNotContains(self::SLUG, PermissionBlocks::slugsFor('Teller'));
    }

    public function test_staff_without_permission_cannot_reset(): void
    {
        $this->actAsStaff(false);
        $borrowerId = $this->makeBorrower();

        $this->post('/borrowers/kyc-review/reset-device', ['borrower_id' => $borrowerId])
            ->assertSessionHas('error');

        $this->assertSame('CP2A.260805.005', DB::table('borrowers')->where('id', $borrowerId)->value('device_id'));
    }

    public function test_staff_with_permission_clears_device_and_audits_without_touching_session_version(): void
    {
        $this->actAsStaff(true);
        $borrowerId = $this->makeBorrower();

        $this->post('/borrowers/kyc-review/reset-device', ['borrower_id' => $borrowerId])
            ->assertSessionHas('message');

        $row = DB::table('borrowers')->where('id', $borrowerId)->first();
        $this->assertNull($row->device_id);
        $this->assertNull($row->device_verified_at);
        $this->assertSame(2, (int) $row->session_version);
        $this->assertDatabaseHas('audit_logs', ['action' => 'borrower_device_reset', 'subject_id' => $borrowerId]);
    }

    public function test_reset_on_borrower_with_no_device_is_a_noop_error(): void
    {
        $this->actAsStaff(true);
        $borrowerId = $this->makeBorrower(null);

        $this->post('/borrowers/kyc-review/reset-device', ['borrower_id' => $borrowerId])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('audit_logs', ['action' => 'borrower_device_reset', 'subject_id' => $borrowerId]);
    }
}

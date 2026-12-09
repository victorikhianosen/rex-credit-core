<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * /borrowers/add_borrower is either strictly a create (no borrower_id) or
 * strictly an edit (?borrower_id=...) — never a fallthrough from one to the
 * other. Covers:
 *  - a borrower_id that doesn't resolve redirects instead of creating;
 *  - editing never trips the duplicate email/phone/unique_number guard,
 *    even against a genuinely colliding value;
 *  - unique_number is frozen once set, regardless of what an edit posts;
 *  - borrowers_create and borrowers_edit are enforced separately — a
 *    create-only staffer can't edit and vice versa.
 */
class BorrowerAddEditModeTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_200_001;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // Self-contained: don't assume the test DB already has these seeded
        // (PermissionCatalogService::reconcile() normally does this on first
        // page load, but a fresh test DB may not have run it yet).
        foreach (['borrowers_create', 'borrowers_edit'] as $value) {
            DB::table('permissions')->updateOrInsert(
                ['value' => $value],
                ['name' => 'Borrowers', 'description' => $value, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    // -----------------------------------------------------------------------

    private function makeUser(): User
    {
        $user = new User([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'add-edit-tester+' . uniqid() . '@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->save();

        return $user;
    }

    /** Real staff/role/permission chain so PermissionMiddleware + the controller's own check both actually run. */
    private function makeStaffWithPermissions(User $user, array $permissionValues): void
    {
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
            'first_name' => 'Test',
            'last_name' => 'Staff',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($permissionValues as $value) {
            $permissionId = DB::table('permissions')->where('value', $value)->value('id');
            $this->assertNotNull($permissionId, "Fixture permission '{$value}' must already exist in the permissions table.");

            DB::table('role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ]);
        }
    }

    private function makeBorrower(string $unique, string $email): int
    {
        return DB::table('borrowers')->insertGetId([
            'first_name' => 'Existing',
            'last_name' => 'Borrower',
            'unique_number' => $unique,
            'email' => $email,
            'address' => '1 Test Street',
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // -----------------------------------------------------------------------

    public function test_nonexistent_borrower_id_redirects_instead_of_creating(): void
    {
        $user = $this->makeUser();
        $this->makeStaffWithPermissions($user, ['borrowers_create', 'borrowers_edit']);
        $this->actingAs($user);

        $countBefore = DB::table('borrowers')->count();

        $response = $this->get('/borrowers/add_borrower?borrower_id=999999999');

        $response->assertRedirect('/borrowers/view_borrowers_branch');
        $response->assertSessionHas('error', 'Borrower not found.');
        $this->assertSame($countBefore, DB::table('borrowers')->count());
    }

    public function test_edit_is_never_blocked_by_the_duplicate_existence_guard(): void
    {
        $user = $this->makeUser();
        $this->makeStaffWithPermissions($user, ['borrowers_create', 'borrowers_edit']);
        $this->actingAs($user);

        $otherId = $this->makeBorrower('DUP-001', 'taken@example.com');
        $editingId = $this->makeBorrower('DUP-002', 'editing@example.com');

        // Post an edit that reuses another borrower's email — must save, not
        // get blocked with "already exists".
        $response = $this->post("/borrowers/add_borrower?borrower_id={$editingId}", [
            'borrower_firstname' => 'Editing',
            'borrower_lastname' => 'Borrower',
            'borrower_address' => '2 Test Street',
            'borrower_email' => 'taken@example.com',
            'borrower_unique_number' => 'DUP-002',
        ]);

        $response->assertSessionDoesntHaveErrors();
        $response->assertSessionMissing('error');
        $this->assertSame('taken@example.com', DB::table('borrowers')->where('id', $editingId)->value('email'));
        // The other borrower's own row is untouched by this edit.
        $this->assertSame('taken@example.com', DB::table('borrowers')->where('id', $otherId)->value('email'));
    }

    public function test_unique_number_is_frozen_on_edit(): void
    {
        $user = $this->makeUser();
        $this->makeStaffWithPermissions($user, ['borrowers_create', 'borrowers_edit']);
        $this->actingAs($user);

        $borrowerId = $this->makeBorrower('FROZEN-001', 'frozen@example.com');

        $this->post("/borrowers/add_borrower?borrower_id={$borrowerId}", [
            'borrower_firstname' => 'Editing',
            'borrower_lastname' => 'Borrower',
            'borrower_address' => '3 Test Street',
            'borrower_email' => 'frozen@example.com',
            // Attempted tamper — must be ignored.
            'borrower_unique_number' => 'TAMPERED-999',
        ]);

        $this->assertSame('FROZEN-001', DB::table('borrowers')->where('id', $borrowerId)->value('unique_number'));
    }

    public function test_create_only_staff_cannot_edit(): void
    {
        $user = $this->makeUser();
        $this->makeStaffWithPermissions($user, ['borrowers_create']);
        $this->actingAs($user);

        $borrowerId = $this->makeBorrower('PERM-001', 'perm001@example.com');

        $response = $this->get("/borrowers/add_borrower?borrower_id={$borrowerId}");

        $response->assertStatus(403);
    }

    public function test_edit_only_staff_cannot_create(): void
    {
        $user = $this->makeUser();
        $this->makeStaffWithPermissions($user, ['borrowers_edit']);
        $this->actingAs($user);

        $response = $this->get('/borrowers/add_borrower');

        $response->assertStatus(403);
    }

    public function test_edit_only_staff_can_open_the_edit_form(): void
    {
        $user = $this->makeUser();
        $this->makeStaffWithPermissions($user, ['borrowers_edit']);
        $this->actingAs($user);

        $borrowerId = $this->makeBorrower('PERM-002', 'perm002@example.com');

        $response = $this->get("/borrowers/add_borrower?borrower_id={$borrowerId}");

        $response->assertOk();
    }

    public function test_create_only_staff_can_open_the_create_form(): void
    {
        $user = $this->makeUser();
        $this->makeStaffWithPermissions($user, ['borrowers_create']);
        $this->actingAs($user);

        $response = $this->get('/borrowers/add_borrower');

        $response->assertOk();
    }
}

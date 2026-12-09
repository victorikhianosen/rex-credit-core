<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Covers the "Business" tab's link/unlink actions on the borrower edit page:
 *  - linking to an unowned business sets business_applications.borrower_id;
 *  - linking to a business already owned by someone else is refused, not
 *    silently reassigned;
 *  - a borrower already owning a different business is blocked from owning
 *    a second one;
 *  - selected terminals get business_id backfilled;
 *  - a savings sub-account's business_id is repaired to match its parent
 *    savings row once that row is known to be the business account;
 *  - unlink only works when the borrower is the recorded owner.
 */
class BorrowerLinkBusinessTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_100_001;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $this->withoutMiddleware();

        $user = new User([
            'first_name' => 'Link',
            'last_name' => 'Tester',
            'email' => 'link-business-tester+' . uniqid() . '@example.com',
            'company_id' => self::COMPANY_ID,
        ]);
        $user->password = bcrypt('secret');
        $user->save();
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    // -----------------------------------------------------------------------

    private function makeBorrower(string $unique): int
    {
        return DB::table('borrowers')->insertGetId([
            'first_name' => 'Test',
            'last_name' => 'Borrower',
            'unique_number' => $unique,
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeBusiness(?int $borrowerId, string $name): int
    {
        return DB::table('business_applications')->insertGetId([
            'borrower_id' => $borrowerId,
            'business_name' => $name,
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeTerminal(int $borrowerId, ?int $businessId, string $serial): int
    {
        return DB::table('terminals')->insertGetId([
            'serial_no' => $serial,
            'borrower_id' => $borrowerId,
            'business_id' => $businessId,
            'company_id' => self::COMPANY_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeSavings(int $borrowerId, ?int $businessId): int
    {
        return DB::table('savings')->insertGetId([
            'borrower_id' => $borrowerId,
            'savings_product_id' => 1,
            'company_id' => self::COMPANY_ID,
            'business_id' => $businessId,
            'account_type' => $businessId ? 'business' : 'individual',
            'account_number' => (string) random_int(1000000000, 1999999999),
            'available_balance' => 0,
            'ledger_balance' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeSubAccount(int $borrowerId, int $parentSavingsId, ?int $businessId): int
    {
        return DB::table('savings_sub_accounts')->insertGetId([
            'company_id' => self::COMPANY_ID,
            'business_id' => $businessId,
            'parent_savings_id' => $parentSavingsId,
            'borrower_id' => $borrowerId,
            'account_number' => (string) random_int(2000000000, 2999999999),
            'account_name' => 'Sub account',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // -----------------------------------------------------------------------

    public function test_links_borrower_as_owner_of_an_unowned_business(): void
    {
        $borrowerId = $this->makeBorrower('LB-001');
        $businessId = $this->makeBusiness(null, 'Unowned Biz');

        $response = $this->post("/borrowers/{$borrowerId}/link-business", [
            'business_id' => $businessId,
        ]);

        $response->assertRedirect("/borrowers/add_borrower?borrower_id={$borrowerId}");
        $response->assertSessionHas('success');
        $this->assertSame($borrowerId, (int) DB::table('business_applications')->where('id', $businessId)->value('borrower_id'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'business_borrower_linked',
            'subject_id' => $businessId,
        ]);
    }

    public function test_refuses_to_relink_a_business_owned_by_a_different_borrower(): void
    {
        $ownerBorrowerId = $this->makeBorrower('LB-002');
        $otherBorrowerId = $this->makeBorrower('LB-003');
        $businessId = $this->makeBusiness($ownerBorrowerId, 'Already Owned Biz');

        $response = $this->post("/borrowers/{$otherBorrowerId}/link-business", [
            'business_id' => $businessId,
        ]);

        $response->assertSessionHasErrors('business_id');
        $this->assertSame($ownerBorrowerId, (int) DB::table('business_applications')->where('id', $businessId)->value('borrower_id'));
    }

    public function test_refuses_to_let_a_borrower_own_a_second_business(): void
    {
        $borrowerId = $this->makeBorrower('LB-004');
        $this->makeBusiness($borrowerId, 'First Biz');
        $secondBusinessId = $this->makeBusiness(null, 'Second Biz');

        $response = $this->post("/borrowers/{$borrowerId}/link-business", [
            'business_id' => $secondBusinessId,
        ]);

        $response->assertSessionHasErrors('business_id');
        $this->assertNull(DB::table('business_applications')->where('id', $secondBusinessId)->value('borrower_id'));
    }

    public function test_link_is_a_noop_when_already_linked(): void
    {
        $borrowerId = $this->makeBorrower('LB-005');
        $businessId = $this->makeBusiness($borrowerId, 'My Biz');

        $response = $this->post("/borrowers/{$borrowerId}/link-business", [
            'business_id' => $businessId,
        ]);

        $response->assertSessionHas('success');
        $this->assertSame($borrowerId, (int) DB::table('business_applications')->where('id', $businessId)->value('borrower_id'));
    }

    public function test_attaches_selected_terminals_and_backfills_sub_account_business_id(): void
    {
        $borrowerId = $this->makeBorrower('LB-006');
        $businessId = $this->makeBusiness(null, 'Terminal Biz');
        $terminalId = $this->makeTerminal($borrowerId, null, 'SERIAL-006');

        // Parent savings row already marked as this business's account (e.g. via
        // the Business > Savings page); its sub-account has drifted business_id.
        $parentSavingsId = $this->makeSavings($borrowerId, $businessId);
        $subAccountId = $this->makeSubAccount($borrowerId, $parentSavingsId, null);

        $response = $this->post("/borrowers/{$borrowerId}/link-business", [
            'business_id' => $businessId,
            'terminal_ids' => [$terminalId],
        ]);

        $response->assertSessionHas('success');
        $this->assertSame($businessId, (int) DB::table('terminals')->where('id', $terminalId)->value('business_id'));
        $this->assertSame($businessId, (int) DB::table('savings_sub_accounts')->where('id', $subAccountId)->value('business_id'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'business_terminal_attached',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'business_sub_account_business_id_repaired',
        ]);
    }

    public function test_does_not_steal_a_terminal_already_linked_to_another_business(): void
    {
        $borrowerId = $this->makeBorrower('LB-007');
        $businessId = $this->makeBusiness($borrowerId, 'Biz A');
        $otherBusinessId = $this->makeBusiness(null, 'Biz B');
        $terminalId = $this->makeTerminal($borrowerId, $otherBusinessId, 'SERIAL-007');

        $this->post("/borrowers/{$borrowerId}/link-business", [
            'business_id' => $businessId,
            'terminal_ids' => [$terminalId],
        ]);

        $this->assertSame($otherBusinessId, (int) DB::table('terminals')->where('id', $terminalId)->value('business_id'));
    }

    public function test_unlink_only_works_when_borrower_is_the_recorded_owner(): void
    {
        $borrowerId = $this->makeBorrower('LB-008');
        $businessId = $this->makeBusiness($borrowerId, 'Unlink Biz');

        $otherBorrowerId = $this->makeBorrower('LB-009');
        $response = $this->post("/borrowers/{$otherBorrowerId}/unlink-business", [
            'business_id' => $businessId,
        ]);
        $response->assertSessionHasErrors('business_id');
        $this->assertSame($borrowerId, (int) DB::table('business_applications')->where('id', $businessId)->value('borrower_id'));

        $response = $this->post("/borrowers/{$borrowerId}/unlink-business", [
            'business_id' => $businessId,
        ]);
        $response->assertSessionHas('success');
        $this->assertNull(DB::table('business_applications')->where('id', $businessId)->value('borrower_id'));
    }
}

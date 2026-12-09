<?php

namespace Tests\Feature\GlIntegrity;

use App\Models\Savings;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;

/**
 * The model-level guards that stop balances and GL postings from being
 * orphaned: an account opens at zero, and an account that still holds money
 * (on the account or on its control GL) cannot be deleted — directly or by
 * deleting its borrower.
 */
#[Group('money')]
class SavingsBalanceGuardsTest extends GlIntegrityTestCase
{
    private function newAccountAttributes(array $overrides = []): array
    {
        return array_merge([
            'company_id' => $this->tenant->companyId,
            'branch_id' => $this->tenant->branchId,
            'borrower_id' => $this->tenant->borrower(),
            'savings_product_id' => $this->tenant->products['Rex Channels'],
            'account_number' => (string) random_int(2_000_000_000, 2_999_999_999),
            'account_name' => 'Guard Test',
            'account_type' => 'individual',
            'available_balance' => 0,
            'ledger_balance' => 0,
            'status' => 'active',
        ], $overrides);
    }

    public function test_an_account_cannot_be_opened_with_a_balance(): void
    {
        $this->expectExceptionMessage('must be opened with a zero balance');

        Savings::create($this->newAccountAttributes(['available_balance' => 1000000, 'ledger_balance' => 1000000]));
    }

    public function test_an_account_opens_at_zero_and_is_funded_through_the_ledger(): void
    {
        $savings = Savings::create($this->newAccountAttributes());
        $this->ledgerPost($this->tenant, $savings->borrower_id, $savings->id, 'credit', 500);

        $this->assertEquals(500, (float) $savings->fresh()->ledger_balance);
        $this->assertRunPassed($this->runChecks());
    }

    public function test_the_explicit_override_still_allows_a_seeded_balance(): void
    {
        $savings = Savings::withoutBalanceGuard(fn () => Savings::create($this->newAccountAttributes(['available_balance' => 10, 'ledger_balance' => 10])));

        $this->assertEquals(10, (float) $savings->ledger_balance);
    }

    public function test_an_account_holding_a_balance_cannot_be_deleted(): void
    {
        $savings = Savings::find($this->fundedSavings(1250));

        $this->expectExceptionMessage('its ledger_balance is 1,250.00');
        $savings->delete();
    }

    public function test_an_empty_account_with_money_left_on_its_control_gl_cannot_be_deleted(): void
    {
        $savingsId = $this->fundedSavings(800);
        // Zeroed without a posting: the GL still holds the 800 under this account.
        DB::table('savings')->where('id', $savingsId)->update(['available_balance' => 0, 'ledger_balance' => 0]);

        $this->expectExceptionMessage('still hold 800.00 on its control GL');
        Savings::find($savingsId)->delete();
    }

    public function test_an_account_emptied_through_the_ledger_can_be_deleted(): void
    {
        $savingsId = $this->fundedSavings(300);
        $savings = Savings::find($savingsId);
        $this->ledgerPost($this->tenant, $savings->borrower_id, $savingsId, 'debit', 300);

        $this->assertTrue(Savings::find($savingsId)->delete());
        $this->assertSoftDeleted('savings', ['id' => $savingsId]);
        $this->assertRunPassed($this->runChecks());
    }

    public function test_deleting_a_borrower_with_money_deletes_nothing(): void
    {
        $emptyId = $this->tenant->savings($borrowerId = $this->tenant->borrower());
        $fundedId = $this->tenant->savings($borrowerId);
        $this->ledgerPost($this->tenant, $borrowerId, $fundedId, 'credit', 2500);

        $this->get('/borrowers/delete_borrower?borrower_id='.$borrowerId)
            ->assertRedirect()
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'Cannot delete the borrower'));

        $this->assertNull(DB::table('borrowers')->where('id', $borrowerId)->value('deleted_at'));
        $this->assertNull(DB::table('savings')->where('id', $emptyId)->value('deleted_at'));
        $this->assertNull(DB::table('savings')->where('id', $fundedId)->value('deleted_at'));
        $this->assertSame(1, DB::table('savings_transactions')->where('savings_id', $fundedId)->whereNull('deleted_at')->count());
        $this->assertRunPassed($this->runChecks());

        // The trail names the borrower and says the attempt was refused
        $log = DB::table('audit_logs')->where('url', 'like', '%delete_borrower%')->where('action', '!=', 'page_visit')->sole();
        $this->assertStringContainsString("borrower_id={$borrowerId}", $log->message);
        $this->assertStringContainsString('Failed: Cannot delete the borrower', $log->message);
        $this->assertSame('failed', json_decode($log->meta, true)['outcome']);
    }

    public function test_deleting_a_borrower_whose_accounts_are_empty_still_works(): void
    {
        $savingsId = $this->tenant->savings($borrowerId = $this->tenant->borrower());

        $this->get('/borrowers/delete_borrower?borrower_id='.$borrowerId)
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted('savings', ['id' => $savingsId]);

        // One descriptive entry naming who was deleted, not a second generic one
        $log = DB::table('audit_logs')->where('url', 'like', '%delete_borrower%')->where('action', '!=', 'page_visit')->sole();
        $this->assertSame((string) $borrowerId, (string) $log->subject_id);
        $this->assertStringStartsWith("Deleted borrower #{$borrowerId} ", $log->message);
        $this->assertSame($borrowerId, json_decode($log->meta, true)['deleted_data']['borrower']['id']);
    }
}

<?php

namespace Tests\Feature;

use App\Exceptions\MultipleSavingsAccountsException;
use App\Exceptions\NoSavingsAccountException;
use App\Exceptions\SavingsAccountNotFoundException;
use App\Services\SavingsAccountResolver;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SavingsAccountResolverTest extends TestCase
{
    use RefreshesTestDatabase;

    // Deliberately large IDs to avoid collisions with real data in the test DB.
    private const BORROWER_A = 9_000_001;
    private const BORROWER_B = 9_000_002;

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

    // -----------------------------------------------------------------------

    private function insertSavings(int $borrowerId, string $accountNumber, string $status = 'active'): void
    {
        DB::table('savings')->insert([
            'borrower_id'       => $borrowerId,
            'savings_product_id'=> 1,
            'company_id'        => 1,
            'branch_id'         => 1,
            'account_number'    => $accountNumber,
            'available_balance' => 0,
            'ledger_balance'    => 0,
            'status'            => $status,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);
    }

    private function resolver(): SavingsAccountResolver
    {
        return app(SavingsAccountResolver::class);
    }

    // -----------------------------------------------------------------------
    // auto-select
    // -----------------------------------------------------------------------

    public function test_auto_selects_single_account_when_no_account_number_given(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-AUTO-001');

        $account = $this->resolver()->resolve(self::BORROWER_A);

        $this->assertSame('SAV-AUTO-001', $account->account_number);
    }

    public function test_single_account_is_returned_regardless_of_account_number_param(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-AUTO-001');

        // Even if a caller passes the correct account_number, it should still work.
        $account = $this->resolver()->resolve(self::BORROWER_A, 'SAV-AUTO-001');

        $this->assertSame('SAV-AUTO-001', $account->account_number);
    }

    // -----------------------------------------------------------------------
    // no accounts
    // -----------------------------------------------------------------------

    public function test_throws_when_borrower_has_no_active_savings_account(): void
    {
        $this->expectException(NoSavingsAccountException::class);

        $this->resolver()->resolve(self::BORROWER_A);
    }

    public function test_ignores_inactive_accounts_and_throws_no_account_exception(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-INACTIVE', 'inactive');

        $this->expectException(NoSavingsAccountException::class);

        $this->resolver()->resolve(self::BORROWER_A);
    }

    // -----------------------------------------------------------------------
    // multiple accounts — no account_number provided
    // -----------------------------------------------------------------------

    public function test_throws_multiple_exception_when_borrower_has_two_accounts_and_no_account_number(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-M001');
        $this->insertSavings(self::BORROWER_A, 'SAV-M002');

        $this->expectException(MultipleSavingsAccountsException::class);

        $this->resolver()->resolve(self::BORROWER_A);
    }

    public function test_multiple_exception_exposes_accounts_collection(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-M001');
        $this->insertSavings(self::BORROWER_A, 'SAV-M002');
        $this->insertSavings(self::BORROWER_A, 'SAV-M003');

        try {
            $this->resolver()->resolve(self::BORROWER_A);
            $this->fail('Expected MultipleSavingsAccountsException was not thrown.');
        } catch (MultipleSavingsAccountsException $e) {
            $this->assertCount(3, $e->accounts);
        }
    }

    // -----------------------------------------------------------------------
    // multiple accounts — correct account_number provided
    // -----------------------------------------------------------------------

    public function test_picks_correct_account_when_multiple_and_account_number_given(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-M001');
        $this->insertSavings(self::BORROWER_A, 'SAV-M002');

        $account = $this->resolver()->resolve(self::BORROWER_A, 'SAV-M002');

        $this->assertSame('SAV-M002', $account->account_number);
    }

    // -----------------------------------------------------------------------
    // wrong account_number
    // -----------------------------------------------------------------------

    public function test_throws_not_found_when_account_number_belongs_to_different_borrower(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-A001');
        $this->insertSavings(self::BORROWER_B, 'SAV-B001');

        // Borrower A cannot access Borrower B's account.
        $this->expectException(SavingsAccountNotFoundException::class);

        $this->resolver()->resolve(self::BORROWER_A, 'SAV-B001');
    }

    public function test_throws_not_found_when_account_number_does_not_exist(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-A001');
        $this->insertSavings(self::BORROWER_A, 'SAV-A002');

        $this->expectException(SavingsAccountNotFoundException::class);

        $this->resolver()->resolve(self::BORROWER_A, 'SAV-WRONG');
    }

    public function test_throws_not_found_when_account_number_exists_but_is_inactive(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-A001', 'active');
        $this->insertSavings(self::BORROWER_A, 'SAV-CLOSED', 'inactive');

        $this->expectException(SavingsAccountNotFoundException::class);

        $this->resolver()->resolve(self::BORROWER_A, 'SAV-CLOSED');
    }

    // -----------------------------------------------------------------------
    // isolations between borrowers
    // -----------------------------------------------------------------------

    public function test_does_not_mix_accounts_across_borrowers(): void
    {
        $this->insertSavings(self::BORROWER_A, 'SAV-A001');
        $this->insertSavings(self::BORROWER_B, 'SAV-B001');

        // Each borrower has one account — auto-select should work for each.
        $a = $this->resolver()->resolve(self::BORROWER_A);
        $b = $this->resolver()->resolve(self::BORROWER_B);

        $this->assertSame('SAV-A001', $a->account_number);
        $this->assertSame('SAV-B001', $b->account_number);
    }
}

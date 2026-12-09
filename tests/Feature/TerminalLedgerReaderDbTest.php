<?php

namespace Tests\Feature;

use App\Models\SavingsSubAccount;
use App\Models\Terminal;
use App\Services\SavingsSubAccounts\TerminalLedgerReader;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regression test for a production crash: SQLSTATE[42S22] "Unknown column
 * 'sub_account_number'" — TerminalLedgerReader (and the SavingsTransaction
 * model) assumed serial_no / terminal_id / sub_account_number already existed
 * on savings_transactions (added by rexmobileapp's own migrations,
 * 2026_09_10_000001 / _000002), but rexcore never carried a copy of that
 * migration, so a rexcore-only migrate run never created them.
 *
 * tests/Unit/TerminalLedgerReaderTest covers query *shape* only (->toSql(),
 * no DB) — it could never have caught a genuinely missing column. This one
 * actually executes the query.
 */
class TerminalLedgerReaderDbTest extends TestCase
{
    use RefreshesTestDatabase;

    private const COMPANY_ID = 9_400_001;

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

    private function insertTransaction(array $overrides = []): void
    {
        DB::table('savings_transactions')->insert(array_merge([
            'company_id' => self::COMPANY_ID,
            'borrower_id' => 1,
            'savings_id' => 1,
            'transaction_type' => 'credit',
            'transaction_amount' => 500,
            'credit' => 500,
            'debit' => 0,
            'transaction_date' => now()->toDateString(),
            'transaction_time' => now()->toTimeString(),
            'transaction_description' => 'POS credit',
            'reference' => 'REF-' . uniqid(),
            'status_id' => 'successful',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_sub_account_total_executes_against_the_real_column(): void
    {
        // Unique per run — the table isn't otherwise scoped in this test, so a
        // fixed literal could collide with leftover data from elsewhere.
        $subAccountNumber = '99' . random_int(10000000, 99999999);
        $otherSubAccountNumber = '99' . random_int(10000000, 99999999);

        $this->insertTransaction(['sub_account_number' => $subAccountNumber]);
        $this->insertTransaction(['sub_account_number' => $subAccountNumber, 'credit' => 250]);
        // A different sub-account, must not be included.
        $this->insertTransaction(['sub_account_number' => $otherSubAccountNumber, 'credit' => 999]);

        $account = new SavingsSubAccount(['account_number' => $subAccountNumber]);
        $account->company_id = self::COMPANY_ID;

        $total = app(TerminalLedgerReader::class)->subAccountTotal($account);

        $this->assertSame(750.0, $total);
    }

    public function test_transactions_query_filters_by_terminal_id_and_serial_no(): void
    {
        $terminal = new Terminal(['serial_no' => 'SERIAL-' . uniqid()]);
        $terminal->id = random_int(900000000, 999999999);
        $terminal->company_id = self::COMPANY_ID;

        $this->insertTransaction(['terminal_id' => $terminal->id, 'credit' => 100]);
        $this->insertTransaction(['serial_no' => $terminal->serial_no, 'credit' => 200]);
        $this->insertTransaction(['credit' => 300]); // untagged, must not match

        $sum = app(TerminalLedgerReader::class)
            ->transactionsQuery($terminal, collect())
            ->sum('credit');

        $this->assertSame(300.0, (float) $sum);
    }
}

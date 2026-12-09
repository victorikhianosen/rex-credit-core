<?php

namespace Tests\Unit;

use App\Models\Terminal;
use App\Services\SavingsSubAccounts\TerminalLedgerReader;
use Tests\TestCase;

/**
 * Single-ledger model: a terminal's transactions are savings_transactions rows
 * tagged with terminal_id / serial_no / sub_account_number. These assert the
 * query shape without touching the DB (sub-account numbers passed in explicitly).
 */
class TerminalLedgerReaderTest extends TestCase
{
    private function reader(): TerminalLedgerReader
    {
        return new TerminalLedgerReader();
    }

    public function test_scopes_to_the_selected_terminal_tags(): void
    {
        $terminal = new Terminal(['serial_no' => 'P332600097817']);
        $terminal->id = 42;

        $sql = $this->reader()
            ->transactionsQuery($terminal, collect(), ['9973000801'])
            ->toSql();

        $this->assertStringContainsString('terminal_id', $sql);
        $this->assertStringContainsString('serial_no', $sql);
        $this->assertStringContainsString('sub_account_number', $sql);
        $this->assertStringContainsString('status_id', $sql); // != pending
    }

    public function test_bindings_carry_the_terminal_identifiers(): void
    {
        $terminal = new Terminal(['serial_no' => 'P332600097817']);
        $terminal->id = 42;

        $bindings = $this->reader()
            ->transactionsQuery($terminal, collect(), ['9973000801'])
            ->getBindings();

        $this->assertContains(42, $bindings);
        $this->assertContains('P332600097817', $bindings);
        $this->assertContains('9973000801', $bindings);
    }

    public function test_no_terminals_in_scope_matches_nothing(): void
    {
        $sql = $this->reader()
            ->transactionsQuery(null, collect(), [])
            ->toSql();

        $this->assertStringContainsString('1 = 0', $sql);
    }

    public function test_all_terminals_mode_uses_every_company_terminals_tags(): void
    {
        $t1 = new Terminal(['serial_no' => 'AAA']); $t1->id = 1;
        $t2 = new Terminal(['serial_no' => 'BBB']); $t2->id = 2;

        $bindings = $this->reader()
            ->transactionsQuery(null, collect([$t1, $t2]), ['9973000801', '9973000802'])
            ->getBindings();

        $this->assertContains(1, $bindings);
        $this->assertContains(2, $bindings);
        $this->assertContains('AAA', $bindings);
        $this->assertContains('BBB', $bindings);
    }
}

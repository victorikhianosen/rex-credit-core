<?php

namespace Tests\Unit;

use App\Models\SavingsSubAccount;
use App\Models\Terminal;
use App\Services\SavingsSubAccounts\SavingsSubAccountAdminService;
use RuntimeException;
use Tests\TestCase;

/**
 * A savings sub-account is permanently bound to the business it was created
 * under. assignToTerminal() must refuse to move it onto a terminal that
 * belongs to a different business — that would silently mirror the terminal's
 * credits onto an unrelated merchant's savings account. The guard runs before
 * any DB work, so this needs no database.
 */
class SavingsSubAccountAssignGuardTest extends TestCase
{
    private function service(): SavingsSubAccountAdminService
    {
        return app(SavingsSubAccountAdminService::class);
    }

    public function test_rejects_assignment_to_a_terminal_of_a_different_business(): void
    {
        $account = new SavingsSubAccount(['business_id' => 100]);
        $terminal = new Terminal(['business_id' => 200]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('TERMINAL_BUSINESS_MISMATCH');

        $this->service()->assignToTerminal($account, $terminal);
    }

    public function test_guard_is_skipped_when_the_terminal_has_no_business(): void
    {
        $account = new SavingsSubAccount(['business_id' => 100]);
        $terminal = new Terminal(['business_id' => null]);

        // No mismatch exception — it falls through to the DB transaction, which
        // is out of scope here. We only assert the guard itself did not fire.
        try {
            $this->service()->assignToTerminal($account, $terminal);
        } catch (RuntimeException $e) {
            $this->assertNotSame('TERMINAL_BUSINESS_MISMATCH', $e->getMessage());

            return;
        } catch (\Throwable $e) {
            // A DB-layer error is acceptable here — it proves the business
            // guard let the call through.
            $this->assertTrue(true);

            return;
        }

        $this->assertTrue(true);
    }
}

<?php

namespace Tests\Feature\Regression;

use App\Services\SavingsLedgerService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Smoke test for the regression foundation (Tenant fixture + ledger
 * invariants) and the first pin on SavingsLedgerService::postBatch: a deposit
 * and a withdrawal must move the balance, write one statement row each, post a
 * balanced journal pair against the product's control GL, and be audited.
 */
#[Group('money')]
class SavingsLedgerPostingTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create();
        $this->actingAs($this->tenant->user);
    }

    private function event(int $borrowerId, int $savingsId, string $direction, float $amount, string $reference): array
    {
        return [
            'company_id' => $this->tenant->companyId,
            'branch_id' => $this->tenant->branchId,
            'borrower_id' => $borrowerId,
            'savings_id' => $savingsId,
            'direction' => $direction,
            'amount' => $amount,
            'second_leg_coa_id' => $this->tenant->gl['10100001'],
            'transaction_date' => $this->tenant->businessDate,
            'transaction_time' => '10:00:00',
            'description' => ucfirst($direction).' test',
            'narration' => ucfirst($direction).' test '.$reference,
            'reference' => $reference,
            'status' => 'approved',
            'link_id' => $savingsId,
            'link_type' => 'savings',
            'apply_holds' => false,
            'skip_overdraft' => true,
        ];
    }

    public function test_deposit_then_withdrawal_keeps_balance_statement_and_gl_in_step(): void
    {
        $borrowerId = $this->tenant->borrower();
        $savingsId = $this->tenant->savings($borrowerId);
        $ledger = app(SavingsLedgerService::class);

        $ledger->postBatch([$this->event($borrowerId, $savingsId, 'credit', 5000, 'REG-CR-1')], ['batch_ref' => 'REG-B1']);
        $ledger->postBatch([$this->event($borrowerId, $savingsId, 'debit', 1250.50, 'REG-DR-1')], ['batch_ref' => 'REG-B2']);

        $savings = DB::table('savings')->where('id', $savingsId)->first();
        $this->assertEquals(3749.50, (float) $savings->available_balance);
        $this->assertEquals(3749.50, (float) $savings->ledger_balance);

        $this->assertSame(2, DB::table('savings_transactions')->where('savings_id', $savingsId)->count());

        // Journals are grouped per event under the event's own reference, not the
        // context batch_ref.
        $this->assertBatchBalanced('REG-CR-1');
        $this->assertBatchBalanced('REG-DR-1');
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertControlGlMatchesBalances($this->tenant, 'Rex Channels');
        $this->assertSavingsReconciles($savingsId);
        $this->assertAudited('transaction', 'savings', $savingsId);
    }
}

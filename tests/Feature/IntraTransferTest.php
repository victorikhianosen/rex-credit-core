<?php

namespace Tests\Feature;

use App\Models\Savings;
use App\Services\IntraTransferService;
use App\Services\SavingsLedgerService;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

class IntraTransferTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private Tenant $tenant;
    private IntraTransferService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant  = Tenant::create();
        $this->service = app(IntraTransferService::class);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function fund(int $savingsId, float $amount): void
    {
        $savings = Savings::withoutGlobalScopes()->findOrFail($savingsId);
        app(SavingsLedgerService::class)->postBatch([[
            'savings_id'        => $savingsId,
            'direction'         => 'credit',
            'amount'            => $amount,
            'second_leg_coa_id' => $this->tenant->gl['10100001'],
            'reference'         => 'FUND-' . $savingsId . '-' . time() . rand(100, 999),
            'description'       => 'Test funding',
            'status_id'         => 'successful',
        ]], ['batch_ref' => 'FUND-' . $savingsId, 'now' => now()->toDateTimeString()]);
    }

    private function ref(): string
    {
        return 'REX-TEST-' . now()->format('YmdHis') . '-' . rand(1000, 9999);
    }

    private function savings(int $borrowerId, float $balance = 0): Savings
    {
        $id = $this->tenant->savings($borrowerId, balance: 0);
        if ($balance > 0) {
            $this->fund($id, $balance);
        }
        return Savings::withoutGlobalScopes()->findOrFail($id);
    }

    // ── Tests ─────────────────────────────────────────────────────────────────

    public function test_successful_transfer_debits_sender_and_credits_beneficiary(): void
    {
        $senderBid = $this->tenant->borrower(['account_name' => 'Alice']);
        $beneBid   = $this->tenant->borrower(['account_name' => 'Bob']);
        $sender    = $this->savings($senderBid, balance: 10_000);
        $bene      = $this->savings($beneBid);

        $ref = $this->ref();
        $this->service->transfer($sender, $bene, 3000, $ref);

        $sender->refresh();
        $bene->refresh();

        $this->assertSame(7000.0, (float) $sender->ledger_balance);
        $this->assertSame(7000.0, (float) $sender->available_balance);
        $this->assertSame(3000.0, (float) $bene->ledger_balance);
        $this->assertSame(3000.0, (float) $bene->available_balance);
    }

    public function test_gl_entries_are_balanced(): void
    {
        $senderBid = $this->tenant->borrower();
        $beneBid   = $this->tenant->borrower();
        $sender    = $this->savings($senderBid, balance: 5000);
        $bene      = $this->savings($beneBid);

        $ref = $this->ref();
        $this->service->transfer($sender, $bene, 2000, $ref);

        $this->assertBatchBalanced('INTRA-' . $ref);
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_both_savings_transactions_are_created(): void
    {
        $senderBid = $this->tenant->borrower();
        $beneBid   = $this->tenant->borrower();
        $sender    = $this->savings($senderBid, balance: 5000);
        $bene      = $this->savings($beneBid);

        $ref = $this->ref();
        $this->service->transfer($sender, $bene, 1000, $ref);

        // Sender debit row
        $this->assertDatabaseHas('savings_transactions', [
            'savings_id'  => $sender->id,
            'reference'   => $ref,
            'status_id'   => 'successful',
        ]);

        // Beneficiary credit row
        $this->assertDatabaseHas('savings_transactions', [
            'savings_id' => $bene->id,
            'reference'  => 'B-' . $ref,
            'status_id'  => 'successful',
        ]);
    }

    public function test_insufficient_balance_throws_and_leaves_balances_unchanged(): void
    {
        $senderBid = $this->tenant->borrower();
        $beneBid   = $this->tenant->borrower();
        $sender    = $this->savings($senderBid, balance: 500);
        $bene      = $this->savings($beneBid);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/insufficient/i');

        $this->service->transfer($sender, $bene, 1000, $this->ref());

        $sender->refresh();
        $bene->refresh();
        $this->assertSame(500.0, (float) $sender->available_balance);
        $this->assertSame(0.0,   (float) $bene->available_balance);
    }

    public function test_self_transfer_is_rejected(): void
    {
        $bid    = $this->tenant->borrower();
        $sender = $this->savings($bid, balance: 1000);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/same account/i');

        $this->service->transfer($sender, $sender, 500, $this->ref());
    }

    public function test_inactive_sender_is_rejected(): void
    {
        $senderBid = $this->tenant->borrower();
        $beneBid   = $this->tenant->borrower();
        $sender    = $this->savings($senderBid, balance: 1000);
        $bene      = $this->savings($beneBid);

        DB::table('savings')->where('id', $sender->id)->update(['status' => 'frozen']);
        $sender->refresh();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/not active/i');

        $this->service->transfer($sender, $bene, 500, $this->ref());
    }

    public function test_inactive_beneficiary_is_rejected(): void
    {
        $senderBid = $this->tenant->borrower();
        $beneBid   = $this->tenant->borrower();
        $sender    = $this->savings($senderBid, balance: 1000);
        $bene      = $this->savings($beneBid);

        DB::table('savings')->where('id', $bene->id)->update(['status' => 'frozen']);
        $bene->refresh();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/not active/i');

        $this->service->transfer($sender, $bene, 500, $this->ref());
    }

    public function test_duplicate_reference_is_idempotent(): void
    {
        $senderBid = $this->tenant->borrower();
        $beneBid   = $this->tenant->borrower();
        $sender    = $this->savings($senderBid, balance: 5000);
        $bene      = $this->savings($beneBid);

        $ref = $this->ref();

        // First call
        $this->service->transfer($sender, $bene, 1000, $ref);

        // Second call with same reference must not double-post
        $this->service->transfer($sender->fresh(), $bene->fresh(), 1000, $ref);

        $sender->refresh();
        $bene->refresh();

        $this->assertSame(4000.0, (float) $sender->ledger_balance, 'Sender should only be debited once');
        $this->assertSame(1000.0, (float) $bene->ledger_balance,   'Beneficiary should only be credited once');

        $senderTxCount = DB::table('savings_transactions')
            ->where('savings_id', $sender->id)
            ->where('reference', $ref)
            ->count();
        $this->assertSame(1, $senderTxCount, 'Only one sender transaction row');
    }

    public function test_zero_amount_is_rejected(): void
    {
        $senderBid = $this->tenant->borrower();
        $beneBid   = $this->tenant->borrower();
        $sender    = $this->savings($senderBid, balance: 1000);
        $bene      = $this->savings($beneBid);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->transfer($sender, $bene, 0, $this->ref());
    }

    public function test_failed_posting_rolls_back_all_changes(): void
    {
        $senderBid = $this->tenant->borrower();
        $beneBid   = $this->tenant->borrower();
        $sender    = $this->savings($senderBid, balance: 2000);
        $bene      = $this->savings($beneBid);

        // Corrupt the GL map so postBatch will throw
        DB::table('account_gl_mappings')
            ->where('product_id', $sender->savings_product_id)
            ->update(['internal_transfer_suspense_gl' => null]);

        try {
            $this->service->transfer($sender, $bene, 500, $this->ref());
            $this->fail('Expected exception not thrown');
        } catch (\Throwable) {
            // Expected
        }

        $sender->refresh();
        $bene->refresh();

        $this->assertSame(2000.0, (float) $sender->available_balance, 'Sender balance must be unchanged on failure');
        $this->assertSame(0.0,    (float) $bene->available_balance,   'Beneficiary balance must be unchanged on failure');
    }
}

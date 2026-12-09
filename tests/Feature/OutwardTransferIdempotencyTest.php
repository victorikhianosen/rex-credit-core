<?php

namespace Tests\Feature;

use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\Savings;
use App\Services\OutwardTransferService;
use App\Services\SavingsLedgerService;
use App\Services\VirtualAccounts\VirtualAccountService;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Covers idempotency and safety guarantees in OutwardTransferService.
 *
 * Architecture under test (3-phase):
 *   Phase 1 — Reserve  : debit balance + write pending savings_transaction  (commits)
 *   Phase 2 — Transfer : call provider                                      (no DB tx)
 *   Phase 3 — Finalize : update row to successful + write GL journal        (commits)
 *           — Compensate: update row to failed + credit balance back        (commits)
 *
 * Invariant: the provider call is NEVER inside an open DB transaction, so a
 * provider success followed by a DB failure does not silently lose money
 * through a silent rollback.
 */
class OutwardTransferIdempotencyTest extends TestCase
{
    use RefreshesTestDatabase;

    private Borrower $borrower;
    private Savings  $savings;

    private const RECIPIENT  = 'RCP-IDEMPOTENCY-TEST-001';
    private const AMOUNT     = 5000.00;
    private const PRODUCT_ID = 1;
    private const BANK_GL    = 9001;
    private const CONTROL_GL = 1000;

    // ── Fixtures ──────────────────────────────────────────────────────────────

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('savings_products')->insert([
            'id'          => self::PRODUCT_ID,
            'company_id'  => 1,
            'branch_id'   => 1,
            'product_name'=> 'Test Savings',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        AccountGlMapping::create([
            'product_type' => 'savings',
            'product_id'   => self::PRODUCT_ID,
            'control_gl'   => self::CONTROL_GL,
            'bank_gl'      => self::BANK_GL,
            'company_id'   => 1,
            'branch_id'    => 1,
        ]);

        $this->borrower = Borrower::create([
            'first_name'      => 'Idempotency',
            'last_name'       => 'Test',
            'phone'           => '08099990001',
            'email'           => 'idm-test@example.com',
            'unique_number'   => 'IDMUID001',
            'company_id'      => 1,
            'branch_id'       => 1,
            'status'          => 'active',
            'kyc_status'      => 'approved',
            'password'        => Hash::make('secret'),
            'gender'          => 'Male',
            'title'           => 'Mr',
            'dob'             => '1990-01-01',
            'address'         => '1 Test St',
            'city'            => 'Lagos',
            'state'           => 'Lagos',
            'zipcode'         => '100001',
            'working_status'  => 'employed',
            'credit_score'    => 'good',
            'photo'           => 'n/a',
            'description'     => 'test',
            'loan_officer_id' => 1,
        ]);

        $this->savings = Savings::withoutBalanceGuard(fn () => Savings::create([
            'borrower_id'           => $this->borrower->id,
            'company_id'            => 1,
            'branch_id'             => 1,
            'savings_product_id'    => self::PRODUCT_ID,
            'account_number'        => '5555000001',
            'account_name'          => 'Idempotency Test',
            'available_balance'     => 50_000.00,
            'ledger_balance'        => 50_000.00,
            'status'                => 'active',
            'currency'              => 'NGN',
            'whatsapp_no_otp_limit' => 10_000.00,
        ]));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function service(): OutwardTransferService
    {
        return app(OutwardTransferService::class);
    }

    private function freshBalance(): float
    {
        return (float) Savings::withoutGlobalScopes()->find($this->savings->id)->available_balance;
    }

    private function txRows(string $reference): \Illuminate\Support\Collection
    {
        return DB::table('savings_transactions')
            ->where('reference', $reference)
            ->whereNull('deleted_at')
            ->get();
    }

    /** Provider returns a successful response. */
    private function mockProviderSuccess(string $providerRef = 'TXN-PROVIDER-001'): \Mockery\MockInterface
    {
        return $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('sendMoney')->once()->andReturn([
                'data' => ['status' => 'success', 'message' => 'Transfer successful', 'reference' => $providerRef],
            ])
        );
    }

    /**
     * Mock SavingsLedgerService so Phase 3 does not hit the real COA validation.
     * $times = how many successful transfers are expected in this test.
     */
    private function mockLedgerSuccess(int $times = 1): void
    {
        $this->mock(SavingsLedgerService::class, fn ($m) => $m
            ->shouldReceive('postBatchWithExternalRows')->times($times)
        );
    }

    /** Provider must never be called. */
    private function mockProviderNeverCalled(): \Mockery\MockInterface
    {
        return $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('sendMoney')->never()
        );
    }

    /**
     * Seed a successful savings_transaction row, simulating a previously
     * completed transfer (i.e. Phase 1 + 2 + 3 all ran successfully).
     */
    private function seedSuccessfulTransaction(string $reference): void
    {
        DB::table('savings_transactions')->insert([
            'savings_id'              => $this->savings->id,
            'borrower_id'             => $this->borrower->id,
            'company_id'              => 1,
            'branch_id'               => 1,
            'reference'               => $reference,
            'transaction_amount'      => self::AMOUNT,
            'transaction_date'        => now()->toDateString(),
            'transaction_time'        => now()->toTimeString(),
            'transaction_type'        => 'debit',
            'transaction_description' => 'Outward transfer (seeded)',
            'status_id'               => 'successful',
            'created_at'              => now(),
            'updated_at'              => now(),
        ]);
    }

    /**
     * Seed a pending savings_transaction row, simulating a transfer currently
     * in Phase 2 (provider call in flight).
     */
    private function seedPendingTransaction(string $reference): void
    {
        DB::table('savings_transactions')->insert([
            'savings_id'              => $this->savings->id,
            'borrower_id'             => $this->borrower->id,
            'company_id'              => 1,
            'branch_id'               => 1,
            'reference'               => $reference,
            'transaction_amount'      => self::AMOUNT,
            'transaction_date'        => now()->toDateString(),
            'transaction_time'        => now()->toTimeString(),
            'transaction_type'        => 'debit',
            'transaction_description' => 'Outward transfer (in-flight)',
            'status_id'               => 'pending',
            'created_at'              => now(),
            'updated_at'              => now(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. Happy path
    // ─────────────────────────────────────────────────────────────────────────

    public function test_happy_path_debits_balance_and_writes_successful_row(): void
    {
        $ref            = 'TRF-HAPPY-001';
        $balanceBefore  = $this->freshBalance();

        $this->mockLedgerSuccess();
        $this->mockProviderSuccess('TXN-HAPPY-001');

        $result = $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Test transfer', $ref
        );

        $this->assertFalse($result['idempotent']);
        $this->assertSame('TXN-HAPPY-001', $result['reference']);

        // Balance was debited.
        $this->assertEqualsWithDelta(
            $balanceBefore - self::AMOUNT, $this->freshBalance(), 0.01
        );

        // savings_transactions row is successful (not pending).
        $rows = $this->txRows('TXN-HAPPY-001');
        $this->assertCount(1, $rows);
        $this->assertSame('successful', $rows->first()->status_id);
        // GL journal posting is verified by mockLedgerSuccess()->times(1).
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. Double-tap — already successful → idempotent return, provider skipped
    // ─────────────────────────────────────────────────────────────────────────

    public function test_second_call_with_successful_reference_returns_idempotent(): void
    {
        $ref = 'TRF-DOUBLE-TAP-001';
        $this->seedSuccessfulTransaction($ref);

        $this->mockProviderNeverCalled();

        $result = $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
        );

        $this->assertTrue($result['idempotent']);
        $this->assertSame($ref, $result['reference']);
    }

    public function test_sequential_calls_with_same_reference_only_charge_once(): void
    {
        $ref           = 'TRF-SEQUENTIAL-001';
        $balanceBefore = $this->freshBalance();

        // First call runs all 3 phases; second is intercepted by idempotency pre-check.
        $this->mockLedgerSuccess(1); // postBatchWithExternalRows called only on first transfer
        $this->mock(VirtualAccountService::class, function ($m) use ($ref) {
            $m->shouldReceive('sendMoney')
                ->once()
                ->andReturn(['data' => ['status' => 'success', 'message' => 'OK', 'reference' => $ref]]);
        });

        $first  = $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
        );
        $second = $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
        );

        $this->assertFalse($first['idempotent']);
        $this->assertTrue($second['idempotent']);

        // Exactly one savings_transactions row written (GL posting verified by mock).
        $this->assertCount(1, $this->txRows($ref));

        // Balance debited exactly once.
        $this->assertEqualsWithDelta(
            $balanceBefore - self::AMOUNT, $this->freshBalance(), 0.01
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. In-flight collision — pending row acts as durable lock
    // ─────────────────────────────────────────────────────────────────────────

    public function test_concurrent_call_with_pending_reference_throws_immediately(): void
    {
        $ref = 'TRF-IN-FLIGHT-001';

        // Simulate a concurrent call that completed Phase 1 but is mid-Phase 2.
        $this->seedPendingTransaction($ref);

        $this->mockProviderNeverCalled();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/already in progress/i');

        $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. Auto-generated reference when caller supplies none
    // ─────────────────────────────────────────────────────────────────────────

    public function test_auto_generates_reference_when_none_supplied(): void
    {
        $this->mockLedgerSuccess();
        $this->mockProviderSuccess('TXN-AUTO-REF-001');

        $result = $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT
        );

        $this->assertNotEmpty($result['reference']);
        $this->assertFalse($result['idempotent']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. Provider network exception — balance is credited back (compensated)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_provider_network_exception_credits_balance_back(): void
    {
        $ref           = 'TRF-NETWORK-FAIL-001';
        $balanceBefore = $this->freshBalance();

        $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('sendMoney')->once()
            ->andThrow(new \RuntimeException('Connection timed out'))
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/timed out/i');

        try {
            $this->service()->execute(
                $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
            );
        } finally {
            // Balance fully restored by compensation.
            $this->assertEqualsWithDelta($balanceBefore, $this->freshBalance(), 0.01,
                'Balance must be fully restored after a network failure.');

            // Pending row was marked failed (not left dangling).
            $rows = $this->txRows($ref);
            $this->assertCount(1, $rows);
            $this->assertSame('failed', $rows->first()->status_id,
                'The pending row must be updated to failed so it does not block future retries.');

            // No GL journal was written.
            $this->assertSame(0, DB::table('journals')->where('batch_ref', $ref)->count());
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 6. Provider returns failed status — same compensation path
    // ─────────────────────────────────────────────────────────────────────────

    public function test_provider_failed_status_credits_balance_back(): void
    {
        $ref           = 'TRF-PROVIDER-FAIL-001';
        $balanceBefore = $this->freshBalance();

        $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('sendMoney')->once()
            ->andReturn([
                'error' => 'Beneficiary account not found',
                'data'  => ['status' => 'failed', 'message' => 'Beneficiary account not found'],
            ])
        );

        $this->expectException(\RuntimeException::class);

        try {
            $this->service()->execute(
                $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
            );
        } finally {
            $this->assertEqualsWithDelta($balanceBefore, $this->freshBalance(), 0.01);

            $rows = $this->txRows($ref);
            $this->assertCount(1, $rows);
            $this->assertSame('failed', $rows->first()->status_id);
        }
    }

    public function test_provider_error_key_without_data_compensates_and_throws(): void
    {
        $balanceBefore = $this->freshBalance();

        $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('sendMoney')->once()
            ->andReturn(['error' => 'Downstream service unavailable'])
        );

        $this->expectException(\RuntimeException::class);

        try {
            $this->service()->execute(
                $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT
            );
        } finally {
            $this->assertEqualsWithDelta($balanceBefore, $this->freshBalance(), 0.01);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7. Phase 3 failure invariant — balance debited in Phase 1 stays debited
    //
    //    Full "Phase 3 DB crashes after Phase 2 succeeds" cannot be tested
    //    cleanly here: forcing a DB failure requires DDL (DROP TABLE) which
    //    auto-commits in MySQL and breaks RefreshDatabase's transaction
    //    isolation for subsequent tests.
    //
    //    What we CAN verify cleanly: by the time Phase 2 runs the balance is
    //    already committed (Phase 1 committed), so compensation is the ONLY
    //    path that credits it back. Compensation is only called from the
    //    Phase 2 failure paths (tests 5, 6, 10) — never from Phase 3.
    //    Test 13 (balance_debited_before_provider_is_called) confirms the
    //    Phase 1 commit is durable before Phase 2 runs.
    // ─────────────────────────────────────────────────────────────────────────

    public function test_compensation_is_not_called_when_provider_succeeds(): void
    {
        $ref = 'TRF-NO-COMPENSATE-001';

        // Provider succeeds — compensation must never run.
        // We spy by counting how many times the balance changes.
        // A compensation would credit it back, making final balance == initial.
        // A successful transfer should leave it at initial - amount.
        $balanceBefore = $this->freshBalance();

        $this->mockLedgerSuccess();
        $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('sendMoney')->once()
            ->andReturn(['data' => ['status' => 'success', 'message' => 'OK', 'reference' => $ref]])
        );

        $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
        );

        // If compensation had run it would have credited back the amount,
        // leaving the balance unchanged. The debit proves compensation did not run.
        $this->assertEqualsWithDelta(
            $balanceBefore - self::AMOUNT,
            $this->freshBalance(),
            0.01,
            'Compensation must not run after a successful provider call.'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 8. Insufficient balance — guard fires in Phase 1, nothing leaves
    // ─────────────────────────────────────────────────────────────────────────

    public function test_insufficient_balance_throws_before_calling_provider(): void
    {
        $thinSavings = Savings::withoutBalanceGuard(fn () => Savings::create([
            'borrower_id'        => $this->borrower->id,
            'company_id'         => 1,
            'branch_id'          => 1,
            'savings_product_id' => self::PRODUCT_ID,
            'account_number'     => '5555000099',
            'account_name'       => 'Poor Account',
            'available_balance'  => 100.00,
            'ledger_balance'     => 100.00,
            'status'             => 'active',
            'currency'           => 'NGN',
        ]));

        $this->mockProviderNeverCalled();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/insufficient balance/i');

        $this->service()->execute(
            $thinSavings, $this->borrower, self::RECIPIENT, self::AMOUNT
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 9. Missing GL mapping — throws before Phase 1 runs
    // ─────────────────────────────────────────────────────────────────────────

    public function test_missing_gl_mapping_throws_before_any_network_call(): void
    {
        AccountGlMapping::query()->delete();

        $this->mockProviderNeverCalled();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/no gl mapping/i');

        $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 10. After a failed transfer the reference can be retried successfully
    // ─────────────────────────────────────────────────────────────────────────

    public function test_failed_transfer_reference_can_be_retried(): void
    {
        $ref           = 'TRF-RETRY-001';
        $balanceBefore = $this->freshBalance();

        // Ledger is only reached on the successful second attempt.
        $this->mockLedgerSuccess(1);

        // First attempt: provider fails → balance returned, row marked failed.
        $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('sendMoney')->twice()
            ->andReturn(
                ['error' => 'Temporary error', 'data' => ['status' => 'failed', 'message' => 'Temporary error']],
                ['data'  => ['status' => 'success', 'message' => 'OK', 'reference' => $ref]],
            )
        );

        try {
            $this->service()->execute(
                $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
            );
        } catch (\RuntimeException) {
            // expected on first attempt
        }

        // Balance restored after compensation.
        $this->assertEqualsWithDelta($balanceBefore, $this->freshBalance(), 0.01);

        // Retry with the same reference succeeds (failed row doesn't block it).
        $result = $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
        );

        $this->assertFalse($result['idempotent']);
        $this->assertEqualsWithDelta($balanceBefore - self::AMOUNT, $this->freshBalance(), 0.01);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 11. Reference forwarded to provider payload
    // ─────────────────────────────────────────────────────────────────────────

    public function test_caller_reference_is_forwarded_to_provider_payload(): void
    {
        $ref             = 'TRF-FORWARDED-001';
        $capturedPayload = null;

        $this->mockLedgerSuccess();
        $this->mock(VirtualAccountService::class, function ($m) use (&$capturedPayload) {
            $m->shouldReceive('sendMoney')->once()
                ->andReturnUsing(function (array $data) use (&$capturedPayload) {
                    $capturedPayload = $data;
                    return ['data' => ['status' => 'success', 'message' => 'OK', 'reference' => $data['reference']]];
                });
        });

        $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
        );

        $this->assertSame($ref, $capturedPayload['reference'] ?? null);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 12. Provider reference takes precedence in the final record
    // ─────────────────────────────────────────────────────────────────────────

    public function test_provider_reference_is_used_for_final_savings_transaction_row(): void
    {
        $callerRef   = 'TRF-CALLER-001';
        $providerRef = 'NIBSS-UNIQUE-REF-999';

        // Capture the batch_ref passed to the ledger to verify it uses the provider ref.
        $capturedBatchRef = null;
        $this->mock(SavingsLedgerService::class, function ($m) use (&$capturedBatchRef) {
            $m->shouldReceive('postBatchWithExternalRows')->once()
                ->andReturnUsing(function (array $events, array $rows, array $ctx) use (&$capturedBatchRef) {
                    $capturedBatchRef = $ctx['batch_ref'] ?? null;
                });
        });

        $this->mockProviderSuccess($providerRef);

        $result = $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $callerRef
        );

        $this->assertSame($providerRef, $result['reference']);

        // The savings_transactions row uses the provider ref.
        $this->assertCount(1, $this->txRows($providerRef));
        // GL batch_ref also matches the provider ref.
        $this->assertSame($providerRef, $capturedBatchRef);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 13. Phase 1 debit is visible before Phase 2 runs
    //     (proves money is reserved under lock, not just after full completion)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_balance_is_debited_before_provider_is_called(): void
    {
        $ref           = 'TRF-PHASE1-VISIBLE-001';
        $balanceBefore = $this->freshBalance();
        $balanceDuringPhase2 = null;

        $this->mockLedgerSuccess();
        $this->mock(VirtualAccountService::class, function ($m) use (&$balanceDuringPhase2) {
            $m->shouldReceive('sendMoney')->once()
                ->andReturnUsing(function () use (&$balanceDuringPhase2) {
                    // By the time the provider is called Phase 1 has already committed.
                    $balanceDuringPhase2 = (float) Savings::withoutGlobalScopes()
                        ->find($this->savings->id)->available_balance;
                    return ['data' => ['status' => 'success', 'message' => 'OK', 'reference' => 'TXN-P1-001']];
                });
        });

        $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT, 'Transfer', $ref
        );

        // During the provider call the balance was already debited (Phase 1 committed).
        $this->assertEqualsWithDelta(
            $balanceBefore - self::AMOUNT,
            $balanceDuringPhase2,
            0.01,
            'Balance must be debited before the provider call so concurrent transfers cannot double-spend.'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 14. Service does not enforce KYC — that gate lives in SendMoneyAction
    // ─────────────────────────────────────────────────────────────────────────

    public function test_service_itself_does_not_enforce_kyc(): void
    {
        $this->borrower->update(['kyc_status' => 'pending']);

        $this->mockLedgerSuccess();
        $this->mockProviderSuccess();

        $result = $this->service()->execute(
            $this->savings, $this->borrower, self::RECIPIENT, self::AMOUNT
        );

        $this->assertFalse($result['idempotent']);
    }
}

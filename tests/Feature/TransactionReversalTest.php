<?php

namespace Tests\Feature;

use App\Exceptions\TransactionReversalRefused;
use App\Models\PendingAction;
use App\Models\User;
use App\Scopes\CompanyScope;
use App\Services\Approvals\ApprovalGate;
use App\Services\Approvals\Exceptions\SeparationOfDutyException;
use App\Services\Approvals\Executors\ReverseTransaction;
use App\Services\SavingsLedgerService;
use App\Services\TransactionReversalService;
use App\Services\VirtualAccounts\Adapters\RexAppAdapter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Staff reversal of pending / manual_review outward transfers and bill vends
 * (Transaction Monitor) and completed internal transfers (Fraud Review).
 *
 * Non-destructive: every fixture is created inside the test's own transaction and
 * rolled back. Every table touched is InnoDB in the test DB. Refuses to run unless
 * the connected database is a *_test / *_phpunit one.
 *
 * Originals are posted through SavingsLedgerService::postBatch exactly as
 * rexmobileapp's phase1Reserve / BillVendService::reserve / internal transfer do,
 * so the journal batch being reversed has the real shape.
 */
class TransactionReversalTest extends TestCase
{
    use DatabaseTransactions;

    private int $companyId;

    private int $controlGl;

    private int $bankGl;

    private int $billsControlGl;

    private int $feeIncomeGl;

    private int $productId;

    private User $maker;

    private User $checker;

    protected function setUp(): void
    {
        parent::setUp();

        $db = DB::connection()->getDatabaseName();
        if (! preg_match('/_(test|phpunit)$/', $db)) {
            $this->markTestSkipped("Refusing to run against non-test database '{$db}'.");
        }

        Notification::fake();
        config(['approvals.enabled' => false, 'auth.two_fa_enabled' => false]);
        $this->providerSays('failed');

        $this->companyId = DB::table('companies')->insertGetId([
            'company_name' => 'Reversal Test Co', 'country' => 'NG', 'timezone' => 'Africa/Lagos',
            'currency' => 'NGN', 'date_format' => 'Y-m-d', 'decimal_separator' => '.',
            'business_date' => now()->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->controlGl = $this->coa('Savings Control', 'liability');
        $this->bankGl = $this->coa('NIP Settlement Bank', 'asset');
        $this->billsControlGl = $this->coa('Bills Payable', 'liability');
        $this->feeIncomeGl = $this->coa('Bills Fee Income', 'income');

        $this->productId = 900000 + random_int(1, 99999);
        DB::table('account_gl_mappings')->insert([
            'product_type' => 'savings', 'product_id' => $this->productId, 'company_id' => $this->companyId,
            'control_gl' => $this->controlGl, 'bank_gl' => $this->bankGl,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->maker = $this->makeUser(['transaction_monitor_reverse', 'transaction_monitor_reverse_override']);
        $this->checker = $this->makeUser(['transaction_reversal_approve']);
        $this->actingAs($this->maker);
    }

    /* ------------------------------------------------------------------ */
    /*  Pending outward transfers */
    /* ------------------------------------------------------------------ */

    public function test_pending_outward_transfer_is_reversed_with_its_gl(): void
    {
        $savingsId = $this->account(10000);
        $ref = $this->pendingOutward($savingsId, 2500);
        $this->assertBalance($savingsId, 7500);

        $result = $this->service()->reversePending($this->rowId($ref), 'Stuck at NIBSS');

        $this->assertSame('REV-'.$ref, $result['reversal_reference']);
        $this->assertBalance($savingsId, 10000);
        $this->assertSame('reversed', $this->row($ref)->status_id);
        $this->assertSame('pending', json_decode($this->row($ref)->data, true)['reversal']['previous_status']);

        $rev = $this->row('REV-'.$ref);
        $this->assertSame('successful', $rev->status_id);
        $this->assertEquals(2500, (float) $rev->credit);
        $this->assertSame($this->rowId($ref), (int) $rev->reverses_transaction_id);

        $this->assertGlNetsToZero($ref);
        $this->assertJournalLine('REV-'.$ref, $this->controlGl, 0, 2500);
        $this->assertJournalLine('REV-'.$ref, $this->bankGl, 2500, 0);
    }

    public function test_manual_review_row_is_reversible_regardless_of_age(): void
    {
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000, ageMinutes: 0);
        DB::table('savings_transactions')->where('reference', $ref)->update(['status_id' => 'manual_review']);

        $this->service()->reversePending($this->rowId($ref), 'Inconclusive TSQ');

        $this->assertBalance($savingsId, 5000);
        $this->assertSame('reversed', $this->row($ref)->status_id);
    }

    public function test_young_pending_row_is_refused(): void
    {
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000, ageMinutes: 5);

        $this->assertRefused(fn () => $this->service()->reversePending($this->rowId($ref), 'x'), 'less than 30 minutes');
        $this->assertBalance($savingsId, 4000);
    }

    public function test_provider_success_blocks_reversal(): void
    {
        $this->providerSays('success');
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);

        $this->assertRefused(fn () => $this->service()->reversePending($this->rowId($ref), 'x'), 'money has left');
        $this->assertSame('pending', $this->row($ref)->status_id);
        $this->assertBalance($savingsId, 4000);
    }

    public function test_inconclusive_provider_status_needs_override(): void
    {
        $this->providerSays('processing');
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);

        $this->assertRefused(fn () => $this->service()->reversePending($this->rowId($ref), 'x'), 'could not confirm');
        $this->assertSame('pending', $this->row($ref)->status_id);

        $this->service()->reversePending($this->rowId($ref), 'Confirmed with NIBSS', ['override' => true]);

        $this->assertBalance($savingsId, 5000);
        $reversal = json_decode($this->row($ref)->data, true)['reversal'];
        $this->assertTrue($reversal['override']);
        $this->assertSame('processing', $reversal['provider_status']);
    }

    public function test_cip_transfer_is_treated_as_unconfirmed(): void
    {
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000, provider: 'cip');

        $this->assertRefused(fn () => $this->service()->reversePending($this->rowId($ref), 'x'), 'could not confirm');
    }

    public function test_row_resolved_by_another_process_is_refused_and_second_call_is_a_no_op(): void
    {
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);
        $this->service()->reversePending($this->rowId($ref), 'first');

        $this->assertRefused(fn () => $this->service()->reversePending($this->rowId($ref), 'second'), 'Only pending or manual-review');
        $this->assertBalance($savingsId, 5000);
        $this->assertSame(1, DB::table('savings_transactions')->where('reference', 'REV-'.$ref)->count());
    }

    public function test_other_company_transaction_is_not_found(): void
    {
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);
        DB::table('savings_transactions')->where('reference', $ref)->update(['company_id' => $this->companyId + 1]);

        $this->assertRefused(fn () => $this->service()->reversePending($this->rowId($ref), 'x'), 'not found');
    }

    public function test_row_without_gl_postings_is_refused(): void
    {
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);
        DB::table('journals')->where('batch_ref', $ref)->delete();

        $this->assertRefused(fn () => $this->service()->reversePending($this->rowId($ref), 'x'), 'No GL postings');
        $this->assertSame('pending', $this->row($ref)->status_id);
    }

    /* ------------------------------------------------------------------ */
    /*  Bill vends */
    /* ------------------------------------------------------------------ */

    public function test_pending_bill_with_fee_leg_reverses_all_three_lines_and_stops_requery(): void
    {
        $savingsId = $this->account(10000);
        $ref = $this->pendingBill($savingsId, 1000, fee: 50);

        $this->service()->reversePending($this->rowId($ref), 'Token never delivered');

        $this->assertBalance($savingsId, 10000);
        $this->assertGlNetsToZero($ref);
        $this->assertJournalLine('REV-'.$ref, $this->controlGl, 0, 1000);
        $this->assertJournalLine('REV-'.$ref, $this->billsControlGl, 950, 0);
        $this->assertJournalLine('REV-'.$ref, $this->feeIncomeGl, 50, 0);

        $vend = DB::table('bill_vends')->where('reference', $ref)->first();
        $this->assertSame('failed', $vend->status);
        $this->assertNull($vend->next_requery_at);
        $this->assertNotNull($vend->resolved_at);
    }

    public function test_bill_already_delivered_is_refused(): void
    {
        $savingsId = $this->account(10000);
        $ref = $this->pendingBill($savingsId, 1000);
        DB::table('bill_vends')->where('reference', $ref)->update(['status' => 'success']);

        $this->assertRefused(fn () => $this->service()->reversePending($this->rowId($ref), 'x'), 'already success');
        $this->assertBalance($savingsId, 9000);
    }

    /* ------------------------------------------------------------------ */
    /*  Completed internal transfers (Fraud Review) */
    /* ------------------------------------------------------------------ */

    public function test_completed_internal_transfer_reverses_both_legs(): void
    {
        $sender = $this->account(10000);
        $receiver = $this->account(500);
        $ref = $this->internalTransfer($sender, $receiver, 3000);
        $this->assertBalance($sender, 7000);
        $this->assertBalance($receiver, 3500);

        $this->service()->reverseCompleted($ref, 'Account takeover');

        $this->assertBalance($sender, 10000);
        $this->assertBalance($receiver, 500);
        $this->assertSame(['reversed', 'reversed'], DB::table('savings_transactions')->where('reference', $ref)->pluck('status_id')->all());
        $this->assertSame(2, DB::table('savings_transactions')->where('reference', 'REV-'.$ref)->whereNotNull('reverses_transaction_id')->count());
        $this->assertGlNetsToZero($ref);
    }

    public function test_internal_transfer_is_refused_when_receiver_has_spent_the_funds(): void
    {
        $sender = $this->account(10000);
        $receiver = $this->account(0);
        $ref = $this->internalTransfer($sender, $receiver, 3000);
        DB::table('savings')->where('id', $receiver)->update(['available_balance' => 1000, 'ledger_balance' => 1000]);

        $this->assertRefused(fn () => $this->service()->reverseCompleted($ref, 'x'), 'only ₦1,000.00 available');
        $this->assertBalance($sender, 7000);
        $this->assertSame('successful', DB::table('savings_transactions')->where('reference', $ref)->value('status_id'));
    }

    public function test_completed_mode_refuses_non_internal_transfers(): void
    {
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);
        DB::table('savings_transactions')->where('reference', $ref)->update(['status_id' => 'successful']);

        $this->assertRefused(fn () => $this->service()->reverseCompleted($ref, 'x'), 'Only internal');
    }

    /* ------------------------------------------------------------------ */
    /*  Route, permissions, dual control */
    /* ------------------------------------------------------------------ */

    public function test_route_reverses_inline_when_dual_control_is_off(): void
    {
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);

        $this->post(route('admin.transaction_monitor.reverse', $this->rowId($ref)), ['reason' => 'Stuck'])
            ->assertSessionHas('success');

        $this->assertBalance($savingsId, 5000);
    }

    public function test_route_requires_reverse_permission(): void
    {
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);
        $this->actingAs($this->makeUser([]));

        $this->post(route('admin.transaction_monitor.reverse', $this->rowId($ref)), ['reason' => 'x'])
            ->assertSessionHas('error', 'Permission denied.');

        $this->assertSame('pending', $this->row($ref)->status_id);
    }

    public function test_override_requires_override_permission(): void
    {
        $this->providerSays('unknown');
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);
        $this->actingAs($this->makeUser(['transaction_monitor_reverse']));

        $this->post(route('admin.transaction_monitor.reverse', $this->rowId($ref)), ['reason' => 'x', 'override' => 1])
            ->assertSessionHas('error');

        $this->assertSame('pending', $this->row($ref)->status_id);
    }

    public function test_dual_control_captures_then_checker_approval_executes(): void
    {
        $this->enableDualControl();
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);
        $txId = $this->rowId($ref);

        $this->post(route('admin.transaction_monitor.reverse', $txId), ['reason' => 'Stuck'])
            ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'submitted for approval'));

        $this->assertBalance($savingsId, 4000);
        $this->assertSame('pending', $this->row($ref)->status_id);
        $action = $this->openAction($txId);
        $this->assertNotNull($action);
        $this->assertSame([$txId => $action->id], ReverseTransaction::openActionsFor([$txId]));

        // A second request for the same transaction is refused while one is open.
        $this->post(route('admin.transaction_monitor.reverse', $txId), ['reason' => 'again'])
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'already awaiting approval'));

        // The maker cannot approve their own request.
        try {
            app(ApprovalGate::class)->approve($action, $this->maker, 'self');
            $this->fail('Maker approved their own reversal.');
        } catch (SeparationOfDutyException) {
        }

        $this->actingAs($this->checker);
        $done = app(ApprovalGate::class)->approve($action->fresh(), $this->checker, 'ok');

        $this->assertSame(PendingAction::STATUS_EXECUTED, $done->status, (string) $done->execution_error);
        $this->assertBalance($savingsId, 5000);
        $reversal = json_decode($this->row($ref)->data, true)['reversal'];
        $this->assertSame((int) $this->maker->id, (int) $reversal['requested_by_id']);
        $this->assertSame((int) $this->checker->id, (int) $reversal['executed_by_id']);
        $this->assertSame((int) $action->id, (int) $reversal['pending_action_id']);
    }

    public function test_approval_fails_cleanly_when_row_settled_meanwhile(): void
    {
        $this->enableDualControl();
        $savingsId = $this->account(5000);
        $ref = $this->pendingOutward($savingsId, 1000);
        $txId = $this->rowId($ref);

        $this->post(route('admin.transaction_monitor.reverse', $txId), ['reason' => 'Stuck']);
        DB::table('savings_transactions')->where('id', $txId)->update(['status_id' => 'successful']);

        $this->actingAs($this->checker);
        $done = app(ApprovalGate::class)->approve($this->openAction($txId), $this->checker, 'ok');

        $this->assertSame(PendingAction::STATUS_FAILED, $done->status);
        $this->assertStringContainsString('Only pending or manual-review', (string) $done->execution_error);
        $this->assertBalance($savingsId, 4000);
        $this->assertFalse(DB::table('savings_transactions')->where('reference', 'REV-'.$ref)->exists());
    }

    public function test_fraud_review_reversal_goes_through_the_shared_path(): void
    {
        $this->grant($this->maker, ['fraud_review_manage']);
        $sender = $this->account(10000);
        $receiver = $this->account(0);
        $ref = $this->internalTransfer($sender, $receiver, 2000);

        $this->post(route('admin.fraud_review.reverse'), ['reference' => $ref, 'note' => 'ATO confirmed'])
            ->assertSessionHas('success');

        $this->assertBalance($sender, 10000);
        $this->assertBalance($receiver, 0);
        $this->assertDatabaseHas('fraud_reviews', ['reversed_transaction_reference' => $ref, 'action' => 'reverse', 'note' => 'ATO confirmed']);
    }

    public function test_rows_partial_shows_button_only_when_permitted_and_eligible(): void
    {
        $eligible = $this->monitorRow(['id' => 1, 'status' => 'pending', 'category' => 'outward_transfer']);
        $young = $this->monitorRow(['id' => 2, 'status' => 'pending', 'category' => 'outward_transfer', 'txn_date' => now()->toDateTimeString()]);
        $settled = $this->monitorRow(['id' => 3, 'status' => 'successful', 'category' => 'outward_transfer']);
        $awaiting = $this->monitorRow(['id' => 4, 'status' => 'pending', 'category' => 'bills_payment']);
        $repayment = $this->monitorRow(['id' => 5, 'source' => 'repayment', 'status' => 'pending', 'category' => 'outward_transfer']);

        $html = view('admin.transaction_monitor._rows', [
            'transactions' => collect([$eligible, $young, $settled, $awaiting, $repayment]),
            'canReverse' => true,
            'canOverride' => false,
            'awaitingReversal' => [4 => 77],
        ])->render();

        $this->assertSame(1, substr_count($html, 'js-reverse-txn'));
        $this->assertStringContainsString('data-id="1"', $html);
        $this->assertStringContainsString('Reversal awaiting approval', $html);

        $hidden = view('admin.transaction_monitor._rows', [
            'transactions' => collect([$eligible]),
            'canReverse' => false,
            'canOverride' => false,
            'awaitingReversal' => [],
        ])->render();
        $this->assertStringNotContainsString('js-reverse-txn', $hidden);
    }

    /* ------------------------------------------------------------------ */
    /*  Fixtures */
    /* ------------------------------------------------------------------ */

    private function service(): TransactionReversalService
    {
        return app(TransactionReversalService::class);
    }

    private function providerSays(string $status): void
    {
        $this->mock(RexAppAdapter::class, fn ($m) => $m->shouldReceive('queryTransferStatus')
            ->andReturn(['status' => $status, 'reference' => 'x', 'message' => '']));
    }

    private function coa(string $name, string $type): int
    {
        return DB::table('chart_of_accounts')->insertGetId([
            'code' => 'T'.random_int(100000, 999999), 'name' => $name, 'type' => $type,
            'group' => $type, 'cash_flow_type' => 'operating', 'company_id' => $this->companyId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function account(float $balance): int
    {
        $borrowerId = DB::table('borrowers')->insertGetId([
            'first_name' => 'Ada', 'last_name' => 'Test', 'unique_number' => 'T'.Str::random(10),
            'company_id' => $this->companyId, 'branch_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('savings')->insertGetId([
            'borrower_id' => $borrowerId, 'savings_product_id' => $this->productId,
            'company_id' => $this->companyId, 'branch_id' => 1,
            'account_number' => (string) random_int(1000000000, 9999999999),
            'available_balance' => $balance, 'ledger_balance' => $balance,
            'overdraft_balance' => 0, 'overdraft_fees' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** rexmobileapp OutwardTransferService::phase1Reserve. */
    private function pendingOutward(int $savingsId, float $amount, int $ageMinutes = 60, string $provider = 'nip'): string
    {
        $ref = 'TRF-'.strtoupper(Str::random(16));
        $this->post1($savingsId, 'debit', $amount, $ref, [
            'second_leg_coa_id' => $this->bankGl, 'status_id' => 'pending',
            'category' => 'outward_transfer', 'provider' => $provider,
        ]);
        $this->age($ref, $ageMinutes);

        return $ref;
    }

    /** rexmobileapp BillVendService::reserve (with the optional fee split). */
    private function pendingBill(int $savingsId, float $amount, float $fee = 0): string
    {
        $ref = 'BIL-'.strtoupper(Str::random(12));
        $legs = $fee > 0
            ? ['second_legs' => [
                ['coa_id' => $this->billsControlGl, 'amount' => $amount - $fee],
                ['coa_id' => $this->feeIncomeGl, 'amount' => $fee],
            ]]
            : ['second_leg_coa_id' => $this->billsControlGl];

        $this->post1($savingsId, 'debit', $amount, $ref, $legs + [
            'status_id' => 'pending', 'category' => 'bills_payment', 'provider' => 'buypower',
        ]);
        $this->age($ref, 60);

        DB::table('bill_vends')->insert([
            'company_id' => $this->companyId, 'savings_id' => $savingsId, 'bill_provider_id' => 1,
            'provider' => 'buypower', 'bill_type' => 'electricity', 'channel' => 'mobile',
            'reference' => $ref, 'request_reference' => 'RQ'.$ref, 'amount' => $amount, 'fee_amount' => $fee,
            'status' => 'pending', 'next_requery_at' => now()->addMinute(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $ref;
    }

    /** rexmobileapp WalletController internal transfer: both legs, one reference. */
    private function internalTransfer(int $from, int $to, float $amount): string
    {
        $ref = 'INT-'.strtoupper(Str::random(12));
        app(SavingsLedgerService::class)->postBatch([
            $this->event($from, 'debit', $amount, $ref, ['skip_second_leg' => true, 'category' => 'internal_transfer']),
            $this->event($to, 'credit', $amount, $ref, ['skip_second_leg' => true, 'category' => 'internal_transfer']),
        ], ['batch_ref' => $ref, 'now' => now()->toDateTimeString()]);

        return $ref;
    }

    private function post1(int $savingsId, string $direction, float $amount, string $ref, array $extra): void
    {
        app(SavingsLedgerService::class)->postBatch(
            [$this->event($savingsId, $direction, $amount, $ref, $extra)],
            ['batch_ref' => $ref, 'now' => now()->toDateTimeString()]
        );
    }

    private function event(int $savingsId, string $direction, float $amount, string $ref, array $extra): array
    {
        $savings = DB::table('savings')->find($savingsId);

        return $extra + [
            'company_id' => $this->companyId, 'branch_id' => 1, 'borrower_id' => $savings->borrower_id,
            'savings_id' => $savingsId, 'direction' => $direction, 'amount' => $amount,
            'narration' => 'Test', 'description' => 'Test '.$ref, 'reference' => $ref,
            'link_id' => $savingsId, 'link_type' => 'savings', 'apply_holds' => false,
            'status_id' => 'successful', 'posted_by_name' => 'system',
        ];
    }

    private function age(string $ref, int $minutes): void
    {
        DB::table('savings_transactions')->where('reference', $ref)->update(['created_at' => now()->subMinutes($minutes)]);
    }

    private function makeUser(array $permissions): User
    {
        $user = User::forceCreate([
            'first_name' => 'T', 'last_name' => 'U'.random_int(1, 9999), 'password' => bcrypt('x'),
            'email' => uniqid('rev', true).'@example.com', 'company_id' => $this->companyId,
        ]);

        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Reversal Role '.$user->id, 'permissions' => '[]', 'company_id' => $this->companyId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('staffs')->insert([
            'user_id' => $user->id, 'company_id' => $this->companyId, 'branch_id' => 1,
            'role_id' => $roleId, 'email' => $user->email, 'first_name' => 'T', 'last_name' => 'U',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $user = $user->fresh();
        $this->grant($user, $permissions);

        return $user;
    }

    private function grant(User $user, array $permissions): void
    {
        $roleId = DB::table('staffs')->where('user_id', $user->id)->value('role_id');

        foreach ($permissions as $value) {
            $permId = DB::table('permissions')->where('value', $value)->value('id')
                ?: DB::table('permissions')->insertGetId([
                    'name' => 'Test', 'description' => $value, 'value' => $value,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permId]);
        }
    }

    private function enableDualControl(): void
    {
        config(['approvals.enabled' => true]);
        DB::table('approval_policies')->updateOrInsert(
            ['action_key' => ReverseTransaction::KEY, 'company_id' => null],
            ['tier' => 'tier1', 'enabled' => true, 'min_amount' => 0, 'approvals_required' => 1,
                'approver_permission' => 'transaction_reversal_approve', 'ttl_hours' => 24,
                'created_at' => now(), 'updated_at' => now()]
        );
    }

    private function openAction(int $txId): ?PendingAction
    {
        return PendingAction::withoutGlobalScope(CompanyScope::class)
            ->where('action_key', ReverseTransaction::KEY)
            ->where('subject_id', $txId)
            ->latest('id')
            ->first();
    }

    private function monitorRow(array $overrides): object
    {
        return (object) ($overrides + [
            'source' => 'savings', 'reference' => 'TRF-X', 'txn_date' => now()->subHour()->toDateTimeString(),
            'provider' => 'nip', 'customer_name' => 'Ada Test', 'account_ref' => '0123456789',
            'direction' => 'debit', 'transaction_type' => 'debit', 'amount' => 1000, 'description' => 'x',
        ]);
    }

    private function row(string $ref): object
    {
        return DB::table('savings_transactions')->where('reference', $ref)->orderBy('id')->first();
    }

    private function rowId(string $ref): int
    {
        return (int) $this->row($ref)->id;
    }

    private function assertBalance(int $savingsId, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, (float) DB::table('savings')->where('id', $savingsId)->value('available_balance'), 0.001);
    }

    /** Original batch + its reversal net to zero on every GL. */
    private function assertGlNetsToZero(string $ref): void
    {
        $net = DB::table('journals')
            ->whereIn('batch_ref', [$ref, 'REV-'.$ref])
            ->groupBy('coa_id')
            ->selectRaw('coa_id, ROUND(SUM(debit_amount) - SUM(credit_amount), 2) as net')
            ->pluck('net', 'coa_id');

        $this->assertNotEmpty($net);
        foreach ($net as $coaId => $value) {
            $this->assertEquals(0, (float) $value, "GL {$coaId} does not net to zero after reversing {$ref}");
        }
    }

    private function assertJournalLine(string $batchRef, int $coaId, float $debit, float $credit): void
    {
        $this->assertTrue(
            DB::table('journals')->where('batch_ref', $batchRef)->where('coa_id', $coaId)
                ->where('debit_amount', $debit)->where('credit_amount', $credit)->exists(),
            "Expected {$batchRef} line on GL {$coaId}: DR {$debit} / CR {$credit}"
        );
    }

    private function assertRefused(callable $fn, string $messageFragment): void
    {
        try {
            $fn();
            $this->fail("Expected the reversal to be refused ({$messageFragment}).");
        } catch (TransactionReversalRefused $e) {
            $this->assertStringContainsString($messageFragment, $e->getMessage());
        }
    }
}

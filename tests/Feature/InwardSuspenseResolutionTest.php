<?php

namespace Tests\Feature;

use App\Exceptions\InwardSuspenseRefused;
use App\Models\InwardSuspenseItem;
use App\Models\User;
use App\Services\InwardSuspenseResolutionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Inward Suspense screen: staff settle an inward NIP credit that rexmobileapp held
 * on the suspense GL — refund the sender, or credit the merchant — and every
 * resolution needs a second person, whatever approvals.enabled says.
 */
class InwardSuspenseResolutionTest extends TestCase
{
    use DatabaseTransactions;

    private int $companyId;

    private int $suspenseGl;

    private int $settlementGl;

    private int $controlGl;

    private int $productId;

    private int $merchantSavingsId;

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
        // Dual control here never depends on the global maker–checker switch.
        config(['approvals.enabled' => false, 'auth.two_fa_enabled' => false]);

        $this->companyId = DB::table('companies')->insertGetId([
            'company_name' => 'Suspense Test Co', 'country' => 'NG', 'timezone' => 'Africa/Lagos',
            'currency' => 'NGN', 'date_format' => 'Y-m-d', 'decimal_separator' => '.',
            'business_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->suspenseGl = $this->coa('Inward Unmatched Suspense', 'liability');
        $this->settlementGl = $this->coa('NIP Settlement Bank', 'asset');
        $this->controlGl = $this->coa('Savings Control', 'liability');

        $this->productId = 900000 + random_int(1, 99999);
        DB::table('account_gl_mappings')->insert([
            'product_type' => 'savings', 'product_id' => $this->productId, 'company_id' => $this->companyId,
            'control_gl' => $this->controlGl, 'bank_gl' => $this->settlementGl,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->merchantSavingsId = $this->account(1000);

        $this->maker = $this->makeUser(['inward_suspense_view', 'inward_suspense_resolve']);
        $this->checker = $this->makeUser(['inward_suspense_view', 'inward_suspense_approve']);
        $this->actingAs($this->maker);
    }

    public function test_refund_is_requested_then_approved_by_someone_else(): void
    {
        $item = $this->item();

        $this->post(route('admin.inward_suspense.request', $item->id), [
            'type' => 'refund', 'reference' => 'NIPREFUND-1', 'note' => 'Sender asked for it back',
        ])->assertSessionHas('success');

        $item->refresh();
        $this->assertSame(InwardSuspenseItem::STATUS_PENDING_APPROVAL, $item->status);
        $this->assertSame('NIPREFUND-1', $item->resolution_reference);
        $this->assertSame($this->maker->id, $item->requested_by);
        $this->assertFalse(DB::table('journals')->where('batch_ref', 'INSUSP-REF-'.$item->payment_reference)->exists(), 'nothing posts before approval');

        $this->actingAs($this->checker);
        $this->post(route('admin.inward_suspense.approve', $item->id))->assertSessionHas('success');

        $item->refresh();
        $this->assertSame(InwardSuspenseItem::STATUS_REFUNDED, $item->status);
        $this->assertSame($this->checker->id, $item->approved_by);
        $this->assertSame('INSUSP-REF-'.$item->payment_reference, $item->resolution_batch_ref);
        $this->assertJournalLine($item->resolution_batch_ref, $this->suspenseGl, 13, 0);
        $this->assertJournalLine($item->resolution_batch_ref, $this->settlementGl, 0, 13);
        $this->assertTrue(DB::table('audit_logs')->where('subject_type', 'inward_suspense_item')->where('subject_id', $item->id)->where('action', 'inward_suspense_approved')->exists());
    }

    public function test_credit_merchant_credits_the_merchants_account_from_suspense(): void
    {
        $item = $this->item(savingsId: $this->merchantSavingsId);

        $this->service()->request($item, 'credit_merchant', null, null, 'Merchant accepts ₦13', $this->maker);
        $this->service()->approve($item, $this->checker);

        $item->refresh();
        $this->assertSame(InwardSuspenseItem::STATUS_CREDITED_TO_MERCHANT, $item->status);
        $this->assertEqualsWithDelta(1013, (float) DB::table('savings')->where('id', $this->merchantSavingsId)->value('available_balance'), 0.001);

        $credit = DB::table('savings_transactions')->where('reference', 'INSUSP-CR-'.$item->payment_reference)->first();
        $this->assertNotNull($credit);
        $this->assertEqualsWithDelta(13, (float) $credit->credit, 0.001);
        $this->assertSame('inward_transfer', $credit->category);
        $this->assertJournalLine($item->resolution_batch_ref, $this->suspenseGl, 13, 0);
    }

    public function test_the_maker_cannot_approve_their_own_request(): void
    {
        $item = $this->item();
        $this->service()->request($item, 'refund', 'NIPREFUND-2', null, 'x', $this->maker);

        $this->assertRefused(fn () => $this->service()->approve($item, $this->maker), 'different person');
        $this->assertRefused(fn () => $this->service()->reject($item, $this->maker, 'x'), 'different person');
        $this->assertSame(InwardSuspenseItem::STATUS_PENDING_APPROVAL, $item->fresh()->status);
    }

    public function test_approving_needs_the_approve_permission(): void
    {
        $item = $this->item();
        $this->service()->request($item, 'refund', 'NIPREFUND-3', null, 'x', $this->maker);

        $this->actingAs($this->makeUser(['inward_suspense_view', 'inward_suspense_resolve']));
        $this->post(route('admin.inward_suspense.approve', $item->id))->assertSessionHas('error', 'Permission denied.');

        $this->assertSame(InwardSuspenseItem::STATUS_PENDING_APPROVAL, $item->fresh()->status);
    }

    public function test_refund_needs_the_refund_reference(): void
    {
        $item = $this->item();

        $this->assertRefused(fn () => $this->service()->request($item, 'refund', '  ', null, 'x', $this->maker), 'reference');
        $this->assertSame(InwardSuspenseItem::STATUS_OPEN, $item->fresh()->status);
    }

    public function test_credit_without_a_merchant_on_record_needs_the_account_to_credit(): void
    {
        $item = $this->item(savingsId: null);

        $this->assertRefused(fn () => $this->service()->request($item, 'credit_merchant', null, null, 'x', $this->maker), 'merchant account');

        $accountNumber = DB::table('savings')->where('id', $this->merchantSavingsId)->value('account_number');
        $this->service()->request($item, 'credit_merchant', null, $accountNumber, 'Merchant confirmed', $this->maker);

        $this->assertSame($this->merchantSavingsId, $item->fresh()->savings_id);
    }

    public function test_an_item_not_yet_on_the_gl_cannot_be_resolved(): void
    {
        $item = $this->item(posted: false);

        $this->assertRefused(fn () => $this->service()->request($item, 'refund', 'NIPREFUND-4', null, 'x', $this->maker), 'not on the suspense GL');
    }

    public function test_reject_reopens_the_item_and_it_cannot_be_settled_twice(): void
    {
        $item = $this->item();
        $this->service()->request($item, 'refund', 'NIPREFUND-5', null, 'x', $this->maker);

        $this->service()->reject($item, $this->checker, 'Refund not received by sender yet');
        $item->refresh();
        $this->assertSame(InwardSuspenseItem::STATUS_OPEN, $item->status);
        $this->assertNull($item->resolution_type);

        $this->service()->request($item, 'refund', 'NIPREFUND-6', null, 'Sent again', $this->maker);
        $this->service()->approve($item, $this->checker);
        $this->assertRefused(fn () => $this->service()->approve($item, $this->checker), 'awaiting approval');
        $this->assertRefused(fn () => $this->service()->request($item, 'refund', 'NIPREFUND-7', null, 'x', $this->maker), 'Only an open item');
        $this->assertSame(2, DB::table('journals')->where('batch_ref', 'INSUSP-REF-'.$item->payment_reference)->count());
    }

    public function test_queue_and_detail_are_scoped_to_the_staffs_company(): void
    {
        $item = $this->item();
        $other = $this->item(companyId: DB::table('companies')->insertGetId([
            'company_name' => 'Other Co', 'country' => 'NG', 'timezone' => 'Africa/Lagos',
            'currency' => 'NGN', 'date_format' => 'Y-m-d', 'decimal_separator' => '.',
            'business_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]));

        $this->get(route('admin.inward_suspense.index'))
            ->assertOk()
            ->assertSee($item->payment_reference)
            ->assertDontSee($other->payment_reference);
        $this->get(route('admin.inward_suspense.show', $item->id))->assertOk()->assertSee('EMMANUEL FOLAJIMI OPEYEMI');
        $this->get(route('admin.inward_suspense.show', $other->id))->assertNotFound();
    }

    // ── helpers ─────────────────────────────────────────────────────────────

    private function service(): InwardSuspenseResolutionService
    {
        return app(InwardSuspenseResolutionService::class);
    }

    private function item(?int $savingsId = null, bool $posted = true, ?int $companyId = null): InwardSuspenseItem
    {
        $ref = 'SUSP'.Str::upper(Str::random(10));

        return InwardSuspenseItem::create([
            'company_id' => $companyId ?? $this->companyId,
            'branch_id' => 1,
            'payment_reference' => $ref,
            'session_id' => '000013261010221735'.$ref,
            'reason' => InwardSuspenseItem::REASON_AMOUNT_MISMATCH,
            'amount' => 13,
            'expected_amount' => 14,
            'beneficiary_account' => '9974091000',
            'invoice_id' => 'INV-1',
            'savings_id' => $savingsId,
            'originator_name' => 'EMMANUEL FOLAJIMI OPEYEMI',
            'originator_account' => '0033248539',
            'originator_institution_code' => '000013',
            'originator_bank' => 'GTBank',
            'settlement_gl_id' => $this->settlementGl,
            'suspense_gl_id' => $this->suspenseGl,
            'batch_ref' => $posted ? 'INSUSP-'.$ref : null,
            'posted_at' => $posted ? now() : null,
            'status' => InwardSuspenseItem::STATUS_OPEN,
        ]);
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
            'first_name' => 'Pos', 'last_name' => 'Merchant', 'unique_number' => 'T'.Str::random(10),
            'company_id' => $this->companyId, 'branch_id' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('savings')->insertGetId([
            'borrower_id' => $borrowerId, 'savings_product_id' => $this->productId,
            'company_id' => $this->companyId, 'branch_id' => 1,
            'account_number' => (string) random_int(1000000000, 9999999999), 'account_name' => 'Pos Merchant',
            'available_balance' => $balance, 'ledger_balance' => $balance,
            'overdraft_balance' => 0, 'overdraft_fees' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function makeUser(array $permissions): User
    {
        $user = User::forceCreate([
            'first_name' => 'T', 'last_name' => 'U'.random_int(1, 9999), 'password' => bcrypt('x'),
            'email' => uniqid('susp', true).'@example.com', 'company_id' => $this->companyId,
        ]);

        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Suspense Role '.$user->id, 'permissions' => '[]', 'company_id' => $this->companyId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('staffs')->insert([
            'user_id' => $user->id, 'company_id' => $this->companyId, 'branch_id' => 1,
            'role_id' => $roleId, 'email' => $user->email, 'first_name' => 'T', 'last_name' => 'U',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ($permissions as $value) {
            $permId = DB::table('permissions')->where('value', $value)->value('id')
                ?: DB::table('permissions')->insertGetId([
                    'name' => 'Test', 'description' => $value, 'value' => $value,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permId]);
        }

        return $user->fresh();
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
            $this->fail("Expected the request to be refused ({$messageFragment}).");
        } catch (InwardSuspenseRefused $e) {
            $this->assertStringContainsString($messageFragment, $e->getMessage());
        }
    }
}

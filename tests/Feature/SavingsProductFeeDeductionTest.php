<?php

namespace Tests\Feature;

use App\Events\CardPurchaseSucceeded;
use App\Events\NibssInflowSucceeded;
use App\Events\TransferSucceeded;
use App\Listeners\DeductCardPurchaseFees;
use App\Listeners\DeductInwardFees;
use App\Listeners\DeductTransactionFees;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\ChartOfAccount;
use App\Models\Savings;
use App\Models\SavingsProductFee;
use App\Services\CommissionService;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Covers:
 *  1. Regression — a product-scoped SavingsProductFee (the existing, live feature)
 *     must keep firing exactly as it does today after the assignable_type/
 *     assignable_id columns are added and the listener queries are widened.
 *  2. New behaviour — a borrower-scoped fee (assignable_type = 'borrower') now
 *     also fires for that borrower's transactions, on all three trigger events.
 *  3. Isolation — a fee assigned to a different borrower/product must not fire.
 *  4. Idempotency — replaying the same reference does not double-charge.
 */
class SavingsProductFeeDeductionTest extends TestCase
{
    use RefreshesTestDatabase;

    private const PRODUCT_ID       = 501;
    private const OTHER_PRODUCT_ID = 502;

    private Borrower $borrower;
    private Savings  $savings;

    private Borrower $otherBorrower;
    private Savings  $otherSavings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(CommissionService::class, fn ($m) => $m
            ->shouldReceive('ensureEntriesForTransaction', 'postCommissionGl')->andReturn(null));

        $controlGl = ChartOfAccount::factory()->create(['company_id' => 1, 'type' => 'Liability']);
        $bankGl    = ChartOfAccount::factory()->create(['company_id' => 1, 'type' => 'Asset']);
        $incomeGl  = ChartOfAccount::factory()->create(['company_id' => 1, 'type' => 'Income']);

        foreach ([self::PRODUCT_ID, self::OTHER_PRODUCT_ID] as $productId) {
            DB::table('savings_products')->insert([
                'id'           => $productId,
                'company_id'   => 1,
                'branch_id'    => 1,
                'product_name' => "Fee Test Product {$productId}",
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            AccountGlMapping::create([
                'product_type'   => 'savings',
                'product_id'     => $productId,
                'control_gl'     => $controlGl->id,
                'bank_gl'        => $bankGl->id,
                'fees_income_gl' => $incomeGl->id,
                'company_id'     => 1,
                'branch_id'      => 1,
            ]);
        }

        $this->borrower      = $this->makeBorrower('FEEUID001', '08099990010');
        $this->savings       = $this->makeSavings($this->borrower, self::PRODUCT_ID, '5556000001');

        $this->otherBorrower = $this->makeBorrower('FEEUID002', '08099990020');
        $this->otherSavings  = $this->makeSavings($this->otherBorrower, self::OTHER_PRODUCT_ID, '5556000002');
    }

    // ── Fixtures ──────────────────────────────────────────────────────────────

    private function makeBorrower(string $uniqueNumber, string $phone): Borrower
    {
        return Borrower::create([
            'first_name'      => 'Fee',
            'last_name'       => 'Test',
            'phone'           => $phone,
            'email'           => "{$uniqueNumber}@example.com",
            'unique_number'   => $uniqueNumber,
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
    }

    private function makeSavings(Borrower $borrower, int $productId, string $accountNumber): Savings
    {
        return Savings::withoutBalanceGuard(fn () => Savings::create([
            'borrower_id'           => $borrower->id,
            'company_id'            => 1,
            'branch_id'             => 1,
            'savings_product_id'    => $productId,
            'account_number'        => $accountNumber,
            'account_name'          => 'Fee Test',
            'available_balance'     => 50_000.00,
            'ledger_balance'        => 50_000.00,
            'status'                => 'active',
            'currency'              => 'NGN',
            'whatsapp_no_otp_limit' => 10_000.00,
        ]));
    }

    private function freshBalance(Savings $savings): float
    {
        return (float) Savings::withoutGlobalScopes()->find($savings->id)->available_balance;
    }

    private function feeRows(string $reference): \Illuminate\Support\Collection
    {
        return DB::table('savings_transactions')
            ->where('reference', $reference)
            ->whereNull('deleted_at')
            ->get();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. Regression — existing product-scoped fee still fires as before
    // ─────────────────────────────────────────────────────────────────────────

    public function test_product_scoped_fee_still_deducts_on_outward_transfer(): void
    {
        SavingsProductFee::create([
            'savings_product_id' => self::PRODUCT_ID,
            'name'                => 'Processing Fee',
            'slug'                => 'processing-fee-product',
            'fee_type'            => 'flat',
            'fee_value'           => 100,
            'applies_to'          => 'outward_transfer',
            'is_active'           => true,
        ]);

        $balanceBefore = $this->freshBalance($this->savings);
        $ref           = 'TRF-REGRESSION-001';

        (new DeductTransactionFees())->handle(new TransferSucceeded(
            savings: $this->savings,
            borrower: $this->borrower,
            amount: 10_000.0,
            finalRef: $ref,
            savingsTransactionId: 999999,
        ));

        $feeRef = "FEE-{$ref}-" . SavingsProductFee::where('slug', 'processing-fee-product')->value('id');
        $rows   = $this->feeRows($feeRef);

        $this->assertCount(1, $rows);
        $this->assertSame('transaction_fee', $rows->first()->category);
        $this->assertEqualsWithDelta($balanceBefore - 100, $this->freshBalance($this->savings), 0.01);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. New — borrower-scoped fee fires on outward transfer
    // ─────────────────────────────────────────────────────────────────────────

    public function test_borrower_scoped_fee_deducts_on_outward_transfer(): void
    {
        SavingsProductFee::create([
            'assignable_type' => 'borrower',
            'assignable_id'   => $this->borrower->id,
            'company_id'      => 1,
            'name'            => 'Borrower Service Fee',
            'slug'            => 'borrower-service-fee',
            'fee_type'        => 'flat',
            'fee_value'       => 250,
            'applies_to'      => 'outward_transfer',
            'is_active'       => true,
        ]);

        $balanceBefore = $this->freshBalance($this->savings);
        $ref           = 'TRF-BORROWER-001';

        (new DeductTransactionFees())->handle(new TransferSucceeded(
            savings: $this->savings,
            borrower: $this->borrower,
            amount: 10_000.0,
            finalRef: $ref,
            savingsTransactionId: 999999,
        ));

        $feeId  = SavingsProductFee::where('slug', 'borrower-service-fee')->value('id');
        $feeRef = "FEE-{$ref}-{$feeId}";
        $rows   = $this->feeRows($feeRef);

        $this->assertCount(1, $rows);
        $this->assertEqualsWithDelta($balanceBefore - 250, $this->freshBalance($this->savings), 0.01);
    }

    public function test_borrower_scoped_fee_deducts_on_inward_transfer(): void
    {
        SavingsProductFee::create([
            'assignable_type' => 'borrower',
            'assignable_id'   => $this->borrower->id,
            'company_id'      => 1,
            'name'            => 'Borrower Inward Fee',
            'slug'            => 'borrower-inward-fee',
            'fee_type'        => 'flat',
            'fee_value'       => 50,
            'applies_to'      => 'inward_transfer',
            'is_active'       => true,
        ]);

        $balanceBefore = $this->freshBalance($this->savings);
        $ref           = 'NIBSS-BORROWER-001';

        (new DeductInwardFees())->handle(new NibssInflowSucceeded(
            borrower: $this->borrower,
            savings: $this->savings,
            amount: 5_000.0,
            txnRef: $ref,
            senderName: 'Sender',
            senderBank: 'Test Bank',
        ));

        $feeId  = SavingsProductFee::where('slug', 'borrower-inward-fee')->value('id');
        $feeRef = "FEE-NIBSS-{$ref}-{$feeId}";
        $rows   = $this->feeRows($feeRef);

        $this->assertCount(1, $rows);
        $this->assertEqualsWithDelta($balanceBefore - 50, $this->freshBalance($this->savings), 0.01);
    }

    public function test_borrower_scoped_fee_deducts_on_card_purchase(): void
    {
        SavingsProductFee::create([
            'assignable_type' => 'borrower',
            'assignable_id'   => $this->borrower->id,
            'company_id'      => 1,
            'name'            => 'Borrower Card Fee',
            'slug'            => 'borrower-card-fee',
            'fee_type'        => 'flat',
            'fee_value'       => 30,
            'applies_to'      => 'card_purchase',
            'is_active'       => true,
        ]);

        $balanceBefore = $this->freshBalance($this->savings);
        $ref           = 'CARD-BORROWER-001';

        (new DeductCardPurchaseFees())->handle(new CardPurchaseSucceeded(
            savings: $this->savings,
            borrower: $this->borrower,
            amount: 2_000.0,
            reference: $ref,
            savingsTransactionId: 999999,
            companyId: 1,
        ));

        $feeId  = SavingsProductFee::where('slug', 'borrower-card-fee')->value('id');
        $feeRef = "FEE-CARD-{$ref}-{$feeId}";
        $rows   = $this->feeRows($feeRef);

        $this->assertCount(1, $rows);
        $this->assertEqualsWithDelta($balanceBefore - 30, $this->freshBalance($this->savings), 0.01);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. Isolation — a fee assigned to someone/something else must not fire
    // ─────────────────────────────────────────────────────────────────────────

    public function test_borrower_scoped_fee_does_not_fire_for_a_different_borrower(): void
    {
        SavingsProductFee::create([
            'assignable_type' => 'borrower',
            'assignable_id'   => $this->otherBorrower->id, // NOT $this->borrower
            'company_id'      => 1,
            'name'            => 'Other Borrower Fee',
            'slug'            => 'other-borrower-fee',
            'fee_type'        => 'flat',
            'fee_value'       => 999,
            'applies_to'      => 'outward_transfer',
            'is_active'       => true,
        ]);

        $balanceBefore = $this->freshBalance($this->savings);
        $ref           = 'TRF-ISOLATION-001';

        (new DeductTransactionFees())->handle(new TransferSucceeded(
            savings: $this->savings,
            borrower: $this->borrower,
            amount: 10_000.0,
            finalRef: $ref,
            savingsTransactionId: 999999,
        ));

        // Balance unchanged — the other borrower's fee must not have fired.
        $this->assertEqualsWithDelta($balanceBefore, $this->freshBalance($this->savings), 0.01);
    }

    public function test_product_scoped_fee_on_another_product_does_not_fire(): void
    {
        SavingsProductFee::create([
            'savings_product_id' => self::OTHER_PRODUCT_ID, // NOT self::PRODUCT_ID
            'name'                => 'Other Product Fee',
            'slug'                => 'other-product-fee',
            'fee_type'            => 'flat',
            'fee_value'           => 999,
            'applies_to'          => 'outward_transfer',
            'is_active'           => true,
        ]);

        $balanceBefore = $this->freshBalance($this->savings);

        (new DeductTransactionFees())->handle(new TransferSucceeded(
            savings: $this->savings,
            borrower: $this->borrower,
            amount: 10_000.0,
            finalRef: 'TRF-ISOLATION-002',
            savingsTransactionId: 999999,
        ));

        $this->assertEqualsWithDelta($balanceBefore, $this->freshBalance($this->savings), 0.01);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. Idempotency — replaying the same reference does not double-charge
    // ─────────────────────────────────────────────────────────────────────────

    public function test_borrower_scoped_fee_is_not_double_charged_on_replay(): void
    {
        SavingsProductFee::create([
            'assignable_type' => 'borrower',
            'assignable_id'   => $this->borrower->id,
            'company_id'      => 1,
            'name'            => 'Replay Fee',
            'slug'            => 'replay-fee',
            'fee_type'        => 'flat',
            'fee_value'       => 75,
            'applies_to'      => 'outward_transfer',
            'is_active'       => true,
        ]);

        $balanceBefore = $this->freshBalance($this->savings);
        $ref           = 'TRF-REPLAY-001';

        $event = new TransferSucceeded(
            savings: $this->savings,
            borrower: $this->borrower,
            amount: 10_000.0,
            finalRef: $ref,
            savingsTransactionId: 999999,
        );

        (new DeductTransactionFees())->handle($event);
        (new DeductTransactionFees())->handle($event);

        $feeId  = SavingsProductFee::where('slug', 'replay-fee')->value('id');
        $feeRef = "FEE-{$ref}-{$feeId}";

        $this->assertCount(1, $this->feeRows($feeRef));
        $this->assertEqualsWithDelta($balanceBefore - 75, $this->freshBalance($this->savings), 0.01);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. Both kinds fire together without interfering
    // ─────────────────────────────────────────────────────────────────────────

    public function test_product_scoped_and_borrower_scoped_fees_both_fire_independently(): void
    {
        SavingsProductFee::create([
            'savings_product_id' => self::PRODUCT_ID,
            'name'                => 'Combo Product Fee',
            'slug'                => 'combo-product-fee',
            'fee_type'            => 'flat',
            'fee_value'           => 100,
            'applies_to'          => 'outward_transfer',
            'is_active'           => true,
        ]);
        SavingsProductFee::create([
            'assignable_type' => 'borrower',
            'assignable_id'   => $this->borrower->id,
            'company_id'      => 1,
            'name'            => 'Combo Borrower Fee',
            'slug'            => 'combo-borrower-fee',
            'fee_type'        => 'flat',
            'fee_value'       => 50,
            'applies_to'      => 'outward_transfer',
            'is_active'       => true,
        ]);

        $balanceBefore = $this->freshBalance($this->savings);
        $ref           = 'TRF-COMBO-001';

        (new DeductTransactionFees())->handle(new TransferSucceeded(
            savings: $this->savings,
            borrower: $this->borrower,
            amount: 10_000.0,
            finalRef: $ref,
            savingsTransactionId: 999999,
        ));

        $this->assertEqualsWithDelta($balanceBefore - 150, $this->freshBalance($this->savings), 0.01);

        $productFeeId  = SavingsProductFee::where('slug', 'combo-product-fee')->value('id');
        $borrowerFeeId = SavingsProductFee::where('slug', 'combo-borrower-fee')->value('id');

        $this->assertCount(1, $this->feeRows("FEE-{$ref}-{$productFeeId}"));
        $this->assertCount(1, $this->feeRows("FEE-{$ref}-{$borrowerFeeId}"));
    }
}

<?php

namespace Tests\Feature\Bills;

use App\Models\AccountGlMapping;
use App\Models\Savings;
use Illuminate\Support\Facades\DB;
use App\Services\Bills\BillProviderBalanceService;
use App\Services\Bills\BillsService;
use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\WhatsApp\Actions\BuyAirtimeAction;
use App\Services\WhatsApp\Actions\BuyDataAction;
use App\Services\WhatsApp\Actions\BuyCableTvAction;
use App\Services\WhatsApp\Actions\BuyElectricityAction;

/**
 * Integration tests verifying that every bill purchase action:
 *   1. Debits the savings balance by the exact purchase amount
 *   2. Creates a savings_transaction debit record
 *   3. Does NOT alter the balance on provider failure (rollback)
 *   4. Prevents overdraft when balance is re-checked at execution time
 *
 * These tests let SavingsLedgerService run for real, requiring the
 * full fixture set: savings GL mapping + bill provider GL mapping.
 */
class BillsLedgerIntegrityTest extends BillsActionTestCase
{
    protected function setUpSavingsGlMapping(int $savingsProductId = 1): AccountGlMapping
    {
        $coaId = \DB::table('chart_of_accounts')->insertGetId([
            'name'          => 'Savings Control GL',
            'code'          => 'SAV-GL-' . $savingsProductId,
            'type'          => 'Asset',
            'group'         => 'ASSET',
            'cash_flow_type'=> 'operating',
            'company_id'    => 1,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return AccountGlMapping::create([
            'product_type' => 'savings',
            'product_id'   => $savingsProductId,
            'control_gl'   => $coaId,
            'company_id'   => 1,
            'branch_id'    => 1,
        ]);
    }

    protected function makeProviderAndMappingWithRealCoa(float $balance = 500000.0): array
    {
        $provider = $this->makeBillProvider($balance);

        $coaId = \DB::table('chart_of_accounts')->insertGetId([
            'name'          => 'Bills Payable GL',
            'code'          => 'BILL-GL-' . $provider->id,
            'type'          => 'Liability',
            'group'         => 'LIAB',
            'cash_flow_type'=> 'operating',
            'company_id'    => 1,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        $mapping = AccountGlMapping::create([
            'product_type' => 'bills_payment',
            'product_id'   => $provider->id,
            'control_gl'   => $coaId,
            'company_id'   => 1,
            'branch_id'    => 1,
        ]);

        return [$provider, $mapping];
    }

    // ── Airtime ───────────────────────────────────────────────────────────────

    public function test_airtime_purchase_reduces_available_balance_by_exact_amount(): void
    {
        $this->setUpSavingsGlMapping();
        [$provider] = $this->makeProviderAndMappingWithRealCoa();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $this->mock(BillsService::class)
            ->shouldReceive('buy_airtime')
            ->once()
            ->andReturn($this->airtimeSuccessResponse());

        $this->mock(BillProviderBalanceService::class)
            ->shouldReceive('recordSuccessfulPurchase')
            ->andReturnNull();

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::Executing);

        app(BuyAirtimeAction::class)->execute($this->makeContext($session, BotIntent::BuyAirtime));

        $savings->refresh();
        $this->assertEquals(4800.0, (float) $savings->available_balance);
    }

    public function test_airtime_purchase_creates_debit_savings_transaction(): void
    {
        $this->setUpSavingsGlMapping();
        [$provider] = $this->makeProviderAndMappingWithRealCoa();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $this->mock(BillsService::class)
            ->shouldReceive('buy_airtime')
            ->andReturn($this->airtimeSuccessResponse());

        $this->mock(BillProviderBalanceService::class)
            ->shouldReceive('recordSuccessfulPurchase')
            ->andReturnNull();

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::Executing);

        app(BuyAirtimeAction::class)->execute($this->makeContext($session, BotIntent::BuyAirtime));

        $this->assertDatabaseHas('savings_transactions', [
            'savings_id' => $savings->id,
            'status_id'  => 'successful',
        ]);
        $this->assertDatabaseMissing('savings_transactions', [
            'savings_id' => $savings->id,
            'debit'      => null,
        ]);
    }

    // ── Data ─────────────────────────────────────────────────────────────────

    public function test_data_purchase_reduces_balance_by_exact_amount(): void
    {
        $this->setUpSavingsGlMapping();
        [$provider] = $this->makeProviderAndMappingWithRealCoa();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $this->mock(BillsService::class)
            ->shouldReceive('data')
            ->andReturn($this->dataSuccessResponse());

        $this->mock(BillProviderBalanceService::class)
            ->shouldReceive('recordSuccessfulPurchase')
            ->andReturnNull();

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 500,
            'tariffTypeId' => 'MTN1GB',
            'data_plan'    => 'MTN 1GB',
        ], BotState::Executing);

        app(BuyDataAction::class)->execute($this->makeContext($session, BotIntent::BuyData));

        $savings->refresh();
        $this->assertEquals(4500.0, (float) $savings->available_balance);
    }

    // ── Cable TV ─────────────────────────────────────────────────────────────

    public function test_cable_purchase_reduces_balance_by_exact_amount(): void
    {
        $this->setUpSavingsGlMapping();
        [$provider] = $this->makeProviderAndMappingWithRealCoa();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 10000);

        $this->mock(BillsService::class)
            ->shouldReceive('cable')
            ->andReturn($this->cableSuccessResponse());

        $this->mock(BillProviderBalanceService::class)
            ->shouldReceive('recordSuccessfulPurchase')
            ->andReturnNull();

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'smartcard_number' => '1234567890',
            'disco'            => 'DSTV',
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
            'phone'            => '08031234567',
        ], BotState::Executing);

        app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $savings->refresh();
        $this->assertEquals(5000.0, (float) $savings->available_balance);
    }

    // ── Electricity ───────────────────────────────────────────────────────────

    public function test_electricity_purchase_reduces_balance_and_creates_transaction(): void
    {
        $this->setUpSavingsGlMapping();
        [$provider] = $this->makeProviderAndMappingWithRealCoa();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 10000);

        $this->mock(BillsService::class)
            ->shouldReceive('buy_electricity')
            ->andReturn($this->electricitySuccessResponse());

        $this->mock(BillProviderBalanceService::class)
            ->shouldReceive('recordSuccessfulPurchase')
            ->andReturnNull();

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'meter_number'  => '45671234001',
            'disco'         => 'EKEDC',
            'meter_type'    => 'PREPAID',
            'phone'         => '08031234567',
            'amount'        => 5000,
            'customer_name' => 'Jane Doe',
        ], BotState::Executing);

        app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $savings->refresh();
        $this->assertEquals(5000.0, (float) $savings->available_balance);

        $this->assertDatabaseHas('savings_transactions', [
            'savings_id' => $savings->id,
            'status_id'  => 'successful',
        ]);
    }

    // ── Rollback on failure ───────────────────────────────────────────────────

    public function test_airtime_failure_does_not_alter_balance(): void
    {
        $this->setUpSavingsGlMapping();
        [$provider] = $this->makeProviderAndMappingWithRealCoa();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $this->mock(BillsService::class)
            ->shouldReceive('buy_airtime')
            ->andReturn($this->providerFailedResponse('Network error'));

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::Executing);

        app(BuyAirtimeAction::class)->execute($this->makeContext($session, BotIntent::BuyAirtime));

        $savings->refresh();
        $this->assertEquals(5000.0, (float) $savings->available_balance, 'Balance must not change on provider failure');

        $this->assertDatabaseMissing('savings_transactions', [
            'savings_id' => $savings->id,
        ]);
    }

    public function test_electricity_failure_does_not_alter_balance(): void
    {
        $this->setUpSavingsGlMapping();
        [$provider] = $this->makeProviderAndMappingWithRealCoa();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 10000);

        $this->mock(BillsService::class)
            ->shouldReceive('buy_electricity')
            ->andReturn(['status' => 'error', 'message' => 'Meter inactive']);

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'meter_number' => '45671234001',
            'disco'        => 'EKEDC',
            'meter_type'   => 'PREPAID',
            'phone'        => '08031234567',
            'amount'       => 5000,
        ], BotState::Executing);

        app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $savings->refresh();
        $this->assertEquals(10000.0, (float) $savings->available_balance, 'Balance must not change on electricity failure');
    }

    // ── Race-condition guard (balance re-checked at execute) ──────────────────

    public function test_execute_rejects_if_balance_fell_between_confirm_and_execute(): void
    {
        [$provider] = $this->makeProviderAndMappingWithRealCoa();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 150); // originally sufficient

        // Simulate race: another request drained balance to ₦50 before execution
        Savings::withoutBalanceGuard(function () use ($savings) {
            $savings->available_balance = 50;
            $savings->save();
        });

        // Resolver returns the refreshed (low-balance) savings
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200, // now exceeds balance
        ], BotState::Executing);

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session, BotIntent::BuyAirtime));

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }
}

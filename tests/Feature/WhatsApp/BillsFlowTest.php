<?php

namespace Tests\Feature\WhatsApp;

use App\Services\Bills\BillProviderBalanceService;
use App\Services\Bills\BillsService;
use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\WhatsApp\Actions\BuyAirtimeAction;
use App\Services\WhatsApp\Actions\BuyDataAction;
use App\Services\WhatsApp\Actions\BuyCableTvAction;
use App\Services\WhatsApp\Actions\BuyElectricityAction;

class BillsFlowTest extends WhatsAppTestCase
{
    // ── Airtime ───────────────────────────────────────────────────────────────

    public function test_airtime_collect_prompts_for_phone_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'network' => 'mtn',
            'amount'  => 200,
            // phone_number missing
        ], BotState::CollectingDetails);

        $result = app(BuyAirtimeAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyAirtime)
        );

        $this->assertStringContainsStringIgnoringCase('phone', $result->reply);
    }

    public function test_airtime_collect_prompts_for_amount_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            // amount missing
        ], BotState::CollectingDetails);

        $result = app(BuyAirtimeAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyAirtime)
        );

        // Action asks "How much airtime would you like to buy?"
        $this->assertStringContainsStringIgnoringCase('much', $result->reply);
    }

    public function test_airtime_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::AwaitingConfirmation);

        $result = app(BuyAirtimeAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyAirtime)
        );

        $this->assertStringContainsString('6-digit', $result->reply);
    }

    public function test_airtime_execute_returns_success_reply(): void
    {
        $this->makeProviderAndMapping();
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);
        $this->mockLedger();

        $this->mock(BillProviderBalanceService::class, fn ($m) =>
            $m->shouldReceive('recordSuccessfulPurchase')->andReturnNull()
        );

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('buy_airtime')->andReturn([
                'status'          => '2000',
                'response'        => 'Success',
                'referenceNumber' => 'BP-WA-AIR-001',
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::Executing);

        $result = app(BuyAirtimeAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyAirtime)
        );

        $this->assertStringContainsString('200.00', $result->reply);
    }

    public function test_airtime_execute_rejects_insufficient_balance(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 50); // only ₦50
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::Executing);

        $result = app(BuyAirtimeAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyAirtime)
        );

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }

    public function test_airtime_guard_returns_identity_prompt_when_no_borrower(): void
    {
        $session              = $this->makeSession(null);
        $session->borrower_id = null;

        $result = app(BuyAirtimeAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyAirtime)
        );

        $this->assertStringContainsString('registered', $result->reply);
    }

    // ── Data ──────────────────────────────────────────────────────────────────

    public function test_data_collect_prompts_for_network_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '07001234567', // unrecognised prefix → no auto-detect
            'amount'       => 500,
            // network missing
        ], BotState::CollectingDetails);

        $result = app(BuyDataAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyData)
        );

        $this->assertStringContainsStringIgnoringCase('network', $result->reply);
    }

    public function test_data_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('get_data_plans')->andReturn([
                ['tariffTypeId' => 'MTN1GB', 'name' => 'MTN 1GB', 'amount' => 500],
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'tariffTypeId' => 'MTN1GB',
            'data_plan'    => 'MTN 1GB',
            'amount'       => 500,
        ], BotState::AwaitingConfirmation);

        $result = app(BuyDataAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyData)
        );

        $this->assertStringContainsString('6-digit', $result->reply);
    }

    public function test_data_execute_returns_success_reply(): void
    {
        $this->makeProviderAndMapping();
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);
        $this->mockLedger();

        $this->mock(BillProviderBalanceService::class, fn ($m) =>
            $m->shouldReceive('recordSuccessfulPurchase')->andReturnNull()
        );

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('data')->andReturn([
                'status'          => '2000',
                'response'        => 'Success',
                'referenceNumber' => 'BP-WA-DAT-001',
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'tariffTypeId' => 'MTN1GB',
            'data_plan'    => 'MTN 1GB',
            'amount'       => 500,
        ], BotState::Executing);

        $result = app(BuyDataAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyData)
        );

        $this->assertStringContainsString('500.00', $result->reply);
    }

    public function test_data_execute_rejects_insufficient_balance(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 100); // not enough for 500
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'tariffTypeId' => 'MTN1GB',
            'amount'       => 500,
        ], BotState::Executing);

        $result = app(BuyDataAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyData)
        );

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }

    // ── Cable TV ──────────────────────────────────────────────────────────────

    public function test_cable_collect_prompts_for_smartcard_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'disco'  => 'DSTV',
            'amount' => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyCableTvAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyCableTv)
        );

        $this->assertStringContainsStringIgnoringCase('smartcard', $result->reply);
    }

    public function test_cable_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower->id, [
            'smartcard_number' => '1234567890',
            'disco'            => 'DSTV',
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
            'phone'            => '08031234567',
        ], BotState::AwaitingConfirmation);

        $result = app(BuyCableTvAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyCableTv)
        );

        $this->assertStringContainsString('6-digit', $result->reply);
    }

    public function test_cable_execute_returns_success_reply(): void
    {
        $this->makeProviderAndMapping();
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockLedger();

        $this->mock(BillProviderBalanceService::class, fn ($m) =>
            $m->shouldReceive('recordSuccessfulPurchase')->andReturnNull()
        );

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('cable')->andReturn([
                'status'          => '2000',
                'response'        => 'Success',
                'referenceNumber' => 'BP-WA-CAB-001',
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'smartcard_number' => '1234567890',
            'disco'            => 'DSTV',
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
            'phone'            => '08031234567',
        ], BotState::Executing);

        $result = app(BuyCableTvAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyCableTv)
        );

        $this->assertStringContainsString('5,000.00', $result->reply);
    }

    public function test_cable_execute_failure_returns_error_reply(): void
    {
        $this->makeProviderAndMapping();
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockLedger();

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('cable')->andReturn([
                'status'  => 'error',
                'message' => 'Smartcard not found',
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'smartcard_number' => '9999999999',
            'disco'            => 'DSTV',
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
            'phone'            => '08031234567',
        ], BotState::Executing);

        $result = app(BuyCableTvAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyCableTv)
        );

        $this->assertStringContainsString('failed', strtolower($result->reply));
    }

    // ── Electricity ───────────────────────────────────────────────────────────

    public function test_electricity_collect_prompts_for_meter_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'disco'  => 'EKEDC',
            'amount' => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsStringIgnoringCase('meter', $result->reply);
    }

    public function test_electricity_collect_does_meter_lookup_when_all_details_present(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('name_lookup')->once()->andReturn([
                'status' => 'Success',
                'data'   => [
                    'customerName'    => 'Jane Doe',
                    'customerAddress' => '5 Eko Street, Lagos',
                    'meterNumber'     => '45671234001',
                    'minimumAmount'   => 100,
                ],
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'meter_number' => '45671234001',
            'disco'        => 'EKEDC',
            'meter_type'   => 'PREPAID',
            'phone'        => '08031234567',
            'amount'       => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsStringIgnoringCase('Jane Doe', $result->reply);
    }

    public function test_electricity_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower->id, [
            'meter_number'  => '45671234001',
            'disco'         => 'EKEDC',
            'meter_type'    => 'PREPAID',
            'phone'         => '08031234567',
            'amount'        => 5000,
            'customer_name' => 'Jane Doe',
        ], BotState::AwaitingConfirmation);

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsString('6-digit', $result->reply);
        $this->assertStringContainsString('45671234001', $result->reply);
    }

    public function test_electricity_execute_returns_token_and_units(): void
    {
        $this->makeProviderAndMapping();
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockLedger();

        $this->mock(BillProviderBalanceService::class, fn ($m) =>
            $m->shouldReceive('recordSuccessfulPurchase')->andReturnNull()
        );

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('buy_electricity')->andReturn([
                'status'  => 'success',
                'message' => 'Electricity purchase successful',
                'data'    => [
                    'transaction_reference' => 'BP-WA-ELC-001',
                    'order_id'              => 'WA-ELC-TEST',
                    'token'                 => '1234-5678-9012-3456',
                    'units'                 => '12.50',
                ],
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'meter_number'  => '45671234001',
            'disco'         => 'EKEDC',
            'meter_type'    => 'PREPAID',
            'phone'         => '08031234567',
            'amount'        => 5000,
            'customer_name' => 'Jane Doe',
        ], BotState::Executing);

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsString('5,000.00', $result->reply);
        $this->assertStringContainsString('1234-5678-9012-3456', $result->reply);
        $this->assertStringContainsString('12.50', $result->reply);
    }

    public function test_electricity_execute_rejects_insufficient_balance(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 200); // below 5000
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'meter_number'  => '45671234001',
            'disco'         => 'EKEDC',
            'meter_type'    => 'PREPAID',
            'phone'         => '08031234567',
            'amount'        => 5000,
            'customer_name' => 'Jane Doe',
        ], BotState::Executing);

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }

    public function test_electricity_guard_returns_identity_prompt_when_no_borrower(): void
    {
        $session              = $this->makeSession(null);
        $session->borrower_id = null;

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsString('registered', $result->reply);
    }
}

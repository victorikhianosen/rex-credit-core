<?php

namespace Tests\Feature\InAppBot;

use App\Services\Bills\BillProviderBalanceService;
use App\Services\Bills\BillsService;
use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\WhatsApp\Actions\BuyAirtimeAction;
use App\Services\WhatsApp\Actions\BuyDataAction;
use App\Services\WhatsApp\Actions\BuyCableTvAction;
use App\Services\WhatsApp\Actions\BuyElectricityAction;

class BillsFlowTest extends InAppBotTestCase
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
        ], BotState::CollectingDetails);

        $result = app(BuyAirtimeAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyAirtime)
        );

        $this->assertStringContainsStringIgnoringCase('phone', $result->reply);
    }

    public function test_airtime_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '09031234567',
            'network'      => 'airtel',
            'amount'       => 300,
        ], BotState::AwaitingConfirmation);

        $result = app(BuyAirtimeAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyAirtime)
        );

        $this->assertStringContainsString('6-digit', $result->reply);
    }

    public function test_airtime_execute_returns_success_reply(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);
        $this->mockLedger();
        $this->mockProviderBalance();
        $this->makeProviderAndMapping();

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('buy_airtime')->andReturn([
                'status'          => '2000',
                'response'        => 'Success',
                'referenceNumber' => 'BP-IA-AIR-001',
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '09031234567',
            'network'      => 'airtel',
            'amount'       => 300,
        ], BotState::Executing);

        $result = app(BuyAirtimeAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyAirtime)
        );

        $this->assertStringContainsString('300.00', $result->reply);
    }

    public function test_airtime_execute_rejects_insufficient_balance(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 50);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '09031234567',
            'network'      => 'airtel',
            'amount'       => 300,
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

    public function test_data_execute_returns_success_reply(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);
        $this->mockLedger();
        $this->mockProviderBalance();
        $this->makeProviderAndMapping();

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('data')->andReturn([
                'status'          => '2000',
                'response'        => 'Success',
                'referenceNumber' => 'BP-IA-DAT-001',
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '09031234567',
            'network'      => 'airtel',
            'tariffTypeId' => 'AIRTEL1GB',
            'data_plan'    => 'Airtel 1GB',
            'amount'       => 500,
        ], BotState::Executing);

        $result = app(BuyDataAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyData)
        );

        $this->assertStringContainsString('500.00', $result->reply);
    }

    public function test_data_collect_prompts_for_plan_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('get_data_plans')->andReturn([
                ['tariffTypeId' => 'AIRTEL500MB', 'name' => 'Airtel 500MB', 'amount' => 300],
                ['tariffTypeId' => 'AIRTEL1GB', 'name' => 'Airtel 1GB', 'amount' => 500],
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'phone_number' => '09031234567',
            'network'      => 'airtel',
            // tariffTypeId missing
        ], BotState::CollectingDetails);

        $result = app(BuyDataAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyData)
        );

        $this->assertStringContainsStringIgnoringCase('plan', $result->reply);
    }

    // ── Cable TV ──────────────────────────────────────────────────────────────

    public function test_cable_execute_returns_success_reply(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockLedger();
        $this->mockProviderBalance();
        $this->makeProviderAndMapping();

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('cable')->andReturn([
                'status'          => '2000',
                'response'        => 'Success',
                'referenceNumber' => 'BP-IA-CAB-001',
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'smartcard_number' => '5544332211',
            'disco'            => 'GOTV',
            'tariff_class'     => 'GoTV Max',
            'amount'           => 4850,
            'phone'            => '09031234567',
        ], BotState::Executing);

        $result = app(BuyCableTvAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyCableTv)
        );

        $this->assertStringContainsString('4,850.00', $result->reply);
    }

    public function test_cable_collect_prompts_for_disco_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'smartcard_number' => '5544332211',
            // disco missing
            'amount'           => 4850,
        ], BotState::CollectingDetails);

        $result = app(BuyCableTvAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyCableTv)
        );

        $this->assertStringContainsStringIgnoringCase('DSTV', $result->reply);
    }

    public function test_cable_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower->id, [
            'smartcard_number' => '5544332211',
            'disco'            => 'GOTV',
            'tariff_class'     => 'GoTV Max',
            'amount'           => 4850,
            'phone'            => '09031234567',
        ], BotState::AwaitingConfirmation);

        $result = app(BuyCableTvAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyCableTv)
        );

        $this->assertStringContainsString('6-digit', $result->reply);
    }

    // ── Electricity ───────────────────────────────────────────────────────────

    public function test_electricity_execute_returns_token_and_units(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockLedger();
        $this->mockProviderBalance();
        $this->makeProviderAndMapping();

        $this->mock(BillsService::class, fn ($m) =>
            $m->shouldReceive('buy_electricity')->andReturn([
                'status'  => 'success',
                'message' => 'Electricity purchase successful',
                'data'    => [
                    'transaction_reference' => 'BP-IA-ELC-001',
                    'order_id'              => 'IA-ELC-TEST',
                    'token'                 => '9876-5432-1098-7654',
                    'units'                 => '25.00',
                ],
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'meter_number'  => '12345678901',
            'disco'         => 'IKEDC',
            'meter_type'    => 'PREPAID',
            'phone'         => '09031234567',
            'amount'        => 5000,
            'customer_name' => 'Chidi Okafor',
        ], BotState::Executing);

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsString('5,000.00', $result->reply);
        $this->assertStringContainsString('9876-5432-1098-7654', $result->reply);
        $this->assertStringContainsString('25.00', $result->reply);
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
                    'customerName'    => 'Chidi Okafor',
                    'customerAddress' => '10 Aba Road, Port Harcourt',
                    'meterNumber'     => '12345678901',
                    'minimumAmount'   => 100,
                ],
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'meter_number' => '12345678901',
            'disco'        => 'IKEDC',
            'meter_type'   => 'PREPAID',
            'phone'        => '09031234567',
            'amount'       => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsStringIgnoringCase('Chidi Okafor', $result->reply);
    }

    public function test_electricity_execute_rejects_insufficient_balance(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 200);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'meter_number'  => '12345678901',
            'disco'         => 'IKEDC',
            'meter_type'    => 'PREPAID',
            'phone'         => '09031234567',
            'amount'        => 5000,
            'customer_name' => 'Chidi Okafor',
        ], BotState::Executing);

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }

    public function test_electricity_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower->id, [
            'meter_number'  => '12345678901',
            'disco'         => 'IKEDC',
            'meter_type'    => 'PREPAID',
            'phone'         => '09031234567',
            'amount'        => 5000,
            'customer_name' => 'Chidi Okafor',
        ], BotState::AwaitingConfirmation);

        $result = app(BuyElectricityAction::class)->execute(
            $this->makeContext($session, BotIntent::BuyElectricity)
        );

        $this->assertStringContainsString('6-digit', $result->reply);
        $this->assertStringContainsString('12345678901', $result->reply);
    }
}

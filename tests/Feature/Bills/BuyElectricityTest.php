<?php

namespace Tests\Feature\Bills;

use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\WhatsApp\Actions\BuyElectricityAction;

class BuyElectricityTest extends BillsActionTestCase
{
    // ── Action — happy path ──────────────────────────────────────────────────

    public function test_happy_path_returns_token_and_units_in_reply(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 10000);

        $this->mockBillsService('buy_electricity', $this->electricitySuccessResponse());
        $this->mockResolver($savings);
        $this->mockProviderBalance();
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'meter_number'  => '45671234001',
            'disco'         => 'EKEDC',
            'meter_type'    => 'PREPAID',
            'phone'         => '08031234567',
            'amount'        => 5000,
            'customer_name' => 'Jane Doe',
        ], BotState::Executing);

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $this->assertStringContainsString('5,000.00', $result->reply);
        $this->assertStringContainsString('1234-5678-9012-3456', $result->reply); // token
        $this->assertStringContainsString('12.50', $result->reply);               // units
    }

    public function test_electricity_payload_includes_meter_and_disco(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 10000);

        $mock = $this->mock(\App\Services\Bills\BillsService::class);
        $mock->shouldReceive('buy_electricity')
            ->once()
            ->with(\Mockery::on(fn ($p) =>
                ($p['meter_number'] ?? '') === '45671234001' &&
                ($p['disco']        ?? '') === 'EKEDC'
            ))
            ->andReturn($this->electricitySuccessResponse());

        $this->mockResolver($savings);
        $this->mockProviderBalance();
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'meter_number'  => '45671234001',
            'disco'         => 'EKEDC',
            'meter_type'    => 'PREPAID',
            'phone'         => '08031234567',
            'amount'        => 5000,
        ], BotState::Executing);

        app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));
    }

    // ── Action — guard checks ────────────────────────────────────────────────

    public function test_returns_identity_prompt_when_no_borrower_in_session(): void
    {
        $session              = $this->makeSession($this->makeBorrower());
        $session->borrower_id = null;

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $this->assertStringContainsString('registered', $result->reply);
    }

    public function test_insufficient_balance_returns_failed(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 200);

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'meter_number' => '45671234001',
            'disco'        => 'EKEDC',
            'amount'       => 5000,
            'phone'        => '08031234567',
        ], BotState::Executing);

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }

    public function test_provider_failure_returns_failed_reply(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 10000);

        $this->mockBillsService('buy_electricity', [
            'status'  => 'error',
            'message' => 'Meter not active',
        ]);
        $this->mockResolver($savings);
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'meter_number' => '45671234001',
            'disco'        => 'EKEDC',
            'meter_type'   => 'PREPAID',
            'phone'        => '08031234567',
            'amount'       => 5000,
        ], BotState::Executing);

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $this->assertStringContainsString('failed', strtolower($result->reply));
    }

    // ── Action — collect phase ───────────────────────────────────────────────

    public function test_collect_prompts_for_meter_number_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'disco'  => 'EKEDC',
            'amount' => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $this->assertStringContainsStringIgnoringCase('meter', $result->reply);
    }

    public function test_collect_prompts_for_disco_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'meter_number' => '45671234001',
            // no disco
            'amount'       => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $this->assertStringContainsStringIgnoringCase('EKEDC', $result->reply);
    }

    public function test_collect_prompts_for_amount_when_below_minimum(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'meter_number' => '45671234001',
            'disco'        => 'EKEDC',
            'amount'       => 50, // below ₦100 minimum
        ], BotState::CollectingDetails);

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $this->assertStringContainsString('100', $result->reply);
    }

    public function test_meter_lookup_called_before_confirmation(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $mockBills = $this->mock(\App\Services\Bills\BillsService::class);
        $mockBills->shouldReceive('name_lookup')
            ->once()
            ->andReturn($this->meterLookupSuccessResponse());

        $session = $this->makeSession($borrower, [
            'meter_number' => '45671234001',
            'disco'        => 'EKEDC',
            'meter_type'   => 'PREPAID',
            'phone'        => '08031234567',
            'amount'       => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        // After successful lookup, shows summary with customer name
        $this->assertStringContainsStringIgnoringCase('Jane Doe', $result->reply);
    }

    public function test_meter_lookup_failure_prompts_retry(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $mockBills = $this->mock(\App\Services\Bills\BillsService::class);
        $mockBills->shouldReceive('name_lookup')
            ->once()
            ->andReturn(['status' => 'Failed', 'message' => 'Invalid meter number']);

        $session = $this->makeSession($borrower, [
            'meter_number' => '00000000000',
            'disco'        => 'EKEDC',
            'meter_type'   => 'PREPAID',
            'phone'        => '08031234567',
            'amount'       => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $this->assertStringContainsStringIgnoringCase('invalid', $result->reply);
    }

    // ── Action — OTP ─────────────────────────────────────────────────────────

    public function test_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower, [
            'meter_number' => '45671234001',
            'disco'        => 'EKEDC',
            'meter_type'   => 'PREPAID',
            'phone'        => '08031234567',
            'amount'       => 5000,
        ], BotState::AwaitingConfirmation);

        $result = app(BuyElectricityAction::class)->execute($this->makeContext($session, BotIntent::BuyElectricity));

        $this->assertStringContainsString('6-digit', $result->reply);
        $this->assertStringContainsString('45671234001', $result->reply);
    }
}

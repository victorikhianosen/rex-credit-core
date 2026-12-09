<?php

namespace Tests\Feature\Bills;

use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\WhatsApp\Actions\BuyDataAction;

class BuyDataTest extends BillsActionTestCase
{
    // ── Action — happy path ──────────────────────────────────────────────────

    public function test_happy_path_executes_data_purchase_and_returns_success(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $this->mockBillsService('data', $this->dataSuccessResponse());
        $this->mockResolver($savings);
        $this->mockProviderBalance();
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 500,
            'data_plan'    => 'MTN 1GB',
            'tariffTypeId' => 'MTN1GB',
        ], BotState::Executing);

        $result = app(BuyDataAction::class)->execute($this->makeContext($session, BotIntent::BuyData));

        $this->assertStringContainsString('500.00', $result->reply);
        $this->assertStringContainsString('08031234567', $result->reply);
    }

    public function test_data_provider_receives_tariff_id_in_payload(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $mock = $this->mock(\App\Services\Bills\BillsService::class);
        $mock->shouldReceive('data')
            ->once()
            ->with(\Mockery::on(fn ($p) =>
                ($p['tariffTypeId'] ?? '') === 'MTN1GB'
            ))
            ->andReturn($this->dataSuccessResponse());

        $this->mockResolver($savings);
        $this->mockProviderBalance();
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 500,
            'data_plan'    => 'MTN 1GB',
            'tariffTypeId' => 'MTN1GB',
        ], BotState::Executing);

        app(BuyDataAction::class)->execute($this->makeContext($session, BotIntent::BuyData));
    }

    // ── Action — guard checks ────────────────────────────────────────────────

    public function test_returns_identity_prompt_when_no_borrower_in_session(): void
    {
        $session              = $this->makeSession($this->makeBorrower());
        $session->borrower_id = null;

        $result = app(BuyDataAction::class)->execute($this->makeContext($session, BotIntent::BuyData));

        $this->assertStringContainsString('registered', $result->reply);
    }

    public function test_insufficient_balance_returns_failed(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 100);

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 1000,
            'tariffTypeId' => 'MTN1GB',
        ], BotState::Executing);

        $result = app(BuyDataAction::class)->execute($this->makeContext($session, BotIntent::BuyData));

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }

    public function test_provider_failure_returns_failed_reply(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $this->mockBillsService('data', $this->providerFailedResponse('Data purchase failed.'));
        $this->mockResolver($savings);
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 500,
            'tariffTypeId' => 'MTN1GB',
        ], BotState::Executing);

        $result = app(BuyDataAction::class)->execute($this->makeContext($session, BotIntent::BuyData));

        $this->assertStringContainsString('failed', strtolower($result->reply));
    }

    public function test_missing_tariff_id_triggers_plan_selection_message(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);

        $mockBills = $this->mock(\App\Services\Bills\BillsService::class);
        $mockBills->shouldReceive('get_data_plans')->andReturn([
            'data' => [
                ['name' => 'MTN 1GB', 'price' => 300, 'tarrifTypeId' => 'MTN1GB'],
                ['name' => 'MTN 2GB', 'price' => 500, 'tarrifTypeId' => 'MTN2GB'],
            ],
        ]);

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            // no tariffTypeId, no data_plan
        ], BotState::CollectingDetails);

        $result = app(BuyDataAction::class)->execute($this->makeContext($session, BotIntent::BuyData));

        $this->assertStringContainsStringIgnoringCase('plan', $result->reply);
    }

    // ── Action — collect phase ───────────────────────────────────────────────

    public function test_collect_prompts_for_phone_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'network'      => 'mtn',
            'tariffTypeId' => 'MTN1GB',
        ], BotState::CollectingDetails);

        $result = app(BuyDataAction::class)->execute($this->makeContext($session, BotIntent::BuyData));

        $this->assertStringContainsStringIgnoringCase('phone', $result->reply);
    }

    // ── Action — OTP / confirmation ──────────────────────────────────────────

    public function test_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 500,
            'data_plan'    => 'MTN 1GB',
            'tariffTypeId' => 'MTN1GB',
        ], BotState::AwaitingConfirmation);

        $result = app(BuyDataAction::class)->execute($this->makeContext($session, BotIntent::BuyData));

        $this->assertStringContainsString('6-digit', $result->reply);
    }
}

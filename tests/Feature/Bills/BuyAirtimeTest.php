<?php

namespace Tests\Feature\Bills;

use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\WhatsApp\Actions\BuyAirtimeAction;

/**
 * Tests the airtime purchase flow at both the bot-action layer (full logic,
 * mocked external provider) and the REST API layer (auth + validation only,
 * since BillsController instantiates BillsService directly via `new`).
 */
class BuyAirtimeTest extends BillsActionTestCase
{
    // ── Action — happy path ──────────────────────────────────────────────────

    public function test_happy_path_calls_provider_and_returns_success_reply(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $this->mockBillsService('buy_airtime', $this->airtimeSuccessResponse());
        $this->mockResolver($savings);
        $this->mockProviderBalance();
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::Executing);

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session, BotIntent::BuyAirtime));

        $this->assertStringContainsString('200.00', $result->reply);
        $this->assertStringContainsString('08031234567', $result->reply);
    }

    public function test_happy_path_provider_receives_correct_payload(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $mock = $this->mock(\App\Services\Bills\BillsService::class);
        $mock->shouldReceive('buy_airtime')
            ->once()
            ->with(\Mockery::on(fn ($p) =>
                $p['phone']   === '08031234567' &&
                $p['network'] === 'mtn' &&
                (float) $p['amount'] === 200.0
            ))
            ->andReturn($this->airtimeSuccessResponse());

        $this->mockResolver($savings);
        $this->mockProviderBalance();
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::Executing);

        app(BuyAirtimeAction::class)->execute($this->makeContext($session, BotIntent::BuyAirtime));
    }

    // ── Action — guard checks ────────────────────────────────────────────────

    public function test_returns_identity_prompt_when_session_has_no_borrower(): void
    {
        $session              = $this->makeSession($this->makeBorrower(), state: BotState::Idle);
        $session->borrower_id = null;

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session));

        $this->assertStringContainsString('registered', $result->reply);
    }

    public function test_returns_support_message_when_borrower_not_in_db(): void
    {
        $borrower            = $this->makeBorrower();
        $session             = $this->makeSession($borrower);
        $session->borrower_id = 999999;

        $this->mockResolver($this->makeSavings($borrower));

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session));

        $this->assertStringContainsString("couldn't find", $result->reply);
    }

    public function test_insufficient_savings_balance_on_execute_returns_failed(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 100); // only ₦100

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 500,
        ], BotState::Executing);

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session));

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }

    public function test_provider_failure_returns_failed_reply(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $this->mockBillsService('buy_airtime', $this->providerFailedResponse('Network timeout'));
        $this->mockResolver($savings);
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::Executing);

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session));

        $this->assertStringContainsString('failed', strtolower($result->reply));
    }

    // ── Action — collect phase ───────────────────────────────────────────────

    public function test_collect_prompts_for_phone_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'network' => 'mtn',
            'amount'  => 200,
        ], BotState::CollectingDetails);

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session));

        $this->assertStringContainsStringIgnoringCase('phone', $result->reply);
    }

    public function test_collect_prompts_for_amount_when_below_minimum(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 10, // below ₦50 minimum
        ], BotState::CollectingDetails);

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session));

        $this->assertStringContainsString('50', $result->reply);
    }

    public function test_auto_detects_mtn_network_from_0803_prefix(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567', // 0803 → MTN
            // no network set
            'amount'       => 200,
        ], BotState::CollectingDetails);

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session));

        // Network auto-detected; should not ask for network
        $this->assertStringNotContainsStringIgnoringCase('which network', $result->reply);
    }

    public function test_prompts_for_network_when_prefix_unrecognised(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'phone_number' => '07001234567', // 0700 → unrecognised
        ], BotState::CollectingDetails);

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session));

        $this->assertStringContainsStringIgnoringCase('network', $result->reply);
    }

    // ── Action — confirmation phase ──────────────────────────────────────────

    public function test_awaiting_confirmation_sends_otp_and_returns_otp_prompt(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 5000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower, [
            'phone_number' => '08031234567',
            'network'      => 'mtn',
            'amount'       => 200,
        ], BotState::AwaitingConfirmation);

        $result = app(BuyAirtimeAction::class)->execute($this->makeContext($session));

        $this->assertStringContainsString('6-digit', $result->reply);
        $this->assertStringContainsString('200.00', $result->reply);
    }
}

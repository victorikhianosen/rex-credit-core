<?php

namespace Tests\Feature\Bills;

use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\WhatsApp\Actions\BuyCableTvAction;

class BuyCableTvTest extends BillsActionTestCase
{
    // ── Action — happy path ──────────────────────────────────────────────────

    public function test_dstv_happy_path_executes_and_returns_success(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 10000);

        $this->mockBillsService('cable', $this->cableSuccessResponse());
        $this->mockResolver($savings);
        $this->mockProviderBalance();
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'smartcard_number' => '1234567890',
            'disco'            => 'DSTV',
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
            'phone'            => '08031234567',
        ], BotState::Executing);

        $result = app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $this->assertStringContainsString('DSTV', $result->reply);
        $this->assertStringContainsString('5,000.00', $result->reply);
    }

    public function test_cable_payload_includes_smartcard_and_tariff_class(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 10000);

        $mock = $this->mock(\App\Services\Bills\BillsService::class);
        $mock->shouldReceive('cable')
            ->once()
            ->with(\Mockery::on(fn ($p) =>
                ($p['smartcard_number'] ?? '') === '1234567890' &&
                ($p['disco']            ?? '') === 'DSTV' &&
                ($p['tariff_class']     ?? '') === 'Compact'
            ))
            ->andReturn($this->cableSuccessResponse());

        $this->mockResolver($savings);
        $this->mockProviderBalance();
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'smartcard_number' => '1234567890',
            'disco'            => 'DSTV',
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
            'phone'            => '08031234567',
        ], BotState::Executing);

        app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));
    }

    public function test_gotv_happy_path(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 5000);

        $this->mockBillsService('cable', $this->cableSuccessResponse());
        $this->mockResolver($savings);
        $this->mockProviderBalance();
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'smartcard_number' => '9876543210',
            'disco'            => 'GOTV',
            'tariff_class'     => 'Confam',
            'amount'           => 2000,
            'phone'            => '08071234567',
        ], BotState::Executing);

        $result = app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $this->assertStringContainsString('GOTV', $result->reply);
    }

    // ── Action — guard checks ────────────────────────────────────────────────

    public function test_returns_identity_prompt_when_no_borrower_in_session(): void
    {
        $session              = $this->makeSession($this->makeBorrower());
        $session->borrower_id = null;

        $result = app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $this->assertStringContainsString('registered', $result->reply);
    }

    public function test_insufficient_balance_returns_failed(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 500);

        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'smartcard_number' => '1234567890',
            'disco'            => 'DSTV',
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
            'phone'            => '08031234567',
        ], BotState::Executing);

        $result = app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }

    public function test_provider_failure_returns_failed_reply(): void
    {
        [$provider] = $this->makeProviderAndMapping();
        $borrower   = $this->makeBorrower();
        $savings    = $this->makeSavings($borrower, 10000);

        $this->mockBillsService('cable', $this->providerFailedResponse('Smartcard not found'));
        $this->mockResolver($savings);
        $this->mockLedger();

        $session = $this->makeSession($borrower, [
            'smartcard_number' => '1234567890',
            'disco'            => 'DSTV',
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
            'phone'            => '08031234567',
        ], BotState::Executing);

        $result = app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $this->assertStringContainsString('failed', strtolower($result->reply));
    }

    // ── Action — collect phase ───────────────────────────────────────────────

    public function test_collect_prompts_for_smartcard_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'disco'        => 'DSTV',
            'tariff_class' => 'Compact',
            'amount'       => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $this->assertStringContainsStringIgnoringCase('smartcard', $result->reply);
    }

    public function test_collect_prompts_for_provider_when_invalid(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'smartcard_number' => '1234567890',
            'disco'            => 'INVALID', // not DSTV/GOTV/STARTIMES
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $this->assertStringContainsStringIgnoringCase('DSTV', $result->reply);
    }

    public function test_collect_prompts_for_package_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower, [
            'smartcard_number' => '1234567890',
            'disco'            => 'DSTV',
            // no tariff_class
            'amount'           => 5000,
        ], BotState::CollectingDetails);

        $result = app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $this->assertStringContainsStringIgnoringCase('package', $result->reply);
    }

    // ── Action — OTP / confirmation ──────────────────────────────────────────

    public function test_awaiting_confirmation_sends_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 10000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        $session = $this->makeSession($borrower, [
            'smartcard_number' => '1234567890',
            'disco'            => 'DSTV',
            'tariff_class'     => 'Compact',
            'amount'           => 5000,
            'phone'            => '08031234567',
        ], BotState::AwaitingConfirmation);

        $result = app(BuyCableTvAction::class)->execute($this->makeContext($session, BotIntent::BuyCableTv));

        $this->assertStringContainsString('6-digit', $result->reply);
        $this->assertStringContainsString('DSTV', $result->reply);
    }
}

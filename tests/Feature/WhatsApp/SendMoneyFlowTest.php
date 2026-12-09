<?php

namespace Tests\Feature\WhatsApp;

use App\Models\AccountGlMapping;
use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;
use App\Services\VirtualAccounts\VirtualAccountService;
use App\Services\WhatsApp\Actions\SendMoneyAction;

class SendMoneyFlowTest extends WhatsAppTestCase
{
    // ── Collect phase ─────────────────────────────────────────────────────────

    public function test_collect_prompts_for_beneficiary_bank_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 50000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'amount'         => 5000,
            'account_number' => '0123456789',
            // no bank_name / bank_code
        ], BotState::SendingMoney);

        $context = $this->makeContext($session, BotIntent::SendMoney);
        $result  = app(SendMoneyAction::class)->execute($context);

        $this->assertStringContainsStringIgnoringCase('bank', $result->reply);
    }

    public function test_collect_prompts_for_amount_when_missing(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 50000);
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'bank_code'      => '058',
            'bank_name'      => 'GTBank',
            'account_number' => '0123456789',
            'account_name'   => 'John Doe',
            // amount missing
        ], BotState::SendingMoney);

        $context = $this->makeContext($session, BotIntent::SendMoney);
        $result  = app(SendMoneyAction::class)->execute($context);

        $this->assertStringContainsStringIgnoringCase('send', $result->reply);
    }

    public function test_prompts_for_account_selection_when_multi_account_borrower(): void
    {
        $borrower = $this->makeBorrower();
        // Resolver returns null → disambiguation needed
        $this->mock(\App\Services\WhatsApp\SavingsAccountResolver::class, fn ($m) => $m
            ->shouldReceive('resolveForDebit')->andReturn(null)
            ->shouldReceive('disambiguateReply')->andReturn('Which account would you like to debit?')
        );

        $session = $this->makeSession($borrower->id, ['amount' => 5000], BotState::SendingMoney);
        $context = $this->makeContext($session, BotIntent::SendMoney);
        $result  = app(SendMoneyAction::class)->execute($context);

        $this->assertStringContainsStringIgnoringCase('account', $result->reply);
    }

    // ── Confirmation phase ────────────────────────────────────────────────────

    public function test_shows_transfer_summary_at_confirmation(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 50000);
        $this->mockResolver($savings);

        $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('createRecipient')->andReturn([
                'status' => true,
                'data'   => [
                    'account_name'   => 'John Doe',
                    'recipient_code' => 'RCP-TEST-CONFIRM-001',
                    'bank_name'      => 'GTBank',
                ],
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'bank_code'      => '058',
            'bank_name'      => 'GTBank',
            'account_number' => '0123456789',
            'account_name'   => 'John Doe',
            'amount'         => 5000,
        ], BotState::SendingMoney);

        $context = $this->makeContext($session, BotIntent::SendMoney);
        $result  = app(SendMoneyAction::class)->execute($context);

        $this->assertStringContainsString('5,000.00', $result->reply);
        $this->assertStringContainsStringIgnoringCase('John Doe', $result->reply);
        $this->assertStringContainsStringIgnoringCase('GTBank', $result->reply);
    }

    // ── OTP phase ─────────────────────────────────────────────────────────────

    public function test_sends_otp_after_user_confirms_transfer(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 50000);
        $this->mockResolver($savings);
        $this->mockOtpService();

        // Amount (15000) exceeds no-OTP limit (10000) → OTP is required
        $session = $this->makeSession($borrower->id, [
            'bank_code'      => '058',
            'bank_name'      => 'GTBank',
            'account_number' => '0123456789',
            'account_name'   => 'John Doe',
            'recipient_code' => 'RCP-TEST-OTP-001',
            'amount'         => 15000,
        ], BotState::AwaitingConfirmation);

        $context = $this->makeContext($session, BotIntent::SendMoney);
        $result  = app(SendMoneyAction::class)->execute($context);

        $this->assertStringContainsString('6-digit', $result->reply);
    }

    // ── Execute phase ─────────────────────────────────────────────────────────

    public function test_executes_interbank_transfer_after_otp(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 50000);
        $this->mockResolver($savings);
        $this->mockLedger();

        AccountGlMapping::create([
            'product_type' => 'savings',
            'product_id'   => 1,
            'control_gl'   => 1000,
            'bank_gl'      => 9001,
            'company_id'   => 1,
            'branch_id'    => 1,
        ]);

        $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('sendMoney')->andReturn([
                'data' => [
                    'status'    => 'success',
                    'reference' => 'TXN-WA-TEST-001',
                ],
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'bank_code'      => '058',
            'bank_name'      => 'GTBank',
            'account_number' => '0123456789',
            'account_name'   => 'John Doe',
            'recipient_code' => 'RCP-TEST-001',
            'amount'         => 5000,
        ], BotState::Executing);

        $context = $this->makeContext($session, BotIntent::SendMoney);
        $result  = app(SendMoneyAction::class)->execute($context);

        $this->assertStringContainsString('5,000.00', $result->reply);
    }

    // ── Guard checks ──────────────────────────────────────────────────────────

    public function test_returns_identity_prompt_when_no_borrower_in_session(): void
    {
        $session              = $this->makeSession(null);
        $session->borrower_id = null;

        $result = app(SendMoneyAction::class)->execute($this->makeContext($session, BotIntent::SendMoney));

        $this->assertStringContainsString('registered', $result->reply);
    }

    public function test_rejects_transfer_when_insufficient_balance(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 100); // only ₦100
        $this->mockResolver($savings);

        $session = $this->makeSession($borrower->id, [
            'bank_code'      => '058',
            'bank_name'      => 'GTBank',
            'account_number' => '0123456789',
            'account_name'   => 'John Doe',
            'recipient_code' => 'RCP-TEST-002',
            'amount'         => 5000,
        ], BotState::Executing);

        $context = $this->makeContext($session, BotIntent::SendMoney);
        $result  = app(SendMoneyAction::class)->execute($context);

        $this->assertStringContainsString('insufficient', strtolower($result->reply));
    }

    public function test_transfer_failure_returns_error_message(): void
    {
        $borrower = $this->makeBorrower();
        $savings  = $this->makeSavings($borrower, 50000);
        $this->mockResolver($savings);
        $this->mockLedger();

        AccountGlMapping::create([
            'product_type' => 'savings',
            'product_id'   => 1,
            'control_gl'   => 1000,
            'bank_gl'      => 9001,
            'company_id'   => 1,
            'branch_id'    => 1,
        ]);

        $this->mock(VirtualAccountService::class, fn ($m) => $m
            ->shouldReceive('sendMoney')->andReturn([
                'error' => 'Beneficiary account invalid',
            ])
        );

        $session = $this->makeSession($borrower->id, [
            'bank_code'      => '058',
            'bank_name'      => 'GTBank',
            'account_number' => '0123456789',
            'account_name'   => 'John Doe',
            'recipient_code' => 'RCP-TEST-003',
            'amount'         => 5000,
        ], BotState::Executing);

        $context = $this->makeContext($session, BotIntent::SendMoney);
        $result  = app(SendMoneyAction::class)->execute($context);

        $this->assertStringContainsString('failed', strtolower($result->reply));
    }
}

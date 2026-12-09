<?php

namespace Tests\Unit\Bot;

use App\Models\BotConversation;
use App\Services\Bot\ActionRouter;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Services\Bot\Enums\BotChannel;
use App\Services\Bot\Enums\BotIntent;
use App\Services\WhatsApp\Actions\AccountSummaryAction;
use App\Services\WhatsApp\Actions\BuyAirtimeAction;
use App\Services\WhatsApp\Actions\BuyCableTvAction;
use App\Services\WhatsApp\Actions\BuyDataAction;
use App\Services\WhatsApp\Actions\BuyElectricityAction;
use App\Services\WhatsApp\Actions\FeedbackAction;
use App\Services\WhatsApp\Actions\OpenAccountAction;
use App\Services\WhatsApp\Actions\QrCodeAction;
use App\Services\WhatsApp\Actions\ReceiveMoneyAction;
use App\Services\WhatsApp\Actions\RegisterAction;
use App\Services\WhatsApp\Actions\SendMoneyAction;
use App\Services\WhatsApp\Actions\SetTransferLimitAction;
use App\Services\WhatsApp\Actions\TransactionHistoryAction;
use Tests\TestCase;

class ActionRouterTest extends TestCase
{
    private ActionRouter $router;

    protected function setUp(): void
    {
        parent::setUp();
        $this->router = new ActionRouter();
    }

    // ── Registry mapping ──────────────────────────────────────────────────────

    /**
     * @dataProvider intentToClassProvider
     */
    public function test_resolve_returns_correct_action_class(BotIntent $intent, string $expectedClass): void
    {
        $this->assertSame($expectedClass, $this->router->resolve($intent));
    }

    public static function intentToClassProvider(): array
    {
        return [
            'register'            => [BotIntent::Register,           RegisterAction::class],
            'open_account'        => [BotIntent::OpenAccount,        OpenAccountAction::class],
            'send_money'          => [BotIntent::SendMoney,          SendMoneyAction::class],
            'receive_money'       => [BotIntent::ReceiveMoney,       ReceiveMoneyAction::class],
            'buy_airtime'         => [BotIntent::BuyAirtime,         BuyAirtimeAction::class],
            'buy_data'            => [BotIntent::BuyData,            BuyDataAction::class],
            'buy_electricity'     => [BotIntent::BuyElectricity,     BuyElectricityAction::class],
            'buy_cable_tv'        => [BotIntent::BuyCableTv,         BuyCableTvAction::class],
            'qr_code'             => [BotIntent::QrCode,             QrCodeAction::class],
            'account_summary'     => [BotIntent::AccountSummary,     AccountSummaryAction::class],
            'transaction_history' => [BotIntent::TransactionHistory, TransactionHistoryAction::class],
            'transaction_search'  => [BotIntent::TransactionSearch,  TransactionHistoryAction::class],
            'feedback'            => [BotIntent::Feedback,           FeedbackAction::class],
            'set_transfer_limit'  => [BotIntent::SetTransferLimit,   SetTransferLimitAction::class],
        ];
    }

    public function test_resolve_returns_null_for_unregistered_intents(): void
    {
        $this->assertNull($this->router->resolve(BotIntent::Unknown));
        $this->assertNull($this->router->resolve(BotIntent::Smalltalk));
        $this->assertNull($this->router->resolve(BotIntent::Greeting));
        $this->assertNull($this->router->resolve(BotIntent::Help));
        $this->assertNull($this->router->resolve(BotIntent::Cancel));
    }

    // ── has() ─────────────────────────────────────────────────────────────────

    public function test_has_returns_true_for_all_registered_intents(): void
    {
        $registered = [
            BotIntent::Register, BotIntent::OpenAccount, BotIntent::SendMoney,
            BotIntent::ReceiveMoney, BotIntent::BuyAirtime, BotIntent::BuyData,
            BotIntent::BuyElectricity, BotIntent::BuyCableTv, BotIntent::QrCode,
            BotIntent::AccountSummary, BotIntent::TransactionHistory,
            BotIntent::TransactionSearch, BotIntent::Feedback, BotIntent::SetTransferLimit,
        ];

        foreach ($registered as $intent) {
            $this->assertTrue($this->router->has($intent), "{$intent->value} should be registered");
        }
    }

    public function test_has_returns_false_for_informational_intents(): void
    {
        $this->assertFalse($this->router->has(BotIntent::Unknown));
        $this->assertFalse($this->router->has(BotIntent::Greeting));
        $this->assertFalse($this->router->has(BotIntent::Smalltalk));
        $this->assertFalse($this->router->has(BotIntent::Cancel));
    }

    // ── isReadOnly() ──────────────────────────────────────────────────────────

    public function test_is_read_only_true_for_query_intents(): void
    {
        $this->assertTrue($this->router->isReadOnly(BotIntent::AccountSummary));
        $this->assertTrue($this->router->isReadOnly(BotIntent::TransactionHistory));
        $this->assertTrue($this->router->isReadOnly(BotIntent::TransactionSearch));
    }

    public function test_is_read_only_false_for_money_moving_intents(): void
    {
        $this->assertFalse($this->router->isReadOnly(BotIntent::SendMoney));
        $this->assertFalse($this->router->isReadOnly(BotIntent::BuyAirtime));
        $this->assertFalse($this->router->isReadOnly(BotIntent::BuyData));
        $this->assertFalse($this->router->isReadOnly(BotIntent::BuyElectricity));
        $this->assertFalse($this->router->isReadOnly(BotIntent::BuyCableTv));
    }

    // ── dispatch() ────────────────────────────────────────────────────────────

    public function test_dispatch_calls_action_and_returns_result(): void
    {
        $expectedResult = BotActionResult::reply('Hello from mock action');

        $mockAction = $this->createMock(BotActionInterface::class);
        $mockAction->expects($this->once())
            ->method('execute')
            ->willReturn($expectedResult);

        $this->app->instance(AccountSummaryAction::class, $mockAction);

        $context = $this->makeContext(BotIntent::AccountSummary);
        $result  = $this->router->dispatch(BotIntent::AccountSummary, $context);

        $this->assertSame('Hello from mock action', $result->reply);
    }

    public function test_dispatch_returns_fallback_for_unregistered_intent(): void
    {
        $context = $this->makeContext(BotIntent::Unknown);
        $result  = $this->router->dispatch(BotIntent::Unknown, $context);

        $this->assertStringContainsString('coming soon', $result->reply);
    }

    public function test_dispatch_catches_action_exceptions_and_returns_error_reply(): void
    {
        $mockAction = $this->createMock(BotActionInterface::class);
        $mockAction->method('execute')->willThrowException(new \RuntimeException('DB down'));

        $this->app->instance(FeedbackAction::class, $mockAction);

        $context = $this->makeContext(BotIntent::Feedback);
        $result  = $this->router->dispatch(BotIntent::Feedback, $context);

        $this->assertStringContainsString('went wrong', $result->reply);
    }

    // ── BotIntent enum helpers ────────────────────────────────────────────────

    public function test_requires_auth_for_money_and_account_intents(): void
    {
        $this->assertTrue(BotIntent::SendMoney->requiresAuth());
        $this->assertTrue(BotIntent::BuyAirtime->requiresAuth());
        $this->assertTrue(BotIntent::AccountSummary->requiresAuth());
        $this->assertTrue(BotIntent::ReceiveMoney->requiresAuth());
        $this->assertTrue(BotIntent::SetTransferLimit->requiresAuth());
    }

    public function test_requires_auth_false_for_register_and_informational(): void
    {
        $this->assertFalse(BotIntent::Register->requiresAuth());
        $this->assertFalse(BotIntent::Unknown->requiresAuth());
        $this->assertFalse(BotIntent::Greeting->requiresAuth());
    }

    public function test_is_money_moving_only_for_transactional_intents(): void
    {
        $this->assertTrue(BotIntent::SendMoney->isMoneyMoving());
        $this->assertTrue(BotIntent::BuyAirtime->isMoneyMoving());
        $this->assertFalse(BotIntent::ReceiveMoney->isMoneyMoving());
        $this->assertFalse(BotIntent::AccountSummary->isMoneyMoving());
        $this->assertFalse(BotIntent::Register->isMoneyMoving());
    }

    public function test_maps_to_state_returns_correct_state(): void
    {
        $this->assertSame(\App\Services\Bot\Enums\BotState::SendingMoney,      BotIntent::SendMoney->mapsToState());
        $this->assertSame(\App\Services\Bot\Enums\BotState::BuyingAirtime,     BotIntent::BuyAirtime->mapsToState());
        $this->assertSame(\App\Services\Bot\Enums\BotState::Feedbacking,       BotIntent::Feedback->mapsToState());
        $this->assertSame(\App\Services\Bot\Enums\BotState::GettingAccountNumber, BotIntent::ReceiveMoney->mapsToState());
        $this->assertSame(\App\Services\Bot\Enums\BotState::Idle,              BotIntent::Unknown->mapsToState());
    }

    public function test_from_catalog_key_maps_aliases(): void
    {
        $this->assertSame(BotIntent::BuyCableTv,   BotIntent::fromCatalogKey('buy_tv'));
        $this->assertSame(BotIntent::BuyCableTv,   BotIntent::fromCatalogKey('buy_cable_tv'));
        $this->assertSame(BotIntent::ReceiveMoney, BotIntent::fromCatalogKey('get_account_number'));
        $this->assertSame(BotIntent::ReceiveMoney, BotIntent::fromCatalogKey('receive_money'));
        $this->assertSame(BotIntent::Unknown,      BotIntent::fromCatalogKey('something_random'));
    }

    // ── BotChannel enum ───────────────────────────────────────────────────────

    public function test_channel_derived_from_identifier(): void
    {
        $this->assertSame(BotChannel::WhatsApp, BotChannel::fromIdentifier('2348012345678'));
        $this->assertSame(BotChannel::InApp,    BotChannel::fromIdentifier('app:99'));
        $this->assertSame(BotChannel::InApp,    BotChannel::fromIdentifier('app:1'));
        $this->assertSame(BotChannel::WhatsApp, BotChannel::fromIdentifier('08012345678'));
    }

    public function test_borrower_id_extracted_from_inapp_identifier(): void
    {
        $this->assertSame(99, BotChannel::InApp->borrowerIdFromIdentifier('app:99'));
        $this->assertSame(1,  BotChannel::InApp->borrowerIdFromIdentifier('app:1'));
        $this->assertNull(BotChannel::WhatsApp->borrowerIdFromIdentifier('2348012345678'));
    }

    public function test_session_cache_key_format(): void
    {
        $this->assertSame('bot:session:whatsapp:2348012345678', BotChannel::WhatsApp->sessionCacheKey('2348012345678'));
        $this->assertSame('bot:session:in_app:app:42',          BotChannel::InApp->sessionCacheKey('app:42'));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function makeContext(BotIntent $intent): BotActionContext
    {
        $session = new BotConversation();
        $session->state = 'idle';

        return new BotActionContext(
            channel:       BotChannel::WhatsApp,
            identifier:    '2348012345678',
            borrowerId:    null,
            messageType:   'text',
            text:          'test',
            mediaId:       null,
            session:       $session,
            intent:        $intent,
            intentPayload: [],
        );
    }
}

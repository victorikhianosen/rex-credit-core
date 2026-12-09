<?php

namespace App\Services\Bot;

use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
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
use Illuminate\Support\Facades\Log;

class ActionRouter
{
    /** Maps BotIntent values → action class FQN */
    private const REGISTRY = [
        'register'           => RegisterAction::class,
        'open_account'       => OpenAccountAction::class,
        'send_money'         => SendMoneyAction::class,
        'receive_money'      => ReceiveMoneyAction::class,
        'buy_airtime'        => BuyAirtimeAction::class,
        'buy_data'           => BuyDataAction::class,
        'buy_electricity'    => BuyElectricityAction::class,
        'buy_cable_tv'       => BuyCableTvAction::class,
        'qr_code'            => QrCodeAction::class,
        'account_summary'    => AccountSummaryAction::class,
        'transaction_history'=> TransactionHistoryAction::class,
        'transaction_search' => TransactionHistoryAction::class,
        'feedback'           => FeedbackAction::class,
        'set_transfer_limit' => SetTransferLimitAction::class,
    ];

    /**
     * Resolve the action class for an intent without executing it.
     */
    public function resolve(BotIntent $intent): ?string
    {
        return self::REGISTRY[$intent->value] ?? null;
    }

    /**
     * Dispatch an intent to its action and return the result.
     */
    public function dispatch(BotIntent $intent, BotActionContext $context): BotActionResult
    {
        $class = $this->resolve($intent);

        if (! $class || ! class_exists($class)) {
            Log::warning('ActionRouter: no action class registered', ['intent' => $intent->value]);
            return BotActionResult::reply("This feature is coming soon! Is there anything else I can help you with?");
        }

        /** @var BotActionInterface $action */
        $action = app($class);

        if (! ($action instanceof BotActionInterface)) {
            Log::error('ActionRouter: action does not implement BotActionInterface', [
                'intent' => $intent->value,
                'class'  => $class,
            ]);
            return BotActionResult::reply("Something went wrong. Please try again.");
        }

        try {
            return $action->execute($context);
        } catch (\Throwable $e) {
            Log::error('ActionRouter: action threw exception', [
                'intent' => $intent->value,
                'class'  => $class,
                'error'  => $e->getMessage(),
            ]);
            return BotActionResult::reply("Something went wrong while processing your request. Please try again.");
        }
    }

    /**
     * True if this intent has a registered handler.
     */
    public function has(BotIntent $intent): bool
    {
        return isset(self::REGISTRY[$intent->value]);
    }

    /**
     * True for actions that can never mutate money or account state.
     */
    public function isReadOnly(BotIntent $intent): bool
    {
        return $intent->isReadOnly();
    }
}

<?php

namespace App\Services\Bot\Enums;

enum BotIntent: string
{
    case Register           = 'register';
    case OpenAccount        = 'open_account';
    case SendMoney          = 'send_money';
    case ReceiveMoney       = 'receive_money';
    case BuyAirtime         = 'buy_airtime';
    case BuyData            = 'buy_data';
    case BuyElectricity     = 'buy_electricity';
    case BuyCableTv         = 'buy_cable_tv';
    case QrCode             = 'qr_code';
    case AccountSummary     = 'account_summary';
    case TransactionHistory = 'transaction_history';
    case TransactionSearch  = 'transaction_search';
    case Feedback           = 'feedback';
    case SetTransferLimit   = 'set_transfer_limit';
    case Unknown            = 'unknown';
    case Smalltalk          = 'smalltalk';
    case Greeting           = 'greeting';
    case Help               = 'help';
    case Cancel             = 'cancel';

    public function requiresAuth(): bool
    {
        return in_array($this, [
            self::SendMoney, self::BuyAirtime, self::BuyData,
            self::BuyElectricity, self::BuyCableTv,
            self::ReceiveMoney, self::QrCode, self::AccountSummary,
            self::TransactionHistory, self::TransactionSearch,
            self::SetTransferLimit, self::OpenAccount,
        ]);
    }

    public function isMoneyMoving(): bool
    {
        return in_array($this, [
            self::SendMoney, self::BuyAirtime, self::BuyData,
            self::BuyElectricity, self::BuyCableTv,
        ]);
    }

    public function isReadOnly(): bool
    {
        return in_array($this, [
            self::AccountSummary, self::TransactionHistory, self::TransactionSearch,
        ]);
    }

    public function isInformational(): bool
    {
        return in_array($this, [self::Unknown, self::Smalltalk, self::Greeting, self::Help]);
    }

    public function mapsToState(): BotState
    {
        return match ($this) {
            self::SendMoney          => BotState::SendingMoney,
            self::BuyAirtime         => BotState::BuyingAirtime,
            self::BuyData            => BotState::BuyingData,
            self::BuyElectricity     => BotState::BuyingElectricity,
            self::BuyCableTv         => BotState::BuyingCableTv,
            self::Register           => BotState::Registering,
            self::OpenAccount        => BotState::OpeningAccount,
            self::ReceiveMoney       => BotState::GettingAccountNumber,
            self::Feedback           => BotState::Feedbacking,
            default                  => BotState::Idle,
        };
    }

    public static function fromStringOrUnknown(string $value): self
    {
        return self::tryFrom($value) ?? self::Unknown;
    }

    /** Map aliases used in whatsapp_intents config → canonical intent. */
    public static function fromCatalogKey(string $key): self
    {
        return match ($key) {
            'buy_tv', 'buy_cable_tv'   => self::BuyCableTv,
            'get_account_number',
            'receive_money'            => self::ReceiveMoney,
            default                    => self::fromStringOrUnknown($key),
        };
    }
}

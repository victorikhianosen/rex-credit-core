<?php

namespace App\Services\Bot\Enums;

enum BotState: string
{
    // ── Existing states (keep for backward compat) ────────────────────────────
    case Idle                     = 'idle';
    case AwaitingIdentity         = 'awaiting_identity';
    case Registering              = 'registering';
    case AwaitingAccountSelection = 'awaiting_account_selection';
    case SettingLimit             = 'setting_limit';
    case Feedbacking              = 'feedbacking';
    case SendingMoney             = 'sending_money';
    case BuyingAirtime            = 'buying_airtime';
    case BuyingData               = 'buying_data';
    case BuyingElectricity        = 'buying_electricity';
    case BuyingCableTv            = 'buying_cable_tv';
    case OpeningAccount           = 'opening_account';
    case GettingAccountNumber     = 'get_account_number';

    // ── New explicit workflow states ──────────────────────────────────────────
    case CollectingDetails        = 'collecting_details';
    case AwaitingConfirmation     = 'awaiting_confirmation';
    case AwaitingOtp              = 'awaiting_otp';
    case Executing                = 'executing';
    case Completed                = 'completed';
    case Failed                   = 'failed';
    case Cancelled                = 'cancelled';

    public function isMoneyMoving(): bool
    {
        return in_array($this, [
            self::SendingMoney,
            self::BuyingAirtime,
            self::BuyingData,
            self::BuyingElectricity,
            self::BuyingCableTv,
            self::CollectingDetails,
            self::AwaitingConfirmation,
            self::Executing,
        ]);
    }

    public function isTransient(): bool
    {
        return in_array($this, [
            self::AwaitingOtp,
            self::AwaitingAccountSelection,
            self::AwaitingIdentity,
            self::SettingLimit,
            self::AwaitingConfirmation,
            self::Executing,
        ]);
    }

    /**
     * Valid next states for each current state.
     *
     * @return self[]
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            // From idle: any workflow state can begin
            self::Idle => [
                self::AwaitingIdentity, self::Registering, self::AwaitingOtp,
                self::AwaitingAccountSelection, self::SettingLimit, self::Feedbacking,
                self::SendingMoney, self::BuyingAirtime, self::BuyingData,
                self::BuyingElectricity, self::BuyingCableTv, self::OpeningAccount,
                self::GettingAccountNumber, self::CollectingDetails, self::AwaitingConfirmation,
            ],

            // Awaiting identity → resolve then either register or OTP
            self::AwaitingIdentity => [self::AwaitingOtp, self::Registering, self::Idle, self::Cancelled],

            // Registering → self (field-by-field collection), OTP, or bail
            self::Registering => [self::Registering, self::AwaitingOtp, self::Idle, self::Cancelled],

            // Collecting details → confirmation or account disambiguation
            self::CollectingDetails => [
                self::AwaitingConfirmation, self::AwaitingAccountSelection, self::Idle, self::Cancelled,
            ],

            // Legacy money states — kept; all now route through confirmation
            self::SendingMoney => [
                self::AwaitingConfirmation, self::AwaitingOtp, self::AwaitingAccountSelection,
                self::SettingLimit, self::Idle, self::Cancelled,
            ],
            self::BuyingAirtime => [
                self::AwaitingConfirmation, self::AwaitingOtp, self::AwaitingAccountSelection, self::Idle, self::Cancelled,
            ],
            self::BuyingData => [
                self::AwaitingConfirmation, self::AwaitingOtp, self::AwaitingAccountSelection, self::Idle, self::Cancelled,
            ],
            self::BuyingElectricity => [
                self::AwaitingConfirmation, self::AwaitingOtp, self::AwaitingAccountSelection, self::Idle, self::Cancelled,
            ],
            self::BuyingCableTv => [
                self::AwaitingConfirmation, self::AwaitingOtp, self::AwaitingAccountSelection, self::Idle, self::Cancelled,
            ],
            self::OpeningAccount   => [self::AwaitingOtp, self::Idle, self::Cancelled],
            self::GettingAccountNumber => [
                self::Idle, self::Cancelled,
                self::BuyingAirtime, self::BuyingData, self::BuyingElectricity, self::BuyingCableTv,
                self::SendingMoney, self::AwaitingConfirmation, self::AwaitingOtp, self::AwaitingIdentity,
            ],

            // Account selection → back to collecting details or to original action state
            self::AwaitingAccountSelection => [
                self::CollectingDetails, self::SendingMoney, self::BuyingAirtime, self::BuyingData,
                self::BuyingElectricity, self::BuyingCableTv, self::Idle, self::Cancelled,
            ],

            // Setting limit → back to sending money or idle
            self::SettingLimit => [self::Idle, self::SendingMoney, self::AwaitingConfirmation, self::Cancelled],

            // Feedbacking → only idle
            self::Feedbacking => [self::Idle, self::Cancelled],

            // Awaiting confirmation → OTP gate, direct execution, or failure.
            // AwaitingIdentity also allowed: session can lose borrower_id (e.g. cache miss)
            // and needs to re-gate before the confirmed action executes.
            self::AwaitingConfirmation => [
                self::AwaitingIdentity, self::AwaitingOtp, self::Executing,
                self::Idle, self::Cancelled, self::Failed,
            ],

            // Awaiting OTP → execute or cancel
            self::AwaitingOtp => [
                self::Executing, self::Idle, self::SendingMoney, self::BuyingAirtime,
                self::BuyingData, self::BuyingElectricity, self::BuyingCableTv, self::Cancelled,
            ],

            // Executing → terminal states only
            self::Executing => [self::Completed, self::Failed, self::Idle],

            // Terminal states → back to idle
            self::Completed => [self::Idle],
            self::Failed    => [self::Idle],
            self::Cancelled => [self::Idle],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        // Cancelled is always allowed from any active workflow state (hard stop)
        if ($next === self::Cancelled && $this->isActiveWorkflow()) {
            return true;
        }

        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isActiveWorkflow(): bool
    {
        return $this !== self::Idle
            && $this !== self::Completed
            && $this !== self::Failed
            && $this !== self::Cancelled;
    }

    public static function fromStringOrIdle(string $value): self
    {
        return self::tryFrom($value) ?? self::Idle;
    }
}

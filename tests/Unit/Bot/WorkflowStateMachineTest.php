<?php

namespace Tests\Unit\Bot;

use App\Models\BotConversation;
use App\Services\Bot\Enums\BotState;
use App\Services\Bot\WorkflowStateMachine;
use Tests\TestCase;

class WorkflowStateMachineTest extends TestCase
{
    private WorkflowStateMachine $sm;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sm = new WorkflowStateMachine();
    }

    // ── BotState enum ─────────────────────────────────────────────────────────

    public function test_idle_can_transition_to_any_workflow_state(): void
    {
        $targets = [
            BotState::SendingMoney, BotState::BuyingAirtime, BotState::BuyingData,
            BotState::BuyingElectricity, BotState::BuyingCableTv,
            BotState::Registering, BotState::AwaitingOtp, BotState::AwaitingIdentity,
            BotState::OpeningAccount, BotState::Feedbacking, BotState::SettingLimit,
        ];

        foreach ($targets as $state) {
            $this->assertTrue(
                BotState::Idle->canTransitionTo($state),
                "Idle should transition to {$state->value}"
            );
        }
    }

    public function test_idle_cannot_transition_to_itself(): void
    {
        $this->assertFalse(BotState::Idle->canTransitionTo(BotState::Idle));
    }

    public function test_sending_money_can_reach_awaiting_otp(): void
    {
        $this->assertTrue(BotState::SendingMoney->canTransitionTo(BotState::AwaitingOtp));
    }

    public function test_sending_money_cannot_skip_to_registering(): void
    {
        $this->assertFalse(BotState::SendingMoney->canTransitionTo(BotState::Registering));
    }

    public function test_awaiting_otp_can_complete_money_flows(): void
    {
        $moneyStates = [
            BotState::SendingMoney, BotState::BuyingAirtime, BotState::BuyingData,
            BotState::BuyingElectricity, BotState::BuyingCableTv,
        ];

        foreach ($moneyStates as $state) {
            $this->assertTrue(
                BotState::AwaitingOtp->canTransitionTo($state),
                "AwaitingOtp should be able to complete to {$state->value}"
            );
        }
    }

    public function test_awaiting_otp_can_return_to_idle(): void
    {
        $this->assertTrue(BotState::AwaitingOtp->canTransitionTo(BotState::Idle));
    }

    public function test_awaiting_otp_cannot_start_a_new_registration(): void
    {
        $this->assertFalse(BotState::AwaitingOtp->canTransitionTo(BotState::Registering));
    }

    public function test_feedbacking_can_only_go_idle(): void
    {
        $this->assertTrue(BotState::Feedbacking->canTransitionTo(BotState::Idle));
        $this->assertFalse(BotState::Feedbacking->canTransitionTo(BotState::SendingMoney));
        $this->assertFalse(BotState::Feedbacking->canTransitionTo(BotState::AwaitingOtp));
    }

    public function test_is_money_moving_flags_correct_states(): void
    {
        $this->assertTrue(BotState::SendingMoney->isMoneyMoving());
        $this->assertTrue(BotState::BuyingAirtime->isMoneyMoving());
        $this->assertTrue(BotState::BuyingData->isMoneyMoving());
        $this->assertFalse(BotState::Idle->isMoneyMoving());
        $this->assertFalse(BotState::Registering->isMoneyMoving());
        $this->assertFalse(BotState::Feedbacking->isMoneyMoving());
    }

    public function test_is_transient_flags_wait_states(): void
    {
        $this->assertTrue(BotState::AwaitingOtp->isTransient());
        $this->assertTrue(BotState::AwaitingIdentity->isTransient());
        $this->assertTrue(BotState::AwaitingAccountSelection->isTransient());
        $this->assertTrue(BotState::SettingLimit->isTransient());
        $this->assertFalse(BotState::SendingMoney->isTransient());
        $this->assertFalse(BotState::Idle->isTransient());
    }

    public function test_from_string_or_idle_falls_back_on_unknown(): void
    {
        $this->assertSame(BotState::Idle, BotState::fromStringOrIdle('garbage_state'));
        $this->assertSame(BotState::Idle, BotState::fromStringOrIdle(''));
        $this->assertSame(BotState::SendingMoney, BotState::fromStringOrIdle('sending_money'));
    }

    // ── WorkflowStateMachine ──────────────────────────────────────────────────

    public function test_transition_returns_true_for_valid_path(): void
    {
        $session = $this->makeSession('idle');

        $this->assertTrue($this->sm->transition($session, BotState::SendingMoney));
    }

    public function test_transition_returns_false_for_invalid_path(): void
    {
        $session = $this->makeSession('feedbacking');

        $this->assertFalse($this->sm->transition($session, BotState::SendingMoney));
    }

    public function test_can_transition_matches_enum_logic(): void
    {
        $session = $this->makeSession('idle');

        $this->assertTrue($this->sm->canTransition($session, BotState::Registering));
        $this->assertFalse($this->sm->canTransition($session, BotState::Idle));
    }

    public function test_can_transition_uses_session_state(): void
    {
        $session = $this->makeSession('awaiting_otp');

        $this->assertTrue($this->sm->canTransition($session, BotState::SendingMoney));
        $this->assertFalse($this->sm->canTransition($session, BotState::Feedbacking));
    }

    public function test_force_idle_does_not_throw(): void
    {
        $session = $this->makeSession('sending_money');
        $this->sm->forceIdle($session, 'user cancelled');
        $this->assertTrue(true); // no exception = pass
    }

    public function test_assert_money_action_safe_requires_borrower_id(): void
    {
        $session = $this->makeSession('idle', borrowerId: null);
        $this->assertFalse($this->sm->assertMoneyActionSafe($session, 'send_money'));
    }

    public function test_assert_money_action_safe_passes_when_identified(): void
    {
        $session = $this->makeSession('idle', borrowerId: 42);
        $this->assertTrue($this->sm->assertMoneyActionSafe($session, 'send_money'));
    }

    public function test_unknown_state_string_falls_back_to_idle_transitions(): void
    {
        $session = $this->makeSession('nonexistent_state');

        // fromStringOrIdle → Idle; Idle can go to SendingMoney
        $this->assertTrue($this->sm->canTransition($session, BotState::SendingMoney));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function makeSession(string $state, ?int $borrowerId = null): BotConversation
    {
        $session               = new BotConversation();
        $session->state        = $state;
        $session->borrower_id  = $borrowerId;
        $session->phone        = '2348012345678';
        return $session;
    }
}

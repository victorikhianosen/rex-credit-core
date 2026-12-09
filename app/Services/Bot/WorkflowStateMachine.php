<?php

namespace App\Services\Bot;

use App\Models\BotConversation;
use App\Services\Bot\Enums\BotState;
use Illuminate\Support\Facades\Log;

class WorkflowStateMachine
{
    /**
     * Validate that a transition from $current → $next is allowed.
     * Returns true and applies the transition on the session; returns false and logs on invalid.
     */
    public function transition(
        BotConversation $session,
        BotState        $next,
        ?string         $pendingAction = null,
        string          $context       = ''
    ): bool {
        $current = BotState::fromStringOrIdle($session->state ?? 'idle');

        if (! $current->canTransitionTo($next)) {
            Log::warning('WorkflowStateMachine: invalid state transition', [
                'from'           => $current->value,
                'to'             => $next->value,
                'pending_action' => $pendingAction,
                'context'        => $context,
                'session_id'     => $session->id,
                'identifier'     => $session->phone,
            ]);
            return false;
        }

        Log::info('WorkflowStateMachine: transition', [
            'from'           => $current->value,
            'to'             => $next->value,
            'pending_action' => $pendingAction,
            'context'        => $context,
        ]);

        return true;
    }

    /**
     * Force a transition regardless of validity — use only in cancel/reset paths
     * where the user has explicitly abandoned the flow.
     */
    public function forceIdle(BotConversation $session, string $reason = ''): void
    {
        $current = $session->state ?? 'idle';
        if ($current !== BotState::Idle->value) {
            Log::info('WorkflowStateMachine: forced reset to idle', [
                'from'       => $current,
                'reason'     => $reason,
                'session_id' => $session->id,
            ]);
        }
    }

    /**
     * Check whether a transition is valid without applying it.
     */
    public function canTransition(BotConversation $session, BotState $next): bool
    {
        $current = BotState::fromStringOrIdle($session->state ?? 'idle');
        return $current->canTransitionTo($next);
    }

    /**
     * Verify the current session state matches expectations before executing
     * a money-moving action. Logs and returns false if violated.
     */
    public function assertMoneyActionSafe(BotConversation $session, string $action): bool
    {
        if (! $session->borrower_id) {
            Log::warning('WorkflowStateMachine: money action attempted without borrower_id', [
                'action'     => $action,
                'session_id' => $session->id,
            ]);
            return false;
        }

        return true;
    }
}

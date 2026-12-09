<?php

namespace App\Services\Bot\Data;

use App\Services\Bot\Enums\BotState;

readonly class BotActionResult
{
    public function __construct(
        /** Text to send back to the user (always set; used as fallback when list/buttons are present) */
        public string            $reply,

        /** Engine applies this state transition after the action returns */
        public ?BotState         $nextState = null,

        /** Pending action name to store in the next state */
        public ?string           $nextPendingAction = null,

        /** Additional pending_data fields to merge (applied by engine) */
        public array             $pendingDataUpdates = [],

        /** True when the workflow is fully done (session will be reset) */
        public bool              $workflowComplete = false,

        /** Structured list to send (WhatsApp interactive list / InApp bot_list event) */
        public ?BotListMessage   $list = null,

        /** Interactive buttons to send (WhatsApp interactive buttons / InApp bot_buttons event) */
        public ?BotButtonMessage $buttons = null,
    ) {}

    // ── Factories ─────────────────────────────────────────────────────────────

    /** Mid-flow response with no state change and no data merge. */
    public static function reply(string $reply): self
    {
        return new self(reply: $reply);
    }

    /**
     * Still collecting fields — optionally saves newly-discovered field values.
     * State is unchanged; engine merges pendingDataUpdates if provided.
     */
    public static function collect(string $reply, array $pendingDataUpdates = []): self
    {
        return new self(reply: $reply, pendingDataUpdates: $pendingDataUpdates);
    }

    /**
     * Still collecting a field, but prompt with interactive buttons.
     * $reply is the text fallback for non-interactive channels.
     */
    public static function collectWithButtons(string $reply, BotButtonMessage $buttons, array $pendingDataUpdates = []): self
    {
        return new self(reply: $reply, buttons: $buttons, pendingDataUpdates: $pendingDataUpdates);
    }

    /**
     * Still collecting a field, but prompt the user with an interactive list.
     * The list body is the message; $reply is the text fallback for non-interactive channels.
     * Does NOT set _awaiting_list — the action's own resolution logic handles the next input.
     */
    public static function collectList(string $reply, BotListMessage $list, array $pendingDataUpdates = []): self
    {
        return new self(reply: $reply, list: $list, pendingDataUpdates: $pendingDataUpdates);
    }

    /**
     * Show a selection list and tell the engine which pending_data field the
     * selected list item ID should be stored in.  On the next message the
     * engine bypasses OpenAI and merges {$field => $text} directly.
     *
     * pendingDataUpdates is merged immediately (e.g. already-known fields).
     */
    public static function selectFrom(string $field, BotListMessage $list, array $pendingDataUpdates = []): self
    {
        return new self(
            reply:              $list->body,
            list:               $list,
            pendingDataUpdates: array_merge($pendingDataUpdates, ['_awaiting_list' => $field]),
        );
    }

    /**
     * All details collected and validated — present summary and ask user to confirm.
     * Engine transitions to AwaitingConfirmation and merges pendingDataUpdates.
     * Plain-text version: use confirmWithButtons() for interactive button UI.
     */
    public static function confirm(string $reply, string $pendingAction, array $pendingDataUpdates = []): self
    {
        return new self(
            reply:              $reply,
            nextState:          BotState::AwaitingConfirmation,
            nextPendingAction:  $pendingAction,
            pendingDataUpdates: $pendingDataUpdates,
        );
    }

    /**
     * All details collected — show summary with interactive Yes/No buttons.
     * Engine transitions to AwaitingConfirmation.
     * The buttons body IS the summary text; $reply is the text fallback.
     */
    public static function confirmWithButtons(
        string          $pendingAction,
        BotButtonMessage $buttons,
        array           $pendingDataUpdates = [],
    ): self {
        return new self(
            reply:              $buttons->body,
            buttons:            $buttons,
            nextState:          BotState::AwaitingConfirmation,
            nextPendingAction:  $pendingAction,
            pendingDataUpdates: $pendingDataUpdates,
        );
    }

    /**
     * User confirmed — OTP has been generated and sent.
     * Engine transitions to AwaitingOtp.
     */
    public static function awaitOtp(string $reply, string $pendingAction, array $pendingDataUpdates = []): self
    {
        return new self(
            reply:              $reply,
            nextState:          BotState::AwaitingOtp,
            nextPendingAction:  $pendingAction,
            pendingDataUpdates: $pendingDataUpdates,
        );
    }

    /**
     * Move to an explicit state with a pending action (generic transition).
     * Used for account selection, setting_limit, and other intermediate states.
     */
    public static function transition(
        string   $reply,
        BotState $nextState,
        ?string  $pendingAction    = null,
        array    $pendingDataUpdates = [],
    ): self {
        return new self(
            reply:              $reply,
            nextState:          $nextState,
            nextPendingAction:  $pendingAction,
            pendingDataUpdates: $pendingDataUpdates,
        );
    }

    /** Transition to a new state and render interactive buttons (InApp/WhatsApp). */
    public static function transitionWithButtons(
        string           $reply,
        BotState         $nextState,
        BotButtonMessage $buttons,
        ?string          $pendingAction     = null,
        array            $pendingDataUpdates = [],
    ): self {
        return new self(
            reply:              $reply,
            nextState:          $nextState,
            nextPendingAction:  $pendingAction,
            pendingDataUpdates: $pendingDataUpdates,
            buttons:            $buttons,
        );
    }

    /** Transition to a new state and render an interactive list (InApp/WhatsApp). */
    public static function transitionWithList(
        string         $reply,
        BotState       $nextState,
        BotListMessage $list,
        ?string        $pendingAction     = null,
        array          $pendingDataUpdates = [],
    ): self {
        return new self(
            reply:              $reply,
            nextState:          $nextState,
            nextPendingAction:  $pendingAction,
            pendingDataUpdates: $pendingDataUpdates,
            list:               $list,
        );
    }

    /**
     * Workflow is now executing the transaction.
     * Engine transitions to Executing.
     */
    public static function executing(string $reply, string $pendingAction, array $pendingDataUpdates = []): self
    {
        return new self(
            reply:              $reply,
            nextState:          BotState::Executing,
            nextPendingAction:  $pendingAction,
            pendingDataUpdates: $pendingDataUpdates,
        );
    }

    /**
     * Workflow completed successfully — session will be reset.
     */
    public static function done(string $reply): self
    {
        return new self(reply: $reply, workflowComplete: true);
    }

    /**
     * Workflow ended in failure — session will be reset.
     */
    public static function failed(string $reply): self
    {
        return new self(reply: $reply, workflowComplete: true, nextState: BotState::Failed);
    }
}

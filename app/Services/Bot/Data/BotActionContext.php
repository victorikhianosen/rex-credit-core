<?php

namespace App\Services\Bot\Data;

use App\Models\BotConversation;
use App\Models\BotWorkflow;
use App\Services\Bot\Enums\BotChannel;
use App\Services\Bot\Enums\BotIntent;
use App\Services\Bot\Enums\BotState;

readonly class BotActionContext
{
    public function __construct(
        /** Resolved transport channel (WhatsApp or InApp) */
        public BotChannel      $channel,

        /** Session identifier — phone number for WhatsApp, 'app:{id}' for InApp */
        public string          $identifier,

        /** Authenticated borrower ID, or null if unidentified */
        public ?int            $borrowerId,

        /** 'text' or 'image' */
        public string          $messageType,

        /** Decoded message text (null for unsupported types) */
        public ?string         $text,

        /** Media identifier (WhatsApp media_id or InApp media_url) */
        public ?string         $mediaId,

        /** The live session model — actions may still call ConversationSessionService on it */
        public BotConversation $session,

        /** Resolved intent from OpenAI or hardcoded fast-path */
        public BotIntent       $intent,

        /** Raw intent payload array from OpenAIIntentService */
        public array           $intentPayload,

        /** Active bot_workflow row — authoritative step for bill/money actions */
        public ?BotWorkflow    $workflow = null,
    ) {}

    public function currentState(): BotState
    {
        return BotState::fromStringOrIdle($this->session->state ?? 'idle');
    }

    public function pendingAction(): ?string
    {
        return $this->session->pending_action;
    }

    public function pendingData(): array
    {
        return $this->session->pending_data ?? [];
    }

    public function isInApp(): bool
    {
        return $this->channel === BotChannel::InApp;
    }

    public function isWhatsApp(): bool
    {
        return $this->channel === BotChannel::WhatsApp;
    }
}

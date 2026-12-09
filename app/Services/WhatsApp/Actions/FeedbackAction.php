<?php

namespace App\Services\WhatsApp\Actions;

use App\Models\WhatsAppFeedback;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Services\Bot\Enums\BotState;

class FeedbackAction implements BotActionInterface
{
    public function __construct() {}

    public function execute(BotActionContext $context): BotActionResult
    {
        $session = $context->session;
        $pending = $session->pending_data ?? [];
        $message = trim((string) ($pending['feedback_message'] ?? ''));

        if ($message === '') {
            return BotActionResult::transition(
                "Sure. Please tell me your feedback or complaint in one message, and I'll pass it to the team.",
                BotState::Feedbacking,
            );
        }

        WhatsAppFeedback::create([
            'borrower_id'         => $session->borrower_id,
            'bot_conversation_id' => $session->id,
            'phone'               => $context->identifier,
            'message'             => $message,
            'status'              => 'new',
            'source'              => $context->channel->value,
            'metadata'            => [
                'preferred_reply_style' => $pending['preferred_reply_style'] ?? 'english',
            ],
        ]);

        return BotActionResult::done("Thanks. Your feedback has been saved and the team can review it.");
    }
}

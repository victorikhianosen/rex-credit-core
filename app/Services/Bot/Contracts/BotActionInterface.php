<?php

namespace App\Services\Bot\Contracts;

use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;

interface BotActionInterface
{
    /**
     * Execute the action and return a structured result.
     *
     * Actions may still call ConversationSessionService internally for mid-flow
     * state transitions (e.g., idle → awaiting_otp). The BotEngine applies any
     * state specified in BotActionResult after the action returns.
     */
    public function execute(BotActionContext $context): BotActionResult;
}

<?php

namespace App\Services\WhatsApp;

use App\Services\Bot\BotEngine;

/**
 * Thin adapter — keeps the original class name so existing jobs and service
 * bindings continue to work without changes.
 *
 * All orchestration logic has moved to BotEngine which is channel-agnostic
 * and works identically for WhatsApp and InApp sessions.
 */
class BotOrchestrator
{
    public function __construct(
        private BotEngine $engine,
    ) {}

    /**
     * Process a single inbound message from any channel.
     *
     * @param string      $phone     Phone (WhatsApp) or 'app:{borrower_id}' (InApp)
     * @param string      $messageId Unique message identifier
     * @param string      $type      'text' | 'image'
     * @param string|null $text      Decoded message text
     * @param string|null $mediaId   Media identifier (WhatsApp media_id or InApp URL)
     */
    public function handle(
        string  $phone,
        string  $messageId,
        string  $type,
        ?string $text,
        ?string $mediaId,
    ): void {
        $this->engine->handle($phone, $messageId, $type, $text, $mediaId);
    }
}

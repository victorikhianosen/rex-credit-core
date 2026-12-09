<?php

namespace App\Services\Bot;

use App\Services\Bot\Data\BotButtonMessage;
use App\Services\Bot\Data\BotListMessage;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Drop-in replacement for WhatsAppSender in the in-app bot channel.
 *
 * BotOrchestrator type-hints WhatsAppSender, so we extend it and override
 * the methods it actually calls. The container is temporarily rebound
 * to this class by ProcessInAppBotMessageJob — zero changes to BotOrchestrator.
 *
 * Structured messages (list, buttons) emit distinct socket events so the
 * mobile client can render them as native UI components:
 *   reply      → plain text bubble
 *   bot_list   → card/sheet with selectable rows
 *   bot_buttons → row of tappable reply buttons
 */
class InAppReplySender extends WhatsAppSender
{
    public function __construct(
        private string $sessionId,
    ) {
        // Intentionally skip parent constructor — we don't need Meta credentials.
    }

    public function sendText(string $to, string $message): bool
    {
        return $this->emitToNode('reply', ['message' => $message]);
    }

    public function sendList(string $to, BotListMessage $list): bool
    {
        return $this->emitToNode('bot_list', [
            'type'       => 'list',
            'body'       => $list->body,
            'buttonText' => $list->buttonText,
            'sections'   => $list->sections,
        ]);
    }

    public function sendButtons(string $to, BotButtonMessage $buttons): bool
    {
        return $this->emitToNode('bot_buttons', [
            'type'    => 'buttons',
            'body'    => $buttons->body,
            'buttons' => $buttons->buttons,
        ]);
    }

    /**
     * No-op: in-app messages have no "read receipt" equivalent.
     */
    public function markRead(string $messageId): bool
    {
        return true;
    }

    /**
     * In-app media comes as a URL, not a Meta media_id.
     * Fetch the binary directly from the URL.
     */
    public function downloadMedia(string $mediaUrl): ?string
    {
        try {
            $response = Http::get($mediaUrl);
            return $response->successful() ? $response->body() : null;
        } catch (\Throwable $e) {
            Log::error('InAppReplySender::downloadMedia failed', ['url' => $mediaUrl, 'error' => $e->getMessage()]);
            return null;
        }
    }

    private function emitToNode(string $event, array $data): bool
    {
        $nodeUrl = rtrim(config('socket.node_url'), '/');
        $secret  = config('socket.secret');

        try {
            $response = Http::withHeaders([
                'X-Socket-Secret' => $secret,
                'Content-Type'    => 'application/json',
            ])->post("{$nodeUrl}/internal/emit", [
                'room'  => $this->sessionId,
                'event' => $event,
                'data'  => $data,
            ]);

            if ($response->failed()) {
                Log::error('InAppReplySender: failed to emit', [
                    'session_id' => $this->sessionId,
                    'event'      => $event,
                    'status'     => $response->status(),
                    'body'       => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('InAppReplySender: exception', [
                'session_id' => $this->sessionId,
                'event'      => $event,
                'error'      => $e->getMessage(),
            ]);
            return false;
        }
    }
}

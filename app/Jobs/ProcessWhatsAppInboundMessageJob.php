<?php

namespace App\Jobs;

use App\Models\BotConversation;
use App\Models\WhatsAppInboundMessage;
use App\Services\WhatsApp\AudioTranscriptionService;
use App\Services\WhatsApp\BotOrchestrator;
use App\Services\WhatsApp\ReplyRenderer;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessWhatsAppInboundMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $inboundMessageId,
    ) {
        $this->onQueue('whatsapp');
    }

    public function handle(
        WhatsAppSender $sender,
        BotOrchestrator $orchestrator,
        ReplyRenderer $replyRenderer,
        AudioTranscriptionService $audioTranscription,
    ): void {
        $inbound = WhatsAppInboundMessage::find($this->inboundMessageId);
        if (! $inbound) {
            return;
        }

        if ($inbound->status === 'processed') {
            return;
        }

        $claimed = WhatsAppInboundMessage::where('id', $inbound->id)
            ->whereIn('status', ['queued', 'failed'])
            ->update([
                'status' => 'processing',
                'error_message' => null,
                'updated_at' => now(),
            ]);

        if ($claimed === 0) {
            return;
        }

        $text = $inbound->text;
        $type = $inbound->message_type;
        $mediaId = $inbound->media_id;

        try {
            if ($type === 'audio') {
                if (! $mediaId) {
                    throw new \RuntimeException('Audio message missing media_id.');
                }

                $text = $audioTranscription->transcribeWhatsAppAudio($mediaId, $inbound->phone);
                if (! $text) {
                    $style = $replyRenderer->detectPreferredStyle(null);
                    $sessionStub = new BotConversation([
                        'pending_data' => ['preferred_reply_style' => $style],
                    ]);
                    $sender->sendText($inbound->phone, $replyRenderer->render($sessionStub, "I couldn't understand that voice note clearly. Please send it again or type your message."));

                    $inbound->update([
                        'status' => 'processed',
                        'processed_at' => now(),
                        'transcript' => null,
                    ]);

                    return;
                }

                $inbound->transcript = $text;
                $type = 'text';
            }

            if (! in_array($type, ['text', 'image'], true)) {
                $style = $replyRenderer->detectPreferredStyle($text);
                $sessionStub = new BotConversation([
                    'pending_data' => ['preferred_reply_style' => $style],
                ]);
                $sender->sendText($inbound->phone, $replyRenderer->render($sessionStub, "Sorry, I can only understand text, voice notes, and image messages right now."));

                $inbound->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                ]);

                return;
            }

            $orchestrator->handle(
                $inbound->phone,
                $inbound->message_id,
                $type,
                $text,
                $mediaId
            );

            $inbound->update([
                'status' => 'processed',
                'processed_at' => now(),
                'text' => $text,
                'transcript' => $inbound->transcript ?? ($inbound->message_type === 'audio' ? $text : null),
            ]);
        } catch (\Throwable $e) {
            Log::error('ProcessWhatsAppInboundMessageJob failed', [
                'inbound_message_id' => $inbound->id,
                'message_id' => $inbound->message_id,
                'phone' => $inbound->phone,
                'error' => $e->getMessage(),
            ]);

            $inbound->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}

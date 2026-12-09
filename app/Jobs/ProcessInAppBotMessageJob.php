<?php

namespace App\Jobs;

use App\Models\InAppBotMessage;
use App\Services\Bot\BotEngine;
use App\Services\Bot\InAppReplySender;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessInAppBotMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $inboundMessageId,
    ) {
        $this->onQueue('bot');
    }

    public function handle(): void
    {
        $inbound = InAppBotMessage::find($this->inboundMessageId);
        if (! $inbound) {
            return;
        }

        if ($inbound->status === 'processed') {
            return;
        }

        // Claim atomically — prevents duplicate processing on retry
        $claimed = InAppBotMessage::where('id', $inbound->id)
            ->whereIn('status', ['queued', 'failed'])
            ->update([
                'status'        => 'processing',
                'error_message' => null,
                'updated_at'    => now(),
            ]);

        if ($claimed === 0) {
            return;
        }

        try {
            $type = $inbound->message_type;

            if (! in_array($type, ['text', 'image'], true)) {
                $inbound->update(['status' => 'processed', 'processed_at' => now()]);
                return;
            }

            // Rebind WhatsAppSender so BotEngine routes replies to the in-app
            // socket server instead of Meta. InAppReplySender extends WhatsAppSender
            // so it satisfies BotEngine's constructor type hint.
            app()->instance(
                WhatsAppSender::class,
                new InAppReplySender($inbound->session_id)
            );

            try {
                app(BotEngine::class)->handle(
                    $inbound->session_id,
                    (string) $inbound->id,
                    $type,
                    $inbound->text,
                    $inbound->media_url,
                );
            } finally {
                // Always restore the real WhatsAppSender so subsequent jobs in
                // the same worker process (e.g. WhatsApp jobs) are not affected.
                app()->forgetInstance(WhatsAppSender::class);
            }

            $inbound->update([
                'status'       => 'processed',
                'processed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('ProcessInAppBotMessageJob failed', [
                'inbound_message_id' => $inbound->id,
                'session_id'         => $inbound->session_id,
                'error'              => $e->getMessage(),
            ]);

            $inbound->update([
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}

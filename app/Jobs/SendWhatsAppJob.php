<?php

namespace App\Jobs;

use App\Services\MessagingBillingService;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 30;

    /**
     * @param string      $type         'text' | 'template'
     * @param string      $to           Recipient phone in international format (no +), e.g. 2348012345678
     * @param string      $message      Plain text body (used when type = 'text')
     * @param string      $templateName Approved template name (used when type = 'template')
     * @param string      $languageCode e.g. 'en_US'
     * @param array       $params       Ordered {{N}} substitutions for the template body
     */
    public function __construct(
        protected string $type,
        protected string $to,
        protected string $message      = '',
        protected string $templateName = '',
        protected string $languageCode = 'en_US',
        protected array  $params       = [],
        protected ?int   $borrowerId   = null,
        protected ?int   $companyId    = null,
    ) {}

    public function handle(): void
    {
        if (!config('services.whatsapp.enabled', false)) {
            return;
        }

        try {
            $sender = app(WhatsAppSender::class);

            $sent = match ($this->type) {
                'text'     => $sender->sendText($this->to, $this->message),
                'template' => $sender->sendTemplate($this->to, $this->templateName, $this->languageCode, $this->params),
                default    => false,
            };

            if (! $sent && ! in_array($this->type, ['text', 'template'], true)) {
                Log::warning('SendWhatsAppJob: unknown type', ['type' => $this->type]);
            }

            Log::info('SendWhatsAppJob: dispatched', [
                'type' => $this->type,
                'to'   => $this->to,
            ]);

            if ($sent && $this->borrowerId && $this->companyId) {
                app(MessagingBillingService::class)->upsertUsage($this->companyId, $this->borrowerId, 'whatsapp');
            }
        } catch (\Throwable $e) {
            Log::error('SendWhatsAppJob: failed', [
                'type'  => $this->type,
                'to'    => $this->to,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendWhatsAppJob: all attempts failed', [
            'type'  => $this->type,
            'to'    => $this->to,
            'error' => $e->getMessage(),
        ]);
    }
}

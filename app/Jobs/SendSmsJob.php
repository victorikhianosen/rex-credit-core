<?php

namespace App\Jobs;

use App\Services\MessagingBillingService;
use App\Services\Sms\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 30;

    public function __construct(
        protected string $phone,
        protected string $message,
        protected ?int   $borrowerId = null,
        protected ?int   $companyId  = null,
    ) {}

    public function handle(): void
    {
        if (!config('services.sms.enabled', false)) {
            return;
        }

        $result = SmsService::send($this->phone, $this->message);

        if (!$result['success']) {
            Log::warning('SendSmsJob: delivery failed', [
                'phone'   => $this->phone,
                'message' => $result['message'],
                'raw'     => $result['raw'],
            ]);
            return;
        }

        if ($this->borrowerId && $this->companyId) {
            app(MessagingBillingService::class)->upsertUsage($this->companyId, $this->borrowerId, 'sms');
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendSmsJob: all attempts failed', ['phone' => $this->phone, 'error' => $e->getMessage()]);
    }
}

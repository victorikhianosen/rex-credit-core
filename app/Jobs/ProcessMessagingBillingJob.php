<?php

namespace App\Jobs;

use App\Services\MessagingBillingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessMessagingBillingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries   = 1;

    public function __construct(
        private int    $companyId,
        private string $period,
    ) {}

    public function handle(): void
    {
        Log::info("ProcessMessagingBillingJob: start", [
            'company_id' => $this->companyId,
            'period'     => $this->period,
        ]);

        app(MessagingBillingService::class)->processMonthEndBilling($this->companyId, $this->period);

        Log::info("ProcessMessagingBillingJob: done", [
            'company_id' => $this->companyId,
            'period'     => $this->period,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error("ProcessMessagingBillingJob: failed", [
            'company_id' => $this->companyId,
            'period'     => $this->period,
            'error'      => $e->getMessage(),
        ]);
    }
}

<?php

namespace App\Jobs;

use App\Services\LoanProvisioningReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class RefreshLoanProvisioningJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries   = 1;

    protected int $companyId;

    public function __construct(int $companyId)
    {
        $this->companyId = $companyId;
    }

    public function handle(): void
    {
        Log::info("RefreshLoanProvisioningJob: started", ['company_id' => $this->companyId]);

        app(LoanProvisioningReportService::class)
            ->getComputedMap($this->companyId, true, true);

        Cache::forget("prov_report_rebuilding_{$this->companyId}");

        Log::info("RefreshLoanProvisioningJob: completed", ['company_id' => $this->companyId]);
    }

    public function failed(Throwable $e): void
    {
        Cache::forget("prov_report_rebuilding_{$this->companyId}");
        Log::error("RefreshLoanProvisioningJob: failed", [
            'company_id' => $this->companyId,
            'error'      => $e->getMessage(),
        ]);
    }
}

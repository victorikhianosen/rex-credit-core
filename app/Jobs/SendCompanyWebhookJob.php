<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendCompanyWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    protected int $companyId;
    protected array $payload;
    protected ?string $overrideUrl;

    public function __construct(int $companyId, array $payload, ?string $overrideUrl = null)
    {
        $this->companyId   = $companyId;
        $this->payload     = $payload;
        $this->overrideUrl = $overrideUrl;
    }

    /**
     * Dispatch with an explicit URL (savings-level webhook).
     * Auth headers are still sourced from the company record.
     */
    public static function dispatchWithUrl(int $companyId, string $url, array $payload): void
    {
        static::dispatch($companyId, $payload, $url);
    }

    public function handle(): void
    {
        $company = DB::table('companies')->where('id', $this->companyId)->first();

        // Determine URL: savings-level override takes priority, then company-level
        $url = $this->overrideUrl ?? ($company->webhook_url ?? null);

        if (empty($url)) {
            Log::info("SendCompanyWebhookJob: skipped — no webhook_url for company {$this->companyId}");
            return;
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'Content-Type'    => 'application/json',
                    'x-client-id'     => $company->public_key ?? '',
                    'x-client-secret' => $company->secret_key ?? '',
                    'x-source-code'   => $company->business_reg_number ?? '',
                ])
                ->post($url, $this->payload);

            Log::info('SendCompanyWebhookJob: delivered', [
                'company_id' => $this->companyId,
                'url'        => $url,
                'status'     => $response->status(),
                'reference'  => $this->payload['transaction_reference'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('SendCompanyWebhookJob: failed', [
                'company_id' => $this->companyId,
                'url'        => $url,
                'error'      => $e->getMessage(),
                'reference'  => $this->payload['transaction_reference'] ?? null,
            ]);

            throw $e; // allow queue retry
        }
    }
}

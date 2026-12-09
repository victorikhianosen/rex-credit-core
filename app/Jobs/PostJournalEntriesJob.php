<?php

namespace App\Jobs;

use App\Support\EodBatchRef;
use App\Services\GeneralLedgerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PostJournalEntriesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The journal rows to insert.
     *
     * @var array
     */
    protected array $journalRows;
    protected bool $isEod;
    protected ?int $companyId;
    protected ?string $businessDate;
    protected string $module;

    /**
     * Maximum number of tries before failing permanently.
     *
     * @var int
     */
    public int $tries = 3;

    public int $backoff = 30;

    /**
     * Timeout (in seconds) before this job is killed.
     *
     * @var int
     */
    public int $timeout = 600;

    /**
     * Create a new job instance.
     */
    public function __construct(
        array $journalRows,
        bool $isEod = false,
        ?int $companyId = null,
        ?string $businessDate = null,
        string $module = 'GEN'
    )
    {
        $this->journalRows = $journalRows;
        $this->isEod = $isEod;
        $this->companyId = $companyId;
        $this->businessDate = $businessDate;
        $this->module = $module;
        $this->onQueue(config('eod.queues.journals'));
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (empty($this->journalRows)) {
            Log::debug("PostJournalEntriesJob: No journal rows to insert");
            return;
        }

        try {
            if ($this->isEod) {
                $this->journalRows = $this->prefixEodBatchRefs($this->journalRows);
            }

            // Routes through JournalHelper::post() which uses insertOrIgnore —
            // duplicate idempotency_key rows are silently skipped on retry (Bug 1 fix).
            app(GeneralLedgerService::class)->post($this->journalRows);
        } catch (\Throwable $e) {
            Log::error("PostJournalEntriesJob: Journal posting failed — {$e->getMessage()}");
            throw $e;
        }
    }

    private function prefixEodBatchRefs(array $rows): array
    {
        $companyId = $this->companyId ?? (int) ($rows[0]['company_id'] ?? 0);
        if ($companyId <= 0) {
            return $rows;
        }

        $businessDate = EodBatchRef::normalizeDate(
            $this->businessDate
                ?? ($rows[0]['journal_date'] ?? null)
                ?? ($rows[0]['created_at'] ?? null)
                ?? now()->toDateString()
        );

        foreach ($rows as $index => $row) {
            $original = (string) ($row['batch_ref'] ?? $row['link_id'] ?? 'AUTO');
            $rows[$index]['batch_ref'] = EodBatchRef::make($companyId, $businessDate, $this->module, $original);
        }

        return $rows;
    }
}

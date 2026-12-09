<?php

namespace App\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackupFactoryResetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries = 1;

    protected array $tables;
    protected ?int $companyId;
    protected ?string $customLabel;
    protected ?string $cacheKey;

    public function __construct(array $tables, ?int $companyId = null, ?string $customLabel = null, ?string $cacheKey = null)
    {
        $this->tables = $tables;
        $this->companyId = $companyId;
        $this->customLabel = $customLabel;
        $this->cacheKey = $cacheKey;
    }

    public function handle(): void
    {
        DB::reconnect();
        Log::info("BackupFactoryResetJob: started", ["company_id" => $this->companyId, "tables" => count($this->tables)]);
        $connection = config('backup.backup.source.databases.0') ?? config('database.default');
        config([
            "database.connections.{$connection}.dump.includeTables" => $this->tables,
        ]);

        if (empty($this->companyId)) {
            // \Log::warning('BackupFactoryResetJob: missing company_id, falling back to today for business date.');
        }
        $businessDate = Carbon::parse(business_date($this->companyId))->toDateString();
        $createdDate = now()->toDateString();
        $safeLabel = $this->sanitizeFilenameLabel($this->customLabel);
        $prefix = $safeLabel !== '' ? $safeLabel : 'factory_reset';

        $filename = $prefix . '_' . $businessDate . '_' . $createdDate . '_' . now()->format('His') . '.zip';

        try {
            Artisan::call('backup:run', [
                '--only-db' => true,
                '--disable-notifications' => true,
                '--filename' => $filename,
            ]);

            Log::info("BackupFactoryResetJob: completed", ["filename" => $filename]);

            if ($this->cacheKey) {
                Cache::put($this->cacheKey, [
                    'status'   => 'done',
                    'message'  => 'Backup completed: ' . $filename,
                    'filename' => $filename,
                ], now()->addHours(2));
            }
        } catch (\Throwable $e) {
            Log::error("BackupFactoryResetJob: failed", ["error" => $e->getMessage()]);

            if ($this->cacheKey) {
                Cache::put($this->cacheKey, [
                    'status'  => 'failed',
                    'message' => 'Backup failed: ' . $e->getMessage(),
                ], now()->addHours(2));
            }
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error("BackupFactoryResetJob: job failed", ["error" => $e->getMessage()]);

        if ($this->cacheKey) {
            Cache::put($this->cacheKey, [
                'status'  => 'failed',
                'message' => 'Backup failed: ' . $e->getMessage(),
            ], now()->addHours(2));
        }
    }

    private function sanitizeFilenameLabel(?string $label): string
    {
        $value = trim((string) $label);
        if ($value === '') {
            return '';
        }

        // Keep filenames portable: letters, numbers, underscore, hyphen only.
        $value = preg_replace('/[^A-Za-z0-9_-]+/', '-', $value) ?? '';
        $value = trim($value, '-_');
        return substr($value, 0, 80);
    }
}

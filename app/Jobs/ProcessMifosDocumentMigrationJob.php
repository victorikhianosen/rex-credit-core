<?php

namespace App\Jobs;

use App\Jobs\Concerns\NotifiesUserOnCompletion;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Migration\MifosDocumentImporter;
use App\Services\Migration\MifosLegacyFileFetcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Step 09 of the Mifos migration: copies legacy documents (ba_documents and
 * ba_user_profiles.photo_link, exported by database/mifos_exports/09_documents.sql)
 * from legacy storage into this app's upload storage, and attaches them to the
 * borrowers and business applications steps 01-03 created.
 * See MifosDocumentImporter for the matching and type-mapping rules, and
 * MifosLegacyFileFetcher for where each file is read from.
 *
 * Never creates a Borrower, Savings account or business, and never replaces
 * an existing document or a non-blank field. $dryRun checks every file is
 * reachable and reports what WOULD be imported, writing nothing.
 *
 * Unlike the other Mifos steps this is not one DB transaction: every row
 * downloads a file, so each row commits on its own (and its copied file is
 * deleted again if its rows fail to write). Re-running is safe.
 */
class ProcessMifosDocumentMigrationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, NotifiesUserOnCompletion;

    public int $timeout = 3600;
    public int $tries = 1;

    protected string $notifyType = 'mifos_document_migration';

    public const REQUIRED_COLUMNS = ['legacy_ref', 'account_no', 'owner_account_nos', 'document_type', 'source_kind', 'source_ref'];

    protected string $filePath;
    protected int $userId;
    protected bool $dryRun;
    protected ?string $resultCacheKey;
    protected bool $suppressNotification;

    public function __construct(
        string $filePath,
        int $userId,
        bool $dryRun = true,
        ?string $resultCacheKey = null,
        bool $suppressNotification = false
    ) {
        $this->onQueue(config('queue.migration_queue'));
        $this->filePath = $filePath;
        $this->userId = $userId;
        $this->dryRun = $dryRun;
        $this->resultCacheKey = $resultCacheKey;
        $this->suppressNotification = $suppressNotification;
    }

    public function handle(MifosDocumentImporter $importer, MifosLegacyFileFetcher $fetcher, AuditLogService $audit): void
    {
        DB::reconnect();

        $fullPath = storage_path('app/' . $this->filePath);
        if (!file_exists($fullPath)) {
            $this->failEarly("Document CSV file not found: {$this->filePath}");
            return;
        }

        $user = User::find($this->userId);
        if (!$user) {
            $this->failEarly("User {$this->userId} not found.");
            return;
        }

        if (($handle = fopen($fullPath, 'r')) === false) {
            $this->failEarly("Unable to open document CSV file: {$this->filePath}");
            return;
        }

        $headers = fgetcsv($handle, 0, ',');
        if (!$headers) {
            fclose($handle);
            $this->failEarly('Invalid or missing header row in the document CSV file.');
            return;
        }
        $headers = array_map(fn ($h) => strtolower(trim($h)), $headers);

        $missingColumns = array_diff(self::REQUIRED_COLUMNS, $headers);
        if (!empty($missingColumns)) {
            fclose($handle);
            $this->failEarly('Missing required column(s) in the document CSV: ' . implode(', ', $missingColumns));
            return;
        }

        $rows = [];
        $rowNum = 1;
        while (($data = fgetcsv($handle, 0, ',')) !== false) {
            $rowNum++;
            if ($data === [null]) {
                continue;
            }
            $rows[$rowNum] = array_combine($headers, array_pad(array_slice($data, 0, count($headers)), count($headers), null));
        }
        fclose($handle);

        $companyId = (int) $user->company_id;

        try {
            $report = $importer->run(
                $rows,
                $companyId,
                $this->dryRun,
                fn (array $row) => $fetcher->fetch((string) $row['source_kind'], (string) $row['source_ref']),
                fn (array $row) => $fetcher->exists((string) $row['source_kind'], (string) $row['source_ref']),
            );
        } catch (\Throwable $e) {
            Log::error('ProcessMifosDocumentMigrationJob: import failed', [
                'file' => $this->filePath,
                'error' => $e->getMessage(),
            ]);
            $this->failEarly('Document migration failed: ' . $e->getMessage());
            return;
        }

        $message = self::summary($report, $this->dryRun);

        if ($report['errors'] || $report['skipped'] || $report['flagged']) {
            Log::warning('ProcessMifosDocumentMigrationJob: row-level errors/skips/flags', [
                'company_id' => $companyId,
                'dry_run' => $this->dryRun,
                'file' => $this->filePath,
                'error_count' => count($report['errors']),
                'skipped_count' => count($report['skipped']),
                'flagged_count' => count($report['flagged']),
            ]);
        }

        $audit->log([
            'user_id' => $this->userId,
            'user_type' => 'staff',
            'company_id' => $companyId,
            'category' => 'borrower',
            'action' => 'mifos_document_migration',
            'severity' => $this->dryRun ? 'low' : 'high',
            'message' => $message,
            'meta' => [
                'dry_run' => $this->dryRun,
                'imported_count' => $report['imported'],
                'target_count' => $report['targets'],
                'already_present_count' => $report['already_present'],
                'skipped_count' => count($report['skipped']),
                'flagged_count' => count($report['flagged']),
                'error_count' => count($report['errors']),
            ],
        ]);

        $notes = array_merge($report['flagged'], $report['skipped']);

        if (!$this->suppressNotification) {
            $this->notifyUser($message, $report['imported'], count($report['skipped']), $report['errors'], $notes);
        }

        $this->storeSummaryResult($report['imported'], $notes, $report['errors']);
    }

    /** One-line outcome shared with the blob command. */
    public static function summary(array $report, bool $dryRun): string
    {
        $verb = $dryRun ? 'would be copied' : 'copied';

        return ($dryRun ? 'DRY RUN — nothing was changed. ' : '')
            . "Mifos document migration complete: {$report['imported']} file(s) {$verb}, filling {$report['targets']} document slot(s); "
            . "{$report['already_present']} already present, " . count($report['skipped']) . ' skipped, '
            . count($report['flagged']) . ' flagged, ' . count($report['errors']) . ' error(s).';
    }

    private function failEarly(string $message): void
    {
        if (!$this->suppressNotification) {
            $this->notifyUser($message, 0, 0, [$message], []);
        }

        $this->storeSummaryResult(0, [], [$message]);
    }

    private function storeSummaryResult(int $successCount, array $skipped, array $errors): void
    {
        if (!$this->resultCacheKey) {
            return;
        }

        Cache::put($this->resultCacheKey, [
            'success_count' => $successCount,
            'skipped' => $skipped,
            'errors' => $errors,
        ], now()->addHours(6));
    }
}

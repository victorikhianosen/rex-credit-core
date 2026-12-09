<?php

namespace App\Console\Commands;

use App\Jobs\ProcessMifosDocumentMigrationJob;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Migration\MifosDocumentImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-off companion to ProcessMifosDocumentMigrationJob for the legacy
 * ba_documents rows whose file exists only in their `data` blob (no
 * document_path, so they are not in the 09_documents CSV export, and too big
 * to carry through a CSV upload). Reads them straight from the legacy
 * database (the "mifos_legacy" connection) and runs them through the same
 * importer, so matching, type mapping and the never-overwrite rules are
 * identical. Run it after the CSV step; dry run unless --apply is given.
 */
class MigrateMifosDocumentBlobs extends Command
{
    protected $signature = 'mifos:migrate-document-blobs
        {user : ID of the staff user running the migration (its company is the target)}
        {--apply : Write changes; without it this is a dry run}
        {--connection=mifos_legacy : Database connection holding ba_documents}';

    protected $description = 'Copy legacy ba_documents stored as blobs onto migrated borrowers and businesses';

    public function handle(MifosDocumentImporter $importer, AuditLogService $audit): int
    {
        $user = User::find($this->argument('user'));
        if (!$user) {
            $this->error("User {$this->argument('user')} not found.");
            return self::FAILURE;
        }

        $legacy = DB::connection($this->option('connection'));
        $dryRun = !$this->option('apply');

        // Metadata first; the blobs themselves are read one at a time.
        $documents = $legacy->table('ba_documents')
            ->where(fn ($q) => $q->whereNull('document_path')->orWhere('document_path', ''))
            ->whereNotNull('data')
            ->whereRaw('LENGTH(data) > 0')
            ->orderBy('id')
            ->get(['id', 'account_no', 'username', 'document_type', 'document_title', 'document_name', 'verified_status', 'verified_date', 'created_date']);

        if ($documents->isEmpty()) {
            $this->info('No blob-only documents found.');
            return self::SUCCESS;
        }

        $rows = [];
        foreach ($documents as $i => $doc) {
            $accountNo = trim((string) $doc->account_no);

            $rows[$i + 1] = [
                'legacy_ref' => 'ba_documents#' . $doc->id,
                'account_no' => $accountNo,
                'owner_account_nos' => $legacy->table('ba_account')
                    ->where('account_owner_id', $doc->username)
                    ->orderBy('account_no')
                    ->pluck('account_no')
                    ->map(fn ($a) => trim((string) $a))
                    ->filter(fn ($a) => preg_match('/^\d{10}$/', $a))
                    ->implode('|'),
                'business_count' => $accountNo === '' ? 0 : $legacy->table('ba_business')->where('Primary_Account_No', $accountNo)->count(),
                'document_type' => $doc->document_type,
                'document_title' => $doc->document_title,
                'document_name' => $doc->document_name,
                'source_kind' => 'blob',
                'source_ref' => '',
                'verified_status' => $doc->verified_status,
                'verified_date' => $doc->verified_date ? substr((string) $doc->verified_date, 0, 19) : '',
                'created_date' => $doc->created_date ? substr((string) $doc->created_date, 0, 19) : '',
                'legacy_id' => $doc->id,
            ];
        }

        $report = $importer->run(
            $rows,
            (int) $user->company_id,
            $dryRun,
            fn (array $row) => (string) $legacy->table('ba_documents')->where('id', $row['legacy_id'])->value('data'),
            fn (array $row) => true,
        );

        $message = ProcessMifosDocumentMigrationJob::summary($report, $dryRun);

        foreach ($report['flagged'] as $line) {
            $this->warn('FLAG  ' . $line);
        }
        foreach ($report['skipped'] as $line) {
            $this->line('SKIP  ' . $line);
        }
        foreach ($report['errors'] as $line) {
            $this->error('ERROR ' . $line);
        }
        $this->info($message);

        $audit->log([
            'user_id' => $user->id,
            'user_type' => 'staff',
            'company_id' => $user->company_id,
            'category' => 'borrower',
            'action' => 'mifos_document_blob_migration',
            'severity' => $dryRun ? 'low' : 'high',
            'message' => $message,
            'meta' => [
                'dry_run' => $dryRun,
                'imported_count' => $report['imported'],
                'target_count' => $report['targets'],
                'already_present_count' => $report['already_present'],
                'skipped_count' => count($report['skipped']),
                'flagged_count' => count($report['flagged']),
                'error_count' => count($report['errors']),
            ],
        ]);

        return $report['errors'] ? self::FAILURE : self::SUCCESS;
    }
}

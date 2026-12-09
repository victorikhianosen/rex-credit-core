<?php

namespace App\Console\Commands;

use App\Models\BusinessApplication;
use App\Models\Director;
use App\Scopes\CompanyScope;
use App\Services\FileUploadService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * business_applications.logo and business_directors.valid_id_file/utility_bill
 * were excluded from the (now removed) legacy S3-prefix backfill command. This
 * migrates any of those files still sitting only on the local 'public' disk
 * over to the canonical upload disk (S3 in production). Safe to re-run —
 * rows already on the canonical disk, or with no local file to migrate, are
 * skipped.
 */
class BackfillBusinessKycFiles extends Command
{
    protected $signature = 'files:backfill-business-kyc {--dry-run}';

    protected $description = 'Migrate legacy local business_applications/business_directors files to the canonical upload disk';

    public function handle(FileUploadService $files): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $migrated = 0;

        $migrated += $this->backfillColumn(
            BusinessApplication::withoutGlobalScope(CompanyScope::class),
            'logo',
            $files,
            $dryRun
        );

        $migrated += $this->backfillColumn(Director::query(), 'valid_id_file', $files, $dryRun);
        $migrated += $this->backfillColumn(Director::query(), 'utility_bill', $files, $dryRun);

        $this->info("Backfill complete. {$migrated} file(s) migrated." . ($dryRun ? ' (dry run)' : ''));

        return self::SUCCESS;
    }

    private function backfillColumn(Builder $query, string $column, FileUploadService $files, bool $dryRun): int
    {
        $count = 0;

        $query->whereNotNull($column)
            ->where($column, '!=', '')
            ->chunkById(100, function ($rows) use ($column, $files, $dryRun, &$count) {
                foreach ($rows as $row) {
                    $path = (string) $row->{$column};

                    if ($path === '' || str_starts_with($path, 'http') || str_starts_with($path, 'data:') || str_starts_with($path, 's3:')) {
                        continue;
                    }

                    $normalised = ltrim($path, '/');
                    if (str_starts_with($normalised, 'public/')) {
                        $normalised = substr($normalised, 7);
                    }

                    if ($files->exists($normalised)) {
                        continue;
                    }

                    if (!Storage::disk('public')->exists($normalised)) {
                        continue;
                    }

                    $count++;
                    $this->line("Migrating {$row->getTable()}#{$row->id}.{$column}: {$normalised}");

                    if ($dryRun) {
                        continue;
                    }

                    $files->put($normalised, Storage::disk('public')->get($normalised));
                }
            });

        return $count;
    }
}

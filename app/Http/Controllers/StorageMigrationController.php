<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StorageMigrationController extends Controller
{
    /**
     * Show migration status — how many files exist locally vs already on S3.
     */
    public function index()
    {
        $localFiles  = $this->localFiles();
        $alreadyOnS3 = 0;

        foreach ($localFiles as $relativePath) {
            if (Storage::disk('s3-uploads')->exists($relativePath)) {
                $alreadyOnS3++;
            }
        }

        return view('admin.storage_migration', [
            'total'       => count($localFiles),
            'alreadyOnS3' => $alreadyOnS3,
            'pending'     => count($localFiles) - $alreadyOnS3,
        ]);
    }

    /**
     * Migrate all local public files to the s3-uploads disk.
     * Skips files that already exist on S3 (idempotent — safe to run multiple times).
     */
    public function migrate(Request $request)
    {
        if (!app()->environment('production')) {
            return back()->with('error', 'Migration to S3 is only available in the production environment.');
        }

        $localFiles = $this->localFiles();
        $uploaded   = 0;
        $skipped    = 0;
        $failed     = [];

        foreach ($localFiles as $relativePath) {
            try {
                if (Storage::disk('s3-uploads')->exists($relativePath)) {
                    $skipped++;
                    continue;
                }

                $absolutePath = storage_path('app/public/' . $relativePath);
                $stream       = fopen($absolutePath, 'rb');

                Storage::disk('s3-uploads')->put($relativePath, $stream);

                if (is_resource($stream)) {
                    fclose($stream);
                }

                $uploaded++;
            } catch (\Throwable $e) {
                $failed[] = $relativePath . ' — ' . $e->getMessage();
            }
        }

        $message = "Migration complete. Uploaded: {$uploaded}, Skipped (already on S3): {$skipped}.";

        if (!empty($failed)) {
            $message .= ' Failed: ' . count($failed) . '. Check logs for details.';
            \Log::error('S3 migration failures', $failed);
        }

        return back()->with('success', $message);
    }

    /**
     * Returns all relative file paths found under storage/app/public/.
     * Directories like exports/ and tmp/ that hold ephemeral files are excluded.
     *
     * @return string[]
     */
    private function localFiles(): array
    {
        $publicDisk = Storage::disk('public');
        $exclude    = ['tmp', 'batch_upload_previews', 'bulk_upload_results', 'exports'];

        $allFiles = $publicDisk->allFiles();

        return array_values(array_filter($allFiles, function (string $path) use ($exclude) {
            $topDir = explode('/', $path)[0];
            return !in_array($topDir, $exclude, true);
        }));
    }
}

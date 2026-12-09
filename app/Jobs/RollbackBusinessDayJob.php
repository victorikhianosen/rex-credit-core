<?php

namespace App\Jobs;

use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Process\Process;
use ZipArchive;

class RollbackBusinessDayJob implements ShouldQueue
{

    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;
    public int $tries   = 1;

    protected $companyId;
    protected $latestBackup;

    public function __construct($companyId, $latestBackup)
    {
        $this->companyId = $companyId;
        $this->latestBackup = $latestBackup;
    }

    public function handle(): void
    {
        DB::reconnect();
        Log::info("RollbackBusinessDayJob: started for company_id={$this->companyId}", ['backup' => $this->latestBackup]);

        $companyId = $this->companyId;
        $backupPath = $this->latestBackup;
        $company = Company::find($companyId); 

        try {
            if (!file_exists($backupPath)) {
                throw new \Exception("Backup file not found: {$backupPath}");
            }
            $isSql = str_ends_with(strtolower($backupPath), '.sql');
            $isZip = str_ends_with(strtolower($backupPath), '.zip');
            if (!$isSql && !$isZip) {
                throw new \Exception("Invalid backup file type: {$backupPath}");
            }

             DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            $sqlPath = $backupPath;
            $tempDir = null;

            if ($isZip) {
                $zip = new ZipArchive();
                if ($zip->open($backupPath) !== true) {
                    throw new \Exception("Failed to open backup zip: {$backupPath}");
                }

                $sqlEntry = null;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $stat = $zip->statIndex($i);
                    $name = $stat['name'] ?? '';
                    if (str_ends_with($name, '.sql') && str_contains($name, 'db-dumps/')) {
                        $sqlEntry = $name;
                        break;
                    }
                }

                if (!$sqlEntry) {
                    $zip->close();
                    throw new \Exception("No SQL dump found inside backup zip.");
                }

                $tempDir = storage_path('app/rollback_tmp_' . $companyId . '_' . time());
                if (!is_dir($tempDir) && !mkdir($tempDir, 0775, true)) {
                    $zip->close();
                    throw new \Exception("Failed to create temp directory: {$tempDir}");
                }

                if (!$zip->extractTo($tempDir, [$sqlEntry])) {
                    $zip->close();
                    throw new \Exception("Failed to extract SQL dump from zip.");
                }
                $zip->close();

                $sqlPath = $tempDir . DIRECTORY_SEPARATOR . $sqlEntry;
                if (!file_exists($sqlPath)) {
                    throw new \Exception("Extracted SQL file not found: {$sqlPath}");
                }
            }

            $connection = config('database.default');
            $dbConfig = config("database.connections.{$connection}");
            if (empty($dbConfig)) {
                throw new \Exception("Database connection not found: {$connection}");
            }

            $host = $dbConfig['host'] ?? '127.0.0.1';
            $port = $dbConfig['port'] ?? 3306;
            $database = $dbConfig['database'] ?? null;
            $username = $dbConfig['username'] ?? null;
            $password = $dbConfig['password'] ?? null;

            if (!$database || !$username) {
                throw new \Exception("Database credentials are missing for connection: {$connection}");
            }

            $passwordArg = $password !== null && $password !== '' ? "-p" . $password : '';
            $command = sprintf(
                'mysql --host=%s --port=%d --user=%s %s %s < %s',
                escapeshellarg($host),
                (int) $port,
                escapeshellarg($username),
                $passwordArg,
                escapeshellarg($database),
                escapeshellarg($sqlPath)
            );

            $process = Process::fromShellCommandline($command);
            $process->setTimeout(1200);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new \Exception("MySQL restore failed: " . $process->getErrorOutput());
            }

            if ($tempDir && is_dir($tempDir)) {
                $this->deleteDirectory($tempDir);
            }

            $rollbackDate = $this->extractBackupDate($backupPath)
                ?? Carbon::createFromFormat('Y-m-d', business_date($companyId))->subDay()->toDateString();
            $company->update([
                'is_business_open' => true,
                'business_date' => $rollbackDate,
            ]);

            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            Log::info("Rollback completed for company {$companyId} to {$rollbackDate}");
        } catch (\Throwable $e) {
            Log::error("Rollback failed for company {$companyId}: {$e->getMessage()}");
        }
    }

    private function deleteDirectory(string $dir): void
    {
        $items = array_diff(scandir($dir), ['.', '..']);
        foreach ($items as $item) {
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function extractBackupDate(string $path): ?string
    {
        $filename = basename($path);
        if (preg_match('/_(\d{4}-\d{2}-\d{2})_(\d{4}-\d{2}-\d{2})(?:_\d{6})?\.(zip|sql)$/i', $filename, $m)) {
            return $m[1];
        }
        if (preg_match('/_(\d{4}-\d{2}-\d{2})_\d{6}\.(zip|sql)$/i', $filename, $m)) {
            return $m[1];
        }
        if (preg_match('/_(\d{8})_\d{6}\.(zip|sql)$/i', $filename, $m)) {
            return substr($m[1], 0, 4) . '-' . substr($m[1], 4, 2) . '-' . substr($m[1], 6, 2);
        }
        return null;
    }
}

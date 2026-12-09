<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DailyDbBackup extends Command
{
    protected $signature = 'db:backup-daily';
    protected $description = 'Create a daily SQL dump for important tables and keep for 30 days.';

    private const TABLES = [
        'chart_of_accounts',
        'borrowers',
        'borrower_files',
        'business_applications',
        'business_directors',
        'fixed_deposits',
        'interest_accruals',
        'interest_accruals_details',
        'journals',
        'schedules',
        'custom_fields',
        'kyc_documents',
        'loans',
        'loan_account_transactions',
        'loan_applications',
        'loan_files',
        'notifications',
        'assets',
        'repayments',
        'savings',
        'savings_transactions',
        'savings_daily_balances',
        'customer_balance_snapshots',
    ];

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $dir = 'db_backups';
        if (!$disk->exists($dir)) {
            $disk->makeDirectory($dir);
        }

        $date = now()->format('Ymd_His');
        $filename = "{$dir}/daily_backup_{$date}.sql";
        $fullPath = storage_path("app/{$filename}");

        $fh = fopen($fullPath, 'w');
        if (!$fh) {
            $this->error('Unable to create backup file.');
            return self::FAILURE;
        }

        fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\n");

        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $createRow = DB::select("SHOW CREATE TABLE `{$table}`");
            if (!empty($createRow[0])) {
                $createStmt = array_values((array) $createRow[0])[1] ?? null;
                if ($createStmt) {
                    fwrite($fh, "\n-- Table: {$table}\n");
                    fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
                    fwrite($fh, $createStmt . ";\n");
                }
            }

            $columns = Schema::getColumnListing($table);
            if (empty($columns)) {
                continue;
            }
            $orderCol = in_array('id', $columns, true) ? 'id' : $columns[0];

            $query = DB::table($table)->orderBy($orderCol);
            $query->chunk(500, function ($rows) use ($fh, $table, $columns) {
                if ($rows->isEmpty()) {
                    return;
                }

                $colList = '`' . implode('`,`', $columns) . '`';
                $values = [];
                foreach ($rows as $row) {
                    $vals = [];
                    foreach ($columns as $col) {
                        $val = $row->{$col};
                        if (is_null($val)) {
                            $vals[] = 'NULL';
                        } elseif (is_numeric($val)) {
                            $vals[] = (string) $val;
                        } else {
                            $vals[] = DB::getPdo()->quote((string) $val);
                        }
                    }
                    $values[] = '(' . implode(',', $vals) . ')';
                }

                $insert = "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $values) . ";\n";
                fwrite($fh, $insert);
            });
        }

        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);

        $this->pruneOldBackups($disk, $dir, 30);

        $this->info("Backup completed: {$filename}");
        return self::SUCCESS;
    }

    private function pruneOldBackups($disk, string $dir, int $days): void
    {
        $cutoff = now()->subDays($days)->timestamp;
        foreach ($disk->files($dir) as $file) {
            $full = storage_path('app/' . $file);
            $mtime = @filemtime($full);
            if ($mtime && $mtime < $cutoff) {
                $disk->delete($file);
            }
        }
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class EncryptSensitiveFields extends Command
{
    protected $signature = 'encrypt:sensitive-fields {--dry-run : Preview what would be encrypted without writing to the database}';

    protected $description = 'Encrypt existing plain-text BVN, NIN, and DOB values across all affected tables';

    private array $tables = [
        'borrowers'          => ['bvn', 'nin', 'dob'],
        'loan_applications'  => ['bvn', 'nin', 'dob'],
        'business_directors' => ['bvn', 'dob'],
        'next_of_kins'       => ['dob'],
    ];

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN — no changes will be written.');
        }

        foreach ($this->tables as $table => $columns) {
            $this->encryptTable($table, $columns, $dryRun);
        }

        $this->info('Done.');

        return self::SUCCESS;
    }

    private function encryptTable(string $table, array $columns, bool $dryRun): void
    {
        $this->line("Processing <info>{$table}</info>...");

        $total = 0;

        DB::table($table)->orderBy('id')->chunk(500, function ($rows) use ($table, $columns, $dryRun, &$total) {
            foreach ($rows as $row) {
                $updates = [];

                foreach ($columns as $column) {
                    $value = $row->$column ?? null;

                    if ($value === null || $value === '') {
                        continue;
                    }

                    if ($this->isAlreadyEncrypted($value)) {
                        continue;
                    }

                    $updates[$column] = Crypt::encryptString($value);
                }

                if (empty($updates)) {
                    continue;
                }

                if (!$dryRun) {
                    DB::table($table)->where('id', $row->id)->update($updates);
                }

                $total++;
            }
        });

        $verb = $dryRun ? 'would encrypt' : 'encrypted';
        $this->line("  → {$verb} <comment>{$total}</comment> row(s).");
    }

    private function isAlreadyEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);
            return true;
        } catch (DecryptException) {
            return false;
        }
    }
}

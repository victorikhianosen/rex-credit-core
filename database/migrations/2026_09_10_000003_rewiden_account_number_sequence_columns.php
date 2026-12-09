<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Re-apply the BIGINT UNSIGNED widths on the account-number sequence tables.
 *
 * 2026_08_20_000002_fix_account_number_sequences_column_widths already does
 * this, BUT it is Schema::hasTable() guarded — on any DB where it ran while
 * `account_number_sequences` did not yet exist (e.g. staging-rexcore, where
 * the table is created later by rexmobileapp / a prod dump / the ported
 * 2026_08_04_000001 create), it was recorded as "migrated" having done
 * nothing, and Laravel will never re-run it. The table then ends up with a
 * signed INT `last_minted`, and every mint above 2147483647 fails with
 * SQLSTATE[22003] "Out of range value for column 'last_minted'".
 *
 * This migration is fresh (so it is pending everywhere), idempotent
 * (MODIFY to a type a column already has is a MySQL no-op), guarded by
 * hasTable, and best-effort — it logs rather than aborts the run if the DB
 * user lacks ALTER, since the loud failure is the mint itself.
 */
return new class extends Migration
{
    /** table => [columns that must be BIGINT UNSIGNED] with their null/default clause */
    private array $targets = [
        'account_number_sequences' => [
            'range_start' => 'NOT NULL DEFAULT 0',
            'range_end'   => 'NOT NULL DEFAULT 0',
            'last_minted' => 'NULL',
            'company_id'  => 'NULL',
        ],
        'virtual_account_number_sequences' => [
            'range_start' => 'NOT NULL DEFAULT 0',
            'range_end'   => 'NOT NULL DEFAULT 0',
            'last_minted' => 'NULL',
        ],
    ];

    public function up(): void
    {
        foreach ($this->targets as $table => $cols) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($cols as $col => $clause) {
                if (! Schema::hasColumn($table, $col)) {
                    continue;
                }

                try {
                    if (str_contains($clause, 'NOT NULL')) {
                        DB::statement("UPDATE `{$table}` SET `{$col}` = 0 WHERE `{$col}` IS NULL");
                    }
                    DB::statement("ALTER TABLE `{$table}` MODIFY `{$col}` BIGINT UNSIGNED {$clause}");
                } catch (\Throwable $e) {
                    Log::warning("rewiden_account_number_sequence_columns: {$table}.{$col} — " . $e->getMessage());
                }
            }
        }

        // Surface (warn, don't abort) any column that is still not bigint.
        foreach ($this->targets as $table => $cols) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            try {
                $narrow = collect(DB::select(
                    'SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS
                       WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME IN (' . implode(',', array_fill(0, count($cols), '?')) . ')',
                    array_merge([DB::connection()->getDatabaseName(), $table], array_keys($cols))
                ))->reject(fn ($r) => str_starts_with(strtolower($r->COLUMN_TYPE), 'bigint'));

                if ($narrow->isNotEmpty()) {
                    Log::warning(sprintf(
                        'rewiden_account_number_sequence_columns: %s still narrow on "%s": %s (check MySQL ALTER privilege)',
                        $table,
                        DB::connection()->getDatabaseName(),
                        $narrow->map(fn ($r) => "{$r->COLUMN_NAME} ({$r->COLUMN_TYPE})")->implode(', ')
                    ));
                }
            } catch (\Throwable $e) {
                Log::warning('rewiden_account_number_sequence_columns: width check failed — ' . $e->getMessage());
            }
        }
    }

    public function down(): void
    {
        // Widening is a one-way fix — no safe narrowing rollback.
    }
};

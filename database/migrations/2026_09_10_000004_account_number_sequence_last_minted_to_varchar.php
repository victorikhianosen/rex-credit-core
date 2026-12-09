<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Store the account-number-sequence cursor as VARCHAR, not an integer type.
 *
 * The real fix for the truncation is app-side — bind the value as a string and
 * use emulated prepares (see the AccountNumberSequence model casts and
 * config/database.php). A VARCHAR column is defence in depth: it removes the
 * last way a 10-digit value on this table can be mangled by an integer width,
 * whatever a future driver, client build, or sql_mode does.
 *
 * Also NULLs any cursor that is provably corrupt — it sits below its own
 * range_start, the signature of an earlier 32-bit wrap (e.g. 9976000001 stored
 * as 1386065409) — so the next mint walks cleanly from range_start.
 *
 * Guarded + best-effort per the staging-failure lesson: log, don't abort the
 * run, if the table is absent or the DB user lacks ALTER.
 */
return new class extends Migration
{
    private array $tables = ['account_number_sequences', 'virtual_account_number_sequences'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'last_minted')) {
                continue;
            }

            try {
                // MODIFY to a type the column already has is a MySQL no-op.
                DB::statement("ALTER TABLE `{$table}` MODIFY `last_minted` VARCHAR(20) NULL");
            } catch (\Throwable $e) {
                Log::warning("account_number_sequence_last_minted_to_varchar: {$table} — " . $e->getMessage());

                continue;
            }

            if (! Schema::hasColumn($table, 'range_start')) {
                continue;
            }

            try {
                $fixed = DB::update(
                    "UPDATE `{$table}` SET `last_minted` = NULL
                       WHERE `last_minted` IS NOT NULL
                         AND CAST(`last_minted` AS UNSIGNED) < CAST(`range_start` AS UNSIGNED)"
                );

                if ($fixed > 0) {
                    Log::warning("account_number_sequence_last_minted_to_varchar: {$table} — NULLed {$fixed} cursor(s) below range_start (32-bit wrap signature)");
                }
            } catch (\Throwable $e) {
                Log::warning("account_number_sequence_last_minted_to_varchar: {$table} repair — " . $e->getMessage());
            }
        }
    }

    public function down(): void
    {
        // One-way: narrowing the cursor back to an integer type is the bug.
    }
};

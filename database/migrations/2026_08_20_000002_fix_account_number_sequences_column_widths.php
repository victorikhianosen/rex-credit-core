<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * account_number_sequences on the rexcore database was created before bigint widths
     * were enforced. A 10-digit account number above 2147483647 (e.g. 2200000001)
     * overflows a signed INT and fails every mint with SQLSTATE[22003].
     * Force all numeric range/counter columns to BIGINT UNSIGNED here.
     */
    public function up(): void
    {
        if (! Schema::hasTable('account_number_sequences')) {
            return;
        }

        DB::statement('ALTER TABLE account_number_sequences MODIFY range_start BIGINT UNSIGNED NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE account_number_sequences MODIFY range_end BIGINT UNSIGNED NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE account_number_sequences MODIFY last_minted BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE account_number_sequences MODIFY company_id BIGINT UNSIGNED NULL');

        $narrow = collect(DB::select(
            'SELECT COLUMN_NAME, COLUMN_TYPE
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = ?
                AND TABLE_NAME = ?
                AND COLUMN_NAME IN (?, ?, ?, ?)',
            [DB::connection()->getDatabaseName(), 'account_number_sequences',
                'range_start', 'range_end', 'last_minted', 'company_id']
        ))->reject(fn ($row) => str_starts_with(strtolower($row->COLUMN_TYPE), 'bigint'))
            ->pluck('COLUMN_TYPE', 'COLUMN_NAME');

        if ($narrow->isNotEmpty()) {
            throw new RuntimeException(
                'account_number_sequences columns are still too narrow on database "'
                .DB::connection()->getDatabaseName().'": '
                .$narrow->map(fn ($type, $col) => "{$col} ({$type})")->implode(', ')
                .'. Check the MySQL user has ALTER privilege.'
            );
        }
    }

    public function down(): void
    {
        // Widths are a one-way fix; no safe narrowing rollback.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('journals')) {
            return;
        }

        if ($this->driver() !== 'mysql') {
            return;
        }

        if (!$this->hasColumn('balance_mode')) {
            DB::statement(
                "ALTER TABLE `journals`
                    ADD COLUMN `balance_mode` ENUM('computed', 'append') NOT NULL DEFAULT 'computed'
                    AFTER `balance_after`"
            );
        }

        if (!$this->hasColumn('idempotency_key')) {
            DB::statement(
                "ALTER TABLE `journals`
                    ADD COLUMN `idempotency_key` VARCHAR(191) NULL
                    AFTER `balance_mode`"
            );
        }

        if ($this->hasColumn('idempotency_key') && !$this->hasIndex('uq_journals_idempotency_key')) {
            DB::statement(
                'ALTER TABLE `journals`
                    ADD UNIQUE INDEX `uq_journals_idempotency_key` (`idempotency_key`)'
            );
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive. This migration repairs a schema drift
        // where migrations were recorded as ran but the columns were missing.
    }

    private function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    private function hasColumn(string $column): bool
    {
        return !empty(DB::select(
            "SELECT 1
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'journals'
               AND column_name = ?
             LIMIT 1",
            [$column]
        ));
    }

    private function hasIndex(string $index): bool
    {
        return !empty(DB::select(
            "SELECT 1
             FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name = 'journals'
               AND index_name = ?
             LIMIT 1",
            [$index]
        ));
    }
};

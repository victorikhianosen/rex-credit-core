<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('journals')) {
            return;
        }

        Schema::table('journals', function (Blueprint $table) {
            // 'computed' = legacy row written before append-only migration; has a valid balance_after
            // 'append'   = new row written post-migration; balance_after is intentionally null
            if (!Schema::hasColumn('journals', 'balance_mode')) {
                $table->enum('balance_mode', ['computed', 'append'])
                    ->default('computed')
                    ->after('balance_after');
            }

            // Unique key that prevents double-counting on job retry (Bug 1 fix).
            // batch_ref is unique per loan + date + type (set by EodBatchRef::make),
            // so (batch_ref, coa_id, type) is sufficient for EOD entries.
            // link_id + link_type scope it per source document.
            if (!Schema::hasColumn('journals', 'idempotency_key')) {
                $table->string('idempotency_key', 191)->nullable()->after('balance_mode');
            }
        });

        if (Schema::hasColumn('journals', 'idempotency_key') && !$this->hasIndex('uq_journals_idempotency_key')) {
            Schema::table('journals', function (Blueprint $table) {
                $table->unique('idempotency_key', 'uq_journals_idempotency_key');
            });
        }

        // All existing rows are pre-migration computed rows.
        DB::statement("UPDATE journals SET balance_mode = 'computed' WHERE balance_mode = 'computed'");
    }

    public function down(): void
    {
        if (!Schema::hasTable('journals')) {
            return;
        }

        if ($this->hasIndex('uq_journals_idempotency_key')) {
            Schema::table('journals', function (Blueprint $table) {
                $table->dropUnique('uq_journals_idempotency_key');
            });
        }

        $columnsToDrop = array_values(array_filter(
            ['balance_mode', 'idempotency_key'],
            fn ($c) => Schema::hasColumn('journals', $c)
        ));

        if (!empty($columnsToDrop)) {
            Schema::table('journals', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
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

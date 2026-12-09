<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('journals')) {
            return;
        }

        $supportsAfter = DB::connection()->getDriverName() === 'mysql';

        if (!Schema::hasColumn('journals', 'balance_mode')) {
            Schema::table('journals', function (Blueprint $table) use ($supportsAfter) {
                $column = $table->enum('balance_mode', ['computed', 'append'])
                    ->default('computed');

                if ($supportsAfter) {
                    $column->after('balance_after');
                }
            });
        }

        if (!Schema::hasColumn('journals', 'idempotency_key')) {
            Schema::table('journals', function (Blueprint $table) use ($supportsAfter) {
                $column = $table->string('idempotency_key', 191)->nullable();

                if ($supportsAfter) {
                    $column->after(Schema::hasColumn('journals', 'balance_mode') ? 'balance_mode' : 'balance_after');
                }
            });
        }

        if (
            Schema::hasColumn('journals', 'idempotency_key') &&
            !$this->hasIndex('journals', 'uq_journals_idempotency_key')
        ) {
            Schema::table('journals', function (Blueprint $table) {
                $table->unique('idempotency_key', 'uq_journals_idempotency_key');
            });
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive. This repair may no-op on clean databases
        // where the original 000002 migration already created these columns.
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            return !empty(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]));
        }

        if ($driver === 'sqlite') {
            foreach (DB::select("PRAGMA index_list('{$table}')") as $index) {
                if (($index->name ?? null) === $indexName) {
                    return true;
                }
            }

            return false;
        }

        return false;
    }
};

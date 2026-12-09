<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ported from rexmobileapp's migration of the same name. rexcore writes
 * savings_transactions.category (bulk import, ledger service). Usually already
 * present on a production-derived DB — included so a rexcore-only DB is
 * complete. Identical filename for shared-DB dedupe; hasTable() + hasColumn()
 * guards so it can't abort a run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('savings_transactions')) {
            return;
        }

        if (! Schema::hasColumn('savings_transactions', 'category')) {
            Schema::table('savings_transactions', function (Blueprint $table) {
                $table->string('category')->nullable()->after('transaction_description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('savings_transactions') && Schema::hasColumn('savings_transactions', 'category')) {
            Schema::table('savings_transactions', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ported from rexmobileapp's migration of the same name so a rexcore-only
 * deployment (e.g. hq.rexmfbank.com) gets this column too — SavingsLedgerService
 * and the bulk savings CSV import write `session_id` on savings_transactions.
 *
 * Identical filename so the shared `migrations` table dedupes on a genuinely
 * shared DB; hasTable() + hasColumn() guards so it never aborts a run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('savings_transactions')) {
            return;
        }

        if (! Schema::hasColumn('savings_transactions', 'session_id')) {
            Schema::table('savings_transactions', function (Blueprint $table) {
                $table->string('session_id')->nullable()->after('reference')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('savings_transactions') && Schema::hasColumn('savings_transactions', 'session_id')) {
            Schema::table('savings_transactions', function (Blueprint $table) {
                $table->dropColumn('session_id');
            });
        }
    }
};

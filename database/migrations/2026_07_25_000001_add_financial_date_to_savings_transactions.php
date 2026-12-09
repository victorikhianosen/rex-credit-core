<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Ported from rexmobileapp's migration of the same name so a rexcore-only
 * deployment (e.g. hq.rexmfbank.com) gets this column — SavingsLedgerService,
 * ProcessSavingsCsvJob and the bulk savings CSV import all write
 * savings_transactions.financial_date, which was failing every insert with
 * "Unknown column 'financial_date'".
 *
 * Identical filename so the shared `migrations` table dedupes on a genuinely
 * shared DB. Guards:
 *   - hasTable()  — skip entirely if the table isn't there yet
 *   - hasColumn() — don't re-add
 *   - the legacy-data backfill is wrapped in try/catch so a bad
 *     transaction_date value can't abort the whole migration run
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('savings_transactions')) {
            return;
        }

        if (! Schema::hasColumn('savings_transactions', 'financial_date')) {
            Schema::table('savings_transactions', function (Blueprint $table) {
                $table->date('financial_date')->nullable()->after('transaction_date')->index();
            });
        }

        // Backfill: existing rows used business_date as transaction_date. Some
        // legacy rows stored transaction_date as a Unix timestamp integer
        // instead of a DATE string — detect with a numeric regex and convert
        // via FROM_UNIXTIME(). Best-effort: log and move on if it errors.
        try {
            DB::statement("
                UPDATE savings_transactions
                SET financial_date = CASE
                    WHEN transaction_date REGEXP '^[0-9]+$'
                        THEN DATE(FROM_UNIXTIME(CAST(transaction_date AS UNSIGNED)))
                    ELSE DATE(transaction_date)
                END
                WHERE financial_date IS NULL
            ");
        } catch (\Throwable $e) {
            Log::warning('add_financial_date_to_savings_transactions: backfill skipped — ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('savings_transactions') && Schema::hasColumn('savings_transactions', 'financial_date')) {
            Schema::table('savings_transactions', function (Blueprint $table) {
                $table->dropColumn('financial_date');
            });
        }
    }
};

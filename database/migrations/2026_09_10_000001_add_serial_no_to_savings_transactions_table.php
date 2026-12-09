<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ported verbatim from rexmobileapp's migration of the same name so a
 * rexcore-only deployment can stand this column up itself — rexcore reads
 * it (App\Services\SavingsSubAccounts\TerminalLedgerReader,
 * TerminalController::transactions) but never wrote a migration for it,
 * which crashed production with SQLSTATE[42S22] "Unknown column
 * 'sub_account_number'" the moment rexmobileapp's own migration hadn't
 * reached that server yet. On a genuinely shared DB, whichever app migrates
 * first records this filename in the shared `migrations` table and the
 * other app's run just skips it.
 *
 * POS-origin savings_transactions rows are currently only tagged with the
 * terminal serial inside the `data` JSON blob (`data->serialNo`), which is
 * unindexed. A real indexed column makes filtering to one terminal cheap.
 *
 * hasColumn()-guarded. Backfill of existing rows is a separate,
 * rexmobileapp-owned command (pos:backfill-savings-transaction-serial-no) —
 * out of scope here; new rows get it going forward regardless.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('savings_transactions')) {
            return;
        }

        if (! Schema::hasColumn('savings_transactions', 'serial_no')) {
            Schema::table('savings_transactions', function (Blueprint $table) {
                $table->string('serial_no', 64)->nullable();
                $table->index('serial_no', 'savings_transactions_serial_no_index');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('savings_transactions')) {
            return;
        }

        if (Schema::hasColumn('savings_transactions', 'serial_no')) {
            Schema::table('savings_transactions', function (Blueprint $table) {
                $table->dropIndex('savings_transactions_serial_no_index');
                $table->dropColumn('serial_no');
            });
        }
    }
};

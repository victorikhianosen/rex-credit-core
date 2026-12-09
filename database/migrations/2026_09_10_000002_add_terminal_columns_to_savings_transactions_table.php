<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ported verbatim (guards aside) from rexmobileapp's migration of the same
 * name — see 2026_09_10_000001_add_serial_no_to_savings_transactions_table
 * in this same directory for why this needs to exist on rexcore's side too.
 * This is the migration production was actually missing: the crash was
 * specifically "Unknown column 'sub_account_number'".
 *
 * Single-ledger POS model: instead of a parallel savings_sub_accounts_transactions
 * table, every POS credit stays one row in savings_transactions (on the parent
 * business savings account) tagged with the terminal it came through. A terminal's
 * history / totals are then a filter on this one table; the parent's are the same
 * table filtered by savings_id.
 *
 * Three tags, any of which filters a terminal (all resolve to the same terminal):
 *   - serial_no          (previous migration — human-readable device serial)
 *   - terminal_id         (FK-by-convention into `terminals`, survives serial swaps)
 *   - sub_account_number  (the terminal's own NUBAN in savings_sub_accounts)
 *
 * hasColumn()-guarded; backfill is rexmobileapp's
 * pos:backfill-savings-transaction-serial-no, not done here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('savings_transactions')) {
            return;
        }

        Schema::table('savings_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('savings_transactions', 'terminal_id')) {
                $table->unsignedBigInteger('terminal_id')->nullable();
                $table->index('terminal_id', 'savings_transactions_terminal_id_index');
            }
            if (! Schema::hasColumn('savings_transactions', 'sub_account_number')) {
                $table->string('sub_account_number', 32)->nullable();
                $table->index('sub_account_number', 'savings_transactions_sub_account_number_index');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('savings_transactions')) {
            return;
        }

        Schema::table('savings_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('savings_transactions', 'sub_account_number')) {
                $table->dropIndex('savings_transactions_sub_account_number_index');
                $table->dropColumn('sub_account_number');
            }
            if (Schema::hasColumn('savings_transactions', 'terminal_id')) {
                $table->dropIndex('savings_transactions_terminal_id_index');
                $table->dropColumn('terminal_id');
            }
        });
    }
};

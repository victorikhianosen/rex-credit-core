<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('savings_transactions', function (Blueprint $table) {
            // Only add if it doesn't exist
            if (!Schema::hasColumn('savings_transactions', 'coa')) {
                $table->string('coa')->nullable()->after('status_id');
            }
        });

        Schema::table('savings_transactions', function (Blueprint $table) {
            // Drop columns only if they exist
            $columns = \DB::getSchemaBuilder()->getColumnListing('savings_transactions');
            $toDrop = [];

            if (in_array('bank_account_id', $columns)) {
                $toDrop[] = 'bank_account_id';
            }
            if (in_array('gl_debit_coa_id', $columns)) {
                $toDrop[] = 'gl_debit_coa_id';
            }
            if (in_array('gl_credit_coa_id', $columns)) {
                $toDrop[] = 'gl_credit_coa_id';
            }

            if (!empty($toDrop)) {
                $table->dropColumn($toDrop);
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('savings_transactions')) {
            return;
        }

        $hasAccounts = Schema::hasTable('accounts');
        $hasGlAccounts = Schema::hasTable('gl_accounts');

        Schema::table('savings_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('savings_transactions', 'bank_account_id')) {
                if ($hasAccounts) {
                    $table->foreignId('bank_account_id')->constrained('accounts')->after('coa_id');
                } else {
                    $table->unsignedBigInteger('bank_account_id')->nullable()->after('coa_id');
                }
            }

            if (!Schema::hasColumn('savings_transactions', 'gl_debit_coa_id')) {
                if ($hasGlAccounts) {
                    $table->foreignId('gl_debit_coa_id')->constrained('gl_accounts')->after('bank_account_id');
                } else {
                    $table->unsignedBigInteger('gl_debit_coa_id')->nullable()->after('bank_account_id');
                }
            }

            if (!Schema::hasColumn('savings_transactions', 'gl_credit_coa_id')) {
                if ($hasGlAccounts) {
                    $table->foreignId('gl_credit_coa_id')->constrained('gl_accounts')->after('gl_debit_coa_id');
                } else {
                    $table->unsignedBigInteger('gl_credit_coa_id')->nullable()->after('gl_debit_coa_id');
                }
            }

            if (Schema::hasColumn('savings_transactions', 'coa_id')) {
                $table->dropColumn('coa_id');
            }
        });
    }
};

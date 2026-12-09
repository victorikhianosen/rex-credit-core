<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How a caution fee is settled when a terminal is assigned: `debit`
     * (the fee is charged to income, as before) or `lock` (the sum stays in
     * the merchant's account but cannot be withdrawn until they have made
     * lock_release_txn_count transactions). Only read on caution fee rows.
     */
    public function up(): void
    {
        Schema::table('savings_product_fees', function (Blueprint $table) {
            if (! Schema::hasColumn('savings_product_fees', 'caution_fee_mode')) {
                $table->string('caution_fee_mode', 10)->default('debit')->after('income_gl_id');
            }
            if (! Schema::hasColumn('savings_product_fees', 'lock_release_txn_count')) {
                $table->unsignedInteger('lock_release_txn_count')->nullable()->after('caution_fee_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('savings_product_fees', function (Blueprint $table) {
            $table->dropColumn(['caution_fee_mode', 'lock_release_txn_count']);
        });
    }
};

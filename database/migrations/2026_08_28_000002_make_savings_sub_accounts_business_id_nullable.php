<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mirrors rexmobileapp's migration of the same name exactly.
 *
 * business_id should not gate sub-account creation — a savings account,
 * borrower, and terminal are enough. Plenty of legacy/individual savings
 * accounts (the terminal-migration import's parent lookup included) have
 * no linked BusinessApplication, so this NOT NULL was blocking every one
 * of them with an integrity-constraint violation.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('savings_sub_accounts') && Schema::hasColumn('savings_sub_accounts', 'business_id')) {
            Schema::table('savings_sub_accounts', function (Blueprint $table) {
                $table->unsignedBigInteger('business_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('savings_sub_accounts') && Schema::hasColumn('savings_sub_accounts', 'business_id')) {
            Schema::table('savings_sub_accounts', function (Blueprint $table) {
                $table->unsignedBigInteger('business_id')->nullable(false)->change();
            });
        }
    }
};

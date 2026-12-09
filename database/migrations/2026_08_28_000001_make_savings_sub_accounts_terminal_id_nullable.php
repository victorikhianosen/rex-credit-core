<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mirrors rexmobileapp's migration of the same name exactly.
 *
 * savings_sub_accounts is owned by rexmobileapp — guard so rexcore migrating
 * first (or on a DB where that table isn't present) doesn't abort the run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('savings_sub_accounts') && Schema::hasColumn('savings_sub_accounts', 'terminal_id')) {
            Schema::table('savings_sub_accounts', function (Blueprint $table) {
                $table->unsignedBigInteger('terminal_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('savings_sub_accounts') && Schema::hasColumn('savings_sub_accounts', 'terminal_id')) {
            Schema::table('savings_sub_accounts', function (Blueprint $table) {
                $table->unsignedBigInteger('terminal_id')->nullable(false)->change();
            });
        }
    }
};

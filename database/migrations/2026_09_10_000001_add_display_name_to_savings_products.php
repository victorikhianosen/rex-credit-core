<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer-facing product name (e.g. "RexVault"), shown in push notifications and
 * emails instead of the back-office product_name. Null falls back to RexSave /
 * RexVault by account type — see FixedDeposit::productLabel() in both apps.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings_products', function (Blueprint $table) {
            if (!Schema::hasColumn('savings_products', 'display_name')) {
                $table->string('display_name', 60)->nullable()->after('product_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('savings_products', function (Blueprint $table) {
            if (Schema::hasColumn('savings_products', 'display_name')) {
                $table->dropColumn('display_name');
            }
        });
    }
};

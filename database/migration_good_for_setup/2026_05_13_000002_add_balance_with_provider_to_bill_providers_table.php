<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bill_providers') || Schema::hasColumn('bill_providers', 'balance_with_provider')) {
            return;
        }

        Schema::table('bill_providers', function (Blueprint $table) {
            $table->decimal('balance_with_provider', 15, 2)->nullable()->default(0)->after('balance');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('bill_providers') || ! Schema::hasColumn('bill_providers', 'balance_with_provider')) {
            return;
        }

        Schema::table('bill_providers', function (Blueprint $table) {
            $table->dropColumn('balance_with_provider');
        });
    }
};

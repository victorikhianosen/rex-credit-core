<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('bill_providers') || Schema::hasColumn('bill_providers', 'balance')) {
            return;
        }

        Schema::table('bill_providers', function (Blueprint $table) {
            $table->decimal('balance')->nullable()->default(0)->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('bill_providers') && Schema::hasColumn('bill_providers', 'balance')) {
            Schema::table('bill_providers', function (Blueprint $table) {
                $table->dropColumn('balance');
            });
        }
    }
};

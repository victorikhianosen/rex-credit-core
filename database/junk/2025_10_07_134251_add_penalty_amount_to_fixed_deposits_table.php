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
        if (!Schema::hasTable('fixed_deposits') || Schema::hasColumn('fixed_deposits', 'paid_at')) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->timestamp('paid_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('fixed_deposits') || !Schema::hasColumn('fixed_deposits', 'paid_at')) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->dropColumn('paid_at');
        });
    }
};

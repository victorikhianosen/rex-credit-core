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
        if (!Schema::hasTable('fixed_deposits')) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            if (!Schema::hasColumn('fixed_deposits', 'deposit_description')) {
                $table->text('deposit_description')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('fixed_deposits') || !Schema::hasColumn('fixed_deposits', 'deposit_description')) {
            return;
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->dropColumn('deposit_description');
        });
    }
};

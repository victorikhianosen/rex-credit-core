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
        if (!Schema::hasTable('treasury_bills')) {
            return;
        }

        Schema::table('treasury_bills', function (Blueprint $table) {
            if (!Schema::hasColumn('treasury_bills', 'gl_configuration')) {
                $table->json('gl_configuration')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('treasury_bills') || !Schema::hasColumn('treasury_bills', 'gl_configuration')) {
            return;
        }

        Schema::table('treasury_bills', function (Blueprint $table) {
            $table->dropColumn('gl_configuration');
        });
    }
};

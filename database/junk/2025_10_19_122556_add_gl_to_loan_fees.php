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
        if (!Schema::hasTable('loan_fees') || Schema::hasColumn('loan_fees', 'control_gl')) {
            return;
        }

        Schema::table('loan_fees', function (Blueprint $table) {
            $table->integer('control_gl')->nullable()->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('loan_fees') || !Schema::hasColumn('loan_fees', 'control_gl')) {
            return;
        }

        Schema::table('loan_fees', function (Blueprint $table) {
            $table->dropColumn('control_gl');
        });
    }
};

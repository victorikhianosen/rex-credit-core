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
        Schema::table('chart_of_accounts', function (Blueprint $table) {
            // Drop old balance column
            $table->dropColumn('balance');

            // Add new balance columns
            $table->decimal('debit_balance', 20, 2)->default(0);
            $table->decimal('credit_balance', 20, 2)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chart_of_accounts', function (Blueprint $table) {
            // Rollback changes
            $table->dropColumn(['debit_balance', 'credit_balance']);
            $table->decimal('balance', 20, 2)->default(0); // assuming original balance was decimal
        });
    }
};

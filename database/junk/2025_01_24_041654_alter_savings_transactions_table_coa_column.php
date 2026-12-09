<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        // Skip for SQLite - it doesn't support charset and collation changes in the same way
        if (config('database.default') === 'sqlite') {
            return;
        }

        // Altering the 'coa' column in the savings_transactions table
        Schema::table('savings_transactions', function (Blueprint $table) {
            // Changing 'coa' column to VARCHAR(255) with utf8mb4 character set and utf8mb4_unicode_ci collation, nullable
            $table->string('coa', 255)->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Reverting the changes made in the 'up' method
        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->string('coa')->nullable(false)->charset('utf8')->collation('utf8_general_ci')->change();
        });
    }
};

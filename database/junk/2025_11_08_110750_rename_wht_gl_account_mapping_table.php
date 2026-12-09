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
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            // Change columns from decimal to bigint
            $table->unsignedBigInteger('wht_gl')->change();
            $table->unsignedBigInteger('penalty_gl')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            // Revert columns back to decimal (adjust precision/scale as needed)
            $table->decimal('wht_gl', 15, 2)->change();
            $table->decimal('penalty_gl', 15, 2)->change();
        });
    }
};

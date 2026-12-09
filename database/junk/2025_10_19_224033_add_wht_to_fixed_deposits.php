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
        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->decimal('withholding_tax_rate')->nullable()->after('paid_at');
            $table->decimal('penalty_rate')->nullable()->after('withholding_tax_rate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fixed_deposits', function (Blueprint $table) {
            //
        });
    }
};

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
            $table->string('savings_product_id')->nullable()->after('deposit_description'); // notifiable_
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fixed_deposit', function (Blueprint $table) {
            //
        });
    }
};

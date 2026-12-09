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
        Schema::table('savings_products', function (Blueprint $table) {
            $table->string('account_type')->nullable()->default('savings')->after('product_name'); // notifiable_type, notifiable_id
            $table->json('configuration')->nullable()->after('account_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('savings_products', function (Blueprint $table) {
            //
        });
    }
};

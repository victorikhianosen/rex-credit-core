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
        Schema::table('savings', function (Blueprint $table) {
            $table->string('account_type')->nullable()->after('account_tier');
            $table->string('business_id')->nullable()->after('account_type');
        });

        Schema::table('kyc_documents', function (Blueprint $table) {
            $table->string('business_id')->nullable()->after('borrower_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('savings', function (Blueprint $table) {
            //
        });
    }
};

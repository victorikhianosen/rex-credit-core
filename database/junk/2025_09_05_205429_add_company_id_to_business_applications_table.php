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
        Schema::table('business_applications', function (Blueprint $table) {
          
            $table->string('company_id')->nullable()->after('borrower_id');
            $table->string('branch_id')->nullable()->after('company_id');
    
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('business_applications', function (Blueprint $table) {
            //
        });
    }
};

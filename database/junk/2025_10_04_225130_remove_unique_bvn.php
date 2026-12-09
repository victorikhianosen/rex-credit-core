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
        Schema::table('borrowers', function (Blueprint $table) {
            // Drop existing global unique index if it exists
            $table->dropUnique('borrowers_bvn_unique'); // adjust name if different

            // Add a new composite unique constraint
            $table->unique(['company_id', 'bvn'], 'borrowers_company_bvn_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};

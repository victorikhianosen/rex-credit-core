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
        //
        Schema::table('borrowers', function (Blueprint $table) {
            // Drop old global unique indexes if they exist
            $table->dropUnique('borrowers_nin_unique'); // may differ

            // Add new composite unique indexes (scoped to company_id)
            $table->unique(['company_id', 'nin'], 'borrowers_company_nin_unique');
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

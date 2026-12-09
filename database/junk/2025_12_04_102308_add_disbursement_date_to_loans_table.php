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
        if (!Schema::hasTable('loans') || Schema::hasColumn('loans', 'disbursement_date')) {
            return;
        }

        Schema::table('loans', function (Blueprint $table) {
            $table->date('disbursement_date')->nullable()->after('loan_amount');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('loans') || !Schema::hasColumn('loans', 'disbursement_date')) {
            return;
        }

        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn('disbursement_date');
        });
    }
};

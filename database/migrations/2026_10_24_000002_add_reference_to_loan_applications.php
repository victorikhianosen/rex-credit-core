<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The tracking reference an applicant is given when they submit a public loan form. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('loan_applications') && ! Schema::hasColumn('loan_applications', 'reference')) {
            Schema::table('loan_applications', function (Blueprint $table) {
                $table->string('reference', 32)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('loan_applications', 'reference')) {
            Schema::table('loan_applications', function (Blueprint $table) {
                $table->dropUnique(['reference']);
                $table->dropColumn('reference');
            });
        }
    }
};

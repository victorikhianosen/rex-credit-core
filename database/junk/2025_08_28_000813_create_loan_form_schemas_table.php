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
        Schema::create('loan_form_schemas', function (Blueprint $table) {
            $table->id();
            $table->string('loan_type')->nullable();
            $table->json('schema')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('loan_applications')) {
            Schema::table('loan_applications', function (Blueprint $table) {
                if (!Schema::hasColumn('loan_applications', 'loan_type')) {
                    $table->string('loan_type')->nullable()->after('branch_id');
                }
                if (!Schema::hasColumn('loan_applications', 'data')) {
                    $table->json('data')->nullable()->after('loan_type');
                }
            });
        }

        if (Schema::hasTable('loan_files') && !Schema::hasColumn('loan_files', 'field_key')) {
            Schema::table('loan_files', function (Blueprint $table) {
                $table->string('field_key')->nullable()->after('loan_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_form_schemas');
    }
};

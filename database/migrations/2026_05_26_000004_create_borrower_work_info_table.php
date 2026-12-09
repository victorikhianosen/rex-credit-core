<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrower_work_info')) {
            return;
        }

        Schema::create('borrower_work_info', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('employer_name', 200)->nullable();
            $table->text('employer_address')->nullable();
            $table->string('employer_district', 100)->nullable();
            $table->string('religion', 100)->nullable();
            $table->string('employer_state', 100)->nullable();
            $table->string('employer_lga', 100)->nullable();
            $table->string('business_sector', 100)->nullable();
            $table->string('employer_country', 100)->nullable();
            $table->string('employer_phone', 20)->nullable();
            $table->decimal('annual_income', 15, 2)->nullable();
            $table->string('bank_name', 200)->nullable();
            $table->string('bank_sort_code', 20)->nullable();
            $table->string('bank_account_number', 20)->nullable();
            $table->string('tin', 50)->nullable();
            $table->timestamps();

            $table->foreign('borrower_id')->references('id')->on('borrowers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrower_work_info');
    }
};

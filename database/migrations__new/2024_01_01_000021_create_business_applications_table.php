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
        if (!Schema::hasTable('business_applications')) {
            Schema::create('business_applications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->string('company_id')->nullable();
            $table->string('branch_id')->nullable();
            $table->string('state')->nullable();
            $table->string('lga')->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->string('business_name')->nullable();
            $table->string('logo', 191)->nullable();
            $table->string('cac_regno')->nullable();
            $table->date('date_of_incorporation')->nullable();
            $table->string('nature_of_business')->nullable();
            $table->string('industry')->nullable();
            $table->integer('years_in_business')->nullable();
            $table->text('business_address')->nullable();
            $table->integer('years_at_office_location')->nullable();
            $table->string('website')->nullable();
            $table->string('tax_id')->nullable();
            $table->enum('business_type', ['Not Registered','Business Name','Limited Liability','Cooperative'])->nullable();
            $table->enum('status', ['Pending','Submitted','Approved','Rejected'])->default('Pending');
            $table->string('bank_name')->nullable();
            $table->string('bank_code')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_no')->nullable();
            $table->unsignedInteger('number_of_terminals')->nullable();
            $table->timestamps();
            $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_applications');
    }
};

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
        if (!Schema::hasTable('name_enquiries')) {
            Schema::create('name_enquiries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->string('type', 191);
            $table->string('provider_code', 191)->nullable();
            $table->string('reference', 191);
            $table->string('resolved_name', 191)->nullable();
            $table->longText('raw_response')->nullable();
            $table->integer('success')->default(0);
            $table->string('bank_name', 191)->nullable();
            $table->string('bank_code', 191)->nullable();
            $table->string('service_type', 191)->nullable();
            $table->string('product_code', 191)->nullable();
            $table->string('initiated_by', 191)->nullable();
            $table->string('source_ip', 191)->nullable();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('borrower_id');
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('relationship');
            $table->date('dob')->nullable();
            $table->string('email')->nullable();
            $table->string('phone');
            $table->string('address')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('name_enquiries');
    }
};

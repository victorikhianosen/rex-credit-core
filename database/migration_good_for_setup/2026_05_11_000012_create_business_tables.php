<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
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
            $table->enum('business_type', ['not registered','business name','limited liability','cooperative'])->nullable();
            $table->enum('status', ['pending','submitted','approved','rejected'])->default('Pending');
            $table->string('bank_name')->nullable();
            $table->string('bank_code')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_no')->nullable();
            $table->unsignedInteger('number_of_terminals')->nullable();
            $table->string('staff_name', 191)->nullable();
            $table->json('terminal_ids')->nullable();
            $table->json('terminal_serial_nos')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('business_directors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_application_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->text('dob')->nullable();
            $table->string('gender')->nullable();
            $table->string('nationality')->nullable();
            $table->text('bvn')->nullable();
            $table->decimal('shares_held', 5, 2)->nullable();
            $table->string('valid_id_type')->nullable();
            $table->string('valid_id_file')->nullable();
            $table->string('utility_bill', 191)->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('directors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_application_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->date('dob');
            $table->text('address');
            $table->string('bvn');
            $table->enum('gender', ['male','female','other']);
            $table->string('nationality');
            $table->string('phone');
            $table->string('shares_held');
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('directors');
        Schema::dropIfExists('business_directors');
        Schema::dropIfExists('business_applications');
    }
};
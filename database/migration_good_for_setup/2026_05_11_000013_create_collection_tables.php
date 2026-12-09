<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_id');
            $table->date('due_date');
            $table->decimal('due_principal_amount', 10, 2);
            $table->decimal('due_interest_amount', 10, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->decimal('due_fees', 10, 2);
            $table->decimal('due_penalty_amount', 10, 2);
            $table->string('description');
            $table->boolean('paid');
            $table->decimal('balance', 10, 2);
            $table->string('status');
            $table->decimal('processing_fee', 10, 2);
            $table->decimal('insurance_fee', 10, 2);
            $table->nullableTimestamps();
        });

        Schema::create('collectors', function (Blueprint $table) {
            $table->id();
            $table->string('fullname');
            $table->unsignedBigInteger('branch_id');
            $table->nullableTimestamps();
        });

        Schema::create('guarantors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('country')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('business_name')->nullable();
            $table->string('unique_number')->nullable();
            $table->string('gender')->nullable();
            $table->string('title')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->date('dob')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zipcode')->nullable();
            $table->string('landline')->nullable();
            $table->string('working_status')->nullable();
            $table->string('photo')->nullable();
            $table->text('description')->nullable();
            $table->boolean('loan_office_access')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('guarantor_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guarantor_id');
            $table->string('filename');
            $table->string('url');
            $table->text('description')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('guarantor_files');
        Schema::dropIfExists('guarantors');
        Schema::dropIfExists('collectors');
        Schema::dropIfExists('collections');
    }
};
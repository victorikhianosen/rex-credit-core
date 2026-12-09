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
        if (!Schema::hasTable('loan_applications')) {
            Schema::create('loan_applications', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->date('dob')->nullable();
            $table->string('phone', 15)->nullable();
            $table->string('other_phone', 15)->nullable();
            $table->string('bvn', 11)->nullable();
            $table->string('nin', 11)->nullable();
            $table->longText('bank_statement_summary')->nullable();
            $table->longText('credit_history')->nullable();
            $table->integer('bvn_verified')->nullable();
            $table->integer('nin_verified')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('state')->nullable();
            $table->string('employment_type')->nullable();
            $table->string('employer')->nullable();
            $table->string('savings_product_id')->nullable();
            $table->string('command')->nullable();
            $table->string('ippis')->nullable();
            $table->date('employment_date')->nullable();
            $table->string('grade_level')->nullable();
            $table->decimal('net_pay', 15, 2)->nullable();
            $table->string('next_of_kin_name')->nullable();
            $table->string('next_of_kin_phone')->nullable();
            $table->string('next_of_kin_relationship')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_name')->nullable();
            $table->integer('tenor')->nullable();
            $table->decimal('loan_amount', 15, 2)->nullable();
            $table->decimal('pay_off', 15, 2)->nullable();
            $table->decimal('withdrawal', 15, 2)->nullable();
            $table->string('purpose')->nullable();
            $table->string('customer_status', 3)->nullable();
            $table->string('photo')->nullable();
            $table->string('id_card')->nullable();
            $table->string('payslip')->nullable();
            $table->string('bank_statement')->nullable();
            $table->string('loan_form')->nullable();
            $table->string('gender')->nullable();
            $table->string('loan_product')->nullable();
            $table->string('savings_account_no')->nullable();
            $table->date('date_approved')->nullable();
            $table->date('first_repayment_date')->nullable();
            $table->string('customer_details')->nullable();
            $table->string('other_files')->nullable();
            $table->string('account_officer_code')->nullable();
            $table->string('officer_name')->nullable();
            $table->string('officer_email')->nullable();
            $table->text('feedback')->nullable();
            $table->text('agreement')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('loan_type')->nullable();
            $table->longText('data')->nullable();
            $table->string('status')->default('pending');
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->unsignedBigInteger('loan_id')->nullable();
            $table->string('credit_approval')->nullable();
            $table->string('audit_approval')->nullable();
            $table->string('manager_approval')->nullable();
            $table->integer('approved_tenor')->nullable();
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('in_charge')->nullable();
            $table->dateTime('in_charge_time')->nullable();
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
        Schema::dropIfExists('loan_applications');
    }
};

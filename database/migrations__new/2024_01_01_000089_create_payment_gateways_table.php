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
        if (!Schema::hasTable('payment_gateways')) {
            Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('slug');
            $table->string('public_key')->nullable();
            $table->string('secret_key')->nullable();
            $table->string('webhook_url')->nullable();
            $table->integer('is_active')->default(0);
            $table->longText('extra_config')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('employee_name');
            $table->string('employee_number');
            $table->date('payroll_date');
            $table->string('business_name');
            $table->decimal('basic_pay', 10, 2);
            $table->decimal('overtime', 10, 2);
            $table->decimal('paid_leaves', 10, 2);
            $table->decimal('transport_allowance', 10, 2);
            $table->decimal('medical_allowance', 10, 2);
            $table->decimal('bonus', 10, 2);
            $table->decimal('other_allowance', 10, 2);
            $table->decimal('pension', 10, 2);
            $table->decimal('health_insurance', 10, 2);
            $table->decimal('unpaid_leave', 10, 2);
            $table->decimal('tax_deduction', 10, 2);
            $table->decimal('salary_loan', 10, 2);
            $table->decimal('total_pay', 10, 2);
            $table->decimal('total_deductions', 10, 2);
            $table->decimal('net_pay', 10, 2);
            $table->string('payment_method');
            $table->string('bank_name');
            $table->string('account_number');
            $table->text('description')->nullable();
            $table->decimal('paid_amount', 10, 2);
            $table->text('comments')->nullable();
            $table->integer('is_payroll_recurring');
            $table->string('add_recurring_payroll_day')->nullable();
            $table->integer('send_payslip');
            $table->unsignedBigInteger('bank_account_id');
            $table->bigInteger('coa_id')->nullable();
            $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};

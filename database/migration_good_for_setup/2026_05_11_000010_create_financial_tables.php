<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('expense_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->text('expense_type_operating')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('expense_type');
            $table->decimal('expense_amount', 8, 2);
            $table->date('expense_date');
            $table->unsignedBigInteger('loan_id');
            $table->bigInteger('coa_id')->nullable();
            $table->boolean('is_recurring');
            $table->string('recurring_period')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('bank_account_id');
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('income_type');
            $table->decimal('income_amount', 10, 2);
            $table->date('income_date');
            $table->unsignedBigInteger('loan_id')->nullable();
            $table->bigInteger('coa_id')->nullable();
            $table->boolean('is_recurring');
            $table->string('recurring_period')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('bank_account_id');
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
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
            $table->boolean('is_payroll_recurring');
            $table->string('add_recurring_payroll_day')->nullable();
            $table->boolean('send_payslip');
            $table->unsignedBigInteger('bank_account_id');
            $table->bigInteger('coa_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('tax_name');
            $table->string('tax_type');
            $table->string('tax_amount_type');
            $table->decimal('tax_amount', 8, 2);
            $table->string('calculation_of_tax');
            $table->longText('branch_ids');
            $table->nullableTimestamps();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('plan_name');
            $table->decimal('plan_amount', 8, 2);
            $table->string('duration', 50)->nullable();
            $table->string('currency');
            $table->longText('features')->nullable();
            $table->integer('max_users')->default(1);
            $table->integer('max_loans')->default(1000);
            $table->integer('max_savings')->default(500);
            $table->nullableTimestamps();
        });

        Schema::create('interbank_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('from_bank_account_id');
            $table->unsignedBigInteger('to_bank_account_id');
            $table->date('transfer_date');
            $table->decimal('transfer_amount', 10, 2);
            $table->string('description')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('cash_sources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('opening_balance_notes');
            $table->string('balance_notes');
            $table->string('opening_balance_coins');
            $table->string('balance_coins');
            $table->string('description')->nullable();
            $table->string('added_by');
            $table->nullableTimestamps();
        });

        Schema::create('cash_source_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('cash_source_from_id');
            $table->string('cash_source_to_id');
            $table->string('transaction_date');
            $table->string('transaction_time');
            $table->string('transferred_notes');
            $table->string('transferred_coins');
            $table->string('description')->nullable();
            $table->string('staff_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('reserved_transfer_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->unsignedBigInteger('terminal_id')->nullable();
            $table->string('serial_no', 191)->nullable();
            $table->string('account_number', 191);
            $table->string('status', 20)->default('available');
            $table->string('invoice_id', 191)->nullable();
            $table->decimal('expected_amount', 15, 6)->nullable();
            $table->timestamp('reserved_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('funded_at')->nullable();
            $table->unsignedBigInteger('funded_transaction_id')->nullable();
            $table->string('last_payment_reference', 191)->nullable();
            $table->json('metadata')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('scheduled_transfers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->enum('type', ['own_account','internal','external']);
            $table->string('from_account_id')->nullable();
            $table->json('payload');
            $table->dateTime('scheduled_at');
            $table->enum('frequency', ['daily','weekly','monthly'])->nullable();
            $table->unsignedInteger('occurrences_remaining')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->dateTime('last_run_at')->nullable();
            $table->enum('status', ['pending','processing','completed','failed','cancelled'])->default('pending');
            $table->nullableTimestamps();
        });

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
            $table->boolean('success')->default(0);
            $table->string('bank_name', 191)->nullable();
            $table->string('bank_code', 191)->nullable();
            $table->string('service_type', 191)->nullable();
            $table->string('product_code', 191)->nullable();
            $table->string('initiated_by', 191)->nullable();
            $table->string('source_ip', 191)->nullable();
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('name_enquiries');
        Schema::dropIfExists('scheduled_transfers');
        Schema::dropIfExists('reserved_transfer_accounts');
        Schema::dropIfExists('cash_source_transfers');
        Schema::dropIfExists('cash_sources');
        Schema::dropIfExists('interbank_transfers');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('taxes');
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('incomes');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_types');
    }
};
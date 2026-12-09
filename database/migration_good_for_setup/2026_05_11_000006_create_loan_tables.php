<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('loan_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('loan_product_name');
            $table->string('set_release_date')->nullable();
            $table->string('disbursed_by')->nullable();
            $table->decimal('minimum_principal_amount', 20, 2)->nullable();
            $table->decimal('default_principal_amount', 20, 2)->nullable();
            $table->decimal('maximum_principal_amount', 20, 2)->nullable();
            $table->string('interest_method')->nullable();
            $table->string('interest_type')->nullable();
            $table->string('loan_interest_period')->nullable();
            $table->decimal('minimum_loan_interest', 8, 2)->nullable();
            $table->decimal('default_loan_interest', 8, 2)->nullable();
            $table->decimal('maximum_loan_interest', 8, 2)->nullable();
            $table->string('loan_duration_period')->nullable();
            $table->integer('minimum_loan_duration')->nullable();
            $table->integer('default_loan_duration')->nullable();
            $table->integer('maximum_loan_duration')->nullable();
            $table->string('repayment_cycle')->nullable();
            $table->integer('minimum_number_of_repayments')->nullable();
            $table->integer('default_number_of_repayments')->nullable();
            $table->integer('max_no_of_repayments')->nullable();
            $table->string('loan_status')->nullable();
            $table->string('branch_ids')->nullable();
            $table->string('decimal_places', 500)->nullable();
            $table->boolean('round_up_off_interest')->nullable()->default(0);
            $table->string('repayment_order', 500)->nullable();
            $table->boolean('add_automatic_payments')->nullable();
            $table->string('time_to_post_between', 500)->nullable();
            $table->string('cashorbank')->nullable();
            $table->boolean('extend_loan_after_maturity')->nullable();
            $table->string('extend_loan_maturity_interest_type')->nullable();
            $table->string('calculate_interest_on')->nullable();
            $table->decimal('loan_interest_rate_after_maturity', 8, 2)->nullable();
            $table->integer('recurring_period_after_maturity')->nullable();
            $table->string('after_maturity_recurring_period_payment_scheme_id', 500)->nullable();
            $table->boolean('include_fees_after_maturity')->nullable()->default(0);
            $table->boolean('keep_loan_status_as_past_maturity')->nullable()->default(0);
            $table->decimal('first_repayment_amount', 10, 2)->nullable();
            $table->decimal('last_repayment_amount', 10, 2)->nullable();
            $table->decimal('override_each_repayment_amount_to', 10, 2)->nullable();
            $table->boolean('calculate_interest_pro_rata_basis')->nullable();
            $table->string('interest_charged_in_loan_schedule', 500)->nullable();
            $table->string('principal_charged_in_loan_schedule', 500)->nullable();
            $table->decimal('balloon_repayment_amount', 10, 2)->nullable();
            $table->boolean('move_first_repayment_date')->nullable();
            $table->text('loan_schedule_description')->nullable();
            $table->string('source_of_fund_for_principal_amount')->nullable();
            $table->boolean('stop_duplicate_repayment')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('loan_status', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('children')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_account_number');
            $table->unsignedBigInteger('application_id');
            $table->integer('borrower_id');
            $table->decimal('loan_amount', 20, 2);
            $table->date('disbursement_date')->nullable();
            $table->date('loan_release_date')->nullable();
            $table->string('interest_method')->nullable();
            $table->string('interest_type')->nullable();
            $table->date('maturity_date')->nullable();
            $table->decimal('interest_amount', 10, 2)->nullable();
            $table->decimal('daily_interest_amount', 15, 2)->nullable();
            $table->decimal('paid_interest', 15, 2)->nullable();
            $table->decimal('total_outstanding_amount', 20, 2)->nullable();
            $table->decimal('balloon_repayment_amount', 10, 2)->nullable();
            $table->decimal('fees_amount', 20, 2)->nullable();
            $table->decimal('accrued_interest', 10, 2)->nullable()->default(0.00);
            $table->decimal('principal_balance', 20, 2)->nullable();
            $table->decimal('paid_principal', 20, 2)->nullable();
            $table->decimal('loan_account_balance', 20, 2)->nullable();
            $table->decimal('penalty_amount', 20, 2)->nullable();
            $table->string('repayment_cycle')->nullable();
            $table->string('loan_interest_rate')->nullable();
            $table->string('loan_duration')->nullable();
            $table->string('number_of_repayments')->nullable();
            $table->string('amortization_due')->nullable();
            $table->string('loan_status')->nullable();
            $table->string('loan_product_id')->nullable();
            $table->string('decimal_places')->nullable();
            $table->string('interest_start_date')->nullable();
            $table->string('bank_account_type')->nullable();
            $table->string('non_deductible_fees')->nullable();
            $table->string('collateral_status')->nullable();
            $table->string('days_past_due')->nullable();
            $table->string('days_past_maturity')->nullable();
            $table->string('days_to_maturity')->nullable();
            $table->string('deductable_fees')->nullable();
            $table->string('disbursed_by')->nullable();
            $table->string('last_repayment')->nullable();
            $table->string('loan_officer_id')->nullable();
            $table->string('loan_status_name')->nullable();
            $table->string('provision_status')->nullable();
            $table->string('loan_title')->nullable();
            $table->string('past_due')->nullable();
            $table->decimal('past_due_principal', 20, 2)->nullable()->default(0.00);
            $table->decimal('past_due_interest', 20, 2)->nullable()->default(0.00);
            $table->decimal('due_interest', 20, 2)->nullable()->default(0.00);
            $table->decimal('due_principal', 15, 2)->nullable();
            $table->decimal('total_outstanding_principal', 20, 2)->nullable()->default(0.00);
            $table->decimal('loan_arrears', 20, 2)->nullable()->default(0.00);
            $table->date('past_due_date')->nullable();
            $table->decimal('last_payment_amount', 20, 2);
            $table->date('next_repayment_date')->nullable();
            $table->string('loan_interest_period')->default('Day');
            $table->string('loan_duration_period')->default('Days');
            $table->unsignedBigInteger('company_id')->default(1);
            $table->integer('branch_id')->nullable();
            $table->bigInteger('coa_id')->nullable();
            $table->text('description')->nullable();
            $table->string('borrower_name')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('loan_schedule', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->date('date');
            $table->string('description');
            $table->decimal('principal', 8, 2);
            $table->decimal('interest', 8, 2);
            $table->decimal('fees', 8, 2);
            $table->decimal('penalty', 8, 2);
            $table->decimal('due', 8, 2);
            $table->decimal('paid', 8, 2);
            $table->decimal('total_due', 8, 2);
            $table->decimal('principal_due', 8, 2);
            $table->decimal('principal_balance', 8, 2);
            $table->decimal('pending_due', 8, 2);
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('loan_officers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->unsignedBigInteger('attached_staff_id');
            $table->boolean('restricted_access')->default(0);
            $table->nullableTimestamps();
        });

        Schema::create('loan_reminders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_product_id');
            $table->unsignedBigInteger('staff_id');
            $table->boolean('send_email_reminder');
            $table->integer('recurring_every');
            $table->nullableTimestamps();
        });

        Schema::create('loan_penalty', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled');
            $table->string('penalty_type');
            $table->string('calculate_penalty_on');
            $table->string('waive_penalty_on');
            $table->decimal('penalty_interest_rate', 8, 2);
            $table->integer('grace_period');
            $table->decimal('recurring_penalty_interest_rate', 8, 2);
            $table->integer('recurring_period');
            $table->string('loan_schedule_description');
            $table->unsignedBigInteger('loan_product_id');
            $table->nullableTimestamps();
        });

        Schema::create('repayments', function (Blueprint $table) {
            $table->id();
            $table->date('collection_date');
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('loan_id');
            $table->integer('installment')->nullable();
            $table->string('collected_by');
            $table->string('repayment_method');
            $table->decimal('total_amount_paid', 20, 2);
            $table->integer('paid_principal')->nullable();
            $table->integer('paid_interest')->nullable();
            $table->string('receipt')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('schedule_id')->nullable();
            $table->unsignedBigInteger('company_id')->default(1);
            $table->integer('branch_id')->nullable();
            $table->integer('coa_id')->nullable();
            $table->string('status')->default('pending');
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('repayment_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('repayment_type');
            $table->integer('no_of_days');
            $table->date('manual_date');
            $table->nullableTimestamps();
        });

        Schema::create('repayment_methods', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('status');
            $table->nullableTimestamps();
        });

        Schema::create('loan_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_id');
            $table->string('field_key')->nullable();
            $table->string('file')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('loan_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->integer('control_gl')->nullable();
            $table->string('fee_calculation_type');
            $table->string('fee_percentage_of');
            $table->boolean('deductable_fees');
            $table->nullableTimestamps();
        });

        Schema::create('loan_fees_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_id')->nullable();
            $table->unsignedBigInteger('loan_product_id')->nullable();
            $table->unsignedBigInteger('loan_fees_id');
            $table->decimal('value', 15, 2);
            $table->nullableTimestamps();
        });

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
            $table->boolean('bvn_verified')->nullable();
            $table->boolean('nin_verified')->nullable();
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
            $table->string('bank_code', 191)->nullable();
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
            $table->string('settlement_file_path', 191)->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('loan_collaterals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('collateral_type_id');
            $table->string('collateral_product_name');
            $table->date('collateral_add_date');
            $table->decimal('collateral_present_value', 15, 2);
            $table->unsignedTinyInteger('collateral_status');
            $table->date('collateral_status_date')->nullable();
            $table->longText('collateral_loan_id')->nullable();
            $table->string('collateral_serial_number')->nullable();
            $table->string('collateral_model_name')->nullable();
            $table->string('collateral_model_number')->nullable();
            $table->string('collateral_colour')->nullable();
            $table->date('collateral_date_of_man')->nullable();
            $table->unsignedTinyInteger('collateral_condition')->nullable();
            $table->string('collateral_address')->nullable();
            $table->text('collateral_description')->nullable();
            $table->string('collateral_registration_number')->nullable();
            $table->string('collateral_mileage')->nullable();
            $table->string('collateral_engine_number')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('loan_collateral_loans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_id');
            $table->unsignedBigInteger('collateral_id');
            $table->nullableTimestamps();
        });

        Schema::create('loan_collateral_statuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->nullableTimestamps();
        });

        Schema::create('loan_form_schemas', function (Blueprint $table) {
            $table->id();
            $table->string('company_id')->nullable();
            $table->string('branch_id')->nullable();
            $table->string('name')->nullable();
            $table->string('category')->nullable();
            $table->string('type')->nullable();
            $table->string('status')->nullable();
            $table->string('loan_type');
            $table->longText('schema');
            $table->nullableTimestamps();
        });

        Schema::create('loan_comments', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->unsignedBigInteger('staff_id');
            $table->text('comments');
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('loan_id');
            $table->string('file')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('loan_status_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_id');
            $table->string('history')->default('open');
            $table->nullableTimestamps();
        });

        Schema::create('loan_account_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_id');
            $table->string('transaction_type')->nullable();
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date');
            $table->decimal('balance_after', 15, 2);
            $table->string('reference', 100);
            $table->unsignedBigInteger('gl_debit_coa_id');
            $table->unsignedBigInteger('gl_credit_coa_id');
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('interest_accruals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('link_id');
            $table->string('link_type');
            $table->unsignedBigInteger('borrower_id');
            $table->date('start_date');
            $table->integer('no_of_days');
            $table->decimal('interest_per_annum', 10, 2);
            $table->decimal('interest_per_day', 10, 2);
            $table->decimal('daily_accrued_interest', 15, 2);
            $table->date('last_accrual_date');
            $table->enum('status', ['pending','processed','reversed'])->default('pending');
            $table->integer('company_id');
            $table->integer('branch_id');
            $table->nullableTimestamps();
        });

        Schema::create('interest_accruals_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('link_id');
            $table->string('link_type');
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->decimal('balance', 15, 2);
            $table->decimal('daily_accrued_interest', 15, 2);
            $table->decimal('total_accrued_interest', 15, 2)->default(0.00);
            $table->decimal('interest_rate_per_annum', 8, 4);
            $table->integer('no_of_days')->default(1);
            $table->date('accrual_date');
            $table->string('month', 25);
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id');
            $table->enum('status', ['pending','posted'])->default('pending');
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('interest_accruals_details');
        Schema::dropIfExists('interest_accruals');
        Schema::dropIfExists('loan_account_transactions');
        Schema::dropIfExists('loan_status_histories');
        Schema::dropIfExists('loan_comments');
        Schema::dropIfExists('loan_form_schemas');
        Schema::dropIfExists('loan_collateral_statuses');
        Schema::dropIfExists('loan_collateral_loans');
        Schema::dropIfExists('loan_collaterals');
        Schema::dropIfExists('loan_applications');
        Schema::dropIfExists('loan_fees_values');
        Schema::dropIfExists('loan_fees');
        Schema::dropIfExists('loan_files');
        Schema::dropIfExists('repayment_methods');
        Schema::dropIfExists('repayment_cycles');
        Schema::dropIfExists('repayments');
        Schema::dropIfExists('loan_penalty');
        Schema::dropIfExists('loan_reminders');
        Schema::dropIfExists('loan_officers');
        Schema::dropIfExists('loan_schedule');
        Schema::dropIfExists('loans');
        Schema::dropIfExists('loan_status');
        Schema::dropIfExists('loan_products');
    }
};
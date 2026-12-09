<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('account_type_mains', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->nullableTimestamps();
        });

        Schema::create('account_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('parent_id');
            $table->nullableTimestamps();
        });

        Schema::create('cash_flow_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->nullableTimestamps();
        });

        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('code');
            $table->string('name');
            $table->string('type');
            $table->string('group');
            $table->string('cash_flow_type');
            $table->longText('branch_ids')->nullable();
            $table->string('status')->nullable();
            $table->string('bring_forward')->nullable();
            $table->longText('tags')->nullable();
            $table->decimal('debit_balance', 20, 2)->default(0.00);
            $table->decimal('credit_balance', 20, 2)->default(0.00);
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('account_gl_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('product_type');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('control_gl');
            $table->string('bank_gl')->nullable();
            $table->unsignedBigInteger('fees_gl')->nullable();
            $table->unsignedBigInteger('principal_overdue_gl')->nullable();
            $table->unsignedBigInteger('interest_overdue_gl')->nullable();
            $table->unsignedBigInteger('interest_receivable_gl')->nullable();
            $table->unsignedBigInteger('fees_in_suspense_gl')->nullable();
            $table->unsignedBigInteger('interest_in_suspense_gl')->nullable();
            $table->unsignedBigInteger('interest_income_gl')->nullable();
            $table->unsignedBigInteger('fees_income_gl')->nullable();
            $table->unsignedBigInteger('provision_expense_gl')->nullable();
            $table->unsignedBigInteger('provision_loan_loss_gl')->nullable();
            $table->unsignedBigInteger('interest_expense_gl')->nullable();
            $table->unsignedBigInteger('interest_payable_gl')->nullable();
            $table->unsignedBigInteger('overdraft_gl')->nullable();
            $table->integer('wht_gl')->nullable();
            $table->integer('penalty_gl')->nullable();
            $table->unsignedBigInteger('upfront_interest_gl')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('action_gl_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('action');
            $table->unsignedBigInteger('debit_gl_id')->nullable();
            $table->unsignedBigInteger('credit_gl_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('posted_by_user_id')->nullable();
            $table->string('posted_by_name', 191)->nullable();
            $table->bigInteger('coa_id')->nullable();
            $table->string('narration');
            $table->date('journal_date');
            $table->text('description')->nullable();
            $table->string('type');
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->unsignedBigInteger('terminal_id')->nullable();
            $table->decimal('tax_rate', 8, 2)->nullable();
            $table->decimal('debit_amount', 15, 2)->nullable();
            $table->decimal('credit_amount', 15, 2)->nullable();
            $table->decimal('balance_after', 15, 2)->nullable();
            $table->string('status')->nullable();
            $table->string('batch_ref')->nullable();
            $table->string('link_type')->nullable();
            $table->unsignedBigInteger('link_id')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('ledger_reports', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('coa_id');
            $table->date('from_date');
            $table->date('to_date');
            $table->decimal('total_debit', 15, 2);
            $table->decimal('total_credit', 15, 2);
            $table->enum('status', ['pending','completed','failed'])->default('pending');
            $table->nullableTimestamps();
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key', 191);
            $table->string('endpoint', 191);
            $table->longText('request_payload')->nullable();
            $table->longText('response_payload')->nullable();
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('ledger_reports');
        Schema::dropIfExists('journals');
        Schema::dropIfExists('action_gl_mappings');
        Schema::dropIfExists('account_gl_mappings');
        Schema::dropIfExists('chart_of_accounts');
        Schema::dropIfExists('cash_flow_types');
        Schema::dropIfExists('account_types');
        Schema::dropIfExists('account_type_mains');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_type', 20)->default('staff');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('category', 100)->nullable();
            $table->string('action', 50);
            $table->text('message')->nullable();
            $table->string('subject_type', 150)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('method', 10)->nullable();
            $table->text('url')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->json('meta')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('log_type');
            $table->text('remark');
            $table->nullableTimestamps();
        });

        Schema::create('log_trails', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->longText('payload')->nullable();
            $table->string('url')->nullable();
            $table->longText('response')->nullable();
            $table->string('type')->nullable();
            $table->string('status')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('login_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->string('email')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('device')->nullable();
            $table->string('country')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_application_id');
            $table->unsignedBigInteger('user_id');
            $table->string('staff_name')->nullable();
            $table->text('remark')->nullable();
            $table->dateTime('datetime');
            $table->string('in_charge');
            $table->integer('tenor');
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['in_progress','update_required','pending','approved','rejected'])->default('pending');
            $table->nullableTimestamps();
        });

        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('webhook_id')->nullable();
            $table->string('source');
            $table->longText('payload');
            $table->string('ip_address')->nullable();
            $table->string('event_type')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('customer_balance_snapshots', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('borrower_id');
            $table->bigInteger('company_id')->nullable();
            $table->bigInteger('branch_id')->nullable();
            $table->string('account_name', 191)->nullable();
            $table->string('account_number', 191)->nullable();
            $table->string('customer_type', 191)->nullable();
            $table->decimal('available_balance', 20, 2)->default(0.00);
            $table->decimal('ledger_balance', 20, 2)->default(0.00);
            $table->decimal('loan_balance', 20, 2)->default(0.00);
            $table->decimal('fixed_deposit_balance', 20, 2)->default(0.00);
            $table->decimal('total_balance', 20, 2)->default(0.00);
            $table->date('business_date');
            $table->nullableTimestamps();
        });

        Schema::create('deposit_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->string('file_hash');
            $table->text('row_preview');
            $table->integer('record_count');
            $table->nullableTimestamps();
        });

        Schema::create('system_logs', function (Blueprint $table) {
            $table->id();
            $table->string('level', 20)->index();
            $table->text('message');
            $table->json('context')->nullable();
            $table->string('channel', 50)->default('app')->index();
            $table->timestamp('logged_at')->useCurrent()->index();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('system_logs');
        Schema::dropIfExists('deposit_uploads');
        Schema::dropIfExists('customer_balance_snapshots');
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('login_activities');
        Schema::dropIfExists('log_trails');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('audit_logs');
    }
};
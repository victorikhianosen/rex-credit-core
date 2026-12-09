<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // $this->down();
        Schema::create('bot_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20);
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->string('state', 50)->default('idle');
            $table->json('history')->nullable();
            $table->json('pending_data')->nullable();
            $table->string('pending_action', 50)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('email_account_id');
            $table->string('event_title');
            $table->date('event_from_date');
            $table->time('event_from_time');
            $table->date('event_to_date')->nullable();
            $table->time('event_to_time')->nullable();
            $table->string('event_timezone');
            $table->string('event_location')->nullable();
            $table->text('event_description')->nullable();
            $table->text('event_invite_guests')->nullable();
            $table->string('event_notification')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('calendars', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('event_name');
            $table->date('date');
            $table->string('event_type');
            $table->unsignedBigInteger('event_type_id');
            $table->nullableTimestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('loan_id');
            $table->integer('installment')->nullable();
            $table->string('interest_repayment');
            $table->date('repayment_date');
            $table->decimal('amount_paid', 15, 2)->default(0.00);
            $table->string('due_amount');
            $table->string('principal_balance');
            $table->string('loan_amount', 50)->default(0.000000);
            $table->integer('paid_principal')->nullable();
            $table->integer('paid_interest')->nullable();
            $table->string('status')->default('pending');
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('whatsapp_feedback', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->nullable()->index();
            $table->unsignedBigInteger('bot_conversation_id')->nullable()->index();
            $table->string('phone', 20)->index();
            $table->text('message');
            $table->string('status', 30)->default('new')->index();
            $table->string('source', 30)->default('whatsapp');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_inbound_messages', function (Blueprint $table) {
            $table->id();
            $table->string('message_id', 191)->unique();
            $table->string('phone', 20)->index();
            $table->string('message_type', 30)->index();
            $table->text('text')->nullable();
            $table->string('media_id', 191)->nullable()->index();
            $table->json('payload')->nullable();
            $table->string('status', 30)->default('queued')->index();
            $table->text('error_message')->nullable();
            $table->longText('transcript')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('in_app_bot_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->index();
            $table->string('session_id')->index();
            $table->string('message_type')->index();
            $table->text('text')->nullable();
            $table->string('media_url')->nullable();
            $table->string('status')->default('queued')->index();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bot_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->string('identifier')->unique()->index();
            $table->unsignedBigInteger('borrower_id')->nullable()->index();
            $table->timestamp('window_start');
            $table->unsignedInteger('message_count')->default(0);
            $table->unsignedInteger('drift_count')->default(0);
            $table->unsignedInteger('consecutive_drift_count')->default(0);
            $table->unsignedInteger('tokens_used')->default(0);
            $table->timestamp('cooled_until')->nullable();
            $table->unsignedTinyInteger('cooldown_level')->default(0);
            $table->timestamps();
        });

        Schema::create('push_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('sent_by_staff_id')->nullable();
            $table->string('title');
            $table->text('body');
            $table->string('type', 100)->default('general');
            $table->string('uri', 500)->nullable();
            $table->json('data')->nullable();
            $table->enum('target_type', ['user', 'broadcast'])->default('broadcast');
            $table->unsignedBigInteger('target_borrower_id')->nullable()->index();
            $table->unsignedInteger('success_count')->default(0);
            $table->unsignedInteger('failure_count')->default(0);
            $table->timestamps();
            $table->index(['company_id', 'created_at']);
        });

        Schema::create('pre_registration_otps', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('company_id');
            $table->string('email', 150);
            $table->string('otp');
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'email']);
            $table->index(['company_id', 'email', 'verified_at']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('pre_registration_otps');
        Schema::dropIfExists('push_notification_logs');
        Schema::dropIfExists('bot_usage_logs');
        Schema::dropIfExists('in_app_bot_messages');
        Schema::dropIfExists('whatsapp_inbound_messages');
        Schema::dropIfExists('whatsapp_feedback');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('calendars');
        Schema::dropIfExists('events');
        Schema::dropIfExists('bot_conversations');
    }
};
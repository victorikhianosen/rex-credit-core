<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('borrowers', function (Blueprint $table) {
            $table->id();
            $table->integer('borrower_parent_id')->nullable();
            $table->string('category_name')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('business_name')->nullable();
            $table->string('unique_number');
            $table->string('referral_code', 50)->nullable();
            $table->decimal('commission_balance', 14, 2)->default(0.00);
            $table->string('gender')->nullable();
            $table->string('title')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('dob')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zipcode')->nullable();
            $table->string('landline')->nullable();
            $table->string('country')->nullable();
            $table->string('working_status')->nullable();
            $table->string('credit_score')->nullable();
            $table->mediumText('photo')->nullable();
            $table->string('description')->nullable();
            $table->string('id_type', 50)->nullable();
            $table->string('id_value', 100)->nullable();
            $table->text('bvn')->nullable();
            $table->longText('passport_photo')->nullable();
            $table->text('nin')->nullable();
            $table->string('nin_slip_image')->nullable();
            $table->string('sign')->nullable();
            $table->string('password')->nullable();
            $table->text('biometrics')->nullable();
            $table->string('customer_type', 50)->nullable();
            $table->string('status', 50)->default('pending_otp');
            $table->tinyInteger('kyc_tier')->default(1);
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('otp', 10)->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->string('facial_verification_id', 100)->nullable();
            $table->string('pin')->nullable();
            $table->string('kyc_status', 50)->default('pending');
            $table->string('loan_officer_id')->nullable();
            $table->integer('branch_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->text('kyc_link')->nullable();
            $table->string('tos_link')->nullable();
            $table->string('tos_status')->default('not_started');
            $table->text('rejection_reasons')->nullable();
            $table->string('bridge_customer_id')->nullable();
            $table->boolean('wallet_created')->default(0);
            $table->boolean('pin_created')->default(0);
            $table->boolean('passcode_created')->default(0);
            $table->boolean('biometrics_created')->default(0);
            $table->string('fcm_token')->nullable();
            $table->json('notification_preferences')->nullable();
            $table->boolean('two_fa_enabled')->default(0);
            $table->string('two_fa_code')->nullable();
            $table->timestamp('two_fa_expires_at')->nullable();
            $table->boolean('show_account_balance')->default(1);
            $table->boolean('allow_notification')->default(1);
            $table->boolean('updates_notification')->default(1);
            $table->boolean('balance_changes_notification')->default(1);
            $table->string('timezone')->nullable();
            $table->string('stripe_customer_id')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('borrowers_group', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('group_name');
            $table->string('group_leader')->nullable();
            $table->string('loan_officer')->nullable();
            $table->string('collector_name')->nullable();
            $table->string('meeting_schedule')->nullable();
            $table->text('description')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('borrowers_group_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('group_id');
            $table->string('group_name');
            $table->integer('borrower_id');
            $table->string('borrower_name');
            $table->nullableTimestamps();
        });

        Schema::create('borrower_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('filename');
            $table->string('url');
            $table->text('description')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('next_of_kins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('borrower_id');
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('relationship');
            $table->text('dob')->nullable();
            $table->string('email')->nullable();
            $table->string('phone');
            $table->string('address')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('kyc_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('business_id')->nullable();
            $table->string('document_type');
            $table->string('file_path');
            $table->string('filename', 191)->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['pending','verified','rejected'])->default('pending');
            $table->text('remarks')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('identity_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('type', 10);
            $table->string('id_number', 20);
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->string('status', 50)->nullable();
            $table->boolean('verified')->default(0);
            $table->string('message')->nullable();
            $table->string('source', 50)->default('qoreid');
            $table->timestamp('verified_at')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('face_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->text('bvn')->nullable();
            $table->string('nin', 191)->nullable();
            $table->string('id_type', 191)->nullable();
            $table->double('similarity_score')->default(0.00);
            $table->boolean('is_match')->default(0);
            $table->string('status', 191)->default('pending');
            $table->string('bvn_image_path', 191)->nullable();
            $table->string('id_image_path', 191)->nullable();
            $table->string('selfie_image_path', 191)->nullable();
            $table->longText('rekognition_raw')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('credit_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('loan_application_id');
            $table->decimal('credit_score', 5, 2);
            $table->string('risk_level');
            $table->longText('rule_breakdown');
            $table->text('recommendation');
            $table->longText('metadata');
            $table->nullableTimestamps();
        });

        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('table_name');
            $table->string('field_name');
            $table->string('data_type');
            $table->boolean('required');
            $table->integer('branches');
            $table->string('default_value')->nullable();
            $table->integer('ordering')->default(0);
            $table->longText('data_options')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('custom_fields_value', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('custom_fields_id');
            $table->unsignedBigInteger('borrower_id');
            $table->string('value');
            $table->nullableTimestamps();
        });

        Schema::create('collateral_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('title');
            $table->nullableTimestamps();
        });

        Schema::create('collateral_register', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('account_tier_checklists', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->longText('tiers');
            $table->nullableTimestamps();
        });

        Schema::create('borrower_users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('password');
            $table->string('role')->default('staff');
            $table->string('status')->default('active');
            $table->boolean('can_view_all_transactions')->default(0);
            $table->boolean('can_view_all_terminals')->default(0);
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('borrower_user_terminal_access', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_user_id');
            $table->unsignedBigInteger('terminal_id');
            $table->nullableTimestamps();
        });

        Schema::create('borrower_security_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('question_id');
            $table->string('answer_hash', 191);
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('borrower_security_questions');
        Schema::dropIfExists('borrower_user_terminal_access');
        Schema::dropIfExists('borrower_users');
        Schema::dropIfExists('account_tier_checklists');
        Schema::dropIfExists('collateral_register');
        Schema::dropIfExists('collateral_types');
        Schema::dropIfExists('custom_fields_value');
        Schema::dropIfExists('custom_fields');
        Schema::dropIfExists('credit_scores');
        Schema::dropIfExists('face_verifications');
        Schema::dropIfExists('identity_verifications');
        Schema::dropIfExists('kyc_documents');
        Schema::dropIfExists('next_of_kins');
        Schema::dropIfExists('borrower_files');
        Schema::dropIfExists('borrowers_group_members');
        Schema::dropIfExists('borrowers_group');
        Schema::dropIfExists('borrowers');
    }
};
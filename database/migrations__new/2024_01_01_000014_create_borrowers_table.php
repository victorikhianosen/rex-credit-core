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
        if (!Schema::hasTable('borrowers')) {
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
            $table->string('dob')->nullable();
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
            $table->string('bvn', 15)->nullable();
            $table->longText('passport_photo')->nullable();
            $table->string('nin', 15)->nullable();
            $table->string('nin_slip_image')->nullable();
            $table->string('sign')->nullable();
            $table->string('password')->nullable();
            $table->text('biometrics')->nullable();
            $table->string('customer_type', 50)->nullable();
            $table->string('status', 50)->default('pending_otp');
            $table->integer('kyc_tier')->default(1);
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
            $table->integer('wallet_created')->default(0);
            $table->integer('pin_created')->default(0);
            $table->integer('passcode_created')->default(0);
            $table->integer('biometrics_created')->default(0);
            $table->string('fcm_token')->nullable();
            $table->json('notification_preferences')->nullable();
            $table->integer('two_fa_enabled')->default(0);
            $table->string('two_fa_code')->nullable();
            $table->timestamp('two_fa_expires_at')->nullable();
            $table->integer('show_account_balance')->default(1);
            $table->integer('allow_notification')->default(1);
            $table->integer('updates_notification')->default(1);
            $table->integer('balance_changes_notification')->default(1);
            $table->string('timezone')->nullable();
            $table->string('stripe_customer_id')->nullable();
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
        Schema::dropIfExists('borrowers');
    }
};

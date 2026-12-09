<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pre_registration_otps', function (Blueprint $table) {
            // Identity
            $table->string('phone', 20)->nullable()->after('company_id');
            $table->string('channel', 20)->nullable()->after('phone');   // mobile|whatsapp|inapp
            $table->string('step', 50)->nullable()->after('channel');    // step registry
            $table->unsignedInteger('branch_id')->nullable()->after('step');

            // Personal info collected during onboarding
            $table->string('first_name', 100)->nullable()->after('email');
            $table->string('last_name', 100)->nullable()->after('first_name');
            $table->string('dob', 20)->nullable()->after('last_name');
            $table->string('id_type', 20)->nullable()->after('dob');     // bvn|nin
            $table->text('id_value')->nullable()->after('id_type');      // encrypted

            // KYC assets
            $table->string('selfie_path', 255)->nullable()->after('id_value');
            $table->string('passport_media_id', 255)->nullable()->after('selfie_path');
            $table->json('qoreid_result')->nullable()->after('passport_media_id');
            $table->json('face_match_result')->nullable()->after('qoreid_result');

            // Bot link
            $table->unsignedBigInteger('bot_conversation_id')->nullable()->after('face_match_result');

            // Completion
            $table->timestamp('completed_at')->nullable()->after('verified_at');
            $table->unsignedBigInteger('borrower_id')->nullable()->after('completed_at');

            // Indexes
            $table->index(['company_id', 'phone'], 'pre_reg_company_phone_idx');
            $table->index('borrower_id', 'pre_reg_borrower_idx');
            $table->index('bot_conversation_id', 'pre_reg_bot_conv_idx');
        });
    }

    public function down(): void
    {
        Schema::table('pre_registration_otps', function (Blueprint $table) {
            $table->dropIndex('pre_reg_company_phone_idx');
            $table->dropIndex('pre_reg_borrower_idx');
            $table->dropIndex('pre_reg_bot_conv_idx');

            $table->dropColumn([
                'phone', 'channel', 'step', 'branch_id',
                'first_name', 'last_name', 'dob', 'id_type', 'id_value',
                'selfie_path', 'passport_media_id', 'qoreid_result', 'face_match_result',
                'bot_conversation_id', 'completed_at', 'borrower_id',
            ]);
        });
    }
};

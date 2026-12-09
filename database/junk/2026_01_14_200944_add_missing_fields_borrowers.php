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
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            // KYC / Identity
            if (!Schema::hasColumn('borrowers', 'id_type')) {
                $table->string('id_type', 50)->nullable()->after('description');
            }
            if (!Schema::hasColumn('borrowers', 'id_value')) {
                $table->string('id_value', 100)->nullable()->after('id_type');
            }
            if (!Schema::hasColumn('borrowers', 'bvn')) {
                $table->string('bvn', 15)->nullable()->after('id_value');
            }
            if (!Schema::hasColumn('borrowers', 'passport_photo')) {
                $table->longText('passport_photo')->nullable()->after('bvn');
            }
            if (!Schema::hasColumn('borrowers', 'nin')) {
                $table->string('nin', 15)->nullable()->after('passport_photo');
            }
            if (!Schema::hasColumn('borrowers', 'nin_slip_image')) {
                $table->string('nin_slip_image', 255)->nullable()->after('nin');
            }

            // Auth / Security
            if (!Schema::hasColumn('borrowers', 'sign')) {
                $table->string('sign', 255)->nullable()->after('nin_slip_image');
            }
            if (!Schema::hasColumn('borrowers', 'password')) {
                $table->string('password', 255)->nullable()->after('sign');
            }
            if (!Schema::hasColumn('borrowers', 'biometrics')) {
                $table->text('biometrics')->nullable()->after('password');
            }
            if (!Schema::hasColumn('borrowers', 'pin')) {
                $table->string('pin', 255)->nullable()->after('biometrics');
            }

            // Customer metadata
            if (!Schema::hasColumn('borrowers', 'customer_type')) {
                $table->string('customer_type', 50)->nullable()->after('pin');
            }

            // Onboarding / verification
            if (!Schema::hasColumn('borrowers', 'status')) {
                $table->string('status', 50)->default('pending_otp')->after('customer_type');
            }
            if (!Schema::hasColumn('borrowers', 'kyc_tier')) {
                $table->tinyInteger('kyc_tier')->default(1)->after('status');
            }
            if (!Schema::hasColumn('borrowers', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable()->after('kyc_tier');
            }
            if (!Schema::hasColumn('borrowers', 'otp')) {
                $table->string('otp', 10)->nullable()->after('phone_verified_at');
            }
            if (!Schema::hasColumn('borrowers', 'otp_expires_at')) {
                $table->timestamp('otp_expires_at')->nullable()->after('otp');
            }
            if (!Schema::hasColumn('borrowers', 'facial_verification_id')) {
                $table->string('facial_verification_id', 100)->nullable()->after('otp_expires_at');
            }
            if (!Schema::hasColumn('borrowers', 'kyc_status')) {
                $table->string('kyc_status', 50)->default('pending')->after('facial_verification_id');
            }

            // Links / TOS
            if (!Schema::hasColumn('borrowers', 'kyc_link')) {
                $table->text('kyc_link')->nullable()->after('kyc_status');
            }
            if (!Schema::hasColumn('borrowers', 'tos_link')) {
                $table->string('tos_link', 255)->nullable()->after('kyc_link');
            }
            if (!Schema::hasColumn('borrowers', 'tos_status')) {
                $table->string('tos_status', 255)->default('not_started')->after('tos_link');
            }
            if (!Schema::hasColumn('borrowers', 'rejection_reasons')) {
                $table->text('rejection_reasons')->nullable()->after('tos_status');
            }

            // External IDs
            if (!Schema::hasColumn('borrowers', 'bridge_customer_id')) {
                $table->string('bridge_customer_id', 255)->nullable()->after('rejection_reasons');
            }

            // Flags
            if (!Schema::hasColumn('borrowers', 'wallet_created')) {
                $table->boolean('wallet_created')->default(false)->after('bridge_customer_id');
            }
            if (!Schema::hasColumn('borrowers', 'pin_created')) {
                $table->boolean('pin_created')->default(false)->after('wallet_created');
            }
            if (!Schema::hasColumn('borrowers', 'passcode_created')) {
                $table->boolean('passcode_created')->default(false)->after('pin_created');
            }
            if (!Schema::hasColumn('borrowers', 'biometrics_created')) {
                $table->boolean('biometrics_created')->default(false)->after('passcode_created');
            }

            // Push notifications (assumed type)
            if (!Schema::hasColumn('borrowers', 'fcm_token')) {
                $table->string('fcm_token', 255)->nullable()->after('biometrics_created');
            }
        });

        if (Schema::hasColumn('borrowers', 'bridge_customer_id')) {
            try {
                Schema::table('borrowers', function (Blueprint $table) {
                    $table->index('bridge_customer_id');
                });
            } catch (\Throwable $e) {
                // Ignore when index already exists.
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('borrowers')) {
            return;
        }

        try {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->dropIndex('borrowers_bridge_customer_id_index');
            });
        } catch (\Throwable $e) {
            // Ignore when index does not exist.
        }

        $columns = array_filter([
            Schema::hasColumn('borrowers', 'id_type') ? 'id_type' : null,
            Schema::hasColumn('borrowers', 'id_value') ? 'id_value' : null,
            Schema::hasColumn('borrowers', 'bvn') ? 'bvn' : null,
            Schema::hasColumn('borrowers', 'passport_photo') ? 'passport_photo' : null,
            Schema::hasColumn('borrowers', 'nin') ? 'nin' : null,
            Schema::hasColumn('borrowers', 'nin_slip_image') ? 'nin_slip_image' : null,
            Schema::hasColumn('borrowers', 'sign') ? 'sign' : null,
            Schema::hasColumn('borrowers', 'password') ? 'password' : null,
            Schema::hasColumn('borrowers', 'biometrics') ? 'biometrics' : null,
            Schema::hasColumn('borrowers', 'customer_type') ? 'customer_type' : null,
            Schema::hasColumn('borrowers', 'status') ? 'status' : null,
            Schema::hasColumn('borrowers', 'kyc_tier') ? 'kyc_tier' : null,
            Schema::hasColumn('borrowers', 'phone_verified_at') ? 'phone_verified_at' : null,
            Schema::hasColumn('borrowers', 'otp') ? 'otp' : null,
            Schema::hasColumn('borrowers', 'otp_expires_at') ? 'otp_expires_at' : null,
            Schema::hasColumn('borrowers', 'facial_verification_id') ? 'facial_verification_id' : null,
            Schema::hasColumn('borrowers', 'pin') ? 'pin' : null,
            Schema::hasColumn('borrowers', 'kyc_status') ? 'kyc_status' : null,
            Schema::hasColumn('borrowers', 'kyc_link') ? 'kyc_link' : null,
            Schema::hasColumn('borrowers', 'tos_link') ? 'tos_link' : null,
            Schema::hasColumn('borrowers', 'tos_status') ? 'tos_status' : null,
            Schema::hasColumn('borrowers', 'rejection_reasons') ? 'rejection_reasons' : null,
            Schema::hasColumn('borrowers', 'bridge_customer_id') ? 'bridge_customer_id' : null,
            Schema::hasColumn('borrowers', 'wallet_created') ? 'wallet_created' : null,
            Schema::hasColumn('borrowers', 'pin_created') ? 'pin_created' : null,
            Schema::hasColumn('borrowers', 'passcode_created') ? 'passcode_created' : null,
            Schema::hasColumn('borrowers', 'biometrics_created') ? 'biometrics_created' : null,
            Schema::hasColumn('borrowers', 'fcm_token') ? 'fcm_token' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // Device binding
            if (!Schema::hasColumn('borrowers', 'device_id')) {
                $table->string('device_id')->nullable()->after('fcm_token');
            }
            if (!Schema::hasColumn('borrowers', 'device_platform')) {
                $table->string('device_platform')->nullable()->after('device_id');    // e.g. "iPhone / iOS 17.4"
            }
            if (!Schema::hasColumn('borrowers', 'device_registered_at')) {
                $table->timestamp('device_registered_at')->nullable()->after('device_platform');
            }
            if (!Schema::hasColumn('borrowers', 'device_verified_at')) {
                $table->timestamp('device_verified_at')->nullable()->after('device_registered_at');
            }

            // Google Authenticator TOTP (web 2FA)
            if (!Schema::hasColumn('borrowers', 'totp_secret')) {
                $table->text('totp_secret')->nullable()->after('device_verified_at');   // encrypted at application layer
            }
            if (!Schema::hasColumn('borrowers', 'totp_enabled_at')) {
                $table->timestamp('totp_enabled_at')->nullable()->after('totp_secret');
            }
            if (!Schema::hasColumn('borrowers', 'totp_last_used_at')) {
                $table->timestamp('totp_last_used_at')->nullable()->after('totp_enabled_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn([
                'device_id',
                'device_platform',
                'device_registered_at',
                'device_verified_at',
                'totp_secret',
                'totp_enabled_at',
                'totp_last_used_at',
            ]);
        });
    }
};

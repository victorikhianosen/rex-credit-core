<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('identity_verifications')) {
            return;
        }

        Schema::table('identity_verifications', function (Blueprint $table) {
            if (!Schema::hasColumn('identity_verifications', 'id_photo_path')) {
                $table->string('id_photo_path')->nullable()->after('response_payload');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('identity_verifications')) {
            return;
        }

        Schema::table('identity_verifications', function (Blueprint $table) {
            if (Schema::hasColumn('identity_verifications', 'id_photo_path')) {
                $table->dropColumn('id_photo_path');
            }
        });
    }
};

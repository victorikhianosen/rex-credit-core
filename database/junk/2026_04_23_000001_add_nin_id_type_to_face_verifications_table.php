<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('face_verifications', function (Blueprint $table) {
            $table->string('nin')->nullable()->after('bvn');
            $table->string('id_type')->nullable()->after('nin'); // 'bvn' | 'nin'
            $table->string('id_image_path')->nullable()->after('bvn_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('face_verifications', function (Blueprint $table) {
            $table->dropColumn(['nin', 'id_type', 'id_image_path']);
        });
    }
};

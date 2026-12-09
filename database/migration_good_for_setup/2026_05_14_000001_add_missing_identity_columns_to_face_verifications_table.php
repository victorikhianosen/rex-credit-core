<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('face_verifications')) {
            return;
        }

        Schema::table('face_verifications', function (Blueprint $table) {
            if (!Schema::hasColumn('face_verifications', 'nin')) {
                $table->string('nin', 191)->nullable()->after('bvn');
            }

            if (!Schema::hasColumn('face_verifications', 'id_type')) {
                $table->string('id_type', 191)->nullable()->after('nin');
            }

            if (!Schema::hasColumn('face_verifications', 'id_image_path')) {
                $table->string('id_image_path', 191)->nullable()->after('bvn_image_path');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('face_verifications')) {
            return;
        }

        Schema::table('face_verifications', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('face_verifications', 'nin') ? 'nin' : null,
                Schema::hasColumn('face_verifications', 'id_type') ? 'id_type' : null,
                Schema::hasColumn('face_verifications', 'id_image_path') ? 'id_image_path' : null,
            ]));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};

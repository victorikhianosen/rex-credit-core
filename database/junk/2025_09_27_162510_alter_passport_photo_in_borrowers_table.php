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
        if (!Schema::hasTable('borrowers') || !Schema::hasColumn('borrowers', 'passport_photo')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            // Change passport_photo from varchar(255) to LONGTEXT
            $table->longText('passport_photo')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('borrowers') || !Schema::hasColumn('borrowers', 'passport_photo')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            // Rollback to original varchar(255)
            $table->string('passport_photo', 255)->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('business_applications')) {
            return;
        }

        Schema::table('business_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('business_applications', 'serial_number')) {
                $table->string('serial_number', 100)->nullable()->after('lga');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('business_applications')) {
            return;
        }

        Schema::table('business_applications', function (Blueprint $table) {
            if (Schema::hasColumn('business_applications', 'serial_number')) {
                $table->dropColumn('serial_number');
            }
        });
    }
};

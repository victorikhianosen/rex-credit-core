<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('business_applications', 'business_email')) {
                $table->string('business_email')->nullable()->after('website');
            }
            if (!Schema::hasColumn('business_applications', 'country')) {
                $table->string('country')->nullable()->after('lga');
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_applications', function (Blueprint $table) {
            if (Schema::hasColumn('business_applications', 'business_email')) {
                $table->dropColumn('business_email');
            }
            if (Schema::hasColumn('business_applications', 'country')) {
                $table->dropColumn('country');
            }
        });
    }
};

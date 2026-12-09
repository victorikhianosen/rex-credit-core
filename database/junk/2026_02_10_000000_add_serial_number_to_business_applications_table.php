<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_applications', function (Blueprint $table) {
            $table->string('serial_number', 100)->nullable()->after('lga');
        });
    }

    public function down(): void
    {
        Schema::table('business_applications', function (Blueprint $table) {
            $table->dropColumn('serial_number');
        });
    }
};

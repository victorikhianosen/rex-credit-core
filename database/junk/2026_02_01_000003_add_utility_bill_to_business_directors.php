<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_directors', function (Blueprint $table) {
            $table->string('utility_bill')->nullable()->after('valid_id_file');
        });
    }

    public function down(): void
    {
        Schema::table('business_directors', function (Blueprint $table) {
            $table->dropColumn('utility_bill');
        });
    }
};

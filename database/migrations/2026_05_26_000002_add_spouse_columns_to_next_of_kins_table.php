<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('next_of_kins', function (Blueprint $table) {
            if (!Schema::hasColumn('next_of_kins', 'spouse_first_name')) {
                $table->string('spouse_first_name', 100)->nullable()->after('address');
            }
            if (!Schema::hasColumn('next_of_kins', 'spouse_middle_name')) {
                $table->string('spouse_middle_name', 100)->nullable()->after('spouse_first_name');
            }
            if (!Schema::hasColumn('next_of_kins', 'spouse_surname')) {
                $table->string('spouse_surname', 100)->nullable()->after('spouse_middle_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('next_of_kins', function (Blueprint $table) {
            $table->dropColumn(['spouse_first_name', 'spouse_middle_name', 'spouse_surname']);
        });
    }
};

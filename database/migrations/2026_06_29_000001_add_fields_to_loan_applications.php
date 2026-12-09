<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('loan_applications', 'next_of_kin_address')) {
                $table->string('next_of_kin_address')->nullable()->after('next_of_kin_relationship');
            }
            if (!Schema::hasColumn('loan_applications', 'next_of_kin_email')) {
                $table->string('next_of_kin_email')->nullable()->after('next_of_kin_address');
            }
            if (!Schema::hasColumn('loan_applications', 'city')) {
                $table->string('city', 100)->nullable()->after('state');
            }
            if (!Schema::hasColumn('loan_applications', 'lga')) {
                $table->string('lga', 100)->nullable()->after('city');
            }
            if (!Schema::hasColumn('loan_applications', 'client_id')) {
                $table->string('client_id', 100)->nullable()->after('loan_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropColumn(['next_of_kin_address', 'next_of_kin_email', 'city', 'lga', 'client_id']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            if (!Schema::hasColumn('loans', 'ippis')) {
                $table->string('ippis')->nullable()->after('description');
            }
            if (!Schema::hasColumn('loans', 'mda')) {
                $table->string('mda')->nullable()->after('ippis');
            }
            if (!Schema::hasColumn('loans', 'account_officer_id')) {
                $table->unsignedBigInteger('account_officer_id')->nullable()->after('mda');
            }
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['ippis', 'mda', 'account_officer_id']);
        });
    }
};

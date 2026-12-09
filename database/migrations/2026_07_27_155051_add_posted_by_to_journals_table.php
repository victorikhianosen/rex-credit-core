<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            if (!Schema::hasColumn('journals', 'posted_by_user_id')) {
                $table->unsignedBigInteger('posted_by_user_id')->nullable()->after('branch_id');
            }
            if (!Schema::hasColumn('journals', 'posted_by_name')) {
                $table->string('posted_by_name')->nullable()->after('posted_by_user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn(['posted_by_user_id', 'posted_by_name']);
        });
    }
};

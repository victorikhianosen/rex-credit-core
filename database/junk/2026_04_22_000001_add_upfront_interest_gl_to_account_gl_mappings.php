<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            if (!Schema::hasColumn('account_gl_mappings', 'upfront_interest_gl')) {
                $table->unsignedBigInteger('upfront_interest_gl')->nullable()->after('penalty_gl');
            }
        });
    }

    public function down(): void
    {
        Schema::table('account_gl_mappings', function (Blueprint $table) {
            if (Schema::hasColumn('account_gl_mappings', 'upfront_interest_gl')) {
                $table->dropColumn('upfront_interest_gl');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'company_id') && Schema::hasColumn('users', 'user_id')) {
                $table->index(['company_id', 'user_id']);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            try {
                $table->dropIndex(['company_id', 'user_id']);
            } catch (\Throwable $e) {
                // Ignore when index does not exist.
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('fixed_deposits') || !Schema::hasColumn('fixed_deposits', 'user_id')) {
            return;
        }

        try {
            Schema::table('fixed_deposits', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        } catch (\Throwable $e) {
            // Foreign key may not exist on legacy datasets.
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        try {
            Schema::table('fixed_deposits', function (Blueprint $table) {
                $table->foreign('user_id')
                    ->references('id')->on('users')
                    ->onDelete('cascade');
            });
        } catch (\Throwable $e) {
            // Ignore duplicate/invalid FK state during recovery.
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('fixed_deposits') || !Schema::hasColumn('fixed_deposits', 'user_id')) {
            return;
        }

        try {
            Schema::table('fixed_deposits', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        } catch (\Throwable $e) {
            // Foreign key may already be missing.
        }

        Schema::table('fixed_deposits', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });

        try {
            Schema::table('fixed_deposits', function (Blueprint $table) {
                $table->foreign('user_id')
                    ->references('id')->on('users')
                    ->onDelete('cascade');
            });
        } catch (\Throwable $e) {
            // Ignore duplicate/invalid FK state during rollback recovery.
        }
    }
};

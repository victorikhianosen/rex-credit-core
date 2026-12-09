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
        if (!Schema::hasTable('borrowers')) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) {
            if (!Schema::hasColumn('borrowers', 'id_type')) {
                $table->string('id_type', 50)->nullable()->after('description');
            }
            if (!Schema::hasColumn('borrowers', 'id_value')) {
                $table->string('id_value', 100)->nullable()->after('id_type');
            }
            if (!Schema::hasColumn('borrowers', 'password')) {
                $table->string('password')->nullable()->after('id_value');
            }
            if (!Schema::hasColumn('borrowers', 'customer_type')) {
                $table->string('customer_type', 50)->nullable()->after('password');
            }
            if (!Schema::hasColumn('borrowers', 'status')) {
                $table->string('status', 50)->default('pending_otp')->after('customer_type');
            }
            if (!Schema::hasColumn('borrowers', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('borrowers', 'otp')) {
                $table->string('otp', 10)->nullable()->after('phone_verified_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('borrowers')) {
            return;
        }

        $columns = array_filter([
            Schema::hasColumn('borrowers', 'id_type') ? 'id_type' : null,
            Schema::hasColumn('borrowers', 'id_value') ? 'id_value' : null,
            Schema::hasColumn('borrowers', 'password') ? 'password' : null,
            Schema::hasColumn('borrowers', 'customer_type') ? 'customer_type' : null,
            Schema::hasColumn('borrowers', 'status') ? 'status' : null,
            Schema::hasColumn('borrowers', 'phone_verified_at') ? 'phone_verified_at' : null,
            Schema::hasColumn('borrowers', 'otp') ? 'otp' : null,
        ]);

        if (empty($columns)) {
            return;
        }

        Schema::table('borrowers', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};

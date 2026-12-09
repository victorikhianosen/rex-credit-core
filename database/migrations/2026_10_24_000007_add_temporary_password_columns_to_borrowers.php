<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A customer created by a loan form is given a temporary password: they must change it at first login and it
 * stops working after a few days. password_reset_required already exists in the shared database; the
 * expiry is new. Every step is guarded.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('borrowers')) {
            return;
        }

        if (! Schema::hasColumn('borrowers', 'password_reset_required')) {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->boolean('password_reset_required')->default(false);
            });
        }

        if (! Schema::hasColumn('borrowers', 'temp_password_expires_at')) {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->timestamp('temp_password_expires_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // password_reset_required is shared with rexmobileapp; neither column is dropped from here.
    }
};

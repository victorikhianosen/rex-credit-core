<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blind indexes (keyed HMAC) for the encrypted bvn / nin columns, so duplicates can be found. rexmobileapp
 * adds the same columns to the shared database, so every step is guarded and a database that already
 * has them (with its own unique indexes) is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('borrowers')) {
            return;
        }

        if (! Schema::hasColumn('borrowers', 'bvn_hash')) {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->char('bvn_hash', 64)->nullable();
                $table->index(['company_id', 'bvn_hash'], 'borrowers_company_bvn_hash_idx');
            });
        }

        if (! Schema::hasColumn('borrowers', 'nin_hash')) {
            Schema::table('borrowers', function (Blueprint $table) {
                $table->char('nin_hash', 64)->nullable();
                $table->index(['company_id', 'nin_hash'], 'borrowers_company_nin_hash_idx');
            });
        }
    }

    public function down(): void
    {
        // Shared with rexmobileapp; this migration never owns the columns.
    }
};

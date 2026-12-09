<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * KYC review looks identity_verifications up by borrower_id OR id_number; id_number
 * had no index, forcing a full scan of a table holding large JSON payloads.
 */
return new class extends Migration
{
    private const INDEX = 'identity_verifications_id_number_index';

    public function up(): void
    {
        if (! Schema::hasTable('identity_verifications') || ! Schema::hasColumn('identity_verifications', 'id_number')) {
            return;
        }

        if ($this->indexExists()) {
            return;
        }

        Schema::table('identity_verifications', function (Blueprint $table) {
            $table->index('id_number', self::INDEX);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('identity_verifications') && $this->indexExists()) {
            Schema::table('identity_verifications', function (Blueprint $table) {
                $table->dropIndex(self::INDEX);
            });
        }
    }

    private function indexExists(): bool
    {
        return ! empty(DB::select('SHOW INDEX FROM identity_verifications WHERE Key_name = ?', [self::INDEX]));
    }
};

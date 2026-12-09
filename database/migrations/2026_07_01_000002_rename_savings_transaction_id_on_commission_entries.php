<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('commission_entries')) {
            return;
        }

        if (Schema::hasColumn('commission_entries', 'savings_transaction_id') && !Schema::hasColumn('commission_entries', 'savings_transaction_ref')) {
            DB::statement('ALTER TABLE `commission_entries`
                CHANGE `savings_transaction_id` `savings_transaction_ref` VARCHAR(100) NULL DEFAULT NULL
            ');
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('commission_entries')) {
            return;
        }

        if (Schema::hasColumn('commission_entries', 'savings_transaction_ref') && !Schema::hasColumn('commission_entries', 'savings_transaction_id')) {
            DB::statement('ALTER TABLE `commission_entries`
                CHANGE `savings_transaction_ref` `savings_transaction_id` BIGINT UNSIGNED NOT NULL
            ');
        }
    }
};

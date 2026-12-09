<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('customer_balance_snapshots')) {
            return;
        }

        if ($this->hasIndex('cbs_account_number_business_date_unique')) {
            return;
        }

        // Remove duplicate (account_number, business_date) rows before adding the unique index,
        // keeping the most recently inserted record per pair.
        DB::statement('
            DELETE cbs1 FROM customer_balance_snapshots cbs1
            INNER JOIN customer_balance_snapshots cbs2
                ON cbs1.account_number = cbs2.account_number
                AND cbs1.business_date  = cbs2.business_date
                AND cbs1.id < cbs2.id
        ');

        Schema::table('customer_balance_snapshots', function (Blueprint $table) {
            $table->unique(['account_number', 'business_date'], 'cbs_account_number_business_date_unique');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('customer_balance_snapshots') || !$this->hasIndex('cbs_account_number_business_date_unique')) {
            return;
        }

        Schema::table('customer_balance_snapshots', function (Blueprint $table) {
            $table->dropUnique('cbs_account_number_business_date_unique');
        });
    }

    private function hasIndex(string $index): bool
    {
        return !empty(DB::select(
            "SELECT 1
             FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name = 'customer_balance_snapshots'
               AND index_name = ?
             LIMIT 1",
            [$index]
        ));
    }
};

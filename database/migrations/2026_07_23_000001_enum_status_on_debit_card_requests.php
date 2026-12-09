<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('debit_card_requests') || !Schema::hasColumn('debit_card_requests', 'status')) {
            return;
        }

        DB::statement("
            ALTER TABLE debit_card_requests
            MODIFY COLUMN status ENUM(
                'PENDING',
                'APPROVED',
                'SHIPPED',
                'DELIVERED',
                'ACTIVE',
                'REJECTED',
                'BLOCKED'
            ) NOT NULL DEFAULT 'PENDING'
        ");
    }

    public function down(): void
    {
        if (!Schema::hasTable('debit_card_requests') || !Schema::hasColumn('debit_card_requests', 'status')) {
            return;
        }

        DB::statement("
            ALTER TABLE debit_card_requests
            MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'PENDING'
        ");
    }
};

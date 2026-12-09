<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $rows = [
        ['id' => 1, 'category' => 'debit',  'name' => 'withdrawal'],
        ['id' => 2, 'category' => 'debit',  'name' => 'bank fees'],
        ['id' => 3, 'category' => 'debit',  'name' => 'transfer out'],
        ['id' => 4, 'category' => 'debit',  'name' => 'commission'],
        ['id' => 5, 'category' => 'credit', 'name' => 'deposit'],
        ['id' => 6, 'category' => 'credit', 'name' => 'interest'],
        ['id' => 7, 'category' => 'credit', 'name' => 'dividend'],
        ['id' => 8, 'category' => 'credit', 'name' => 'transfer in'],
    ];

    public function up(): void
    {
        $now = '2024-09-02 06:50:19';

        foreach ($this->rows as $row) {
            DB::table('savings_transaction_types')->upsert(
                [
                    'id'         => $row['id'],
                    'company_id' => null,
                    'branch_id'  => null,
                    'category'   => $row['category'],
                    'name'       => $row['name'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                ['id'],
                ['category', 'name'],
            );
        }
    }

    public function down(): void
    {
        DB::table('savings_transaction_types')
            ->whereNull('company_id')
            ->whereNull('branch_id')
            ->whereIn('id', array_column($this->rows, 'id'))
            ->delete();
    }
};

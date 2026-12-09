<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SavingsTransactionTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('savings_transaction_types')->insert([
            [
                'id' => 1,
                'company_id' => null,
                'branch_id' => null,
                'category' => 'debit',
                'name' => 'withdrawal',
                'created_at' => '2024-09-02 06:50:19',
                'updated_at' => '2024-09-02 06:50:19',
            ],
            [
                'id' => 2,
                'company_id' => null,
                'branch_id' => null,
                'category' => 'debit',
                'name' => 'bank fees',
                'created_at' => '2024-09-02 06:50:19',
                'updated_at' => '2024-09-02 06:50:19',
            ],
            [
                'id' => 3,
                'company_id' => null,
                'branch_id' => null,
                'category' => 'debit',
                'name' => 'transfer out',
                'created_at' => '2024-09-02 06:50:19',
                'updated_at' => '2024-09-02 06:50:19',
            ],
            [
                'id' => 4,
                'company_id' => null,
                'branch_id' => null,
                'category' => 'debit',
                'name' => 'commission',
                'created_at' => '2024-09-02 06:50:19',
                'updated_at' => '2024-09-02 06:50:19',
            ],
            [
                'id' => 5,
                'company_id' => null,
                'branch_id' => null,
                'category' => 'credit',
                'name' => 'deposit',
                'created_at' => '2024-09-02 06:50:19',
                'updated_at' => '2024-09-02 06:50:19',
            ],
            [
                'id' => 6,
                'company_id' => null,
                'branch_id' => null,
                'category' => 'credit',
                'name' => 'interest',
                'created_at' => '2024-09-02 06:50:19',
                'updated_at' => '2024-09-02 06:50:19',
            ],
            [
                'id' => 7,
                'company_id' => null,
                'branch_id' => null,
                'category' => 'credit',
                'name' => 'dividend',
                'created_at' => '2024-09-02 06:50:19',
                'updated_at' => '2024-09-02 06:50:19',
            ],
            [
                'id' => 8,
                'company_id' => null,
                'branch_id' => null,
                'category' => 'credit',
                'name' => 'transfer in',
                'created_at' => '2024-09-02 06:50:19',
                'updated_at' => '2024-09-02 06:50:19',
            ],
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Savings;
use App\Models\SavingsTransactionType;
use Illuminate\Database\Seeder;

class SavingsTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'category' => 'debit',
                'name' => 'withdrawal',
            ],
            [
                'category' => 'debit',
                'name' => 'bank fees',
            ],
            [
                'category' => 'debit',
                'name' => 'transfer out',
            ],
            [
                'category' => 'debit',
                'name' => 'commission',
            ],
            [
                'category' => 'credit',
                'name' => 'deposit',
            ],
            [
                'category' => 'credit',
                'name' => 'interest',
            ],
            [
                'category' => 'credit',
                'name' => 'dividend',
            ],
            [
                'category' => 'credit',
                'name' => 'transfer in',
            ],
        ];

        foreach ($data as $value) {
            SavingsTransactionType::create($value);
        }
    }
}

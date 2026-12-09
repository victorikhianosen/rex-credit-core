<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExpenseTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('expense_types')->insert([
            [
                'id' => 1,
                'company_id' => null,
                'branch_id' => null,
                'name' => 'Office Operations',
                'expense_type_operating' => 'Operating',
                'created_at' => '2026-02-07 15:42:45',
                'updated_at' => '2026-02-07 15:42:45',
                'deleted_at' => null,
            ],
        ]);
    }
}

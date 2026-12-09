<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CashFlowTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('cash_flow_types')->insert([
            [
                'id' => 1,
                'company_id' => null,
                'branch_id' => null,
                'name' => 'Operating activities',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => 2,
                'company_id' => null,
                'branch_id' => null,
                'name' => 'Investing activities',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => 3,
                'company_id' => null,
                'branch_id' => null,
                'name' => ' Financing activities',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => 4,
                'company_id' => null,
                'branch_id' => null,
                'name' => ' Non-operating activities',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => 5,
                'company_id' => null,
                'branch_id' => null,
                'name' => ' Cash Flow from taxes',
                'created_at' => null,
                'updated_at' => null,
            ],
            [
                'id' => 6,
                'company_id' => null,
                'branch_id' => null,
                'name' => ' Non Applicable',
                'created_at' => null,
                'updated_at' => null,
            ],
        ]);
    }
}

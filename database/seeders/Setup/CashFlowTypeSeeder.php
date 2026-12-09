<?php

namespace Database\Seeders\Setup;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CashFlowTypeSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('cash_flow_types')->count() > 0) {
            return;
        }

        DB::table('cash_flow_types')->insert([
            ['name' => 'Operating activities'],
            ['name' => 'Investing activities'],
            ['name' => 'Financing activities'],
            ['name' => 'Non-operating activities'],
            ['name' => 'Cash Flow from taxes'],
            ['name' => 'Non Applicable'],
        ]);
    }
}

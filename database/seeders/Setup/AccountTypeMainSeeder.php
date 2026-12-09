<?php

namespace Database\Seeders\Setup;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountTypeMainSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('account_type_mains')->count() > 0) {
            return;
        }

        DB::table('account_type_mains')->insert([
            ['name' => 'Income'],
            ['name' => 'Expense'],
            ['name' => 'Asset'],
            ['name' => 'Liability'],
            ['name' => 'Capital'],
        ]);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AccountTierChecklistsSeeder::class,
            AccountTypesSeeder::class,
            AccountTypeMainsSeeder::class,
            AccountGlMappingsSeeder::class,
            CashFlowTypesSeeder::class,
            ChartOfAccountsSeeder::class,
            ExpenseTypesSeeder::class,
            LoanProductsSeeder::class,
            SavingsProductsSeeder::class,
            SavingsTransactionTypesSeeder::class,
        ]);
    }
}

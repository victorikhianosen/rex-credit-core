<?php

namespace Database\Seeders;

use App\Models\SystemConfiguration;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds a placeholder "Pickup Locations" entry into system_configurations for
 * every company. The data is stored as a plain array (sequential keys), and
 * can be edited from the System Configuration admin page afterwards.
 *
 * Run for all companies : php artisan db:seed --class=PickupLocationsSeeder
 * Run for one company   : PickupLocationsSeeder::seedForCompany($companyId)
 *
 * Safe to re-run — skips a company that already has a "Pickup Locations" row.
 */
class PickupLocationsSeeder extends Seeder
{
    private const NAME = 'Pickup Locations';

    private static array $placeholders = [
        'Head Office',
        'Branch Office 1',
        'Branch Office 2',
    ];

    public function run(): void
    {
        $companies = DB::table('companies')->pluck('id');

        foreach ($companies as $companyId) {
            static::seedForCompany((int) $companyId);
        }
    }

    public static function seedForCompany(int $companyId): void
    {
        $exists = SystemConfiguration::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('name', self::NAME)
            ->exists();

        if ($exists) {
            return;
        }

        SystemConfiguration::withoutGlobalScopes()->create([
            'company_id' => $companyId,
            'name' => self::NAME,
            'data' => static::$placeholders,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Province;
use Illuminate\Database\Seeder;

class CountryStateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $nigeria = Country::firstOrCreate(
            ['name' => 'Nigeria'],
            [
                'phone_code' => '234',
                'currency' => 'NGN',
                'currency_name' => 'Nigerian naira',
                'nationality' => 'Nigerian',
                'code' => 'NG',
                'codex' => 'NGA',
                'flag' => '🇳🇬',
                'latitude' => '9.08200000',
                'longitude' => '8.67530000',
                'continent_id' => 1,
            ]
        );

        $states = json_decode(file_get_contents(public_path('states.json')), true) ?? [];

        foreach ($states as $item) {
            Province::firstOrCreate(
                [
                    'country_id' => $nigeria->id,
                    'name' => $item['state'],
                ],
                [
                    'country_code' => 'NG',
                    'country_name' => 'Nigeria',
                    'latitude' => '0',
                    'longitude' => '0',
                ]
            );
        }

        $this->command->info('Seeded ' . Country::count() . ' countries and ' . Province::count() . ' states.');
    }
}

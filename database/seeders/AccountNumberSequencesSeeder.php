<?php

namespace Database\Seeders;

use App\Models\AccountNumberSequence;
use Illuminate\Database\Seeder;

class AccountNumberSequencesSeeder extends Seeder
{
    public function run(): void
    {
        $sequences = [
            [
                'slug'        => 'individual',
                'label'       => 'Individual Savings Account',
                'range_start' => 2100000001,
                'range_end'   => 2100999999,
                'pad_to'      => 10,
                'description' => 'Standard individual savings accounts (prefix: 1100)',
            ],
            [
                'slug'        => 'corporate',
                'label'       => 'Corporate Account',
                'range_start' => 2200000001,
                'range_end'   => 2200999999,
                'pad_to'      => 10,
                'description' => 'Corporate/organisation accounts (prefix: 1200)',
            ],
            [
                'slug'        => 'business',
                'label'       => 'Business Account',
                'range_start' => 2300000001,
                'range_end'   => 2300999999,
                'pad_to'      => 10,
                'description' => 'Small-business and merchant accounts (prefix: 1300)',
            ],
            [
                'slug'        => 'virtual',
                'label'       => 'Virtual NUBAN',
                'range_start' => 9994000001,
                'range_end'   => 9994999999,
                'pad_to'      => 10,
                'description' => 'Locally-minted virtual NUBANs (prefix: 9994)',
            ],
            [
                'slug'        => 'pwt',
                'label'       => 'Pay-With-Transfer',
                'range_start' => 9995000001,
                'range_end'   => 9995999999,
                'pad_to'      => 10,
                'description' => 'Reserved for pay-with-transfer inbound virtual accounts',
            ],
            [
                'slug'          => 'phone',
                'label'         => 'Phone-Based Account',
                'range_start'   => 0,
                'range_end'     => 0,
                'pad_to'        => 10,
                'is_phone_based'=> true,
                'description'   => 'Account number is the customer phone number; range ignored',
            ],
        ];

        foreach ($sequences as $data) {
            AccountNumberSequence::firstOrCreate(
                ['slug' => $data['slug'], 'company_id' => null],
                array_merge($data, ['is_active' => true, 'company_id' => null])
            );
        }
    }
}

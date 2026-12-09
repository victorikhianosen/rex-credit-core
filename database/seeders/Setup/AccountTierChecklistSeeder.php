<?php

namespace Database\Seeders\Setup;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountTierChecklistSeeder extends Seeder
{
    public function run(int $companyId): void
    {
        if (DB::table('account_tier_checklists')->where('company_id', $companyId)->exists()) {
            return;
        }

        $tiers = [
            'business_checklist' => [
                'Cooperative' => ['cac_certificate', 'utility_bill', 'board_resolution'],
                'Business Name' => ['cac_certificate', 'business_name_application', 'utility_bill'],
                'Not Registered' => ['utility_bill', 'valid_id'],
                'Limited Liability' => [
                    'directors' => [[
                        'bvn' => 'string', 'dob' => 'date', 'phone' => 'string',
                        'gender' => 'string', 'address' => 'string', 'last_name' => 'string',
                        'first_name' => 'string', 'nationality' => 'string',
                        'email' => 'string', 'shares_held' => 'string',
                        'valid_id_type' => 'string', 'valid_id_file' => 'file',
                    ]],
                    'documents' => [
                        'form_c02', 'cac_certificate', 'utility_bill', 'board_resolution',
                        ['anyOf' => ['form_c07', 'memart']],
                    ],
                ],
            ],
            'individual_checklist' => [
                'tier_1' => ['first_name', 'last_name', 'phone', 'email', 'bvn', 'photo'],
                'tier_2' => ['address', 'city', 'state', 'id_type', 'id_value', 'next_of_kin'],
                'tier_3' => ['utility_bill', 'proof_of_income', 'employment_letter'],
            ],
            'general_business_requirements' => [
                'business_name', 'cac_regno', 'date_of_incorporation', 'nature_of_business',
                'industry', 'business_address', 'website', 'tax_id', 'years_in_business',
                'business_phone', 'city', 'state', 'lga', 'years_at_office_location',
            ],
        ];

        DB::table('account_tier_checklists')->insert([
            'company_id' => $companyId,
            'tiers'      => json_encode($tiers),
        ]);
    }
}

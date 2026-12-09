<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LoanFormSchema;

class LoanFormSchemaSeeder extends Seeder
{
    public function run(): void
    {
        $schemas = [

            // ----------------------------------------------------------------
            // CONTRACT FINANCING
            // ----------------------------------------------------------------
            [
                'loan_type' => 'contract_financing',
                'name'      => 'Contract Financing',
                'category'  => 'business',
                'type'      => 'business',
                'status'    => 'active',
                'schema'    => [
                    'contract_details' => [
                        ['key' => 'counterparty',       'label' => 'Counterparty',         'type' => 'text', 'required' => true],
                        ['key' => 'contract_type',      'label' => 'Contract Type',        'type' => 'text', 'required' => true],
                        ['key' => 'contract_value',     'label' => 'Contract Value',       'type' => 'text', 'required' => true],
                        ['key' => 'contract_period',    'label' => 'Contract Period',      'type' => 'text', 'required' => true],
                        ['key' => 'contract_agreement', 'label' => 'Contract Agreement',   'type' => 'file', 'required' => false],
                        ['key' => 'board_resolution',   'label' => 'Board Resolution',     'type' => 'file', 'required' => false],
                        ['key' => 'consent',            'label' => 'Consent',              'type' => 'checkbox', 'required' => true],
                    ],
                    // Two alternative ways to satisfy Financial Info, chosen via the "Account
                    // Details" / "Upload Bank Statement" tabs shared by every business loan type
                    // (invoice_discounting/step-three.blade.php, included by the others) — grouped
                    // the same way guarantees_personal/guarantee_corporate are, so BusinessLoanService
                    // actually validates and stores bank_name/phone/bank_statement instead of
                    // silently dropping them as fields outside the (previously flat) schema.
                    'financial_info' => [
                        'mbs' => [
                            ['key' => 'mbs_token',      'label' => 'MBS Token',      'type' => 'text', 'required' => false],
                            ['key' => 'bank_name',      'label' => 'Bank Name',      'type' => 'text', 'required' => true],
                            ['key' => 'bank_code',      'label' => 'Bank Code',      'type' => 'text', 'required' => true],
                            ['key' => 'account_number', 'label' => 'Account Number', 'type' => 'text', 'required' => true],
                            ['key' => 'account_name',   'label' => 'Account Name',   'type' => 'text', 'required' => true],
                            ['key' => 'phone',          'label' => 'Phone Number',   'type' => 'text', 'required' => true],
                        ],
                        'bank_statement_upload' => [
                            ['key' => 'bank_statement', 'label' => 'Bank Statement', 'type' => 'file', 'required' => true],
                        ],
                    ],
                    // Personal and corporate guarantee are two alternative ways to satisfy the
                    // same requirement (chosen via a radio toggle on one page,
                    // contract_financing/step-five.blade.php — which already filters this one
                    // field list into personal vs corporate by key), not two separate steps.
                    // Keeping them as one section here is what avoids a duplicate
                    // "Guarantees Personal / Corporate" entry in the application checklist.
                    'guarantees_personal' => [
                        ['key' => 'full_name',              'label' => 'Full Name',              'type' => 'text', 'required' => true],
                        ['key' => 'email',                  'label' => 'Email',                  'type' => 'text', 'required' => true],
                        ['key' => 'phone',                  'label' => 'Phone',                  'type' => 'text', 'required' => true],
                        ['key' => 'role',                   'label' => 'Role',                   'type' => 'text', 'required' => true],
                        ['key' => 'valid_id_type',          'label' => 'Valid ID Type',          'type' => 'select', 'required' => false, 'options' => ['NIN', 'International Passport', "Driver's License", "Voter's Card", 'National ID Card']],
                        ['key' => 'valid_id_value',         'label' => 'Valid ID Number',        'type' => 'text', 'required' => false],
                        ['key' => 'signed_gurantee_letter', 'label' => 'Signed Guarantee Letter', 'type' => 'file', 'required' => false],
                        ['key' => 'company_name',           'label' => 'Company Name',           'type' => 'text', 'required' => true],
                        ['key' => 'RCnumber',               'label' => 'RC Number',              'type' => 'text', 'required' => true],
                        ['key' => 'tax',                    'label' => 'Tax ID',                 'type' => 'text', 'required' => true],
                        ['key' => 'business_address',       'label' => 'Business Address',       'type' => 'text', 'required' => true],
                        ['key' => 'director_name',          'label' => 'Director Name',          'type' => 'text', 'required' => true],
                        ['key' => 'director_email',         'label' => 'Director Email',         'type' => 'text', 'required' => true],
                    ],
                    'collateral' => [
                        ['key' => 'collateral_type',        'label' => 'Collateral Type',        'type' => 'text', 'required' => true],
                        ['key' => 'collateral_description', 'label' => 'Collateral Description', 'type' => 'text', 'required' => false],
                        ['key' => 'proof_of_ownership',     'label' => 'Proof of Ownership',     'type' => 'file', 'required' => false],
                    ],
                ],
            ],

            // ----------------------------------------------------------------
            // INVOICE DISCOUNTING
            // ----------------------------------------------------------------
            [
                'loan_type' => 'invoice_discounting',
                'name'      => 'Invoice Discounting',
                'category'  => 'business',
                'type'      => 'business',
                'status'    => 'active',
                'schema'    => [
                    'contract_details' => [
                        ['key' => 'counterparty',    'label' => 'Counterparty',    'type' => 'text', 'required' => true],
                        ['key' => 'buyer_name',      'label' => 'Buyer Name',      'type' => 'text', 'required' => true],
                        ['key' => 'invoice_number',  'label' => 'Invoice Number',  'type' => 'text', 'required' => true],
                        ['key' => 'invoice_value',   'label' => 'Invoice Value',   'type' => 'text', 'required' => true],
                        ['key' => 'invoice_date',    'label' => 'Invoice Date',    'type' => 'text', 'required' => true],
                        ['key' => 'due_date',        'label' => 'Due Date',        'type' => 'text', 'required' => true],
                        ['key' => 'invoice_upload',  'label' => 'Invoice Upload',  'type' => 'file', 'required' => false],
                    ],
                    'financial_info' => [
                        'mbs' => [
                            ['key' => 'mbs_token',      'label' => 'MBS Token',      'type' => 'text', 'required' => false],
                            ['key' => 'mbs_pin',        'label' => 'MBS PIN',        'type' => 'text', 'required' => false],
                            ['key' => 'bank_name',      'label' => 'Bank Name',      'type' => 'text', 'required' => true],
                            ['key' => 'bank_code',      'label' => 'Bank Code',      'type' => 'text', 'required' => true],
                            ['key' => 'account_number', 'label' => 'Account Number', 'type' => 'text', 'required' => true],
                            ['key' => 'account_name',   'label' => 'Account Name',   'type' => 'text', 'required' => true],
                            ['key' => 'phone',          'label' => 'Phone Number',   'type' => 'text', 'required' => true],
                        ],
                        'bank_statement_upload' => [
                            ['key' => 'bank_statement', 'label' => 'Bank Statement', 'type' => 'file', 'required' => true],
                        ],
                    ],
                    'guarantee_corporate' => [
                        ['key' => 'guarantee_type',         'label' => 'Guarantee Type',         'type' => 'text', 'required' => false],
                        ['key' => 'full_name',              'label' => 'Full Name',              'type' => 'text', 'required' => false],
                        ['key' => 'email',                  'label' => 'Email',                  'type' => 'text', 'required' => false],
                        ['key' => 'phone',                  'label' => 'Phone',                  'type' => 'text', 'required' => false],
                        ['key' => 'role',                   'label' => 'Role',                   'type' => 'text', 'required' => false],
                        ['key' => 'valid_id_type',          'label' => 'Valid ID Type',          'type' => 'text', 'required' => false],
                        ['key' => 'valid_id_value',         'label' => 'Valid ID Number',        'type' => 'text', 'required' => false],
                        ['key' => 'company_name',           'label' => 'Company Name',           'type' => 'text', 'required' => false],
                        ['key' => 'rcnumber',               'label' => 'RC Number',              'type' => 'text', 'required' => false],
                        ['key' => 'tax',                    'label' => 'Tax ID',                 'type' => 'text', 'required' => false],
                        ['key' => 'business_address',       'label' => 'Business Address',       'type' => 'text', 'required' => false],
                        ['key' => 'director_name',          'label' => 'Director Name',          'type' => 'text', 'required' => false],
                        ['key' => 'director_email',         'label' => 'Director Email',         'type' => 'text', 'required' => false],
                        ['key' => 'signed_gurantee_letter', 'label' => 'Signed Guarantee Letter', 'type' => 'file', 'required' => false],
                    ],
                    'domiciliation_letter' => [
                        ['key' => 'domiciliation_letter_upload', 'label' => 'Domiciliation Letter', 'type' => 'file', 'required' => false],
                    ],
                ],
            ],

            // ----------------------------------------------------------------
            // WORKING CAPITAL
            // ----------------------------------------------------------------
            [
                'loan_type' => 'working_capital',
                'name'      => 'Working Capital',
                'category'  => 'business',
                'type'      => 'business',
                'status'    => 'active',
                'schema'    => [
                    'financial_info' => [
                        'mbs' => [
                            ['key' => 'mbs_token',      'label' => 'MBS Token',      'type' => 'text', 'required' => false],
                            ['key' => 'mbs_pin',        'label' => 'MBS PIN',        'type' => 'text', 'required' => false],
                            ['key' => 'bank_name',      'label' => 'Bank Name',      'type' => 'text', 'required' => true],
                            ['key' => 'bank_code',      'label' => 'Bank Code',      'type' => 'text', 'required' => true],
                            ['key' => 'account_number', 'label' => 'Account Number', 'type' => 'text', 'required' => true],
                            ['key' => 'account_name',   'label' => 'Account Name',   'type' => 'text', 'required' => true],
                            ['key' => 'phone',          'label' => 'Phone Number',   'type' => 'text', 'required' => true],
                        ],
                        'bank_statement_upload' => [
                            ['key' => 'bank_statement', 'label' => 'Bank Statement', 'type' => 'file', 'required' => true],
                        ],
                    ],
                    'guarantees_personal' => [
                        ['key' => 'full_name',              'label' => 'Full Name',              'type' => 'text', 'required' => true],
                        ['key' => 'email',                  'label' => 'Email',                  'type' => 'text', 'required' => true],
                        ['key' => 'phone',                  'label' => 'Phone',                  'type' => 'text', 'required' => true],
                        ['key' => 'role',                   'label' => 'Role',                   'type' => 'text', 'required' => true],
                        ['key' => 'valid_id_type',          'label' => 'Valid ID Type',          'type' => 'text', 'required' => false],
                        ['key' => 'valid_id_value',         'label' => 'Valid ID Number',        'type' => 'text', 'required' => false],
                        ['key' => 'signed_gurantee_letter', 'label' => 'Signed Guarantee Letter', 'type' => 'file', 'required' => false],
                    ],
                    'board_resolution_letter' => [
                        ['key' => 'board_resolution_letter', 'label' => 'Board Resolution Letter', 'type' => 'file', 'required' => false],
                    ],
                ],
            ],

        ];

        foreach ($schemas as $data) {
            LoanFormSchema::updateOrCreate(
                ['loan_type' => $data['loan_type']],
                $data
            );
        }

        $this->command?->info('LoanFormSchema seeded for: contract_financing, invoice_discounting, working_capital');
    }
}

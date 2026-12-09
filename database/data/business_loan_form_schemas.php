<?php

/**
 * The business loan forms the customer portal renders, one schema per loan type. Copied from rexmobileapp's
 * LoanFormSchemaSeeder (the source of truth for these forms) so the portal and the mobile app ask the same
 * questions. Each section is a list of fields: key, type, label, required, optional options.
 * financial_info is the one nested section: pick one sub-group (bank statement by MBS token, or an upload).
 */

$tenorMonths = array_map(fn ($n) => $n . ' ' . ($n === 1 ? 'Month' : 'Months'), range(1, 24));

$financialInfo = [
    'mbs' => [
        ['key' => 'bank_name',      'type' => 'text',     'label' => 'Bank Name',      'required' => true],
        ['key' => 'account_number', 'type' => 'text',     'label' => 'Account Number', 'required' => true],
        ['key' => 'account_name',   'type' => 'text',     'label' => 'Account Name',   'required' => true],
        ['key' => 'mbs_token',      'type' => 'password', 'label' => 'MBS Token',      'required' => true],
        ['key' => 'mbs_pin',        'type' => 'password', 'label' => 'MBS PIN',        'required' => true],
    ],
    'bank_statement_upload' => [
        ['key' => 'bank_name',      'type' => 'text', 'label' => 'Bank Name',      'required' => true],
        ['key' => 'bank_statement', 'type' => 'file', 'label' => 'Bank Statement', 'required' => true],
    ],
];

$guarantorFields = [
    ['key' => 'first_name',    'type' => 'text',   'label' => 'First Name',    'required' => true],
    ['key' => 'last_name',     'type' => 'text',   'label' => 'Last Name',     'required' => true],
    ['key' => 'relationship',  'type' => 'select', 'label' => 'Relationship',  'required' => true,
        'options' => ['Mother', 'Father', 'Sibling', 'Spouse', 'Friend', 'Colleague']],
    ['key' => 'email',         'type' => 'text',   'label' => 'Email',         'required' => true],
    ['key' => 'phone',         'type' => 'text',   'label' => 'Phone Number',  'required' => true],
];

$personalDetails = [
    ['key' => 'marital_status',      'type' => 'select', 'label' => 'Marital Status',      'required' => true,
        'options' => ['Single', 'Married', 'Separated', 'Widow/Widower']],
    ['key' => 'address',             'type' => 'text',   'label' => 'Residential Address', 'required' => true],
    ['key' => 'address_duration',    'type' => 'date',   'label' => 'When did you start to live in this address', 'required' => true],
    ['key' => 'dependants',          'type' => 'number', 'label' => 'Number of Dependants', 'required' => true],
    ['key' => 'educational_status',  'type' => 'select', 'label' => 'Educational Status',  'required' => true,
        'options' => ['Ph.D', 'Masters', 'Degree', 'School leaving Certificate']],
];

$guaranteesCorporate = [
    ['key' => 'company_name',           'type' => 'text',  'label' => 'Company Name',           'required' => true],
    ['key' => 'rcnumber',               'type' => 'text',  'label' => 'RC Number',              'required' => true],
    ['key' => 'tax',                    'type' => 'text',  'label' => 'Tax Identification',     'required' => true],
    ['key' => 'business_address',       'type' => 'text',  'label' => 'Business Address',       'required' => true],
    ['key' => 'director_name',          'type' => 'text',  'label' => 'Director Name',          'required' => true],
    ['key' => 'director_email',         'type' => 'email', 'label' => 'Director Email',         'required' => true],
    ['key' => 'signed_gurantee_letter', 'type' => 'file',  'label' => 'Signed Guarantee Letter','required' => true],
];

$guaranteesPersonal = [
    ['key' => 'full_name',              'type' => 'text',   'label' => 'Full Name',              'required' => true],
    ['key' => 'email',                  'type' => 'email',  'label' => 'Email',                  'required' => true],
    ['key' => 'phone',                  'type' => 'text',   'label' => 'Phone',                  'required' => true],
    ['key' => 'role',                   'type' => 'text',   'label' => 'Role',                   'required' => true],
    ['key' => 'valid_id_type',          'type' => 'select', 'label' => 'Valid ID Type',          'required' => true,
        'options' => ['NIN', 'Passport', "Driver's License", "Voter's Card"]],
    ['key' => 'valid_id_value',         'type' => 'text',   'label' => 'Valid ID Number',        'required' => true],
    ['key' => 'signed_gurantee_letter', 'type' => 'file',   'label' => 'Signed Guarantee Letter','required' => true],
];

return [
    [
        'loan_type' => 'working_capital',
        'name'      => 'Working Capital',
        'category'  => 'Business',
        'type'      => 'SME',
        'status'    => 'active',
        'schema'    => [
            'loan_details' => [
                ['key' => 'loan_amount', 'type' => 'text',   'label' => 'Loan Amount',  'required' => true],
                ['key' => 'tenor',       'type' => 'slider', 'label' => 'Duration',     'required' => true, 'options' => $tenorMonths],
                ['key' => 'purpose',     'type' => 'text',   'label' => 'Loan Purpose', 'required' => true],
            ],
            'financial_info'      => $financialInfo,
            'guarantee_corporate' => $guaranteesCorporate,
            'guarantees_personal' => $guaranteesPersonal,
            'board_resolution_letter' => [
                ['key' => 'board_resolution_upload', 'type' => 'file', 'label' => 'Board Resolution Letter', 'required' => true],
            ],
        ],
    ],

    [
        'loan_type' => 'invoice_discounting',
        'name'      => 'Invoice Discounting',
        'category'  => 'Business',
        'type'      => 'SME',
        'status'    => 'active',
        'schema'    => [
            'loan_details' => [
                ['key' => 'loan_amount', 'type' => 'text',   'label' => 'Loan Amount',  'required' => true],
                ['key' => 'tenor',       'type' => 'slider', 'label' => 'Duration',     'required' => true, 'options' => $tenorMonths],
                ['key' => 'purpose',     'type' => 'text',   'label' => 'Loan Purpose', 'required' => true],
            ],
            'financial_info' => $financialInfo,
            'contract_details' => [
                ['key' => 'counterparty',   'type' => 'text',   'label' => 'Counterparty',   'required' => true],
                ['key' => 'buyer_name',     'type' => 'text',   'label' => 'Buyer Name',     'required' => true],
                ['key' => 'invoice_number', 'type' => 'text',   'label' => 'Invoice Number', 'required' => true],
                ['key' => 'invoice_upload', 'type' => 'file',   'label' => 'Upload Invoice', 'required' => true],
                ['key' => 'invoice_value',  'type' => 'number', 'label' => 'Invoice Value',  'required' => true],
                ['key' => 'invoice_date',   'type' => 'date',   'label' => 'Invoice Date',   'required' => true],
                ['key' => 'due_date',       'type' => 'date',   'label' => 'Due Date',       'required' => true],
            ],
            'guarantee_corporate'  => $guaranteesCorporate,
            'domiciliation_letter' => [
                ['key' => 'domiciliation_letter_upload', 'type' => 'file', 'label' => 'Domiciliation Letter Upload', 'required' => true],
            ],
        ],
    ],

    [
        'loan_type' => 'contract_financing',
        'name'      => 'Contract Finance',
        'category'  => 'Business',
        'type'      => 'SME',
        'status'    => 'active',
        'schema'    => [
            'loan_details' => [
                ['key' => 'loan_amount', 'type' => 'text',   'label' => 'Loan Amount',  'required' => true],
                ['key' => 'tenor',       'type' => 'slider', 'label' => 'Duration',     'required' => true, 'options' => $tenorMonths],
                ['key' => 'purpose',     'type' => 'text',   'label' => 'Loan Purpose', 'required' => true],
            ],
            'contract_details' => [
                ['key' => 'counterparty',        'type' => 'text',   'label' => 'Counterparty',      'required' => true],
                ['key' => 'contract_type',       'type' => 'text',   'label' => 'Contract Type',     'required' => true],
                ['key' => 'contract_agreement',  'type' => 'file',   'label' => 'Contract Agreement','required' => true],
                ['key' => 'contract_value',      'type' => 'number', 'label' => 'Contract Value',    'required' => true],
                ['key' => 'contract_period',     'type' => 'text',   'label' => 'Contract Period',   'required' => true],
                ['key' => 'board_resolution',    'type' => 'file',   'label' => 'Board Resolution',  'required' => true],
            ],
            'financial_info'       => $financialInfo,
            'guarantee_corporate'  => $guaranteesCorporate,
            'guarantees_personal'  => $guaranteesPersonal,
            'collateral' => [
                ['key' => 'collateral_type',        'type' => 'select', 'label' => 'Collateral Type',        'required' => true,
                    'options' => ['Vehicle (Minimum year model 2008)', 'Real Estate (C of O, Lagos Only)', 'Cash Deposit (Rex Bank / RexCredit Only)', 'Settlement Account']],
                ['key' => 'collateral_description', 'type' => 'text',   'label' => 'Collateral Description', 'required' => true],
                ['key' => 'proof_of_ownership',     'type' => 'file',   'label' => 'Proof of Ownership',     'required' => true],
            ],
        ],
    ],
];

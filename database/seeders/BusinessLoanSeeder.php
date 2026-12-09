<?php

namespace Database\Seeders;

use App\Models\Borrower;
use App\Models\CollateralType;
use App\Models\Guarantor;
use App\Models\GuarantorFile;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanCollateral;
use App\Models\LoanCollateralLoan;
use App\Models\LoanFee;
use App\Models\LoanFeesValue;
use App\Models\LoanFile;
use App\Models\LoanProduct;
use App\Models\LoanStatusHistory;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BusinessLoanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get or create a Business Loan product
        $loanProduct = LoanProduct::withoutGlobalScopes()->firstOrCreate(
            ['loan_product_name' => 'Business Loan', 'company_id' => 7],
            [
                'branch_id' => 1,
                'interest_method' => 'flat_rate',
                'interest_type' => 'percentage',
                'loan_interest_period' => 'Month',
                'minimum_loan_interest' => 5.00,
                'default_loan_interest' => 5.00,
                'maximum_loan_interest' => 10.00,
                'loan_duration_period' => 'Months',
                'minimum_loan_duration' => 3,
                'default_loan_duration' => 12,
                'maximum_loan_duration' => 24,
                'minimum_principal_amount' => 50000.00,
                'default_principal_amount' => 500000.00,
                'maximum_principal_amount' => 5000000.00,
                'repayment_cycle' => 3,
                'default_number_of_repayments' => 12,
                'max_no_of_repayments' => 24,
                'decimal_places' => 'round_off_to_two_decimal',
                'repayment_order' => 'Interest,Principal,Fees,Penalty',
                'disbursed_by' => 'wire transfer',
            ]
        );

        // Get the first borrower for company 7
        $borrower = Borrower::withoutGlobalScopes()->where('company_id', 7)->first();

        if (!$borrower) {
            $this->command->error('No borrower found for company_id 7. Please create a borrower first.');
            return;
        }

        $releaseDate = Carbon::now();
        $maturityDate = $releaseDate->copy()->addMonths(12);
        $loanAmount = 500000.00;
        $interestRate = 5.00;
        $numberOfRepayments = 12;
        $interestAmount = $loanAmount * ($interestRate / 100) * $numberOfRepayments;

        // Create a loan application first
        $application = LoanApplication::withoutGlobalScopes()->create([
            // Personal Details
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'middle_name' => $borrower->middle_name ?? 'Chibueze',
            'dob' => $borrower->dob ?? '1988-03-15',
            'phone' => $borrower->phone ?? '08000000000',
            'other_phone' => '08099887766',
            'email' => $borrower->email ?? 'business@example.com',
            'gender' => $borrower->gender ?? 'Male',
            'address' => $borrower->address ?? '25 Broad Street, Lagos Island',
            'state' => $borrower->state ?? 'Lagos',

            // Identity / KYC
            'bvn' => $borrower->bvn ?? '22345678901',
            'nin' => $borrower->nin ?? '12345678901',

            // Employment Details
            'employment_type' => 'self_employed',
            'employer' => 'Self - Okonkwo Global Ventures Ltd',
            'ippis' => null,
            'employment_date' => '2015-06-01',
            'grade_level' => null,
            'net_pay' => 850000.00,
            'command' => null,

            // Loan Details
            'loan_amount' => $loanAmount,
            'tenor' => 12,
            'purpose' => 'Working capital for contract execution and business expansion',
            'loan_product' => $loanProduct->id,
            'loan_type' => 'contract_financing',
            'customer_status' => 'No',
            'status' => 'approved',
            'approved_amount' => $loanAmount,
            'approved_tenor' => 12,
            'date_approved' => $releaseDate->toDateString(),
            'first_repayment_date' => $releaseDate->copy()->addMonth()->toDateString(),

            // Banking Details
            'bank_name' => 'Guaranty Trust Bank Plc',
            'account_name' => $borrower->first_name . ' ' . $borrower->last_name,
            'account_number' => '0123456789',

            // Next of Kin
            'next_of_kin_name' => 'Ngozi Okonkwo',
            'next_of_kin_phone' => '08055443322',
            'next_of_kin_relationship' => 'Spouse',

            // Documents (file paths)
            'photo' => 'documents/passport_photo.jpg',
            'id_card' => 'documents/id_card.pdf',
            'payslip' => 'documents/payslip.pdf',
            'bank_statement' => 'documents/bank_statement.pdf',
            'agreement' => 'documents/loan_agreement.pdf',
            'loan_form' => 'documents/customer_loan_form.pdf',

            // Officer Details
            'officer_name' => 'Emeka Adeyemi',
            'officer_email' => 'emeka.adeyemi@rexmfbank.com',
            'account_officer_code' => 'AOC-0045',
            'in_charge' => 'Emeka Adeyemi',
            'in_charge_time' => $releaseDate->toDateTimeString(),

            // Relationships
            'borrower_id' => $borrower->id,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,

            // Business Details (JSON data field - displayed in business loan view)
            'data' => [
                'business_information' => [
                    'business_name' => 'Okonkwo Global Ventures Ltd',
                    'rc_number' => 'RC-1234567',
                    'date_of_incorporation' => '2015-06-01',
                    'nature_of_business' => 'General Contracting & Supply',
                    'industry' => 'Construction & Engineering',
                    'business_address' => '25 Broad Street, Lagos Island, Lagos',
                    'business_phone' => '08000000000',
                    'business_email' => 'info@okonkwoglobal.com',
                    'website' => 'https://okonkwoglobal.com',
                    'tax_id' => 'TIN-98765432',
                    'years_in_business' => '9 years',
                    'number_of_employees' => '35',
                ],
                'contract_details' => [
                    'contract_title' => 'Supply of Office Equipment to Federal Ministry of Works',
                    'contract_value' => '5,000,000.00',
                    'contract_duration' => '6 months',
                    'awarding_body' => 'Federal Ministry of Works',
                    'contract_start_date' => $releaseDate->toDateString(),
                    'contract_end_date' => $releaseDate->copy()->addMonths(6)->toDateString(),
                    'lpo_number' => 'LPO-2026-00458',
                    'contract_document' => 'documents/contract_document.pdf',
                    'lpo_document' => 'documents/lpo_document.pdf',
                ],
                'financial_information' => [
                    'annual_revenue' => '12,500,000.00',
                    'monthly_turnover' => '1,200,000.00',
                    'net_monthly_income' => '850,000.00',
                    'existing_loan_obligations' => 'None',
                    'bank_name' => 'Guaranty Trust Bank Plc',
                    'account_number' => '0123456789',
                    'account_name' => ($borrower->first_name ?? 'John') . ' ' . ($borrower->last_name ?? 'Doe'),
                    'bank_statement' => 'documents/bank_statement.pdf',
                    'audited_financial_statement' => 'documents/audited_financials.pdf',
                ],
                'directors_and_shareholders' => [
                    'director_1_name' => ($borrower->first_name ?? 'John') . ' ' . ($borrower->last_name ?? 'Doe'),
                    'director_1_bvn' => $borrower->bvn ?? '22345678901',
                    'director_1_nin' => $borrower->nin ?? '12345678901',
                    'director_1_phone' => $borrower->phone ?? '08000000000',
                    'director_1_shareholding' => '70%',
                    'director_2_name' => 'Chukwuma Okonkwo',
                    'director_2_bvn' => '33456789012',
                    'director_2_nin' => '23456789012',
                    'director_2_phone' => '08011223344',
                    'director_2_shareholding' => '30%',
                ],
                'collateral_and_security' => [
                    'collateral_type' => 'Vehicle',
                    'collateral_description' => 'Toyota Hilux 2022 - White',
                    'collateral_value' => '3,500,000.00',
                    'collateral_address' => '15 Business Avenue, Lagos',
                    'vehicle_registration' => 'LAG-456-BL',
                    'insurance_policy' => 'documents/vehicle_insurance.pdf',
                ],
                'uploaded_documents' => [
                    'passport_photograph' => 'documents/passport_photo.jpg',
                    'valid_id_card' => 'documents/id_card.pdf',
                    'utility_bill' => 'documents/utility_bill.pdf',
                    'nin_slip' => 'documents/nin_slip.pdf',
                    'cac_certificate' => 'documents/cac_certificate.pdf',
                    'memorandum_of_association' => 'documents/memart.pdf',
                    'board_resolution' => 'documents/board_resolution.pdf',
                    'bank_statement_6_months' => 'documents/bank_statement.pdf',
                    'tax_clearance_certificate' => 'documents/tax_clearance.pdf',
                    'contract_award_letter' => 'documents/contract_document.pdf',
                    'lpo_document' => 'documents/lpo_document.pdf',
                    'business_plan' => 'documents/business_plan.pdf',
                    'audited_financial_statement' => 'documents/audited_financials.pdf',
                ],
            ],
        ]);

        $loanAccountNumber = 'BL-' . time();

        $loan = Loan::withoutGlobalScopes()->create([
            'loan_account_number' => $loanAccountNumber,
            'application_id' => $application->id,
            'borrower_id' => $borrower->id,
            'borrower_name' => $borrower->first_name . ' ' . $borrower->last_name,
            'loan_product_id' => $loanProduct->id,
            'loan_title' => 'Contract Financing',
            'loan_amount' => $loanAmount,
            'loan_release_date' => $releaseDate->toDateString(),
            'maturity_date' => $maturityDate->toDateString(),
            'interest_method' => 'flat_rate',
            'interest_type' => 'percentage',
            'loan_interest_rate' => $interestRate,
            'loan_duration' => 12,
            'number_of_repayments' => $numberOfRepayments,
            'repayment_cycle' => 3,
            'interest_amount' => $interestAmount,
            'total_outstanding_amount' => $loanAmount + $interestAmount,
            'principal_balance' => $loanAmount,
            'total_outstanding_principal' => $loanAmount,
            'loan_account_balance' => $loanAmount + $interestAmount,
            'paid_principal' => 0,
            'paid_interest' => 0,
            'accrued_interest' => 0,
            'penalty_amount' => 0,
            'fees_amount' => 0,
            'loan_status' => 1,
            'loan_status_name' => 'open',
            'decimal_places' => 'round_off_to_two_decimal',
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
            'disbursed_by' => 'wire transfer',
            'last_payment_amount' => 0,
            'description' => 'Business loan for working capital',
        ]);

        // --- Repayment Schedule (12 monthly installments) ---
        $monthlyPrincipal = round($loanAmount / $numberOfRepayments, 2);
        $monthlyInterest = round($interestAmount / $numberOfRepayments, 2);
        $monthlyDue = $monthlyPrincipal + $monthlyInterest;
        $remainingPrincipal = $loanAmount;

        for ($i = 1; $i <= $numberOfRepayments; $i++) {
            $repaymentDate = $releaseDate->copy()->addMonths($i);
            $remainingPrincipal = round($remainingPrincipal - $monthlyPrincipal, 2);

            Schedule::withoutGlobalScopes()->create([
                'company_id' => $borrower->company_id,
                'branch_id' => $borrower->branch_id,
                'loan_id' => $loan->id,
                'interest_repayment' => $monthlyInterest,
                'repayment_date' => $repaymentDate->toDateString(),
                'due_amount' => $monthlyDue,
                'amount_paid' => 0,
                'principal_balance' => max($remainingPrincipal, 0),
                'loan_amount' => $monthlyPrincipal,
                'status' => 'pending',
                'paid_principal' => 0,
                'paid_interest' => 0,
            ]);
        }

        // --- Loan Documents ---
        $documents = [
            'business_registration' => 'documents/business_registration.pdf',
            'tax_returns' => 'documents/tax_returns.pdf',
            'bank_statement' => 'documents/bank_statement.pdf',
            'business_plan' => 'documents/business_plan.pdf',
            'identity_document' => 'documents/id_card.pdf',
        ];

        foreach ($documents as $fieldKey => $filePath) {
            LoanFile::create([
                'loan_id' => $loan->id,
                'company_id' => $borrower->company_id,
                'branch_id' => $borrower->branch_id,
                'field_key' => $fieldKey,
                'file' => $filePath,
            ]);
        }

        // --- Collateral ---
        $collateralType = CollateralType::withoutGlobalScopes()
            ->where('company_id', $borrower->company_id)
            ->first();

        $collateral = LoanCollateral::withoutGlobalScopes()->create([
            'collateral_type_id' => $collateralType->id ?? 1,
            'collateral_product_name' => 'Toyota Hilux 2022',
            'collateral_add_date' => $releaseDate->toDateString(),
            'collateral_present_value' => 3500000.00,
            'collateral_status' => 1,
            'collateral_status_date' => $releaseDate->toDateString(),
            'collateral_loan_id' => $loan->id,
            'collateral_serial_number' => 'VIN-' . strtoupper(substr(md5(time()), 0, 10)),
            'collateral_model_name' => 'Hilux',
            'collateral_model_number' => '2022',
            'collateral_colour' => 'White',
            'collateral_date_of_man' => '2022-01-01',
            'collateral_condition' => 1,
            'collateral_address' => '15 Business Avenue, Lagos',
            'collateral_description' => 'Company vehicle used as collateral for business loan',
            'collateral_registration_number' => 'LAG-' . rand(100, 999) . '-BL',
            'collateral_mileage' => '45000',
            'collateral_engine_number' => 'ENG-' . strtoupper(substr(md5(time() . 'eng'), 0, 8)),
        ]);

        LoanCollateralLoan::create([
            'loan_id' => $loan->id,
            'collateral_id' => $collateral->id,
        ]);

        // --- Guarantor ---
        $guarantor = Guarantor::withoutGlobalScopes()->create([
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
            'country' => 'Nigeria',
            'first_name' => 'Adebayo',
            'last_name' => 'Ogundimu',
            'business_name' => 'Ogundimu Enterprises',
            'unique_number' => 'GRT-' . time(),
            'gender' => 'Male',
            'title' => 'Mr',
            'mobile' => '08012345678',
            'email' => 'adebayo.ogundimu@example.com',
            'dob' => '1985-06-15',
            'address' => '22 Marina Road, Lagos Island',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'zipcode' => '100001',
            'landline' => '01-2345678',
            'working_status' => 'employed',
            'photo' => 'photos/guarantor_photo.jpg',
            'description' => 'Business associate and guarantor for business loan',
            'loan_office_access' => false,
        ]);

        GuarantorFile::create([
            'guarantor_id' => $guarantor->id,
            'filename' => 'guarantor_id_card.pdf',
            'url' => 'documents/guarantors/id_card.pdf',
            'description' => 'Guarantor identification document',
        ]);

        GuarantorFile::create([
            'guarantor_id' => $guarantor->id,
            'filename' => 'guarantor_utility_bill.pdf',
            'url' => 'documents/guarantors/utility_bill.pdf',
            'description' => 'Guarantor proof of address',
        ]);

        // --- Loan Status History ---
        LoanStatusHistory::withoutGlobalScopes()->create([
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
            'loan_id' => $loan->id,
            'history' => 'open',
        ]);

        // --- Loan Fees ---
        $loanFee = LoanFee::withoutGlobalScopes()
            ->where('company_id', $borrower->company_id)
            ->first();

        if ($loanFee) {
            $feeValue = $loanFee->fee_calculation_type === 'percentage'
                ? round($loanAmount * 0.01, 2)
                : 5000.00;

            LoanFeesValue::create([
                'loan_id' => $loan->id,
                'loan_fees_id' => $loanFee->id,
                'value' => $feeValue,
                'loan_product_id' => $loanProduct->id,
            ]);
        }

        $this->command->info("Business Loan created successfully!");
        $this->command->info("Loan ID: {$loan->id}");
        $this->command->info("Application ID: {$application->id}");
        $this->command->info("Borrower: {$borrower->first_name} {$borrower->last_name} (ID: {$borrower->id})");
        $this->command->info("Amount: " . number_format($loanAmount, 2));
        $this->command->info("Product: {$loanProduct->loan_product_name} (ID: {$loanProduct->id})");
        $this->command->info("Schedules: {$numberOfRepayments} monthly installments created");
        $this->command->info("Documents: " . count($documents) . " files attached");
        $this->command->info("Collateral: {$collateral->collateral_product_name}");
        $this->command->info("Guarantor: {$guarantor->first_name} {$guarantor->last_name}");
    }
}

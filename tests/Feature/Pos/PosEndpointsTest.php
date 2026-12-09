<?php

namespace Tests\Feature\Pos;

use App\Jobs\ProcessPosConfirmPurchasePostingJob;
use App\Services\ChargeService;
use Tests\Concerns\RefreshesTestDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PosEndpointsTest extends TestCase
{
    // use RefreshDatabase;

    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->headers = [
            'x-client-id' => 'client-id-1',
            'x-client-secret' => 'client-secret-1',
            'x-source-code' => 'APPBAWEB',
        ];

        if (!DB::table('companies')->where('id', 1)->exists()) {
            DB::table('companies')->insert([
                'id' => 1,
                'company_name' => 'Test Co',
                'user_id' => 1,
                'accounting_type' => 'accrual',
                'is_business_open' => true,
                'country' => 'NG',
                'timezone' => 'Africa/Lagos',
                'currency' => 'NGN',
                'currency_in_words' => 'Naira',
                'date_format' => 'Y-m-d',
                'decimal_separator' => '.',
                'thousand_separator' => ',',
                'show_result_per_page' => 10,
                'monthly_repayment_cycle' => '30',
                'yearly_loans_repayment_cycle' => '365',
                'days_in_month_interest_calculation' => '30',
                'days_in_year_interest_calculation' => '365',
                'business_reg_number' => 'APPBAWEB',
                'address' => '123 Street',
                'city' => 'Lagos',
                'state' => 'Lagos',
                'zipcode' => '100001',
                'company_logo' => 'logo.png',
                'public_key' => 'client-id-1',
                'secret_key' => 'client-secret-1',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $borrowerId = DB::table('borrowers')->where('unique_number', 'BORR-001')->value('id');
        if (!$borrowerId) {
            $borrowerId = DB::table('borrowers')->insertGetId([
                'first_name' => 'Alex',
                'middle_name' => null,
                'last_name' => 'Merchant',
                'business_name' => 'Alex Store',
                'unique_number' => 'BORR-001',
                'gender' => 'M',
                'title' => 'Mr',
                'phone' => '08000000000',
                'email' => 'alex@example.com',
                'dob' => '1990-01-01',
                'address' => '123 Street',
                'city' => 'Lagos',
                'state' => 'Lagos',
                'zipcode' => '100001',
                'working_status' => 'Self-employed',
                'credit_score' => 'A',
                'photo' => 'photo.jpg',
                'description' => 'POS merchant',
                'loan_officer_id' => '1',
                'company_id' => 1,
                'branch_id' => 1,
                'pin' => Hash::make('1234'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $savingsId = DB::table('savings')->where('account_number', '1100000001')->value('id');
        if (!$savingsId) {
            $savingsId = DB::table('savings')->insertGetId([
                'borrower_id' => $borrowerId,
                'staff_id' => null,
                'savings_product_id' => 1,
                'deposits' => 0,
                'transfer_in' => 0,
                'withdrawal' => 0,
                'fees' => 0,
                'interest' => 0,
                'dividends' => 0,
                'transfer_out' => 0,
                'commissions' => 0,
                'available_balance' => 5000,
                'ledger_balance' => 5000,
                'account_number' => '1100000001',
                'minimum_balance_for_interest' => 0,
                'interest_rate_per_annum' => 0,
                'minimum_balance_for_withdrawal' => 0,
                'interest_posting_frequency' => 'monthly',
                'status' => 'active',
                'savings_description' => 'POS savings',
                'company_id' => 1,
                'branch_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!DB::table('savings_products')->where('id', 1)->exists()) {
            DB::table('savings_products')->insert([
                'id' => 1,
                'product_name' => 'POS Savings',
                'allow_duplicate_transactions' => true,
                'interest_rate_per_annum' => 0,
                'interest_method' => 'flat',
                'interest_posting_frequency' => 'monthly',
                'when_should_interest_be_added' => 'end_of_month',
                'minimum_balance_for_interest_rate' => 0,
                'allow_savings_overdrawn' => false,
                'minimum_balance_for_withdrawal' => 0,
                'branch_ids' => json_encode([1]),
                'company_id' => 1,
                'branch_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $controlGlId = DB::table('chart_of_accounts')->where('code', '1000')->value('id');
        if (!$controlGlId) {
            $controlGlId = DB::table('chart_of_accounts')->insertGetId([
                'code' => '1000',
                'name' => 'Savings Control',
                'type' => 'asset',
                'group' => 'savings',
                'cash_flow_type' => 'operating',
                'branch_ids' => json_encode([1]),
                'status' => 'active',
                'bring_forward' => null,
                'debit_balance' => 0,
                'credit_balance' => 0,
                'company_id' => 1,
                'branch_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $bankGlId = DB::table('chart_of_accounts')->where('code', '2000')->value('id');
        if (!$bankGlId) {
            $bankGlId = DB::table('chart_of_accounts')->insertGetId([
                'code' => '2000',
                'name' => 'POS Bank GL',
                'type' => 'asset',
                'group' => 'bank',
                'cash_flow_type' => 'operating',
                'branch_ids' => json_encode([1]),
                'status' => 'active',
                'bring_forward' => null,
                'debit_balance' => 0,
                'credit_balance' => 0,
                'company_id' => 1,
                'branch_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $feesGlId = DB::table('chart_of_accounts')->where('code', '3000')->value('id');
        if (!$feesGlId) {
            $feesGlId = DB::table('chart_of_accounts')->insertGetId([
                'code' => '3000',
                'name' => 'Fees GL',
                'type' => 'income',
                'group' => 'fees',
                'cash_flow_type' => 'operating',
                'branch_ids' => json_encode([1]),
                'status' => 'active',
                'bring_forward' => null,
                'debit_balance' => 0,
                'credit_balance' => 0,
                'company_id' => 1,
                'branch_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!DB::table('account_gl_mappings')->where('product_type', 'savings')->where('product_id', 1)->exists()) {
            DB::table('account_gl_mappings')->insert([
                'product_type' => 'savings',
                'product_id' => 1,
                'control_gl' => $controlGlId,
                'bank_gl' => $bankGlId,
                'fees_gl' => $feesGlId,
                'company_id' => 1,
                'branch_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('account_gl_mappings')
                ->where('product_type', 'savings')
                ->where('product_id', 1)
                ->update([
                    'fees_gl' => $feesGlId,
                    'updated_at' => now(),
                ]);
        }

        if (!DB::table('terminals')->where('serial_no', 'SERIAL-1')->exists()) {
            DB::table('terminals')->insert([
                'terminal_app_version' => '1.0.0',
                'base_app_version' => '1.0.0',
                'terminal_model' => 'Model X',
                'serial_no' => 'SERIAL-1',
                'borrower_id' => $borrowerId,
                'terminal_id' => 'TERM-1',
                'business_id' => 1,
                'status' => 'active',
                'geo_location' => '0,0',
                'state' => 'Lagos',
                'city' => 'Lagos',
                'savings_id' => $savingsId,
                'savings_account_number' => '1100000001',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!DB::table('terminals')->where('serial_no', 'SERIAL-2')->exists()) {
            DB::table('terminals')->insert([
                'terminal_app_version' => '1.0.0',
                'base_app_version' => '1.0.0',
                'terminal_model' => 'Model Y',
                'serial_no' => 'SERIAL-2',
                'borrower_id' => $borrowerId,
                'terminal_id' => 'TERM-2',
                'business_id' => 1,
                'status' => 'active',
                'geo_location' => '0,0',
                'state' => 'Lagos',
                'city' => 'Lagos',
                'savings_id' => $savingsId,
                'savings_account_number' => '1100000001',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function test_charge_service_posts_debit_and_is_idempotent(): void
    {
        $savingsId = (int) DB::table('savings')->where('account_number', '1100000001')->value('id');
        $service = app(ChargeService::class);
        $before = (float) DB::table('savings')->where('id', $savingsId)->value('available_balance');

        $first = $service->applyCharge([
            'company_id' => 1,
            'savings_id' => $savingsId,
            'amount' => 25.5,
            'charge_code' => 'processing_fee',
            'reference' => 'TEST-CHARGE-1',
            'metadata' => ['scope' => 'test'],
            'trigger_transaction_id' => 123,
            'trigger_type' => 'credit',
        ]);

        $second = $service->applyCharge([
            'company_id' => 1,
            'savings_id' => $savingsId,
            'amount' => 25.5,
            'charge_code' => 'processing_fee',
            'reference' => 'TEST-CHARGE-1',
            'metadata' => ['scope' => 'test'],
            'trigger_transaction_id' => 123,
            'trigger_type' => 'credit',
        ]);

        $chargeRef = 'CHG-PROCESSING_FEE-TEST-CHARGE-1';
        $rows = DB::table('savings_transactions')
            ->where('savings_id', $savingsId)
            ->where('reference', $chargeRef)
            ->where('transaction_type', 'debit')
            ->get();

        $after = (float) DB::table('savings')->where('id', $savingsId)->value('available_balance');

        $this->assertSame(1, $rows->count());
        $this->assertSame((int) $first['charge_transaction_id'], (int) $second['charge_transaction_id']);
        $this->assertTrue((bool) $second['idempotent']);
        $this->assertEquals(round($before - 25.5, 2), round($after, 2));
    }

    public function test_charge_service_rejects_invalid_input(): void
    {
        $service = app(ChargeService::class);

        $this->expectException(\InvalidArgumentException::class);
        $service->applyCharge([
            'company_id' => 1,
            'savings_id' => 1,
            'amount' => 0,
            'charge_code' => 'commission',
            'reference' => 'TEST-INVALID-1',
        ]);
    }

    public function test_charge_service_fails_when_savings_missing(): void
    {
        $service = app(ChargeService::class);
        $this->expectException(\RuntimeException::class);
        $service->applyCharge([
            'company_id' => 1,
            'savings_id' => 99999999,
            'amount' => 5,
            'charge_code' => 'commission',
            'reference' => 'TEST-MISSING-SAVINGS',
        ]);
    }

    private function bearer(string $token): array
    {
        return [
            'Authorization' => 'Bearer ' . $token,
        ];
    }
}

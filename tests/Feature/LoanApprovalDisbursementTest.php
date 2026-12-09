<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Savings;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Loans approved from a loan application were saved with the loan product's status
 * (an id loan_status doesn't have, e.g. 8) and disbursed with the customer's savings
 * id passed as the GL — see UserController::credit_loan_applications. The Transaction
 * Monitor then showed that raw id as the disbursement's status.
 */
class LoanApprovalDisbursementTest extends TestCase
{
    use DatabaseTransactions;

    private int $companyId;

    private int $borrowerId;

    private int $loanProductId;

    private int $loanControlGl;

    private int $savingsControlGl;

    protected function setUp(): void
    {
        parent::setUp();

        $db = DB::connection()->getDatabaseName();
        if (! preg_match('/_(test|phpunit)$/', $db)) {
            $this->markTestSkipped("Refusing to run against non-test database '{$db}'.");
        }

        config(['auth.two_fa_enabled' => false]);

        $this->companyId = DB::table('companies')->insertGetId([
            'company_name' => 'Loan Status Test Co', 'country' => 'NG', 'timezone' => 'Africa/Lagos',
            'currency' => 'NGN', 'date_format' => 'Y-m-d', 'decimal_separator' => '.',
            'business_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->borrowerId = DB::table('borrowers')->insertGetId([
            'first_name' => 'Adedeji', 'last_name' => 'Joan', 'unique_number' => 'T'.Str::random(10),
            'company_id' => $this->companyId, 'branch_id' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->loanControlGl = $this->coa('Loan Portfolio', 'asset');
        $this->savingsControlGl = $this->coa('Savings Control', 'liability');
        $this->loanProductId = 800000 + random_int(1, 99999);
        DB::table('account_gl_mappings')->insert([
            ['product_type' => 'loan', 'product_id' => $this->loanProductId, 'company_id' => $this->companyId, 'control_gl' => $this->loanControlGl, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function test_monitor_shows_a_disbursed_loan_as_successful_not_its_status_id(): void
    {
        $disbursed = $this->loan('8', 'Open');
        $processing = $this->loan('20', 'Processing');

        $this->actingAs($this->staff(['transaction_monitor_view_all']));
        $html = $this->get(route('admin.transaction_monitor.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/'.preg_quote($disbursed, '/').'.*?successful/s', $html);
        $this->assertMatchesRegularExpression('/'.preg_quote($processing, '/').'.*?processing/s', $html);
    }

    public function test_command_sets_open_on_loans_with_an_invalid_status_id_only(): void
    {
        $invalid = $this->loan('8', 'Open');
        $migrated = $this->loan('open', 'Open');
        $current = $this->loan('26', 'Current');

        $this->artisan('loans:fix-approved-loan-statuses')->assertSuccessful();
        $this->assertSame('8', $this->loanStatus($invalid), 'dry run changes nothing');

        $this->artisan('loans:fix-approved-loan-statuses', ['--commit' => true])->assertSuccessful();

        $this->assertSame((string) (DB::table('loan_status')->where('name', 'Open')->value('id') ?: 21), $this->loanStatus($invalid));
        $this->assertSame('open', $this->loanStatus($migrated));
        $this->assertSame('26', $this->loanStatus($current));
    }

    public function test_disbursement_without_a_cash_gl_debits_the_loan_control_gl(): void
    {
        $savingsProductId = 700000 + random_int(1, 99999);
        DB::table('account_gl_mappings')->insert([
            'product_type' => 'savings', 'product_id' => $savingsProductId, 'company_id' => $this->companyId,
            'control_gl' => $this->savingsControlGl, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $savingsId = DB::table('savings')->insertGetId([
            'borrower_id' => $this->borrowerId, 'savings_product_id' => $savingsProductId, 'company_id' => $this->companyId, 'branch_id' => 1,
            'account_number' => (string) random_int(1000000000, 9999999999), 'available_balance' => 0, 'ledger_balance' => 0,
            'overdraft_balance' => 0, 'overdraft_fees' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $loanRef = $this->loan('21', 'Open');
        $loan = Loan::withoutGlobalScopes()->where('loan_account_number', $loanRef)->firstOrFail();
        $user = $this->staff([]);

        // What the approval passes now: no dea_cash_bank_account.
        $disburse = new \ReflectionMethod(LoanService::class, 'disburseAndPost');
        $disburse->setAccessible(true);
        $disburse->invoke(app(LoanService::class), $loan, Savings::withoutGlobalScopes()->find($savingsId), [], $user);

        $debit = DB::table('journals')->where('batch_ref', 'like', "LOAN{$loan->id}-%")->where('debit_amount', '>', 0)->first();
        $this->assertNotNull($debit);
        $this->assertSame($this->loanControlGl, (int) $debit->coa_id);
        $this->assertEqualsWithDelta(40000, (float) DB::table('savings')->where('id', $savingsId)->value('available_balance'), 0.001);
    }

    private function loan(string $status, string $statusName): string
    {
        $ref = 'LN'.random_int(10000000, 99999999);
        DB::table('loans')->insert([
            'borrower_id' => $this->borrowerId, 'company_id' => $this->companyId, 'branch_id' => 1,
            'loan_product_id' => $this->loanProductId, 'loan_account_number' => $ref, 'application_id' => random_int(100000, 999999),
            'loan_amount' => 40000, 'last_payment_amount' => 0, 'loan_status' => $status, 'loan_status_name' => $statusName,
            'disbursement_date' => now()->toDateString(), 'loan_release_date' => now()->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $ref;
    }

    private function loanStatus(string $ref): string
    {
        return (string) DB::table('loans')->where('loan_account_number', $ref)->value('loan_status');
    }

    private function coa(string $name, string $type): int
    {
        return DB::table('chart_of_accounts')->insertGetId([
            'code' => 'T'.random_int(100000, 999999), 'name' => $name, 'type' => $type,
            'group' => $type, 'cash_flow_type' => 'operating', 'company_id' => $this->companyId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function staff(array $permissions): User
    {
        $user = User::forceCreate([
            'first_name' => 'T', 'last_name' => 'U', 'password' => bcrypt('x'),
            'email' => uniqid('loan', true).'@example.com', 'company_id' => $this->companyId, 'branch_id' => 1,
        ]);
        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Loan Role '.$user->id, 'permissions' => '[]', 'company_id' => $this->companyId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('staffs')->insert([
            'user_id' => $user->id, 'company_id' => $this->companyId, 'branch_id' => 1, 'role_id' => $roleId,
            'email' => $user->email, 'first_name' => 'T', 'last_name' => 'U', 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($permissions as $value) {
            $permId = DB::table('permissions')->where('value', $value)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => 'Test', 'description' => $value, 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permId]);
        }

        return $user->fresh();
    }
}

<?php

namespace Tests\Feature\Baas;

use App\Models\BaasTransaction;
use App\Models\Loan;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\FakeBaasGateway;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Reproduces exactly what the user does in production: log in as Audit Department staff,
 * POST the real /credit-loan-applications approval route, and check whether the parent
 * BaaS account actually gets debited — not just whether LoanCashMovements works in
 * isolation (that was already covered; this checks the real HTTP route wires it up).
 */
class AuditApprovalDisbursesViaBaasTest extends TestCase
{
    use RefreshesTestDatabase;

    private const PARENT_ACCOUNT = '9601000015';

    private FakeBaasGateway $baas;
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->baas = new FakeBaasGateway();
        $this->baas->fundMaster('1000000.00');
        $this->baas->openAccount('Parent Account', '500000.00', self::PARENT_ACCOUNT);
        $this->app->instance(BaasGateway::class, $this->baas);

        config(['baas.loans_via_baas' => true, 'baas.parent_account' => self::PARENT_ACCOUNT]);

        $this->tenant = Tenant::create(roleName: 'Audit Department');
    }

    public function test_audit_department_approval_debits_the_parent_account(): void
    {
        $borrowerId = $this->tenant->borrower();
        $savingsId = $this->tenant->savings($borrowerId, 'Rex Channels', 0);
        $savingsAccount = (string) DB::table('savings')->where('id', $savingsId)->value('account_number');
        $this->baas->openAccount('Test Customer', '0.00', $savingsAccount);

        $loanProductId = $this->tenant->loanProduct();
        DB::table('loan_products')->where('id', $loanProductId)->update([
            'loan_duration_period' => 'Months',
            'repayment_cycle' => 3,
            'default_loan_interest' => 5,
            'interest_method' => 'flat_rate',
            'interest_type' => 'percentage',
            'loan_interest_period' => 'Month',
        ]);

        $appId = DB::table('loan_applications')->insertGetId([
            'first_name' => 'Test', 'last_name' => 'Customer',
            'company_id' => $this->tenant->companyId, 'branch_id' => $this->tenant->branchId,
            'borrower_id' => $borrowerId, 'savings_product_id' => $this->tenant->products['Rex Channels'],
            'savings_id' => $savingsId, 'account_number' => $savingsAccount,
            'loan_product' => $loanProductId, 'loan_type' => 'Personal Loan',
            'loan_amount' => 40000, 'tenor' => 12, 'purpose' => 'Working capital',
            'credit_approval' => 'approved', 'approved_tenor' => 12, 'approved_amount' => 40000,
            'customer_status' => 'No',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->tenant->user);

        $response = $this->post('/credit-loan-applications', [
            'approval' => 'approved',
            'borrower_id' => $appId, // yes — this field is actually the application id, see UserController::credit_loan_applications
            'feedback' => 'Approved for disbursement',
            'email' => $this->tenant->user->email,
            'approved_tenor' => 12,
            'approved_amount' => 40000,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $tx = BaasTransaction::where('type', 'loan_disbursement')->latest()->first();
        $this->assertNotNull($tx, 'No loan_disbursement BaasTransaction row was created — the controller never called disburseViaBaasOrDefer().');
        // POSTED, not just SUCCEEDED: create_loan() ran in the same request and
        // markDisbursementPosted() closed the row once the loan was booked.
        $this->assertSame(BaasTransaction::POSTED, $tx->status, (string) $tx->error_message);
        $this->assertSame($savingsAccount, $tx->account_number);
        $this->assertSame(self::PARENT_ACCOUNT, $tx->counterparty_account);

        $this->assertSame('460000.00', $this->baas->balance(self::PARENT_ACCOUNT), 'Parent account balance did not reduce.');
        $this->assertTrue(Loan::withoutGlobalScopes()->where('application_id', $appId)->exists());
    }
}

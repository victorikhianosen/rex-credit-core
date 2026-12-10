<?php

namespace Tests\Feature\Lifecycle;

use App\Models\BaasTransaction;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\Savings;
use App\Models\User;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\FakeBaasGateway;
use App\Services\VirtualAccounts\Adapters\BaasPartnerAdapter;
use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * The approval chain on a public application: Credit Manager approves, then Audit Department
 * gives final approval (under 1,000,000), which opens the customer's account at BaaS, creates
 * the loan and funds it.
 */
class ApprovalChainTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private Tenant $tenant;
    private FakeBaasGateway $baas;
    private User $creditManager;
    private User $audit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->baas = new FakeBaasGateway();
        $this->baas->fundMaster('5000000.00');
        $this->baas->openAccount('Parent Account', '500000.00', '9601000015');
        $this->app->instance(BaasGateway::class, $this->baas);
        $this->app->bind(VirtualAccountProviderInterface::class, BaasPartnerAdapter::class);
        config(['virtualaccounts.default' => 'baas', 'baas.parent_account' => '9601000015']);

        $this->tenant = Tenant::create([], null, 'Credit Manager');
        $this->creditManager = $this->tenant->user;
        $this->audit = $this->staffUser('Audit Department');
        config(['rexcredit.company_id' => $this->tenant->companyId]);

        $productId = $this->tenant->loanProduct('Personal');
        DB::table('loan_products')->where('id', $productId)->update([
            'interest_method' => 'flat_rate', 'interest_type' => 'percentage', 'default_loan_interest' => 5,
            'loan_interest_period' => 'Month', 'loan_duration_period' => 'Months', 'repayment_cycle' => 'monthly',
            'default_number_of_repayments' => 2, 'loan_status' => 21,
        ]);
    }

    private function staffUser(string $roleName): User
    {
        $now = now();
        $roleId = DB::table('roles')->insertGetId([
            'company_id' => $this->tenant->companyId, 'role_name' => $roleName, 'permissions' => 'all', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $user = new User(['first_name' => $roleName, 'last_name' => 'Staff', 'email' => Str::random(8).'@example.test', 'company_id' => $this->tenant->companyId]);
        $user->password = bcrypt('secret');
        $user->branch_id = $this->tenant->branchId;
        $user->save();
        DB::table('staffs')->insert([
            'company_id' => $this->tenant->companyId, 'branch_id' => $this->tenant->branchId, 'first_name' => $roleName, 'last_name' => 'Staff',
            'email' => $user->email, 'role_id' => $roleId, 'user_id' => $user->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('roles')->where('id', $this->tenant->roleId)->update(['permissions' => 'all']);

        return $user;
    }

    private function application(int $amount = 300000): LoanApplication
    {
        $this->withSession(['loan_verified' => ['email' => 'ada.obi@example.com', 'at' => now()->timestamp]])->post('/loans/personal', [
            'first_name' => 'Ada', 'last_name' => 'Obi', 'phone' => '08012345678', 'email' => 'ada.obi@example.com',
            'bvn' => '12345678901', 'employment_type' => 'Private', 'employer' => 'Acme Ltd', 'net_pay' => 250000,
            'loan_amount' => $amount, 'tenor' => 2, 'bank_name' => 'GTBank', 'account_name' => 'Ada Obi', 'account_number' => '0123456789',
            'photo' => UploadedFile::fake()->image('me.jpg'), 'id_card' => UploadedFile::fake()->image('id.jpg'),
        ])->assertRedirect();

        $app = LoanApplication::withoutGlobalScopes()->where('email', 'ada.obi@example.com')->firstOrFail();
        $app->forceFill(['branch_id' => $this->tenant->branchId])->save();

        return $app;
    }

    /** The remark is addressed to the other approver (a staff member's email). */
    private function handOverTo(User $as): string
    {
        return $as->is($this->audit) ? $this->creditManager->email : $this->audit->email;
    }

    private function decide(User $as, LoanApplication $app, string $approval = 'approved', array $extra = [])
    {
        return $this->actingAs($as)->post('/credit-loan-applications', array_merge([
            'approval' => $approval, 'borrower_id' => $app->id, 'approved_tenor' => 2, 'approved_amount' => 300000,
            'feedback' => 'Reviewed', 'email' => $this->handOverTo($as), 'savings_product_id' => $this->tenant->products['Rex Channels'],
        ], $extra));
    }

    public function test_credit_manager_then_audit_approval_opens_the_account_at_baas_and_disburses(): void
    {
        // Put the next savings id far from any chart-of-accounts id: the disbursement's other leg must not
        // depend on the two numbers happening to coincide (it once did).
        $this->tenant->savings($this->tenant->borrower(), 'Rex Channels', 0, ['id' => 5000]);

        $app = $this->application();

        $this->decide($this->creditManager, $app)->assertSessionHasNoErrors();
        $this->assertSame('approved', $app->fresh()->credit_approval);
        $this->assertSame(0, Loan::withoutGlobalScopes()->count(), 'the loan waits for the final approver');

        $final = $this->decide($this->audit, $app->fresh());

        $final->assertSessionHas('success');
        $app = $app->fresh();
        $this->assertSame('approved', $app->status);
        $loan = Loan::withoutGlobalScopes()->where('application_id', $app->id)->first();
        $this->assertNotNull($loan, 'the loan was created and points back at its application');

        $savings = Savings::withoutGlobalScopes()->where('borrower_id', $loan->borrower_id)->first();
        $this->assertStringStartsWith('1000000', $savings->account_number, 'the account number was issued by BaaS, not minted locally');
        $this->assertEquals(300000, (float) $savings->ledger_balance);
        $this->assertSame('300000.00', $this->baas->balance($savings->account_number), 'the BaaS wallet was funded');
        $this->assertSame(BaasTransaction::POSTED, BaasTransaction::where('type', 'loan_disbursement')->value('status'));
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertControlGlMatchesBalances($this->tenant, 'Rex Channels');
        $portfolio = DB::table('journals')->where('coa_id', $this->tenant->gl['10300001'])
            ->selectRaw('COALESCE(SUM(debit_amount),0) - COALESCE(SUM(credit_amount),0) AS net')->value('net');
        $this->assertEquals(300000, (float) $portfolio, 'the loan is carried in the loan portfolio GL, not some other account');
        $this->baas->assertConserved();
    }

    public function test_audit_cannot_approve_before_the_credit_manager(): void
    {
        $app = $this->application();

        $response = $this->decide($this->audit, $app);

        $response->assertSessionHas('error');
        $this->assertSame(0, Loan::withoutGlobalScopes()->count());
        $this->assertSame(0, BaasTransaction::count(), 'no money moved');
    }

    public function test_a_rejection_creates_no_loan_and_moves_no_money(): void
    {
        $app = $this->application();

        $this->decide($this->creditManager, $app, 'rejected', ['rejection_reason' => 'Affordability']);

        $this->assertSame('rejected', $app->fresh()->status);
        $this->assertSame(0, Loan::withoutGlobalScopes()->count());
        $this->assertSame(0, BaasTransaction::count());
    }

    public function test_if_baas_refuses_to_fund_the_application_is_not_left_approved_with_a_loan(): void
    {
        $app = $this->application();
        $this->decide($this->creditManager, $app)->assertSessionHasNoErrors();
        $this->baas->rejectNext('INSUFFICIENT_MASTER_BALANCE');

        $response = $this->decide($this->audit, $app->fresh());

        $response->assertSessionHas('error');
        $this->assertStringContainsString('BaaS refused', session('error'));
        $this->assertSame(0, Loan::withoutGlobalScopes()->count(), 'no loan without funds');
        $this->assertNotSame('approved', $app->fresh()->status, 'the application is not left approved');
        $this->assertSame(BaasTransaction::FAILED, BaasTransaction::where('type', 'loan_disbursement')->value('status'));
    }
}

<?php

namespace Tests\Feature\Baas;

use App\Models\BaasTransaction;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\BaasReconciler;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\FakeBaasGateway;
use App\Services\Baas\LoanCashMovements;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Debit Rex's own BaaS parent account first, then credit the customer and book the loan —
 * never the other way round. Covers all three outcomes of the parent debit: refused,
 * confirmed immediately, and ambiguous (settled later by the webhook/reconciler path).
 */
class LoanDisbursementViaParentTest extends TestCase
{
    use RefreshesTestDatabase;

    private const PARENT_ACCOUNT = '9601000015';

    private FakeBaasGateway $baas;
    private Tenant $tenant;
    private int $borrowerId;
    private int $savingsId;
    private string $savingsAccount;
    private int $loanProductId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->baas = new FakeBaasGateway();
        $this->baas->fundMaster('1000000.00');
        $this->baas->openAccount('Parent Account', '500000.00', self::PARENT_ACCOUNT);
        $this->app->instance(BaasGateway::class, $this->baas);

        config(['baas.loans_via_baas' => true, 'baas.parent_account' => self::PARENT_ACCOUNT]);

        $this->tenant = Tenant::create();
        $this->borrowerId = $this->tenant->borrower();
        $this->savingsId = $this->tenant->savings($this->borrowerId, 'Rex Channels', 0);
        $this->savingsAccount = (string) \Illuminate\Support\Facades\DB::table('savings')->where('id', $this->savingsId)->value('account_number');
        $this->baas->openAccount('Test Customer', '0.00', $this->savingsAccount);
        $this->loanProductId = $this->tenant->loanProduct();
    }

    private function payload(string $loanAccountNumber): array
    {
        return [
            'borrower_id' => $this->borrowerId,
            'loan_product_id' => $this->loanProductId,
            'loan_application_id' => null,
            'loan_disbursed_by_id' => (string) $this->tenant->user->id,
            'loan_principal_amount' => '40000',
            'loan_released_date' => now()->toDateString(),
            'loan_interest_method' => 'flat_rate',
            'loan_interest_type' => 'percentage',
            'loan_interest' => 5,
            'loan_interest_period' => 'Month',
            'loan_duration' => 12,
            'loan_duration_period' => 'Months',
            'loan_account_number' => $loanAccountNumber,
            'account_number' => $this->savingsAccount,
            'company_id' => $this->tenant->companyId,
            'branch_id' => $this->tenant->branchId,
            'loan_status_id' => 21,
            'loan_status_name' => 'Open',
            'loan_title' => 'Test Customer',
        ];
    }

    private function cash(): LoanCashMovements
    {
        return app(LoanCashMovements::class);
    }

    public function test_clear_baas_rejection_blocks_the_loan_and_surfaces_the_message(): void
    {
        $this->baas->rejectNext('INSUFFICIENT_BALANCE');

        $outcome = $this->cash()->disburseViaParent('LN-REJECT-1', '40000', $this->tenant->companyId, $this->payload('LN-REJECT-1'), $this->tenant->user->id);

        $this->assertSame('failed', $outcome['status']);
        $this->assertNotEmpty($outcome['message']);
        $this->assertFalse(Loan::withoutGlobalScopes()->where('loan_account_number', 'LN-REJECT-1')->exists());
        $this->assertSame('0.00', Savings::withoutGlobalScopes()->find($this->savingsId)->available_balance);
    }

    public function test_clear_success_funds_immediately_and_lets_the_loan_be_booked(): void
    {
        $loanAccountNumber = 'LN-OK-1';
        $outcome = $this->cash()->disburseViaParent($loanAccountNumber, '40000', $this->tenant->companyId, $this->payload($loanAccountNumber), $this->tenant->user->id);

        $this->assertSame('funded', $outcome['status']);

        app(\App\Services\LoanService::class)->fundDisbursement($this->payload($loanAccountNumber), $this->tenant->user, Savings::withoutGlobalScopes()->find($this->savingsId));

        $loan = \Illuminate\Support\Facades\DB::transaction(fn () => app(\App\Services\LoanService::class)->createSingleLoan($this->payload($loanAccountNumber), $this->tenant->user, Savings::withoutGlobalScopes()->find($this->savingsId)));

        $this->assertNotNull($loan->id);
        $this->assertSame('460000.00', $this->baas->balance(self::PARENT_ACCOUNT));
        $this->assertSame('40000.00', $this->baas->balance($this->savingsAccount));
    }

    public function test_ambiguous_outcome_defers_then_completes_automatically_once_resolved(): void
    {
        $loanAccountNumber = 'LN-PENDING-1';
        $this->baas->dropResponseNext();

        $outcome = $this->cash()->disburseViaParent($loanAccountNumber, '40000', $this->tenant->companyId, $this->payload($loanAccountNumber), $this->tenant->user->id);
        $this->assertSame('pending', $outcome['status']);
        $this->assertFalse(Loan::withoutGlobalScopes()->where('loan_account_number', $loanAccountNumber)->exists());

        $tx = BaasTransaction::where('reference', LoanCashMovements::parentDebitReference($loanAccountNumber))->first();
        $this->assertSame(BaasTransaction::UNKNOWN, $tx->status);

        config(['baas.reconcile_min_age_minutes' => 0, 'baas.reconcile_not_found_after_minutes' => 0]);
        $report = app(BaasReconciler::class)->reconcileMovements(0);

        $this->assertTrue(Loan::withoutGlobalScopes()->where('loan_account_number', $loanAccountNumber)->exists(), var_export($report, true));
        $this->assertSame('460000.00', $this->baas->balance(self::PARENT_ACCOUNT));
        $this->assertSame('40000.00', $this->baas->balance($this->savingsAccount));
    }
}

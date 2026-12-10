<?php

namespace Tests\Feature\Lifecycle;

use App\Jobs\EndOfDayJob;
use App\Models\BaasTransaction;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\BaasReconciler;
use App\Services\Baas\FakeBaasGateway;
use App\Services\LoanService;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/** "Close business": the whole end-of-day chain, on the sync queue, against the fake BaaS. */
class EndOfDayChainTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private const ACCOUNT = '5555000888';

    private Tenant $tenant;
    private FakeBaasGateway $baas;
    private Loan $loan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['eod.backup_before_run' => false]); // the backup reconnects the DB, which a rolled-back test cannot follow
        $this->baas = new FakeBaasGateway();
        $this->baas->fundMaster('5000000.00');
        $this->baas->openAccount('Ada Obi', '0.00', self::ACCOUNT);
        $this->baas->openAccount('Parent Account', '500000.00', '9601000015');
        $this->app->instance(BaasGateway::class, $this->baas);
        config(['baas.loans_enabled_since' => now()->subDay()->toDateTimeString(), 'baas.parent_account' => '9601000015']);

        $this->tenant = Tenant::create();
        $productId = $this->tenant->loanProduct();
        $this->tenant->provisioningGl();
        $this->actingAs($this->tenant->user);

        $borrowerId = $this->tenant->borrower();
        $savings = Savings::withoutGlobalScopes()->find($this->tenant->savings($borrowerId, 'Rex Channels', 0, ['account_number' => self::ACCOUNT]));
        $data = [
            'borrower_id' => $borrowerId, 'loan_product_id' => $productId, 'loan_account_number' => '0099000888',
            'loan_principal_amount' => '300000', 'loan_released_date' => $this->tenant->businessDate,
            'loan_interest_method' => 'flat_rate', 'loan_interest_type' => 'percentage', 'loan_interest' => '5',
            'loan_interest_period' => 'Month', 'loan_duration' => 2, 'loan_duration_period' => 'Months',
            'loan_payment_scheme_id' => 'monthly', 'loan_num_of_repayments' => 2, 'loan_status_name' => 'Open', 'loan_title' => 'Loan',
        ];
        $service = app(LoanService::class);
        $service->fundDisbursement($data, $this->tenant->user, $savings);
        $this->loan = $service->createSingleLoan($data, $this->tenant->user, $savings);
    }

    private function businessDate(): string
    {
        return (string) DB::table('companies')->where('id', $this->tenant->companyId)->value('business_date');
    }

    private function setBusinessDate(string $date): void
    {
        DB::table('companies')->where('id', $this->tenant->companyId)->update(['business_date' => $date]);
    }

    public function test_an_ordinary_day_closes_accrues_and_advances_the_business_date(): void
    {
        $today = $this->businessDate();

        EndOfDayJob::dispatchSync($this->tenant->companyId);

        $this->assertSame(\Carbon\Carbon::parse($today)->addDay()->toDateString(), $this->businessDate(), 'the business date moved on');
        $interest = DB::table('journals')->where('coa_id', $this->tenant->gl['40400001'])
            ->selectRaw('COALESCE(SUM(credit_amount),0) - COALESCE(SUM(debit_amount),0) AS net')->value('net');
        $this->assertGreaterThan(0, (float) $interest, "the day's interest was recognised");
        $this->assertTrialBalanceZero($this->tenant->companyId);
    }

    public function test_the_day_an_installment_falls_due_it_is_collected_from_the_books_and_the_wallet(): void
    {
        $due = DB::table('schedules')->where('loan_id', $this->loan->id)->orderBy('repayment_date')->first();
        $this->setBusinessDate($due->repayment_date);

        EndOfDayJob::dispatchSync($this->tenant->companyId);

        $expected = number_format(300000 - (float) $due->due_amount, 2, '.', '');
        $this->assertSame(
            $expected,
            number_format((float) Savings::withoutGlobalScopes()->where('account_number', self::ACCOUNT)->value('ledger_balance'), 2, '.', ''),
            'books: installment collected',
        );
        $this->assertSame($expected, $this->baas->balance(self::ACCOUNT), 'wallet: the sweep followed');
        $this->assertSame('completed', DB::table('schedules')->where('id', $due->id)->value('status'));
        $this->assertSame(BaasTransaction::POSTED, BaasTransaction::where('type', 'loan_collection')->value('status'));
        $this->assertSame('match', app(BaasReconciler::class)->checkParity([self::ACCOUNT])['accounts'][0]['status']);
        $this->assertSame(\Carbon\Carbon::parse($due->repayment_date)->addDay()->toDateString(), $this->businessDate());
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->baas->assertConserved();
    }

    /** @return array<int, class-string> the jobs EndOfDayJob queues after the loan batch, in order */
    private function tailFor(string $date): array
    {
        $this->setBusinessDate($date);
        Bus::fake();
        (new EndOfDayJob($this->tenant->companyId))->handle();

        $tail = [];
        Bus::assertChained([
            \App\Jobs\ProcessSavingsAccrualsJob::class,
            function (\App\Jobs\ProcessLoanEodJob $job) use (&$tail) {
                $property = (new \ReflectionClass($job))->getProperty('tailChain');
                $property->setAccessible(true);
                $tail = array_map(fn ($j) => $j::class, $property->getValue($job));

                return true;
            },
        ]);

        return $tail;
    }

    public function test_every_close_collects_loan_cash_first_and_always_ends_by_advancing_the_date(): void
    {
        $tail = $this->tailFor(now()->startOfMonth()->addDays(2)->toDateString());

        $this->assertSame(\App\Jobs\SweepLoanCollectionsJob::class, $tail[0], 'wallets follow the books before anything else');
        $this->assertSame(\App\Jobs\EndOfDayCompletionJob::class, end($tail));
        $this->assertNotContains(\App\Jobs\ProcessLoanProvisioningJob::class, $tail, 'provisioning is month-end only');
    }

    public function test_a_month_end_close_adds_provisioning_and_the_monthly_jobs(): void
    {
        $tail = $this->tailFor(now()->endOfMonth()->toDateString());

        $this->assertContains(\App\Jobs\ProcessLoanProvisioningJob::class, $tail);
        $this->assertContains(\App\Jobs\PostSavingsInterestJob::class, $tail);
        $this->assertContains(\App\Jobs\RunMonthlyDepreciationJob::class, $tail);
        $this->assertSame(\App\Jobs\SweepLoanCollectionsJob::class, $tail[0]);
        $this->assertSame(\App\Jobs\EndOfDayCompletionJob::class, end($tail));
    }
}

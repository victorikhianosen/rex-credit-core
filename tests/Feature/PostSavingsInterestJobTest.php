<?php

namespace Tests\Feature;

use App\Jobs\PostSavingsInterestJob;
use App\Models\AccountGlMapping;
use App\Models\Company;
use App\Models\InterestAccrual;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Models\SavingsTransaction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PostSavingsInterestJobTest extends TestCase
{
    private Company $company;
    private SavingsProduct $product;
    private Savings $savings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();

        $this->company = Company::create([
            'company_name' => 'Test Company',
            'business_date' => '2026-02-01',
        ]);

        \DB::table('borrowers')->insert([
            'id' => 1001,
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->product = SavingsProduct::create([
            'product_name' => 'Regular Savings',
            'allow_duplicate_transactions' => 1,
            'interest_rate_per_annum' => 12,
            'interest_method' => 'flat',
            'interest_posting_frequency' => 'monthly',
            'when_should_interest_be_added' => 'end_of_month',
            'minimum_balance_for_interest_rate' => 0,
            'allow_savings_overdrawn' => 0,
            'minimum_balance_for_withdrawal' => 0,
            'branch_ids' => '[]',
            'company_id' => $this->company->id,
            'account_type' => 'savings',
        ]);

        AccountGlMapping::create([
            'product_type' => 'savings',
            'product_id' => $this->product->id,
            'control_gl' => 2001,
            'interest_payable_gl' => 2002,
            'interest_expense_gl' => 5001,
            'company_id' => $this->company->id,
            'branch_id' => 1,
        ]);

        \DB::table('chart_of_accounts')->insert([
            [
                'id' => 2001,
                'code' => '20010001',
                'company_id' => $this->company->id,
                'branch_id' => 1,
                'debit_balance' => 0,
                'credit_balance' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2002,
                'code' => '20020001',
                'company_id' => $this->company->id,
                'branch_id' => 1,
                'debit_balance' => 0,
                'credit_balance' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5001,
                'code' => '50010001',
                'company_id' => $this->company->id,
                'branch_id' => 1,
                'debit_balance' => 0,
                'credit_balance' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->savings = Savings::withoutBalanceGuard(fn () => Savings::create([
            'borrower_id' => 1001,
            'staff_id' => null,
            'savings_product_id' => $this->product->id,
            'deposits' => 0,
            'transfer_in' => 0,
            'withdrawal' => 0,
            'fees' => 0,
            'interest' => 0,
            'dividends' => 0,
            'transfer_out' => 0,
            'commissions' => 0,
            'available_balance' => 10000,
            'ledger_balance' => 10000,
            'overdraft_balance' => 0,
            'overdraft_fees' => 0,
            'account_number' => '0123456789',
            'minimum_balance_for_interest' => 100,
            'interest_rate_per_annum' => 10,
            'minimum_balance_for_withdrawal' => 0,
            'interest_posting_frequency' => 'monthly',
            'status' => 'Active',
            'description' => 'Test savings',
            'company_id' => $this->company->id,
            'branch_id' => 1,
        ]));

        InterestAccrual::create([
            'link_type' => 'savings',
            'link_id' => $this->savings->id,
            'borrower_id' => $this->savings->borrower_id,
            'start_date' => '2026-01-15',
            'interest_per_annum' => 10,
            'interest_per_day' => 1,
            'daily_accrued_interest' => 250,
            'company_id' => $this->company->id,
            'branch_id' => 1,
            'no_of_days' => 15,
            'last_accrual_date' => '2026-01-31',
            'status' => 'pending',
        ]);
    }

    public function test_eligible_account_posts_interest_when_customer_debits_are_within_threshold(): void
    {
        config(['eod.savings_interest.max_monthly_customer_withdrawals' => 3]);
        $this->seedCustomerDebits(2);

        (new PostSavingsInterestJob($this->company->id, '2026-02-01'))->handle();

        $this->assertEquals(
            1,
            SavingsTransaction::withoutGlobalScopes()
                ->where('savings_id', $this->savings->id)
                ->where('transaction_type', 'credit')
                ->where('transaction_description', 'Interest Posting')
                ->count()
        );
    }

    public function test_ineligible_account_is_skipped_when_customer_debits_are_above_threshold(): void
    {
        config(['eod.savings_interest.max_monthly_customer_withdrawals' => 3]);
        Log::spy();
        $this->seedCustomerDebits(4);

        (new PostSavingsInterestJob($this->company->id, '2026-02-01'))->handle();

        $this->assertEquals(
            0,
            SavingsTransaction::withoutGlobalScopes()
                ->where('savings_id', $this->savings->id)
                ->where('transaction_type', 'credit')
                ->where('transaction_description', 'Interest Posting')
                ->count()
        );

        Log::shouldHaveReceived('info')->withArgs(function ($message, $context = []) {
            return str_contains($message, 'Savings interest skipped due to withdrawal frequency threshold.')
                && (int)($context['savings_id'] ?? 0) === $this->savings->id
                && (int)($context['counted_withdrawals'] ?? 0) === 4
                && (int)($context['threshold'] ?? 0) === 3
                && ($context['month'] ?? null) === '2026-01';
        })->once();
    }

    public function test_system_debits_are_ignored_for_eligibility_count(): void
    {
        config(['eod.savings_interest.max_monthly_customer_withdrawals' => 1]);
        $this->seedCustomerDebits(1);
        $this->seedSystemDebits(3);

        (new PostSavingsInterestJob($this->company->id, '2026-02-01'))->handle();

        $this->assertEquals(
            1,
            SavingsTransaction::withoutGlobalScopes()
                ->where('savings_id', $this->savings->id)
                ->where('transaction_type', 'credit')
                ->where('transaction_description', 'Interest Posting')
                ->count()
        );
    }

    public function test_threshold_from_config_is_applied(): void
    {
        config(['eod.savings_interest.max_monthly_customer_withdrawals' => 1]);
        $this->seedCustomerDebits(2);

        (new PostSavingsInterestJob($this->company->id, '2026-02-01'))->handle();

        $this->assertEquals(
            0,
            SavingsTransaction::withoutGlobalScopes()
                ->where('savings_id', $this->savings->id)
                ->where('transaction_type', 'credit')
                ->where('transaction_description', 'Interest Posting')
                ->count()
        );
    }

    private function seedCustomerDebits(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            SavingsTransaction::create([
                'company_id' => $this->company->id,
                'branch_id' => 1,
                'borrower_id' => $this->savings->borrower_id,
                'savings_id' => $this->savings->id,
                'transaction_amount' => 1000,
                'balance' => 9000,
                'balance_after' => 9000,
                'amount_signed' => -1000,
                'transaction_date' => '2026-01-10',
                'transaction_time' => '10:00:00',
                'transaction_type' => 'debit',
                'transaction_description' => 'Savings Withdrawal',
                'debit' => 1000,
                'credit' => 0,
                'status_id' => 'successful',
                'staff_id' => 5,
                'reference' => 'CUS-' . $i,
                'effective_at' => '2026-01-10 10:00:00',
                'posted_at' => '2026-01-10 10:00:00',
            ]);
        }
    }

    private function seedSystemDebits(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            SavingsTransaction::create([
                'company_id' => $this->company->id,
                'branch_id' => 1,
                'borrower_id' => $this->savings->borrower_id,
                'savings_id' => $this->savings->id,
                'transaction_amount' => 100,
                'balance' => 8900,
                'balance_after' => 8900,
                'amount_signed' => -100,
                'transaction_date' => '2026-01-12',
                'transaction_time' => '11:00:00',
                'transaction_type' => 'debit',
                'transaction_description' => 'WHT on Monthly FD Interest',
                'debit' => 100,
                'credit' => 0,
                'status_id' => 'successful',
                'staff_id' => null,
                'reference' => 'FD-EOD-' . $i,
                'effective_at' => '2026-01-12 11:00:00',
                'posted_at' => '2026-01-12 11:00:00',
            ]);
        }
    }

    private function createSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->date('business_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('borrowers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('business_name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('savings_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('product_name');
            $table->boolean('allow_duplicate_transactions')->default(1);
            $table->decimal('interest_rate_per_annum', 8, 2)->default(0);
            $table->string('interest_method')->nullable();
            $table->string('interest_posting_frequency')->nullable();
            $table->string('when_should_interest_be_added')->nullable();
            $table->decimal('minimum_balance_for_interest_rate', 10, 2)->default(0);
            $table->boolean('allow_savings_overdrawn')->default(0);
            $table->decimal('minimum_balance_for_withdrawal', 10, 2)->default(0);
            $table->text('branch_ids')->nullable();
            $table->string('account_type')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('account_gl_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('product_type');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('control_gl');
            $table->unsignedBigInteger('interest_expense_gl')->nullable();
            $table->unsignedBigInteger('interest_payable_gl')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->timestamps();
        });

        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->decimal('debit_balance', 20, 2)->default(0);
            $table->decimal('credit_balance', 20, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('savings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->unsignedBigInteger('savings_product_id');
            $table->decimal('deposits', 20, 2)->default(0);
            $table->decimal('transfer_in', 20, 2)->default(0);
            $table->decimal('withdrawal', 20, 2)->default(0);
            $table->decimal('fees', 20, 2)->default(0);
            $table->decimal('interest', 20, 2)->default(0);
            $table->decimal('dividends', 20, 2)->default(0);
            $table->decimal('transfer_out', 20, 2)->default(0);
            $table->decimal('commissions', 20, 2)->default(0);
            $table->decimal('available_balance', 20, 2)->default(0);
            $table->decimal('ledger_balance', 20, 2)->default(0);
            $table->decimal('overdraft_balance', 20, 2)->default(0);
            $table->decimal('overdraft_fees', 20, 2)->default(0);
            $table->string('account_number')->nullable();
            $table->decimal('minimum_balance_for_interest', 20, 2)->default(0);
            $table->decimal('interest_rate_per_annum', 20, 2)->default(0);
            $table->decimal('minimum_balance_for_withdrawal', 20, 2)->default(0);
            $table->string('interest_posting_frequency')->nullable();
            $table->string('status')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('interest_accruals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('link_id')->nullable();
            $table->string('link_type')->nullable();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->date('start_date')->nullable();
            $table->decimal('interest_per_annum', 15, 2)->default(0);
            $table->decimal('interest_per_day', 15, 2)->default(0);
            $table->decimal('daily_accrued_interest', 15, 2)->default(0);
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->integer('no_of_days')->default(0);
            $table->date('last_accrual_date')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
        });

        Schema::create('repayments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->unsignedBigInteger('loan_id')->nullable();
            $table->unsignedBigInteger('schedule_id')->nullable();
            $table->string('status')->nullable();
            $table->decimal('paid_interest', 20, 2)->nullable();
            $table->decimal('paid_principal', 20, 2)->nullable();
            $table->decimal('total_amount_paid', 20, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('savings_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->unsignedBigInteger('savings_id')->nullable();
            $table->decimal('transaction_amount', 20, 2)->default(0);
            $table->decimal('balance', 20, 2)->default(0);
            $table->decimal('balance_after', 20, 2)->nullable();
            $table->decimal('amount_signed', 20, 2)->nullable();
            $table->date('transaction_date')->nullable();
            $table->time('transaction_time')->nullable();
            $table->dateTime('effective_at')->nullable();
            $table->dateTime('posted_at')->nullable();
            $table->string('transaction_type')->nullable();
            $table->string('transaction_description')->nullable();
            $table->decimal('debit', 20, 2)->nullable();
            $table->decimal('credit', 20, 2)->nullable();
            $table->string('status_id')->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('reference')->nullable();
            $table->string('receipt')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('coa_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('posted_by_user_id')->nullable();
            $table->string('posted_by_name')->nullable();
            $table->date('journal_date')->nullable();
            $table->string('narration')->nullable();
            $table->string('type')->nullable();
            $table->string('status')->nullable();
            $table->string('batch_ref')->nullable();
            $table->decimal('debit_amount', 20, 2)->default(0);
            $table->decimal('credit_amount', 20, 2)->default(0);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('link_id')->nullable();
            $table->string('link_type')->nullable();
            $table->decimal('balance_after', 20, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }
}

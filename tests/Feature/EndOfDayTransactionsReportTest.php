<?php

namespace Tests\Feature;

use App\Jobs\PostJournalEntriesJob;
use App\Models\User;
use App\Services\GeneralLedgerService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EndOfDayTransactionsReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();
        $this->createTables();

        DB::table('users')->truncate();
        DB::table('journals')->truncate();
        DB::table('chart_of_accounts')->truncate();
        DB::table('branches')->truncate();
        DB::table('savings')->truncate();

        DB::table('users')->insert([
            'id' => 1,
            'email' => 'ops@example.com',
            'password' => bcrypt('secret'),
            'company_id' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('chart_of_accounts')->insert([
            'id' => 1,
            'code' => '40010011',
            'name' => 'Interest Income',
            'company_id' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('branches')->insert([
            'id' => 1,
            'branch_name' => 'Head Office',
            'company_id' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::find(1));
    }

    public function test_eod_batch_ref_prefix_is_applied_by_post_journal_entries_job(): void
    {
        $spy = new class {
            public array $rows = [];
            public function post(array $rows): void
            {
                $this->rows = $rows;
            }
        };

        app()->instance(GeneralLedgerService::class, $spy);

        $job = new PostJournalEntriesJob([
            [
                'coa_id' => 1,
                'debit_amount' => 100.50,
                'credit_amount' => 0,
                'journal_date' => '2026-01-30',
                'narration' => 'Loan accrual',
                'description' => 'InterestAccrual',
                'link_id' => 99,
                'link_type' => 'loan',
                'company_id' => 7,
                'branch_id' => 1,
                'type' => 'debit',
                'status' => 'approved',
            ],
            [
                'coa_id' => 1,
                'debit_amount' => 0,
                'credit_amount' => 100.50,
                'journal_date' => '2026-01-30',
                'narration' => 'Loan accrual',
                'description' => 'InterestAccrual',
                'link_id' => 99,
                'link_type' => 'loan',
                'company_id' => 7,
                'branch_id' => 1,
                'type' => 'credit',
                'status' => 'approved',
            ],
        ], true, 7, '2026-01-30', 'LOAN');

        $job->handle();

        $this->assertNotEmpty($spy->rows);
        $this->assertMatchesRegularExpression(
            '/^EOD-7-2026-01-30-LOAN-/',
            $spy->rows[0]['batch_ref'] ?? ''
        );
    }

    public function test_report_data_endpoint_returns_only_eod_prefixed_rows_for_selected_date(): void
    {
        DB::table('journals')->insert([
            [
                'company_id' => 7,
                'branch_id' => 1,
                'coa_id' => 1,
                'batch_ref' => 'EOD-7-2026-01-30-LOAN-AAA1',
                'journal_date' => '2026-01-30',
                'debit_amount' => 750,
                'credit_amount' => 0,
                'narration' => 'Loan int accrual',
                'type' => 'debit',
                'status' => 'approved',
                'created_at' => '2026-01-30 15:31:00',
                'updated_at' => '2026-01-30 15:31:00',
            ],
            [
                'company_id' => 7,
                'branch_id' => 1,
                'coa_id' => 1,
                'batch_ref' => 'MANUAL-REF-1',
                'journal_date' => '2026-01-30',
                'debit_amount' => 0,
                'credit_amount' => 750,
                'narration' => 'Manual posting',
                'type' => 'credit',
                'status' => 'approved',
                'created_at' => '2026-01-30 16:00:00',
                'updated_at' => '2026-01-30 16:00:00',
            ],
            [
                'company_id' => 7,
                'branch_id' => 1,
                'coa_id' => 1,
                'batch_ref' => 'EOD-7-2026-01-29-LOAN-AAA2',
                'journal_date' => '2026-01-29',
                'debit_amount' => 100,
                'credit_amount' => 0,
                'narration' => 'Previous day eod',
                'type' => 'debit',
                'status' => 'approved',
                'created_at' => '2026-01-29 15:31:00',
                'updated_at' => '2026-01-29 15:31:00',
            ],
        ]);

        $response = $this->get('/reports/end_of_day_transactions/data?financial_date=2026-01-30&draw=1&start=0&length=50');
        $response->assertOk();

        $payload = $response->json();
        $this->assertEquals(1, $payload['recordsFiltered']);
        $this->assertCount(1, $payload['data']);
        $this->assertStringStartsWith('EOD-', $payload['data'][0]['TransactionReference']);
        $this->assertEquals('2026-01-30', $payload['data'][0]['FinancialDate']);
    }

    public function test_csv_export_matches_eod_filtered_dataset(): void
    {
        DB::table('journals')->insert([
            [
                'company_id' => 7,
                'branch_id' => 1,
                'coa_id' => 1,
                'batch_ref' => 'EOD-7-2026-01-30-FD-ABC1',
                'journal_date' => '2026-01-30',
                'debit_amount' => 1200,
                'credit_amount' => 0,
                'narration' => 'FD accrual',
                'type' => 'debit',
                'status' => 'approved',
                'created_at' => '2026-01-30 10:00:00',
                'updated_at' => '2026-01-30 10:00:00',
            ],
            [
                'company_id' => 7,
                'branch_id' => 1,
                'coa_id' => 1,
                'batch_ref' => 'NORMAL-BATCH',
                'journal_date' => '2026-01-30',
                'debit_amount' => 999,
                'credit_amount' => 0,
                'narration' => 'Not eod',
                'type' => 'debit',
                'status' => 'approved',
                'created_at' => '2026-01-30 11:00:00',
                'updated_at' => '2026-01-30 11:00:00',
            ],
        ]);

        $response = $this->get('/reports/end_of_day_transactions/export-csv?financial_date=2026-01-30');
        $response->assertOk();

        $content = $response->streamedContent();
        $this->assertStringContainsString('"Financial Date","Transaction Date","Account No."', $content);
        $this->assertStringContainsString('"Entry Code"', $content);
        $this->assertStringContainsString('EOD-7-2026-01-30-FD-ABC1', $content);
        $this->assertStringNotContainsString('NORMAL-BATCH', $content);
    }

    private function createTables(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('email')->nullable();
                $table->string('password')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('chart_of_accounts')) {
            Schema::create('chart_of_accounts', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->nullable();
                $table->string('name')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('branches')) {
            Schema::create('branches', function (Blueprint $table): void {
                $table->id();
                $table->string('branch_name')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('savings')) {
            Schema::create('savings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('borrower_id')->nullable();
                $table->string('account_number')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('journals')) {
            Schema::create('journals', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('coa_id')->nullable();
                $table->unsignedBigInteger('link_id')->nullable();
                $table->string('link_type')->nullable();
                $table->string('batch_ref')->nullable();
                $table->date('journal_date')->nullable();
                $table->decimal('debit_amount', 20, 2)->default(0);
                $table->decimal('credit_amount', 20, 2)->default(0);
                $table->string('narration')->nullable();
                $table->string('type')->nullable();
                $table->string('status')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }
}

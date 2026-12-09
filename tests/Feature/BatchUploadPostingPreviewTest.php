<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class BatchUploadPostingPreviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware();
        $this->createTables();
        $this->seedBaseData();

        $this->actingAs(User::find(1));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_preview_does_not_create_journals_or_transactions(): void
    {
        $file = $this->makeCsvUpload();

        $response = $this->from('/posting/batch_upload_posting')
            ->post('/posting/batch_upload_posting', [
                'batch_action' => 'preview',
                'batch_file' => $file,
            ]);

        $response->assertRedirect('/posting/batch_upload_posting');
        $response->assertSessionHas('success');
        $response->assertSessionHas('batch_upload_preview');

        $this->assertSame(0, (int) DB::table('journals')->count());
        $this->assertSame(0, (int) DB::table('savings_transactions')->count());
    }

    public function test_preview_parses_and_stores_rows_for_rendering(): void
    {
        $response = $this->post('/posting/batch_upload_posting', [
            'batch_action' => 'preview',
            'batch_file' => $this->makeCsvUpload(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('batch_upload_preview.preview_rows.0.account_no', '40010011');
        $response->assertSessionHas('batch_upload_preview.preview_rows.1.account_no', '40020011');
    }

    public function test_submit_after_preview_executes_existing_posting_path(): void
    {
        $serviceSpy = new class {
            public int $callCount = 0;
            public array $lastSavingsEvents = [];
            public array $lastJournalRows = [];
            public array $lastOptions = [];

            public function postBatchWithExternalRows(array $savingsEvents, array $journalRows, array $options): bool
            {
                $this->callCount++;
                $this->lastSavingsEvents = $savingsEvents;
                $this->lastJournalRows = $journalRows;
                $this->lastOptions = $options;
                return true;
            }
        };
        $this->app->instance(\App\Services\SavingsLedgerService::class, $serviceSpy);

        $this->post('/posting/batch_upload_posting', [
            'batch_action' => 'preview',
            'batch_file' => $this->makeCsvUpload(),
        ])->assertRedirect();

        $submitResponse = $this->from('/posting/batch_upload_posting')
            ->post('/posting/batch_upload_posting', [
                'batch_action' => 'submit',
            ]);

        $submitResponse->assertRedirect('/posting/batch_upload_posting');
        $submitResponse->assertSessionHas('success', 'Batch posting completed successfully.');
        $submitResponse->assertSessionHas('posting_result');
        $submitResponse->assertSessionMissing('batch_upload_preview');
        $this->assertSame(1, $serviceSpy->callCount);
        $this->assertCount(0, $serviceSpy->lastSavingsEvents);
        $this->assertCount(2, $serviceSpy->lastJournalRows);
        $this->assertNotEmpty($serviceSpy->lastOptions['batch_ref'] ?? null);
    }

    public function test_invalid_file_handling_still_requires_file_on_preview(): void
    {
        $response = $this->from('/posting/batch_upload_posting')
            ->post('/posting/batch_upload_posting', [
                'batch_action' => 'preview',
            ]);

        $response->assertRedirect('/posting/batch_upload_posting');
        $response->assertSessionHasErrors(['batch_file']);
    }

    private function makeCsvUpload(): UploadedFile
    {
        $csv = implode("\n", [
            'ACCOUNT NO,BRANCH CODE,DEBIT,CREDIT,POSTING CODE,NARRATION,INSTRUMENT NO',
            '40010011,001,1000,0,TEST,Test debit,INS001',
            '40020011,001,0,1000,TEST,Test credit,INS002',
        ]);

        return UploadedFile::fake()->createWithContent('batch_upload.csv', $csv);
    }

    private function seedBaseData(): void
    {
        DB::table('users')->truncate();
        DB::table('companies')->truncate();
        DB::table('chart_of_accounts')->truncate();
        DB::table('journals')->truncate();
        DB::table('savings')->truncate();
        DB::table('savings_transactions')->truncate();
        DB::table('roles')->truncate();
        DB::table('staffs')->truncate();

        DB::table('companies')->insert([
            'id' => 7,
            'user_id' => 1,
            'business_date' => '2026-02-13',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('users')->insert([
            'id' => 1,
            'email' => 'ops@example.com',
            'password' => bcrypt('secret'),
            'company_id' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('roles')->insert([
            'id' => 1,
            'role_name' => 'Operations Manager',
            'company_id' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('staffs')->insert([
            'id' => 1,
            'user_id' => 1,
            'role_id' => 1,
            'company_id' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('chart_of_accounts')->insert([
            [
                'id' => 1,
                'code' => '40010011',
                'name' => 'GL Debit',
                'company_id' => 7,
                'branch_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'code' => '40020011',
                'name' => 'GL Credit',
                'company_id' => 7,
                'branch_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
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

        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->date('business_date')->nullable();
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
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('savings')) {
            Schema::create('savings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('borrower_id')->nullable();
                $table->string('account_number')->nullable();
                $table->string('nuban')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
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
                $table->string('description')->nullable();
                $table->string('type')->nullable();
                $table->string('status')->nullable();
                $table->string('instrument_no')->nullable();
                $table->unsignedBigInteger('posted_by_user_id')->nullable();
                $table->string('posted_by_name')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table): void {
                $table->id();
                $table->string('role_name')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('staffs')) {
            Schema::create('staffs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('role_id')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('savings_transactions')) {
            Schema::create('savings_transactions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('savings_id')->nullable();
                $table->string('reference')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }
}

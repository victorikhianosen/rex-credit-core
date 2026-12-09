<?php

namespace Tests\Feature\Pos;

use App\Http\Controllers\SystemController;
use App\Jobs\ProcessPosInvoiceNotificationsJob;
use App\Services\Pos\PosService;
use App\Services\Pos\PosValidationException;
use App\Services\Pos\PosSocketService;
use App\Services\Pos\ReservedTransferAccountService;
use App\Services\SavingsLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class ReservedTransferAccountPoolTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
        $this->seedBaseData();

        $this->app->instance(SavingsLedgerService::class, new class {
            public function post(array $entries): void
            {
            }
        });
        $this->app->instance(PosSocketService::class, new class {
            public function notifyInwardTransfer(array $transferData, string $accountNo, float $amount, string $senderName): void
            {
            }
        });
    }

    public function test_reserve_account_success_on_invoice_push_flow(): void
    {
        $service = app(PosService::class);
        $result = $service->createInvoiceTransaction(1, [
            'InvoiceID' => 'INV-1001',
            'TerminalSerialNo' => 'SERIAL-1',
            'Amount' => 1500,
        ]);

        $reservation = $result['reservation'];
        $this->assertSame('reserved', $reservation->status);
        $this->assertSame('1200001000', $reservation->account_number);
        $this->assertSame('INV-1001', $reservation->invoice_id);
        $this->assertNotNull($reservation->expires_at);
    }

    public function test_reserve_account_returns_error_when_none_available(): void
    {
        DB::table('reserved_transfer_accounts')->update([
            'status' => 'reserved',
            'invoice_id' => 'INV-BLOCK',
            'expected_amount' => 500,
            'reserved_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->expectException(PosValidationException::class);
        $this->expectExceptionMessage('No reserved transfer account is currently available');

        app(PosService::class)->createInvoiceTransaction(1, [
            'InvoiceID' => 'INV-1002',
            'TerminalSerialNo' => 'SERIAL-1',
            'Amount' => 2000,
        ]);
    }

    public function test_expired_reservation_can_be_reused(): void
    {
        DB::table('reserved_transfer_accounts')->where('id', 1)->update([
            'status' => 'reserved',
            'invoice_id' => 'INV-OLD',
            'expected_amount' => 1000,
            'reserved_at' => now()->subMinutes(40),
            'expires_at' => now()->subMinutes(10),
            'serial_no' => 'SERIAL-1',
            'terminal_id' => 1,
        ]);

        app(ReservedTransferAccountService::class)->expireStaleReservations();

        $result = app(PosService::class)->createInvoiceTransaction(1, [
            'InvoiceID' => 'INV-NEW',
            'TerminalSerialNo' => 'SERIAL-1',
            'Amount' => 1000,
        ]);

        $reservation = $result['reservation'];
        $this->assertSame('reserved', $reservation->status);
        $this->assertSame('INV-NEW', $reservation->invoice_id);
    }

    public function test_process_transfer_funds_matching_reserved_invoice(): void
    {
        Queue::fake();

        DB::table('reserved_transfer_accounts')->where('id', 1)->update([
            'status' => 'reserved',
            'invoice_id' => 'INV-MATCH',
            'expected_amount' => 500,
            'reserved_at' => now(),
            'expires_at' => now()->addMinutes(30),
            'serial_no' => 'SERIAL-1',
            'terminal_id' => 1,
        ]);

        $response = app(SystemController::class)->processTransfer(new Request([
            'sessionId' => 'sess-1',
            'destinationInstitutionCode' => '999',
            'nameEnquiryRef' => 'NER-1',
            'beneficiaryAccountName' => 'Pool User',
            'beneficiaryAccountNo' => '1200001000',
            'originatorAccountName' => 'Payer One',
            'originatorAccountNo' => '0987000000',
            'narration' => 'Invoice payment',
            'paymentReference' => 'PAY-001',
            'amount' => 500,
        ]));

        $this->assertSame(200, $response->getStatusCode());

        $status = DB::table('reserved_transfer_accounts')->where('id', 1)->value('status');
        $receipt = DB::table('savings_transactions')->where('reference', 'PAY-001')->value('receipt');
        $this->assertSame('available', $status);
        $this->assertSame('INV-MATCH', $receipt);

        Queue::assertPushed(ProcessPosInvoiceNotificationsJob::class);
    }

    public function test_process_transfer_does_not_fund_on_amount_mismatch(): void
    {
        Queue::fake();

        DB::table('reserved_transfer_accounts')->where('id', 1)->update([
            'status' => 'reserved',
            'invoice_id' => 'INV-MISMATCH',
            'expected_amount' => 900,
            'reserved_at' => now(),
            'expires_at' => now()->addMinutes(30),
            'serial_no' => 'SERIAL-1',
            'terminal_id' => 1,
        ]);

        $response = app(SystemController::class)->processTransfer(new Request([
            'sessionId' => 'sess-2',
            'destinationInstitutionCode' => '999',
            'nameEnquiryRef' => 'NER-2',
            'beneficiaryAccountName' => 'Pool User',
            'beneficiaryAccountNo' => '1200001000',
            'originatorAccountName' => 'Payer Two',
            'originatorAccountNo' => '0987000001',
            'narration' => 'Invoice payment mismatch',
            'paymentReference' => 'PAY-002',
            'amount' => 500,
        ]));

        $this->assertSame(422, $response->getStatusCode());
        $status = DB::table('reserved_transfer_accounts')->where('id', 1)->value('status');
        $this->assertSame('reserved', $status);
        $this->assertSame(0, (int) DB::table('savings_transactions')->where('reference', 'PAY-002')->count());
        Queue::assertNotPushed(ProcessPosInvoiceNotificationsJob::class);
    }

    public function test_process_transfer_is_idempotent_on_duplicate_payment_reference(): void
    {
        Queue::fake();

        $payload = [
            'sessionId' => 'sess-3',
            'destinationInstitutionCode' => '999',
            'nameEnquiryRef' => 'NER-3',
            'beneficiaryAccountName' => 'Pool User',
            'beneficiaryAccountNo' => '1200001000',
            'originatorAccountName' => 'Payer Three',
            'originatorAccountNo' => '0987000002',
            'narration' => 'Duplicate check',
            'paymentReference' => 'PAY-003',
            'amount' => 400,
        ];

        $first = app(SystemController::class)->processTransfer(new Request($payload));
        $second = app(SystemController::class)->processTransfer(new Request($payload));

        $this->assertSame(200, $first->getStatusCode());
        $this->assertSame(200, $second->getStatusCode());
        $this->assertSame(1, (int) DB::table('savings_transactions')->where('reference', 'PAY-003')->count());
    }

    public function test_auto_provision_creates_dedicated_1000_pool_when_empty(): void
    {
        DB::table('reserved_transfer_accounts')->delete();

        $result = app(PosService::class)->createInvoiceTransaction(1, [
            'InvoiceID' => 'INV-AUTO',
            'TerminalSerialNo' => 'SERIAL-1',
            'Amount' => 700,
        ]);

        $reservation = $result['reservation'];
        $count = (int) DB::table('reserved_transfer_accounts')->where('company_id', 1)->count();

        $this->assertSame(1000, $count);
        $this->assertGreaterThanOrEqual(1200001000, (int) $reservation->account_number);
        $this->assertLessThanOrEqual(1200001999, (int) $reservation->account_number);
    }

    public function test_generate_company_account_number_excludes_reserved_block(): void
    {
        DB::table('companies')->where('id', 1)->update([
            'account_number_range' => json_encode([
                'min' => 1200000000,
                'max' => 1200001999,
                'last_number' => 1200000999,
                'pay_with_transfer' => [
                    'start' => 1200001000,
                    'end' => 1200001999,
                    'size' => 1000,
                ],
            ]),
        ]);

        $next = generateCompanyAccountNumber(1);
        $this->assertSame('1200000000', $next);
        $this->assertTrue((int) $next < 1200001000);
    }

    private function ensureSchema(): void
    {
        if (!Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table): void {
                $table->id();
                $table->string('company_name')->nullable();
                $table->unsignedBigInteger('active_branch_id')->nullable();
                $table->json('account_number_range')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('savings_products')) {
            Schema::create('savings_products', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('savings')) {
            Schema::create('savings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('borrower_id')->nullable();
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->unsignedBigInteger('savings_product_id')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('account_number')->unique();
                $table->string('account_name')->nullable();
                $table->decimal('deposits', 15, 6)->default(0);
                $table->decimal('transfer_in', 15, 6)->default(0);
                $table->decimal('withdrawal', 15, 6)->default(0);
                $table->decimal('fees', 15, 6)->default(0);
                $table->decimal('interest', 15, 6)->default(0);
                $table->decimal('dividends', 15, 6)->default(0);
                $table->decimal('transfer_out', 15, 6)->default(0);
                $table->decimal('commissions', 15, 6)->default(0);
                $table->decimal('available_balance', 15, 6)->default(0);
                $table->decimal('ledger_balance', 15, 6)->default(0);
                $table->decimal('minimum_balance_for_interest', 15, 6)->default(0);
                $table->decimal('interest_rate_per_annum', 15, 6)->default(0);
                $table->decimal('minimum_balance_for_withdrawal', 15, 6)->default(0);
                $table->string('interest_posting_frequency')->default('monthly');
                $table->string('status')->default('active');
                $table->longText('description')->nullable();
                $table->longText('savings_description')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('terminals')) {
            Schema::create('terminals', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('borrower_id')->nullable();
                $table->unsignedBigInteger('savings_id')->nullable();
                $table->string('serial_no')->nullable();
                $table->string('terminal_id')->nullable();
                $table->string('savings_account_number')->nullable();
                $table->string('webhook_url')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('savings_transactions')) {
            Schema::create('savings_transactions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('borrower_id')->nullable();
                $table->unsignedBigInteger('savings_id')->nullable();
                $table->string('transaction_type')->nullable();
                $table->decimal('debit', 15, 6)->nullable();
                $table->decimal('credit', 15, 6)->nullable();
                $table->decimal('transaction_amount', 15, 6)->nullable();
                $table->date('transaction_date')->nullable();
                $table->time('transaction_time')->nullable();
                $table->decimal('balance', 15, 6)->nullable();
                $table->text('transaction_description')->nullable();
                $table->string('reference')->nullable();
                $table->string('receipt')->nullable();
                $table->string('status_id')->nullable();
                $table->longText('data')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('account_gl_mappings')) {
            Schema::create('account_gl_mappings', function (Blueprint $table): void {
                $table->id();
                $table->string('product_type')->nullable();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->unsignedBigInteger('bank_gl')->nullable();
                $table->unsignedBigInteger('control_gl')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('reserved_transfer_accounts')) {
            Schema::create('reserved_transfer_accounts', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('savings_id')->nullable();
                $table->unsignedBigInteger('terminal_id')->nullable();
                $table->string('serial_no')->nullable();
                $table->string('account_number');
                $table->string('status')->default('available');
                $table->string('invoice_id')->nullable();
                $table->decimal('expected_amount', 15, 6)->nullable();
                $table->timestamp('reserved_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('funded_at')->nullable();
                $table->unsignedBigInteger('funded_transaction_id')->nullable();
                $table->string('last_payment_reference')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    private function seedBaseData(): void
    {
        DB::table('companies')->delete();
        DB::table('savings_products')->delete();
        DB::table('savings_transactions')->delete();
        DB::table('reserved_transfer_accounts')->delete();
        DB::table('terminals')->delete();
        DB::table('savings')->delete();

        DB::table('companies')->insert([
            'id' => 1,
            'company_name' => 'Test Co',
            'active_branch_id' => 1,
            'account_number_range' => json_encode([
                'min' => 1200000000,
                'max' => 1200001999,
                'last_number' => 1200000000,
                'pay_with_transfer' => [
                    'start' => 1200001000,
                    'end' => 1200001999,
                    'size' => 1000,
                ],
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('savings_products')->insert([
            'id' => 1,
            'company_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('savings')->insert([
            [
                'id' => 1,
                'borrower_id' => 1,
                'staff_id' => null,
                'savings_product_id' => 1,
                'company_id' => 1,
                'branch_id' => 1,
                'account_number' => '1100000001',
                'account_name' => 'Merchant Main',
                'deposits' => 0,
                'transfer_in' => 0,
                'withdrawal' => 0,
                'fees' => 0,
                'interest' => 0,
                'dividends' => 0,
                'transfer_out' => 0,
                'commissions' => 0,
                'available_balance' => 1000,
                'ledger_balance' => 1000,
                'minimum_balance_for_interest' => 0,
                'interest_rate_per_annum' => 0,
                'minimum_balance_for_withdrawal' => 0,
                'interest_posting_frequency' => 'monthly',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'borrower_id' => 1,
                'staff_id' => null,
                'savings_product_id' => 1,
                'company_id' => 1,
                'branch_id' => 1,
                'account_number' => '1200001000',
                'account_name' => 'Pool User',
                'deposits' => 0,
                'transfer_in' => 0,
                'withdrawal' => 0,
                'fees' => 0,
                'interest' => 0,
                'dividends' => 0,
                'transfer_out' => 0,
                'commissions' => 0,
                'available_balance' => 0,
                'ledger_balance' => 0,
                'minimum_balance_for_interest' => 0,
                'interest_rate_per_annum' => 0,
                'minimum_balance_for_withdrawal' => 0,
                'interest_posting_frequency' => 'monthly',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('terminals')->insert([
            'id' => 1,
            'company_id' => 1,
            'borrower_id' => 1,
            'savings_id' => 1,
            'serial_no' => 'SERIAL-1',
            'terminal_id' => 'TERM-1',
            'savings_account_number' => '1100000001',
            'webhook_url' => 'https://example.com/webhook',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('reserved_transfer_accounts')->insert([
            'id' => 1,
            'company_id' => 1,
            'savings_id' => 2,
            'terminal_id' => null,
            'serial_no' => null,
            'account_number' => '1200001000',
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

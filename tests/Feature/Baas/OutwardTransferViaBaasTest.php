<?php

namespace Tests\Feature\Baas;

use App\Models\BaasTransaction;
use App\Models\Borrower;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\Exceptions\TransferInProgressException;
use App\Services\Baas\FakeBaasGateway;
use App\Services\OutwardTransferService;
use App\Services\VirtualAccounts\Adapters\BaasPartnerAdapter;
use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

/**
 * Outward transfers fulfilled by BaaS: RexCredit's books and the BaaS side must agree
 * after every outcome, including the ones where BaaS goes quiet.
 */
class OutwardTransferViaBaasTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private const ACCOUNT = '5555000001';
    private const PRODUCT = 1;

    private FakeBaasGateway $baas;
    private Tenant $tenant;
    private Borrower $borrower;
    private Savings $savings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->baas = new FakeBaasGateway();
        $this->baas->fundMaster('1000000.00');
        $this->baas->openAccount('Ada Obi', '50000.00', self::ACCOUNT);

        $this->app->instance(BaasGateway::class, $this->baas);
        $this->app->bind(VirtualAccountProviderInterface::class, BaasPartnerAdapter::class);
        config(['services.rex_app.max_transfer_amount' => 1_000_000]);

        $this->tenant = Tenant::create();
        $this->actingAs($this->tenant->user);

        $borrowerId = $this->tenant->borrower();
        $this->borrower = Borrower::withoutGlobalScopes()->find($borrowerId);
        $savingsId = $this->tenant->savings($borrowerId, 'Rex Channels', 50_000.00, ['account_number' => self::ACCOUNT]);
        $this->savings = Savings::withoutGlobalScopes()->find($savingsId);
    }

    private function recipient(string $bankCode = '058', string $account = '0123456789'): string
    {
        $code = 'NE-' . $bankCode . $account;
        DB::table('name_enquiries')->insert([
            'company_id' => $this->tenant->companyId, 'branch_id' => $this->tenant->branchId, 'borrower_id' => $this->borrower->id,
            'type' => 'NAME_ENQUIRY', 'provider_code' => 'baas', 'reference' => $code,
            'resolved_name' => 'Chidi Eze', 'success' => 1, 'bank_name' => 'GTBank', 'bank_code' => $bankCode,
            'service_type' => 'NAME_ENQUIRY',
            'raw_response' => json_encode(['data' => ['details' => ['account_number' => $account, 'bank_code' => $bankCode]]]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $code;
    }

    private function transfer(string $recipient, string $reference, float $amount = 5000.00): array
    {
        return app(OutwardTransferService::class)->execute(
            $this->savings->fresh(), $this->borrower, $recipient, $amount, 'Rent', $reference,
        );
    }

    /** RexCredit's books and the BaaS side agree on this customer, and BaaS conserves money. */
    private function assertParity(float $expected): void
    {
        $fresh = Savings::withoutGlobalScopes()->find($this->savings->id);
        $this->assertSame(number_format($expected, 2, '.', ''), number_format((float) $fresh->ledger_balance, 2, '.', ''), 'books: ledger balance');
        $this->assertSame(number_format($expected, 2, '.', ''), number_format((float) $fresh->available_balance, 2, '.', ''), 'books: available balance');
        $this->assertSame(number_format($expected, 2, '.', ''), $this->baas->balance(self::ACCOUNT), 'BaaS wallet balance');
        $this->baas->assertConserved();
    }

    public function test_a_successful_transfer_moves_both_books_and_closes_the_baas_row(): void
    {
        $result = $this->transfer($this->recipient(), 'TRF-OK-1');

        $this->assertSame('TRF-OK-1', $result['reference']);
        $this->assertParity(45_000.00);
        $this->assertSame('successful', DB::table('savings_transactions')->where('reference', 'TRF-OK-1')->value('status_id'));
        $this->assertBatchBalanced('TRF-OK-1');
        $tx = BaasTransaction::where('reference', 'TRF-OK-1')->first();
        $this->assertSame(BaasTransaction::POSTED, $tx->status);
        $this->assertSame('interbank_transfer', $tx->type);
        $this->assertNotNull($tx->savings_transaction_id);
    }

    public function test_a_transfer_to_a_rex_account_is_an_internal_transfer_and_credits_the_other_side(): void
    {
        config(['baas.rex_bank_code' => '999']);
        $other = $this->baas->openAccount('Chidi Eze', '0.00', '5555000002');

        $this->transfer($this->recipient('999', $other), 'TRF-INT-1');

        $this->assertSame(1, $this->baas->callsTo('internalTransfer'));
        $this->assertSame(0, $this->baas->callsTo('interbankTransfer'));
        $this->assertSame('5000.00', $this->baas->balance($other));
        $this->assertParity(45_000.00);
    }

    public function test_a_refusal_by_baas_gives_the_customer_their_money_back_and_writes_no_journal(): void
    {
        $this->baas->rejectNext('INSUFFICIENT_MASTER_BALANCE');

        try {
            $this->transfer($this->recipient(), 'TRF-REJ-1');
            $this->fail('expected the transfer to fail');
        } catch (\RuntimeException $e) {
            $this->assertNotInstanceOf(TransferInProgressException::class, $e);
        }

        $this->assertParity(50_000.00);
        $this->assertSame('failed', DB::table('savings_transactions')->where('reference', 'TRF-REJ-1')->value('status_id'));
        $this->assertSame(0, DB::table('journals')->where('batch_ref', 'TRF-REJ-1')->count());
        $this->assertSame(BaasTransaction::FAILED, BaasTransaction::where('reference', 'TRF-REJ-1')->value('status'));
    }

    public function test_when_baas_goes_quiet_after_moving_the_money_the_customer_is_not_credited_back(): void
    {
        $this->baas->dropResponseNext();

        try {
            $this->transfer($this->recipient(), 'TRF-LOST-1');
            $this->fail('expected the transfer to be reported as in progress');
        } catch (TransferInProgressException) {
        }

        // BaaS did debit the wallet. The books must still hold the money, not release it.
        $this->assertSame('45000.00', $this->baas->balance(self::ACCOUNT));
        $fresh = Savings::withoutGlobalScopes()->find($this->savings->id);
        $this->assertEquals(45_000.00, (float) $fresh->available_balance, 'balance stays held');
        $this->assertSame('pending', DB::table('savings_transactions')->where('reference', 'TRF-LOST-1')->value('status_id'));
        $this->assertSame(0, DB::table('journals')->where('batch_ref', 'TRF-LOST-1')->count());
        $this->assertSame(BaasTransaction::UNKNOWN, BaasTransaction::where('reference', 'TRF-LOST-1')->value('status'));
    }

    public function test_retrying_with_the_same_reference_after_a_lost_answer_completes_it_exactly_once(): void
    {
        $recipient = $this->recipient();
        $this->baas->dropResponseNext();
        try {
            $this->transfer($recipient, 'TRF-LOST-2');
        } catch (TransferInProgressException) {
        }

        $result = $this->transfer($recipient, 'TRF-LOST-2');

        $this->assertSame('TRF-LOST-2', $result['reference']);
        $this->assertParity(45_000.00);
        $this->assertSame(1, DB::table('savings_transactions')->where('reference', 'TRF-LOST-2')->count());
        $this->assertSame('successful', DB::table('savings_transactions')->where('reference', 'TRF-LOST-2')->value('status_id'));
        $this->assertBatchBalanced('TRF-LOST-2');
        $this->assertSame(BaasTransaction::POSTED, BaasTransaction::where('reference', 'TRF-LOST-2')->value('status'));
    }

    public function test_a_request_that_never_reached_baas_goes_through_once_on_retry(): void
    {
        $recipient = $this->recipient();
        $this->baas->dropRequestNext();
        try {
            $this->transfer($recipient, 'TRF-LOST-3');
        } catch (TransferInProgressException) {
        }
        $this->assertSame('50000.00', $this->baas->balance(self::ACCOUNT), 'nothing moved yet');

        $this->transfer($recipient, 'TRF-LOST-3');

        $this->assertParity(45_000.00);
        $this->assertBatchBalanced('TRF-LOST-3');
    }

    public function test_a_second_request_while_one_is_genuinely_in_flight_is_still_refused(): void
    {
        // A pending row with no BaaS record is a transfer another process is still reserving.
        DB::table('savings_transactions')->insert([
            'savings_id' => $this->savings->id, 'borrower_id' => $this->borrower->id, 'company_id' => $this->tenant->companyId, 'branch_id' => $this->tenant->branchId,
            'reference' => 'TRF-BUSY-1', 'transaction_description' => 'busy', 'transaction_amount' => 5000, 'debit' => 5000, 'credit' => 0,
            'transaction_date' => now()->toDateString(), 'transaction_time' => now()->toTimeString(),
            'transaction_type' => 'debit', 'status_id' => 'pending', 'category' => 'outward_transfer',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->expectExceptionMessage('already in progress');
        $this->transfer($this->recipient(), 'TRF-BUSY-1');
    }
}

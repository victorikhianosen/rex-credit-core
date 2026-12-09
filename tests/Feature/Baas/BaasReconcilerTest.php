<?php

namespace Tests\Feature\Baas;

use App\Models\BaasReconciliationRun;
use App\Models\BaasTransaction;
use App\Models\Borrower;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\BaasMovements;
use App\Services\Baas\BaasReconciler;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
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

/** Books vs BaaS: finishing, releasing and flagging what the request path left unsettled. */
class BaasReconcilerTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private const ACCOUNT = '5555000001';

    private FakeBaasGateway $baas;
    private Tenant $tenant;
    private Borrower $borrower;
    private int $savingsId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->baas = new FakeBaasGateway();
        $this->baas->fundMaster('1000000.00');
        $this->baas->openAccount('Ada Obi', '50000.00', self::ACCOUNT);
        $this->app->instance(BaasGateway::class, $this->baas);
        $this->app->bind(VirtualAccountProviderInterface::class, BaasPartnerAdapter::class);
        config([
            'services.rex_app.max_transfer_amount' => 1_000_000,
            'baas.reconcile_min_age_minutes' => 0,
            'baas.reconcile_not_found_after_minutes' => 0,
        ]);

        $this->tenant = Tenant::create();
        $this->actingAs($this->tenant->user);
        $borrowerId = $this->tenant->borrower();
        $this->borrower = Borrower::withoutGlobalScopes()->find($borrowerId);
        $this->savingsId = $this->tenant->savings($borrowerId, 'Rex Channels', 50_000.00, ['account_number' => self::ACCOUNT]);
    }

    private function reconciler(): BaasReconciler
    {
        return app(BaasReconciler::class);
    }

    private function recipient(): string
    {
        DB::table('name_enquiries')->insert([
            'company_id' => $this->tenant->companyId, 'branch_id' => $this->tenant->branchId, 'borrower_id' => $this->borrower->id,
            'type' => 'NAME_ENQUIRY', 'provider_code' => 'baas', 'reference' => 'NE-1', 'resolved_name' => 'Chidi Eze',
            'success' => 1, 'bank_name' => 'GTBank', 'bank_code' => '058', 'service_type' => 'NAME_ENQUIRY',
            'raw_response' => json_encode(['data' => ['details' => ['account_number' => '0123456789', 'bank_code' => '058']]]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return 'NE-1';
    }

    private function transfer(string $reference): void
    {
        app(OutwardTransferService::class)->execute(
            Savings::withoutGlobalScopes()->find($this->savingsId), $this->borrower, $this->recipient(), 5000.00, 'Rent', $reference,
        );
    }

    private function lose(string $reference, string $how): void
    {
        $how === 'response' ? $this->baas->dropResponseNext() : $this->baas->dropRequestNext();
        try {
            $this->transfer($reference);
        } catch (TransferInProgressException) {
        }
    }

    private function item(array $report, string $reference): array
    {
        return collect($report['items'])->firstWhere('reference', $reference) ?? [];
    }

    private function books(): float
    {
        return (float) Savings::withoutGlobalScopes()->find($this->savingsId)->ledger_balance;
    }

    // ── movements ────────────────────────────────────────────────────────────

    public function test_a_transfer_baas_did_perform_but_we_never_heard_back_is_finished_exactly_once(): void
    {
        $this->lose('TRF-R1', 'response');
        $this->assertSame('pending', DB::table('savings_transactions')->where('reference', 'TRF-R1')->value('status_id'));

        $report = $this->reconciler()->reconcileMovements(0);

        $this->assertSame('posted', $this->item($report, 'TRF-R1')['result']);
        $this->assertSame('successful', DB::table('savings_transactions')->where('reference', 'TRF-R1')->value('status_id'));
        $this->assertBatchBalanced('TRF-R1');
        $this->assertSame(BaasTransaction::POSTED, BaasTransaction::where('reference', 'TRF-R1')->value('status'));
        $this->assertSame(45_000.00, $this->books());
        $this->assertSame('45000.00', $this->baas->balance(self::ACCOUNT));

        $again = $this->reconciler()->reconcileMovements(0);
        $this->assertSame(0, $again['checked'], 'nothing left to do, and nothing is posted twice');
        $this->assertSame(1, DB::table('journals')->where('batch_ref', 'TRF-R1')->where('type', 'credit')->count());
    }

    public function test_a_transfer_baas_never_received_is_released_back_to_the_customer(): void
    {
        $this->lose('TRF-R2', 'request');
        $this->assertSame(45_000.00, (float) Savings::withoutGlobalScopes()->find($this->savingsId)->available_balance, 'held');

        $report = $this->reconciler()->reconcileMovements(0);

        $this->assertSame('released', $this->item($report, 'TRF-R2')['result']);
        $fresh = Savings::withoutGlobalScopes()->find($this->savingsId);
        $this->assertSame(50_000.00, (float) $fresh->available_balance);
        $this->assertSame(50_000.00, (float) $fresh->ledger_balance);
        $this->assertSame('failed', DB::table('savings_transactions')->where('reference', 'TRF-R2')->value('status_id'));
        $this->assertSame(0, DB::table('journals')->where('batch_ref', 'TRF-R2')->count());
        $this->assertSame(BaasTransaction::FAILED, BaasTransaction::where('reference', 'TRF-R2')->value('status'));
        $this->assertSame('50000.00', $this->baas->balance(self::ACCOUNT));
    }

    public function test_a_movement_baas_has_no_record_of_is_left_waiting_until_it_has_had_time(): void
    {
        config(['baas.reconcile_not_found_after_minutes' => 60]);
        $this->lose('TRF-R3', 'request');

        $report = $this->reconciler()->reconcileMovements(0);

        $this->assertSame('waiting', $this->item($report, 'TRF-R3')['result']);
        $this->assertSame(45_000.00, (float) Savings::withoutGlobalScopes()->find($this->savingsId)->available_balance, 'still held');
    }

    public function test_a_fresh_unknown_row_is_left_to_the_request_that_may_still_be_finishing_it(): void
    {
        $this->lose('TRF-R4', 'response');

        $report = $this->reconciler()->reconcileMovements(10);

        $this->assertSame(0, $report['checked']);
        $this->assertSame(BaasTransaction::UNKNOWN, BaasTransaction::where('reference', 'TRF-R4')->value('status'));
    }

    public function test_an_inbound_credit_that_baas_made_but_we_failed_to_book_is_booked(): void
    {
        $payload = $this->baas->inboundCredit(self::ACCOUNT, '2500.00', 'IN-R5');
        BaasTransaction::create([
            'reference' => 'IN-R5', 'type' => 'inbound_credit', 'account_number' => self::ACCOUNT,
            'amount' => '2500.00', 'status' => BaasTransaction::SUCCEEDED, 'company_id' => $this->tenant->companyId,
            'request' => ['originator_name' => $payload['originator_name']],
        ]);

        $report = $this->reconciler()->reconcileMovements(0);

        $this->assertSame('posted', $this->item($report, 'IN-R5')['result']);
        $this->assertSame(52_500.00, $this->books());
        $this->assertBatchBalanced('IN-R5');
        $this->assertSame(BaasTransaction::POSTED, BaasTransaction::where('reference', 'IN-R5')->value('status'));
    }

    public function test_a_movement_type_with_no_posting_handler_yet_is_flagged_not_guessed(): void
    {
        (new BaasMovements($this->baas))->run(
            ['reference' => 'DBT-R6', 'type' => 'debit', 'account_number' => self::ACCOUNT, 'amount' => '100.00'],
            fn ($g) => $g->debit(self::ACCOUNT, '100.00', 'DBT-R6'),
        );

        $report = $this->reconciler()->reconcileMovements(0);

        $this->assertSame('needs_attention', $this->item($report, 'DBT-R6')['result']);
        $this->assertSame(1, $report['problems']);
        $this->assertSame(BaasTransaction::SUCCEEDED, BaasTransaction::where('reference', 'DBT-R6')->value('status'), 'untouched');
    }

    public function test_every_run_is_recorded(): void
    {
        $this->reconciler()->reconcileMovements(0);

        $run = BaasReconciliationRun::where('kind', 'movements')->latest('id')->first();
        $this->assertNotNull($run->finished_at);
    }

    // ── parity ───────────────────────────────────────────────────────────────

    public function test_matching_books_and_wallet_are_reported_as_a_match(): void
    {
        $this->lose('TRF-P0', 'response');
        $this->reconciler()->reconcileMovements(0);

        $report = $this->reconciler()->checkParity([self::ACCOUNT]);

        $this->assertSame('match', $report['accounts'][0]['status']);
        $this->assertSame(0, $report['problems']);
    }

    public function test_money_in_the_wallet_that_the_books_do_not_have_is_drift(): void
    {
        $this->baas->inboundCredit(self::ACCOUNT, '300.00', 'UNBOOKED-1'); // BaaS credited, nobody told the books

        $report = $this->reconciler()->checkParity([self::ACCOUNT]);

        $row = $report['accounts'][0];
        $this->assertSame('drift', $row['status']);
        $this->assertSame('-300.00', $row['difference'], 'books minus BaaS');
        $this->assertSame(1, $report['problems']);
    }

    public function test_a_difference_explained_by_an_in_flight_movement_is_not_drift(): void
    {
        $this->lose('TRF-P2', 'response'); // wallet debited, books still holding

        $report = $this->reconciler()->checkParity([self::ACCOUNT]);

        $this->assertSame('in_flight', $report['accounts'][0]['status']);
        $this->assertSame(0, $report['problems']);
    }

    public function test_an_account_baas_knows_but_savings_does_not_is_reported(): void
    {
        $report = $this->reconciler()->checkParity(['1234500000']);

        $this->assertSame('missing', $report['accounts'][0]['status']);
        $this->assertSame(1, $report['problems']);
    }

    public function test_the_default_scope_is_the_accounts_baas_has_moved_money_for(): void
    {
        $this->lose('TRF-P4', 'response');
        $this->reconciler()->reconcileMovements(0);

        $report = $this->reconciler()->checkParity();

        $this->assertSame([self::ACCOUNT], array_column($report['accounts'], 'account'));
    }

    public function test_the_master_check_is_skipped_without_a_cash_gl_and_compares_when_set(): void
    {
        $this->assertSame('skipped', $this->reconciler()->checkParity([self::ACCOUNT])['master']['status']);

        // A clean slate: master empty, wallet funded only through the books' own inbound path.
        $baas = new FakeBaasGateway();
        $account = $baas->openAccount('Zed', '0.00', '5555000009');
        $this->app->instance(BaasGateway::class, $baas);
        $this->tenant->savings($this->tenant->borrower(), 'Rex Channels', 0, ['account_number' => $account]);
        app(\App\Services\Baas\InboundCreditPoster::class)->post(['reference' => 'IN-M1', 'account_number' => $account, 'amount' => '700.00']);
        $baas->inboundCredit($account, '700.00', 'IN-M1');
        config(['baas.cash_gl_coa_id' => $this->tenant->gl['10100001']]);

        $master = app(BaasReconciler::class)->checkParity([$account])['master'];

        $this->assertSame('match', $master['status'], json_encode($master));
        $this->assertSame('0.00', $master['difference']);
    }

    public function test_the_command_fails_when_something_needs_a_person(): void
    {
        $this->baas->inboundCredit(self::ACCOUNT, '300.00', 'UNBOOKED-2');
        BaasTransaction::create([
            'reference' => 'TOUCH-1', 'type' => 'debit', 'account_number' => self::ACCOUNT, 'amount' => '1.00',
            'status' => BaasTransaction::POSTED,
        ]);

        $this->artisan('baas:reconcile --parity')->assertExitCode(1);
    }
}

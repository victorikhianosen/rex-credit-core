<?php

namespace Tests\Feature\Baas;

use App\Models\BaasTransaction;
use App\Models\BaasWebhookEvent;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\BaasMovements;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use App\Services\Baas\FakeBaasGateway;
use App\Services\Baas\WebhookVerifier;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\AssertsLedgerInvariants;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\Support\Tenant;
use Tests\TestCase;

class BaasWebhookTest extends TestCase
{
    use AssertsLedgerInvariants;
    use RefreshesTestDatabase;

    private const SECRET = 'whsec_test';
    private const ACCOUNT = '5555000001';

    private FakeBaasGateway $baas;
    private Tenant $tenant;
    private int $savingsId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['baas.webhook_secret' => self::SECRET, 'baas.webhook_tolerance_seconds' => 300]);

        $this->baas = new FakeBaasGateway();
        $this->baas->fundMaster('1000000.00');
        $this->baas->openAccount('Ada Obi', '0.00', self::ACCOUNT);
        $this->app->instance(BaasGateway::class, $this->baas);

        $this->tenant = Tenant::create();
        $this->actingAs($this->tenant->user);
        $borrowerId = $this->tenant->borrower();
        $this->savingsId = $this->tenant->savings($borrowerId, 'Rex Channels', 0, ['account_number' => self::ACCOUNT]);

        // Fund the account through the same path real money takes, so the control GL agrees.
        $this->deliver($this->inbound('FUND-0', '10000.00'))->assertOk();
        $this->assertSame(10_000.00, $this->balance());
    }

    private function deliver(array $payload, ?string $secret = self::SECRET, ?string $signature = null)
    {
        $payload += ['timestamp' => now()->toIso8601String()];
        $raw = json_encode($payload);
        $sig = $signature ?? WebhookVerifier::sign($raw, $secret ?? '');

        return $this->call('POST', '/webhooks/baas', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_BAAS_SIGNATURE' => $sig,
            'HTTP_ACCEPT' => 'application/json',
        ], $raw);
    }

    private function balance(): float
    {
        return (float) Savings::withoutGlobalScopes()->find($this->savingsId)->ledger_balance;
    }

    private function inbound(string $reference, string $amount = '2500.00'): array
    {
        return $this->baas->inboundCredit(self::ACCOUNT, $amount, $reference);
    }

    // ── authenticity ─────────────────────────────────────────────────────────

    public function test_it_refuses_everything_when_no_secret_is_configured(): void
    {
        config(['baas.webhook_secret' => null]);

        $this->deliver($this->inbound('IN-0'), 'x')->assertStatus(503);
        $this->assertSame(10_000.00, $this->balance());
    }

    public function test_a_bad_signature_is_refused_and_books_nothing(): void
    {
        $events = BaasWebhookEvent::count();

        $this->deliver($this->inbound('IN-1'), signature: 'sha256=deadbeef')->assertStatus(401);

        $this->assertSame(10_000.00, $this->balance());
        $this->assertSame($events, BaasWebhookEvent::count(), 'an unauthenticated delivery is not even stored');
    }

    public function test_a_replayed_old_delivery_is_refused(): void
    {
        $payload = $this->inbound('IN-2');
        $payload['timestamp'] = now()->subHour()->toIso8601String();

        $this->deliver($payload)->assertStatus(400);
        $this->assertSame(10_000.00, $this->balance());
    }

    // ── inbound credit ───────────────────────────────────────────────────────

    public function test_an_inbound_credit_is_booked_on_both_sides_and_balances(): void
    {
        $this->deliver($this->inbound('IN-3'))->assertOk()->assertJson(['status' => 'processed']);

        $this->assertSame(12_500.00, $this->balance());
        $this->assertSame('12500.00', $this->baas->balance(self::ACCOUNT), 'wallet at BaaS');
        $this->assertBatchBalanced('IN-3');
        $this->assertTrialBalanceZero($this->tenant->companyId);
        $this->assertControlGlMatchesBalances($this->tenant, 'Rex Channels');
        $this->assertSame(BaasTransaction::POSTED, BaasTransaction::where('reference', 'IN-3')->value('status'));
        $this->assertSame('successful', DB::table('savings_transactions')->where('reference', 'IN-3')->value('status_id'));
    }

    public function test_a_redelivery_does_not_credit_twice(): void
    {
        $payload = $this->inbound('IN-4');

        $this->deliver($payload)->assertOk();
        $this->deliver($payload)->assertOk()->assertJson(['status' => 'duplicate']);

        $this->assertSame(12_500.00, $this->balance());
        $this->assertSame(1, DB::table('savings_transactions')->where('reference', 'IN-4')->count());
        $this->assertSame(2, (int) BaasWebhookEvent::where('reference', 'IN-4')->value('deliveries'));
    }

    public function test_a_credit_for_an_account_we_do_not_have_is_kept_as_failed_and_books_nothing(): void
    {
        $this->baas->openAccount('Ghost', '0.00', '9999000009');
        $payload = $this->baas->inboundCredit('9999000009', '1000.00', 'IN-5');

        $this->deliver($payload)->assertStatus(500);

        $this->assertSame(10_000.00, $this->balance());
        $event = BaasWebhookEvent::where('reference', 'IN-5')->first();
        $this->assertSame('failed', $event->status);
        $this->assertStringContainsString('No savings account', $event->note);
    }

    public function test_a_transfer_from_another_partner_is_booked_as_an_inbound_credit(): void
    {
        $this->deliver([
            'event' => 'internal_transfer',
            'reference' => 'XP-1',
            'source_account_number' => '7000000001',
            'beneficiary_account_number' => self::ACCOUNT,
            'amount' => 750,
            'narration' => 'Invoice 12',
        ])->assertOk();

        $this->assertSame(10_750.00, $this->balance());
        $this->assertBatchBalanced('XP-1');
    }

    public function test_the_echo_of_our_own_transfer_between_our_accounts_books_nothing(): void
    {
        $this->tenant->savings($this->tenant->borrower(), 'Rex Channels', 0, ['account_number' => '5555000002']);

        $this->deliver([
            'event' => 'internal_transfer',
            'reference' => 'OWN-1',
            'source_account_number' => self::ACCOUNT,
            'beneficiary_account_number' => '5555000002',
            'amount' => 100,
        ])->assertOk()->assertJson(['status' => 'ignored']);

        $this->assertSame(10_000.00, $this->balance());
        $this->assertSame(0, DB::table('savings_transactions')->where('reference', 'OWN-1')->count());
    }

    // ── echoes settle unknown movements ──────────────────────────────────────

    public function test_an_echo_settles_a_movement_we_lost_the_answer_to(): void
    {
        $movements = new BaasMovements($this->baas);
        $this->baas->dropResponseNext();
        try {
            $movements->run(
                ['reference' => 'DBT-1', 'type' => 'debit', 'account_number' => self::ACCOUNT, 'amount' => '500.00'],
                fn ($g) => $g->debit(self::ACCOUNT, '500.00', 'DBT-1'),
            );
        } catch (BaasUnknownOutcomeException) {
        }
        $this->assertSame(BaasTransaction::UNKNOWN, BaasTransaction::where('reference', 'DBT-1')->value('status'));

        $this->deliver(['event' => 'post-transaction', 'reference' => 'DBT-1', 'account_number' => self::ACCOUNT, 'direction' => 'debit', 'amount' => 500])
            ->assertOk()->assertJson(['status' => 'processed']);

        $this->assertSame(BaasTransaction::SUCCEEDED, BaasTransaction::where('reference', 'DBT-1')->value('status'));
    }
}

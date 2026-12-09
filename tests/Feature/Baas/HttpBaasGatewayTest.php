<?php

namespace Tests\Feature\Baas;

use App\Services\Baas\BaasMovement;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use App\Services\Baas\HttpBaasGateway;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The wire contract with rexmobileapp's BaaS API, and how each kind of failure is classified. */
class HttpBaasGatewayTest extends TestCase
{
    private const BASE = 'https://baas.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['baas.base_url' => self::BASE, 'baas.api_key' => 'sk_sandbox_abc']);
    }

    private function gateway(): HttpBaasGateway
    {
        return new HttpBaasGateway();
    }

    public function test_it_authenticates_with_the_api_key_and_posts_the_documented_debit_body(): void
    {
        Http::fake([self::BASE . '/*' => Http::response(['status' => 'success', 'data' => ['reference' => 'R1', 'balance_after' => '900.00']])]);

        $movement = $this->gateway()->debit('1000000001', '100.00', 'R1', 'Loan repayment');

        $this->assertSame(BaasMovement::SUCCEEDED, $movement->status);
        $this->assertSame('900.00', $movement->balanceAfter);
        Http::assertSent(function (Request $r) {
            return $r->url() === self::BASE . '/services/virtual-account/post-transaction'
                && $r->hasHeader('Authorization', 'Bearer sk_sandbox_abc')
                && $r['accountNumber'] === '1000000001'
                && $r['transactionType'] === 'DEBIT'
                && $r['amount'] === '100.00'
                && $r['reference'] === 'R1';
        });
    }

    public function test_a_known_refusal_is_a_rejection_carrying_baas_error_code(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error', 'message' => 'Insufficient virtual account balance.', 'error_code' => 'INSUFFICIENT_BALANCE'], 400)]);

        try {
            $this->gateway()->debit('1000000001', '100.00', 'R2');
            $this->fail('expected a rejection');
        } catch (BaasRejectedException $e) {
            $this->assertSame('INSUFFICIENT_BALANCE', $e->errorCode);
        }
    }

    public function test_a_server_error_on_a_money_call_is_an_unknown_outcome_not_a_rejection(): void
    {
        Http::fake(['*' => Http::response('boom', 502)]);

        $this->expectException(BaasUnknownOutcomeException::class);
        $this->gateway()->credit('1000000001', '100.00', 'R3');
    }

    public function test_a_lost_connection_on_a_money_call_is_an_unknown_outcome(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        $this->expectException(BaasUnknownOutcomeException::class);
        $this->gateway()->interbankTransfer('1000000001', '0123456789', '058', 'Ada', '100.00', 'R4', 'Rent');
    }

    public function test_a_2xx_with_an_unreadable_body_is_an_unknown_outcome(): void
    {
        Http::fake(['*' => Http::response('<html>proxy error</html>', 200)]);

        $this->expectException(BaasUnknownOutcomeException::class);
        $this->gateway()->internalTransfer('1000000001', '1000000002', '100.00', 'R5', 'Pay');
    }

    public function test_a_duplicate_reference_that_succeeded_returns_the_original_result(): void
    {
        Http::fake([
            '*post-transaction' => Http::response(['status' => 'error', 'message' => 'dup', 'error_code' => 'DUPLICATE_REFERENCE'], 409),
            '*transactions/status*' => Http::response(['status' => 'success', 'data' => ['reference' => 'R6', 'status' => 'successful']]),
        ]);

        $movement = $this->gateway()->credit('1000000001', '100.00', 'R6');

        $this->assertSame(BaasMovement::SUCCEEDED, $movement->status);
    }

    public function test_a_duplicate_reference_that_failed_is_a_rejection(): void
    {
        Http::fake([
            '*post-transaction' => Http::response(['status' => 'error', 'message' => 'dup', 'error_code' => 'DUPLICATE_REFERENCE'], 409),
            '*transactions/status*' => Http::response(['status' => 'success', 'data' => ['reference' => 'R7', 'status' => 'failed']]),
        ]);

        $this->expectException(BaasRejectedException::class);
        $this->gateway()->credit('1000000001', '100.00', 'R7');
    }

    public function test_a_duplicate_reference_baas_cannot_find_is_unknown(): void
    {
        Http::fake([
            '*post-transaction' => Http::response(['status' => 'error', 'message' => 'dup', 'error_code' => 'DUPLICATE_REFERENCE'], 409),
            '*transactions/status*' => Http::response(['status' => 'error', 'message' => 'nope', 'error_code' => 'TRANSACTION_NOT_FOUND'], 404),
        ]);

        $this->expectException(BaasUnknownOutcomeException::class);
        $this->gateway()->credit('1000000001', '100.00', 'R8');
    }

    public function test_status_lookup_returns_null_when_baas_has_no_such_reference(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error', 'message' => 'nope', 'error_code' => 'TRANSACTION_NOT_FOUND'], 404)]);

        $this->assertNull($this->gateway()->transactionStatus('NOPE'));
    }

    public function test_it_reads_a_wallet_balance_as_a_two_decimal_string(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['account_number' => '1000000001', 'balance' => '1500.5']])]);

        $this->assertSame('1500.50', $this->gateway()->balance('1000000001'));
    }

    public function test_creating_an_account_returns_the_baas_issued_number(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['account_number' => '1000000042', 'account_name' => 'Ada Obi', 'status' => 'active']])]);

        $account = $this->gateway()->createAccount('Ada', 'Obi', 'ada@example.com', '08012345678');

        $this->assertSame('1000000042', $account->accountNumber);
        Http::assertSent(fn (Request $r) => $r['email'] === 'ada@example.com' && $r['first_name'] === 'Ada');
    }
}

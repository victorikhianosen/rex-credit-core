<?php

namespace Tests\Feature\Baas;

use App\Models\BaasTransaction;
use App\Services\Baas\BaasMovements;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use App\Services\Baas\FakeBaasGateway;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

/** The "call" half of reserve -> call -> finalize, against the fake BaaS ledger. */
class BaasMovementsTest extends TestCase
{
    use RefreshesTestDatabase;

    private FakeBaasGateway $baas;
    private BaasMovements $movements;
    private string $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->baas = new FakeBaasGateway();
        $this->baas->fundMaster('1000000.00');
        $this->account = $this->baas->openAccount('Ada Obi', '10000.00');
        $this->movements = new BaasMovements($this->baas);
    }

    private function debit(string $ref, string $amount = '2500.00'): BaasTransaction
    {
        return $this->movements->run(
            ['reference' => $ref, 'type' => 'debit', 'account_number' => $this->account, 'amount' => $amount],
            fn ($g) => $g->debit($this->account, $amount, $ref, 'Repayment'),
        );
    }

    public function test_a_successful_movement_is_recorded_and_the_books_on_both_sides_move(): void
    {
        $tx = $this->debit('REF-1');

        $this->assertSame(BaasTransaction::SUCCEEDED, $tx->status);
        $this->assertSame('7500.00', $this->baas->balance($this->account));
        $this->baas->assertConserved();
    }

    public function test_repeating_a_succeeded_reference_does_not_call_baas_again(): void
    {
        $this->debit('REF-2');
        $before = $this->baas->callsTo('debit');

        $again = $this->debit('REF-2');

        $this->assertSame($before, $this->baas->callsTo('debit'));
        $this->assertSame('7500.00', $this->baas->balance($this->account));
        $this->assertSame(BaasTransaction::SUCCEEDED, $again->status);
        $this->assertSame(1, BaasTransaction::where('reference', 'REF-2')->count());
    }

    public function test_a_rejection_marks_the_row_failed_and_moves_nothing(): void
    {
        try {
            $this->debit('REF-3', '99999.00');
            $this->fail('expected a rejection');
        } catch (BaasRejectedException $e) {
            $this->assertSame('INSUFFICIENT_BALANCE', $e->errorCode);
        }

        $tx = BaasTransaction::where('reference', 'REF-3')->first();
        $this->assertSame(BaasTransaction::FAILED, $tx->status);
        $this->assertSame('INSUFFICIENT_BALANCE', $tx->error_code);
        $this->assertSame('10000.00', $this->baas->balance($this->account));
    }

    public function test_a_failed_reference_can_be_retried_once_the_cause_is_fixed(): void
    {
        try {
            $this->baas->rejectNext('RATE_LIMITED');
            $this->debit('REF-4');
        } catch (BaasRejectedException) {
        }

        $tx = $this->debit('REF-4');

        $this->assertSame(BaasTransaction::SUCCEEDED, $tx->status);
        $this->assertSame(2, $tx->attempts);
        $this->assertSame('7500.00', $this->baas->balance($this->account));
    }

    public function test_a_lost_answer_is_unknown_and_resolves_to_the_single_real_movement(): void
    {
        $this->baas->dropResponseNext();

        try {
            $this->debit('REF-5');
            $this->fail('expected unknown outcome');
        } catch (BaasUnknownOutcomeException) {
        }
        $this->assertSame(BaasTransaction::UNKNOWN, BaasTransaction::where('reference', 'REF-5')->value('status'));
        $this->assertSame('7500.00', $this->baas->balance($this->account), 'BaaS did perform it');

        $tx = $this->debit('REF-5'); // retry under the SAME reference

        $this->assertSame(BaasTransaction::SUCCEEDED, $tx->status);
        $this->assertSame('7500.00', $this->baas->balance($this->account), 'not debited twice');
        $this->baas->assertConserved();
    }

    public function test_a_request_that_never_arrived_is_unknown_then_goes_through_on_retry(): void
    {
        $this->baas->dropRequestNext();

        try {
            $this->debit('REF-6');
        } catch (BaasUnknownOutcomeException) {
        }
        $this->assertSame('10000.00', $this->baas->balance($this->account));

        $tx = $this->debit('REF-6');

        $this->assertSame(BaasTransaction::SUCCEEDED, $tx->status);
        $this->assertSame('7500.00', $this->baas->balance($this->account));
    }

    public function test_resolve_settles_an_unknown_row_from_baas_without_sending_money(): void
    {
        $this->baas->dropResponseNext();
        try {
            $this->debit('REF-7');
        } catch (BaasUnknownOutcomeException) {
        }
        $calls = $this->baas->callsTo('debit');

        $tx = $this->movements->resolve(BaasTransaction::where('reference', 'REF-7')->first());

        $this->assertSame(BaasTransaction::SUCCEEDED, $tx->status);
        $this->assertSame($calls, $this->baas->callsTo('debit'));
    }

    public function test_reusing_a_reference_for_a_different_movement_is_refused(): void
    {
        $this->debit('REF-8', '100.00');

        $this->expectException(\LogicException::class);
        $this->debit('REF-8', '200.00');
    }

    public function test_mark_posted_closes_the_row(): void
    {
        $tx = $this->debit('REF-9');

        $this->movements->markPosted($tx, 77);

        $tx->refresh();
        $this->assertSame(BaasTransaction::POSTED, $tx->status);
        $this->assertSame(77, (int) $tx->savings_transaction_id);
        $this->assertNotNull($tx->posted_at);
    }
}

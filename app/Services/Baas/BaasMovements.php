<?php

namespace App\Services\Baas;

use App\Models\BaasTransaction;
use App\Services\Baas\Exceptions\BaasException;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use Illuminate\Support\Facades\Log;

/**
 * Runs one money movement against BaaS and keeps the baas_transactions audit row in
 * step with what actually happened.
 *
 * This is the "call" half of reserve -> call -> finalize. The caller reserves first
 * (hold on the account), calls run(), and only on a returned `succeeded` row writes
 * its journal, then calls markPosted(). Nothing here opens a DB transaction, and run()
 * must not be called inside one: a rollback would erase the only record of a call
 * that BaaS may already have honoured.
 */
class BaasMovements
{
    public function __construct(private BaasGateway $gateway) {}

    /**
     * @param array{reference:string, type:string, account_number:string, amount:string,
     *              counterparty_account?:?string, counterparty_bank_code?:?string,
     *              company_id?:?int, savings_id?:?int, loan_id?:?int, request?:array} $attrs
     * @param \Closure(BaasGateway):BaasMovement $call
     *
     * @throws BaasRejectedException       BaaS did not move the money (row is `failed`)
     * @throws BaasUnknownOutcomeException no answer; it may have (row is `unknown`)
     */
    public function run(array $attrs, \Closure $call): BaasTransaction
    {
        $tx = $this->begin($attrs);

        if (in_array($tx->status, [BaasTransaction::SUCCEEDED, BaasTransaction::POSTED], true)) {
            return $tx;
        }

        // A previous attempt may have reached BaaS. Ask before sending anything again.
        if ($tx->attempts > 0 && $tx->status !== BaasTransaction::FAILED) {
            $tx = $this->resolve($tx);
            if ($tx->status === BaasTransaction::SUCCEEDED) {
                return $tx;
            }
        }

        $tx->forceFill([
            'status' => BaasTransaction::PENDING,
            'attempts' => $tx->attempts + 1,
            'last_attempt_at' => now(),
        ])->save();

        try {
            $movement = $call($this->gateway);
        } catch (BaasRejectedException $e) {
            $this->fail($tx, $e->errorCode, $e->getMessage());
            throw $e;
        } catch (BaasUnknownOutcomeException $e) {
            $this->unknown($tx, $e->errorCode, $e->getMessage());
            throw $e;
        } catch (BaasException $e) {
            $this->unknown($tx, $e->errorCode, $e->getMessage());
            throw new BaasUnknownOutcomeException($e->getMessage(), $e->errorCode, $e);
        }

        return $this->apply($tx, $movement);
    }

    /**
     * Settle an unknown or stale-pending row by asking BaaS what it recorded for the
     * reference. A reference BaaS has never seen stays as it is: it was not executed,
     * and re-sending the same reference is safe.
     */
    public function resolve(BaasTransaction $tx): BaasTransaction
    {
        try {
            $movement = $this->gateway->transactionStatus($tx->reference);
        } catch (BaasException $e) {
            throw new BaasUnknownOutcomeException("Cannot confirm {$tx->reference}: {$e->getMessage()}", $e->errorCode, $e);
        }

        if ($movement === null) {
            return $tx;
        }

        if ($movement->status === BaasMovement::FAILED) {
            $this->fail($tx, 'FAILED_AT_BAAS', 'BaaS recorded this reference as failed.');
            throw new BaasRejectedException('BaaS recorded this reference as failed.', 'FAILED_AT_BAAS');
        }

        return $this->apply($tx, $movement);
    }

    public function markPosted(BaasTransaction $tx, ?int $savingsTransactionId = null): BaasTransaction
    {
        $tx->forceFill([
            'status' => BaasTransaction::POSTED,
            'savings_transaction_id' => $savingsTransactionId ?? $tx->savings_transaction_id,
            'posted_at' => now(),
        ])->save();

        return $tx;
    }

    // ── internals ────────────────────────────────────────────────────────────

    private function begin(array $attrs): BaasTransaction
    {
        $tx = BaasTransaction::firstOrCreate(
            ['reference' => $attrs['reference']],
            [
                'type' => $attrs['type'],
                'account_number' => $attrs['account_number'],
                'counterparty_account' => $attrs['counterparty_account'] ?? null,
                'counterparty_bank_code' => $attrs['counterparty_bank_code'] ?? null,
                'amount' => $attrs['amount'],
                'company_id' => $attrs['company_id'] ?? null,
                'savings_id' => $attrs['savings_id'] ?? null,
                'loan_id' => $attrs['loan_id'] ?? null,
                'request' => $attrs['request'] ?? null,
                'status' => BaasTransaction::PENDING,
            ]
        );

        // A reference is a promise about exactly one movement. Reusing it for another
        // one is a caller bug that would hand back the wrong result.
        if ($tx->type !== $attrs['type']
            || $tx->account_number !== $attrs['account_number']
            || bccomp((string) $tx->amount, (string) $attrs['amount'], 2) !== 0) {
            throw new \LogicException("Reference {$attrs['reference']} was already used for a different movement.");
        }

        return $tx;
    }

    private function apply(BaasTransaction $tx, BaasMovement $movement): BaasTransaction
    {
        if ($movement->status === BaasMovement::FAILED) {
            $this->fail($tx, 'FAILED_AT_BAAS', 'BaaS reported the movement as failed.', $movement->raw);
            throw new BaasRejectedException('BaaS reported the movement as failed.', 'FAILED_AT_BAAS');
        }

        $succeeded = $movement->status === BaasMovement::SUCCEEDED;
        $tx->forceFill([
            'status' => $succeeded ? BaasTransaction::SUCCEEDED : BaasTransaction::PENDING,
            'response' => $movement->raw ?: null,
            'error_code' => null,
            'error_message' => null,
            'resolved_at' => $succeeded ? now() : null,
        ])->save();

        return $tx;
    }

    private function fail(BaasTransaction $tx, ?string $code, string $message, ?array $raw = null): void
    {
        $tx->forceFill([
            'status' => BaasTransaction::FAILED,
            'error_code' => $code,
            'error_message' => mb_substr($message, 0, 500),
            'response' => $raw ?: $tx->response,
            'resolved_at' => now(),
        ])->save();
    }

    private function unknown(BaasTransaction $tx, ?string $code, string $message): void
    {
        $tx->forceFill([
            'status' => BaasTransaction::UNKNOWN,
            'error_code' => $code,
            'error_message' => mb_substr($message, 0, 500),
        ])->save();

        Log::warning('BaaS movement outcome unknown', ['reference' => $tx->reference, 'type' => $tx->type, 'amount' => (string) $tx->amount]);
    }
}

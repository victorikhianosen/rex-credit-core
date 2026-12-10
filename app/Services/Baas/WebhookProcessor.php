<?php

namespace App\Services\Baas;

use App\Models\BaasTransaction;
use App\Models\BaasWebhookEvent;
use App\Models\Savings;
use App\Services\Baas\Exceptions\BaasException;
use Illuminate\Support\Facades\Log;

/**
 * Turns one verified BaaS delivery into effects on RexCredit's books.
 *
 *   inbound-credit               money arrived from outside   -> book it
 *   internal_transfer            from another BaaS partner    -> book it
 *                                between our own accounts     -> an echo of our own call
 *   post-transaction,
 *   interbank_transfer,
 *   internal_transfer (ours)     echoes of our calls          -> settle a row still unknown
 *
 * Every delivery is stored first. (event, reference) is unique, so a redelivery is
 * recognised and answered without posting again.
 */
class WebhookProcessor
{
    public function __construct(
        private InboundCreditPoster $poster,
        private BaasMovements $movements,
        private LoanCashMovements $loanCash,
    ) {}

    /** @return array{status:string, note?:string} status is processed | ignored | failed | duplicate */
    public function handle(array $payload): array
    {
        $event = (string) ($payload['event'] ?? '');
        $reference = (string) ($payload['reference'] ?? '');
        if ($event === '' || $reference === '') {
            return ['status' => 'failed', 'note' => 'Delivery has no event or reference.'];
        }

        $record = BaasWebhookEvent::firstOrCreate(
            ['event' => $event, 'reference' => $reference],
            ['payload' => $payload, 'status' => 'received'],
        );

        if (! $record->wasRecentlyCreated) {
            $record->increment('deliveries');
            // A delivery that failed before may succeed now (the reconciler also retries it).
            if ($record->status !== 'failed') {
                Log::channel('external')->info('BaaS webhook duplicate — already ' . $record->status, [
                    'event' => $event,
                    'reference' => $reference,
                    'deliveries' => $record->deliveries,
                    'first_processed_at' => $record->processed_at,
                ]);

                return ['status' => 'duplicate'];
            }
        }

        try {
            $result = $this->route($event, $reference, $payload);
        } catch (\Throwable $e) {
            Log::error('BaaS webhook processing threw', ['event' => $event, 'reference' => $reference, 'error' => $e->getMessage()]);
            $result = ['status' => 'failed', 'note' => $e->getMessage()];
        }

        $record->forceFill([
            'status' => $result['status'],
            'note' => isset($result['note']) ? mb_substr($result['note'], 0, 500) : null,
            'processed_at' => $result['status'] === 'failed' ? null : now(),
        ])->save();

        return $result;
    }

    private function route(string $event, string $reference, array $p): array
    {
        return match ($event) {
            'inbound-credit' => $this->inbound($reference, $p['account_number'] ?? '', $p['amount'] ?? 0, $p),
            'internal_transfer' => $this->internalTransfer($reference, $p),
            'post-transaction', 'interbank_transfer' => $this->echo($reference),
            default => ['status' => 'ignored', 'note' => "Unhandled event {$event}."],
        };
    }

    private function internalTransfer(string $reference, array $p): array
    {
        $source = trim((string) ($p['source_account_number'] ?? ''));
        $beneficiary = trim((string) ($p['beneficiary_account_number'] ?? ''));

        // A transfer FROM our own parent/BaaS account (loan disbursement) is always our own
        // call being echoed back, never new money arriving from outside — even though the
        // beneficiary is also one of our own savings accounts, which the check below would
        // otherwise treat as an inbound credit and book a second time.
        if ($source !== '' && $source === (string) config('baas.parent_account')) {
            return $this->echo($reference);
        }

        $weOwn = fn (string $n) => $n !== '' && Savings::withoutGlobalScopes()->where('account_number', trim($n))->exists();

        // Money landed in one of our accounts: credit it. True whether the sender is another
        // partner or another Rex customer — a customer-to-customer transfer still has to reach
        // the beneficiary, so source-is-ours is not reason enough to treat this as a no-op echo.
        if ($weOwn($beneficiary)) {
            return $this->inbound($reference, $beneficiary, $p['amount'] ?? 0, [
                'originator_name' => 'Rex partner transfer',
                'originator_account' => $source,
                'narration' => $p['narration'] ?? null,
            ]);
        }

        // Beneficiary isn't ours but the source is: an echo of an outward transfer RexCredit made.
        if ($weOwn($source)) {
            return $this->echo($reference);
        }

        return ['status' => 'ignored', 'note' => 'Neither account belongs to RexCredit.'];
    }

    private function inbound(string $reference, string $account, mixed $amount, array $p): array
    {
        $r = $this->poster->post([
            'reference' => $reference,
            'account_number' => $account,
            'amount' => $amount,
            'originator_name' => $p['originator_name'] ?? null,
            'originator_account' => $p['originator_account'] ?? null,
            'originator_bank' => $p['originator_bank'] ?? null,
            'narration' => $p['narration'] ?? null,
        ]);

        return match ($r['outcome']) {
            InboundCreditPoster::POSTED => ['status' => 'processed'],
            InboundCreditPoster::DUPLICATE => ['status' => 'ignored', 'note' => $r['message'] ?? 'Already booked.'],
            default => ['status' => 'failed', 'note' => $r['message'] ?? $r['outcome']],
        };
    }

    /** An echo only helps when we are still unsure about that reference. */
    private function echo(string $reference): array
    {
        $tx = BaasTransaction::where('reference', $reference)
            ->whereIn('status', [BaasTransaction::UNKNOWN, BaasTransaction::PENDING])
            ->first();
        if (! $tx) {
            return ['status' => 'ignored', 'note' => 'Echo of a movement already settled.'];
        }

        // Do not trust the payload for money: ask BaaS, then act on the answer.
        try {
            $tx = $this->movements->resolve($tx);
        } catch (BaasException $e) {
            return ['status' => 'failed', 'note' => $e->getMessage()];
        }

        // The disbursement transfer just settled: book the loan immediately instead of
        // waiting for the next scheduled reconciliation sweep.
        if ($tx->type === 'loan_disbursement' && $tx->status === BaasTransaction::SUCCEEDED) {
            $this->loanCash->completeDisbursement((string) ($tx->request['loan_account_number'] ?? ''));
        }

        return ['status' => 'processed', 'note' => 'Settled an unknown movement.'];
    }
}

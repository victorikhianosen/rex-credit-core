<?php

namespace App\Services;

use App\Exceptions\TransactionReversalRefused;
use App\Models\AccountGlMapping;
use App\Models\BillVend;
use App\Models\Savings;
use App\Scopes\CompanyScope;
use App\Services\VirtualAccounts\Adapters\RexAppAdapter;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Staff-initiated reversal of a savings transaction, GL included.
 *
 * The reversal is built from the journal batch that was actually posted for the
 * reference (batch_ref = reference), not from today's GL mappings — bank GLs, fee
 * legs and provider GLs may all have changed since the original posted. Every
 * savings row in the batch becomes an opposite-direction ledger event (which posts
 * its own control GL leg, savings row and balance), and every remaining journal
 * line is posted swapped DR<->CR as an external row, under batch_ref REV-{ref}.
 * The originals are marked status_id = 'reversed'.
 *
 * Deliberately NOT built on JournalService::reverse() (its savings side effect writes
 * a malformed savings row and mutates $savings->balance) or
 * SavingsLedgerService::reverseTransaction() (posts no GL at all).
 *
 * Two entry points:
 *   reversePending()   — Transaction Monitor: a pending / manual_review outward
 *                        transfer or bill vend. Mirrors rexmobileapp's compensate().
 *   reverseCompleted() — Fraud Review: a successful internal (Rex-to-Rex) transfer,
 *                        both legs.
 */
class TransactionReversalService
{
    public const PENDING_STATUSES = ['pending', 'manual_review'];

    public const PENDING_CATEGORIES = ['outward_transfer', 'bills_payment'];

    public const COMPLETED_CATEGORIES = ['internal_transfer'];

    /** A pending row younger than this is still being settled inline / by webhook. */
    public const MIN_PENDING_AGE_MINUTES = 30;

    private const TOLERANCE = 0.01;

    public function __construct(private SavingsLedgerService $ledger) {}

    /**
     * Why a monitor row can't be reversed, or null when it can. Cheap (no provider
     * call, no locks) so the Transaction Monitor can use it per row.
     */
    public static function pendingReversalBlocker(?string $status, ?string $category, $createdAt): ?string
    {
        if (! in_array($status, self::PENDING_STATUSES, true)) {
            return 'Only pending or manual-review transactions can be reversed (status: '.($status ?? 'none').').';
        }

        if (! in_array($category, self::PENDING_CATEGORIES, true)) {
            return 'Transactions of category "'.($category ?? 'none').'" cannot be reversed from this screen.';
        }

        if ($status === 'pending' && $createdAt
            && Carbon::parse($createdAt)->gt(now()->subMinutes(self::MIN_PENDING_AGE_MINUTES))) {
            return 'This transaction is less than '.self::MIN_PENDING_AGE_MINUTES.' minutes old — let the settlement sweep resolve it first.';
        }

        return null;
    }

    /**
     * Reverse a pending / manual_review outward transfer or bill vend.
     *
     * $options: override (bool) — staff confirmed with the provider that the funds
     * did not leave, used when the provider status check is inconclusive;
     * maker_id / maker_name / pending_action_id — recorded on the reversal.
     *
     * @throws TransactionReversalRefused
     */
    public function reversePending(int $transactionId, string $reason, array $options = []): array
    {
        $tx = DB::table('savings_transactions')->where('id', $transactionId)->whereNull('deleted_at')->first();
        $this->assertSameCompany($tx);

        if ($blocker = self::pendingReversalBlocker($tx->status_id, $tx->category, $tx->created_at)) {
            throw new TransactionReversalRefused($blocker);
        }

        // Ask the provider before taking any lock: reversing a transfer that actually
        // left refunds the customer for money that is gone.
        $providerStatus = null;
        if ($tx->category === 'outward_transfer') {
            $providerStatus = $this->providerStatus($tx);

            if ($providerStatus === 'success') {
                throw new TransactionReversalRefused(
                    "The provider reports {$tx->reference} as successful — the money has left and the reconciliation sweep will settle it. It cannot be reversed."
                );
            }

            if ($providerStatus !== 'failed' && empty($options['override'])) {
                throw new TransactionReversalRefused(
                    "The provider could not confirm {$tx->reference} failed (status: {$providerStatus}). Confirm with the provider that the funds did not leave, then reverse with the override."
                );
            }
        }

        return $this->reverseBatch($tx->reference, (int) $tx->company_id, self::PENDING_STATUSES, $reason, $options + [
            'mode' => 'pending',
            'category' => $tx->category,
            'provider_status' => $providerStatus,
        ]);
    }

    /**
     * Reverse a completed internal transfer — sender credited back, receiver debited.
     * Refused when the receiver no longer holds the funds.
     *
     * @throws TransactionReversalRefused
     */
    public function reverseCompleted(string $reference, string $reason, array $options = []): array
    {
        $rows = DB::table('savings_transactions')->where('reference', $reference)->whereNull('deleted_at')->get();
        if ($rows->isEmpty()) {
            throw new TransactionReversalRefused("Transaction with reference {$reference} not found.");
        }
        $this->assertSameCompany($rows->first());

        foreach ($rows as $row) {
            if (! in_array($row->category, self::COMPLETED_CATEGORIES, true)) {
                throw new TransactionReversalRefused(
                    'Only internal (Rex-to-Rex) transfers can be reversed once completed (category: '.($row->category ?? 'none').').'
                );
            }
            if ($row->status_id !== 'successful') {
                throw new TransactionReversalRefused("Transaction {$reference} is {$row->status_id}, not successful — nothing to reverse.");
            }
        }

        return $this->reverseBatch($reference, (int) $rows->first()->company_id, ['successful'], $reason, $options + [
            'mode' => 'completed',
            'category' => $rows->first()->category,
        ]);
    }

    /* ===================================================================== */

    private function reverseBatch(string $reference, int $companyId, array $allowedStatuses, string $reason, array $options): array
    {
        $revRef = 'REV-'.$reference;
        $actor = $this->actor($options);

        $result = DB::transaction(function () use ($reference, $revRef, $companyId, $allowedStatuses, $reason, $options, $actor) {
            // Bills: lock the vend first — the same order rexmobileapp's
            // BillVendService::finalize() takes (vend, then the savings row).
            $vend = null;
            if (($options['category'] ?? null) === 'bills_payment') {
                $vend = DB::table('bill_vends')->where('reference', $reference)->lockForUpdate()->first();
                if ($vend && ! in_array($vend->status, BillVend::UNRESOLVED, true)) {
                    throw new TransactionReversalRefused("The bill vend for {$reference} is already {$vend->status} — it cannot be reversed.");
                }
            }

            $rowIds = DB::table('savings_transactions')
                ->where('reference', $reference)
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->pluck('savings_id', 'id');

            if ($rowIds->isEmpty()) {
                throw new TransactionReversalRefused("Transaction with reference {$reference} not found.");
            }

            // Accounts first (id order, so two reversals can't deadlock), then the rows.
            $accounts = Savings::withoutGlobalScope(CompanyScope::class)
                ->whereIn('id', $rowIds->values()->unique()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $rows = DB::table('savings_transactions')
                ->whereIn('id', $rowIds->keys()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Re-check under the lock: the settlement sweep, a provider webhook or
            // rexmobileapp's finalize may have resolved it since the screen loaded.
            foreach ($rows as $row) {
                if (! in_array($row->status_id, $allowedStatuses, true)) {
                    throw new TransactionReversalRefused(
                        "Transaction {$reference} is now {$row->status_id} — it was resolved by another process and cannot be reversed."
                    );
                }
            }

            if (DB::table('savings_transactions')->where('reference', $revRef)->whereNull('deleted_at')->exists()) {
                throw new TransactionReversalRefused("Transaction {$reference} has already been reversed ({$revRef}).");
            }

            $journals = $this->originalJournals($reference);
            [$events, $externalRows] = $this->buildReversal($reference, $revRef, $reason, $rows, $accounts, $journals, $actor, $companyId);

            $this->ledger->postBatchWithExternalRows($events, $externalRows, [
                'batch_ref' => $revRef,
                'now' => now()->toDateTimeString(),
                'skip_holds' => true,
            ]);

            $reversal = [
                'reversed_at' => now()->toDateTimeString(),
                'reversal_reference' => $revRef,
                'reason' => $reason,
                'requested_by_id' => $actor['maker_id'],
                'requested_by_name' => $actor['maker_name'],
                'executed_by_id' => $actor['user_id'],
                'executed_by_name' => $actor['user_name'],
                'pending_action_id' => $options['pending_action_id'] ?? null,
                'provider_status' => $options['provider_status'] ?? null,
                'override' => ! empty($options['override']),
            ];

            foreach ($rows as $row) {
                DB::table('savings_transactions')
                    ->where('reference', $revRef)
                    ->where('savings_id', $row->savings_id)
                    ->whereNull('reverses_transaction_id')
                    ->orderBy('id')
                    ->limit(1)
                    ->update(['reverses_transaction_id' => $row->id]);

                $data = json_decode($row->data ?? '', true) ?: [];
                $data['reversal'] = ['previous_status' => $row->status_id] + $reversal;

                DB::table('savings_transactions')->where('id', $row->id)->update([
                    'status_id' => 'reversed',
                    'data' => json_encode($data),
                    'updated_at' => now(),
                ]);
            }

            if ($vend) {
                DB::table('bill_vends')->where('id', $vend->id)->update([
                    'status' => 'failed',
                    'message' => "Reversed by staff: {$reason}",
                    'next_requery_at' => null,
                    'resolved_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return [
                'reference' => $reference,
                'reversal_reference' => $revRef,
                'amount' => round(max((float) $rows->first()->debit, (float) $rows->first()->credit), 2),
                'rows_reversed' => $rows->pluck('id')->all(),
                'borrower_id' => (int) $rows->first()->borrower_id,
            ];
        });

        try {
            app(AuditLogService::class)->log([
                'action' => 'transaction_reversed',
                'category' => 'money',
                'severity' => 'critical',
                'subject_type' => 'savings_transaction',
                'subject_id' => $result['rows_reversed'][0] ?? null,
                'message' => "Transaction {$reference} reversed ({$revRef}) — {$reason}",
                'meta' => $result + [
                    'mode' => $options['mode'] ?? null,
                    'category' => $options['category'] ?? null,
                    'provider_status' => $options['provider_status'] ?? null,
                    'override' => ! empty($options['override']),
                    'requested_by' => $actor['maker_name'],
                    'executed_by' => $actor['user_name'],
                    'pending_action_id' => $options['pending_action_id'] ?? null,
                ],
                'company_id' => $companyId,
            ]);
        } catch (\Throwable $e) {
            Log::warning('TransactionReversalService: audit log failed.', ['reference' => $reference, 'error' => $e->getMessage()]);
        }

        return $result;
    }

    private function originalJournals(string $reference): Collection
    {
        $journals = DB::table('journals')
            ->where('batch_ref', $reference)
            ->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['edited', 'reversed']))
            ->orderBy('id')
            ->get();

        if ($journals->isEmpty()) {
            throw new TransactionReversalRefused("No GL postings found for {$reference} — it cannot be reversed automatically.");
        }

        $debit = round((float) $journals->sum('debit_amount'), 2);
        $credit = round((float) $journals->sum('credit_amount'), 2);
        if (abs($debit - $credit) > self::TOLERANCE) {
            throw new TransactionReversalRefused(
                "The GL postings for {$reference} are unbalanced (DR {$debit} / CR {$credit}) — it cannot be reversed automatically."
            );
        }

        return $journals;
    }

    /**
     * Pair each savings row with its control-GL journal line, turn the row into an
     * opposite-direction ledger event, and swap every other line DR<->CR.
     *
     * @return array{0: array, 1: array} [events, externalRows]
     */
    private function buildReversal(
        string $reference,
        string $revRef,
        string $reason,
        Collection $rows,
        Collection $accounts,
        Collection $journals,
        array $actor,
        int $companyId,
    ): array {
        $mappings = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->whereIn('product_id', $accounts->pluck('savings_product_id')->unique()->all())
            ->get()
            ->keyBy('product_id');

        $unmatched = $journals->keyBy('id');
        $events = [];

        foreach ($rows as $row) {
            $account = $accounts->get($row->savings_id);
            $controlGl = $account ? (int) optional($mappings->get($account->savings_product_id))->control_gl : 0;
            if (! $account || ! $controlGl) {
                throw new TransactionReversalRefused("No savings GL mapping for account #{$row->savings_id} — it cannot be reversed automatically.");
            }

            $wasDebit = (float) $row->debit > 0;
            $amount = round((float) ($wasDebit ? $row->debit : $row->credit), 2);
            if ($amount <= 0) {
                throw new TransactionReversalRefused("Savings entry #{$row->id} has no amount — it cannot be reversed automatically.");
            }

            $leg = $unmatched
                ->filter(function ($j) use ($controlGl, $wasDebit, $amount) {
                    $same = (float) ($wasDebit ? $j->debit_amount : $j->credit_amount);
                    $other = (float) ($wasDebit ? $j->credit_amount : $j->debit_amount);

                    return (int) $j->coa_id === $controlGl && abs($same - $amount) < self::TOLERANCE && $other == 0;
                })
                ->sortByDesc(fn ($j) => (int) $j->link_id === (int) $row->savings_id)
                ->first();

            if (! $leg) {
                throw new TransactionReversalRefused(
                    "The GL postings for {$reference} don't match its savings entries (no ".($wasDebit ? 'debit' : 'credit')
                    ." of {$amount} on the savings control GL for account {$account->account_number}) — it cannot be reversed automatically."
                );
            }
            $unmatched->forget($leg->id);

            // The reversal debits this account: refuse rather than push it into overdraft.
            if (! $wasDebit && (float) $account->available_balance + self::TOLERANCE < $amount) {
                throw new TransactionReversalRefused(sprintf(
                    'Account %s has only ₦%s available — it cannot cover the ₦%s debit needed to reverse %s.',
                    $account->account_number,
                    number_format((float) $account->available_balance, 2),
                    number_format($amount, 2),
                    $reference
                ));
            }

            $events[] = [
                'company_id' => (int) $row->company_id,
                'branch_id' => (int) ($row->branch_id ?? $account->branch_id),
                'borrower_id' => (int) $row->borrower_id,
                'savings_id' => (int) $row->savings_id,
                'direction' => $wasDebit ? 'credit' : 'debit',
                'amount' => $amount,
                'transaction_time' => now()->toTimeString(),
                'narration' => "Reversal of {$reference}",
                'description' => "Reversal of {$reference} — {$reason}",
                'reference' => $revRef,
                'link_id' => (int) $row->savings_id,
                'link_type' => 'savings',
                'skip_second_leg' => true,
                'skip_overdraft' => true,
                'apply_holds' => false,
                'status_id' => 'successful',
                'category' => $row->category,
                'provider' => $row->provider,
                'posted_by_user_id' => $actor['user_id'],
                'posted_by_name' => $actor['user_name'],
                'data' => [
                    'reversal_of' => (int) $row->id,
                    'reversal_of_reference' => $reference,
                    'reason' => $reason,
                    'requested_by' => $actor['maker_name'],
                ],
            ];
        }

        $businessDate = business_date($companyId);
        $journalDate = $businessDate ? Carbon::parse($businessDate)->toDateString() : now()->toDateString();

        $externalRows = $unmatched->map(fn ($j) => [
            'coa_id' => (int) $j->coa_id,
            'type' => (float) $j->debit_amount > 0 ? 'credit' : 'debit',
            'debit_amount' => (float) $j->credit_amount,
            'credit_amount' => (float) $j->debit_amount,
            'narration' => "Reversal of {$reference}",
            'description' => 'Reversal of '.$j->description,
            'journal_date' => $journalDate,
            'company_id' => (int) $j->company_id,
            'branch_id' => (int) $j->branch_id,
            'link_id' => (int) $j->link_id,
            'link_type' => $j->link_type,
            'batch_ref' => $revRef,
            'status' => 'approved',
            'posted_by_user_id' => $actor['user_id'],
            'posted_by_name' => $actor['user_name'],
            'created_at' => now(),
            'updated_at' => now(),
        ])->values()->all();

        return [$events, $externalRows];
    }

    /** success | failed | processing | unknown */
    private function providerStatus(object $tx): string
    {
        // CIP (CoralPay) has no status query wired into rexcore.
        if ($tx->provider === 'cip') {
            return 'unknown';
        }

        try {
            return (string) (app(RexAppAdapter::class)->queryTransferStatus($tx->reference)['status'] ?? 'unknown');
        } catch (\Throwable $e) {
            Log::warning('TransactionReversalService: provider status check failed.', ['reference' => $tx->reference, 'error' => $e->getMessage()]);

            return 'unknown';
        }
    }

    private function assertSameCompany(?object $tx): void
    {
        $companyId = auth()->user()?->company_id;

        if (! $tx || $companyId === null || (int) $tx->company_id !== (int) $companyId) {
            throw new TransactionReversalRefused('Transaction not found.');
        }
    }

    private function actor(array $options): array
    {
        $user = auth()->user();
        $userName = $user ? (trim(($user->first_name ?? '').' '.($user->last_name ?? '')) ?: ($user->email ?? 'user#'.$user->id)) : 'system';

        return [
            'user_id' => $user?->id,
            'user_name' => $userName,
            'maker_id' => $options['maker_id'] ?? $user?->id,
            'maker_name' => $options['maker_name'] ?? $userName,
        ];
    }
}

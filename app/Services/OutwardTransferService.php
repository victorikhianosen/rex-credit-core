<?php

namespace App\Services;

use App\Events\TransferSucceeded;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\BaasTransaction;
use App\Models\Savings;
use App\Services\Baas\BaasMovements;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use App\Services\Baas\Exceptions\TransferInProgressException;
use App\Services\VirtualAccounts\VirtualAccountService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OutwardTransferService
{
    public function __construct(
        private VirtualAccountService $virtualAccounts,
        private SavingsLedgerService  $ledger,
    ) {}

    /**
     * Execute an outward bank transfer in three committed phases so that
     * the non-reversible provider call never sits inside an open DB transaction.
     *
     * Phase 1 — Reserve  (DB transaction, commits)
     *   Lock savings row → balance check → debit available_balance →
     *   write savings_transaction(status: pending).
     *
     * Phase 2 — Transfer  (no DB transaction)
     *   Call payment provider with the pre-generated reference.
     *
     * Phase 3 — Finalize or Compensate  (DB transaction, commits)
     *   Success → update row to successful + post GL journal.
     *   Failure → update row to failed + credit balance back.
     *
     * Idempotency: pass a stable $reference so retries skip Phase 2 when a
     * successful row already exists for that reference.
     *
     * Returns ['reference', 'new_balance', 'transfer_result', 'idempotent'].
     *
     * @throws \RuntimeException on balance/GL/provider failures or in-flight collision
     */
    public function execute(
        Savings  $savings,
        Borrower $borrower,
        string   $recipientCode,
        float    $amount,
        string   $narration   = 'Outward Transfer',
        ?string  $reference   = null,
        array    $receiver    = [],
    ): array {
        $transferRef = $reference ?? ('TRF-' . strtoupper(Str::random(16)));

        // GL mapping is read-only — look it up once before any transaction.
        $mapping = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();

        if (! $mapping || ! $mapping->bank_gl) {
            throw new \RuntimeException(
                "No GL mapping found for savings product {$savings->savings_product_id}."
            );
        }

        Log::info('OutwardTransferService: executing transfer', [
            'borrower_id'    => $borrower->id,
            'savings_id'     => $savings->id,
            'amount'         => $amount,
            'recipient_code' => $recipientCode,
            'reference'      => $transferRef,
        ]);

        //if amount is too large block it
        if ($amount > config('services.rex_app.max_transfer_amount', 10000)) {
            //log the person tryong to transfer above the limit
            Log::warning('OutwardTransferService: transfer amount exceeds limit', [
                'borrower_id' => $borrower->id,
                'savings_id'  => $savings->id,
                'amount'      => $amount,
                'limit'       => config('rex_app.max_transfer_amount', 10000),
            ]);
            throw new \RuntimeException(
                "We are not LIVE yet. Transfer amount exceeds the maximum limit of ₦" . number_format(config('rex_app.max_transfer_amount', 10000), 2) . "."
            );
        }

        // ── Fast idempotency pre-check (no lock needed) ──────────────────────
        // A successful row means a previous call completed. Return immediately
        // without touching the provider.
        $existing = DB::table('savings_transactions')
            ->where('reference', $transferRef)
            ->whereNull('deleted_at')
            ->first();

        if ($existing && $existing->status_id === 'successful') {
            Log::info('OutwardTransferService: idempotent return', ['reference' => $transferRef]);
            $refreshed = Savings::withoutGlobalScopes()->find($savings->id);
            return [
                'reference'   => $transferRef,
                'new_balance' => (float) ($refreshed->available_balance ?? 0),
                'idempotent'  => true,
            ];
        }

        // ── Phase 1: Reserve ─────────────────────────────────────────────────
        // Debit the balance and write the pending marker inside one committed
        // transaction. After this commits, the balance is reduced and no
        // concurrent call can slip through.
        $pendingId = DB::transaction(function () use ($savings, $borrower, $amount, $narration, $transferRef) {
            $locked = Savings::withoutGlobalScopes()->lockForUpdate()->find($savings->id);
            if (! $locked) {
                throw new \RuntimeException('Savings account not found.');
            }

            // Under the lock, re-check for an in-flight pending row.
            // Two concurrent calls with the same reference both pass the pre-check
            // above, but only one can win the lock and insert; the second finds
            // the pending row here and is rejected.
            $inFlight = DB::table('savings_transactions')
                ->where('reference', $transferRef)
                ->where('status_id', 'pending')
                ->whereNull('deleted_at')
                ->first();

            if ($inFlight) {
                // BaaS has the reference and its outcome is unknown (or it succeeded but
                // finalizing failed): resume that transfer. The balance is already held,
                // so do not debit again; Phase 2 asks BaaS what became of the reference
                // before it would ever send anything.
                $resumable = BaasTransaction::where('reference', $transferRef)
                    ->whereIn('status', [BaasTransaction::UNKNOWN, BaasTransaction::SUCCEEDED])
                    ->exists();

                if ($resumable) {
                    return (int) $inFlight->id;
                }

                throw new \RuntimeException(
                    "Transfer {$transferRef} is already in progress. " .
                    "Please wait and check your balance before retrying."
                );
            }

            $balance = (float) $locked->available_balance;
            if ($balance < $amount) {
                throw new \RuntimeException(sprintf(
                    'Insufficient balance. Available: ₦%s, Required: ₦%s.',
                    number_format($balance, 2),
                    number_format($amount, 2)
                ));
            }

            // Debit the balance now — before the provider call — so the
            // customer cannot spend the same funds in a concurrent transfer.
            $newBalance = $balance - $amount;

            Savings::withoutBalanceGuard(function () use ($locked, $newBalance) {
                $locked->update([
                    'available_balance' => $newBalance,
                ]);
            });

            // Write the pending marker directly. DB::table bypasses model events
            // so no secondary hooks fire. status_id = 'pending' acts as the
            // durable in-flight lock that survives server restarts.
            
            return DB::table('savings_transactions')->insertGetId([
                'savings_id'              => $locked->id,
                'borrower_id'             => $locked->borrower_id,
                'company_id'              => $locked->company_id,
                'branch_id'               => $locked->branch_id,
                'reference'               => $transferRef,
                'transaction_amount'      => $amount,
                'debit'                   => $amount,
                'credit'                  => 0,
                'transaction_date'        => now()->toDateString(),
                'transaction_time'        => now()->toTimeString(),
                'transaction_type'        => 'debit',
                'transaction_description' => $narration. ' - ' . $transferRef,
                'balance'                 => $newBalance,
                'balance_after'           => $newBalance,
                'status_id'               => 'pending',
                'category'                => 'outward_transfer',
                'created_at'              => now(),
                'updated_at'              => now(),
            ]);
        });

        // ── Phase 2: Transfer ────────────────────────────────────────────────
        // The non-reversible external call. No DB transaction is open here so
        // no lock is held during the network round-trip.
        try {
            $transferResult = $this->virtualAccounts->sendMoney([
                'amount'         => $amount,
                'recipient_code' => $recipientCode,
                'reason'         => $narration,
                'borrower_id'    => $borrower->id,
                'reference'      => $transferRef,
                'source_account' => $savings->account_number,
                'savings_id'     => $savings->id,
                'company_id'     => $savings->company_id,
            ]);
        } catch (BaasUnknownOutcomeException $e) {
            // The money may have left. Compensating would credit the customer back for a
            // transfer that went through, so keep the hold and the pending row, and let a
            // retry with this reference (or the reconciler) settle it.
            Log::warning('OutwardTransferService: BaaS outcome unknown, balance kept on hold', [
                'reference' => $transferRef,
                'error'     => $e->getMessage(),
            ]);
            throw new TransferInProgressException($transferRef, $e);
        } catch (\Throwable $e) {
            Log::error('OutwardTransferService: provider exception', [
                'reference' => $transferRef,
                'error'     => $e->getMessage(),
            ]);
            $this->compensate($pendingId, $savings->id, $amount, $transferRef, $e->getMessage());
            throw $e;
        }

        Log::info('OutwardTransferService: provider response', ['result' => $transferResult]);

        $status = strtolower((string) ($transferResult['data']['status'] ?? 'failed'));
        if (isset($transferResult['error']) || $status === 'failed') {
            $reason = $transferResult['data']['message']
                ?? ($transferResult['error'] ?? 'Transfer failed.');
            $this->compensate($pendingId, $savings->id, $amount, $transferRef, $reason);
            throw new \RuntimeException($reason);
        }

        // Provider may return its own reference (e.g. NIBSS tranUniqRefNo).
        // Use that for the final record so the reference traces back to NIBSS.
        $finalRef = $transferResult['data']['reference'] ?? $transferRef;

        // ── Phase 3: Finalize ────────────────────────────────────────────────
        // Update the pending row and write the GL journal inside one committed
        // transaction. If this transaction fails (e.g. DB constraint), the
        // balance was already debited — log critical and let the caller retry
        // (the pending row and idempotency key keep the retry safe).
        try {
            $result = $this->finalize(
                $pendingId, $savings, $finalRef, $transferRef,
                $amount, $narration, $mapping, $transferResult,
            );
        } catch (\Throwable $e) {
            // Provider succeeded but our DB finalization failed.
            // Money has left — do NOT compensate (that would incorrectly credit
            // the balance back for a transfer that went through).
            // Log critical so ops can manually reconcile.
            Log::critical('OutwardTransferService: FINALIZATION FAILED after successful transfer — manual reconciliation required', [
                'pending_tx_id'  => $pendingId,
                'reference'      => $transferRef,
                'final_ref'      => $finalRef,
                'savings_id'     => $savings->id,
                'borrower_id'    => $borrower->id,
                'amount'         => $amount,
                'error'          => $e->getMessage(),
            ]);
            throw new \RuntimeException(
                "Transfer completed at provider but our records could not be updated ({$e->getMessage()}). " .
                "Reference: {$finalRef}. Please contact support — do not retry."
            );
        }

        // Phase 3 committed — fire event outside the transaction so any listener
        // failure cannot roll back the already-committed transfer record.
        // SendTransferPushNotification listener handles all channels (push, email,
        // SMS, WhatsApp) via TransactionNotificationService respecting borrower prefs.
        $receiverName = $receiver['name'] ?? ($transferResult['data']['receiver_name'] ?? '');
        $receiverBank = $receiver['bank'] ?? ($transferResult['data']['receiver_bank'] ?? '');

        event(new TransferSucceeded(
            savings:              $savings,
            borrower:             $borrower,
            amount:               $amount,
            finalRef:             $finalRef,
            savingsTransactionId: $pendingId,
            receiverName:         $receiverName,
            receiverBank:         $receiverBank,
        ));

        return $result;
    }

    /**
     * Phase 3: promote the pending row to successful and post the journal, in one
     * transaction. Public callers go through execute() or settleFromBaas().
     *
     * @return array{reference:string,new_balance:float,transfer_result:array,idempotent:bool}
     */
    private function finalize(
        int $pendingId,
        Savings $savings,
        string $finalRef,
        string $transferRef,
        float $amount,
        string $narration,
        AccountGlMapping $mapping,
        array $transferResult,
    ): array {
        return DB::transaction(function () use (
            $pendingId, $savings, $finalRef, $transferRef,
            $amount, $narration, $mapping, $transferResult,
        ) {
                // Promote the pending row to successful.
                DB::table('savings_transactions')
                    ->where('id', $pendingId)
                    ->update([
                        'status_id'  => 'successful',
                        'data'       => json_encode([
                            //i need sender and receiver details in the transaction data for reconciliation and reporting
                            'sender_name' => $savings->account_name,
                            'sender_account' => $savings->account_number,
                            'sender_bank' => config('services.rex_app.bank_name', 'Rex'),
                            'receiver_name'    =>  $transferResult['data']['beneficiary']['account_name']    ?? null,
                            'receiver_account' => $transferResult['data']['beneficiary']['account_number'] ?? null,
                            'receiver_bank'    => $transferResult['data']['beneficiary']['bank_name']  ?? null,
                            'provider_response' => $transferResult,
                            'provider_reference' => $transferResult['data']['reference'] ?? null,
                        ]),
                        'reference'  => $finalRef,
                        'updated_at' => now(),
                    ]);
                
                    // Sync ledger_balance to available_balance (Phase 1 only debited available_balance).
                    $refreshed = Savings::withoutGlobalScopes()->find($savings->id);
                    Savings::withoutBalanceGuard(function () use ($refreshed) {
                        $refreshed->update([
                            'ledger_balance' => $refreshed->available_balance,
                        ]);
                    });


                $journalDate = now()->toDateString();
                //include name and account number in the narration for better traceability in the GL and audit logs
                $description = "{$finalRef} - transfer from {$savings->account_number} ({$narration})";

                // Post both GL legs for outward transfer (double-entry):
                //   DEBIT  control_gl  — reduces savings liability (what bank owes customer)
                //   CREDIT bank_gl     — reduces bank cash/clearing account
                //
                // skip_savings_update: balance was already debited in Phase 1
                // skip_second_leg:     bank_gl leg is supplied as an explicit external row
                // skip_transaction:    we are already inside this DB::transaction; avoid nesting
                $this->ledger->postBatchWithExternalRows(
                    [[
                        'savings_id'          => $savings->id,
                        'borrower_id'         => $savings->borrower_id,
                        'direction'           => 'debit',
                        'amount'              => $amount,
                        'narration'           => $narration,
                        'description'         => $description,
                        'reference'           => $finalRef,
                        'transaction_date'    => $journalDate,
                        'transaction_time'    => now()->toTimeString(),
                        'company_id'          => $savings->company_id,
                        'branch_id'           => $savings->branch_id,
                        'link_id'             => $savings->id,
                        'link_type'           => 'savings',
                        'skip_savings_update' => true,
                        'skip_second_leg'     => true,
                        'status_id'           => 'successful',
                    ]],
                    [[
                        'coa_id'        => (int) $mapping->bank_gl,
                        'type'          => 'credit',
                        'debit_amount'  => 0,
                        'credit_amount' => $amount,
                        'narration'     => $narration,
                        'journal_date'  => $journalDate,
                        'description'   => $description,
                        'company_id'    => $savings->company_id,
                        'branch_id'     => $savings->branch_id,
                        'link_id'       => $savings->id,
                        'link_type'     => 'savings',
                        'batch_ref'     => $finalRef,
                        'status'        => 'approved',
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]],
                    [
                        'batch_ref'        => $finalRef,
                        'skip_transaction' => true,
                    ],
                );

                // Same commit as the journal: BaaS-side record and books now agree.
                if ($baasTx = BaasTransaction::where('reference', $transferRef)->where('status', BaasTransaction::SUCCEEDED)->first()) {
                    app(BaasMovements::class)->markPosted($baasTx, $pendingId);
                }

               
                return [
                    'reference'       => $finalRef,
                    'new_balance'     => (float) ($refreshed->available_balance ?? 0),
                    'transfer_result' => $transferResult,
                    'idempotent'      => false,
                ];
        });
    }

    /**
     * Complete a held transfer whose BaaS side is known to have succeeded (the reconciler
     * and webhook echoes call this). Writes the journal exactly once; safe to call twice.
     */
    public function settleFromBaas(BaasTransaction $baasTx): bool
    {
        if (! in_array($baasTx->status, [BaasTransaction::SUCCEEDED], true)) {
            return false;
        }

        $pending = DB::table('savings_transactions')
            ->where('reference', $baasTx->reference)
            ->where('status_id', 'pending')
            ->whereNull('deleted_at')
            ->first();
        if (! $pending) {
            return false;
        }

        $savings = Savings::withoutGlobalScopes()->find($pending->savings_id);
        $mapping = $savings ? AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first() : null;
        if (! $savings || ! $mapping || ! $mapping->bank_gl) {
            Log::critical('OutwardTransferService: cannot settle held transfer, savings or GL mapping missing', ['reference' => $baasTx->reference]);

            return false;
        }

        $this->finalize(
            (int) $pending->id,
            $savings,
            $baasTx->reference,
            $baasTx->reference,
            (float) $pending->debit,
            (string) ($baasTx->request['narration'] ?? 'Outward Transfer'),
            $mapping,
            ['data' => ['status' => 'success', 'reference' => $baasTx->reference, 'settled_by' => 'reconciler']],
        );

        return true;
    }

    /**
     * Give a held transfer's money back because BaaS never performed it.
     */
    public function releaseHold(string $reference, string $reason): bool
    {
        $pending = DB::table('savings_transactions')
            ->where('reference', $reference)
            ->where('status_id', 'pending')
            ->whereNull('deleted_at')
            ->first();
        if (! $pending) {
            return false;
        }

        $this->compensate((int) $pending->id, (int) $pending->savings_id, (float) $pending->debit, $reference, $reason);

        return true;
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Reverse a Phase-1 reservation: mark the pending row as failed and
     * credit the amount back to the customer's available balance.
     *
     * Wrapped in try/catch so a compensation failure is logged critically
     * without swallowing the original exception.
     */
    private function compensate(
        int    $pendingId,
        int    $savingsId,
        float  $amount,
        string $reference,
        string $reason,
    ): void {
        try {
            DB::transaction(function () use ($pendingId, $savingsId, $amount) {
                DB::table('savings_transactions')
                    ->where('id', $pendingId)
                    ->update(['status_id' => 'failed', 'updated_at' => now()]);

                $savings = Savings::withoutGlobalScopes()->lockForUpdate()->find($savingsId);
                if ($savings) {
                    Savings::withoutBalanceGuard(function () use ($savings, $amount) {
                        $savings->update([
                            'available_balance' => $savings->available_balance + $amount,
                        ]);
                    });
                }
            });

            Log::warning('OutwardTransferService: transfer compensated — balance credited back', [
                'reference' => $reference,
                'amount'    => $amount,
                'reason'    => $reason,
            ]);
        } catch (\Throwable $ce) {
            Log::critical('OutwardTransferService: COMPENSATION FAILED — manual reconciliation required', [
                'reference'          => $reference,
                'savings_id'         => $savingsId,
                'amount'             => $amount,
                'original_reason'    => $reason,
                'compensation_error' => $ce->getMessage(),
            ]);
        }
    }
}

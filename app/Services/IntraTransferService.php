<?php

namespace App\Services;

use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Intra-bank transfer: debit sender, credit beneficiary, post balanced GL entries.
 *
 * GL double-entry per transfer of ₦X:
 *   DR  sender's savings control GL            X   (via sender debit event, first leg)
 *   CR  internal_transfer_suspense_gl          X   (sender event, second leg)
 *   DR  internal_transfer_suspense_gl          X   (beneficiary event, second leg)
 *   CR  beneficiary's savings control GL       X   (via bene credit event, first leg)
 * Net suspense = 0.  Total DR = Total CR = X.
 */
class IntraTransferService
{
    public function __construct(private readonly SavingsLedgerService $ledger) {}

    /**
     * Execute an intra-bank transfer.
     *
     * @param  Savings  $sender       Fully-loaded sender savings row.
     * @param  Savings  $beneficiary  Fully-loaded beneficiary savings row.
     * @param  float    $amount       Positive amount in Naira.
     * @param  string   $reference    Caller-chosen unique key (idempotency guard).
     * @param  string   $narration    Optional transfer note (max 150 chars).
     *
     * @throws \RuntimeException on validation failure.
     */
    public function transfer(
        Savings $sender,
        Savings $beneficiary,
        float $amount,
        string $reference,
        string $narration = '',
    ): void {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Transfer amount must be positive.');
        }

        if ($sender->id === $beneficiary->id) {
            throw new \RuntimeException('Cannot transfer to the same account.');
        }

        // Fast idempotency check (outside lock — avoids lock starvation on retries).
        if ($this->senderTxExists($reference, $sender->id)) {
            return;
        }

        DB::transaction(function () use ($sender, $beneficiary, $amount, $reference, $narration) {
            // Lock both rows in a consistent order (lower id first) to prevent deadlocks.
            $ids = collect([$sender->id, $beneficiary->id])->sort()->values()->all();
            $locked = Savings::withoutGlobalScopes()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->orderBy('id')
                ->get()
                ->keyBy('id');

            $senderLocked = $locked[$sender->id]
                ?? throw new \RuntimeException('Sender account not found.');
            $beneLocked   = $locked[$beneficiary->id]
                ?? throw new \RuntimeException('Beneficiary account not found.');

            // Validate under lock.
            if (strtolower((string) $senderLocked->status) !== 'active') {
                throw new \RuntimeException('Sender account is not active.');
            }
            if (strtolower((string) $beneLocked->status) !== 'active') {
                throw new \RuntimeException('Beneficiary account is not active.');
            }
            if ((float) $senderLocked->available_balance < $amount) {
                throw new \RuntimeException('Insufficient balance.');
            }

            // Idempotency check under lock (guards against concurrent identical requests).
            if ($this->senderTxExists($reference, $senderLocked->id)) {
                return;
            }

            $senderGl = $this->glMap($senderLocked);
            $beneGl   = $this->glMap($beneLocked);

            // Prefer internal_transfer_suspense_gl; fall back to bank_gl (clearing).
            $suspenseId = (int) ($senderGl->internal_transfer_suspense_gl
                ?? $beneGl->internal_transfer_suspense_gl
                ?? $senderGl->bank_gl
                ?? $beneGl->bank_gl
                ?? throw new \RuntimeException(
                    'No suspense GL configured for product ' . $senderLocked->savings_product_id .
                    '. Set internal_transfer_suspense_gl on account_gl_mappings.'
                ));

            $now       = now();
            $beneRef   = 'B-' . $reference;
            $senderName = $senderLocked->account_name ?: 'Unknown';
            $beneName   = $beneLocked->account_name   ?: 'Unknown';
            $rexBank    = config('baas.rex_bank_name', 'Rex Microfinance Bank');

            $this->ledger->postBatch([
                // ── Sender debit ──────────────────────────────────────────────
                [
                    'company_id'        => $senderLocked->company_id,
                    'branch_id'         => $senderLocked->branch_id,
                    'borrower_id'       => $senderLocked->borrower_id,
                    'savings_id'        => $senderLocked->id,
                    'direction'         => 'debit',
                    'amount'            => $amount,
                    'second_leg_coa_id' => $suspenseId,
                    'transaction_date'  => $now->toDateString(),
                    'transaction_time'  => $now->toTimeString(),
                    'reference'         => $reference,
                    'description'       => "Transfer to {$beneName}",
                    'narration'         => $narration ?: "Intra transfer to {$beneLocked->account_number}",
                    'category'          => 'intra_transfer',
                    'channel'           => 'web',
                    'status_id'         => 'successful',
                    'link_id'           => $senderLocked->id,
                    'link_type'         => 'savings',
                    'data' => [
                        'transfer_reference' => $reference,
                        'sender_name'        => $senderName,
                        'sender_account'     => $senderLocked->account_number,
                        'sender_bank'        => $rexBank,
                        'receiver_name'      => $beneName,
                        'receiver_account'   => $beneLocked->account_number,
                        'receiver_bank'      => $rexBank,
                    ],
                ],

                // ── Beneficiary credit ────────────────────────────────────────
                [
                    'company_id'        => $beneLocked->company_id,
                    'branch_id'         => $beneLocked->branch_id,
                    'borrower_id'       => $beneLocked->borrower_id,
                    'savings_id'        => $beneLocked->id,
                    'direction'         => 'credit',
                    'amount'            => $amount,
                    'second_leg_coa_id' => $suspenseId,
                    'transaction_date'  => $now->toDateString(),
                    'transaction_time'  => $now->toTimeString(),
                    'reference'         => $beneRef,
                    'description'       => "Transfer from {$senderName}",
                    'narration'         => "Intra transfer from {$senderLocked->account_number}",
                    'category'          => 'intra_transfer',
                    'channel'           => 'web',
                    'status_id'         => 'successful',
                    'apply_holds'       => true,
                    'link_id'           => $beneLocked->id,
                    'link_type'         => 'savings',
                    'data' => [
                        'transfer_reference' => $reference,
                        'sender_name'        => $senderName,
                        'sender_account'     => $senderLocked->account_number,
                        'sender_bank'        => $rexBank,
                        'receiver_name'      => $beneName,
                        'receiver_account'   => $beneLocked->account_number,
                        'receiver_bank'      => $rexBank,
                    ],
                ],
            ], [
                'batch_ref' => 'INTRA-' . $reference,
                'now'       => $now->toDateTimeString(),
            ]);
        });
    }

    /**
     * Debit leg only, for a transfer whose beneficiary is at another bank (so there is
     * no local savings row to credit). Call only after BaaS has confirmed the money
     * actually moved — this just mirrors that into the local books.
     *
     * @throws \RuntimeException on validation failure.
     */
    public function debitForExternalTransfer(
        Savings $sender,
        float $amount,
        string $reference,
        string $narration,
        string $beneficiaryName,
    ): void {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Transfer amount must be positive.');
        }

        if ($this->senderTxExists($reference, $sender->id)) {
            return;
        }

        DB::transaction(function () use ($sender, $amount, $reference, $narration, $beneficiaryName) {
            $senderLocked = Savings::withoutGlobalScopes()
                ->whereKey($sender->id)
                ->lockForUpdate()
                ->first() ?? throw new \RuntimeException('Sender account not found.');

            if ($this->senderTxExists($reference, $senderLocked->id)) {
                return;
            }

            $senderGl = $this->glMap($senderLocked);
            $suspenseId = (int) ($senderGl->outward_transfer_suspense_gl
                ?? $senderGl->bank_gl
                ?? throw new \RuntimeException(
                    'No suspense GL configured for product ' . $senderLocked->savings_product_id .
                    '. Set outward_transfer_suspense_gl on account_gl_mappings.'
                ));

            $now = now();

            $this->ledger->postBatch([
                [
                    'company_id'        => $senderLocked->company_id,
                    'branch_id'         => $senderLocked->branch_id,
                    'borrower_id'       => $senderLocked->borrower_id,
                    'savings_id'        => $senderLocked->id,
                    'direction'         => 'debit',
                    'amount'            => $amount,
                    'second_leg_coa_id' => $suspenseId,
                    'transaction_date'  => $now->toDateString(),
                    'transaction_time'  => $now->toTimeString(),
                    'reference'         => $reference,
                    'description'       => "Transfer to {$beneficiaryName}",
                    'narration'         => $narration ?: "Transfer to {$beneficiaryName}",
                    'category'          => 'interbank_transfer',
                    'channel'           => 'web',
                    'status_id'         => 'successful',
                    'link_id'           => $senderLocked->id,
                    'link_type'         => 'savings',
                    'data' => [
                        'transfer_reference' => $reference,
                        'receiver_name'      => $beneficiaryName,
                    ],
                ],
            ], [
                'batch_ref' => 'INTERBANK-' . $reference,
                'now'       => $now->toDateTimeString(),
            ]);
        });
    }

    private function glMap(Savings $savings): AccountGlMapping
    {
        $map = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();

        if (! $map) {
            throw new \RuntimeException(
                "No GL mapping for savings product {$savings->savings_product_id}."
            );
        }

        return $map;
    }

    private function senderTxExists(string $reference, int $savingsId): bool
    {
        return SavingsTransaction::withoutGlobalScopes()
            ->where('reference', $reference)
            ->where('savings_id', $savingsId)
            ->whereNull('deleted_at')
            ->exists();
    }
}

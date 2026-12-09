<?php

namespace App\Services;

use App\Exceptions\InwardSuspenseRefused;
use App\Models\InwardSuspenseItem;
use App\Models\Savings;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Settles an inward NIP credit that rexmobileapp held on the suspense GL (a POS
 * reserved-account credit with the wrong amount, or no live reservation).
 *
 * Always two people — independent of the global maker–checker switch
 * (approvals.enabled), which defaults off and would otherwise let one person
 * move the money:
 *
 *   request()  maker (inward_suspense_resolve): refund or credit merchant, with a note
 *              open -> pending_approval
 *   approve()  checker (inward_suspense_approve), never the maker: posts the journal
 *              pending_approval -> refunded | credited_to_merchant
 *   reject()   checker: pending_approval -> open, so it can be requested again
 *
 * Refund — staff have already sent the money back to the sender outside Rex (the
 * refund's transfer reference is recorded); the money left settlement:
 *   Dr suspense GL / Cr settlement GL
 * Credit merchant — the merchant accepts the amount:
 *   Dr suspense GL / Cr merchant savings (SavingsLedgerService, a real credit row)
 */
class InwardSuspenseResolutionService
{
    /**
     * @throws InwardSuspenseRefused
     */
    public function request(InwardSuspenseItem $item, string $type, ?string $reference, ?string $merchantAccount, string $note, User $maker): InwardSuspenseItem
    {
        return DB::transaction(function () use ($item, $type, $reference, $merchantAccount, $note, $maker) {
            $item = $this->lock($item);

            if ($item->status !== InwardSuspenseItem::STATUS_OPEN) {
                throw new InwardSuspenseRefused('Only an open item can be resolved — this one is '.str_replace('_', ' ', $item->status).'.');
            }
            if (! $item->isPosted()) {
                throw new InwardSuspenseRefused('This item is not on the suspense GL yet — set the Inward Unmatched Suspense GL in System Params; rexmobileapp posts it within the hour.');
            }

            $changes = [
                'status' => InwardSuspenseItem::STATUS_PENDING_APPROVAL,
                'resolution_type' => $type,
                'resolution_note' => $note,
                'requested_by' => $maker->id,
                'requested_at' => now(),
                'resolution_reference' => null,
            ];

            if ($type === InwardSuspenseItem::RESOLUTION_REFUND) {
                if (blank($reference)) {
                    throw new InwardSuspenseRefused('Enter the reference of the refund transfer you sent back to the sender.');
                }
                $changes['resolution_reference'] = trim($reference);
            } elseif ($type === InwardSuspenseItem::RESOLUTION_CREDIT_MERCHANT) {
                // An item that knows its merchant always credits that merchant; one that
                // doesn't (a free pool account) needs staff to say who.
                if (! $item->savings_id) {
                    $savings = blank($merchantAccount) ? null : Savings::withoutGlobalScopes()
                        ->where('company_id', $item->company_id)
                        ->where('account_number', trim($merchantAccount))
                        ->first();
                    if (! $savings) {
                        throw new InwardSuspenseRefused('Enter the merchant account number to credit — this item has no merchant on record.');
                    }
                    $changes['savings_id'] = $savings->id;
                }
            } else {
                throw new InwardSuspenseRefused('Unknown resolution.');
            }

            $item->update($changes);
            $this->audit($item, 'inward_suspense_requested', $maker, "Requested {$type} for inward suspense {$item->payment_reference}: {$note}");

            return $item;
        });
    }

    /**
     * @throws InwardSuspenseRefused
     */
    public function approve(InwardSuspenseItem $item, User $checker): InwardSuspenseItem
    {
        return DB::transaction(function () use ($item, $checker) {
            $item = $this->lock($item);
            $this->assertDecidable($item, $checker);

            $amount = (float) $item->amount;

            if ($item->resolution_type === InwardSuspenseItem::RESOLUTION_REFUND) {
                $batchRef = 'INSUSP-REF-'.$item->payment_reference;
                $common = [
                    'company_id' => $item->company_id,
                    'branch_id' => $item->branch_id,
                    'journal_date' => now()->toDateString(),
                    'narration' => mb_substr("Inward suspense refunded to {$item->originator_name}/{$item->originator_account} — ref {$item->resolution_reference}", 0, 255),
                    'description' => 'Inward suspense refund '.$item->payment_reference,
                    'status' => 'approved',
                    'batch_ref' => $batchRef,
                    'link_id' => $item->id,
                    'link_type' => 'InwardSuspenseItem',
                ];

                app(GeneralLedgerService::class)->post([
                    $common + ['coa_id' => $item->suspense_gl_id, 'debit_amount' => $amount, 'credit_amount' => 0],
                    $common + ['coa_id' => $item->settlement_gl_id, 'debit_amount' => 0, 'credit_amount' => $amount],
                ]);
                $status = InwardSuspenseItem::STATUS_REFUNDED;
            } else {
                $savings = Savings::withoutGlobalScopes()->find($item->savings_id);
                if (! $savings) {
                    throw new InwardSuspenseRefused('The merchant account to credit no longer exists.');
                }

                $batchRef = 'INSUSP-CR-'.$item->payment_reference;
                $narration = "Inward transfer from {$item->originator_name}/{$item->originator_account} (released from suspense)";
                app(SavingsLedgerService::class)->postBatch([[
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id ?? $item->branch_id,
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => $amount,
                    'second_leg_coa_id' => $item->suspense_gl_id,
                    'narration' => mb_substr($narration, 0, 255),
                    'description' => 'Inward transfer '.$item->payment_reference,
                    'reference' => $batchRef,
                    'category' => 'inward_transfer',
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'apply_holds' => false,
                    'status_id' => 'successful',
                    'posted_by_name' => trim(($checker->first_name ?? '').' '.($checker->last_name ?? '')) ?: 'system',
                ]], ['batch_ref' => $batchRef, 'now' => now()->toDateTimeString()]);
                $status = InwardSuspenseItem::STATUS_CREDITED_TO_MERCHANT;
            }

            $item->update([
                'status' => $status,
                'approved_by' => $checker->id,
                'approved_at' => now(),
                'resolution_batch_ref' => $batchRef,
            ]);

            Log::info('inward suspense: resolved', ['item_id' => $item->id, 'status' => $status, 'batch_ref' => $batchRef, 'approved_by' => $checker->id]);
            $this->audit($item, 'inward_suspense_approved', $checker, "Approved {$item->resolution_type} for inward suspense {$item->payment_reference} (₦".number_format($amount, 2).')');

            return $item;
        });
    }

    /**
     * @throws InwardSuspenseRefused
     */
    public function reject(InwardSuspenseItem $item, User $checker, string $note): InwardSuspenseItem
    {
        return DB::transaction(function () use ($item, $checker, $note) {
            $item = $this->lock($item);
            $this->assertDecidable($item, $checker);

            $requested = $item->resolution_type;
            $item->update([
                'status' => InwardSuspenseItem::STATUS_OPEN,
                'resolution_type' => null,
                'resolution_reference' => null,
                'resolution_note' => null,
                'requested_by' => null,
                'requested_at' => null,
            ]);

            $this->audit($item, 'inward_suspense_rejected', $checker, "Rejected {$requested} for inward suspense {$item->payment_reference}: {$note}");

            return $item;
        });
    }

    private function assertDecidable(InwardSuspenseItem $item, User $checker): void
    {
        if ($item->status !== InwardSuspenseItem::STATUS_PENDING_APPROVAL) {
            throw new InwardSuspenseRefused('Only a request awaiting approval can be approved or rejected — this item is '.str_replace('_', ' ', $item->status).'.');
        }
        if ((int) $item->requested_by === (int) $checker->id) {
            throw new InwardSuspenseRefused('You requested this — a different person must approve or reject it.');
        }
    }

    private function lock(InwardSuspenseItem $item): InwardSuspenseItem
    {
        return InwardSuspenseItem::lockForUpdate()->findOrFail($item->id);
    }

    private function audit(InwardSuspenseItem $item, string $action, User $user, string $message): void
    {
        app(AuditLogService::class)->log([
            'user_id' => $user->id,
            'company_id' => $item->company_id,
            'category' => 'transactions',
            'action' => $action,
            'severity' => 'critical',
            'message' => $message,
            'subject_type' => 'inward_suspense_item',
            'subject_id' => $item->id,
            'status_code' => 200,
        ]);
    }
}

<?php

namespace App\Listeners;

use App\Events\TransferSucceeded;
use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Models\SavingsProductFee;
use App\Models\SavingsTransaction;
use App\Services\CommissionService;
use App\Services\SavingsLedgerService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeductTransactionFees implements ShouldQueue
{
    public int $tries   = 3;
    public int $backoff = 30;

    // ── Entry point ───────────────────────────────────────────────────────────

    public function handle(TransferSucceeded $event): void
    {
        $fees = SavingsProductFee::resolveFor(
            $event->savings->savings_product_id,
            $event->savings->borrower_id,
            'outward_transfer'
        );

        if ($fees->isEmpty()) {
            return;
        }

        // Load the GL mapping once — needed to fall back to fees_income_gl
        $glMapping = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $event->savings->savings_product_id)
            ->first();

        foreach ($fees as $fee) {
            $this->deductFee($event, $fee, $glMapping);
        }

        // Create BRM commission entries from the original outward transfer transaction.
        try {
            $mainTx = SavingsTransaction::withoutGlobalScopes()->find($event->savingsTransactionId);
            if ($mainTx) {
                $commissionService = app(CommissionService::class);
                $commissionService->ensureEntriesForTransaction($mainTx);
                $commissionService->postCommissionGl($mainTx);
            }
        } catch (\Throwable $e) {
            Log::warning('DeductTransactionFees: commission sync failed', [
                'savings_id'             => $event->savings->id,
                'savings_transaction_id' => $event->savingsTransactionId,
                'error'                  => $e->getMessage(),
            ]);
        }
    }

    // ── Per-fee deduction ─────────────────────────────────────────────────────

    private function deductFee(TransferSucceeded $event, SavingsProductFee $fee, ?object $glMapping): void
    {
        $feeAmount = $fee->calculate($event->amount);

        if ($feeAmount <= 0) {
            Log::info('DeductTransactionFees: skip — calculated fee is zero', [
                'fee_id'        => $fee->id,
                'fee_name'      => $fee->name,
                'transfer_ref'  => $event->finalRef,
            ]);
            return;
        }

        $feeRef = 'FEE-' . $event->finalRef . '-' . $fee->id;

        // Idempotency: skip if a successful row already exists for this ref
        $alreadyPosted = DB::table('savings_transactions')
            ->where('reference', $feeRef)
            ->where('status_id', 'successful')
            ->whereNull('deleted_at')
            ->exists();

        if ($alreadyPosted) {
            Log::info('DeductTransactionFees: skip — already posted (idempotent)', [
                'fee_ref' => $feeRef,
            ]);
            return;
        }

        // Resolve the income GL: per-fee override → GL mapping → hard fail
        $incomeGlId = $fee->income_gl_id ?? ($glMapping?->fees_income_gl ?? null);

        if (! $incomeGlId) {
            Log::warning('DeductTransactionFees: skip — no income GL configured', [
                'fee_id'       => $fee->id,
                'fee_name'     => $fee->name,
                'savings_id'   => $event->savings->id,
            ]);
            return;
        }

        try {
            DB::transaction(function () use ($event, $fee, $feeAmount, $feeRef, $incomeGlId) {
                // Lock the savings row for this fee
                $savings = Savings::withoutGlobalScopes()->lockForUpdate()->find($event->savings->id);

                if (! $savings) {
                    throw new \RuntimeException("Savings account {$event->savings->id} not found during fee deduction.");
                }

                $balance = (float) $savings->available_balance;

                if ($balance < $feeAmount) {
                    // Non-fatal: log and let the transaction roll back cleanly — no DB writes made
                    Log::warning('DeductTransactionFees: skip — insufficient balance for fee', [
                        'fee_name'    => $fee->name,
                        'fee_amount'  => $feeAmount,
                        'balance'     => $balance,
                        'savings_id'  => $savings->id,
                        'fee_ref'     => $feeRef,
                    ]);
                    // Throw to roll back the transaction without crashing the job
                    throw new InsufficientBalanceForFee("Insufficient balance for fee {$fee->name}.");
                }

                $newBalance = $balance - $feeAmount;

                // Debit balance
                Savings::withoutBalanceGuard(function () use ($savings, $newBalance) {
                    $savings->update([
                        'available_balance' => $newBalance,
                        'ledger_balance'    => $newBalance,
                    ]);
                });

                $now         = now();
                $journalDate = $now->toDateString();
                $description = "{$feeRef} - {$fee->name} for transfer {$event->finalRef}";

                // Write savings_transaction row directly (same pattern as OutwardTransferService)
                DB::table('savings_transactions')->insert([
                    'savings_id'              => $savings->id,
                    'borrower_id'             => $savings->borrower_id,
                    'company_id'              => $savings->company_id,
                    'branch_id'               => $savings->branch_id,
                    'reference'               => $feeRef,
                    'transaction_amount'      => $feeAmount,
                    'transaction_date'        => $journalDate,
                    'transaction_time'        => $now->toTimeString(),
                    'transaction_type'        => 'debit',
                    'transaction_description' => $description,
                    'balance'                 => $newBalance,
                    'balance_after'           => $newBalance,
                    'status_id'               => 'successful',
                    'category'                => 'transaction_fee',
                    'created_at'              => $now,
                    'updated_at'              => $now,
                ]);

                // Post GL double-entry:
                //   DEBIT  control_gl  — reduces savings liability
                //   CREDIT income_gl   — records fee income
                $ledger = app(SavingsLedgerService::class);
                $ledger->postBatchWithExternalRows(
                    [[
                        'savings_id'          => $savings->id,
                        'borrower_id'         => $savings->borrower_id,
                        'direction'           => 'debit',
                        'amount'              => $feeAmount,
                        'narration'           => $fee->name,
                        'description'         => $description,
                        'reference'           => $feeRef,
                        'transaction_date'    => $journalDate,
                        'transaction_time'    => $now->toTimeString(),
                        'company_id'          => $savings->company_id,
                        'branch_id'           => $savings->branch_id,
                        'link_id'             => $savings->id,
                        'link_type'           => 'savings',
                        'skip_savings_update' => true,  // balance already updated above
                        'skip_second_leg'     => true,  // income GL supplied as external row
                        'status_id'           => 'successful',
                    ]],
                    [[
                        'coa_id'        => (int) $incomeGlId,
                        'type'          => 'credit',
                        'debit_amount'  => 0,
                        'credit_amount' => $feeAmount,
                        'narration'     => $fee->name,
                        'journal_date'  => $journalDate,
                        'description'   => $description,
                        'company_id'    => $savings->company_id,
                        'branch_id'     => $savings->branch_id,
                        'link_id'       => $savings->id,
                        'link_type'     => 'savings',
                        'batch_ref'     => $feeRef,
                        'status'        => 'approved',
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]],
                    [
                        'batch_ref'        => $feeRef,
                        'skip_transaction' => true,  // already inside DB::transaction
                    ],
                );
            });

            Log::info('DeductTransactionFees: fee deducted', [
                'fee_id'       => $fee->id,
                'fee_name'     => $fee->name,
                'fee_amount'   => $feeAmount,
                'fee_ref'      => $feeRef,
                'savings_id'   => $event->savings->id,
                'borrower_id'  => $event->borrower->id,
            ]);

        } catch (InsufficientBalanceForFee $e) {
            // Expected skip — not a job failure, do not rethrow
        } catch (\Throwable $e) {
            Log::error('DeductTransactionFees: unexpected error on fee deduction', [
                'fee_id'      => $fee->id,
                'fee_name'    => $fee->name,
                'fee_ref'     => $feeRef,
                'error'       => $e->getMessage(),
            ]);
            // Rethrow so the queue retries the whole job
            throw $e;
        }
    }
}

/**
 * Local sentinel exception — signals "skip this fee, don't retry"
 * without logging it as an unexpected error.
 */
class InsufficientBalanceForFee extends \RuntimeException {}

<?php

namespace App\Listeners;

use App\Events\NibssInflowSucceeded;
use App\Models\AccountGlMapping;
use App\Models\SavingsProductFee;
use App\Models\SavingsTransaction;
use App\Services\CommissionService;
use App\Services\SavingsLedgerService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeductInwardFees implements ShouldQueue
{
    public int $tries   = 3;
    public int $backoff = 30;

    public function handle(NibssInflowSucceeded $event): void
    {
        $fees = SavingsProductFee::resolveFor(
            $event->savings->savings_product_id,
            $event->savings->borrower_id,
            'inward_transfer'
        );

        if ($fees->isEmpty()) {
            return;
        }

        $glMapping = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $event->savings->savings_product_id)
            ->first();

        foreach ($fees as $fee) {
            $this->deductFee($event, $fee, $glMapping);
        }

        // Create BRM commission entries from the inward credit transaction.
        try {
            $creditTx = SavingsTransaction::withoutGlobalScopes()
                ->where('reference', $event->txnRef)
                ->where('savings_id', $event->savings->id)
                ->whereNull('deleted_at')
                ->first();

            if ($creditTx) {
                $commissionService = app(CommissionService::class);
                $commissionService->ensureEntriesForTransaction($creditTx);
                $commissionService->postCommissionGl($creditTx);
            }
        } catch (\Throwable $e) {
            Log::warning('DeductInwardFees: commission sync failed', [
                'savings_id' => $event->savings->id,
                'txn_ref'    => $event->txnRef,
                'error'      => $e->getMessage(),
            ]);
        }
    }

    private function deductFee(NibssInflowSucceeded $event, SavingsProductFee $fee, ?object $glMapping): void
    {
        $feeAmount = $fee->calculate($event->amount);

        if ($feeAmount <= 0) {
            return;
        }

        $feeRef = 'FEE-NIBSS-' . $event->txnRef . '-' . $fee->id;

        $alreadyPosted = DB::table('savings_transactions')
            ->where('reference', $feeRef)
            ->where('status_id', 'successful')
            ->whereNull('deleted_at')
            ->exists();

        if ($alreadyPosted) {
            return;
        }

        $incomeGlId = $fee->income_gl_id ?? ($glMapping?->fees_income_gl ?? null);

        if (! $incomeGlId) {
            Log::warning('DeductInwardFees: skip — no income GL configured', [
                'fee_id'     => $fee->id,
                'fee_name'   => $fee->name,
                'savings_id' => $event->savings->id,
            ]);
            return;
        }

        try {
            app(SavingsLedgerService::class)->postBatch([
                [
                    'company_id'        => $event->savings->company_id,
                    'branch_id'         => $event->savings->branch_id,
                    'borrower_id'       => $event->savings->borrower_id,
                    'savings_id'        => $event->savings->id,
                    'direction'         => 'debit',
                    'amount'            => $feeAmount,
                    'second_leg_coa_id' => (int) $incomeGlId,
                    'narration'         => $fee->name,
                    'description'       => "{$feeRef} - {$fee->name} for inward transfer {$event->txnRef}",
                    'reference'         => $feeRef,
                    'transaction_date'  => now()->toDateString(),
                    'transaction_time'  => now()->toTimeString(),
                    'link_id'           => $event->savings->id,
                    'link_type'         => 'savings',
                    'category'          => 'inward_transfer_fee',
                    'status_id'         => 'successful',
                ],
            ]);

            Log::info('DeductInwardFees: fee deducted', [
                'fee_id'     => $fee->id,
                'fee_name'   => $fee->name,
                'fee_amount' => $feeAmount,
                'fee_ref'    => $feeRef,
                'savings_id' => $event->savings->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('DeductInwardFees: unexpected error on fee deduction', [
                'fee_id'   => $fee->id,
                'fee_name' => $fee->name,
                'fee_ref'  => $feeRef,
                'error'    => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}

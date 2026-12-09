<?php

namespace App\Listeners;

use App\Events\CardPurchaseSucceeded;
use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Models\SavingsProductFee;
use App\Models\SavingsTransaction;
use App\Services\CommissionService;
use App\Services\SavingsLedgerService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeductCardPurchaseFees implements ShouldQueue
{
    public int $tries   = 3;
    public int $backoff = 30;

    public function handle(CardPurchaseSucceeded $event): void
    {
        $fees = SavingsProductFee::resolveFor(
            $event->savings->savings_product_id,
            $event->savings->borrower_id,
            'card_purchase'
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

        // Create BRM commission entries from the original card purchase transaction.
        try {
            $cardTx = SavingsTransaction::withoutGlobalScopes()->find($event->savingsTransactionId);
            if ($cardTx) {
                $commissionService = app(CommissionService::class);
                $commissionService->ensureEntriesForTransaction($cardTx);
                $commissionService->postCommissionGl($cardTx);
            }
        } catch (\Throwable $e) {
            Log::warning('DeductCardPurchaseFees: commission sync failed', [
                'savings_id'             => $event->savings->id,
                'reference'              => $event->reference,
                'savings_transaction_id' => $event->savingsTransactionId,
                'error'                  => $e->getMessage(),
            ]);
        }
    }

    private function deductFee(CardPurchaseSucceeded $event, SavingsProductFee $fee, ?object $glMapping): void
    {
        $feeAmount = $fee->calculate($event->amount);

        if ($feeAmount <= 0) {
            return;
        }

        $feeRef = 'FEE-CARD-' . $event->reference . '-' . $fee->id;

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
            Log::warning('DeductCardPurchaseFees: skip — no income GL configured', [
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
                    'description'       => "{$feeRef} - {$fee->name} for card purchase {$event->reference}",
                    'reference'         => $feeRef,
                    'transaction_date'  => now()->toDateString(),
                    'transaction_time'  => now()->toTimeString(),
                    'link_id'           => $event->savings->id,
                    'link_type'         => 'savings',
                    'category'          => 'card_purchase_fee',
                    'status_id'         => 'successful',
                ],
            ]);

            Log::info('DeductCardPurchaseFees: fee deducted', [
                'fee_id'     => $fee->id,
                'fee_name'   => $fee->name,
                'fee_amount' => $feeAmount,
                'fee_ref'    => $feeRef,
                'savings_id' => $event->savings->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('DeductCardPurchaseFees: unexpected error on fee deduction', [
                'fee_id'    => $fee->id,
                'fee_name'  => $fee->name,
                'fee_ref'   => $feeRef,
                'error'     => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}

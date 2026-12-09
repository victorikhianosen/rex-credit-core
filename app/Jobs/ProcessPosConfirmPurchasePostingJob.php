<?php

namespace App\Jobs;

use App\Events\CardPurchaseSucceeded;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ProcessPosConfirmPurchasePostingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function handle(): void
    {
        $transactionId = (int) ($this->data['transaction_id'] ?? 0);
        $companyId = (int) ($this->data['company_id'] ?? 0);
        $serialNo = (string) ($this->data['serial_no'] ?? '');

        if ($transactionId <= 0 || $companyId <= 0 || $serialNo === '') {
            return;
        }

        $invoiceNotificationData = null;

        DB::transaction(function () use ($transactionId, $companyId, $serialNo, &$invoiceNotificationData) {
            $transaction = SavingsTransaction::withoutGlobalScopes()
                ->where('id', $transactionId)
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->first();

            if (!$transaction) {
                return;
            }

            if ($transaction->status_id !== 'successful') {
                return;
            }

            $existingData = $this->decodeData($transaction->data);
            if (!empty($existingData['ledger_posted_at'])) {
                return;
            }

            $savings = Savings::withoutGlobalScopes()->find($transaction->savings_id);
            if (!$savings) {
                Log::warning('POS confirm posting skipped: savings missing.', [
                    'transaction_id' => $transactionId,
                    'company_id' => $companyId,
                    'serial_no' => $serialNo,
                ]);
                return;
            }

            $glMapping = AccountGlMapping::withoutGlobalScopes()
                ->where('product_type', 'savings')
                ->where('product_id', $savings->savings_product_id)
                ->where('company_id', $companyId)
                ->first();

            if (empty($glMapping) || empty($glMapping->bank_gl)) {
                Log::warning('POS confirm posting skipped: missing savings GL mapping.', [
                    'transaction_id' => $transactionId,
                    'company_id' => $companyId,
                    'serial_no' => $serialNo,
                    'savings_id' => $savings->id,
                    'savings_product_id' => $savings->savings_product_id,
                ]);
                return;
            }

            $transactionDateTime = Carbon::parse(
                trim(($transaction->transaction_date ?? now()->toDateString()) . ' ' . ($transaction->transaction_time ?? now()->toTimeString()))
            );

            //seems this was already done in systemcontroller
            // app(SavingsLedgerService::class)->postBatch([
            //     [
            //         'company_id' => $companyId,
            //         'branch_id' => $transaction->branch_id ?? $savings->branch_id,
            //         'borrower_id' => $savings->borrower_id,
            //         'savings_id' => $savings->id,
            //         'direction' => 'credit',
            //         'amount' => (float) $transaction->transaction_amount,
            //         'second_leg_coa_id' => $glMapping->bank_gl,
            //         'transaction_date' => $transactionDateTime->toDateString(),
            //         'transaction_time' => $transactionDateTime->toTimeString(),
            //         'description' => 'card-purchase',
            //         'narration' => 'card-purchase',
            //         'reference' => $transaction->reference,
            //         'link_id' => $savings->id,
            //         'link_type' => 'savings',
            //         'status' => 'approved',
            //         'status_id' => 'successful',
            //         'skip_transaction' => true,
            //         'apply_holds' => false,
            //     ],
            // ], [
            //     'batch_ref' => $transaction->reference,
            //     'now' => $transactionDateTime->toDateTimeString(),
            //     'skip_transaction' => true,
            //     'skip_holds' => true,
            // ]);

            // Fee deduction and BRM commission are handled asynchronously via
            // CardPurchaseSucceeded → DeductCardPurchaseFees (reads savings_product_fees).

            $latestSavings = Savings::withoutGlobalScopes()->find($transaction->savings_id);
            $journalEntries = DB::table('journals')
                ->where('batch_ref', $transaction->reference)
                ->where('company_id', $companyId)
                ->orderBy('id')
                ->get([
                    'coa_id',
                    'type',
                    'debit_amount',
                    'credit_amount',
                    'narration',
                    'description',
                    'journal_date',
                    'batch_ref',
                    'link_id',
                    'link_type',
                ])
                ->map(function ($row) {
                    return [
                        'coa_id' => (int) $row->coa_id,
                        'type' => (string) $row->type,
                        'debit_amount' => (float) ($row->debit_amount ?? 0),
                        'credit_amount' => (float) ($row->credit_amount ?? 0),
                        'narration' => (string) ($row->narration ?? ''),
                        'description' => (string) ($row->description ?? ''),
                        'journal_date' => (string) ($row->journal_date ?? ''),
                        'batch_ref' => (string) ($row->batch_ref ?? ''),
                        'link_id' => $row->link_id !== null ? (int) $row->link_id : null,
                        'link_type' => (string) ($row->link_type ?? ''),
                    ];
                })
                ->values()
                ->all();

            if (Schema::hasColumn('savings_transactions', 'posted_at')) {
                $transaction->posted_at = now();
            }
            if (Schema::hasColumn('savings_transactions', 'amount_signed')) {
                $transaction->amount_signed = (float) ($transaction->credit ?? 0) - (float) ($transaction->debit ?? 0);
            }
            if (Schema::hasColumn('savings_transactions', 'balance_after') && $latestSavings) {
                $transaction->balance_after = (float) $latestSavings->available_balance;
            }
            if (Schema::hasColumn('savings_transactions', 'effective_at') && empty($transaction->effective_at)) {
                $transaction->effective_at = $transactionDateTime->toDateTimeString();
            }

            if ($latestSavings) {
                $transaction->balance = (float) $latestSavings->available_balance;
            }

            if (!empty($journalEntries)) {
                $existingData['journal_entries'] = $journalEntries;
            }
            $existingData['ledger_posted_at'] = now()->toDateTimeString();
            $transaction->data = json_encode($existingData);
            $transaction->save();

            // Dispatch event inside the transaction — queued listeners fire after commit.
            $borrower = Borrower::withoutGlobalScopes()->find($savings->borrower_id);
            if ($borrower) {
                event(new CardPurchaseSucceeded(
                    savings:              $savings,
                    borrower:             $borrower,
                    amount:               (float) $transaction->transaction_amount,
                    reference:            $transaction->reference,
                    savingsTransactionId: (int) $transaction->id,
                    companyId:            $companyId,
                ));
            }

            if (!empty($transaction->receipt)) {
                $invoiceNotificationData = [
                    'company_id' => $companyId,
                    'serial_no' => $serialNo,
                    'borrower_id' => $savings->borrower_id,
                    'webhook_payload' => [
                        'status' => 'SUCCESS',
                        'invoiceId' => $transaction->receipt,
                        'rrn' => $transaction->reference,
                        'amount' => (float) $transaction->transaction_amount,
                        'serialNo' => $serialNo,
                        'savingsAccountNo' => $savings->account_number,
                        'reference' => $transaction->reference,
                        'timestamp' => now()->toDateTimeString(),
                    ],
                ];
            }
        });

        if (!empty($invoiceNotificationData)) {
            ProcessPosInvoiceNotificationsJob::dispatch($invoiceNotificationData);
        }
    }

    private function decodeData($data): array
    {
        if (is_array($data)) {
            return $data;
        }

        if (is_string($data) && $data !== '') {
            $decoded = json_decode($data, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

}

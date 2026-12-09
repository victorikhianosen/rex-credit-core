<?php

namespace App\Services;

use App\Models\AccountGlMapping;
use App\Models\BorrowerMessagingUsage;
use App\Models\MessagingPricing;
use App\Models\Savings;
use App\Services\SavingsLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MessagingBillingService
{
    /**
     * Increment message count for a borrower in the current month.
     * Called after a successful SMS or WhatsApp notification send.
     * Silently skips if no pricing is configured or borrower is unknown.
     */
    public function upsertUsage(int $companyId, int $borrowerId, string $channel, int $units = 1): void
    {
        try {
            $pricing = MessagingPricing::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('channel', $channel)
                ->first();

            $configDefault = (float) config("services.{$channel}.price_per_unit", 0);
            $unitPrice     = $pricing ? (float) $pricing->price_per_unit : $configDefault;
            $period    = now()->format('Y-m');
            $now       = now()->toDateTimeString();

            // Atomic increment — safe under concurrent queue workers
            DB::statement("
                INSERT INTO borrower_messaging_usage
                    (company_id, borrower_id, channel, period, unit_count, unit_price, total_amount, billed, created_at, updated_at)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, 0, ?, ?)
                ON DUPLICATE KEY UPDATE
                    unit_count   = unit_count + ?,
                    total_amount = (unit_count + ?) * unit_price,
                    updated_at   = ?
            ", [
                $companyId, $borrowerId, $channel, $period,
                $units, $unitPrice, $units * $unitPrice, $now, $now,
                // ON DUPLICATE KEY values
                $units, $units, $now,
            ]);
        } catch (\Throwable $e) {
            Log::warning('MessagingBillingService: upsertUsage failed', [
                'borrower_id' => $borrowerId,
                'channel'     => $channel,
                'error'       => $e->getMessage(),
            ]);
        }
    }

    /**
     * Debit each borrower's savings account for their accumulated messaging usage.
     * Called at month-end EOD. Skips borrowers with insufficient balance or missing GL mapping.
     */
    public function processMonthEndBilling(int $companyId, string $period): void
    {
        $rows = BorrowerMessagingUsage::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('period', $period)
            ->where('billed', false)
            ->where('total_amount', '>', 0)
            ->with('borrower')
            ->get();

        if ($rows->isEmpty()) {
            Log::info("MessagingBilling: no unbilled usage for company {$companyId} period {$period}");
            return;
        }

        Log::info("MessagingBilling: processing {$rows->count()} rows for company {$companyId} period {$period}");

        $ledger = app(SavingsLedgerService::class);

        foreach ($rows as $usage) {
            try {
                $this->billRow($usage, $ledger);
            } catch (\Throwable $e) {
                Log::error("MessagingBilling: failed for usage_id={$usage->id}", [
                    'borrower_id' => $usage->borrower_id,
                    'channel'     => $usage->channel,
                    'amount'      => $usage->total_amount,
                    'error'       => $e->getMessage(),
                ]);
            }
        }
    }

    private function billRow(BorrowerMessagingUsage $usage, SavingsLedgerService $ledger): void
    {
        $borrower = $usage->borrower;
        if (! $borrower) {
            Log::warning("MessagingBilling: borrower {$usage->borrower_id} not found, skipping");
            return;
        }

        $savings = Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrower->id)
            ->where('company_id', $usage->company_id)
            ->first();

        if (! $savings) {
            Log::warning("MessagingBilling: no savings account for borrower {$usage->borrower_id}");
            return;
        }

        $amount = (float) $usage->total_amount;

        if ((float) $savings->available_balance < $amount) {
            Log::warning("MessagingBilling: insufficient balance for borrower {$usage->borrower_id}", [
                'available' => $savings->available_balance,
                'required'  => $amount,
            ]);
            return;
        }

        $glMapping = AccountGlMapping::withoutGlobalScopes()
            ->where('product_id', $savings->savings_product_id)
            ->where('product_type', 'savings')
            ->where('company_id', $usage->company_id)
            ->first();

        if (! $glMapping || ! $glMapping->fees_gl) {
            Log::warning("MessagingBilling: no fees_gl mapping for savings product {$savings->savings_product_id}", [
                'borrower_id' => $usage->borrower_id,
            ]);
            return;
        }

        $reference   = 'MSG-FEE-' . strtoupper($usage->channel) . '-' . $usage->borrower_id . '-' . $usage->period;
        $description = ucfirst($usage->channel) . " messaging fee ({$usage->period}): {$usage->unit_count} messages @ ₦" . number_format((float) $usage->unit_price, 4);

        DB::transaction(function () use ($usage, $savings, $glMapping, $amount, $reference, $description, $ledger) {
            $ledger->postBatch([
                [
                    'company_id'        => $savings->company_id,
                    'branch_id'         => $savings->branch_id,
                    'borrower_id'       => $savings->borrower_id,
                    'savings_id'        => $savings->id,
                    'direction'         => 'debit',
                    'amount'            => $amount,
                    'second_leg_coa_id' => $glMapping->fees_gl,
                    'transaction_date'  => now()->toDateString(),
                    'transaction_time'  => now()->toTimeString(),
                    'description'       => $description,
                    'narration'         => ucfirst($usage->channel) . ' messaging fee',
                    'reference'         => $reference,
                    'link_id'           => $savings->id,
                    'link_type'         => 'savings',
                    'status_id'         => 'successful',
                ],
            ]);

            $usage->update([
                'savings_id' => $savings->id,
                'billed'     => true,
                'billed_at'  => now(),
            ]);
        });

        Log::info("MessagingBilling: billed borrower {$usage->borrower_id} ₦{$amount} for {$usage->channel} ({$usage->period})");
    }
}

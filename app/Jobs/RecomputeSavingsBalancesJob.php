<?php

namespace App\Jobs;

use App\Models\Savings;
use App\Models\SavingsTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecomputeSavingsBalancesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $savingsId;
    protected ?string $fromDate;

    public function __construct(int $savingsId, ?string $fromDate = null)
    {
        $this->savingsId = $savingsId;
        $this->fromDate = $fromDate;
    }

    public function handle(): void
    {
        $savings = Savings::find($this->savingsId);
        if (!$savings) {
            return;
        }

        DB::disableQueryLog();

        $query = SavingsTransaction::where('savings_id', $this->savingsId)
            ->orderBy('effective_at')
            ->orderBy('id');

        if ($this->fromDate) {
            $query->whereDate('effective_at', '>=', $this->fromDate);
        }

        $transactions = $query->get();
        if ($transactions->isEmpty()) {
            return;
        }

        $openingBalance = 0.0;
        if ($this->fromDate) {
            $prev = SavingsTransaction::where('savings_id', $this->savingsId)
                ->whereDate('effective_at', '<', $this->fromDate)
                ->orderBy('effective_at', 'desc')
                ->orderBy('id', 'desc')
                ->first();
            if ($prev && $prev->balance_after !== null) {
                $openingBalance = (float)$prev->balance_after;
            }
        }

        $running = $openingBalance;
        $updates = [];
        $daily = [];

        foreach ($transactions as $tx) {
            $amountSigned = $tx->amount_signed;
            if ($amountSigned === null) {
                $amountSigned = (float)($tx->credit ?? 0) - (float)($tx->debit ?? 0);
            }
            $running = round($running + (float)$amountSigned, 2);
            $tx->balance_after = $running;
            $updates[] = [
                'id' => $tx->id,
                'balance_after' => $tx->balance_after,
                'amount_signed' => $amountSigned,
            ];

            $date = substr($tx->effective_at ?? $tx->transaction_date, 0, 10);
            if (!isset($daily[$date])) {
                $daily[$date] = [
                    'opening_balance' => $running - (float)$amountSigned,
                    'closing_balance' => $running,
                    'credits_total' => 0.0,
                    'debits_total' => 0.0,
                ];
            } else {
                $daily[$date]['closing_balance'] = $running;
            }

            if ($amountSigned >= 0) {
                $daily[$date]['credits_total'] += (float)$amountSigned;
            } else {
                $daily[$date]['debits_total'] += abs((float)$amountSigned);
            }
        }

        foreach (array_chunk($updates, 500) as $chunk) {
            foreach ($chunk as $row) {
                SavingsTransaction::where('id', $row['id'])
                    ->update([
                        'balance_after' => $row['balance_after'],
                        'amount_signed' => $row['amount_signed'],
                    ]);
            }
        }

        $now = now();
        $dailyRows = [];
        foreach ($daily as $date => $row) {
            $dailyRows[] = [
                'savings_id' => $this->savingsId,
                'company_id' => $savings->company_id,
                'balance_date' => $date,
                'opening_balance' => $row['opening_balance'],
                'closing_balance' => $row['closing_balance'],
                'available_balance' => $row['closing_balance'],
                'ledger_balance' => max(0.0, (float)$row['closing_balance']),
                'credits_total' => $row['credits_total'],
                'debits_total' => $row['debits_total'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($dailyRows)) {
            DB::table('savings_daily_balances')->upsert(
                $dailyRows,
                ['savings_id', 'balance_date'],
                ['opening_balance', 'closing_balance', 'available_balance', 'ledger_balance', 'credits_total', 'debits_total', 'updated_at']
            );
        }

        Log::info('Recomputed savings balances', [
            'savings_id' => $this->savingsId,
            'from_date' => $this->fromDate,
        ]);
    }
}

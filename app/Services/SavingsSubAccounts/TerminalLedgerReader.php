<?php

namespace App\Services\SavingsSubAccounts;

use App\Models\SavingsSubAccount;
use App\Models\SavingsTransaction;
use App\Models\Terminal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Single-ledger reader for POS terminal activity.
 *
 * rexmobileapp retired the parallel savings_sub_accounts_transactions table: every
 * POS credit is one row in savings_transactions on the parent business account,
 * tagged with terminal_id / serial_no / sub_account_number. This resolves a
 * terminal's transactions and its running totals from that one table.
 *
 * Read-only. CompanyScope on SavingsTransaction still applies (staff-company
 * scoping); the caller additionally passes only its own company's terminals.
 */
class TerminalLedgerReader
{
    /**
     * @param  Terminal|null  $terminal   one terminal to scope to, or null for "all"
     * @param  Collection<int,Terminal>  $companyTerminals  the terminals in scope when $terminal is null
     * @param  iterable<string>|null  $subAccountNumbers  pre-resolved sub-account NUBANs; resolved from the DB when null
     */
    public function transactionsQuery(?Terminal $terminal, Collection $companyTerminals, ?iterable $subAccountNumbers = null): Builder
    {
        $scoped = $terminal ? collect([$terminal]) : $companyTerminals;

        $ids     = $scoped->pluck('id')->filter()->values();
        $serials = $scoped->pluck('serial_no')->filter()->values();
        $subNos  = $subAccountNumbers !== null
            ? collect($subAccountNumbers)->filter()->values()
            : ($ids->isEmpty()
                ? collect()
                : SavingsSubAccount::whereIn('terminal_id', $ids)->pluck('account_number')->filter()->values());

        $query = SavingsTransaction::query()->where('status_id', '!=', 'pending');

        if ($ids->isEmpty() && $serials->isEmpty() && $subNos->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($q) use ($ids, $serials, $subNos) {
            if ($ids->isNotEmpty()) {
                $q->orWhereIn('terminal_id', $ids);
            }
            if ($serials->isNotEmpty()) {
                $q->orWhereIn('serial_no', $serials);
            }
            if ($subNos->isNotEmpty()) {
                $q->orWhereIn('sub_account_number', $subNos);
            }
        });
    }

    /**
     * @return array{total_received: float, net_received: float, today_total_received: float}
     */
    public function terminalTotals(Terminal $terminal): array
    {
        $base = $this->transactionsQuery($terminal, collect());

        $credit = (float) (clone $base)->sum('credit');
        $debit  = (float) (clone $base)->sum('debit');
        $today  = (float) (clone $base)->whereDate('transaction_date', today())->sum('credit');

        return [
            'total_received'       => round($credit, 2),
            'net_received'         => round($credit - $debit, 2),
            'today_total_received' => round($today, 2),
        ];
    }

    /** Lifetime gross received through one sub-account's terminal channel. */
    public function subAccountTotal(SavingsSubAccount $account): float
    {
        return round((float) SavingsTransaction::query()
            ->where('sub_account_number', $account->account_number)
            ->where('status_id', '!=', 'pending')
            ->sum('credit'), 2);
    }

    /**
     * SUM(credit) per sub-account number, in one query — avoids N+1 on list pages.
     *
     * @param  iterable<string>  $accountNumbers
     * @return Collection<string,float>  keyed by account_number
     */
    public function subAccountTotalsByNumber(iterable $accountNumbers): Collection
    {
        $numbers = collect($accountNumbers)->filter()->unique()->values();
        if ($numbers->isEmpty()) {
            return collect();
        }

        return SavingsTransaction::query()
            ->whereIn('sub_account_number', $numbers)
            ->where('status_id', '!=', 'pending')
            ->groupBy('sub_account_number')
            ->selectRaw('sub_account_number, SUM(credit) as total')
            ->pluck('total', 'sub_account_number')
            ->map(fn ($t) => round((float) $t, 2));
    }
}

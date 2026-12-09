<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;

class BankStatementAnalyticsService
{
    /**
     * Keywords in transaction narration that indicate a loan disbursement credit.
     */
    private array $loanKeywords = [
        'loan disbursement',
        'loan disburse',
        'credit facility',
        'loan credit',
        'facility disburs',
        'lpo disburs',
        'invoice discounting',
        'working capital credit',
        'trade finance',
        'credit advance',
        'overdraft credit',
        'disbursed loan',
    ];

    /**
     * Keywords indicating a refund or reversal.
     */
    private array $reversalKeywords = [
        'reversal',
        'reversed',
        'refund',
        'transaction reversal',
        'credit reversal',
        'rvsl',
        'rev-',
        'rev/',
    ];

    /**
     * Keywords indicating a returned / dishonoured cheque.
     */
    private array $returnedChequeKeywords = [
        'returned cheque',
        'unpaid cheque',
        'dishonoured cheque',
        'cheque return',
        'chq return',
        'bounced cheque',
        'rch ',
        'rcq ',
    ];

    // ─────────────────────────────────────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Run all analytics on a raw transaction list.
     *
     * @param array $transactions  Raw transaction rows from MyBankStatement JSON
     * @param array $excludeNames  Director names, representative names, and similar-company
     *                             account names whose credits should be excluded from the
     *                             monthly deposit (cash turnover) calculation.
     */
    public function analyze(array $transactions, array $excludeNames = []): array
    {
        $txns    = collect($transactions)->map(fn ($t) => $this->normalizeTransaction($t));
        $credits = $txns->filter(fn ($t) => $t['credit'] > 0);
        $debits  = $txns->filter(fn ($t) => $t['debit'] > 0);

        return [
            'net_monthly_deposits'  => $this->getNetMonthlyDeposits($credits, $excludeNames),
            'top_depositors'        => $this->getTopDepositors($credits, $excludeNames),
            'loan_disbursements'    => $this->getLoanDisbursements($credits),
            'top_payment_receivers' => $this->getTopPaymentReceivers($debits),
            'returned_cheques'      => $this->getReturnedCheques($txns),
            'account_sweep_details' => $this->getAccountSweepDetails($debits),
        ];
    }

    /**
     * Monthly cash turnover (Deposits), excluding:
     *  - Loan disbursements
     *  - Payments from directors / representatives / similar-company accounts
     *  - Refunds / Reversals
     */
    public function getNetMonthlyDeposits(Collection $credits, array $excludeNames = []): array
    {
        $qualified = $credits->filter(
            fn ($t) => !$this->isLoanDisbursement($t)
                    && !$this->isReversal($t)
                    && !$this->isExcludedName($t, $excludeNames)
        );

        $byMonth = $qualified->groupBy(fn ($t) => $t['date']->format('Y-m'));

        $monthly = $byMonth->map(fn ($txns, $month) => [
            'month' => $month,
            'total' => round($txns->sum('credit'), 2),
            'count' => $txns->count(),
        ])->sortKeys()->values();

        $monthCount  = max($monthly->count(), 1);
        $grandTotal  = round($monthly->sum('total'), 2);

        return [
            'average_monthly_turnover' => round($grandTotal / $monthCount, 2),
            'total_over_period'        => $grandTotal,
            'months'                   => $monthly->toArray(),
        ];
    }

    /**
     * Top 5 largest depositors over the period.
     * Returns: name, total_value, average_monthly_value, count.
     */
    public function getTopDepositors(Collection $credits, array $excludeNames = []): array
    {
        $qualified = $credits->filter(
            fn ($t) => !$this->isLoanDisbursement($t)
                    && !$this->isReversal($t)
                    && !$this->isExcludedName($t, $excludeNames)
        );

        return $qualified
            ->groupBy('counterparty')
            ->map(fn ($txns, $name) => [
                'name'                  => $name,
                'total_value'           => round($txns->sum('credit'), 2),
                'average_monthly_value' => round(
                    $txns->sum('credit') / max($txns->groupBy(fn ($t) => $t['date']->format('Y-m'))->count(), 1),
                    2
                ),
                'count'                 => $txns->count(),
            ])
            ->sortByDesc('total_value')
            ->take(5)
            ->values()
            ->toArray();
    }

    /**
     * List of all identified loan disbursements.
     * Returns: lender, total_loan_amount, count.
     */
    public function getLoanDisbursements(Collection $credits): array
    {
        return $credits
            ->filter(fn ($t) => $this->isLoanDisbursement($t))
            ->groupBy('counterparty')
            ->map(fn ($txns, $lender) => [
                'lender'            => $lender,
                'total_loan_amount' => round($txns->sum('credit'), 2),
                'count'             => $txns->count(),
            ])
            ->sortByDesc('total_loan_amount')
            ->values()
            ->toArray();
    }

    /**
     * Top 5 payment receivers from the account.
     * Returns: name, total_value, average_monthly_value, count.
     */
    public function getTopPaymentReceivers(Collection $debits): array
    {
        $distinctMonths = $debits->groupBy(fn ($t) => $t['date']->format('Y-m'))->count();
        $months = max($distinctMonths, 1);

        return $debits
            ->groupBy('counterparty')
            ->map(fn ($txns, $name) => [
                'name'                  => $name,
                'total_value'           => round($txns->sum('debit'), 2),
                'average_monthly_value' => round($txns->sum('debit') / $months, 2),
                'count'                 => $txns->count(),
            ])
            ->sortByDesc('total_value')
            ->take(5)
            ->values()
            ->toArray();
    }

    /**
     * Returned / dishonoured cheques summary.
     *
     * Covers two scenarios:
     *  - Cheques you issued that bounced → appear as debits
     *  - Cheques you deposited that were returned → appear as credit reversals
     *
     * Returns: total_value, average_monthly_value, count, and individual transactions.
     */
    public function getReturnedCheques(Collection $txns): array
    {
        $returned = $txns->filter(fn ($t) => $this->isReturnedCheque($t));

        $distinctMonths = $returned->groupBy(fn ($t) => $t['date']->format('Y-m'))->count();
        $months = max($distinctMonths, 1);

        // Value is the debit side for issued cheques; for credit-side reversals, use the credit amount
        $totalValue = $returned->sum(fn ($t) => $t['debit'] > 0 ? $t['debit'] : $t['credit']);

        return [
            'total_value'           => round($totalValue, 2),
            'average_monthly_value' => $returned->isNotEmpty()
                ? round($totalValue / $months, 2)
                : 0,
            'count'        => $returned->count(),
            'transactions' => $returned->map(fn ($t) => [
                'date'      => $t['date']->format('Y-m-d'),
                'narration' => $t['narration'],
                'amount'    => $t['debit'] > 0 ? $t['debit'] : $t['credit'],
                'type'      => $t['debit'] > 0 ? 'issued' : 'deposited',
                'reference' => $t['reference'],
            ])->values()->toArray(),
        ];
    }

    /**
     * Account sweeping details — recurring transfers to the same beneficiary that are
     * also significant in size (each transfer is at least 20% of the average debit).
     *
     * Criteria: 3+ qualifying transactions to the same counterparty.
     * Returns: account_name, total_value, count, percent_of_outflows.
     */
    public function getAccountSweepDetails(Collection $debits): array
    {
        $totalOutflows = $debits->sum('debit');
        $avgDebit      = $debits->count() > 0 ? $debits->avg('debit') : 0;
        $sweepThreshold = $avgDebit * 0.20;

        return $debits
            ->filter(fn ($t) => $t['debit'] >= $sweepThreshold)
            ->groupBy('counterparty')
            ->filter(fn ($txns) => $txns->count() >= 3)
            ->map(fn ($txns, $name) => [
                'account_name'        => $name,
                'total_value'         => round($txns->sum('debit'), 2),
                'count'               => $txns->count(),
                'percent_of_outflows' => $totalOutflows > 0
                    ? round(($txns->sum('debit') / $totalOutflows) * 100, 2)
                    : 0,
            ])
            ->sortByDesc('total_value')
            ->values()
            ->toArray();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Transaction normalisation
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Normalise a raw transaction row into a consistent internal shape.
     * Handles the field-name variations returned by the MyBankStatement API.
     */
    private function normalizeTransaction(array $t): array
    {
        $narration = strtolower(trim(
            $t['Narration'] ?? $t['narration'] ?? $t['Description'] ?? $t['description'] ?? ''
        ));

        $credit = (float) ($t['Credit'] ?? $t['credit'] ?? 0);
        $debit  = (float) abs((float) ($t['Debit'] ?? $t['debit'] ?? 0));

        $rawDate = $t['Date'] ?? $t['date'] ?? $t['TransDate'] ?? $t['ValueDate'] ?? null;
        try {
            $date = $rawDate ? Carbon::parse($rawDate) : Carbon::now();
        } catch (\Exception) {
            $date = Carbon::now();
        }

        return [
            'narration'    => $narration,
            'counterparty' => $this->extractCounterparty($narration),
            'credit'       => $credit,
            'debit'        => $debit,
            'date'         => $date,
            'reference'    => $t['Reference'] ?? $t['reference'] ?? $t['Ref'] ?? '',
            'balance'      => (float) ($t['Balance'] ?? $t['balance'] ?? 0),
        ];
    }

    /**
     * Extract a human-readable counterparty name from a bank transaction narration.
     *
     * Covers common Nigerian bank narration patterns:
     *   NIP/NIBSS IBFT FROM JOHN DOE/GTB - REF123
     *   TRF FROM JOHN DOE - INTERBANK
     *   PAYMENT TO COMPANY NAME LTD
     *   WEB TRF/JOHN DOE/0123456789
     */
    private function extractCounterparty(string $narration): string
    {
        $patterns = [
            // NIP/NIBSS formats: "NIP/NIBSS IBFT FROM NAME/BANK"
            '/nip[\/\s]*(?:nibss\s+ibft\s*)?(?:from|to|cr|dr)?\s*[-\/]?\s*([A-Z][A-Z0-9\s&,.\'\-]{2,50}?)(?:\s*[-\/]|\s*\/|\s*$)/i',
            // Transfer/payment with from/to keyword
            '/(?:trf|transfer|payment|pmt)\s+(?:from|to|frm)\s+([A-Z][A-Z0-9\s&,.\'\-]{2,50}?)(?:\s*[-\/]|\s*[|]|\s*$)/i',
            // "FROM/TO NAME" pattern
            '/\b(?:from|to)\b\s+([A-Z][A-Z0-9\s&,.\'\-]{2,50}?)(?:\s*[-\/]|\s*[|]|\s*$)/i',
            // "INTERBANK TRANSFER - NAME"
            '/interbank\s+(?:trf|transfer)[\/\s-]+([A-Z][A-Z0-9\s&,.\'\-]{2,50}?)(?:\s*[-\/]|\s*$)/i',
            // Slash-separated: first segment looks like a name
            '/^([A-Z][A-Z0-9\s&,.\'\-]{4,50}?)\/(?:[0-9]{10}|[A-Z]{3,})/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $narration, $m)) {
                $name = strtoupper(trim($m[1]));
                // Reject if it looks like a reference number or pure digits
                if (!preg_match('/^\d+$/', $name) && strlen($name) >= 3) {
                    return $name;
                }
            }
        }

        // Fallback: truncate narration to first meaningful chunk
        $clean = preg_replace('/\s{2,}/', ' ', $narration);
        $parts = preg_split('/[-\/|]/', $clean, 3);

        return strtoupper(trim($parts[0] ?? $clean));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Classification helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function isLoanDisbursement(array $t): bool
    {
        foreach ($this->loanKeywords as $kw) {
            if (str_contains($t['narration'], $kw)) {
                return true;
            }
        }
        return false;
    }

    private function isReversal(array $t): bool
    {
        foreach ($this->reversalKeywords as $kw) {
            if (str_contains($t['narration'], $kw)) {
                return true;
            }
        }
        return false;
    }

    private function isReturnedCheque(array $t): bool
    {
        foreach ($this->returnedChequeKeywords as $kw) {
            if (str_contains($t['narration'], $kw)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns true if the transaction narration or counterparty matches any of the
     * supplied exclusion names (directors, representatives, similar-company accounts).
     */
    private function isExcludedName(array $t, array $excludeNames): bool
    {
        foreach ($excludeNames as $name) {
            $needle = strtolower(trim((string) $name));
            if ($needle === '') {
                continue;
            }
            if (str_contains($t['narration'], $needle)) {
                return true;
            }
            if (str_contains(strtolower($t['counterparty']), $needle)) {
                return true;
            }
        }
        return false;
    }
}

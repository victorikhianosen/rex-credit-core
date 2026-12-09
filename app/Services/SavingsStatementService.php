<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class SavingsStatementService
{
    /**
     * Rows in these states never settled (or were undone) and stay off the statement.
     * A deny-list rather than "= successful": legacy postings carry NULL, 'completed',
     * 'approved', '1', and loan repayments carry 'principal_hold' / 'interest_hold'.
     */
    public const EXCLUDED_STATUSES = ['pending', 'failed', 'manual_review', 'reversed', 'abandoned'];

    public function buildStatementData(Savings $savings, ?string $startDate, ?string $endDate): array
    {
        $from = $startDate ? Carbon::createFromFormat('Y-m-d', $startDate) : null;
        $to = $endDate ? Carbon::createFromFormat('Y-m-d', $endDate) : null;

        $query = SavingsTransaction::where('savings_transactions.savings_id', $savings->id)
            ->where(fn($q) => $this->onlySettled($q))
            ->orderBy('transaction_date')
            ->orderBy('transaction_time')
            ->orderBy('id');

        if ($from) {
            $query->whereDate('transaction_date', '>=', $from->toDateString());
        }
        if ($to) {
            $query->whereDate('transaction_date', '<=', $to->toDateString());
        }

        $transactions = $query->get()->map(function ($tx) {
            $amount = (float) $tx->transaction_amount;
            $type = strtolower((string) $tx->transaction_type);
            $tx->debit = $type === 'debit' ? $amount : 0.0;
            $tx->credit = $type === 'credit' ? $amount : 0.0;

            return $tx;
        });

        $totalDebit = (float) $transactions->sum('debit');
        $totalCredit = (float) $transactions->sum('credit');
        $closingBalance = $transactions->last()?->balance ?? $savings->available_balance;

        $company = $savings->company ?? Company::find(auth()->user()?->company_id);
        $logoPath = null;
        if ($company && ! empty($company->company_logo)) {
            $logoPath = public_path('storage/' . ltrim($company->company_logo, '/'));
            if (! file_exists($logoPath)) {
                $logoPath = null;
            }
        }

        return [
            'savings' => $savings,
            'transactions' => $transactions,
            'date' => now()->format('d/m/Y'),
            'from_date' => $from?->toDateString(),
            'to_date' => $to?->toDateString(),
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'closing_balance' => $closingBalance,
            'company' => $company,
            'logo_path' => $logoPath,
        ];
    }

    /**
     * Drops unsettled rows and the partner of any unsettled row, so a pair that nets
     * to zero never leaves half of itself on the statement. Partners are linked by
     * reverses_transaction_id (either direction — rexcore marks the original
     * 'reversed', a card reversal marks the reversal row) or by the 'REV-{ref}'
     * reference that transfer compensation writes without a link.
     */
    private function onlySettled($q): void
    {
        $excluded = self::EXCLUDED_STATUSES;
        $unsettled = fn($sub) => $sub->selectRaw('1')
            ->from('savings_transactions as partner')
            ->whereIn('partner.status_id', $excluded);

        $q->where(fn($w) => $w->whereNull('savings_transactions.status_id')
            ->orWhereNotIn('savings_transactions.status_id', $excluded))
            ->whereNotExists(fn($sub) => $unsettled($sub)
                ->whereColumn('partner.id', 'savings_transactions.reverses_transaction_id'))
            ->whereNotExists(fn($sub) => $unsettled($sub)
                ->whereColumn('partner.reverses_transaction_id', 'savings_transactions.id'))
            ->whereNotExists(fn($sub) => $unsettled($sub)
                ->whereColumn('partner.savings_id', 'savings_transactions.savings_id')
                ->whereRaw("savings_transactions.reference = CONCAT('REV-', partner.reference)"))
            ->whereNotExists(fn($sub) => $unsettled($sub)
                ->whereColumn('partner.savings_id', 'savings_transactions.savings_id')
                ->whereRaw("partner.reference = CONCAT('REV-', savings_transactions.reference)"));
    }

    public function renderPdf(array $data): string
    {
        return Pdf::loadView('pdf.savings_statement_pdf', $data)->output();
    }

    public function renderCsv(array $data): string
    {
        $csv = "Date,Transaction Description,Debit,Credit,Balance\n";
        foreach ($data['transactions'] as $transaction) {
            $date = $transaction->transaction_date ?: $transaction->created_at;
            $csv .= "{$date},{$transaction->transaction_description},{$transaction->debit},{$transaction->credit},{$transaction->balance}\n";
        }

        return $csv;
    }
}

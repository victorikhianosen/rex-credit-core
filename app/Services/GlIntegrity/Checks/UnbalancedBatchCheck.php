<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\IntegrityFinding;
use Illuminate\Support\Facades\DB;

/**
 * Every journal batch balances within its own company: debits = credits.
 *
 * When the missing legs of a batch were posted under another company (a
 * transfer between tenants posts one leg in each), the finding says so —
 * each company's books are still out by the full amount.
 */
final class UnbalancedBatchCheck implements IntegrityCheck
{
    public const CODE = 'unbalanced_batch';

    public function code(): string
    {
        return self::CODE;
    }

    public function run(int $companyId, string $asOfDate): iterable
    {
        $rows = DB::table('journals')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('journal_date', '<=', $asOfDate)
            ->groupBy('batch_ref')
            ->selectRaw('batch_ref, MIN(journal_date) AS journal_date, COUNT(*) AS line_count')
            ->selectRaw('ROUND(SUM(COALESCE(debit_amount, 0)) * 100) AS debit_kobo')
            ->selectRaw('ROUND(SUM(COALESCE(credit_amount, 0)) * 100) AS credit_kobo')
            ->havingRaw('debit_kobo <> credit_kobo')
            ->orderBy('journal_date')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $otherCompanyLegs = DB::table('journals')
            ->whereIn('batch_ref', $rows->pluck('batch_ref')->filter()->all())
            ->where('company_id', '<>', $companyId)
            ->whereNull('deleted_at')
            ->groupBy('batch_ref', 'company_id')
            ->selectRaw('batch_ref, company_id, COUNT(*) AS line_count')
            ->get()
            ->groupBy('batch_ref');

        $findings = [];
        foreach ($rows as $row) {
            $debit = (int) $row->debit_kobo / 100;
            $credit = (int) $row->credit_kobo / 100;
            $details = ['journal_date' => $row->journal_date, 'line_count' => (int) $row->line_count];

            $legs = $otherCompanyLegs->get($row->batch_ref);
            if ($legs) {
                $details['other_company_legs'] = $legs
                    ->map(fn ($leg) => ['company_id' => (int) $leg->company_id, 'line_count' => (int) $leg->line_count])
                    ->values()
                    ->all();
            }

            $findings[] = new IntegrityFinding(
                checkCode: self::CODE,
                subjectType: 'journal_batch',
                subjectId: null,
                subjectRef: $row->batch_ref === null ? '(null batch_ref)' : (string) $row->batch_ref,
                coaId: null,
                expected: $debit,
                actual: $credit,
                difference: round($debit - $credit, 2),
                details: $details,
            );
        }

        return $findings;
    }
}

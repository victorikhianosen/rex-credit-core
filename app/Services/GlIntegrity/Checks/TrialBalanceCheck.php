<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\IntegrityFinding;
use Illuminate\Support\Facades\DB;

/**
 * The company's journals as a whole balance up to the as-of date: total
 * debits = total credits. Usually the sum of the unbalanced_batch findings,
 * reported once so the TB-level impact is visible at a glance.
 */
final class TrialBalanceCheck implements IntegrityCheck
{
    public const CODE = 'trial_balance';

    public function code(): string
    {
        return self::CODE;
    }

    public function run(int $companyId, string $asOfDate): iterable
    {
        $row = DB::table('journals')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('journal_date', '<=', $asOfDate)
            ->selectRaw('ROUND(SUM(COALESCE(debit_amount, 0)) * 100) AS debit_kobo')
            ->selectRaw('ROUND(SUM(COALESCE(credit_amount, 0)) * 100) AS credit_kobo')
            ->first();

        $debit = (int) ($row->debit_kobo ?? 0);
        $credit = (int) ($row->credit_kobo ?? 0);

        if ($debit === $credit) {
            return [];
        }

        return [new IntegrityFinding(
            checkCode: self::CODE,
            subjectType: 'company',
            subjectId: $companyId,
            subjectRef: null,
            coaId: null,
            expected: $debit / 100,
            actual: $credit / 100,
            difference: ($debit - $credit) / 100,
            details: ['as_of' => $asOfDate],
        )];
    }
}

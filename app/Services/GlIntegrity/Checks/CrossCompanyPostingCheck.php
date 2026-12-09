<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\IntegrityFinding;
use Illuminate\Support\Facades\DB;

/**
 * Every journal line posts to a GL that exists and belongs to the same company
 * as the line. A line on another tenant's GL makes both TBs wrong.
 */
final class CrossCompanyPostingCheck implements IntegrityCheck
{
    public const CODE = 'cross_company_posting';

    public function code(): string
    {
        return self::CODE;
    }

    public function run(int $companyId, string $asOfDate): iterable
    {
        $rows = DB::table('journals as j')
            ->leftJoin('chart_of_accounts as c', 'c.id', '=', 'j.coa_id')
            ->where('j.company_id', $companyId)
            ->whereNull('j.deleted_at')
            ->where('j.journal_date', '<=', $asOfDate)
            ->where(fn ($q) => $q->whereNull('c.id')->orWhereColumn('c.company_id', '<>', 'j.company_id'))
            ->orderBy('j.id')
            ->get([
                'j.id', 'j.coa_id', 'j.batch_ref', 'j.journal_date',
                'j.debit_amount', 'j.credit_amount', 'c.id as coa_exists', 'c.company_id as coa_company_id',
            ]);

        $findings = [];
        foreach ($rows as $row) {
            $amount = round((float) $row->debit_amount - (float) $row->credit_amount, 2);
            $findings[] = new IntegrityFinding(
                checkCode: self::CODE,
                subjectType: 'journal',
                subjectId: (int) $row->id,
                subjectRef: $row->batch_ref,
                coaId: $row->coa_id === null ? null : (int) $row->coa_id,
                expected: null,
                actual: $amount,
                difference: $amount,
                details: [
                    'journal_date' => $row->journal_date,
                    'reason' => $row->coa_exists === null ? 'gl_missing' : 'gl_of_other_company',
                    'gl_company_id' => $row->coa_company_id === null ? null : (int) $row->coa_company_id,
                ],
            );
        }

        return $findings;
    }
}

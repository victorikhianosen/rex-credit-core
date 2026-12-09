<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\IntegrityFinding;
use Illuminate\Support\Facades\DB;

/**
 * The trial balance report reads closed gl_balances snapshots up to the last
 * closed day and live journals only after it. So, per GL, the snapshots'
 * cumulative debits/credits must equal the journals dated on or before that
 * day. A journal dated into a closed day after its snapshot was taken (a
 * backdated posting, or anything older than the first snapshot) never reaches
 * the TB, and shows up here.
 */
final class GlSnapshotDriftCheck implements IntegrityCheck
{
    public const CODE = 'gl_snapshot_drift';

    public function code(): string
    {
        return self::CODE;
    }

    public function run(int $companyId, string $asOfDate): iterable
    {
        $lastClosed = DB::table('gl_balances')
            ->where('company_id', $companyId)
            ->where('status', 'closed')
            ->where('balance_date', '<=', $asOfDate)
            ->max('balance_date');

        if ($lastClosed === null) {
            return [];
        }

        $snapshot = DB::table('gl_balances')
            ->where('company_id', $companyId)
            ->where('status', 'closed')
            ->where('balance_date', '<=', $lastClosed)
            ->groupBy('coa_id')
            ->selectRaw('coa_id, ROUND(SUM(total_debit) * 100) AS debit_kobo, ROUND(SUM(total_credit) * 100) AS credit_kobo')
            ->get()
            ->keyBy('coa_id');

        $journals = DB::table('journals')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('journal_date', '<=', $lastClosed)
            ->groupBy('coa_id')
            ->selectRaw('coa_id, ROUND(SUM(COALESCE(debit_amount, 0)) * 100) AS debit_kobo, ROUND(SUM(COALESCE(credit_amount, 0)) * 100) AS credit_kobo')
            ->get()
            ->keyBy('coa_id');

        $findings = [];
        $coaIds = $snapshot->keys()->merge($journals->keys())->unique()->sort()->values();
        foreach ($coaIds as $coaId) {
            $snapDebit = (int) ($snapshot->get($coaId)->debit_kobo ?? 0);
            $snapCredit = (int) ($snapshot->get($coaId)->credit_kobo ?? 0);
            $jrnDebit = (int) ($journals->get($coaId)->debit_kobo ?? 0);
            $jrnCredit = (int) ($journals->get($coaId)->credit_kobo ?? 0);

            if ($snapDebit === $jrnDebit && $snapCredit === $jrnCredit) {
                continue;
            }

            $journalNet = ($jrnDebit - $jrnCredit) / 100;
            $snapshotNet = ($snapDebit - $snapCredit) / 100;

            $findings[] = new IntegrityFinding(
                checkCode: self::CODE,
                subjectType: 'gl',
                subjectId: $coaId === null ? null : (int) $coaId,
                subjectRef: null,
                coaId: $coaId === null ? null : (int) $coaId,
                expected: $journalNet,
                actual: $snapshotNet,
                difference: round($journalNet - $snapshotNet, 2),
                details: [
                    'last_closed_snapshot' => $lastClosed,
                    'journal_debit' => $jrnDebit / 100,
                    'journal_credit' => $jrnCredit / 100,
                    'snapshot_debit' => $snapDebit / 100,
                    'snapshot_credit' => $snapCredit / 100,
                ],
            );
        }

        return $findings;
    }
}

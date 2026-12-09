<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\IntegrityFinding;
use Illuminate\Support\Facades\DB;

/**
 * Per account: available_balance equals the account's statement (the sum of
 * its savings_transactions credits minus debits). A balance changed without a
 * statement row — a direct UPDATE, a fixture, a script — shows up here, on the
 * exact account.
 *
 * available_balance, not ledger_balance: migrated overdrawn accounts carry
 * ledger_balance 0 with the negative amount on available_balance and the
 * statement, so ledger_balance would flag every one of them.
 */
final class SavingsStatementParityCheck implements IntegrityCheck
{
    public const CODE = 'savings_statement_parity';

    public function code(): string
    {
        return self::CODE;
    }

    public function run(int $companyId, string $asOfDate): iterable
    {
        $statement = DB::table('savings_transactions')
            ->whereNull('deleted_at')
            ->whereIn('savings_id', fn ($q) => $q->select('id')->from('savings')->where('company_id', $companyId))
            ->groupBy('savings_id')
            ->selectRaw('savings_id, SUM(COALESCE(credit, 0)) - SUM(COALESCE(debit, 0)) AS net, COUNT(*) AS row_count');

        $rows = DB::table('savings as s')
            ->leftJoinSub($statement, 't', 't.savings_id', '=', 's.id')
            ->where('s.company_id', $companyId)
            ->whereNull('s.deleted_at')
            ->whereRaw('ROUND(s.available_balance * 100) <> ROUND(COALESCE(t.net, 0) * 100)')
            ->orderBy('s.id')
            ->get([
                's.id', 's.account_number', 's.savings_product_id', 's.available_balance', 's.ledger_balance',
                DB::raw('COALESCE(t.net, 0) AS statement_net'), DB::raw('COALESCE(t.row_count, 0) AS row_count'),
            ]);

        $findings = [];
        foreach ($rows as $row) {
            $expected = round((float) $row->statement_net, 2);
            $actual = round((float) $row->available_balance, 2);
            $findings[] = new IntegrityFinding(
                checkCode: self::CODE,
                subjectType: 'savings',
                subjectId: (int) $row->id,
                subjectRef: $row->account_number,
                coaId: null,
                expected: $expected,
                actual: $actual,
                difference: round($actual - $expected, 2),
                details: [
                    'savings_product_id' => (int) $row->savings_product_id,
                    'ledger_balance' => round((float) $row->ledger_balance, 2),
                    'statement_rows' => (int) $row->row_count,
                ],
            );
        }

        return $findings;
    }
}

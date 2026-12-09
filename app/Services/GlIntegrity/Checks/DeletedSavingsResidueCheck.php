<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\ControlGlMap;
use App\Services\GlIntegrity\IntegrityFinding;
use Illuminate\Support\Facades\DB;

/**
 * A deleted savings account holds nothing: no balance on the account, and no
 * net amount left on its control GL from journals linked to it. Anything left
 * behind stays in the GL forever while no account explains it.
 */
final class DeletedSavingsResidueCheck implements IntegrityCheck
{
    public const CODE = 'deleted_savings_residue';

    public function code(): string
    {
        return self::CODE;
    }

    public function run(int $companyId, string $asOfDate): iterable
    {
        $mappings = ControlGlMap::forCompany($companyId, ControlGlMap::SAVINGS_TYPES);

        $accounts = DB::table('savings')
            ->where('company_id', $companyId)
            ->whereNotNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'account_number', 'savings_product_id', 'available_balance', 'ledger_balance', 'deleted_at']);

        if ($accounts->isEmpty()) {
            return [];
        }

        $residue = DB::table('journals')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('link_type', 'savings')
            ->whereIn('link_id', $accounts->pluck('id')->all())
            ->groupBy('link_id', 'coa_id')
            ->selectRaw('link_id, coa_id, ROUND((SUM(COALESCE(credit_amount, 0)) - SUM(COALESCE(debit_amount, 0))) * 100) AS net_kobo')
            ->get()
            ->groupBy('link_id');

        $findings = [];
        foreach ($accounts as $account) {
            $glId = $mappings->get($account->savings_product_id)->control_gl ?? null;
            $glId = $glId === null ? null : (int) $glId;
            $glKobo = $glId === null ? 0 : (int) (($residue->get($account->id) ?? collect())->firstWhere('coa_id', $glId)->net_kobo ?? 0);
            $ledgerKobo = (int) round(100 * (float) $account->ledger_balance);
            $availableKobo = (int) round(100 * (float) $account->available_balance);

            if ($glKobo === 0 && $ledgerKobo === 0 && $availableKobo === 0) {
                continue;
            }

            $findings[] = new IntegrityFinding(
                checkCode: self::CODE,
                subjectType: 'savings',
                subjectId: (int) $account->id,
                subjectRef: $account->account_number,
                coaId: $glId,
                expected: 0.0,
                actual: $glKobo / 100,
                difference: $glKobo !== 0 ? $glKobo / 100 : $ledgerKobo / 100,
                details: [
                    'deleted_at' => $account->deleted_at,
                    'ledger_balance' => $ledgerKobo / 100,
                    'available_balance' => $availableKobo / 100,
                    'control_gl_residue' => $glKobo / 100,
                ],
            );
        }

        return $findings;
    }
}

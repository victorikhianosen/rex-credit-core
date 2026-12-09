<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\ControlGlMap;
use App\Services\GlIntegrity\IntegrityFinding;
use Illuminate\Support\Facades\DB;

/**
 * Per control GL: the GL's net credit balance equals what the sub-ledgers say
 * it should hold — the ledger balances of the savings accounts whose product
 * maps to it, plus the principal of the active fixed deposits / target savings
 * whose product maps to it (one GL can serve both, e.g. a savings product and
 * the FD product sharing "FIXED DEPOSIT").
 *
 * Compares current balances with all journals (no date cut-off): balances are
 * a current figure, and rollovers post journals dated the next business day.
 */
final class ControlGlBalanceCheck implements IntegrityCheck
{
    public const CODE = 'control_gl_balance';

    public function code(): string
    {
        return self::CODE;
    }

    public function run(int $companyId, string $asOfDate): iterable
    {
        $savingsMap = ControlGlMap::forCompany($companyId, ControlGlMap::SAVINGS_TYPES);
        $depositMap = ControlGlMap::forCompany($companyId, ControlGlMap::DEPOSIT_TYPES);

        $productsByGl = [];
        foreach ($savingsMap as $productId => $mapping) {
            if (! empty($mapping->control_gl)) {
                $productsByGl[(int) $mapping->control_gl]['savings'][] = (int) $productId;
            }
        }
        foreach ($depositMap as $productId => $mapping) {
            if (! empty($mapping->control_gl)) {
                $productsByGl[(int) $mapping->control_gl]['deposit'][] = (int) $productId;
            }
        }

        $findings = [];
        foreach ($productsByGl as $glId => $products) {
            $savingsKobo = empty($products['savings']) ? 0 : (int) DB::table('savings')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereIn('savings_product_id', $products['savings'])
                ->selectRaw('ROUND(COALESCE(SUM(ledger_balance), 0) * 100) AS kobo')
                ->value('kobo');

            $depositKobo = empty($products['deposit']) ? 0 : (int) DB::table('fixed_deposits')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->whereIn('savings_product_id', $products['deposit'])
                ->selectRaw('ROUND(COALESCE(SUM(amount), 0) * 100) AS kobo')
                ->value('kobo');

            $byLinkType = DB::table('journals')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->where('coa_id', $glId)
                ->groupBy('link_type')
                ->selectRaw('link_type, COUNT(*) AS line_count, ROUND((SUM(COALESCE(credit_amount, 0)) - SUM(COALESCE(debit_amount, 0))) * 100) AS net_kobo')
                ->get();

            $glKobo = (int) $byLinkType->sum('net_kobo');
            $expectedKobo = $savingsKobo + $depositKobo;

            if ($glKobo === $expectedKobo) {
                continue;
            }

            $deletedResidueKobo = (int) DB::table('journals as j')
                ->join('savings as s', 's.id', '=', 'j.link_id')
                ->where('j.company_id', $companyId)
                ->whereNull('j.deleted_at')
                ->where('j.coa_id', $glId)
                ->where('j.link_type', 'savings')
                ->whereNotNull('s.deleted_at')
                ->selectRaw('ROUND((COALESCE(SUM(j.credit_amount), 0) - COALESCE(SUM(j.debit_amount), 0)) * 100) AS kobo')
                ->value('kobo');

            $findings[] = new IntegrityFinding(
                checkCode: self::CODE,
                subjectType: 'gl',
                subjectId: $glId,
                subjectRef: null,
                coaId: $glId,
                expected: $expectedKobo / 100,
                actual: $glKobo / 100,
                difference: ($glKobo - $expectedKobo) / 100,
                details: [
                    'savings_products' => $products['savings'] ?? [],
                    'deposit_products' => $products['deposit'] ?? [],
                    'savings_ledger_balance' => $savingsKobo / 100,
                    'active_deposit_principal' => $depositKobo / 100,
                    'deleted_savings_residue' => $deletedResidueKobo / 100,
                    'gl_net_by_link_type' => $byLinkType
                        ->mapWithKeys(fn ($r) => [(string) ($r->link_type ?? '(none)') => ((int) $r->net_kobo) / 100])
                        ->all(),
                ],
            );
        }

        return $findings;
    }
}

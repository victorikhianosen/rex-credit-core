<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\ControlGlMap;
use App\Services\GlIntegrity\IntegrityFinding;
use Illuminate\Support\Facades\DB;

/**
 * Per fixed deposit / target savings plan: the principal journals linked to
 * it on its product's control GL net to its amount while it is active, and to
 * zero once it has matured, been paid or terminated.
 *
 * Catches a deposit booked without a principal journal, and a rollover that
 * leaves the rolled amount linked to the old deposit — a total-level check
 * cannot see either, because the GL total can still be right.
 *
 * Deposits whose product has no mapping in their own company are reported by
 * gl_mapping_integrity instead.
 */
final class DepositPrincipalParityCheck implements IntegrityCheck
{
    public const CODE = 'deposit_principal_parity';

    private const CLOSED_STATUSES = ['matured', 'paid', 'terminated', 'closed', 'liquidated'];

    public function code(): string
    {
        return self::CODE;
    }

    public function run(int $companyId, string $asOfDate): iterable
    {
        $mappings = ControlGlMap::forCompany($companyId, ControlGlMap::DEPOSIT_TYPES);
        if ($mappings->isEmpty()) {
            return [];
        }

        $principal = DB::table('journals')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('link_type', 'FixedDeposit')
            ->groupBy('link_id', 'coa_id')
            ->selectRaw('link_id, coa_id, SUM(COALESCE(credit_amount, 0)) - SUM(COALESCE(debit_amount, 0)) AS net');

        $deposits = DB::table('fixed_deposits')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->whereIn('savings_product_id', $mappings->keys()->all())
            ->whereIn('status', array_merge(['active'], self::CLOSED_STATUSES))
            ->orderBy('id')
            ->get(['id', 'fd_account_no', 'account_type', 'status', 'amount', 'savings_product_id']);

        if ($deposits->isEmpty()) {
            return [];
        }

        $nets = DB::query()->fromSub($principal, 'p')
            ->whereIn('link_id', $deposits->pluck('id')->all())
            ->get()
            ->groupBy('link_id');

        $findings = [];
        foreach ($deposits as $deposit) {
            $glId = (int) $mappings->get($deposit->savings_product_id)->control_gl;
            $line = ($nets->get($deposit->id) ?? collect())->firstWhere('coa_id', $glId);
            $actualKobo = (int) round(100 * (float) ($line->net ?? 0));
            $expectedKobo = $deposit->status === 'active' ? (int) round(100 * (float) $deposit->amount) : 0;

            if ($actualKobo === $expectedKobo) {
                continue;
            }

            $findings[] = new IntegrityFinding(
                checkCode: self::CODE,
                subjectType: 'fixed_deposit',
                subjectId: (int) $deposit->id,
                subjectRef: $deposit->fd_account_no,
                coaId: $glId,
                expected: $expectedKobo / 100,
                actual: $actualKobo / 100,
                difference: ($actualKobo - $expectedKobo) / 100,
                details: [
                    'status' => $deposit->status,
                    'account_type' => $deposit->account_type,
                    'savings_product_id' => (int) $deposit->savings_product_id,
                ],
            );
        }

        return $findings;
    }
}

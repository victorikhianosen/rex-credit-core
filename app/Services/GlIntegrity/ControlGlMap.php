<?php

namespace App\Services\GlIntegrity;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A company's own product => GL mappings (account_gl_mappings), always read
 * with an explicit company filter: CompanyScope only filters when a user is
 * logged in, so model lookups from queued jobs can match another tenant's row.
 */
final class ControlGlMap
{
    public const SAVINGS_TYPES = ['savings'];
    public const DEPOSIT_TYPES = ['fixed_deposit', 'target_savings'];

    /** @return Collection<int, object> product_id => mapping row (lowest id wins) */
    public static function forCompany(int $companyId, array $productTypes): Collection
    {
        return DB::table('account_gl_mappings')
            ->where('company_id', $companyId)
            ->whereIn('product_type', $productTypes)
            ->orderBy('id')
            ->get()
            ->unique('product_id')
            ->keyBy('product_id');
    }

    /** The control GL of one savings product, or null when the company has no mapping for it. */
    public static function savingsControlGl(int $companyId, int $productId): ?int
    {
        $gl = DB::table('account_gl_mappings')
            ->where('company_id', $companyId)
            ->where('product_type', 'savings')
            ->where('product_id', $productId)
            ->orderBy('id')
            ->value('control_gl');

        return $gl === null ? null : (int) $gl;
    }
}

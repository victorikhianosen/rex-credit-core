<?php

namespace App\Services\GlIntegrity\Checks;

use App\Services\GlIntegrity\ControlGlMap;
use App\Services\GlIntegrity\IntegrityFinding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The company's product => GL configuration is its own:
 *  - every GL a mapping names exists and belongs to the mapping's company;
 *  - every product its savings accounts / deposits use belongs to the company
 *    and has a mapping of the right type in the company.
 *
 * When this fails, postings land on another tenant's GL or on an unrelated
 * GL, and every downstream balance check for that product is meaningless.
 */
final class GlMappingIntegrityCheck implements IntegrityCheck
{
    public const CODE = 'gl_mapping_integrity';

    public function code(): string
    {
        return self::CODE;
    }

    public function run(int $companyId, string $asOfDate): iterable
    {
        return array_merge(
            $this->mappingsPointingOutsideCompany($companyId),
            $this->productsInUseWithoutOwnMapping($companyId),
        );
    }

    private function mappingsPointingOutsideCompany(int $companyId): array
    {
        $glColumns = array_values(array_filter(
            Schema::getColumnListing('account_gl_mappings'),
            fn (string $column) => str_ends_with($column, '_gl')
        ));

        $mappings = DB::table('account_gl_mappings')->where('company_id', $companyId)->orderBy('id')->get();

        $glIds = [];
        foreach ($mappings as $mapping) {
            foreach ($glColumns as $column) {
                if (is_numeric($mapping->{$column} ?? null) && (int) $mapping->{$column} > 0) {
                    $glIds[] = (int) $mapping->{$column};
                }
            }
        }

        $glCompanies = DB::table('chart_of_accounts')
            ->whereIn('id', array_unique($glIds))
            ->pluck('company_id', 'id');

        $findings = [];
        foreach ($mappings as $mapping) {
            foreach ($glColumns as $column) {
                $value = $mapping->{$column} ?? null;
                if (! is_numeric($value) || (int) $value <= 0) {
                    continue;
                }
                $glId = (int) $value;
                $glCompany = $glCompanies->get($glId);
                if ($glCompany !== null && (int) $glCompany === $companyId) {
                    continue;
                }

                $findings[] = new IntegrityFinding(
                    checkCode: self::CODE,
                    subjectType: 'gl_mapping',
                    subjectId: (int) $mapping->id,
                    subjectRef: $column,
                    coaId: $glId,
                    expected: null,
                    actual: null,
                    difference: 0.0,
                    details: [
                        'reason' => $glCompany === null ? 'gl_missing' : 'gl_of_other_company',
                        'product_type' => $mapping->product_type,
                        'product_id' => (int) $mapping->product_id,
                        'gl_company_id' => $glCompany === null ? null : (int) $glCompany,
                    ],
                );
            }
        }

        return $findings;
    }

    private function productsInUseWithoutOwnMapping(int $companyId): array
    {
        $inUse = [
            'savings' => [
                'types' => ControlGlMap::SAVINGS_TYPES,
                'products' => DB::table('savings')->where('company_id', $companyId)->whereNull('deleted_at')
                    ->groupBy('savings_product_id')->selectRaw('savings_product_id AS product_id, COUNT(*) AS n')->get(),
            ],
            'deposit' => [
                'types' => ControlGlMap::DEPOSIT_TYPES,
                'products' => DB::table('fixed_deposits')->where('company_id', $companyId)->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->groupBy('savings_product_id')->selectRaw('savings_product_id AS product_id, COUNT(*) AS n')->get(),
            ],
        ];

        $findings = [];
        foreach ($inUse as $kind => $spec) {
            $productIds = $spec['products']->pluck('product_id')->filter()->map(fn ($id) => (int) $id)->all();
            if (empty($productIds)) {
                continue;
            }

            $mapped = ControlGlMap::forCompany($companyId, $spec['types']);
            $productCompanies = DB::table('savings_products')->whereIn('id', $productIds)->pluck('company_id', 'id');

            foreach ($spec['products'] as $row) {
                $productId = (int) $row->product_id;
                if ($productId <= 0) {
                    continue;
                }
                $productCompany = $productCompanies->get($productId);
                $reasons = [];
                if ($productCompany === null) {
                    $reasons[] = 'product_missing';
                } elseif ((int) $productCompany !== $companyId) {
                    $reasons[] = 'product_of_other_company';
                }
                if (! $mapped->has($productId) || empty($mapped->get($productId)->control_gl)) {
                    $reasons[] = 'no_own_company_mapping';
                }
                if (empty($reasons)) {
                    continue;
                }

                $findings[] = new IntegrityFinding(
                    checkCode: self::CODE,
                    subjectType: 'savings_product',
                    subjectId: $productId,
                    subjectRef: $kind,
                    coaId: null,
                    expected: null,
                    actual: null,
                    difference: 0.0,
                    details: [
                        'reasons' => $reasons,
                        'accounts_using_it' => (int) $row->n,
                        'product_company_id' => $productCompany === null ? null : (int) $productCompany,
                    ],
                );
            }
        }

        return $findings;
    }
}

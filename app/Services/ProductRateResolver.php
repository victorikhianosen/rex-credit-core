<?php

namespace App\Services;

use App\Models\FixedDeposit;
use App\Models\SavingsProduct;
use App\Scopes\CompanyScope;

/**
 * Interest rates for RexVault (fixed_deposit) and RexSave (target_savings)
 * come from the product's settings — rate tiers in
 * savings_products.configuration.tiers, set on the rexcore product screen —
 * and only fall back to code when the product has none:
 *
 *   fixed_deposit   tiers → FALLBACK_FD_TIERS (the rates that were hardcoded
 *                   in InvestmentController). The flat interest_rate_per_annum
 *                   is not used for FD; rexcore hides it on the FD form.
 *   target_savings  tiers → the product's flat interest_rate_per_annum, which
 *                   is exactly what every RexSave plan used before tiers, so a
 *                   product without tiers behaves as it always has.
 *
 * A tier is {"min_days": int, "rate": % p.a.}; a term gets the rate of the
 * last tier whose min_days it reaches. *
 * Kept identical to rexmobileapp's App\Services\ProductRateResolver — the
 * mobile API books customer plans, this repo books staff plans and edits the
 * tiers; both must price a term the same way.
 */
class ProductRateResolver
{
    public const FALLBACK_FD_TIERS = [
        ['min_days' => 30, 'rate' => 18.0],
        ['min_days' => 180, 'rate' => 19.0],
        ['min_days' => 270, 'rate' => 22.0],
    ];

    /**
     * The company's latest active (not soft-deleted) product of this type.
     * CompanyScope is lifted and the company applied explicitly, so this
     * works for guests and queue workers too.
     */
    public static function latestProduct(int $companyId, string $accountType): ?SavingsProduct
    {
        return SavingsProduct::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->where('account_type', $accountType)
            ->orderByDesc('id')
            ->first();
    }

    /**
     * The product's own tiers, valid entries only, ascending by min_days.
     *
     * @return array<int, array{min_days: int, rate: float}>
     */
    public static function productTiers(?SavingsProduct $product): array
    {
        if (! $product) {
            return [];
        }

        $config = $product->configuration;
        while (is_string($config)) {
            $config = json_decode($config, true);
        }

        $tiers = collect(is_array($config) ? ($config['tiers'] ?? []) : [])
            ->filter(fn ($tier) => is_array($tier)
                && isset($tier['min_days'], $tier['rate'])
                && is_numeric($tier['min_days'])
                && is_numeric($tier['rate']))
            ->map(fn ($tier) => ['min_days' => (int) $tier['min_days'], 'rate' => (float) $tier['rate']])
            ->sortBy('min_days')
            ->values()
            ->all();

        return $tiers;
    }

    /** % p.a. from the product's own tiers only, or null when none matches the term. */
    public static function productTierRate(?SavingsProduct $product, int $termDays): ?float
    {
        return self::rateForTerm(self::productTiers($product), $termDays);
    }

    /** FD tiers in force: the product's, else the code fallback. */
    public static function fixedDepositTiers(?SavingsProduct $product): array
    {
        return self::productTiers($product) ?: self::FALLBACK_FD_TIERS;
    }

    /** % p.a. for an FD term, or null when the term is shorter than the first tier. */
    public static function fixedDepositRate(?SavingsProduct $product, int $termDays): ?float
    {
        return self::rateForTerm(self::fixedDepositTiers($product), $termDays);
    }

    /**
     * % p.a. for a RexSave term: the matching product tier, else the flat
     * product rate (also when the term is shorter than the first tier, so
     * adding tiers can never leave a term without a rate it had before).
     */
    public static function targetSavingsRate(?SavingsProduct $product, int $termDays): ?float
    {
        $tierRate = self::productTierRate($product, $termDays);
        if ($tierRate !== null) {
            return $tierRate;
        }

        return $product && $product->interest_rate_per_annum !== null
            ? (float) $product->interest_rate_per_annum
            : null;
    }

    /** WHT % from the product, else the same default booking already used. */
    public static function withholdingTaxRate(?SavingsProduct $product): float
    {
        return $product && $product->withholding_tax_rate !== null
            ? (float) $product->withholding_tax_rate
            : FixedDeposit::DEFAULT_RATE;
    }

    private static function rateForTerm(array $tiers, int $termDays): ?float
    {
        $rate = null;
        foreach ($tiers as $tier) {
            if ($termDays >= $tier['min_days']) {
                $rate = $tier['rate'];
            }
        }

        return $rate;
    }
}

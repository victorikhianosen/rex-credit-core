<?php

namespace Tests\Unit;

use App\Models\SavingsProduct;
use App\Services\ProductRateResolver;
use Tests\TestCase;

/**
 * RexVault / RexSave rates: product tiers first, code fallback (FD) or the
 * flat product rate (TS) only when the product has no tiers. No database.
 */
class ProductRateResolverTest extends TestCase
{
    private function product(?array $tiers, $flatRate = '18.00', $wht = '10.00', bool $asString = true): SavingsProduct
    {
        $product = new SavingsProduct;
        $config = $tiers === null ? null : ['tiers' => $tiers, 'other_setting' => 'kept'];
        $product->configuration = $config !== null && $asString ? json_encode($config) : $config;
        $product->interest_rate_per_annum = $flatRate;
        $product->withholding_tax_rate = $wht;

        return $product;
    }

    public function test_fd_without_tiers_uses_the_code_fallback_not_the_flat_rate(): void
    {
        $product = $this->product(null, flatRate: '18.00');

        $this->assertSame(18.0, ProductRateResolver::fixedDepositRate($product, 30));
        $this->assertSame(18.0, ProductRateResolver::fixedDepositRate($product, 90));
        $this->assertSame(19.0, ProductRateResolver::fixedDepositRate($product, 180));
        $this->assertSame(22.0, ProductRateResolver::fixedDepositRate($product, 720));
        $this->assertNull(ProductRateResolver::fixedDepositRate($product, 29));
        $this->assertSame(ProductRateResolver::FALLBACK_FD_TIERS, ProductRateResolver::fixedDepositTiers($product));
    }

    public function test_fd_product_tiers_replace_the_fallback(): void
    {
        $product = $this->product([
            ['min_days' => 360, 'rate' => 20],
            ['min_days' => 30, 'rate' => 15.5],
        ]);

        $this->assertSame(15.5, ProductRateResolver::fixedDepositRate($product, 30));
        $this->assertSame(15.5, ProductRateResolver::fixedDepositRate($product, 359));
        $this->assertSame(20.0, ProductRateResolver::fixedDepositRate($product, 720));
        // Sorted ascending regardless of how they were saved.
        $this->assertSame([30, 360], array_column(ProductRateResolver::fixedDepositTiers($product), 'min_days'));
    }

    public function test_configuration_may_be_an_array_or_a_json_string(): void
    {
        $tiers = [['min_days' => 30, 'rate' => 12]];

        $this->assertSame(12.0, ProductRateResolver::fixedDepositRate($this->product($tiers, asString: false), 60));
        $this->assertSame(12.0, ProductRateResolver::fixedDepositRate($this->product($tiers, asString: true), 60));
    }

    public function test_invalid_tier_rows_are_ignored_and_empty_tiers_fall_back(): void
    {
        $product = $this->product([['min_days' => 'abc', 'rate' => 30], ['rate' => 40], 'junk']);

        $this->assertSame([], ProductRateResolver::productTiers($product));
        $this->assertSame(22.0, ProductRateResolver::fixedDepositRate($product, 300));
    }

    public function test_ts_without_tiers_is_exactly_the_flat_product_rate(): void
    {
        $product = $this->product(null, flatRate: '14.00');

        $this->assertSame(14.0, ProductRateResolver::targetSavingsRate($product, 30));
        $this->assertSame(14.0, ProductRateResolver::targetSavingsRate($product, 720));
        $this->assertNull(ProductRateResolver::targetSavingsRate($this->product(null, flatRate: null), 90));
    }

    public function test_ts_tiers_apply_by_term_and_short_terms_keep_the_flat_rate(): void
    {
        $product = $this->product([
            ['min_days' => 90, 'rate' => 15],
            ['min_days' => 360, 'rate' => 17],
        ], flatRate: '14.00');

        $this->assertSame(14.0, ProductRateResolver::targetSavingsRate($product, 30));
        $this->assertSame(15.0, ProductRateResolver::targetSavingsRate($product, 180));
        $this->assertSame(17.0, ProductRateResolver::targetSavingsRate($product, 360));
    }

    public function test_withholding_tax_comes_from_the_product_with_the_booking_default(): void
    {
        $this->assertSame(7.5, ProductRateResolver::withholdingTaxRate($this->product(null, wht: '7.50')));
        $this->assertSame(0.0, ProductRateResolver::withholdingTaxRate($this->product(null, wht: '0.00')));
        $this->assertSame(10.0, ProductRateResolver::withholdingTaxRate($this->product(null, wht: null)));
        $this->assertSame(10.0, ProductRateResolver::withholdingTaxRate(null));
    }
}

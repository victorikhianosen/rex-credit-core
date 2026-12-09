<?php

namespace App\Services\CreditAi;

/**
 * The memo's calculation rules, in code. The LLM receives these results and
 * must use them as given; it no longer does arithmetic.
 *
 * Every figure is null when an input is missing, and `missing` says which
 * input — so "cannot compute" is explicit rather than silently wrong.
 */
final class CreditCalculator
{
    /**
     * @param  array  $facts  normalised FactExtractor facts
     * @param  array  $inputs  loan_amount, tenor_months, avg_monthly_inflow (fallbacks from the application / statement)
     */
    public function calculate(array $facts, array $inputs): array
    {
        $missing = [];

        $loan = $facts['loan_amount_requested'] ?? null ?: ($inputs['loan_amount'] ?? null);
        $tenor = $facts['tenor_months'] ?? null ?: ($inputs['tenor_months'] ?? null);
        $rate = $facts['monthly_rate_pct'] ?? null;
        $fsv = $facts['collateral_fsv'] ?? null;
        $avgInflow = $inputs['avg_monthly_inflow'] ?? null;

        $contractTotal = $facts['contract_total'] ?? null;
        if ($contractTotal === null && ! empty($facts['contract_items'])) {
            $sum = 0.0;
            foreach ($facts['contract_items'] as $item) {
                $sum += (float) (FactExtractor::number(is_array($item) ? ($item['amount'] ?? null) : null) ?? 0);
            }
            $contractTotal = $sum > 0 ? $sum : null;
        }
        $expectedRevenue = $facts['expected_revenue'] ?? null ?: $contractTotal;
        $running = $facts['running_liabilities_rex'] ?? null;

        foreach (['loan amount' => $loan, 'tenor' => $tenor, 'pricing' => $rate, 'collateral FSV' => $fsv,
            'LPO / invoice value' => $contractTotal, 'bank statement' => $avgInflow] as $label => $value) {
            if ($value === null) {
                $missing[] = $label;
            }
        }

        $newLiability = ($loan && $tenor && $rate !== null) ? $loan * (1 + ($rate / 100) * $tenor) : null;
        $totalLiability = $newLiability === null ? null : $newLiability + (float) ($running ?? 0);
        $buffer = ($expectedRevenue !== null && $totalLiability !== null) ? $expectedRevenue - $totalLiability : null;
        $monthlyObligation = ($newLiability !== null && $tenor) ? $newLiability / $tenor : null;

        return [
            'loan_amount' => self::r($loan),
            'tenor_months' => $tenor === null ? null : (float) $tenor,
            'contract_total' => self::r($contractTotal),
            'loan_to_contract_pct' => ($loan && $contractTotal) ? self::r($loan / $contractTotal * 100) : null,
            'new_liability_pi' => self::r($newLiability),
            'running_liability' => self::r($running),
            'total_rex_liability' => self::r($totalLiability),
            'expected_revenue' => self::r($expectedRevenue),
            'income_buffer' => self::r($buffer),
            'income_buffer_pct' => ($buffer !== null && $expectedRevenue) ? self::r($buffer / $expectedRevenue * 100) : null,
            'avg_monthly_cash_flow' => self::r($avgInflow),
            'monthly_obligation' => self::r($monthlyObligation),
            'cashflow_coverage_x' => ($avgInflow !== null && $monthlyObligation) ? self::r($avgInflow / $monthlyObligation) : null,
            'collateral_coverage_pct' => ($fsv !== null && $loan) ? self::r($fsv / $loan * 100) : null,
            'missing' => $missing,
        ];
    }

    private static function r(?float $value): ?float
    {
        return $value === null ? null : round($value, 2);
    }
}

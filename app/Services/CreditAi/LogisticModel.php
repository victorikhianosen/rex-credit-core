<?php

namespace App\Services\CreditAi;

/**
 * L2-regularised logistic regression on standardised features, trained by
 * gradient descent. Small, explainable and auditable: every prediction can be
 * broken into per-feature contributions (coefficient × standardised value),
 * which become the reason codes on the memo.
 *
 * Missing values are imputed with the training mean, so they contribute 0.
 */
final class LogisticModel
{
    public function __construct(
        public readonly array $features,
        public readonly array $coefficients,
        public readonly float $intercept,
        public readonly array $means,
        public readonly array $stds,
    ) {
    }

    /**
     * @param  list<array<string, float|int|bool|null>>  $rows
     * @param  list<int>  $labels  1 = bad
     */
    public static function train(array $features, array $rows, array $labels, float $l2 = 1.0, int $iterations = 500, float $learningRate = 0.1): self
    {
        $n = count($rows);
        $means = $stds = [];
        foreach ($features as $f) {
            $values = array_values(array_filter(array_map(fn ($r) => self::num($r[$f] ?? null), $rows), fn ($v) => $v !== null));
            $mean = $values ? array_sum($values) / count($values) : 0.0;
            $var = $values ? array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $values)) / count($values) : 0.0;
            $means[$f] = $mean;
            $stds[$f] = $var > 0 ? sqrt($var) : 1.0;
        }

        $model = new self($features, array_fill_keys($features, 0.0), 0.0, $means, $stds);
        $x = array_map(fn ($r) => $model->standardise($r), $rows);

        $prior = array_sum($labels) / max(1, $n);
        $w = array_fill_keys($features, 0.0);
        $b = $prior > 0 && $prior < 1 ? log($prior / (1 - $prior)) : 0.0;

        for ($it = 0; $it < $iterations; $it++) {
            $gradW = array_fill_keys($features, 0.0);
            $gradB = 0.0;
            foreach ($x as $i => $xi) {
                $z = $b;
                foreach ($features as $f) {
                    $z += $w[$f] * $xi[$f];
                }
                $err = self::sigmoid($z) - $labels[$i];
                $gradB += $err;
                foreach ($features as $f) {
                    $gradW[$f] += $err * $xi[$f];
                }
            }
            foreach ($features as $f) {
                $w[$f] -= $learningRate * ($gradW[$f] / $n + $l2 * $w[$f] / $n);
            }
            $b -= $learningRate * $gradB / $n;
        }

        return new self($features, $w, $b, $means, $stds);
    }

    public function predict(array $row): float
    {
        return self::sigmoid($this->logit($row));
    }

    /** Per-feature contribution to the log-odds of being bad; positive = riskier. */
    public function contributions(array $row): array
    {
        $x = $this->standardise($row);
        $out = [];
        foreach ($this->features as $f) {
            $out[$f] = round($this->coefficients[$f] * $x[$f], 4);
        }
        arsort($out);

        return $out;
    }

    public function toArray(): array
    {
        return [
            'coefficients' => $this->coefficients,
            'intercept' => $this->intercept,
            'means' => $this->means,
            'stds' => $this->stds,
        ];
    }

    public static function fromArray(array $features, array $params): self
    {
        return new self($features, $params['coefficients'], (float) $params['intercept'], $params['means'], $params['stds']);
    }

    private function logit(array $row): float
    {
        $z = $this->intercept;
        foreach ($this->standardise($row) as $f => $v) {
            $z += $this->coefficients[$f] * $v;
        }

        return $z;
    }

    private function standardise(array $row): array
    {
        $out = [];
        foreach ($this->features as $f) {
            $v = self::num($row[$f] ?? null);
            $out[$f] = $v === null ? 0.0 : ($v - $this->means[$f]) / $this->stds[$f];
        }

        return $out;
    }

    private static function num(mixed $v): ?float
    {
        if (is_bool($v)) {
            return $v ? 1.0 : 0.0;
        }

        return is_numeric($v) ? (float) $v : null;
    }

    private static function sigmoid(float $z): float
    {
        return 1 / (1 + exp(-max(-35, min(35, $z))));
    }
}

<?php

namespace App\Services\CreditAi;

/** Model performance measures used in training and monitoring. */
final class Metrics
{
    /**
     * Area under the ROC curve: the chance a random bad loan is scored riskier
     * than a random good one (0.5 = coin toss). Ties count half.
     */
    public static function auc(array $scores, array $labels): ?float
    {
        $pairs = [];
        foreach ($scores as $i => $s) {
            $pairs[] = [(float) $s, (int) $labels[$i]];
        }
        $bads = count(array_filter($pairs, fn ($p) => $p[1] === 1));
        $goods = count($pairs) - $bads;
        if ($bads === 0 || $goods === 0) {
            return null;
        }

        usort($pairs, fn ($a, $b) => $a[0] <=> $b[0]);

        // Rank-sum (Mann–Whitney) with average ranks for ties.
        $rankSumBad = 0.0;
        $n = count($pairs);
        for ($i = 0; $i < $n;) {
            $j = $i;
            while ($j + 1 < $n && $pairs[$j + 1][0] === $pairs[$i][0]) {
                $j++;
            }
            $avgRank = ($i + $j) / 2 + 1;
            for ($k = $i; $k <= $j; $k++) {
                if ($pairs[$k][1] === 1) {
                    $rankSumBad += $avgRank;
                }
            }
            $i = $j + 1;
        }

        return round(($rankSumBad - $bads * ($bads + 1) / 2) / ($bads * $goods), 4);
    }

    public static function gini(?float $auc): ?float
    {
        return $auc === null ? null : round(2 * $auc - 1, 4);
    }

    /** Largest gap between the cumulative bad and good distributions. */
    public static function ks(array $scores, array $labels): ?float
    {
        $bads = array_sum($labels);
        $goods = count($labels) - $bads;
        if ($bads === 0 || $goods === 0) {
            return null;
        }
        $order = array_keys($scores);
        usort($order, fn ($a, $b) => $scores[$b] <=> $scores[$a]);

        $cb = $cg = $ks = 0.0;
        foreach ($order as $i) {
            if ($labels[$i]) {
                $cb += 1 / $bads;
            } else {
                $cg += 1 / $goods;
            }
            $ks = max($ks, abs($cb - $cg));
        }

        return round($ks, 4);
    }

    public static function brier(array $pds, array $labels): ?float
    {
        if (empty($pds)) {
            return null;
        }
        $sum = 0.0;
        foreach ($pds as $i => $p) {
            $sum += ($p - $labels[$i]) ** 2;
        }

        return round($sum / count($pds), 5);
    }

    /** Predicted vs actual bad rate in score-ordered bands (default deciles). */
    public static function calibration(array $pds, array $labels, int $bands = 10): array
    {
        $order = array_keys($pds);
        usort($order, fn ($a, $b) => $pds[$a] <=> $pds[$b]);
        $size = max(1, (int) ceil(count($order) / $bands));

        $out = [];
        foreach (array_chunk($order, $size) as $chunk) {
            $predicted = array_sum(array_map(fn ($i) => $pds[$i], $chunk)) / count($chunk);
            $actual = array_sum(array_map(fn ($i) => $labels[$i], $chunk)) / count($chunk);
            $out[] = ['n' => count($chunk), 'predicted' => round($predicted, 4), 'actual' => round($actual, 4)];
        }

        return $out;
    }

    /**
     * Population stability index between two samples of a score, on the
     * baseline's decile edges. < 0.1 stable, 0.1–0.25 watch, > 0.25 shifted.
     */
    public static function psi(array $baseline, array $current, int $bins = 10): ?float
    {
        if (count($baseline) < $bins || count($current) === 0) {
            return null;
        }
        sort($baseline);
        $edges = [];
        for ($i = 1; $i < $bins; $i++) {
            $edges[] = $baseline[(int) floor($i * count($baseline) / $bins)];
        }

        $bucket = function (array $values) use ($edges, $bins) {
            $counts = array_fill(0, $bins, 0);
            foreach ($values as $v) {
                $b = 0;
                while ($b < $bins - 1 && $v > $edges[$b]) {
                    $b++;
                }
                $counts[$b]++;
            }

            return array_map(fn ($c) => max($c / count($values), 0.0001), $counts);
        };

        $e = $bucket($baseline);
        $a = $bucket($current);
        $psi = 0.0;
        for ($i = 0; $i < $bins; $i++) {
            $psi += ($a[$i] - $e[$i]) * log($a[$i] / $e[$i]);
        }

        return round($psi, 4);
    }
}

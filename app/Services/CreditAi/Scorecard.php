<?php

namespace App\Services\CreditAi;

/**
 * Expert scorecard: points per feature band set by the credit team, turned
 * into a PD with the usual points-to-double-the-odds scaling. It is the risk
 * grade until enough loans mature to train a statistical model, and the
 * benchmark that model has to beat.
 *
 * Band = [min, max, points], both ends inclusive, null = open; first match wins.
 * A missing feature scores 0 and is listed as such.
 */
final class Scorecard
{
    public function score(array $features, ?array $config = null): array
    {
        $config ??= (array) config('credit_ai.scorecard');

        if (empty($config['factors']) || empty($config['pdo']) || !isset($config['base_points'], $config['base_odds'])) {
            throw new \RuntimeException(
                'credit_ai.scorecard is not configured (base_points/factors/base_odds/pdo) — '
                .'automated risk scoring cannot run until the credit team supplies these values.'
            );
        }

        $points = (float) $config['base_points'];
        $contributions = [];
        $missing = [];

        foreach ($config['factors'] as $factor) {
            $name = $factor['feature'];
            $value = $features[$name] ?? null;
            if ($value === null || ! is_numeric($value)) {
                $missing[] = $name;
                continue;
            }
            foreach ($factor['bands'] as [$min, $max, $bandPoints]) {
                if (($min === null || $value >= $min) && ($max === null || $value <= $max)) {
                    $points += $bandPoints;
                    $contributions[$name] = (float) $bandPoints;
                    break;
                }
            }
        }

        // odds(good:bad) = base_odds × 2^((points − base_points) / pdo)
        $odds = $config['base_odds'] * (2 ** (($points - $config['base_points']) / $config['pdo']));
        $pd = 1 / (1 + $odds);

        asort($contributions);

        return [
            'pd' => round($pd, 6),
            'score' => round($points, 1),
            'contributions' => $contributions,
            'missing' => $missing,
            // Most negative contributions first: what pulls the grade down.
            'reasons' => array_slice(array_keys(array_filter($contributions, fn ($p) => $p < 0)), 0, 3),
        ];
    }
}

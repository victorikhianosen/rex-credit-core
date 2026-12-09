<?php

namespace App\Services\CreditAi;

/**
 * Credit policy rules (config credit_ai.policy), evaluated in code over
 * {facts, calc, features}. A knockout forces Decline; a condition caps the
 * recommendation at Conditional Approval and becomes a condition precedent.
 *
 * A comparison whose value is unknown is "not evaluated" rather than passed —
 * the matching *_missing rule is what flags the gap.
 */
final class PolicyEngine
{
    /** @return list<array{id: string, type: string, text: string, triggered: bool, evaluated: bool, value: mixed}> */
    public function evaluate(array $context, ?array $rules = null): array
    {
        $results = [];
        foreach ($rules ?? (array) config('credit_ai.policy', []) as $rule) {
            $value = data_get($context, $rule['field']);
            [$evaluated, $triggered] = $this->test($value, (string) $rule['op'], $rule['value'] ?? null);

            $results[] = [
                'id' => (string) $rule['id'],
                'type' => (string) ($rule['type'] ?? 'condition'),
                'text' => (string) ($rule['text'] ?? $rule['id']),
                'triggered' => $triggered,
                'evaluated' => $evaluated,
                'value' => $value,
            ];
        }

        return $results;
    }

    /** @return array{0: bool, 1: bool} [evaluated, triggered] */
    private function test(mixed $value, string $op, mixed $threshold): array
    {
        $isMissing = $value === null || $value === '' || $value === [];

        return match ($op) {
            'missing' => [true, $isMissing],
            'present' => [true, ! $isMissing],
            'true' => $isMissing ? [false, false] : [true, (bool) $value === true],
            'false' => $isMissing ? [false, false] : [true, (bool) $value === false],
            default => $isMissing || ! is_numeric($value) ? [false, false] : [true, match ($op) {
                '<' => $value < $threshold,
                '<=' => $value <= $threshold,
                '>' => $value > $threshold,
                '>=' => $value >= $threshold,
                '==' => $value == $threshold,
                '!=' => $value != $threshold,
                default => false,
            }],
        };
    }

    public static function knockouts(array $results): array
    {
        return array_values(array_filter($results, fn ($r) => $r['triggered'] && $r['type'] === 'knockout'));
    }

    public static function conditions(array $results): array
    {
        return array_values(array_filter($results, fn ($r) => $r['triggered'] && $r['type'] === 'condition'));
    }
}

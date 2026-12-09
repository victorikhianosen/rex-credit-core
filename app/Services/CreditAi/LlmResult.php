<?php

namespace App\Services\CreditAi;

/** One completed LLM call: what came back, from which model, at what cost. */
final class LlmResult
{
    public function __construct(
        public readonly string $content,
        public readonly ?string $model,
        public readonly ?int $tokensIn,
        public readonly ?int $tokensOut,
        public readonly ?float $costUsd,
        public readonly int $latencyMs,
        public readonly ?int $callId,
    ) {
    }

    /** The first JSON object in the reply (bare, or inside a ```json fence); null when none parses. */
    public function json(): ?array
    {
        return self::extractJson($this->content);
    }

    public static function extractJson(string $text): ?array
    {
        if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/s', $text, $m)) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $decoded = json_decode(trim($text), true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end > $start) {
            $decoded = json_decode(substr($text, $start, $end - $start + 1), true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }
}

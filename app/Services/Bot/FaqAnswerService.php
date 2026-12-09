<?php

namespace App\Services\Bot;

use App\Models\BotFaq;
use App\Models\BotFaqAnswerLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FaqAnswerService
{
    private const STOP_WORDS = [
        'a', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'can', 'do', 'does',
        'for', 'from', 'how', 'i', 'in', 'is', 'it', 'me', 'my', 'of', 'on',
        'or', 'our', 'please', 'rex', 'the', 'to', 'we', 'what', 'where',
        'who', 'why', 'with', 'you', 'your',
    ];

    public function __construct(
        private FaqWebAnswerService $webAnswer,
    ) {}

    public function answer(
        string $question,
        string $channel = 'whatsapp',
        ?int $companyId = null,
        ?string $identifier = null,
        ?int $borrowerId = null,
        bool $allowWebFallback = true,
        bool $log = true
    ): array {
        $question = trim($question);

        if (! $this->isEligibleQuestion($question)) {
            return $this->emptyResult();
        }

        $matches = $this->rankMatches($question, $channel, $companyId);
        $top = $matches->first();

        $high = (float) config('bot_faq.matching.high_confidence', 0.72);
        $medium = (float) config('bot_faq.matching.medium_confidence', 0.52);

        if ($top && $top['score'] >= $high) {
            $reply = trim($top['faq']->answer);
            if ($log) {
                $this->logAnswer($question, $channel, $companyId, $identifier, $borrowerId, 'library', $top['score'], $top['faq']->id);
            }

            return [
                'handled' => true,
                'reply' => $reply,
                'source' => 'library',
                'faq_id' => $top['faq']->id,
                'confidence' => $top['score'],
                'metadata' => [],
            ];
        }

        if ($top && $top['score'] >= $medium) {
            $suggestions = $matches
                ->take(3)
                ->map(fn(array $match) => $match['faq']->question)
                ->values()
                ->all();

            $reply = "I found a few related FAQ topics. Which one do you mean?\n\n"
                . implode("\n", array_map(fn(string $item) => "- {$item}", $suggestions));

            if ($log) {
                $this->logAnswer($question, $channel, $companyId, $identifier, $borrowerId, 'clarification', $top['score'], $top['faq']->id, [
                    'suggestions' => $suggestions,
                ]);
            }

            return [
                'handled' => true,
                'reply' => $reply,
                'source' => 'clarification',
                'faq_id' => $top['faq']->id,
                'confidence' => $top['score'],
                'metadata' => ['suggestions' => $suggestions],
            ];
        }

        if ($allowWebFallback && $this->isWebFallbackAllowed($question)) {
            $web = $this->webAnswer->answer($question);
            if ($web && ! empty($web['answer'])) {
                if ($log) {
                    $this->logAnswer($question, $channel, $companyId, $identifier, $borrowerId, 'web', null, null, [
                        'sources' => $web['sources'] ?? [],
                    ]);
                }

                return [
                    'handled' => true,
                    'reply' => $web['answer'],
                    'source' => 'web',
                    'faq_id' => null,
                    'confidence' => null,
                    'metadata' => ['sources' => $web['sources'] ?? []],
                ];
            }
        }

        if ($log) {
            $this->logAnswer($question, $channel, $companyId, $identifier, $borrowerId, 'unanswered');
        }

        return [
            'handled' => true,
            'reply' => "I don't have an approved FAQ answer for that yet. Please contact support for the most accurate information.",
            'source' => 'unanswered',
            'faq_id' => null,
            'confidence' => null,
            'metadata' => [],
        ];
    }

    public function isEligibleQuestion(string $question): bool
    {
        $normalized = $this->normalize($question);

        if ($normalized === '' || mb_strlen($normalized) < 3) {
            return false;
        }

        if (preg_match('/^\d{4,8}$/', $normalized)) {
            return false;
        }

        if (preg_match('/\b(my|me)\s+(balance|account number|transactions?|statement|otp|code)\b/', $normalized)) {
            return false;
        }

        $looksInformational = preg_match('/\b(who|what|where|when|why|how)\b/', $normalized)
            || preg_match('/\b(can i|can we|can rex|do you|does rex|is rex|are you)\b/', $normalized)
            || preg_match('/\b(explain|tell me about|faq|support|contact|office|address|located|location|reset|password|pin|about rex|who is rex)\b/', $normalized);

        if (! $looksInformational) {
            return false;
        }

        $transactional = preg_match('/\b(send|transfer|pay|buy|purchase|recharge|withdraw|debit|credit)\b/', $normalized);
        $processQuestion = preg_match('/\b(how|what|where|when|why|explain|can i|do you)\b/', $normalized);

        return ! $transactional || $processQuestion;
    }

    public function isWebFallbackAllowed(string $question): bool
    {
        $normalized = $this->normalize($question);

        $blocked = [
            'my balance',
            'my account',
            'account number',
            'transaction',
            'statement',
            'otp',
            'verification code',
            'pin code',
            'send money',
            'transfer money',
            'buy airtime',
            'buy data',
            'pay bill',
            'loan application status',
        ];

        foreach ($blocked as $phrase) {
            if (str_contains($normalized, $phrase)) {
                return false;
            }
        }

        return true;
    }

    private function rankMatches(string $question, string $channel, ?int $companyId): Collection
    {
        try {
            $faqs = BotFaq::query()
                ->published()
                ->forChannel($channel)
                ->forCompany($companyId)
                ->orderByDesc('priority')
                ->latest()
                ->get();
        } catch (\Throwable $e) {
            Log::warning('FaqAnswerService: FAQ query failed', ['error' => $e->getMessage()]);
            return collect();
        }

        return $faqs
            ->map(fn(BotFaq $faq) => [
                'faq' => $faq,
                'score' => $this->scoreFaq($question, $faq),
            ])
            ->filter(fn(array $match) => $match['score'] > 0)
            ->sortByDesc('score')
            ->values()
            ->take((int) config('bot_faq.matching.max_candidates', 5));
    }

    private function scoreFaq(string $question, BotFaq $faq): float
    {
        $query = $this->normalize($question);
        $queryTokens = $this->tokens($query);

        $candidates = array_filter(array_merge(
            [$faq->question],
            is_array($faq->alternative_questions) ? $faq->alternative_questions : []
        ));

        $best = 0.0;
        foreach ($candidates as $candidate) {
            $candidate = $this->normalize((string) $candidate);
            if ($candidate === '') {
                continue;
            }

            if ($candidate === $query) {
                $best = max($best, 1.0);
                continue;
            }

            if (str_contains($candidate, $query) || str_contains($query, $candidate)) {
                $best = max($best, 0.84);
            }

            $candidateTokens = $this->tokens($candidate);
            if (! empty($queryTokens) && ! empty($candidateTokens)) {
                $intersection = count(array_intersect($queryTokens, $candidateTokens));
                $coverage = $intersection / max(count($queryTokens), 1);
                $jaccard = $intersection / max(count(array_unique(array_merge($queryTokens, $candidateTokens))), 1);
                $best = max($best, min(0.82, ($coverage * 0.55) + ($jaccard * 0.45)));
            }
        }

        $tags = is_array($faq->tags) ? $faq->tags : [];
        foreach ($tags as $tag) {
            $tag = $this->normalize((string) $tag);
            if ($tag !== '' && str_contains($query, $tag)) {
                $best += 0.08;
            }
        }

        if ($faq->category && str_contains($query, $this->normalize($faq->category))) {
            $best += 0.05;
        }

        if ($faq->priority > 0) {
            $best += min(0.06, $faq->priority / 1000);
        }

        return round(min(1.0, $best), 4);
    }

    private function normalize(string $value): string
    {
        $value = Str::ascii(Str::lower($value));
        $value = preg_replace('/[^a-z0-9\s]+/', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return trim($value);
    }

    private function tokens(string $value): array
    {
        $parts = preg_split('/\s+/', $this->normalize($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($parts, function (string $token) {
            return mb_strlen($token) > 1 && ! in_array($token, self::STOP_WORDS, true);
        })));
    }

    private function logAnswer(
        string $question,
        string $channel,
        ?int $companyId,
        ?string $identifier,
        ?int $borrowerId,
        string $source,
        ?float $confidence = null,
        ?int $faqId = null,
        array $metadata = []
    ): void {
        try {
            BotFaqAnswerLog::create([
                'company_id' => $companyId,
                'borrower_id' => $borrowerId,
                'bot_faq_id' => $faqId,
                'identifier' => $identifier,
                'channel' => $channel,
                'question' => mb_substr($question, 0, 4000),
                'source' => $source,
                'confidence' => $confidence,
                'metadata' => $metadata,
            ]);
        } catch (\Throwable $e) {
            Log::debug('FaqAnswerService: FAQ answer log skipped', ['error' => $e->getMessage()]);
        }
    }

    private function emptyResult(): array
    {
        return [
            'handled' => false,
            'reply' => null,
            'source' => null,
            'faq_id' => null,
            'confidence' => null,
            'metadata' => [],
        ];
    }
}

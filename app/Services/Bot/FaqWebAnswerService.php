<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FaqWebAnswerService
{
    public function answer(string $question): ?array
    {
        if (! config('bot_faq.web_fallback.enabled', true)) {
            return null;
        }

        $apiKey = (string) config('services.openai.key', '');
        if ($apiKey === '') {
            return null;
        }

        $tool = [
            'type' => (string) config('bot_faq.web_fallback.tool', 'web_search'),
        ];

        $allowedDomains = config('bot_faq.web_fallback.allowed_domains', []);
        if (is_array($allowedDomains) && ! empty($allowedDomains)) {
            $tool['filters'] = [
                'allowed_domains' => array_values($allowedDomains),
            ];
        }

        $payload = [
            'model' => (string) config('bot_faq.web_fallback.model', config('services.openai.model', 'gpt-4o')),
            'tools' => [$tool],
            'tool_choice' => 'auto',
            'include' => ['web_search_call.action.sources'],
            'max_output_tokens' => (int) config('bot_faq.web_fallback.max_output_tokens', 700),
            'instructions' => $this->instructions(),
            'input' => [
                [
                    'role' => 'user',
                    'content' => $question,
                ],
            ],
        ];

        try {
            $response = Http::withToken($apiKey)
                ->timeout((int) config('bot_faq.web_fallback.timeout', 45))
                ->post('https://api.openai.com/v1/responses', $payload);
        } catch (\Throwable $e) {
            Log::warning('FaqWebAnswerService: OpenAI web request failed', [
                'error' => $e->getMessage(),
                'question' => Str::limit($question, 120),
            ]);
            return null;
        }

        if (! $response->ok()) {
            Log::warning('FaqWebAnswerService: OpenAI web response failed', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
                'question' => Str::limit($question, 120),
            ]);
            return null;
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            return null;
        }

        $text = $this->extractText($payload);
        if ($text === '') {
            return null;
        }

        $sources = $this->extractSources($payload);
        if (! empty($sources)) {
            $text .= "\n\nSources:\n" . implode("\n", array_map(
                fn(array $source) => '- ' . ($source['title'] ? $source['title'] . ': ' : '') . $source['url'],
                array_slice($sources, 0, 3)
            ));
        }

        return [
            'answer' => $text,
            'sources' => $sources,
        ];
    }

    private function instructions(): string
    {
        return <<<'PROMPT'
You are an informational FAQ assistant for Rex MFBank.

Answer only general support, company, product, and public-information questions.
Never perform or approve banking actions. Never answer with private account data, balances, OTPs, PINs, transaction status, or customer-specific information.

If the user asks a Rex-specific question and the web results do not verify the answer, say the FAQ library does not have that answer yet and advise contacting support.
Keep answers concise and practical. If sources are available, rely on them. Do not invent office addresses, phone numbers, fees, limits, or policies.
PROMPT;
    }

    private function extractText(array $payload): string
    {
        $direct = trim((string) ($payload['output_text'] ?? ''));
        if ($direct !== '') {
            return $direct;
        }

        foreach (($payload['output'] ?? []) as $item) {
            if (! is_array($item) || ($item['type'] ?? null) !== 'message') {
                continue;
            }

            foreach (($item['content'] ?? []) as $content) {
                if (! is_array($content)) {
                    continue;
                }

                $text = trim((string) ($content['text'] ?? ''));
                if ($text !== '') {
                    return $text;
                }
            }
        }

        return '';
    }

    private function extractSources(array $payload): array
    {
        $sources = [];

        foreach (($payload['output'] ?? []) as $item) {
            if (! is_array($item) || ($item['type'] ?? null) !== 'message') {
                continue;
            }

            foreach (($item['content'] ?? []) as $content) {
                if (! is_array($content)) {
                    continue;
                }

                foreach (($content['annotations'] ?? []) as $annotation) {
                    if (! is_array($annotation) || ($annotation['type'] ?? null) !== 'url_citation') {
                        continue;
                    }

                    $url = (string) ($annotation['url'] ?? '');
                    if ($url === '') {
                        continue;
                    }

                    $sources[$url] = [
                        'url' => $url,
                        'title' => (string) ($annotation['title'] ?? ''),
                    ];
                }
            }
        }

        return array_values($sources);
    }
}

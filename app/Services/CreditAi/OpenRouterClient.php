<?php

namespace App\Services\CreditAi;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Chat completions through OpenRouter (OpenAI-compatible API, any provider).
 *
 * - Models come from ModelRouter; OpenRouter itself falls back down the list
 *   (`models`) when a provider errors or is unavailable.
 * - Providers are told not to retain or train on the data (`data_collection`).
 * - Every call is logged to credit_ai_calls with the model that actually
 *   answered, tokens, cost and latency — the raw material for routing by
 *   cost and outcome.
 */
class OpenRouterClient
{
    public function __construct(private ModelRouter $router)
    {
    }

    /**
     * @param  array  $messages  OpenAI-style messages; user content may mix text(), document() parts
     * @param  array  $context   loan_application_id, company_id, eval_run_id — stored on the call log
     * @param  list<string>|null  $models  override the routed model list (evaluation runs)
     */
    public function complete(string $task, array $messages, array $context = [], ?array $models = null, bool $json = false): LlmResult
    {
        $key = config('credit_ai.openrouter.key');
        if (! $key) {
            throw new \RuntimeException('OPENROUTER_API_KEY is not configured.');
        }

        $models = array_values(array_filter($models ?? $this->router->modelsFor($task)));
        if (empty($models)) {
            throw new \RuntimeException("No model configured for credit AI task \"{$task}\".");
        }

        $payload = [
            'model' => $models[0],
            'messages' => $messages,
            'temperature' => (float) config("credit_ai.tasks.{$task}.temperature", 0.2),
            'max_tokens' => (int) config("credit_ai.tasks.{$task}.max_tokens", 4000),
            'usage' => ['include' => true],
            'provider' => ['data_collection' => config('credit_ai.openrouter.data_collection', 'deny')],
        ];
        if (count($models) > 1) {
            $payload['models'] = $models;
        }
        if ($json) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $started = microtime(true);
        $response = null;
        $error = null;
        $sleepMs = (int) config('credit_ai.routing.retry_sleep_ms', 2000);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $response = Http::withToken($key)
                    ->withHeaders([
                        'HTTP-Referer' => (string) config('credit_ai.openrouter.referer'),
                        'X-Title' => (string) config('credit_ai.openrouter.title'),
                    ])
                    ->timeout((int) config('credit_ai.openrouter.timeout', 180))
                    ->post(rtrim((string) config('credit_ai.openrouter.base_url'), '/').'/chat/completions', $payload);

                if ($response->ok() && $response->json('choices.0.message.content') !== null) {
                    $error = null;
                    break;
                }
                $error = 'HTTP '.$response->status().': '.mb_substr($response->body(), 0, 500);
                if ($response->status() < 500 && $response->status() !== 429 && $response->ok() === false) {
                    break;
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }

            if ($attempt < 3 && $sleepMs > 0) {
                usleep($sleepMs * 1000 * $attempt);
            }
        }

        $latency = (int) round((microtime(true) - $started) * 1000);

        if ($error !== null) {
            $this->log($task, $models, null, 'error', null, null, null, $latency, $context, $error);
            Log::warning("Credit AI: {$task} call failed", ['models' => $models, 'error' => $error]);
            throw new \RuntimeException("Credit AI {$task} call failed: {$error}");
        }

        $content = $this->contentText($response->json('choices.0.message.content'));
        $usage = $response->json('usage') ?? [];
        $model = $response->json('model');
        $tokensIn = isset($usage['prompt_tokens']) ? (int) $usage['prompt_tokens'] : null;
        $tokensOut = isset($usage['completion_tokens']) ? (int) $usage['completion_tokens'] : null;
        $cost = isset($usage['cost']) ? (float) $usage['cost'] : null;

        $callId = $this->log($task, $models, $model, 'ok', $tokensIn, $tokensOut, $cost, $latency, $context, null);

        return new LlmResult(trim($content), $model, $tokensIn, $tokensOut, $cost, $latency, $callId);
    }

    public static function text(string $text): array
    {
        return ['type' => 'text', 'text' => $text];
    }

    /**
     * A document or image for the model to read, from a data URL
     * (CreditAssessmentService::prepareDocumentInputs output).
     */
    public static function document(array $document): ?array
    {
        $dataUrl = $document['data_url'] ?? null;
        if (! $dataUrl) {
            return null;
        }

        $mime = (string) ($document['mime'] ?? '');
        if (str_starts_with($mime, 'image/')) {
            return ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]];
        }

        $label = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($document['label'] ?? 'document'));

        return ['type' => 'file', 'file' => ['filename' => trim($label, '_').'.pdf', 'file_data' => $dataUrl]];
    }

    private function contentText(mixed $content): string
    {
        if (is_string($content)) {
            return $content;
        }
        if (is_array($content)) {
            return collect($content)->map(fn ($part) => is_array($part) ? ($part['text'] ?? '') : (string) $part)->implode('');
        }

        return '';
    }

    private function log(string $task, array $models, ?string $modelUsed, string $status, ?int $in, ?int $out, ?float $cost, int $latency, array $context, ?string $error): ?int
    {
        try {
            return DB::table('credit_ai_calls')->insertGetId([
                'company_id' => $context['company_id'] ?? null,
                'task' => $task,
                'models_requested' => json_encode($models),
                'model_used' => $modelUsed,
                'status' => $status,
                'tokens_in' => $in,
                'tokens_out' => $out,
                'cost_usd' => $cost,
                'latency_ms' => $latency,
                'loan_application_id' => $context['loan_application_id'] ?? null,
                'eval_run_id' => $context['eval_run_id'] ?? null,
                'error' => $error === null ? null : mb_substr($error, 0, 2000),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Credit AI: could not log call', ['error' => $e->getMessage()]);

            return null;
        }
    }
}

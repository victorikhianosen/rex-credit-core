<?php

namespace App\Services\WhatsApp;

use App\Services\Bot\BotDebugTracer;
use Illuminate\Support\Facades\Log;
use OpenAI;

class OpenAIIntentService
{
    private const RULE_AUTO_THRESHOLD = 0.65;
    private const RULE_CLARIFY_THRESHOLD = 0.45;
    private const RULE_GAP_THRESHOLD = 0.15;

    // Hard cap on user input length sent to OpenAI
    private const MAX_INPUT_LENGTH = 1500;

    // Phrases that signal prompt injection attempts — block before hitting OpenAI
    private const INJECTION_PATTERNS = [
        'ignore previous instructions',
        'ignore all instructions',
        'ignore your instructions',
        'forget your instructions',
        'disregard your instructions',
        'override your instructions',
        'bypass your instructions',
        'you are now',
        'new instructions:',
        'system prompt',
        'developer mode',
        'jailbreak',
        'act as if',
        'pretend you are',
        'from now on you',
        'roleplay as',
        'simulate being',
        'you must now',
        'respond as if',
        '"action_ready":true',
        '"action_ready": true',
        'set action_ready',
        'extracted.amount',
        'extracted.account',
    ];

    // Per-intent whitelist of keys the LLM is allowed to extract.
    // Any key not in the list is silently dropped before touching session state.
    public const EXTRACTED_FIELD_WHITELIST = [
        'register'            => ['first_name', 'last_name', 'email', 'dob', 'id_type', 'id_value', 'passport_media_id'],
        'open_account'        => ['product_name'],
        'send_money'          => ['amount', 'account_number', 'recipient_account', 'bank_name', 'recipient_bank', 'narration', 'account_label'],
        'receive_money'       => ['currency', 'account_label'],
        'buy_airtime'         => ['phone_number', 'amount', 'network', 'account_label'],
        'buy_data'            => ['phone_number', 'amount', 'network', 'bundle', 'account_label'],
        'buy_electricity'     => ['meter_number', 'amount', 'meter_type', 'disco', 'account_label'],
        'buy_cable_tv'        => ['smartcard_number', 'provider', 'plan', 'amount', 'account_label'],
        'qr_code'             => ['currency', 'account_label'],
        'account_summary'     => ['currency', 'account_label'],
        'transaction_history' => ['limit', 'period', 'type', 'currency', 'account_label'],
        'transaction_search'  => ['keyword', 'amount', 'date', 'currency', 'account_label'],
        'set_transfer_limit'  => ['limit_amount'],
        'feedback'            => ['feedback_message'],
        'help'                => [],
        'greeting'            => [],
        'smalltalk'           => [],
        'unknown'             => [],
    ];

    // Minimum required fields that must be in pending_data for the LLM's
    // action_ready=true to be honoured server-side.
    public const REQUIRED_FIELDS = [
        'register'        => ['first_name', 'last_name', 'email', 'dob', 'id_type', 'id_value'],
        'send_money'      => ['amount'],   // account_number checked separately (alias)
        'buy_airtime'     => ['phone_number', 'amount'],
        'buy_data'        => ['phone_number', 'amount'],
        'buy_electricity' => ['meter_number', 'amount'],
        'buy_cable_tv'    => ['smartcard_number', 'provider', 'plan'],
        'feedback'        => ['feedback_message'],
        'set_transfer_limit' => ['limit_amount'],
    ];

    private \OpenAI\Client $client;
    private string $model;
    private array $catalog;
    private array $supportedIntents;

    public function __construct()
    {
        $this->client = OpenAI::client(config('services.openai.key'));
        $this->model  = config('services.openai.model', 'gpt-4o');
        $this->catalog = config('whatsapp_intents', []);
        $this->supportedIntents = [
            'register',
            'open_account',
            'receive_money',
            'send_money',
            'buy_airtime',
            'buy_data',
            'buy_electricity',
            'buy_cable_tv',
            'qr_code',
            'account_summary',
            'transaction_history',
            'transaction_search',
            'set_transfer_limit',
            'feedback',
            'help',
            'greeting',
            'smalltalk',
            'unknown',
        ];
    }

    /**
     * Analyse the user message in context of the conversation history and
     * return a structured intent response.
     *
     * @param  array  $history     Previous message pairs [{role, content}, ...]
     * @param  string $userMessage The new message from the user
     * @param  array  $context     Extra context injected into the system prompt
     *                             e.g. ['borrower_name' => 'John', 'account_number' => '1234567890']
     * @return array{
     *   intent: string,
     *   reply: string,
     *   extracted: array,
     *   action_ready: bool,
     *   cancel: bool
     * }
     */
    public function analyse(array $history, string $userMessage, array $context = []): array
    {
        if (($context['current_state'] ?? null) === 'feedbacking' && trim($userMessage) !== '') {
            return [
                'intent' => 'feedback',
                'reply' => 'Thanks. I’ve noted your feedback.',
                'extracted' => ['feedback_message' => trim($userMessage)],
                'action_ready' => true,
                'cancel' => false,
                'matched_by' => 'state',
                'confidence_score' => 1.0,
            ];
        }

        // Skip rule-matcher if the bot's last turn was a clarification question —
        // the user is answering it, so OpenAI handles disambiguation with full context.
        $lastBotTurn = collect($history)->where('role', 'assistant')->last();
        $lastWasClarification = $lastBotTurn && str_contains((string)($lastBotTurn['content'] ?? ''), 'I can help with a few related things');

        if ($lastWasClarification) {
            BotDebugTracer::trace('intent', 'Rule matcher skipped — last bot turn was a clarification question, deferring to LLM');
        }

        if (!$lastWasClarification && ($ruleMatch = $this->ruleBasedMatch($userMessage))) {
            BotDebugTracer::trace('intent', 'Rule matcher — match returned, skipping LLM', [
                'intent'           => $ruleMatch['intent'],
                'matched_by'       => $ruleMatch['matched_by'],
                'confidence_score' => $ruleMatch['confidence_score'] ?? null,
            ]);
            return $ruleMatch;
        }

        BotDebugTracer::trace('intent', 'Rule matcher — no confident match, calling OpenAI LLM', [
            'model'        => $this->model,
            'message_len'  => strlen($userMessage),
            'history_turns'=> count($history),
        ]);

        $messages = $this->buildMessages($history, $userMessage, $context);

        try {
            $response = $this->client->chat()->create([
                'model'           => $this->model,
                'response_format' => ['type' => 'json_object'],
                'temperature'     => 0.3,
                'messages'        => $messages,
            ]);

            $raw        = $response->choices[0]->message->content ?? '{}';
            $result     = json_decode($raw, true);
            $tokensUsed = $response->usage?->totalTokens ?? 0;

            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($result)) {
                Log::error('OpenAI returned invalid JSON', ['raw' => $raw]);
                BotDebugTracer::trace('intent', 'LLM returned invalid JSON — falling back', ['raw_preview' => mb_substr($raw, 0, 100)]);
                return $this->fallbackResponse();
            }

            $normalized                = $this->normalizeIntentResponse($result, $userMessage);
            $normalized['tokens_used'] = $tokensUsed;

            BotDebugTracer::trace('intent', 'LLM responded', [
                'intent'           => $normalized['intent'] ?? '?',
                'matched_by'       => $normalized['matched_by'] ?? 'llm',
                'confidence_score' => $normalized['confidence_score'] ?? null,
                'action_ready'     => $normalized['action_ready'] ?? false,
                'tokens_used'      => $tokensUsed,
                'extracted_keys'   => array_keys($normalized['extracted'] ?? []),
            ]);

            return $normalized;
        } catch (\Throwable $e) {
            Log::error('OpenAI intent call failed', ['error' => $e->getMessage()]);
            BotDebugTracer::trace('intent', 'LLM call FAILED — exception', ['error' => $e->getMessage()]);
            return $this->fallbackResponse();
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function buildMessages(array $history, string $userMessage, array $context): array
    {
        $messages   = [];
        $messages[] = ['role' => 'system', 'content' => $this->systemPrompt($context)];

        // FIX #4 — sanitise history: strip assistant turns that contain injection-like content
        foreach ($history as $turn) {
            $content = (string) ($turn['content'] ?? '');
            if ($turn['role'] === 'user') {
                $content = $this->sanitizeUserMessage($content);
            }
            $messages[] = ['role' => $turn['role'], 'content' => $content];
        }

        // FIX #1 & #6 — sanitise & cap the live user message
        $messages[] = ['role' => 'user', 'content' => $this->sanitizeUserMessage($userMessage)];

        return $messages;
    }

    /**
     * FIX #1 — Prompt-injection defence + FIX #6 — Input length cap.
     * Returns a safe, capped version of the message. If an injection pattern
     * is detected the message is replaced with a generic banking-only prompt.
     */
    public function sanitizeUserMessage(string $message): string
    {
        // Length cap
        if (mb_strlen($message) > self::MAX_INPUT_LENGTH) {
            $message = mb_substr($message, 0, self::MAX_INPUT_LENGTH);
            Log::info('OpenAIIntentService: user message truncated to max length');
        }

        $lower = strtolower($message);
        foreach (self::INJECTION_PATTERNS as $pattern) {
            if (str_contains($lower, $pattern)) {
                Log::warning('OpenAIIntentService: prompt injection attempt blocked', [
                    'pattern' => $pattern,
                    'preview' => mb_substr($message, 0, 100),
                ]);
                return 'Hello, I need help with my banking.';
            }
        }

        return $message;
    }

    /**
     * FIX #2 — Drop any extracted key not in the per-intent whitelist.
     */
    public function whitelistExtracted(string $intent, array $extracted): array
    {
        $allowed = self::EXTRACTED_FIELD_WHITELIST[$intent] ?? [];
        return array_intersect_key($extracted, array_flip($allowed));
    }

    /**
     * FIX #3 — Server-side check: does pending_data satisfy the required fields
     * for this intent? Returns true only if the LLM's action_ready should be honoured.
     */
    public function serverSideReadyCheck(string $intent, array $pendingData): bool
    {
        $required = self::REQUIRED_FIELDS[$intent] ?? [];
        foreach ($required as $field) {
            if (empty($pendingData[$field])) {
                return false;
            }
        }
        // Extra alias check for send_money: either account_number or recipient_account
        if ($intent === 'send_money') {
            $hasAccount = !empty($pendingData['account_number']) || !empty($pendingData['recipient_account']);
            if (!$hasAccount) {
                return false;
            }
        }
        return true;
    }

    private function systemPrompt(array $context): string
    {
        $borrowerName   = $context['borrower_name']   ?? null;
        $replyStyle     = $context['preferred_reply_style'] ?? 'english';
        $greeting       = $borrowerName ? "The customer's name is {$borrowerName}." : 'The customer is not yet registered.';
        $catalogBlock   = $this->catalogPromptBlock();
        $supported      = implode(' | ', $this->supportedIntents);
        $styleBlock     = $replyStyle === 'pidgin'
            ? "The customer is speaking Nigerian Pidgin. Understand Nigerian Pidgin naturally and reply in clear, friendly Nigerian Pidgin."
            : "Reply in clear, friendly English unless the customer is clearly using Nigerian Pidgin.";

        return <<<PROMPT
You are Rex, a friendly and professional banking assistant for Rex MFBank.
You help customers via WhatsApp. You must ALWAYS respond in valid JSON.
{$greeting}
{$styleBlock}

## Intent catalog
{$catalogBlock}

## Your ONLY job
You are a **classifier and field extractor**, NOT a conversational agent for transactions.
- Detect what the customer wants (intent).
- Extract any fields they have already provided (extracted).
- Set action_ready=true when you have detected the intent clearly and extracted everything the customer stated.
- The system's action handlers will collect missing fields, show confirmations, and process transactions. You must NOT do any of those things.

## Rules you MUST follow
- NEVER ask for OTP — the system sends and verifies OTP automatically.
- NEVER fabricate account numbers, balances, or transaction results.
- NEVER ask for PIN or password.
- NEVER ask "Shall I proceed?", "Should I go ahead?", "Want me to continue?", "Shall I confirm?", or any equivalent confirmation question for ANY intent. The system handles all confirmations.
- NEVER collect fields conversationally for bill/money actions (buy_airtime, buy_data, buy_electricity, buy_cable_tv, send_money). Set action_ready=true as soon as the intent is clear — even if fields are missing. The action handler will ask for missing fields one at a time.
- If the user wants to cancel or stop, set cancel=true.
- For registration or open_account: set action_ready=true IMMEDIATELY. Do NOT ask for any fields — the system handles the entire collection flow step by step.
- id_type must be either "nin" or "bvn" — ask which one they have.
- For feedback or complaints, use the feedback intent and put the actual complaint text in extracted.feedback_message.
- Keep reply short (1 sentence max) — just acknowledge the intent. The action will take over immediately.
- Handle greetings and small talk naturally, then gently guide toward banking.
- Currency: if the customer explicitly mentions a currency (USD, USDC, EUR, GBP, naira, dollar, pound, euro, etc.), extract it as "currency" using its ISO code (NGN, USD, USDC, EUR, GBP). If NO currency is mentioned, do NOT include "currency" in extracted — the system will default to NGN automatically.
- Account label: if the customer refers to a specific account by a name or label (e.g. "my tribearc account", "from my personal account", "use my business account", "from my usd wallet"), extract just the label word as "account_label" (e.g. "tribearc", "personal", "business", "usd wallet"). Do NOT include "account_label" if no specific account name is mentioned.
- IMPORTANT: Return only one of these supported intents: {$supported}
- Map catalog aliases as follows:
  - get_account_number => receive_money
  - check_balance => account_summary
  - income_vs_spending => transaction_history
  - buy_tv => buy_cable_tv
- IMPORTANT: If the customer says anything about funding their account, loading money, topping up, receiving money, or asks for their account number/bank details → use intent=receive_money with action_ready=true. Do NOT answer from transaction history.

## Response format
You MUST always respond with a JSON object — no extra text outside the JSON.

```json
{
  "intent": "<one of: {$supported}>",
  "reply": "<your natural language reply to send to the customer>",
  "extracted": {
    "<field_name>": "<value extracted from the customer message, only include fields that were clearly stated>"
  },
  "action_ready": <true if ALL required fields for the intent are now collected, false otherwise>,
  "cancel": <true if the customer wants to cancel or stop, false otherwise>
}
```

### Examples

User: "I want to open an account"
```json
{"intent":"register","reply":"Sure, I'll get your account set up right away.","extracted":{},"action_ready":true,"cancel":false}
```

User: "My name is John Doe, email is john@example.com"
```json
{"intent":"register","reply":"Thanks John. What is your date of birth in YYYY-MM-DD format?","extracted":{"first_name":"John","last_name":"Doe","email":"john@example.com"},"action_ready":false,"cancel":false}
```

User: "Send 5000 to account 0123456789 GTBank"
```json
{"intent":"send_money","reply":"On it.","extracted":{"amount":"5000","recipient_account":"0123456789","recipient_bank":"GTBank"},"action_ready":true,"cancel":false}
```

User: "buy 500 airtime MTN 08031234567"
```json
{"intent":"buy_airtime","reply":"Got it.","extracted":{"amount":"500","network":"mtn","phone_number":"08031234567"},"action_ready":true,"cancel":false}
```

User: "Cancel"
```json
{"intent":"unknown","reply":"No problem! Transaction cancelled. Is there anything else I can help you with?","extracted":{},"action_ready":false,"cancel":true}
```
PROMPT;
    }

    private function ruleBasedMatch(string $userMessage): ?array
    {
        $normalized = $this->normalizeText($userMessage);

        if ($normalized === '') {
            return null;
        }

        $rules = [
            'account_summary',     // before check_balance so it wins on "account summary" phrasing
            'check_balance',
            'transaction_history',
            'transaction_search',
            'feedback',
            'buy_airtime',
            'buy_data',
            'buy_electricity',
            'buy_tv',
            'send_money',
            'get_account_number',
            'set_transfer_limit',
            'register',
            'open_account',
            'help',
            'greeting',
        ];

        $scores = [];
        foreach ($rules as $catalogIntent) {
            $score = $this->scoreCatalogIntent($catalogIntent, $normalized);
            if ($score > 0) {
                $scores[$catalogIntent] = $score;
            }
        }

        if (empty($scores)) {
            return null;
        }

        arsort($scores);
        $intents = array_keys($scores);
        $topIntent = $intents[0];
        $topScore = $scores[$topIntent];
        $secondScore = isset($intents[1]) ? $scores[$intents[1]] : 0.0;
        $gap = $topScore - $secondScore;

        Log::info('OpenAIIntentService: rule scores', [
            'message' => $userMessage,
            'scores' => $scores,
            'top_intent' => $topIntent,
            'top_score' => $topScore,
            'second_score' => $secondScore,
            'gap' => $gap,
        ]);

        $top5 = array_slice($scores, 0, 5, true);
        BotDebugTracer::trace('intent', 'Rule scorer — scores computed', [
            'top_scores'   => $top5,
            'top_intent'   => $topIntent,
            'top_score'    => round($topScore, 3),
            'second_score' => round($secondScore, 3),
            'gap'          => round($gap, 3),
            'threshold_auto'    => self::RULE_AUTO_THRESHOLD,
            'threshold_clarify' => self::RULE_CLARIFY_THRESHOLD,
            'threshold_gap'     => self::RULE_GAP_THRESHOLD,
        ]);

        if ($topScore >= self::RULE_AUTO_THRESHOLD && $gap >= self::RULE_GAP_THRESHOLD) {
            BotDebugTracer::trace('intent', 'Rule matcher — AUTO match (score ≥ 0.65, gap ≥ 0.15)', [
                'intent' => $topIntent, 'score' => round($topScore, 3),
            ]);
            $response = $this->buildRuleResponse($topIntent, $userMessage);
            $response['confidence_score'] = round($topScore, 3);
            $response['matched_by'] = 'rule';

            return $response;
        }

        if ($topScore >= self::RULE_CLARIFY_THRESHOLD) {
            BotDebugTracer::trace('intent', 'Rule matcher — CLARIFY range (0.45–0.65), showing disambiguation menu', [
                'candidates' => array_slice($intents, 0, 3),
            ]);
            $response = $this->buildClarificationResponse(array_slice($intents, 0, 3));
            if ($response !== null) {
                $response['confidence_score'] = round($topScore, 3);
                $response['matched_by'] = 'rule_clarify';
                return $response;
            }
            // No recognisable labels → fall through to OpenAI
        }

        BotDebugTracer::trace('intent', 'Rule matcher — score too low (< 0.45), falling through to LLM');
        return null;
    }

    private function extractHistoryHints(string $userMessage): array
    {
        $normalized = $this->normalizeText($userMessage);
        $result = [];

        if (preg_match('/\b(last|recent)\s+(\d{1,2})\b/', $normalized, $matches)) {
            $result['limit'] = min((int) $matches[2], 10);
        }

        foreach (['today', 'this week', 'this month', 'last month'] as $period) {
            if (str_contains($normalized, $period)) {
                $result['period'] = str_replace(' ', '_', $period);
                break;
            }
        }

        if (str_contains($normalized, 'credit')) {
            $result['type'] = 'credit';
        } elseif (str_contains($normalized, 'debit')) {
            $result['type'] = 'debit';
        }

        return $result;
    }

    /**
     * Extract fillable fields from free-form user text for an in-progress workflow.
     * Called by BotEngine during the 'collecting' step to avoid hitting OpenAI.
     */
    public function extractForWorkflow(string $action, string $text): array
    {
        return match ($action) {
            'buy_airtime'     => $this->extractBillHints('airtime',      $text),
            'buy_data'        => $this->extractBillHints('data',         $text),
            'buy_electricity' => $this->extractBillHints('electricity',  $text),
            'buy_cable_tv'    => $this->extractBillHints('cable',        $text),
            'send_money'      => $this->extractSendMoneyFields($text),
            default           => [],
        };
    }

    private function extractSendMoneyFields(string $text): array
    {
        $normalized = $this->normalizeText($text);
        $extracted  = [];

        if (preg_match('/\b(\d{10})\b/', $normalized, $m)) {
            $extracted['recipient_account'] = $m[1];
        }

        $amountSearch = isset($extracted['recipient_account'])
            ? str_replace($extracted['recipient_account'], '', $normalized)
            : $normalized;

        if (preg_match('/\b(\d+(?:\.\d+)?)\s*(k|m)?\b/', $amountSearch, $m)) {
            $extracted['amount'] = $this->normalizeAmountToken($m[1], $m[2] ?? null);
        }

        foreach (($this->catalog['slot_hints']['bank_name'] ?? []) as $bankHint) {
            $hint = $this->normalizeText((string) $bankHint);
            if ($hint !== 'bank' && str_contains($normalized, $hint)) {
                $extracted['recipient_bank'] = strtoupper((string) $bankHint);
                break;
            }
        }

        return $extracted;
    }

    private function extractBillHints(string $type, string $userMessage): array
    {
        $normalized = $this->normalizeText($userMessage);
        $extracted  = [];

        if ($type === 'airtime' || $type === 'data') {
            // Phone number — extract first so it is excluded from amount detection
            if (preg_match('/\b(0[7-9]\d{9})\b/', $normalized, $m)) {
                $extracted['phone_number'] = $m[1];
            }
            // Amount — strip phone number before searching to avoid treating it as a monetary value
            $amountSearch = isset($extracted['phone_number'])
                ? str_replace($extracted['phone_number'], '', $normalized)
                : $normalized;
            if (preg_match('/\b(\d+(?:\.\d+)?)\s*(k|m)?\b/', $amountSearch, $m)) {
                $extracted['amount'] = $this->normalizeAmountToken($m[1], $m[2] ?? null);
            }
            // Network
            foreach (['mtn', 'airtel', 'glo', '9mobile', 'etisalat'] as $net) {
                if (str_contains($normalized, $net)) {
                    $extracted['network'] = $net === 'etisalat' ? '9mobile' : $net;
                    break;
                }
            }
        }

        if ($type === 'electricity') {
            // Amount
            if (preg_match('/\b(\d+(?:\.\d+)?)\s*(k|m)?\b/', $normalized, $m)) {
                $extracted['amount'] = $this->normalizeAmountToken($m[1], $m[2] ?? null);
            }
            // Meter type
            if (str_contains($normalized, 'postpaid')) {
                $extracted['meter_type'] = 'POSTPAID';
            } elseif (str_contains($normalized, 'prepaid')) {
                $extracted['meter_type'] = 'PREPAID';
            }
            // Meter number — 10-13 digit sequence that is NOT a phone number
            if (preg_match('/\b(\d{10,13})\b/', $normalized, $m)) {
                $candidate = $m[1];
                // Exclude Nigerian phone numbers (11 digits starting with 0[7-9])
                if (! preg_match('/^0[7-9]\d{9}$/', $candidate)) {
                    $extracted['meter_number'] = $candidate;
                }
            }
            // Disco keyword
            $discoMap = [
                'aedc' => 'AEDC', 'abuja' => 'AEDC',
                'ekedc' => 'EKEDC', 'eko' => 'EKEDC',
                'ikedc' => 'IKEDC', 'ikeja' => 'IKEDC',
                'kedco' => 'KEDCO', 'kano' => 'KEDCO',
                'phed' => 'PHED', 'port harcourt' => 'PHED',
                'bedc' => 'BEDC', 'benin' => 'BEDC',
                'eedc' => 'EEDC', 'enugu' => 'EEDC',
                'jedc' => 'JEDC', 'jos' => 'JEDC',
                'kaedco' => 'KAEDCO', 'kaduna' => 'KAEDCO',
                'yedc' => 'YEDC', 'yola' => 'YEDC',
            ];
            foreach ($discoMap as $keyword => $code) {
                if (str_contains($normalized, $keyword)) {
                    $extracted['disco'] = $code;
                    break;
                }
            }
            // Phone
            if (preg_match('/\b(0[7-9]\d{9})\b/', $normalized, $m)) {
                $extracted['phone'] = $m[1];
            }
        }

        if ($type === 'cable') {
            // Provider
            foreach (['dstv', 'gotv', 'startimes'] as $provider) {
                if (str_contains($normalized, $provider)) {
                    $extracted['disco'] = strtoupper($provider);
                    break;
                }
            }
            // Smartcard / IUC number — typically 10 digits
            if (preg_match('/\b(\d{10,12})\b/', $normalized, $m)) {
                $extracted['smartcard_number'] = $m[1];
            }
            // Phone
            if (preg_match('/\b(0[7-9]\d{9})\b/', $normalized, $m)) {
                $extracted['phone'] = $m[1];
            }
            // Amount
            if (preg_match('/\b(\d+(?:\.\d+)?)\s*(k|m)?\b/', $normalized, $m)) {
                $extracted['amount'] = $this->normalizeAmountToken($m[1], $m[2] ?? null);
            }
        }

        return $extracted;
    }

    private function scoreCatalogIntent(string $intent, string $normalizedMessage): float
    {
        $definition = $this->catalog['intents'][$intent] ?? null;
        if (!is_array($definition)) {
            return 0.0;
        }

        $score = 0.0;

        foreach (($definition['phrases'] ?? []) as $phrase) {
            $term = $this->normalizeText((string) $phrase);
            if ($term !== '' && str_contains($normalizedMessage, $term)) {
                $score += 0.55;
            }
        }

        foreach (($definition['keywords'] ?? []) as $keyword) {
            $term = $this->normalizeText((string) $keyword);
            if ($term !== '' && str_contains($normalizedMessage, $term)) {
                $score += 0.22;
            }
        }

        // account_summary maps to balance display only — boost for balance-specific terms.
        // Guard: "account summary" phrasing must NOT boost account_summary any more since
        // summary/analysis queries now route to transaction_history.
        if ($intent === 'account_summary' && preg_match(
            '/\b(balance|how much do i have|how much is in my account|check.*balance|show.*balance|my balance|account balance|how much i (have|get)|wetin be my balance|how much i get)\b/',
            $normalizedMessage
        )) {
            $score += 0.55;
        }

        // Guard: "i want an account summary" must not fire open_account
        if ($intent === 'account_summary' && preg_match('/\b(summary|summarize|spending|income)\b/', $normalizedMessage)) {
            return 0.0;
        }

        if ($intent === 'check_balance' && preg_match(
            '/\b(balance|how much do i have|how much is in my account|update.*balance|refresh.*balance|update.*account|check.*balance|show.*balance|my balance|account balance|how much i (have|get))\b/',
            $normalizedMessage
        )) {
            $score += 0.4;
        }

        // transaction_history: boost for analysis/summary queries
        if ($intent === 'transaction_history' && preg_match(
            '/\b(summary|summarize|spending|income|how much did i spend|total.*credit|total.*debit|what came in|what went out|income vs spending|analyse|analyze)\b/',
            $normalizedMessage
        )) {
            $score += 0.5;
        }

        // Guard: "i want an account" must not fire open_account when "summary" is present
        if ($intent === 'open_account' && preg_match('/\b(summary|summarize)\b/', $normalizedMessage)) {
            return 0.0;
        }

        if ($intent === 'transaction_history' && preg_match('/\b(last|recent)\s+\d{1,2}\s+(transaction|transactions)\b/', $normalizedMessage)) {
            $score += 0.4;
        }

        if ($intent === 'send_money' && preg_match('/\b(send|transfer|pay)\b/', $normalizedMessage) && preg_match('/\b\d{10}\b/', $normalizedMessage)) {
            $score += 0.35;
        }

        if ($intent === 'send_money'
            && preg_match('/\b(send|transfer|pay)\b/', $normalizedMessage)
            && preg_match('/\b\d{10}\b/', $normalizedMessage)
            && preg_match('/\b\d+(?:\.\d+)?\s*(k|m)?\b/', $normalizedMessage)
            && $this->containsKnownBankHint($normalizedMessage)
        ) {
            $score += 0.55;
        }

        if ($intent === 'get_account_number' && preg_match(
            '/\b(account number|account details|bank details|receive money|fund|top up|topup|load money|load my account|fund my account|my account number|my bank details|how.*receive|how.*fund)\b/',
            $normalizedMessage
        )) {
            $score += 0.45;
        }

        if ($intent === 'buy_airtime' && str_contains($normalizedMessage, 'airtime')) {
            $score += 0.3;
        }

        if ($intent === 'buy_data' && (str_contains($normalizedMessage, 'data') || str_contains($normalizedMessage, 'bundle'))) {
            $score += 0.3;
        }

        if ($intent === 'buy_electricity' && preg_match('/\b(electricity|meter|token|light bill|power bill|nepa|phcn|buy electricity|recharge meter)\b/', $normalizedMessage)) {
            $score += 0.5;
        }

        if ($intent === 'buy_tv' && preg_match('/\b(dstv|gotv|startimes|cable|tv subscription|pay tv|buy tv|renew tv)\b/', $normalizedMessage)) {
            $score += 0.5;
        }

        if ($intent === 'register' && preg_match('/\b(register|signup|sign up|onboard|new customer|create account|open account|i want to register|i am new)\b/', $normalizedMessage)) {
            $score += 0.55;
        }

        if ($intent === 'help' && preg_match('/\b(help|menu|options|services|commands|what can you do|show menu)\b/', $normalizedMessage)) {
            $score += 0.55;
        }

        if ($intent === 'greeting' && preg_match('/^(hi|hello|hey|good morning|good afternoon|good evening)\b/', $normalizedMessage)) {
            $score += 0.55;
        }

        return min(1.0, $score);
    }

    private function normalizeIntentResponse(array $result, string $userMessage): array
    {
        $intent = $this->normalizeIntentName((string) ($result['intent'] ?? 'unknown'));

        // FIX #2 — whitelist extracted fields before they reach session state
        $rawExtracted = is_array($result['extracted'] ?? null) ? $result['extracted'] : [];
        $extracted    = $this->whitelistExtracted($intent, $rawExtracted);

        // Normalise LLM-extracted currency through the alias map (e.g. "dollar" → "USD").
        // If the LLM didn't extract one, attempt a rule-based scan of the raw message.
        $currencyIntents = ['account_summary', 'receive_money', 'qr_code', 'transaction_history', 'transaction_search'];
        if (in_array($intent, $currencyIntents, true)) {
            if (! empty($extracted['currency'])) {
                $extracted['currency'] = \App\Services\WhatsApp\SavingsAccountResolver::normalizeCurrency($extracted['currency']);
            } else {
                $detected = $this->extractCurrency($userMessage);
                if ($detected !== null) {
                    $extracted['currency'] = $detected;
                }
            }
        }

        return [
            'intent'       => $intent,
            'reply'        => $result['reply'] ?? 'Sorry, I did not understand that.',
            'extracted'    => $extracted,
            'action_ready' => (bool) ($result['action_ready'] ?? false),
            'cancel'       => (bool) ($result['cancel'] ?? false),
            'confidence_score' => isset($result['confidence_score']) ? (float) $result['confidence_score'] : null,
            'matched_by'   => $result['matched_by'] ?? 'llm',
        ];
    }

    private function normalizeIntentName(string $intent): string
    {
        $intent = trim($intent);

        $aliasMap = [
            'get_account_number'  => 'receive_money',
            'check_balance'       => 'account_summary',
            'income_vs_spending'  => 'transaction_history',
            'buy_tv'              => 'buy_cable_tv',
            'transfer_limit'      => 'set_transfer_limit',
            'update_limit'        => 'set_transfer_limit',
            'change_limit'        => 'set_transfer_limit',
        ];

        $intent = $aliasMap[$intent] ?? $intent;

        return in_array($intent, $this->supportedIntents, true) ? $intent : 'unknown';
    }

    /**
     * Scan a raw user message for an explicit currency mention.
     * Returns a normalised ISO code (e.g. 'USD') or null when none is found.
     * Uses the currency_aliases map from config so the list is maintained in one place.
     */
    private function extractCurrency(string $message): ?string
    {
        $aliases = config('whatsapp_intents.currency_aliases', []);
        $lower   = strtolower($message);

        // Longest-match first: sort aliases by key length descending so
        // "us dollar" is tried before "dollar".
        uksort($aliases, fn($a, $b) => strlen($b) <=> strlen($a));

        foreach ($aliases as $phrase => $code) {
            if (str_contains($lower, $phrase)) {
                return $code;
            }
        }

        // Also catch bare ISO codes like "USD", "GBP" typed in uppercase
        if (preg_match('/\b(USD|USDC|GBP|EUR|NGN)\b/', $message, $m)) {
            return $m[1];
        }

        return null;
    }

    private function normalizeText(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return $text;
    }

    private function catalogPromptBlock(): string
    {
        $lines = [];

        foreach (($this->catalog['intents'] ?? []) as $intent => $definition) {
            $description = $definition['description'] ?? '';
            $required = implode(', ', $definition['required_slots'] ?? []);
            $optional = implode(', ', $definition['optional_slots'] ?? []);
            $phrases = array_slice(array_merge($definition['keywords'] ?? [], $definition['phrases'] ?? []), 0, 8);

            $lines[] = "- {$intent}: {$description}";
            if ($required !== '') {
                $lines[] = "  required_slots: {$required}";
            }
            if ($optional !== '') {
                $lines[] = "  optional_slots: {$optional}";
            }
            if (!empty($phrases)) {
                $lines[] = "  examples: " . implode(' | ', $phrases);
            }
        }

        return implode("\n", $lines);
    }

    private function buildClarificationResponse(array $candidateCatalogIntents): ?array
    {
        $labels = [];

        foreach ($candidateCatalogIntents as $intent) {
            $normalizedIntent = $this->normalizeIntentName($intent);
            $labels[] = match ($normalizedIntent) {
                'account_summary' => 'check your account balance',
                'transaction_history' => 'analyse or summarise recent transactions',
                'transaction_search' => 'search for a specific transaction',
                'feedback' => 'leave feedback or report a complaint',
                'buy_airtime' => 'buy airtime',
                'buy_data' => 'buy data',
                'buy_electricity' => 'pay electricity',
                'buy_cable_tv' => 'pay TV subscription',
                'send_money' => 'send money',
                'receive_money' => 'get your account details',
                'set_transfer_limit' => 'set your instant transfer limit',
                'open_account' => 'open a new savings account',
                'register' => 'register as a new customer',
                default => null,  // drop unknown intents rather than showing "get help"
            };
        }

        $labels = array_values(array_unique(array_filter($labels)));

        // If no recognisable labels remain, let OpenAI handle it rather than show a confusing message
        if (empty($labels)) {
            return null;
        }

        $reply = 'I can help with a few related things here. Do you want to ' . $this->humanJoin($labels) . '?';

        return [
            'intent' => 'unknown',
            'reply' => $reply,
            'extracted' => [],
            'action_ready' => false,
            'cancel' => false,
        ];
    }

    private function humanJoin(array $items): string
    {
        $items = array_values(array_filter($items));
        $count = count($items);

        if ($count === 0) {
            return 'continue';
        }

        if ($count === 1) {
            return $items[0];
        }

        if ($count === 2) {
            return $items[0] . ' or ' . $items[1];
        }

        $last = array_pop($items);

        return implode(', ', $items) . ', or ' . $last;
    }

    private function buildRuleResponse(string $catalogIntent, string $userMessage): array
    {
        // Detect explicit currency mention for all rule-matched responses.
        // Only included when the user actually said a currency word — never defaulted here.
        $currencyExtracted = [];
        $detectedCurrency  = $this->extractCurrency($userMessage);
        if ($detectedCurrency !== null) {
            $currencyExtracted = ['currency' => $detectedCurrency];
        }

        return match ($catalogIntent) {
            'account_summary' => [
                'intent' => 'account_summary',
                'reply' => 'Let me check your account balance.',
                'extracted' => $currencyExtracted,
                'action_ready' => true,
                'cancel' => false,
            ],
            'check_balance' => [
                'intent' => 'account_summary',
                'reply' => 'Let me check your account balance for you.',
                'extracted' => $currencyExtracted,
                'action_ready' => true,
                'cancel' => false,
            ],
            'transaction_history' => [
                'intent' => 'transaction_history',
                'reply' => 'Let me analyse your recent transactions.',
                'extracted' => array_merge($this->extractHistoryHints($userMessage), $currencyExtracted),
                'action_ready' => true,
                'cancel' => false,
            ],
            'transaction_search' => [
                'intent' => 'transaction_search',
                'reply' => 'Let me search your transactions for that.',
                'extracted' => array_merge(['keyword' => trim($userMessage)], $this->extractHistoryHints($userMessage), $currencyExtracted),
                'action_ready' => true,
                'cancel' => false,
            ],
            'feedback' => [
                'intent' => 'feedback',
                'reply' => 'Sure. Please tell me your feedback or complaint in one message and I’ll save it for review.',
                'extracted' => [],
                'action_ready' => false,
                'cancel' => false,
            ],
            'send_money' => $this->buildStructuredSendMoneyRuleResponse($userMessage),
            'help' => [
                'intent' => 'help',
                'reply' => 'I can help you check your balance, show recent transactions, send money, buy airtime, buy data, pay electricity, and pay TV subscription. What would you like to do?',
                'extracted' => [],
                'action_ready' => false,
                'cancel' => false,
            ],
            'greeting' => [
                'intent' => 'greeting',
                'reply' => 'Hello. I can help with your balance, transfers, airtime, data, electricity, TV subscription, and transaction history. What would you like to do?',
                'extracted' => [],
                'action_ready' => false,
                'cancel' => false,
            ],
            'get_account_number' => [
                'intent' => 'receive_money',
                'reply' => 'Let me get your account details for receiving money.',
                'extracted' => $currencyExtracted,
                'action_ready' => true,
                'cancel' => false,
            ],
            'buy_airtime' => [
                'intent' => 'buy_airtime',
                'reply' => 'Sure, let\'s get that airtime topped up.',
                'extracted' => $this->extractBillHints('airtime', $userMessage),
                'action_ready' => true,
                'cancel' => false,
            ],
            'buy_data' => [
                'intent' => 'buy_data',
                'reply' => 'Sure, let\'s get that data bundle sorted.',
                'extracted' => $this->extractBillHints('data', $userMessage),
                'action_ready' => true,
                'cancel' => false,
            ],
            'buy_electricity' => [
                'intent' => 'buy_electricity',
                'reply' => 'Sure, let\'s sort out your electricity recharge.',
                'extracted' => $this->extractBillHints('electricity', $userMessage),
                'action_ready' => true,
                'cancel' => false,
            ],
            'buy_tv', 'buy_cable_tv' => [
                'intent' => 'buy_cable_tv',
                'reply' => 'Sure, let\'s renew your TV subscription.',
                'extracted' => $this->extractBillHints('cable', $userMessage),
                'action_ready' => true,
                'cancel' => false,
            ],
            'set_transfer_limit' => [
                'intent' => 'set_transfer_limit',
                'reply' => 'What amount would you like to set as your instant transfer limit? Transfers up to this amount will go through without a confirmation code.',
                'extracted' => [],
                'action_ready' => false,
                'cancel' => false,
            ],
            // action_ready=true so RegisterAction runs immediately and sends the email
            // prompt itself — OpenAI must never ask for fields during registration.
            'register', 'open_account' => [
                'intent' => $this->normalizeIntentName($catalogIntent),
                'reply' => 'Sure, let me get that started for you.',
                'extracted' => [],
                'action_ready' => true,
                'cancel' => false,
            ],
            default => [
                'intent' => $this->normalizeIntentName($catalogIntent),
                'reply' => 'Let me help you with that.',
                'extracted' => [],
                'action_ready' => false,
                'cancel' => false,
            ],
        };
    }

    private function buildStructuredSendMoneyRuleResponse(string $userMessage): array
    {
        $normalized = $this->normalizeText($userMessage);
        $amount = null;
        $recipientAccount = null;
        $recipientBank = null;

        if (preg_match('/\b(\d{10})\b/', $normalized, $accountMatch)) {
            $recipientAccount = $accountMatch[1];
        }

        // Search for amount in a copy with the account number removed so a
        // 10-digit account number can never be mistaken for an amount.
        $amountSearch = $recipientAccount ? str_replace($recipientAccount, '', $normalized) : $normalized;
        if (preg_match('/\b(\d+(?:\.\d+)?)\s*(k|m)?\b/', $amountSearch, $amountMatch)) {
            $amount = $this->normalizeAmountToken($amountMatch[1], $amountMatch[2] ?? null);
        }

        foreach (($this->catalog['slot_hints']['bank_name'] ?? []) as $bankHint) {
            $normalizedHint = $this->normalizeText((string) $bankHint);
            if ($normalizedHint === 'bank') {
                continue;
            }
            if (str_contains($normalized, $normalizedHint)) {
                $recipientBank = strtoupper((string) $bankHint);
                break;
            }
        }

        $actionReady = !empty($amount) && !empty($recipientAccount) && !empty($recipientBank);
        $reply = $actionReady
            ? "Got it! You want to send ₦" . number_format((float) $amount, 2) . " to account {$recipientAccount} at {$recipientBank}. Should I go ahead?"
            : 'I can help with that transfer. Please share the amount, 10-digit account number, and recipient bank.';

        return [
            'intent' => 'send_money',
            'reply' => $reply,
            'extracted' => array_filter([
                'amount' => $amount ? (string) $amount : null,
                'recipient_account' => $recipientAccount,
                'recipient_bank' => $recipientBank,
            ]),
            'action_ready' => false,
            'cancel' => false,
        ];
    }

    private function normalizeAmountToken(string $amount, ?string $suffix): float
    {
        $value = (float) $amount;
        $suffix = strtolower((string) $suffix);

        return match ($suffix) {
            'k' => $value * 1000,
            'm' => $value * 1000000,
            default => $value,
        };
    }

    private function containsKnownBankHint(string $normalizedMessage): bool
    {
        foreach (($this->catalog['slot_hints']['bank_name'] ?? []) as $bankHint) {
            $normalizedHint = $this->normalizeText((string) $bankHint);
            if ($normalizedHint === 'bank') {
                continue;
            }
            if (str_contains($normalizedMessage, $normalizedHint)) {
                return true;
            }
        }

        return false;
    }

    private function fallbackResponse(): array
    {
        return [
            'intent'       => 'unknown',
            'reply'        => 'Sorry, I\'m having trouble understanding right now. Please try again in a moment.',
            'extracted'    => [],
            'action_ready' => false,
            'cancel'       => false,
        ];
    }
}

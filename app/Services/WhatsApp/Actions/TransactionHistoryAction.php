<?php

namespace App\Services\WhatsApp\Actions;

use App\Models\Borrower;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Models\Savings;
use App\Services\WhatsApp\SavingsAccountResolver;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenAI;

class TransactionHistoryAction implements BotActionInterface
{
    private const MAX_LIST   = 10;
    private const DEFAULT_TX = 5;

    public function __construct(
        private SavingsAccountResolver $resolver,
    ) {}

    public function execute(BotActionContext $context): BotActionResult
    {
        $session = $context->session;
        $intent  = $context->intentPayload;

        if (! $session->borrower_id) {
            return BotActionResult::reply("I need to know your account first. Please say *hi* to get started.");
        }

        $borrower = Borrower::withoutGlobalScopes()->find($session->borrower_id);
        if (! $borrower) {
            return BotActionResult::reply("I couldn't find your account. Please contact support.");
        }

        $extracted   = $intent['extracted'] ?? [];
        $pendingData = $session->pending_data ?? [];
        $subIntent   = $intent['intent'];

        [$savingsIds, $scopeLabel] = $this->resolveScope(
            (int) $borrower->id, $extracted, $pendingData
        );

        if (empty($savingsIds)) {
            return BotActionResult::reply("You don't have any active accounts yet, {$borrower->first_name}. Type *open account* to get started.");
        }

        Log::info('TransactionHistoryAction: execute', [
            'sub_intent'  => $subIntent,
            'savings_ids' => $savingsIds,
            'scope_label' => $scopeLabel,
            'extracted'   => $extracted,
        ]);

        $reply = match ($subIntent) {
            'transaction_search'  => $this->search($savingsIds, $borrower, $extracted, $scopeLabel),
            default               => $this->aiAnalysis($savingsIds, $borrower, $scopeLabel, $context->text),
        };

        return BotActionResult::reply($reply);
    }

    // ── Scope resolution ─────────────────────────────────────────────────────────

    private function resolveScope(int $borrowerId, array $extracted, array $pendingData): array
    {
        $hasAccountRef = ! empty($extracted['account_label'])
                      || ! empty($pendingData['account_label'])
                      || ! empty($extracted['currency'])
                      || ! empty($pendingData['currency']);

        if ($hasAccountRef) {
            $rawCurrency = $extracted['currency'] ?? ($pendingData['currency'] ?? null);
            $currency    = SavingsAccountResolver::normalizeCurrency($rawCurrency);
            $savings     = $this->resolver->resolveForDebit($borrowerId, array_merge($pendingData, $extracted), $currency);

            if ($savings) {
                $label = $savings->wa_label ?: strtoupper($savings->currency ?? 'NGN');
                return [[$savings->id], $label];
            }
        }

        return [$this->resolver->allSavingsIds($borrowerId), 'all accounts'];
    }

    // ── AI analysis (transaction_history intent) ─────────────────────────────────

    private function aiAnalysis(
        array    $savingsIds,
        Borrower $borrower,
        string   $scopeLabel,
        ?string  $rawQuery,
    ): string {
        $transactions = DB::table('savings_transactions')
            ->whereIn('savings_id', $savingsIds)
            ->where('transaction_date', '>=', now()->subDays(90)->toDateString())
            ->whereNull('deleted_at')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q))
            ->orderBy('transaction_date', 'desc')
            ->get(['transaction_date', 'transaction_type', 'debit', 'credit', 'transaction_description', 'balance'])
            ->toArray();

        $symbol = '₦';

        if (empty($transactions)) {
            return "You don't have any transactions in the last 90 days, {$borrower->first_name}.";
        }

        $txLines = [];
        foreach ($transactions as $tx) {
            $amount    = $tx->debit > 0
                ? '-' . number_format($tx->debit, 2)
                : '+' . number_format($tx->credit, 2);
            $txLines[] = "{$tx->transaction_date} | {$amount} | {$tx->transaction_description}";
        }

        $txText       = implode("\n", array_slice($txLines, 0, 150));
        $customerName = $borrower->first_name . ' ' . $borrower->last_name;

        $systemPrompt = "You are a financial analyst assistant for a Nigerian microfinance bank.\n"
            . "The customer's name is {$customerName}.\n"
            . "Accounts: {$scopeLabel}.\n\n"
            . "Below are their recent transactions (last 90 days). Each line: date | amount (+credit / -debit) | description.\n\n"
            . "{$txText}\n\n"
            . "Answer the customer's question using only these transactions.\n"
            . "Be concise and friendly. Use {$symbol} for amounts. Format numbers with commas.\n"
            . "If you cannot answer from the data, say so clearly. Do NOT invent transactions.\n"
            . "Respond in plain text — no JSON, no markdown.";

        $userQuery = $rawQuery ?? 'Give me a summary of my recent transactions.';

        Log::info('TransactionHistoryAction: calling OpenAI for AI analysis', [
            'borrower_id' => $borrower->id,
            'savings_ids' => $savingsIds,
            'query'       => $userQuery,
        ]);

        try {
            $client   = OpenAI::client(config('services.openai.key'));
            $response = $client->chat()->create([
                'model'       => config('services.openai.model', 'gpt-4o'),
                'temperature' => 0.2,
                'messages'    => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user',   'content' => $userQuery],
                ],
            ]);

            $answer = trim($response->choices[0]->message->content ?? '');

            return $answer ?: "I analysed your transactions but couldn't form a clear answer. Please try rephrasing.";
        } catch (\Throwable $e) {
            Log::error('TransactionHistoryAction: OpenAI call failed', ['error' => $e->getMessage()]);
            return "I'm having trouble analysing your transactions right now. Please try again in a moment.";
        }
    }

    // ── Search transactions ──────────────────────────────────────────────────────

    private function search(array $savingsIds, Borrower $borrower, array $extracted, string $scopeLabel): string
    {
        $keyword  = $extracted['keyword']   ?? null;
        $amount   = isset($extracted['amount']) ? (float) $extracted['amount'] : null;
        $amountOp = $extracted['amount_op'] ?? 'eq';
        $period   = $extracted['period']    ?? null;
        $type     = $extracted['type']      ?? null;

        if (! $keyword && ! $amount && ! $type) {
            return "What would you like to search for? You can search by keyword (e.g. \"airtime\"), amount (e.g. \"above 5000\"), or type (credits/debits).";
        }

        $query = DB::table('savings_transactions')
            ->whereIn('savings_id', $savingsIds)
            ->whereNull('deleted_at');

        $query = $this->applyPeriodFilter($query, $period);

        if ($keyword) {
            $query->where('transaction_description', 'like', '%' . $keyword . '%');
        }

        if ($amount !== null) {
            $amountColumn = ($type === 'credit') ? 'credit' : ($type === 'debit' ? 'debit' : null);

            if ($amountColumn) {
                match ($amountOp) {
                    'gte'   => $query->where($amountColumn, '>=', $amount),
                    'lte'   => $query->where($amountColumn, '<=', $amount),
                    default => $query->where($amountColumn, $amount),
                };
            } else {
                match ($amountOp) {
                    'gte'   => $query->where(fn ($q) => $q->where('debit', '>=', $amount)->orWhere('credit', '>=', $amount)),
                    'lte'   => $query->where(fn ($q) => $q->where('debit', '<=', $amount)->orWhere('credit', '<=', $amount)),
                    default => $query->where(fn ($q) => $q->where('debit', $amount)->orWhere('credit', $amount)),
                };
            }
        }

        if ($type === 'credit') {
            $query->where('credit', '>', 0);
        } elseif ($type === 'debit') {
            $query->where('debit', '>', 0);
        }

        $transactions = $query
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(self::MAX_LIST)
            ->get(['savings_id', 'transaction_date', 'transaction_type', 'debit', 'credit', 'transaction_description', 'balance'])
            ->toArray();

        if (empty($transactions)) {
            $searchDesc = $this->buildSearchDescription($keyword, $amount, $amountOp, $type, $period);
            return "No transactions found matching {$searchDesc}, {$borrower->first_name}.";
        }

        $showAccount = count($savingsIds) > 1;
        $labelMap    = $showAccount ? $this->buildLabelMap($savingsIds) : [];

        $searchDesc = $this->buildSearchDescription($keyword, $amount, $amountOp, $type, $period);
        $header     = "Found " . count($transactions) . " transaction(s) matching {$searchDesc}:\n\n";

        return $header . $this->formatList($transactions, $labelMap, $showAccount);
    }

    // ── Formatting helpers ───────────────────────────────────────────────────────

    private function buildLabelMap(array $savingsIds): array
    {
        $rows = Savings::withoutGlobalScopes()
            ->whereIn('id', $savingsIds)
            ->get(['id', 'wa_label', 'account_type', 'currency'])
            ->keyBy('id');

        $map = [];
        foreach ($rows as $id => $s) {
            $map[$id] = $s->wa_label ?: ($s->account_type ?: strtoupper($s->currency ?? 'NGN'));
        }

        return $map;
    }

    private function formatList(array $transactions, array $labelMap, bool $showAccount): string
    {
        $cards = [];
        foreach ($transactions as $i => $tx) {
            $isDebit = ($tx->debit ?? 0) > 0;
            $symbol  = '₦';
            $amount  = $isDebit
                ? '-' . $symbol . number_format((float) $tx->debit,  2)
                : '+' . $symbol . number_format((float) $tx->credit, 2);

            $desc  = mb_strimwidth($tx->transaction_description ?? '', 0, 50, '…');
            $date  = \Carbon\Carbon::parse($tx->transaction_date)->format('d M');
            $bal   = $symbol . number_format((float) ($tx->balance ?? 0), 2);
            $acct  = $showAccount ? '  [' . ($labelMap[$tx->savings_id] ?? '?') . ']' : '';
            $num   = $i + 1;

            $cards[] = "*{$num}.* {$date}  ·  *{$amount}*{$acct}\n{$desc}\n_Bal: {$bal}_";
        }

        return implode("\n\n", $cards);
    }

    private function applyPeriodFilter(Builder $query, ?string $period): Builder
    {
        return match ($period) {
            'today'      => $query->whereDate('transaction_date', today()),
            'this_week'  => $query->where('transaction_date', '>=', now()->startOfWeek()->toDateString()),
            'this_month' => $query->where('transaction_date', '>=', now()->startOfMonth()->toDateString()),
            'last_month' => $query->whereBetween('transaction_date', [
                now()->subMonth()->startOfMonth()->toDateString(),
                now()->subMonth()->endOfMonth()->toDateString(),
            ]),
            default => $query->where('transaction_date', '>=', now()->subDays(90)->toDateString()),
        };
    }

    private function periodLabel(?string $period): string
    {
        return match ($period) {
            'today'      => ' today',
            'this_week'  => ' this week',
            'this_month' => ' this month',
            'last_month' => ' last month',
            default      => ' (last 90 days)',
        };
    }

    private function buildSearchDescription(?string $keyword, ?float $amount, string $amountOp, ?string $type, ?string $period): string
    {
        $parts = [];

        if ($keyword) {
            $parts[] = "\"*{$keyword}*\"";
        }
        if ($amount !== null) {
            $opLabel = match ($amountOp) {
                'gte'   => 'above',
                'lte'   => 'below',
                default => 'equal to',
            };
            $parts[] = "{$opLabel} *₦" . number_format($amount, 2) . "*";
        }
        if ($type) {
            $parts[] = "({$type}s only)";
        }
        if ($period) {
            $parts[] = $this->periodLabel($period);
        }

        return implode(', ', $parts) ?: 'your query';
    }
}

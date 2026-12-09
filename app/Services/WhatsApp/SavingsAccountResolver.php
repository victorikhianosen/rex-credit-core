<?php

namespace App\Services\WhatsApp;

use App\Models\Savings;
use App\Services\Bot\Data\BotButtonMessage;
use App\Services\Bot\Data\BotListMessage;

class SavingsAccountResolver
{
    /**
     * Normalise any user-typed currency string to an ISO code.
     * Falls back to NGN when input is empty or unrecognised.
     */
    public static function normalizeCurrency(?string $raw): string
    {
        if (empty($raw)) {
            return 'NGN';
        }

        $aliases = config('whatsapp_intents.currency_aliases', []);
        $lower   = strtolower(trim($raw));

        return $aliases[$lower] ?? strtoupper(trim($raw));
    }

    /**
     * Return the savings account for a borrower in the requested currency.
     * For NGN, legacy rows where currency IS NULL are also accepted.
     */
    public function resolve(int $borrowerId, string $currency = 'NGN'): ?Savings
    {
        $currency = strtoupper($currency);

        return Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrowerId)
            ->whereNotNull('account_number')
            ->where('status', 'Active')
            ->where(function ($q) use ($currency) {
                $q->where('currency', $currency);
                if ($currency === 'NGN') {
                    $q->orWhereNull('currency');
                }
            })
            ->latest()
            ->first();
    }

    /**
     * Resolve a savings account for a debit transaction (bills / transfers).
     *
     * Priority chain:
     *   1. pendingData['source_savings_id'] — already selected in a previous turn
     *   2. pendingData['account_label']     — user named an account
     *   3. pendingData['currency']          — user named a currency
     *   4. Sole active account in $currency — only one exists, pick it silently
     *
     * Returns null when ambiguous (caller should call disambiguateReply()).
     */
    public function resolveForDebit(int $borrowerId, array $pendingData, string $currency = 'NGN'): ?Savings
    {
        // 1. Already resolved in account-selection turn
        if (! empty($pendingData['source_savings_id'])) {
            $s = Savings::withoutGlobalScopes()
                ->where('borrower_id', $borrowerId)
                ->where('id', (int) $pendingData['source_savings_id'])
                ->where('status', 'Active')
                ->first();
            if ($s) {
                return $s;
            }
        }

        // 2. User named an account by label
        if (! empty($pendingData['account_label'])) {
            $s = $this->resolveByLabel($borrowerId, $pendingData['account_label'], $currency);
            if ($s) {
                return $s;
            }
        }

        // 3. User named a currency (e.g. "from my dollar account")
        if (! empty($pendingData['currency'])) {
            return $this->resolve($borrowerId, strtoupper($pendingData['currency']));
        }

        // 4. Exactly one account with the required currency — use it silently
        $accounts = Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrowerId)
            ->whereNotNull('account_number')
            ->where('status', 'Active')
            ->where(function ($q) use ($currency) {
                $q->where('currency', $currency);
                if ($currency === 'NGN') {
                    $q->orWhereNull('currency');
                }
            })
            ->get();

        return $accounts->count() === 1 ? $accounts->first() : null;
    }

    /**
     * Find a savings account by wa_label (case-insensitive, partial suffix match allowed).
     * Optionally constrained to a specific currency.
     */
    public function resolveByLabel(int $borrowerId, string $label, ?string $currency = null): ?Savings
    {
        $lower = strtolower(trim($label));

        $query = Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrowerId)
            ->whereNotNull('account_number')
            ->where('status', 'Active')
            ->where(function ($q) use ($lower) {
                $q->whereRaw('LOWER(wa_label) = ?', [$lower])
                  ->orWhereRaw('LOWER(account_type) = ?', [$lower]);
            });

        if ($currency) {
            $c = strtoupper($currency);
            $query->where(function ($q) use ($c) {
                $q->where('currency', $c);
                if ($c === 'NGN') {
                    $q->orWhereNull('currency');
                }
            });
        }

        return $query->first();
    }

    /**
     * Build a numbered disambiguation prompt listing available accounts
     * in the required currency so the user can pick one by number or label.
     */
    public function disambiguateReply(int $borrowerId, string $firstName, string $currency = 'NGN'): string
    {
        $accounts = Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrowerId)
            ->whereNotNull('account_number')
            ->where('status', 'Active')
            ->where(function ($q) use ($currency) {
                $q->where('currency', $currency);
                if ($currency === 'NGN') {
                    $q->orWhereNull('currency');
                }
            })
            ->get(['id', 'wa_label', 'account_type', 'account_number', 'available_balance', 'currency']);

        if ($accounts->isEmpty()) {
            return "You don't have an active {$currency} account, {$firstName}. Type *open account* to get started.";
        }

        $symbol = self::symbol($currency);
        $lines  = ["Which account should I debit, {$firstName}?"];

        foreach ($accounts as $i => $acc) {
            $label   = $acc->wa_label ?: ($acc->account_type ?: strtoupper($acc->currency ?? $currency));
            $balance = $symbol . number_format((float) $acc->available_balance, 2);
            $lines[] = ($i + 1) . ". *{$label}* — {$balance}";
        }

        $firstLabel = $accounts->first()?->wa_label ?: 'personal';
        $lines[]    = "\nReply with the number or name (e.g. *1* or *{$firstLabel}*).";

        return implode("\n", $lines);
    }

    /**
     * Build an interactive account-selection prompt.
     *
     * Returns [textFallback, ?BotButtonMessage, ?BotListMessage].
     * ≤3 accounts → buttons (tappable chips on InApp / WhatsApp interactive).
     * >3 accounts → list sheet (scrollable picker on InApp / WhatsApp list).
     * Button/list item IDs are the lowercase wa_label so the existing
     * handleAccountSelection matcher resolves them without changes.
     *
     * @return array{0: string, 1: ?BotButtonMessage, 2: ?BotListMessage}
     */
    public function disambiguateInteractive(int $borrowerId, string $firstName, string $currency = 'NGN'): array
    {
        $accounts = Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrowerId)
            ->whereNotNull('account_number')
            ->where('status', 'Active')
            ->where(function ($q) use ($currency) {
                $q->where('currency', $currency);
                if ($currency === 'NGN') {
                    $q->orWhereNull('currency');
                }
            })
            ->get(['id', 'wa_label', 'account_type', 'account_number', 'available_balance', 'currency']);

        $textFallback = $this->disambiguateReply($borrowerId, $firstName, $currency);

        if ($accounts->isEmpty()) {
            return [$textFallback, null, null];
        }

        $symbol = self::symbol($currency);
        $body   = "Which account should I debit, {$firstName}?";

        if ($accounts->count() <= 3) {
            $buttons = $accounts->map(function ($acc) use ($symbol) {
                $label   = strtolower($acc->wa_label ?: ($acc->account_type ?: strtoupper($acc->currency ?? 'NGN')));
                $balance = $symbol . number_format((float) $acc->available_balance, 2);
                return ['id' => $label, 'title' => ucfirst($label) . ' — ' . $balance];
            })->values()->all();

            return [$textFallback, new BotButtonMessage($body, $buttons), null];
        }

        $rows = $accounts->map(function ($acc) use ($symbol) {
            $label   = strtolower($acc->wa_label ?: ($acc->account_type ?: strtoupper($acc->currency ?? 'NGN')));
            $balance = $symbol . number_format((float) $acc->available_balance, 2);
            return ['id' => $label, 'title' => ucfirst($label), 'description' => $balance];
        })->values()->all();

        $list = new BotListMessage($body, 'Choose Account', [
            ['title' => 'Your Accounts', 'rows' => $rows],
        ]);

        return [$textFallback, null, $list];
    }

    /**
     * Return all active savings IDs for a borrower — used for cross-account queries.
     */
    public function allSavingsIds(int $borrowerId): array
    {
        return Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrowerId)
            ->whereNotNull('account_number')
            ->where('status', 'Active')
            ->pluck('id')
            ->toArray();
    }

    /**
     * Build a formatted all-balances reply for the account_summary intent.
     */
    public function allBalancesReply(int $borrowerId, string $firstName): string
    {
        $accounts = $this->listAvailable($borrowerId);

        if (empty($accounts)) {
            return "You don't have any active accounts yet, {$firstName}. Type *open account* to get started.";
        }

        $lines = ["Here are your account balances, {$firstName}:\n"];

        foreach ($accounts as $acc) {
            $currency = $acc['currency'];
            $symbol   = self::symbol($currency);
            $label    = $acc['wa_label'] ?: ($acc['account_name'] ?: $currency);
            $balance  = $symbol . number_format((float) $acc['available_balance'], 2);
            $lines[]  = "• *{$label}* ({$currency}) — {$balance}";
        }

        return implode("\n", $lines);
    }

    /**
     * List every active savings account the borrower has.
     *
     * @return array<int, array{id: int, currency: string, account_number: string, account_name: string|null, wa_label: string|null, account_type: string|null, bank_name: string|null, available_balance: string}>
     */
    public function listAvailable(int $borrowerId): array
    {
        return Savings::withoutGlobalScopes()
            ->where('borrower_id', $borrowerId)
            ->whereNotNull('account_number')
            ->where('status', 'Active')
            ->get(['id', 'currency', 'account_number', 'account_name', 'wa_label', 'account_type', 'bank_name', 'available_balance'])
            ->map(fn ($s) => [
                'id'                => $s->id,
                'currency'          => strtoupper($s->currency ?? 'NGN'),
                'account_number'    => $s->account_number,
                'account_name'      => $s->account_name,
                'wa_label'          => $s->wa_label,
                'account_type'      => $s->account_type,
                'bank_name'         => $s->bank_name,
                'available_balance' => $s->available_balance,
            ])
            ->toArray();
    }

    /**
     * Build a human reply when the requested currency account doesn't exist.
     * Lists available accounts by label so the customer knows what they have.
     */
    public function noAccountReply(int $borrowerId, string $requestedCurrency, string $firstName): string
    {
        $available = $this->listAvailable($borrowerId);

        if (empty($available)) {
            return "You don't have any active accounts yet, {$firstName}. Type *open account* and I'll get one set up for you.";
        }

        $list = implode(', ', array_map(
            fn ($a) => '*' . ($a['wa_label'] ?: $a['currency']) . '*',
            $available
        ));

        return "I couldn't find a *{$requestedCurrency}* account for you, {$firstName}. "
             . "You currently have: {$list}. Which one would you like?";
    }

    /**
     * Currency symbol for display in messages.
     */
    public static function symbol(string $currency): string
    {
        return match (strtoupper($currency)) {
            'NGN'  => '₦',
            'USD'  => '$',
            'GBP'  => '£',
            'EUR'  => '€',
            default => strtoupper($currency) . ' ',
        };
    }
}

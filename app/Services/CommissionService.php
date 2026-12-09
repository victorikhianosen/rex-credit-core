<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\CommissionEntry;
use App\Models\CommissionSetting;
use App\Models\Savings;
use App\Models\SavingsSubAccount;
use App\Models\SavingsTransaction;
use App\Models\SystemParam;
use App\Models\Terminal;
use App\Scopes\CompanyScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommissionService
{
    /**
     * Staff roles whose own transactions earn no commission for their upline —
     * commission is paid only on merchant activity.
     */
    protected const NON_COMMISSIONABLE_ROLES = ['brm', 'bdo', 'rm', 'aggregator', 'admin', 'office_assistant'];

    public function ensureEntriesForTransaction(SavingsTransaction $transaction): void
    {
        $logCtx = [
            'tx_id' => $transaction->id,
            'tx_ref' => $transaction->reference,
            'tx_amount' => $transaction->transaction_amount,
            'borrower_id' => $transaction->borrower_id,
        ];

        Log::info('CommissionService: ensureEntriesForTransaction called', $logCtx);

        // Fee-deduction rows (reference "FEE-{original_ref}-{fee_id}") are a charge
        // against the original transaction, not a commissionable transaction of
        // their own — skip them so they don't spawn their own bogus commission entry.
        if (str_starts_with((string) $transaction->reference, 'FEE-')) {
            Log::info('CommissionService: skipping fee-deduction row', $logCtx);

            return;
        }

        $merchant = Borrower::query()->find($transaction->borrower_id);
        if (! $merchant) {
            Log::warning('CommissionService: merchant borrower not found — skipping', $logCtx);

            return;
        }

        if (in_array(strtolower(trim((string) $merchant->role)), self::NON_COMMISSIONABLE_ROLES, true)) {
            Log::info('CommissionService: transacting borrower is staff, not a merchant — skipping', array_merge($logCtx, [
                'role' => $merchant->role,
            ]));

            return;
        }

        $companyId = (int) $transaction->company_id;

        // Rates — per-company system_params with safe fallback defaults
        $poolRate = (float) (SystemParam::config('commission_pool_rate', $companyId) ?? 0.15);
        $ssRate = (float) (SystemParam::config('commission_ss_rate', $companyId) ?? 0.30);
        $bdRate = (float) (SystemParam::config('commission_bd_rate', $companyId) ?? 0.70);

        // rawFee = total fee actually deducted for this transaction
        $rawFee = $this->feeTotal((string) $transaction->reference);

        if ($rawFee <= 0) {
            Log::info('CommissionService: no fee deducted yet for this transaction — skipping', $logCtx);

            return;
        }

        $commissionPool = round($rawFee * $poolRate, 4);
        $rexShareAmount = round($commissionPool * $ssRate, 2);  // support staff portion
        $bdPool = round($commissionPool * $bdRate, 2);  // business development portion

        if ($commissionPool <= 0) {
            Log::info('CommissionService: commission pool is zero — skipping', $logCtx);

            return;
        }

        $transactionType = $this->resolveTransactionType($transaction);
        $settingKey = $this->resolveSettingKey($transactionType);
        $amount = (float) $transaction->transaction_amount;

        // Per-terminal attribution: when this credit originated on a savings
        // sub-account (one per terminal), tag every resulting entry with that
        // terminal so BRM/rexcore can report commission per device. NULL for
        // ordinary merchant-account credits.
        $terminalId = $this->resolveTerminalId($transaction);

        $meta = [
            'transaction_date' => $transaction->transaction_date,
            'transaction_time' => $transaction->transaction_time,
            'reference' => $transaction->reference,
            'pool_rate' => $poolRate,
            'ss_rate' => $ssRate,
            'bd_rate' => $bdRate,
            'raw_fee' => $rawFee,
            'commission_pool' => $commissionPool,
        ];

        Log::info('CommissionService: pools computed', array_merge($logCtx, [
            'raw_fee' => $rawFee,
            'commission_pool' => $commissionPool,
            'rex_share' => $rexShareAmount,
            'bd_pool' => $bdPool,
            'transaction_type' => $transactionType,
            'setting_key' => $settingKey,
        ]));

        // ── BD distribution ───────────────────────────────────────────────────
        $recipientsByRole = $this->recipientsByRole($merchant);

        if ($recipientsByRole->isEmpty()) {
            Log::info('CommissionService: no BD recipients found for merchant — skipping BD entries', array_merge($logCtx, [
                'merchant_id' => $merchant->id,
            ]));

            return;
        }

        // Aggregator path: aggregator takes 100% of bdPool, bypassing BRM/BDO/RM
        if ($recipientsByRole->has('aggregator')) {
            $aggregatorRecipients = $recipientsByRole->get('aggregator')->values();
            $splitAmount = round($bdPool / max($aggregatorRecipients->count(), 1), 2);

            foreach ($aggregatorRecipients as $recipientId) {
                $entry = CommissionEntry::firstOrCreate(
                    [
                        'savings_transaction_ref' => $transaction->reference,
                        'recipient_borrower_id' => $recipientId,
                        'role_key' => 'aggregator',
                    ],
                    [
                        'merchant_borrower_id' => $merchant->id,
                        'terminal_id' => $terminalId,
                        'transaction_type' => $settingKey,
                        'transaction_amount' => $amount,
                        'msc_amount' => $rawFee,
                        'rex_share_amount' => 0,
                        'commission_amount' => $splitAmount,
                        'status' => 'pending',
                        'meta' => array_merge($meta, ['type' => 'aggregator', 'bd_pool' => $bdPool, 'bd_percent' => 100]),
                        'company_id' => $transaction->company_id,
                        'branch_id' => $transaction->branch_id,
                    ]
                );

                if (! $entry->wasRecentlyCreated) {
                    $updates = [];
                    if ((float) $entry->msc_amount !== $rawFee) {
                        $updates['msc_amount'] = $rawFee;
                    }
                    if ((float) $entry->commission_amount !== $splitAmount) {
                        $updates['commission_amount'] = $splitAmount;
                    }
                    if ($updates) {
                        $entry->update($updates);
                    }
                }

                Log::info('CommissionService: aggregator entry '.($entry->wasRecentlyCreated ? 'created' : 'updated/idempotent'), array_merge($logCtx, [
                    'recipient_id' => $recipientId,
                    'commission_amount' => $splitAmount,
                    'bd_pool' => $bdPool,
                ]));
            }

            return;
        }

        // Standard path: split bdPool across BRM/BDO/RM per config/commissions.php roles
        $rolePercents = $this->rolePercents($companyId);

        if (! $rolePercents) {
            Log::warning('CommissionService: no commission roles configured — skipping BD entries', $logCtx);

            return;
        }

        $totalPercent = array_sum(array_column($rolePercents, 'percent')) ?: 100;

        foreach ($rolePercents as $rk => $rolePercent) {
            $effectivePct = $rolePercent['percent'];
            $roleRecipients = $recipientsByRole->get($rk, collect())->values();

            if ($roleRecipients->isEmpty()) {
                Log::info('CommissionService: no recipients for role — skipping', array_merge($logCtx, [
                    'role_key' => $rk,
                ]));

                continue;
            }

            $roleAmount = round($bdPool * ($effectivePct / $totalPercent), 4);
            $splitAmount = round($roleAmount / max($roleRecipients->count(), 1), 2);

            foreach ($roleRecipients as $recipientId) {
                $entry = CommissionEntry::firstOrCreate(
                    [
                        'savings_transaction_ref' => $transaction->reference,
                        'recipient_borrower_id' => $recipientId,
                        'role_key' => $rk,
                    ],
                    [
                        'merchant_borrower_id' => $merchant->id,
                        'terminal_id' => $terminalId,
                        'transaction_type' => $settingKey,
                        'transaction_amount' => $amount,
                        'msc_amount' => $rawFee,
                        'rex_share_amount' => 0,
                        'commission_amount' => $splitAmount,
                        'status' => 'pending',
                        'meta' => array_merge($meta, ['type' => 'bd_role', 'role_key' => $rk, 'role_percent' => $effectivePct, 'bd_pool' => $bdPool]),
                        'company_id' => $transaction->company_id,
                        'branch_id' => $transaction->branch_id,
                    ]
                );

                if (! $entry->wasRecentlyCreated) {
                    $updates = [];
                    if ((float) $entry->msc_amount !== $rawFee) {
                        $updates['msc_amount'] = $rawFee;
                    }
                    if ((float) $entry->commission_amount !== $splitAmount) {
                        $updates['commission_amount'] = $splitAmount;
                    }
                    if ($updates) {
                        $entry->update($updates);
                    }
                }

                Log::info('CommissionService: BD role entry '.($entry->wasRecentlyCreated ? 'created' : 'updated/idempotent'), array_merge($logCtx, [
                    'role_key' => $rk,
                    'recipient_id' => $recipientId,
                    'commission_amount' => $splitAmount,
                    'bd_pool' => $bdPool,
                    'effective_percent' => $effectivePct,
                    'percent_source' => $rolePercent['source'],
                ]));
            }
        }
    }

    /**
     * Post commission GL journal entries for a fee-bearing transaction.
     * Must be called after ensureEntriesForTransaction() so commission_entries rows exist.
     * Idempotent — uses batch_ref guard.
     */
    public function postCommissionGl(SavingsTransaction $transaction): void
    {
        $ref = $transaction->reference;
        $companyId = (int) $transaction->company_id;
        $batchRef = 'COMM-GL-'.$ref;

        // Idempotency guard
        if (DB::table('journals')->where('batch_ref', $batchRef)->exists()) {
            return;
        }

        // SS amount computed from rates — SS does not create commission_entries rows
        $poolRate = (float) (SystemParam::config('commission_pool_rate', $companyId) ?? 0.15);
        $ssRate = (float) (SystemParam::config('commission_ss_rate', $companyId) ?? 0.30);
        $rawFee = $this->feeTotal((string) $ref);
        $ssAmount = round($rawFee * $poolRate * $ssRate, 2);

        // BD amount summed from commission_entries (all rows are BD — aggregator or BRM/BDO/RM)
        $bdAmount = (float) CommissionEntry::withoutGlobalScopes()
            ->where('savings_transaction_ref', $ref)
            ->sum('commission_amount');

        if ($ssAmount <= 0 && $bdAmount <= 0) {
            return;
        }

        $ssExpGl = SystemParam::gl('commission_expense_support_staff_gl', $companyId);
        $ssPayGl = SystemParam::gl('commission_payable_support_staff_gl', $companyId);
        $bdExpGl = SystemParam::gl('commission_expense_business_development_gl', $companyId);
        $bdPayGl = SystemParam::gl('commission_payable_business_development_gl', $companyId);

        if (! $ssExpGl || ! $ssPayGl || ! $bdExpGl || ! $bdPayGl) {
            Log::warning('CommissionService::postCommissionGl: one or more commission GL accounts not configured — skipping', [
                'reference' => $ref,
                'company_id' => $companyId,
                'missing' => array_filter([
                    'commission_expense_support_staff_gl' => $ssExpGl ? null : 'missing',
                    'commission_payable_support_staff_gl' => $ssPayGl ? null : 'missing',
                    'commission_expense_business_development_gl' => $bdExpGl ? null : 'missing',
                    'commission_payable_business_development_gl' => $bdPayGl ? null : 'missing',
                ]),
            ]);

            return;
        }

        $journalDate = now()->toDateString();
        $rows = [];

        if ($ssAmount > 0) {
            // Support Staff: Dr commission expense / Cr commission payable
            $rows[] = ['coa_id' => $ssExpGl, 'type' => 'debit',  'debit_amount' => $ssAmount, 'credit_amount' => 0,        'narration' => "Commission SS — {$ref}", 'description' => $batchRef, 'journal_date' => $journalDate, 'company_id' => $companyId, 'branch_id' => $transaction->branch_id, 'batch_ref' => $batchRef, 'status' => 'approved'];
            $rows[] = ['coa_id' => $ssPayGl, 'type' => 'credit', 'debit_amount' => 0,        'credit_amount' => $ssAmount, 'narration' => "Commission SS — {$ref}", 'description' => $batchRef, 'journal_date' => $journalDate, 'company_id' => $companyId, 'branch_id' => $transaction->branch_id, 'batch_ref' => $batchRef, 'status' => 'approved'];
        }

        if ($bdAmount > 0) {
            // Business Development: Dr commission expense / Cr commission payable
            $rows[] = ['coa_id' => $bdExpGl, 'type' => 'debit',  'debit_amount' => $bdAmount, 'credit_amount' => 0,        'narration' => "Commission BD — {$ref}", 'description' => $batchRef, 'journal_date' => $journalDate, 'company_id' => $companyId, 'branch_id' => $transaction->branch_id, 'batch_ref' => $batchRef, 'status' => 'approved'];
            $rows[] = ['coa_id' => $bdPayGl, 'type' => 'credit', 'debit_amount' => 0,        'credit_amount' => $bdAmount, 'narration' => "Commission BD — {$ref}", 'description' => $batchRef, 'journal_date' => $journalDate, 'company_id' => $companyId, 'branch_id' => $transaction->branch_id, 'batch_ref' => $batchRef, 'status' => 'approved'];
        }

        app(SavingsLedgerService::class)->post($rows);

        Log::info('CommissionService::postCommissionGl: posted', [
            'reference' => $ref,
            'ss_amount' => $ssAmount,
            'bd_amount' => $bdAmount,
        ]);
    }

    public function approvePayout(int $payoutRequestId, ?int $approvedBy = null): void
    {
        $request = \App\Models\CommissionPayoutRequest::query()->find($payoutRequestId);
        if (! $request || $request->status !== 'pending') {
            return;
        }

        $entries = CommissionEntry::query()
            ->where('recipient_borrower_id', $request->recipient_borrower_id)
            ->where('status', 'pending')
            ->when($request->filter_start, fn ($q) => $q->whereDate('created_at', '>=', $request->filter_start))
            ->when($request->filter_end, fn ($q) => $q->whereDate('created_at', '<=', $request->filter_end))
            ->get();

        $total = $entries->sum('commission_amount');

        $request->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $approvedBy,
            'total_amount' => $total,
        ]);

        $entries->each(function ($entry) use ($request) {
            $entry->update([
                'status' => 'paid',
                'payout_request_id' => $request->id,
            ]);
        });

        if ($request->savings_id && $total > 0) {
            $savings = Savings::query()->find($request->savings_id);
            if ($savings) {
                $savings->deposit($total);
                SavingsTransaction::query()->create([
                    'company_id' => $savings->company_id,
                    'branch_id' => $savings->branch_id,
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'transaction_amount' => $total,
                    'transaction_date' => now()->toDateString(),
                    'transaction_time' => now()->format('H:i:s'),
                    'transaction_type' => 'commission_payout',
                    'transaction_description' => 'Commission payout',
                    'credit' => $total,
                    'category' => 'commission_payout',
                ]);
            }
        }

        $request->update(['paid_at' => now(), 'status' => 'paid']);
    }

    public function commissionDistribution(SavingsTransaction $transaction): array
    {
        $amount = (float) $transaction->transaction_amount;
        $settings = $this->settings();
        $transactionType = $this->resolveTransactionType($transaction);
        $msc = 0.0;
        $rexShare = 0.0;
        $aggregatorShare = 0.0;
        $commissionPool = 0.0;

        if ($transactionType === 'card') {
            $cardSettings = $settings['card_commission'] ?? config('commissions.card_commission');
            $msc = $this->resolveCardPool((int) $transaction->borrower_id, $amount, $cardSettings, $settings);
            $rexShare = $msc * $this->asFloat($cardSettings, 'rex_take_rate', config('commissions.card_commission.rex_take_rate'));
            $aggregatorShare = $msc * $this->asFloat($cardSettings, 'aggregator_take_rate', config('commissions.card_commission.aggregator_take_rate'));
            $commissionPool = $aggregatorShare;
        } elseif (in_array($transactionType, ['inward', 'outward'], true)) {
            $transferSettings = $settings['transfer_commission'] ?? config('commissions.transfer_commission');
            $msc = min(
                $amount * $this->asFloat($transferSettings, 'rate', config('commissions.transfer_commission.rate')),
                $this->asFloat($transferSettings, 'cap', config('commissions.transfer_commission.cap'))
            );
            $rexShare = $msc * $this->asFloat($transferSettings, 'rex_take_rate', config('commissions.transfer_commission.rex_take_rate'));
            $aggregatorShare = $msc * $this->asFloat($transferSettings, 'aggregator_take_rate', config('commissions.transfer_commission.aggregator_take_rate'));
            $commissionPool = $aggregatorShare;
        }

        return [
            'transaction_type' => $transactionType,
            'transaction_amount' => $amount,
            'msc_amount' => $msc,
            'rex_share_amount' => $rexShare,
            'aggregator_share_amount' => $aggregatorShare,
            'commission_pool' => $commissionPool,
        ];
    }

    public function roleShares(?int $companyId = null): Collection
    {
        $roles = collect($this->rolePercents($companyId));
        $total = $roles->sum('percent') ?: 1;

        return $roles->map(fn ($role) => $role['percent'] / $total);
    }

    /**
     * BD-pool percent per role: config/commissions.php roles, overridden per
     * company by system_params commission_role_percent_{role} when set (> 0).
     * The commission_roles table (edited from the BRM dashboard) is not consulted.
     *
     * @return array<string, array{percent: int, source: string}>
     */
    protected function rolePercents(?int $companyId): array
    {
        $percents = [];

        foreach ((array) config('commissions.roles', []) as $rk => $role) {
            $paramVal = $companyId
                ? (int) SystemParam::config("commission_role_percent_{$rk}", $companyId)
                : 0;

            $percents[$rk] = $paramVal > 0
                ? ['percent' => $paramVal, 'source' => 'system_param']
                : ['percent' => (int) ($role['percent'] ?? 0), 'source' => 'config'];
        }

        return $percents;
    }

    /**
     * Resolve commission recipients by walking the merchant's upline
     * (borrower_parent_id) and keying each ancestor by its borrowers.role,
     * as assigned in the BRM dashboard: merchant → BRM → BDO → RM.
     * Roles outside the commission set (admin, merchant, …) are skipped.
     */

    /**
     * Resolve commission recipients by walking the merchant's upline
     * (borrower_parent_id) and keying each ancestor by its borrowers.role,
     * as assigned in the BRM dashboard: merchant → BRM → BDO → RM.
     * Roles outside the commission set (admin, merchant, …) are skipped.
     */
    protected function recipientsByRole(Borrower $merchant): Collection
    {
        $commissionRoles = ['brm', 'bdo', 'rm', 'aggregator'];
        $maxDepth = 5;

        $result = [];
        $visited = [$merchant->id => true];
        $nodeId = $merchant->borrower_parent_id;
        $depth = 0;

        while ($nodeId && $depth < $maxDepth) {
            $node = Borrower::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $merchant->company_id)
                ->find($nodeId);

            if (! $node) {
                Log::warning('CommissionService: upline ancestor not found in merchant company — chain stops here', [
                    'merchant_id' => $merchant->id,
                    'ancestor_id' => $nodeId,
                    'depth' => $depth,
                ]);
                break;
            }

            if (isset($visited[$node->id])) {
                Log::warning('CommissionService: cycle detected in borrower_parent_id chain', [
                    'merchant_id' => $merchant->id,
                    'cycle_at_id' => $node->id,
                    'depth' => $depth,
                ]);
                break;
            }

            $visited[$node->id] = true;
            $depth++;

            $role = strtolower(trim((string) $node->role));

            if (in_array($role, $commissionRoles, true)) {
                if (array_key_exists($role, $result)) {
                    Log::warning('CommissionService: duplicate role in upline chain — keeping nearest ancestor', [
                        'merchant_id' => $merchant->id,
                        'role_key' => $role,
                        'ancestor_id' => $node->id,
                        'depth' => $depth,
                    ]);
                } else {
                    $result[$role] = collect([$node->id]);
                }
            } elseif ($role === '' && $node->borrower_parent_id) {
                Log::warning('CommissionService: upline ancestor has no role — skipping', [
                    'merchant_id' => $merchant->id,
                    'ancestor_id' => $node->id,
                    'depth' => $depth,
                ]);
            }

            $nodeId = $node->borrower_parent_id;
        }

        if ($nodeId && $depth >= $maxDepth) {
            Log::warning('CommissionService: upline depth cap reached — chain may be truncated', [
                'merchant_id' => $merchant->id,
                'depth' => $depth,
                'next_ancestor_id' => $nodeId,
            ]);
        }

        return collect($result);
    }

    /**
     * Total fee actually deducted for a transaction. rexcore fee rows are
     * referenced FEE-{ref}-{fee_id} (outward), FEE-NIBSS-{ref}-{fee_id}
     * (inward) and FEE-CARD-{ref}-{fee_id} (card purchase).
     */
    protected function feeTotal(string $reference): float
    {
        return (float) SavingsTransaction::withoutGlobalScopes()
            ->where(function ($q) use ($reference) {
                foreach (['FEE-', 'FEE-NIBSS-', 'FEE-CARD-'] as $prefix) {
                    $q->orWhere('reference', 'like', $prefix.$reference.'-%');
                }
            })
            ->sum('transaction_amount');
    }

    protected function resolveSettingKey(string $transactionType): string
    {
        return match ($transactionType) {
            'card' => 'card_purchase',
            'inward' => 'inward_transfer',
            'outward' => 'outward_transfer',
            default => $transactionType,
        };
    }

    /**
     * The originating terminal for a transaction, if any. Single-ledger model:
     * POS credits are tagged directly on savings_transactions (terminal_id, or
     * serial_no / sub_account_number as fallbacks). Everything else returns null.
     */
    protected function resolveTerminalId(SavingsTransaction $transaction): ?int
    {
        if ($transaction->terminal_id) {
            return (int) $transaction->terminal_id;
        }

        if ($transaction->serial_no) {
            $id = Terminal::where('serial_no', $transaction->serial_no)->value('id');

            return $id ? (int) $id : null;
        }

        if ($transaction->sub_account_number) {
            $id = SavingsSubAccount::where('account_number', $transaction->sub_account_number)->value('terminal_id');

            return $id ? (int) $id : null;
        }

        return null;
    }

    protected function resolveTransactionType(SavingsTransaction $transaction): string
    {
        // Savings sub-account inbound credits arrive only via /ft/dc (NIP /
        // pay-with-transfer), never the card rail — classify them as inward so
        // the transfer commission rate applies, regardless of how the ledger
        // labelled transaction_type/channel for the mirrored parent row.
        if ((string) $transaction->category === 'savings_sub_account_inbound_credit') {
            return 'inward';
        }

        // POS card purchases are stored as transaction_type='credit' with
        // category='card' (PosService) or 'card_purchase' (ledger), and their
        // description is the processor response ("Approved or completed..."),
        // so check the category before falling back to inward.
        if (in_array(strtolower((string) $transaction->category), ['card', 'card_purchase', 'pos'], true)) {
            return 'card';
        }

        $raw = strtolower((string) $transaction->transaction_type);
        foreach (config('commissions.transaction_type_map') as $key => $values) {
            if (in_array($raw, $values, true)) {
                return $key;
            }
        }

        if (str_contains(strtolower((string) $transaction->transaction_description), 'card')) {
            return 'card';
        }

        return 'inward';
    }

    protected function settings(): array
    {
        $settings = CommissionSetting::query()
            ->where('is_active', true)
            ->get()
            ->pluck('value', 'key')
            ->toArray();

        return array_merge([
            'card_commission' => config('commissions.card_commission'),
            'transfer_commission' => config('commissions.transfer_commission'),
            'borrower_card_pricing_overrides' => config('commissions.borrower_card_pricing_overrides'),
        ], $settings);
    }

    protected function resolveCardPool(int $borrowerId, float $amount, array $cardSettings, array $settings): float
    {
        $overrides = $settings['borrower_card_pricing_overrides'] ?? [];
        $borrowerOverride = $overrides[$borrowerId] ?? $overrides[(string) $borrowerId] ?? [];

        $mode = strtolower((string) ($borrowerOverride['mode'] ?? $cardSettings['mode'] ?? 'percentage'));
        if ($mode === 'flat') {
            return $this->asFloat($borrowerOverride, 'flat_fee', $this->asFloat($cardSettings, 'flat_fee', config('commissions.card_commission.flat_fee')));
        }

        $rate = $this->asFloat($borrowerOverride, 'percentage_rate', $this->asFloat($cardSettings, 'percentage_rate', config('commissions.card_commission.percentage_rate')));
        $cap = $this->asFloat($borrowerOverride, 'percentage_cap', $this->asFloat($cardSettings, 'percentage_cap', config('commissions.card_commission.percentage_cap')));

        return min($amount * $rate, $cap);
    }

    protected function asFloat(array $data, string $key, float $fallback): float
    {
        return array_key_exists($key, $data) ? (float) $data[$key] : $fallback;
    }
}

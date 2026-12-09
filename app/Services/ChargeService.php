<?php

namespace App\Services;

use App\Models\AccountGlMapping;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChargeService
{
    public function applyCharge(array $context): array
    {
        $amount = (float) ($context['amount'] ?? 0);
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Charge amount must be greater than zero.');
        }

        $companyId = (int) ($context['company_id'] ?? 0);
        if ($companyId <= 0) {
            throw new \InvalidArgumentException('company_id is required.');
        }

        $chargeCode = strtolower(trim((string) ($context['charge_code'] ?? '')));
        if ($chargeCode === '') {
            throw new \InvalidArgumentException('charge_code is required.');
        }

        $triggerReference = trim((string) ($context['reference'] ?? ''));
        if ($triggerReference === '') {
            throw new \InvalidArgumentException('reference is required.');
        }

        try {
            return DB::transaction(function () use ($context, $amount, $companyId, $chargeCode, $triggerReference): array {
                $savings = $this->resolveSavings($context, $companyId);
                $definition = $this->resolveChargeDefinition($chargeCode);
                $secondLegCoaId = $this->resolveSecondLegCoaId($savings, $definition);

                $chargeReference = $this->buildChargeReference($chargeCode, $triggerReference);

                $existing = SavingsTransaction::query()
                    ->where('company_id', $companyId)
                    ->where('savings_id', $savings->id)
                    ->where('reference', $chargeReference)
                    ->where('transaction_type', 'debit')
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return [
                        'charge_transaction_id' => (int) $existing->id,
                        'reference' => (string) $existing->reference,
                        'amount' => (float) ($existing->transaction_amount ?? $amount),
                        'idempotent' => true,
                    ];
                }

                $txDate = (string) ($context['transaction_date'] ?? now()->toDateString());
                if (strlen($txDate) > 10) {
                    $txDate = substr($txDate, 0, 10);
                }
                $txTime = (string) ($context['transaction_time'] ?? now()->toTimeString());
                if (strlen($txTime) > 8) {
                    $txTime = substr($txTime, 0, 8);
                }

                $description = (string) ($context['description'] ?? ($definition['description'] ?? 'Transaction fee'));
                $narration = (string) ($context['narration'] ?? ($definition['narration'] ?? $description));

                $chargeMetadata = $context['metadata'] ?? [];
                if (!is_array($chargeMetadata)) {
                    $chargeMetadata = ['value' => $chargeMetadata];
                }

                $payload = [
                    'charge_code' => $chargeCode,
                    'trigger_reference' => $triggerReference,
                    'trigger_transaction_id' => !empty($context['trigger_transaction_id']) ? (int) $context['trigger_transaction_id'] : null,
                    'trigger_type' => $context['trigger_type'] ?? null,
                    'charge_metadata' => $chargeMetadata,
                ];

                app(SavingsLedgerService::class)->postBatch([
                    [
                        'company_id' => $companyId,
                        'branch_id' => $context['branch_id'] ?? $savings->branch_id,
                        'borrower_id' => $context['borrower_id'] ?? $savings->borrower_id,
                        'savings_id' => $savings->id,
                        'direction' => 'debit',
                        'amount' => $amount,
                        'second_leg_coa_id' => $secondLegCoaId,
                        'transaction_date' => $txDate,
                        'transaction_time' => $txTime,
                        'description' => $description,
                        'narration' => $narration,
                        'tx_description' => $description,
                        'reference' => $chargeReference,
                        'link_id' => $savings->id,
                        'link_type' => 'savings',
                        'status' => 'approved',
                        'status_id' => 'successful',
                        'apply_holds' => false,
                        'data' => $payload,
                    ],
                ], [
                    'batch_ref' => $chargeReference,
                    'now' => trim($txDate . ' ' . $txTime),
                ]);

                $posted = SavingsTransaction::query()
                    ->where('company_id', $companyId)
                    ->where('savings_id', $savings->id)
                    ->where('reference', $chargeReference)
                    ->where('transaction_type', 'debit')
                    ->lockForUpdate()
                    ->orderByDesc('id')
                    ->first();

                if (!$posted) {
                    throw new \RuntimeException('Charge transaction posting failed.');
                }

                return [
                    'charge_transaction_id' => (int) $posted->id,
                    'reference' => (string) $posted->reference,
                    'amount' => (float) $posted->transaction_amount,
                    'idempotent' => false,
                ];
            });
        } catch (\Throwable $e) {
            Log::warning('ChargeService applyCharge failed.', [
                'company_id' => $companyId,
                'charge_code' => $chargeCode,
                'trigger_reference' => $triggerReference,
                'savings_id' => $context['savings_id'] ?? null,
                'account_number' => $context['account_number'] ?? null,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function resolveSavings(array $context, int $companyId): Savings
    {
        $query = Savings::query()->where('company_id', $companyId);

        if (!empty($context['savings_id'])) {
            $query->where('id', (int) $context['savings_id']);
        } elseif (!empty($context['account_number'])) {
            $query->where('account_number', (string) $context['account_number']);
        } else {
            throw new \InvalidArgumentException('Either savings_id or account_number is required.');
        }

        $savings = $query->lockForUpdate()->first();
        if (!$savings) {
            throw new \RuntimeException('Savings account not found for charge.');
        }

        return $savings;
    }

    private function resolveChargeDefinition(string $chargeCode): array
    {
        $definitions = (array) config('charges.definitions', []);
        $definition = (array) ($definitions[$chargeCode] ?? []);
        if (empty($definition)) {
            $definition = [
                'description' => ucwords(str_replace('_', ' ', $chargeCode)),
                'narration' => ucwords(str_replace('_', ' ', $chargeCode)),
                'gl_target' => (string) config('charges.default_gl_target', 'fees_gl'),
            ];
        }

        return $definition;
    }

    private function resolveSecondLegCoaId(Savings $savings, array $definition): int
    {
        $glTarget = (string) ($definition['gl_target'] ?? config('charges.default_gl_target', 'fees_gl'));
        $fallbackTarget = (string) ($definition['fallback_gl_target'] ?? config('charges.fallback_gl_target', 'bank_gl'));

        $mapping = AccountGlMapping::query()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();

        $coaId = $mapping ? (int) ($mapping->{$glTarget} ?? 0) : 0;
        if ($coaId <= 0 && $fallbackTarget !== '') {
            $coaId = $mapping ? (int) ($mapping->{$fallbackTarget} ?? 0) : 0;
        }

        if ($coaId <= 0) {
            Log::warning('ChargeService missing GL mapping for charge.', [
                'savings_id' => $savings->id,
                'savings_product_id' => $savings->savings_product_id,
                'gl_target' => $glTarget,
                'fallback_gl_target' => $fallbackTarget,
            ]);
            throw new \RuntimeException('Charge GL mapping is missing.');
        }

        return $coaId;
    }

    private function buildChargeReference(string $chargeCode, string $triggerReference): string
    {
        $base = 'CHG-' . strtoupper($chargeCode) . '-' . preg_replace('/\s+/', '', $triggerReference);
        if (strlen($base) <= 80) {
            return $base;
        }

        return substr($base, 0, 64) . '-' . substr(sha1($base), 0, 12);
    }
}

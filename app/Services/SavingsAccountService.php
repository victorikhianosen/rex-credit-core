<?php

namespace App\Services;

use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Services\AccountNumberMinterService;
use App\Services\VirtualAccounts\VirtualAccountService;

class SavingsAccountService
{
    private VirtualAccountService $virtualAccountService;

    public function __construct(VirtualAccountService $virtualAccountService)
    {
        $this->virtualAccountService = $virtualAccountService;
    }

    public function createSavingsAccount(array $data, bool $createVirtual = true, ?string $sequenceSlug = null): array
    {
        $validation = $this->validatePayload($data);
        if (!$validation['ok']) {
            return $validation;
        }

        $accountType = $data['account_type'] ?? 'individual';
        $accountName = $data['account_name'] ?? trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        $companyId = (int) ($data['company_id'] ?? 9);
        $branchId = (int) ($data['branch_id'] ?? 1);
        $borrowerId = (int) $data['borrower_id'];
        $businessId = $accountType === 'business' ? ($data['business_id'] ?? null) : null;

        // Reflect the resolved defaults back into $data so downstream consumers (e.g.
        // VirtualAccountService::createAccount()) see valid values even when the caller
        // passed an explicit null/missing company_id or branch_id.
        $data['company_id'] = $companyId;
        $data['branch_id'] = $branchId;
        $data['borrower_id'] = $borrowerId;

        if (!empty($data['account_number'])) {
            $exists = Savings::where('account_number', $data['account_number'])->first();
            if ($exists) {
                return [
                    'ok' => false,
                    'status' => 409,
                    'message' => 'Account number already exists.',
                ];
            }
        }

        if ($accountType === 'business') {
            if (empty($businessId)) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'business_id is required for business accounts.',
                ];
            }
            $existing = Savings::where('business_id', $businessId)
                ->where('account_name', $accountName)
                ->first();
            if ($existing) {
                return [
                    'ok' => true,
                    'status' => 409,
                    'message' => 'Business savings account already exists.',
                    'data' => $this->mapSavingsResponse($existing, false),
                ];
            }
        } else {
            $existing = Savings::where('borrower_id', $borrowerId)
                ->where('currency', 'NGN')
                ->where('account_type', 'individual')
                ->first();
                \Log::warning('Checking for existing individual savings account', ['borrower_id' => $borrowerId, 'existing_account' => $existing ? $existing->account_number : null]);
            if ($existing && !empty($existing->account_number)) {
                return [
                    'ok' => false,
                    'status' => 409,
                    'message' => 'Individual savings account already exists for this borrower.',
                    'data' => $this->mapSavingsResponse($existing, false),
                ];
            }
        }

        \Log::info('Creating savings account with data', ['data' => $data, 'companyId' => $companyId, 'accountType' => $accountType]);

        $savingsProductId = $data['savings_product_id'] ?? $this->resolveSavingsProductId($companyId, $accountType);
        if (!$savingsProductId) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Savings product not configured for this account type.',
            ];
        }
        $savingsProduct = SavingsProduct::find($savingsProductId);
        if (!$savingsProduct) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Savings product not found.',
            ];
        }

        $virtual = null;
        if ($createVirtual && empty($data['account_number'])) {
            if ($sequenceSlug !== null) {
                // Mint locally — no external API call
                $data['account_number'] = app(AccountNumberMinterService::class)
                    ->mint($sequenceSlug, $companyId ?: null);
            } else {
                if ($accountType === 'business') {
                    [$data['first_name'], $data['last_name']] = $this->splitBusinessName($accountName);
                    $data['account_name'] = $accountName;
                }
                $virtual = $this->virtualAccountService->createAccount($data);
                \Log::warning('Virtual account creation response', ['response' => $virtual]);
                if (isset($virtual['error'])) {
                    return [
                        'ok' => false,
                        'status' => 422,
                        'message' => $virtual['error'],
                        'details' => $virtual['details'] ?? null,
                    ];
                }
            }
        }

        $accountNumber = $data['account_number'] ?? ($virtual['account_number'] ?? null);
        if (empty($accountNumber)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Account number could not be generated.',
            ];
        }

        $savingsAttrs = [
            'business_id' => $businessId,
            'savings_product_id' => $savingsProductId,
            'account_name' => $accountName,
            'account_number' => $accountNumber,
            'nuban' => $accountNumber,
            'old_account_number' => $data['old_account_number'] ?? null,
            'bank_name' => $virtual['bank_name'] ?? ($data['bank_name'] ?? null),
            'sort_code' => $virtual['bank_code'] ?? ($data['bank_code'] ?? null),
            'savings_description' => $virtual['account_reference'] ?? ($data['savings_description'] ?? null),
            'account_type' => $accountType,
            'currency' => 'NGN',
            'account_tier' => '1',
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'status' => $virtual['status'] ?? 'active',
            'minimum_balance_for_interest' => $savingsProduct->minimum_balance_for_interest_rate,
            'interest_rate_per_annum' => $savingsProduct->interest_rate_per_annum,
            'minimum_balance_for_withdrawal' => $savingsProduct->minimum_balance_for_withdrawal,
            'interest_posting_frequency' => $savingsProduct->interest_posting_frequency,
        ];

        // I removed this line because I don't know why its updating the existing. because its affecting business account, it now overwrites the individual account number with the business account number we are trying to create. so I commented it out to prevent that from happening. we can revisit this logic later if we want to allow updating existing accounts with new virtual account details, but for now we just want to create new accounts without affecting existing ones.

        // $existing = Savings::where('borrower_id', $borrowerId)->where('currency', 'NGN')->first();
        // if ($existing) {
            // $existing->update($savingsAttrs);
            // $savings = $existing;
        // } else {
            $savings = Savings::create(array_merge($savingsAttrs, [
                'borrower_id' => $borrowerId,
                'available_balance' => 0,
                'ledger_balance' => 0,
            ]));
        // }

        \Log::info('Savings account created/updated', ['savings_id' => $savings->id, 'account_number' => $savings->account_number]);
        return [
            'ok' => true,
            'status' => 201,
            'message' => 'Savings account created successfully.',
            'data' => $this->mapSavingsResponse($savings, true),
        ];
    }

    private function validatePayload(array $data): array
    {
        $missing = [];
        foreach (['borrower_id', 'company_id'] as $field) {
            if (empty($data[$field])) {
                $missing[] = $field;
            }
        }

        $accountType = $data['account_type'] ?? 'individual';
        if (!in_array($accountType, ['individual', 'business'], true)) {
            $missing[] = 'account_type';
        }

        if ($accountType === 'business' && empty($data['business_id'])) {
            $missing[] = 'business_id';
        }

        if (empty($data['account_name']) && (empty($data['first_name']) || empty($data['last_name']))) {
            $missing[] = 'account_name or first_name/last_name';
        }

        if (!empty($missing)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Missing required fields: ' . implode(', ', $missing),
            ];
        }

        return ['ok' => true];
    }

    private function resolveSavingsProductId(int $companyId, string $accountType): ?int
    {
        if ($accountType === 'business') {
            $product = SavingsProduct::where('company_id', $companyId)
                ->where('product_name', 'business')
                ->first();
            if ($product) {
                return $product->id;
            }
        }

        $product = SavingsProduct::where('company_id', $companyId)->first();
        return $product?->id;
    }

    /**
     * Split a business name into first_name / last_name for external VA providers
     * that require both fields rather than a single account_name string.
     *
     * @return array{0: string, 1: string}
     */
    private function splitBusinessName(string $businessName): array
    {
        $words = preg_split('/\s+/', trim($businessName), -1, PREG_SPLIT_NO_EMPTY);
        $count = count($words);

        if ($count === 0) {
            return ['Business', '.'];
        }

        if ($count === 1) {
            // Single-word name — lastName cannot be blank; use a dot placeholder
            return [$words[0], '.'];
        }

        if ($count === 2) {
            return [$words[0], $words[1]];
        }

        if ($count === 3) {
            return [$words[0] . ' ' . $words[1], $words[2]];
        }

        // 4+ words: keep firstName short, pack the rest into lastName
        return [$words[0], implode(' ', array_slice($words, 1))];
    }

    private function mapSavingsResponse(Savings $savings, bool $created): array
    {
        return [
            'account_name' => $savings->account_name,
            'account_number' => $savings->account_number,
            'bank_name' => $savings->bank_name ?? null,
            'bank_code' => $savings->sort_code ?? null,
            'account_reference' => $savings->savings_description ?? null,
            'status' => $savings->status ?? 'Active',
            'id' => $savings->id,
            'created' => $created,
        ];
    }
}

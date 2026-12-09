<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\AccountGlMapping;
use App\Models\Borrower;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Models\SavingsTransaction;
use App\Models\WebhookLog;
use App\Scopes\CompanyScope;
use App\Services\SavingsLedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class MifosMirrorWebhookController extends Controller
{
    public function accountCreated(Request $request)
    {
        return $this->runWebhook($request, 'savings.account.created', function (array $payload): array {
            return $this->handleAccountCreated($payload);
        });
    }

    public function transaction(Request $request)
    {
        return $this->runWebhook($request, 'savings.transaction.posted', function (array $payload): array {
            return $this->handleTransaction($payload);
        });
    }

    public function accountUpdated(Request $request)
    {
        return $this->runWebhook($request, 'savings.account.updated', function (array $payload): array {
            return $this->handleAccountUpdated($payload);
        });
    }

    private function runWebhook(Request $request, string $defaultEventType, callable $handler)
    {
        $authResponse = $this->authorizeWebhook($request);
        if ($authResponse) {
            return $authResponse;
        }

        $payload = $request->all();
        $eventType = $this->stringValue($payload, ['eventType', 'event_type']) ?: $defaultEventType;
        $eventId = $this->stringValue($payload, ['eventId', 'event_id']);

        try {
            [$body, $status] = $handler($payload);
            $this->recordWebhookLog($request, $eventType, $eventId, $payload, $status, $body);

            return response()->json($body, $status);
        } catch (HttpExceptionInterface $e) {
            $body = [
                'ok' => false,
                'message' => $e->getMessage() ?: 'Webhook rejected',
            ];
            $this->recordWebhookLog($request, $eventType, $eventId, $payload, $e->getStatusCode(), $body);

            return response()->json($body, $e->getStatusCode());
        } catch (Throwable $e) {
            Log::error('MIFOS mirror webhook failed.', [
                'event_type' => $eventType,
                'event_id' => $eventId,
                'error' => $e->getMessage(),
            ]);

            $body = [
                'ok' => false,
                'message' => 'Webhook processing failed',
            ];
            $this->recordWebhookLog($request, $eventType, $eventId, $payload, 500, $body);

            return response()->json($body, 500);
        }
    }

    private function authorizeWebhook(Request $request)
    {
        $configuredSecret = (string) config('mifos.webhook_secret');
        if ($configuredSecret === '') {
            Log::error('MIFOS webhook secret is not configured.');

            return response()->json([
                'ok' => false,
                'message' => 'MIFOS webhook secret is not configured',
            ], 500);
        }

        $providedSecret = (string) $request->header('X-Mifos-Webhook-Secret', '');
        if ($providedSecret === '' || !hash_equals($configuredSecret, $providedSecret)) {
            Log::warning('MIFOS webhook rejected due to invalid secret.', [
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        return null;
    }

    private function handleAccountCreated(array $payload): array
    {
        $accountNumber = $this->requiredString($payload, [
            'savingsAccount.accountNumber',
            'savings_account.account_number',
            'accountNumber',
            'account_number',
        ], 'savingsAccount.accountNumber is required');

        $this->requiredString($payload, [
            'client.mifosClientId',
            'client.mifos_client_id',
            'client.id',
        ], 'client.mifosClientId is required');

        $companyId = $this->resolveCompanyIdFromPayload($payload);
        $branchId = $this->resolveBranchIdFromPayload($payload);

        return DB::transaction(function () use ($payload, $accountNumber, $companyId, $branchId): array {
            $borrower = $this->findOrCreateBorrower($payload, $companyId, $branchId);
            $existingSavings = $this->findSavingsFromPayload($payload, true);

            if ($existingSavings) {
                if (
                    !empty($existingSavings->borrower_id) &&
                    (int) $existingSavings->borrower_id !== (int) $borrower->id
                ) {
                    throw new HttpException(409, 'Savings account already exists for a different borrower');
                }

                $this->syncSavingsIdentifiers($existingSavings, $payload, (int) $borrower->id);

                return [[
                    'ok' => true,
                    'borrower_id' => (int) $borrower->id,
                    'savings_id' => (int) $existingSavings->id,
                    'status' => 'already_exists',
                ], 200];
            }

            $product = $this->resolveSavingsProduct($payload, $companyId);
            $openedAt = $this->parseDateTime($this->stringValue($payload, [
                'savingsAccount.openedOn',
                'savingsAccount.opened_at',
                'savings_account.opened_on',
                'occurredAt',
                'occurred_at',
            ])) ?: now();

            $savingsData = [
                'borrower_id' => $borrower->id,
                'savings_product_id' => $product->id,
                'account_number' => $accountNumber,
                'account_name' => $this->stringValue($payload, [
                    'savingsAccount.accountName',
                    'savings_account.account_name',
                ]) ?: $borrower->name,
                'available_balance' => $this->numericValue($payload, [
                    'savingsAccount.availableBalance',
                    'savings_account.available_balance',
                ]) ?? 0,
                'ledger_balance' => $this->numericValue($payload, [
                    'savingsAccount.ledgerBalance',
                    'savings_account.ledger_balance',
                ]) ?? 0,
                'minimum_balance_for_interest' => $product->minimum_balance_for_interest_rate ?? 0,
                'interest_rate_per_annum' => $product->interest_rate_per_annum ?? 0,
                'minimum_balance_for_withdrawal' => $product->minimum_balance_for_withdrawal ?? 0,
                'interest_posting_frequency' => $product->interest_posting_frequency ?? 'monthly',
                'status' => $this->stringValue($payload, [
                    'savingsAccount.status',
                    'savings_account.status',
                ]) ?: 'active',
                'description' => 'MIFOS mirror savings account',
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'currency' => $this->stringValue($payload, [
                    'savingsAccount.currency',
                    'savings_account.currency',
                ]),
                'customer_id' => $this->stringValue($payload, [
                    'client.mifosClientId',
                    'client.mifos_client_id',
                ]),
                'mifos_savings_account_id' => $this->stringValue($payload, [
                    'savingsAccount.mifosSavingsAccountId',
                    'savingsAccount.mifos_savings_account_id',
                    'savings_account.mifos_savings_account_id',
                ]),
                'mifos_last_synced_at' => $openedAt->toDateTimeString(),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('savings', 'overdraft_balance')) {
                $savingsData['overdraft_balance'] = 0;
            }
            if (Schema::hasColumn('savings', 'overdraft_fees')) {
                $savingsData['overdraft_fees'] = 0;
            }

            $savings = Savings::withoutGlobalScope(CompanyScope::class)
                ->create($this->filterColumns('savings', $savingsData));

            return [[
                'ok' => true,
                'borrower_id' => (int) $borrower->id,
                'savings_id' => (int) $savings->id,
                'status' => 'created',
            ], 201];
        });
    }

    private function handleTransaction(array $payload): array
    {
        $transactionRef = $this->requiredString($payload, [
            'transaction.transactionRef',
            'transaction.transaction_ref',
            'transaction.reference',
            'transactionRef',
            'reference',
        ], 'transaction.transactionRef is required');

        $direction = $this->normalizeDirection($this->requiredString($payload, [
            'transaction.transactionType',
            'transaction.transaction_type',
            'transaction.type',
            'transactionType',
            'type',
        ], 'transaction.transactionType is required'));

        $amount = $this->numericValue($payload, [
            'transaction.amount',
            'amount',
        ]);
        if (!$amount || $amount <= 0) {
            throw new HttpException(422, 'transaction.amount must be greater than zero');
        }

        return DB::transaction(function () use ($payload, $transactionRef, $direction, $amount): array {
            $existing = SavingsTransaction::withoutGlobalScope(CompanyScope::class)
                ->where('reference', $transactionRef)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [[
                    'ok' => true,
                    'transaction_id' => (int) $existing->id,
                    'transaction_ref' => $transactionRef,
                    'status' => 'already_processed',
                ], 200];
            }

            $savings = $this->findSavingsFromPayload($payload, true, true);
            if (!$savings) {
                throw new HttpException(404, 'Savings account not found for MIFOS transaction');
            }

            $existingAfterLock = SavingsTransaction::withoutGlobalScope(CompanyScope::class)
                ->where('reference', $transactionRef)
                ->first();

            if ($existingAfterLock) {
                return [[
                    'ok' => true,
                    'transaction_id' => (int) $existingAfterLock->id,
                    'transaction_ref' => $transactionRef,
                    'status' => 'already_processed',
                ], 200];
            }

            $companyId = (int) ($savings->company_id ?: $this->resolveCompanyIdFromPayload($payload));
            $branchId = (int) ($savings->branch_id ?: $this->resolveBranchIdFromPayload($payload));
            $glMapping = $this->resolveSavingsGlMapping($savings, $companyId);

            if (empty($glMapping->bank_gl)) {
                throw new HttpException(422, 'Savings product bank_gl is not configured');
            }

            $effectiveAt = $this->parseDateTime($this->stringValue($payload, [
                'transaction.effectiveAt',
                'transaction.effective_at',
                'transaction.valueDate',
                'transaction.value_date',
                'occurredAt',
                'occurred_at',
            ])) ?: now();

            $transactionDate = $this->stringValue($payload, [
                'transaction.transactionDate',
                'transaction.transaction_date',
                'transaction.date',
            ]) ?: $effectiveAt->toDateString();

            $transactionTime = $this->stringValue($payload, [
                'transaction.transactionTime',
                'transaction.transaction_time',
                'transaction.time',
            ]) ?: $effectiveAt->toTimeString();

            $narration = $this->stringValue($payload, [
                'transaction.narration',
                'transaction.description',
                'narration',
            ]) ?: 'MIFOS savings transaction';

            $event = [
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'borrower_id' => $savings->borrower_id,
                'savings_id' => $savings->id,
                'direction' => $direction,
                'amount' => $amount,
                'second_leg_coa_id' => (int) $glMapping->bank_gl,
                'transaction_date' => substr($transactionDate, 0, 10),
                'transaction_time' => $transactionTime,
                'effective_at' => $effectiveAt->toDateTimeString(),
                'posted_at' => $effectiveAt->toDateTimeString(),
                'description' => '[MIFOS] ' . $narration,
                'narration' => $narration,
                'reference' => $transactionRef,
                'link_id' => $savings->id,
                'link_type' => 'savings',
                'status' => 'approved',
                'status_id' => 'successful',
                'source' => 'mifos_mirror',
                'data' => [
                    'source' => 'mifos_mirror',
                    'mifos_event_id' => $this->stringValue($payload, ['eventId', 'event_id']),
                    'mifos_transaction_id' => $this->stringValue($payload, [
                        'transaction.mifosTransactionId',
                        'transaction.mifos_transaction_id',
                    ]),
                    'mifos_savings_account_id' => $this->stringValue($payload, [
                        'transaction.mifosSavingsAccountId',
                        'transaction.mifos_savings_account_id',
                    ]),
                    'mifos_running_balance' => $this->numericValue($payload, [
                        'transaction.runningBalance',
                        'transaction.running_balance',
                    ]),
                    'channel' => $this->stringValue($payload, [
                        'transaction.channel',
                        'channel',
                    ]),
                    'raw_payload' => $payload,
                ],
            ];

            app(SavingsLedgerService::class)->postBatch([$event], [
                'batch_ref' => $transactionRef,
                'now' => $effectiveAt->toDateTimeString(),
            ]);

            $transaction = SavingsTransaction::withoutGlobalScope(CompanyScope::class)
                ->where('reference', $transactionRef)
                ->where('savings_id', $savings->id)
                ->orderByDesc('id')
                ->first();

            if (!$transaction) {
                throw new HttpException(500, 'Transaction posting failed');
            }

            return [[
                'ok' => true,
                'transaction_id' => (int) $transaction->id,
                'transaction_ref' => $transactionRef,
                'status' => 'posted',
            ], 201];
        });
    }

    private function handleAccountUpdated(array $payload): array
    {
        return DB::transaction(function () use ($payload): array {
            $savings = $this->findSavingsFromPayload($payload, true);
            $borrower = $this->findBorrowerFromPayload($payload);

            if (!$borrower && $savings && $savings->borrower_id) {
                $borrower = Borrower::withoutGlobalScope(CompanyScope::class)->find($savings->borrower_id);
            }

            if (!$borrower && !$savings) {
                throw new HttpException(404, 'Borrower or savings account not found for MIFOS update');
            }

            $incomingSyncedAt = $this->parseDateTime($this->stringValue($payload, [
                'savingsAccount.updatedAt',
                'savingsAccount.updated_at',
                'client.updatedAt',
                'client.updated_at',
                'occurredAt',
                'occurred_at',
            ])) ?: now();

            $borrowerUpdated = false;
            $savingsUpdated = false;

            if ($borrower) {
                $borrowerUpdated = $this->updateBorrowerFromPayload($borrower, $payload, $incomingSyncedAt, true);
            }

            if ($savings) {
                $update = [
                    'account_name' => $this->stringValue($payload, [
                        'savingsAccount.accountName',
                        'savings_account.account_name',
                    ]),
                    'status' => $this->stringValue($payload, [
                        'savingsAccount.status',
                        'savings_account.status',
                    ]),
                    'currency' => $this->stringValue($payload, [
                        'savingsAccount.currency',
                        'savings_account.currency',
                    ]),
                    'mifos_savings_account_id' => $this->stringValue($payload, [
                        'savingsAccount.mifosSavingsAccountId',
                        'savingsAccount.mifos_savings_account_id',
                        'savings_account.mifos_savings_account_id',
                    ]),
                    'mifos_last_synced_at' => $incomingSyncedAt->toDateTimeString(),
                    'updated_at' => now(),
                ];

                $update = $this->filterColumns('savings', array_filter($update, function ($value) {
                    return $value !== null && $value !== '';
                }));

                if (!empty($update)) {
                    $savings->fill($update);
                    $savingsUpdated = $savings->isDirty();
                    if ($savingsUpdated) {
                        $savings->save();
                    }
                }
            }

            return [[
                'ok' => true,
                'borrower_id' => $borrower ? (int) $borrower->id : null,
                'savings_id' => $savings ? (int) $savings->id : null,
                'status' => ($borrowerUpdated || $savingsUpdated) ? 'updated' : 'already_current',
            ], 200];
        });
    }

    private function findOrCreateBorrower(array $payload, int $companyId, int $branchId): Borrower
    {
        $borrower = $this->findBorrowerFromPayload($payload);
        $syncedAt = $this->parseDateTime($this->stringValue($payload, [
            'client.updatedAt',
            'client.updated_at',
            'occurredAt',
            'occurred_at',
        ])) ?: now();

        if ($borrower) {
            $this->updateBorrowerFromPayload($borrower, $payload, $syncedAt);

            return $borrower->fresh();
        }

        $firstName = $this->stringValue($payload, ['client.firstName', 'client.first_name']);
        $lastName = $this->stringValue($payload, ['client.lastName', 'client.last_name']);
        $businessName = $this->stringValue($payload, ['client.businessName', 'client.business_name']);

        if (!$firstName && !$businessName) {
            throw new HttpException(422, 'client.firstName or client.businessName is required');
        }

        $mifosClientId = $this->stringValue($payload, [
            'client.mifosClientId',
            'client.mifos_client_id',
            'client.id',
        ]);
        $externalId = $this->stringValue($payload, [
            'client.externalId',
            'client.external_id',
        ]);
        $uniqueNumber = $externalId ?: ($mifosClientId ? 'MIFOS-' . $mifosClientId : null);

        if (!$uniqueNumber) {
            $uniqueNumber = (string) generateBorrowerNumber();
        }

        $borrowerData = [
            'first_name' => $firstName ?: $businessName,
            'middle_name' => $this->stringValue($payload, ['client.middleName', 'client.middle_name']),
            'last_name' => $lastName ?: '-',
            'business_name' => $businessName,
            'unique_number' => $uniqueNumber,
            'mifos_client_id' => $mifosClientId,
            'mifos_last_synced_at' => $syncedAt->toDateTimeString(),
            'gender' => $this->stringValue($payload, ['client.gender']),
            'title' => $this->stringValue($payload, ['client.title']),
            'phone' => $this->stringValue($payload, ['client.phone', 'client.mobileNo', 'client.mobile_no']),
            'email' => $this->stringValue($payload, ['client.email']),
            'dob' => $this->stringValue($payload, ['client.dateOfBirth', 'client.date_of_birth', 'client.dob']),
            'address' => $this->stringValue($payload, ['client.address']),
            'city' => $this->stringValue($payload, ['client.city']),
            'state' => $this->stringValue($payload, ['client.state']),
            'zipcode' => $this->stringValue($payload, ['client.zipcode', 'client.postalCode']),
            'working_status' => 'unknown',
            'credit_score' => null,
            'photo' => null,
            'description' => 'MIFOS mirror customer',
            'loan_officer_id' => null,
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'bvn' => $this->stringValue($payload, ['client.bvn']),
            'nin' => $this->stringValue($payload, ['client.nin']),
            'customer_status' => $this->stringValue($payload, ['client.status']) ?: 'active',
            'status' => $this->stringValue($payload, ['client.status']) ?: 'active',
            'customer_type' => $this->stringValue($payload, ['client.customerType', 'client.customer_type']),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        return Borrower::withoutGlobalScope(CompanyScope::class)
            ->create($this->filterColumns('borrowers', $borrowerData));
    }

    private function findBorrowerFromPayload(array $payload): ?Borrower
    {
        $query = Borrower::withoutGlobalScope(CompanyScope::class);

        $mifosClientId = $this->stringValue($payload, [
            'client.mifosClientId',
            'client.mifos_client_id',
            'client.id',
        ]);
        if ($mifosClientId && Schema::hasColumn('borrowers', 'mifos_client_id')) {
            $borrower = (clone $query)->where('mifos_client_id', $mifosClientId)->first();
            if ($borrower) {
                return $borrower;
            }
        }

        $externalId = $this->stringValue($payload, ['client.externalId', 'client.external_id']);
        if ($externalId) {
            $borrower = (clone $query)->where('unique_number', $externalId)->first();
            if ($borrower) {
                return $borrower;
            }
        }

        foreach ([
            ['client.bvn', 'bvn'],
            ['client.nin', 'nin'],
            ['client.phone', 'phone'],
            ['client.mobileNo', 'phone'],
            ['client.email', 'email'],
        ] as [$payloadKey, $column]) {
            if (!Schema::hasColumn('borrowers', $column)) {
                continue;
            }

            $value = $this->stringValue($payload, [$payloadKey]);
            if (!$value) {
                continue;
            }

            $borrower = (clone $query)->where($column, $value)->first();
            if ($borrower) {
                return $borrower;
            }
        }

        return null;
    }

    private function updateBorrowerFromPayload(
        Borrower $borrower,
        array $payload,
        Carbon $syncedAt,
        bool $overwrite = false
    ): bool {
        if (
            Schema::hasColumn('borrowers', 'mifos_last_synced_at') &&
            $overwrite &&
            $borrower->mifos_last_synced_at &&
            Carbon::parse($borrower->mifos_last_synced_at)->greaterThanOrEqualTo($syncedAt)
        ) {
            return false;
        }

        $updates = [
            'first_name' => $this->stringValue($payload, ['client.firstName', 'client.first_name']),
            'middle_name' => $this->stringValue($payload, ['client.middleName', 'client.middle_name']),
            'last_name' => $this->stringValue($payload, ['client.lastName', 'client.last_name']),
            'business_name' => $this->stringValue($payload, ['client.businessName', 'client.business_name']),
            'mifos_client_id' => $this->stringValue($payload, [
                'client.mifosClientId',
                'client.mifos_client_id',
                'client.id',
            ]),
            'mifos_last_synced_at' => $syncedAt->toDateTimeString(),
            'phone' => $this->stringValue($payload, ['client.phone', 'client.mobileNo', 'client.mobile_no']),
            'email' => $this->stringValue($payload, ['client.email']),
            'dob' => $this->stringValue($payload, ['client.dateOfBirth', 'client.date_of_birth', 'client.dob']),
            'gender' => $this->stringValue($payload, ['client.gender']),
            'title' => $this->stringValue($payload, ['client.title']),
            'address' => $this->stringValue($payload, ['client.address']),
            'city' => $this->stringValue($payload, ['client.city']),
            'state' => $this->stringValue($payload, ['client.state']),
            'zipcode' => $this->stringValue($payload, ['client.zipcode', 'client.postalCode']),
            'bvn' => $this->stringValue($payload, ['client.bvn']),
            'nin' => $this->stringValue($payload, ['client.nin']),
            'customer_status' => $this->stringValue($payload, ['client.status']),
            'status' => $this->stringValue($payload, ['client.status']),
            'customer_type' => $this->stringValue($payload, ['client.customerType', 'client.customer_type']),
            'updated_at' => now(),
        ];

        $updates = array_filter($updates, function ($value, string $column) use ($borrower, $overwrite) {
            if ($value === null || $value === '') {
                return false;
            }

            return $overwrite || empty($borrower->{$column});
        }, ARRAY_FILTER_USE_BOTH);

        $updates = $this->filterColumns('borrowers', $updates);
        if (empty($updates)) {
            return false;
        }

        $borrower->fill($updates);
        $changed = $borrower->isDirty();
        if ($changed) {
            $borrower->save();
        }

        return $changed;
    }

    private function findSavingsFromPayload(array $payload, bool $allowMissing = false, bool $lock = false): ?Savings
    {
        $query = Savings::withoutGlobalScope(CompanyScope::class);

        if ($lock) {
            $query->lockForUpdate();
        }

        $mifosSavingsAccountId = $this->stringValue($payload, [
            'savingsAccount.mifosSavingsAccountId',
            'savingsAccount.mifos_savings_account_id',
            'savings_account.mifos_savings_account_id',
            'transaction.mifosSavingsAccountId',
            'transaction.mifos_savings_account_id',
        ]);
        if ($mifosSavingsAccountId && Schema::hasColumn('savings', 'mifos_savings_account_id')) {
            $savings = (clone $query)->where('mifos_savings_account_id', $mifosSavingsAccountId)->first();
            if ($savings) {
                return $savings;
            }
        }

        $accountNumber = $this->stringValue($payload, [
            'savingsAccount.accountNumber',
            'savings_account.account_number',
            'transaction.accountNumber',
            'transaction.account_number',
            'accountNumber',
            'account_number',
        ]);
        if ($accountNumber) {
            $savings = (clone $query)->where('account_number', $accountNumber)->first();
            if ($savings) {
                return $savings;
            }
        }

        if ($allowMissing) {
            return null;
        }

        throw new HttpException(404, 'Savings account not found');
    }

    private function syncSavingsIdentifiers(Savings $savings, array $payload, ?int $borrowerId = null): void
    {
        $updates = [
            'borrower_id' => empty($savings->borrower_id) ? $borrowerId : null,
            'mifos_savings_account_id' => $this->stringValue($payload, [
                'savingsAccount.mifosSavingsAccountId',
                'savingsAccount.mifos_savings_account_id',
                'savings_account.mifos_savings_account_id',
            ]),
            'customer_id' => $this->stringValue($payload, [
                'client.mifosClientId',
                'client.mifos_client_id',
            ]),
            'mifos_last_synced_at' => now()->toDateTimeString(),
        ];

        $updates = $this->filterColumns('savings', array_filter($updates));
        if (empty($updates)) {
            return;
        }

        $savings->fill($updates);
        if ($savings->isDirty()) {
            $savings->save();
        }
    }

    private function resolveSavingsProduct(array $payload, int $companyId): SavingsProduct
    {
        $mifosProductId = $this->requiredString($payload, [
            'savingsAccount.productId',
            'savingsAccount.product_id',
            'savings_account.product_id',
        ], 'savingsAccount.productId is required');

        $localProductId = $this->mappedSavingsProductId($mifosProductId);
        $product = null;

        if ($localProductId) {
            $product = SavingsProduct::withoutGlobalScope(CompanyScope::class)->find($localProductId);
        }

        if (!$product && ctype_digit((string) $mifosProductId)) {
            $product = SavingsProduct::withoutGlobalScope(CompanyScope::class)->find((int) $mifosProductId);
        }

        $fallbackProductId = (int) config('mifos.default_savings_product_id');
        if (!$product && $fallbackProductId > 0) {
            $product = SavingsProduct::withoutGlobalScope(CompanyScope::class)->find($fallbackProductId);
        }

        if (!$product) {
            $product = SavingsProduct::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId)
                ->orderBy('id')
                ->first();
        }

        if (!$product) {
            throw new HttpException(422, 'Unable to resolve local savings product for MIFOS product');
        }

        return $product;
    }

    private function mappedSavingsProductId(string $mifosProductId): ?int
    {
        $rawMap = config('mifos.savings_product_map');
        if (!$rawMap) {
            return null;
        }

        $map = [];
        if (is_array($rawMap)) {
            $map = $rawMap;
        } elseif (is_string($rawMap)) {
            $decoded = json_decode($rawMap, true);
            if (is_array($decoded)) {
                $map = $decoded;
            } else {
                foreach (explode(',', $rawMap) as $pair) {
                    $parts = array_map('trim', explode(':', $pair, 2));
                    if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                        $map[$parts[0]] = $parts[1];
                    }
                }
            }
        }

        $localId = $map[$mifosProductId] ?? null;

        return $localId ? (int) $localId : null;
    }

    private function resolveSavingsGlMapping(Savings $savings, int $companyId): AccountGlMapping
    {
        $query = AccountGlMapping::withoutGlobalScope(CompanyScope::class)
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id);

        if (Schema::hasColumn('account_gl_mappings', 'company_id')) {
            $query->where(function ($inner) use ($companyId) {
                $inner->where('company_id', $companyId)->orWhereNull('company_id');
            })->orderByRaw('company_id = ? DESC', [$companyId]);
        }

        $mapping = $query->first();
        if (!$mapping) {
            throw new HttpException(422, 'Savings product GL mapping is not configured');
        }

        return $mapping;
    }

    private function resolveCompanyIdFromPayload(array $payload): int
    {
        $companyId = $this->intValue($payload, [
            'savingsAccount.companyId',
            'savingsAccount.company_id',
            'savings_account.company_id',
            'transaction.companyId',
            'transaction.company_id',
            'companyId',
            'company_id',
        ]) ?: (int) config('mifos.default_company_id');

        if ($companyId <= 0) {
            throw new HttpException(422, 'companyId is required or MIFOS_DEFAULT_COMPANY_ID must be configured');
        }

        return $companyId;
    }

    private function resolveBranchIdFromPayload(array $payload): int
    {
        $branchId = $this->intValue($payload, [
            'savingsAccount.branchId',
            'savingsAccount.branch_id',
            'savings_account.branch_id',
            'transaction.branchId',
            'transaction.branch_id',
            'branchId',
            'branch_id',
        ]) ?: (int) config('mifos.default_branch_id');

        if ($branchId <= 0) {
            throw new HttpException(422, 'branchId is required or MIFOS_DEFAULT_BRANCH_ID must be configured');
        }

        return $branchId;
    }

    private function normalizeDirection(string $type): string
    {
        $type = strtolower(trim($type));
        $creditTypes = ['credit', 'cr', 'deposit', 'fund_in', 'inflow'];
        $debitTypes = ['debit', 'dr', 'withdrawal', 'withdraw', 'fund_out', 'outflow'];

        if (in_array($type, $creditTypes, true)) {
            return 'credit';
        }

        if (in_array($type, $debitTypes, true)) {
            return 'debit';
        }

        throw new HttpException(422, 'transaction.transactionType must be credit or debit');
    }

    private function recordWebhookLog(
        Request $request,
        string $eventType,
        ?string $eventId,
        array $payload,
        int $status,
        array $response
    ): void {
        try {
            $logPayload = [
                'request' => $payload,
                'response' => [
                    'status_code' => $status,
                    'body' => $response,
                ],
            ];

            $data = [
                'source' => 'mifos',
                'payload' => $logPayload,
                'ip_address' => $request->ip(),
                'event_type' => $eventType,
            ];

            if ($eventId && Schema::hasColumn('webhook_logs', 'webhook_id')) {
                WebhookLog::updateOrCreate(['webhook_id' => $eventId], $data);

                return;
            }

            WebhookLog::create($data);
        } catch (Throwable $e) {
            Log::warning('Unable to write MIFOS webhook log.', [
                'event_type' => $eventType,
                'event_id' => $eventId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function requiredString(array $payload, array $keys, string $message): string
    {
        $value = $this->stringValue($payload, $keys);
        if ($value === null || $value === '') {
            throw new HttpException(422, $message);
        }

        return $value;
    }

    private function stringValue(array $payload, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = data_get($payload, $key);
            if ($value === null || $value === '') {
                continue;
            }

            return trim((string) $value);
        }

        return null;
    }

    private function intValue(array $payload, array $keys): ?int
    {
        $value = $this->stringValue($payload, $keys);
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function numericValue(array $payload, array $keys): ?float
    {
        $value = $this->stringValue($payload, $keys);
        if ($value === null || $value === '') {
            return null;
        }

        return (float) str_replace(',', '', $value);
    }

    private function parseDateTime(?string $value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable $e) {
            return null;
        }
    }

    private function filterColumns(string $table, array $data): array
    {
        return array_filter($data, function ($value, string $column) use ($table) {
            return Schema::hasColumn($table, $column);
        }, ARRAY_FILTER_USE_BOTH);
    }
}

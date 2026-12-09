<?php

namespace App\Services\VirtualAccounts\Adapters;

use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\BaasMovements;
use App\Services\Baas\Exceptions\BaasException;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Fulfils account creation and outward transfers through rexbank's BaaS API.
 *
 * It only fulfils: RexCredit's own books (savings, savings_transactions, journals)
 * are written by the callers, exactly as before. For a transfer that means
 * OutwardTransferService reserves, calls sendMoney() here, then finalizes.
 */
class BaasPartnerAdapter implements VirtualAccountProviderInterface
{
    public function __construct(
        private BaasGateway $gateway,
        private BaasMovements $movements,
    ) {}

    public function createVirtualAccount(array $data): array
    {
        $missing = [];
        foreach (['borrower_id', 'company_id', 'branch_id'] as $field) {
            if (empty($data[$field])) {
                $missing[] = $field;
            }
        }
        if (empty($data['account_name']) && (empty($data['first_name']) || empty($data['last_name']))) {
            $missing[] = 'account_name or first_name/last_name';
        }
        if ($missing) {
            // Every other failure path below returns ['error' => ...] — callers (as far up
            // as BusinessController::store()) check that key, not a try/catch, so throwing
            // here instead escaped uncaught all the way to a 500 (e.g. a business whose
            // borrower/business record has no company_id or branch_id set).
            return ['error' => 'Missing required fields: ' . implode(', ', $missing)];
        }

        [$first, $last] = $this->names($data);
        $email = $data['email'] ?? null;
        $phone = $data['phone'] ?? null;

        try {
            try {
                $account = $this->gateway->createAccount($first, $last, $email, $phone);
            } catch (BaasRejectedException $e) {
                // BaaS keeps email and phone unique per partner, but one customer can
                // legitimately hold several accounts (individual + business). Retry
                // without the contact detail that collided; the account is still ours.
                if (! in_array($e->errorCode, ['DUPLICATE_EMAIL', 'DUPLICATE_PHONE'], true)) {
                    throw $e;
                }
                $account = $this->gateway->createAccount(
                    $first,
                    $last,
                    $e->errorCode === 'DUPLICATE_EMAIL' ? null : $email,
                    $e->errorCode === 'DUPLICATE_PHONE' ? null : $phone,
                );
            }
        } catch (BaasRejectedException $e) {
            return ['error' => $e->getMessage(), 'details' => $e->errorCode];
        } catch (BaasException $e) {
            // Unknown outcome: BaaS may hold an account we never heard about. There is
            // no reference to look it up by, so surface it loudly for ops.
            \Log::critical('BaaS account creation outcome unknown', [
                'borrower_id' => $data['borrower_id'],
                'error' => $e->getMessage(),
            ]);

            return ['error' => 'We could not confirm account creation with the bank. Please try again shortly.'];
        }

        return [
            'account_name' => $account->accountName,
            'account_number' => $account->accountNumber,
            'bank_name' => $account->bankName ?? config('baas.rex_bank_name'),
            'bank_code' => config('baas.rex_bank_code'),
            'account_reference' => null,
            'status' => $account->status,
            'created' => true,
        ];
    }

    public function getAccountDetails(string $accountReference): array
    {
        return [
            'account_number' => $accountReference,
            'balance' => $this->gateway->balance($accountReference),
        ];
    }

    public function deactivateAccount(string $accountReference): bool
    {
        return false;
    }

    /**
     * @param array{recipient_code:string, amount:float|string, reference:string, source_account:string,
     *              reason?:string, company_id?:int, savings_id?:int} $data
     *
     * @throws BaasUnknownOutcomeException the transfer may or may not have happened (including
     *                                      "accepted but still processing"): do not compensate
     */
    public function sendMoney(array $data): array
    {
        $reference = (string) ($data['reference'] ?? '');
        if ($reference === '' || empty($data['source_account'])) {
            return ['error' => 'A reference and source account are required for a BaaS transfer.'];
        }

        $enquiry = DB::table('name_enquiries')
            ->where('reference', $data['recipient_code'] ?? '')
            ->where('resolved_name', '!=', '')
            ->first();
        if (! $enquiry) {
            return ['error' => 'Beneficiary not found. Please perform a name enquiry first.'];
        }

        $details = json_decode($enquiry->raw_response ?? '{}', true)['data']['details'] ?? [];
        $beneficiaryAccount = (string) ($details['account_number'] ?? '');
        $bankCode = (string) ($enquiry->bank_code ?? '');
        $bankName = $enquiry->bank_name ?? null;
        $narration = (string) ($data['reason'] ?? 'Transfer');
        $amount = number_format((float) $data['amount'], 2, '.', '');
        $source = (string) $data['source_account'];

        $rexBank = (string) config('baas.rex_bank_code');
        $internal = $rexBank !== '' && $bankCode === $rexBank;

        $attrs = [
            'reference' => $reference,
            'type' => $internal ? 'internal_transfer' : 'interbank_transfer',
            'account_number' => $source,
            'counterparty_account' => $beneficiaryAccount,
            'counterparty_bank_code' => $bankCode,
            'amount' => $amount,
            'company_id' => $data['company_id'] ?? null,
            'savings_id' => $data['savings_id'] ?? null,
            'request' => ['narration' => $narration],
        ];

        try {
            $tx = $this->movements->run($attrs, fn (BaasGateway $g) => $internal
                ? $g->internalTransfer($source, $beneficiaryAccount, $amount, $reference, $narration)
                : $g->interbankTransfer($source, $beneficiaryAccount, $bankCode, $enquiry->resolved_name, $amount, $reference, $narration));
        } catch (BaasRejectedException $e) {
            return [
                'error' => $e->getMessage(),
                'data' => ['status' => 'failed', 'message' => $e->getMessage(), 'error_code' => $e->errorCode, 'reference' => $reference],
            ];
        }

        if ($tx->status !== \App\Models\BaasTransaction::SUCCEEDED) {
            // Accepted but not final. Treat exactly like a lost answer.
            throw new BaasUnknownOutcomeException("Transfer {$reference} is still processing at the bank.", 'PENDING');
        }

        return [
            'data' => [
                'status' => 'success',
                'message' => 'Transfer successful',
                'reference' => $reference,
                'amount' => $data['amount'],
                'narration' => $narration,
                'provider_reference' => $tx->response['txnRef'] ?? null,
                'beneficiary' => [
                    'account_name' => $enquiry->resolved_name,
                    'account_number' => $beneficiaryAccount,
                    'bank_name' => $bankName,
                ],
            ],
        ];
    }

    /** Name enquiry; the stored row is what sendMoney() later resolves recipient_code against. */
    public function createRecipient(array $data): array
    {
        return $this->name_inquiry($data);
    }

    public function name_inquiry(array $data): array
    {
        $accountNumber = (string) ($data['account_number'] ?? '');
        $bankCode = (string) ($data['bank_code'] ?? '');
        if ($accountNumber === '' || $bankCode === '') {
            return ['status' => false, 'message' => 'Account number and bank code are required.'];
        }

        $savings = ! empty($data['borrower_id'])
            ? Savings::where('borrower_id', $data['borrower_id'])->first()
            : null;
        $bankName = collect($this->banks())->firstWhere('code', $bankCode)['name'] ?? null;

        try {
            $result = $this->gateway->nameEnquiry($accountNumber, $bankCode);
        } catch (BaasException $e) {
            return ['status' => false, 'message' => $e->getMessage() ?: 'Name inquiry failed'];
        }

        $accountName = trim((string) $result['account_name']);
        if ($accountName === '') {
            return ['status' => false, 'message' => 'Name inquiry failed'];
        }

        $bankName = $bankName ?? $result['bank_name'];
        $reference = 'NE-' . strtoupper(Str::random(16));

        DB::table('name_enquiries')->insert([
            'company_id' => $savings->company_id ?? ($data['company_id'] ?? null),
            'branch_id' => $savings->branch_id ?? ($data['branch_id'] ?? null),
            'borrower_id' => $savings->borrower_id ?? ($data['borrower_id'] ?? null),
            'type' => 'NAME_ENQUIRY',
            'provider_code' => 'baas',
            'reference' => $reference,
            'resolved_name' => $accountName,
            'raw_response' => json_encode(['data' => ['details' => [
                'account_number' => $accountNumber,
                'bank_code' => $bankCode,
                'account_name' => $accountName,
            ]]]),
            'success' => 1,
            'bank_name' => $bankName,
            'bank_code' => $bankCode,
            'service_type' => 'NAME_ENQUIRY',
            'initiated_by' => auth()->check() ? auth()->user()->name : 'SYSTEM',
            'source_ip' => request()->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'status' => true,
            'message' => 'Name inquiry successful',
            'data' => [
                'recipient_code' => $reference,
                'account_number' => $accountNumber,
                'account_name' => $accountName,
                'bank_code' => $bankCode,
                'bank_name' => $bankName,
            ],
        ];
    }

    public function getBanks(): array
    {
        return $this->getRexBanks();
    }

    public function getRexBanks(): array
    {
        return ['status' => true, 'data' => $this->banks()];
    }

    private function banks(): array
    {
        return Cache::remember('baas.banks', now()->addHours(6), fn () => $this->gateway->banks());
    }

    /** @return array{0:string,1:string} */
    private function names(array $data): array
    {
        if (! empty($data['first_name']) && ! empty($data['last_name'])) {
            return [trim($data['first_name']), trim($data['last_name'])];
        }

        $parts = preg_split('/\s+/', trim((string) $data['account_name']), 2);

        return [$parts[0], $parts[1] ?? $parts[0]];
    }
}

<?php

namespace App\Services\Baas;

use App\Services\Baas\Exceptions\BaasException;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Talks to rexmobileapp's BaaS API (routes/baas.php, services/virtual-account/*).
 * Auth is the partner API key as a bearer token; the environment (sandbox or live)
 * is decided by which key is configured.
 */
class HttpBaasGateway implements BaasGateway
{
    private const PREFIX = 'services/virtual-account';

    public function createAccount(string $firstName, string $lastName, ?string $email = null, ?string $phone = null): BaasAccount
    {
        $payload = array_filter([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
        ], fn ($v) => $v !== null && $v !== '');

        // Not a money call, but there is no reference to look up afterwards, so a
        // lost answer is reported as unknown for the caller to log loudly.
        $data = $this->send('post', self::PREFIX . '/create', $payload, moneyCall: true)['data'] ?? [];

        $number = (string) ($data['account_number'] ?? $data['accountNumber'] ?? '');
        if ($number === '') {
            throw new BaasUnknownOutcomeException('BaaS created an account but returned no account number.');
        }

        return new BaasAccount(
            accountNumber: $number,
            accountName: (string) ($data['account_name'] ?? trim("$firstName $lastName")),
            bankName: $data['bank_name'] ?? config('baas.rex_bank_name'),
            status: strtolower((string) ($data['status'] ?? 'active')),
            raw: $data,
        );
    }

    public function balance(string $accountNumber): string
    {
        $data = $this->send('get', self::PREFIX . '/' . rawurlencode($accountNumber) . '/wallet-balance')['data'] ?? [];

        return $this->decimal($data['balance'] ?? null, 'wallet balance');
    }

    public function accountInfo(string $accountNumber): array
    {
        $data = $this->send('get', self::PREFIX . '/' . rawurlencode($accountNumber) . '/info')['data'] ?? [];

        return [
            'account_number' => (string) ($data['account_number'] ?? $data['accountNumber'] ?? $accountNumber),
            'account_name' => (string) ($data['account_name'] ?? $data['accountName'] ?? ''),
            'status' => isset($data['status']) ? strtolower((string) $data['status']) : null,
        ];
    }

    public function masterBalance(): string
    {
        // GET client/onboarding/balance needs a partner dashboard session, not an API
        // key. Until rexbank exposes the master balance to API keys this cannot run.
        throw new BaasException('Master balance is not available to API keys yet.', 'MASTER_BALANCE_UNSUPPORTED');
    }

    public function credit(string $accountNumber, string $amount, string $reference, ?string $narration = null): BaasMovement
    {
        return $this->postTransaction('CREDIT', $accountNumber, $amount, $reference, $narration);
    }

    public function debit(string $accountNumber, string $amount, string $reference, ?string $narration = null): BaasMovement
    {
        return $this->postTransaction('DEBIT', $accountNumber, $amount, $reference, $narration);
    }

    public function internalTransfer(string $from, string $to, string $amount, string $reference, string $narration): BaasMovement
    {
        return $this->movement($reference, fn () => $this->send('post', self::PREFIX . '/internal-transfer', [
            'sourceAccountNo' => $from,
            'beneficiaryAccountNo' => $to,
            'geolocation' => '',
            'amount' => $amount,
            'narration' => mb_substr($narration, 0, 100),
            'channel' => 'WEB',
            'reference' => $reference,
        ], moneyCall: true));
    }

    public function interbankTransfer(
        string $from,
        string $beneficiaryAccount,
        string $beneficiaryBankCode,
        string $beneficiaryName,
        string $amount,
        string $reference,
        string $narration,
    ): BaasMovement {
        return $this->movement($reference, fn () => $this->send('post', self::PREFIX . '/interbank-transfer', [
            'sourceAccountNo' => $from,
            'beneficiaryAccountNo' => $beneficiaryAccount,
            'beneficiaryBankCode' => $beneficiaryBankCode,
            'geolocation' => '',
            'amount' => $amount,
            'narration' => mb_substr($narration, 0, 100),
            'channel' => 'WEB',
            'reference' => $reference,
            'beneficiaryName' => mb_substr($beneficiaryName, 0, 100),
        ], moneyCall: true));
    }

    public function transactionStatus(string $reference): ?BaasMovement
    {
        try {
            $body = $this->send('get', self::PREFIX . '/transactions/status', ['reference' => $reference]);
        } catch (BaasRejectedException $e) {
            if ($e->errorCode === 'TRANSACTION_NOT_FOUND') {
                return null;
            }
            throw $e;
        }

        return $this->toMovement($reference, $body['data'] ?? []);
    }

    public function nameEnquiry(string $accountNumber, ?string $bankCode = null): array
    {
        $data = $this->send('post', self::PREFIX . '/name-enquiry', array_filter([
            'accountNumber' => $accountNumber,
            'bankCode' => $bankCode,
        ]))['data'] ?? [];

        return [
            'account_number' => (string) ($data['account_number'] ?? $accountNumber),
            'account_name' => (string) ($data['account_name'] ?? ''),
            'bank_name' => $data['bank_name'] ?? null,
        ];
    }

    public function banks(): array
    {
        $rows = $this->send('get', self::PREFIX . '/bank-list')['data'] ?? [];

        return array_values(array_map(
            fn ($b) => ['code' => (string) $b['code'], 'name' => (string) $b['name']],
            array_filter($rows, fn ($b) => isset($b['code'], $b['name']))
        ));
    }

    // ── internals ────────────────────────────────────────────────────────────

    private function postTransaction(string $type, string $account, string $amount, string $reference, ?string $narration): BaasMovement
    {
        return $this->movement($reference, fn () => $this->send('post', self::PREFIX . '/post-transaction', [
            'accountNumber' => $account,
            'amount' => $amount,
            'transactionType' => $type,
            'reference' => $reference,
            'narration' => $narration ? mb_substr($narration, 0, 255) : null,
        ], moneyCall: true));
    }

    /**
     * Run a money call. A repeated reference means a previous attempt reached BaaS, so
     * ask what became of it and return that instead of treating it as a failure.
     */
    private function movement(string $reference, \Closure $call): BaasMovement
    {
        try {
            $body = $call();
        } catch (BaasRejectedException $e) {
            if ($e->errorCode !== 'DUPLICATE_REFERENCE') {
                throw $e;
            }

            $existing = $this->transactionStatus($reference);
            if ($existing === null) {
                throw new BaasUnknownOutcomeException("Reference {$reference} is reported as duplicate but cannot be found.", 'DUPLICATE_REFERENCE', $e);
            }
            if ($existing->status === BaasMovement::FAILED) {
                throw new BaasRejectedException("Reference {$reference} was already used and failed.", 'DUPLICATE_REFERENCE', $e);
            }

            return $existing;
        }

        return $this->toMovement($reference, $body['data'] ?? []);
    }

    private function toMovement(string $reference, array $data): BaasMovement
    {
        $status = $data['transactionStatus'] ?? $data['status'] ?? null;

        // A 2xx on a money endpoint with no status field is a success in BaaS today
        // (post-transaction returns the posted row); only an explicit bad status is not.
        return new BaasMovement(
            reference: (string) ($data['txnRef'] ?? $data['reference'] ?? $reference),
            status: $status === null ? BaasMovement::SUCCEEDED : BaasMovement::normaliseStatus($status),
            balanceAfter: isset($data['balance_after']) ? $this->decimal($data['balance_after'], 'balance_after') : null,
            providerReference: $data['txnRef'] ?? $data['provider_reference'] ?? null,
            raw: $data,
        );
    }

    /**
     * @return array<string, mixed> decoded JSON body of a 2xx response
     *
     * @throws BaasRejectedException      4xx with a body: BaaS refused it
     * @throws BaasUnknownOutcomeException timeout, 5xx or unreadable answer on a money call
     * @throws BaasException              the same conditions on a read
     */
    private function send(string $method, string $path, array $params = [], bool $moneyCall = false): array
    {
        try {
            $response = $method === 'get'
                ? $this->client()->get($path, $params)
                : $this->client()->post($path, $params);
        } catch (ConnectionException $e) {
            throw $this->unreadable("Could not reach BaaS: {$e->getMessage()}", $moneyCall, $e);
        }

        if ($response->successful()) {
            $body = $response->json();
            if (! is_array($body) || ($body['status'] ?? null) === 'error') {
                throw $this->unreadable('BaaS returned an unreadable answer.', $moneyCall);
            }

            return $body;
        }

        if ($response->serverError()) {
            throw $this->unreadable("BaaS error {$response->status()}.", $moneyCall);
        }

        throw $this->rejection($response);
    }

    private function rejection(Response $response): BaasRejectedException
    {
        $body = $response->json() ?? [];
        $code = $body['error_code'] ?? match ($response->status()) {
            401, 403 => 'UNAUTHORIZED',
            404 => 'NOT_FOUND',
            422 => 'VALIDATION_FAILED',
            429 => 'RATE_LIMITED',
            default => 'REJECTED',
        };

        return new BaasRejectedException((string) ($body['message'] ?? "BaaS refused the request ({$response->status()})."), $code);
    }

    private function unreadable(string $message, bool $moneyCall, ?\Throwable $previous = null): BaasException
    {
        return $moneyCall
            ? new BaasUnknownOutcomeException($message, 'NO_ANSWER', $previous)
            : new BaasException($message, 'NO_ANSWER', $previous);
    }

    private function decimal(mixed $value, string $what): string
    {
        if (! is_numeric($value)) {
            throw new BaasException("BaaS returned no usable {$what}.", 'BAD_RESPONSE');
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('baas.base_url'), '/'))
            ->withToken((string) config('baas.api_key'))
            ->acceptJson()
            ->asJson()
            ->timeout(config('baas.timeout'))
            ->connectTimeout(config('baas.connect_timeout'));
    }
}

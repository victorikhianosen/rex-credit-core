<?php

namespace App\Services;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal Paystack client for the plan-billing flow in BillingController.
 *
 * Replaces unicodeveloper/laravel-paystack, which does not support Laravel 12.
 * Same call shapes as the package so the controller only changes its import.
 */
class PaystackGateway
{
    public function __construct(public readonly string $url = '') {}

    /** Initialise a transaction and return an object carrying the payment page URL. */
    public static function getAuthorizationUrl(array $data): self
    {
        $response = self::client()->post('/transaction/initialize', $data + ['currency' => 'NGN']);

        if (! $response->successful() || ! $response->json('data.authorization_url')) {
            throw new RuntimeException('Paystack could not start the transaction: ' . $response->json('message', $response->status()));
        }

        return new self($response->json('data.authorization_url'));
    }

    public function redirectNow(): RedirectResponse
    {
        return redirect($this->url);
    }

    /** Verify the transaction named by the callback's trxref and return Paystack's response. */
    public static function getPaymentData(?string $reference = null): array
    {
        $reference ??= request()->query('trxref');

        $response = self::client()->get('/transaction/verify/' . urlencode((string) $reference));

        if (! $response->successful() || $response->json('message') !== 'Verification successful') {
            throw new RuntimeException('Invalid Transaction Reference');
        }

        return $response->json();
    }

    public static function genTranxRef(): string
    {
        return bin2hex(random_bytes(16));
    }

    private static function client(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.paystack.payment_url'), '/'))
            ->withToken((string) config('services.paystack.secret_key'))
            ->acceptJson()
            ->asJson();
    }
}

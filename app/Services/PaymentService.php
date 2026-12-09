<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\CardMandate;
use App\Models\DirectDebitMandate;
use App\Models\Borrower;

class PaymentService
{
    protected $paystackUrl = 'https://api.paystack.co';
    protected $secretKey;

    public function __construct()
    {
        $this->secretKey = config('services.paystack.secret_key');
    }

    /**
     * Charge a customer (card or bank).
     *
     * @param Borrower $borrower
     * @param int $amount Amount in kobo (₦1000 = 100000)
     * @param string $narration
     * @param array $meta
     * @return array
     */
    public function charge(Borrower $borrower, int $amount, string $narration, array $meta = []): array
    {
        // Try card first
        $card = CardMandate::where('borrower_id', $borrower->id)
            ->where('status', 'active')
            ->first();

        if ($card) {
            return $this->chargeCard($borrower, $card->authorization_code, $amount, $narration, $meta);
        }

        // If no card, try bank mandate
        $bank = DirectDebitMandate::where('borrower_id', $borrower->id)
            ->where('status', 'active')
            ->first();

        if ($bank) {
            return $this->chargeBank($borrower, $bank->authorization_code, $amount, $narration, $meta);
        }

        return [
            'status' => 'error',
            'message' => 'No active payment mandate found for this customer.'
        ];
    }

    protected function chargeCard(Borrower $borrower, string $authCode, int $amount, string $narration, array $meta): array
    {
        $response = Http::withToken($this->secretKey)->post("{$this->paystackUrl}/transaction/charge_authorization", [
            'authorization_code' => $authCode,
            'email' => $borrower->email,
            'amount' => $amount,
            'metadata' => array_merge($meta, ['narration' => $narration]),
        ]);

        return $this->formatResponse($response);
    }

    protected function chargeBank(Borrower $borrower, string $authCode, int $amount, string $narration, array $meta): array
    {
        $response = Http::withToken($this->secretKey)->post("{$this->paystackUrl}/charge", [
            'authorization_code' => $authCode,
            'email' => $borrower->email,
            'amount' => $amount,
            'metadata' => array_merge($meta, ['narration' => $narration]),
        ]);

        return $this->formatResponse($response);
    }

    protected function formatResponse($response): array
    {
        if ($response->failed()) {
            return [
                'status' => 'error',
                'message' => $response->json('message') ?? 'Payment failed',
                'data' => $response->json()
            ];
        }

        return [
            'status' => 'success',
            'message' => $response->json('message'),
            'data' => $response->json('data')
        ];
    }
}

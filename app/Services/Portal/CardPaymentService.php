<?php

namespace App\Services\Portal;

use App\Exceptions\PortalException;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\PortalPayment;
use App\Models\Savings;
use App\Scopes\CompanyScope;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Paying into the wallet by card, through Paystack's hosted page. A card payment never touches the loan: it
 * credits the customer's wallet (WalletFundingService) and repayment takes it from there, exactly as when the
 * customer transfers money in.
 *
 * The browser coming back from Paystack is not trusted. The payment is settled only after Paystack is asked
 * about the reference, and the amount, currency and customer must match what we started. The webhook does the
 * same for customers who close the tab.
 */
class CardPaymentService
{
    public const PURPOSE = 'portal_wallet_funding';

    public function __construct(
        private PaystackService $paystack,
        private WalletFundingService $wallet,
        private PortalLoanService $loans,
    ) {}

    public function available(): bool
    {
        return filled(config('services.paystack.secret_key')) && $this->wallet->available();
    }

    /** @return array{payment:PortalPayment,url:string} */
    public function start(Borrower $borrower, Loan $loan, float $amount, string $callbackUrl): array
    {
        if (! $this->available()) {
            throw new PortalException('Paying by card is not available yet.', 'amount');
        }
        if (blank($borrower->email)) {
            throw new PortalException('Add an email address to your profile to pay by card.', 'amount');
        }

        $min = (float) config('payments.card_min');
        $max = (float) config('payments.card_max');
        if ($amount < $min || $amount > $max) {
            throw new PortalException('Enter an amount between ₦' . number_format($min) . ' and ₦' . number_format($max) . '.', 'amount');
        }

        $wallet = $this->loans->wallet($loan);
        if (! $wallet) {
            throw new PortalException('We could not find the account for this loan.', 'amount');
        }

        $payment = PortalPayment::create([
            'company_id' => $borrower->company_id,
            'borrower_id' => $borrower->id,
            'savings_id' => $wallet->id,
            'loan_id' => $loan->id,
            'channel' => 'card',
            'reference' => 'PC-' . strtoupper(Str::random(14)),
            'amount' => number_format($amount, 2, '.', ''),
            'status' => 'pending',
        ]);

        try {
            $init = $this->paystack->initializeTransaction([
                'email' => $borrower->email,
                'amount' => (int) round($amount * 100),
                'currency' => 'NGN',
                'reference' => $payment->reference,
                'callback_url' => $callbackUrl,
                'metadata' => ['purpose' => self::PURPOSE, 'payment_id' => $payment->id, 'loan_id' => $loan->id],
            ]);
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed', 'failure_reason' => 'Could not start the payment']);
            Log::error('Card payment could not be started', ['reference' => $payment->reference, 'error' => $e->getMessage()]);

            throw new PortalException('We could not start the card payment. Please try again.', 'amount');
        }

        return ['payment' => $payment, 'url' => (string) $init['authorization_url']];
    }

    public function find(string $reference): ?PortalPayment
    {
        return PortalPayment::withoutGlobalScope(CompanyScope::class)->where('reference', $reference)->where('channel', 'card')->first();
    }

    /** Asks Paystack, then credits the wallet once. Safe to call from the callback and the webhook together. */
    public function settle(PortalPayment $payment): PortalPayment
    {
        if ($payment->status === 'completed') {
            return $payment;
        }

        $lock = Cache::lock('portal-payment:' . $payment->reference, 60);
        if (! $lock->get()) {
            return $payment->refresh();
        }

        try {
            $payment->refresh();
            if ($payment->status === 'completed') {
                return $payment;
            }

            try {
                $data = $this->paystack->verifyTransaction($payment->reference);
            } catch (\Throwable $e) {
                Log::warning('Card payment could not be verified yet', ['reference' => $payment->reference, 'error' => $e->getMessage()]);

                return $payment;
            }

            $status = (string) ($data['status'] ?? '');
            if ($status !== 'success') {
                if (in_array($status, ['failed', 'abandoned', 'reversed'], true)) {
                    $payment->update(['status' => $status === 'abandoned' ? 'abandoned' : 'failed', 'failure_reason' => $data['gateway_response'] ?? $status]);
                }

                return $payment->refresh();
            }

            $paid = (int) ($data['amount'] ?? 0);
            if ($paid !== (int) round((float) $payment->amount * 100) || strtoupper((string) ($data['currency'] ?? 'NGN')) !== 'NGN') {
                Log::critical('Card payment amount does not match what was started', ['reference' => $payment->reference, 'paid' => $paid, 'expected' => $payment->amount]);
                $payment->update(['status' => 'failed', 'failure_reason' => 'Amount mismatch; held for review']);

                return $payment->refresh();
            }

            $savings = Savings::withoutGlobalScope(CompanyScope::class)->find($payment->savings_id);
            $payer = Borrower::withoutGlobalScope(CompanyScope::class)->find($payment->borrower_id)?->displayName();

            $result = $this->wallet->credit(
                $savings,
                'CARD-' . $payment->reference,
                (string) $payment->amount,
                'CARD',
                'Card payment ' . $payment->reference,
                $payer,
            );

            $payment->update([
                'provider_reference' => (string) ($data['id'] ?? $payment->reference),
                'status' => $result['outcome'] === WalletFundingService::REFUSED ? 'failed' : 'completed',
                'failure_reason' => $result['outcome'] === WalletFundingService::REFUSED ? $result['message'] : null,
                'wallet_credited_at' => $result['outcome'] === WalletFundingService::CREDITED ? now() : null,
            ]);
        } finally {
            $lock->release();
        }

        return $payment->refresh();
    }

    /** Paystack's webhook for a card payment started here. Returns false when the call is not ours or not signed. */
    public function handleWebhook(Request $request): bool
    {
        $secret = (string) config('services.paystack.secret_key');
        $signature = (string) $request->header('x-paystack-signature');
        if ($secret === '' || ! hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature)) {
            return false;
        }

        $data = (array) $request->input('data', []);
        if ($request->input('event') !== 'charge.success' || ($data['metadata']['purpose'] ?? null) !== self::PURPOSE) {
            return false;
        }

        if ($payment = $this->find((string) ($data['reference'] ?? ''))) {
            $this->settle($payment);
        }

        return true;
    }
}

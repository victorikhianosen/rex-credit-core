<?php

namespace App\Services\Portal;

use App\Exceptions\PortalException;
use App\Models\Savings;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\BaasMovements;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;
use App\Services\Baas\InboundCreditPoster;
use Illuminate\Support\Facades\Log;

/**
 * Puts money that reached RexCredit by a card payment or a bank debit into the customer's wallet.
 *
 * Order matters (reserve -> call -> finalize, outside any database transaction): BaaS credits the wallet
 * under a reference derived from the payment, and only then are the books written, so a repeated call with
 * the same reference can never credit twice. If BaaS goes quiet the row stays `unknown`/`succeeded` and the
 * reconciler finishes it. The money itself settles to treasury separately; this moves the customer's balance.
 */
class WalletFundingService
{
    public const CREDITED = 'credited';
    public const PROCESSING = 'processing';
    public const REFUSED = 'refused';

    public function __construct(private BaasMovements $movements, private InboundCreditPoster $poster) {}

    /** Wallet funding needs the wallet to be a BaaS wallet. */
    public function available(): bool
    {
        return config('virtualaccounts.default') === 'baas';
    }

    /**
     * @param string $reference unique and stable for this payment (the same payment always uses the same one)
     * @param string $channel   label on the statement, e.g. CARD or DIRECT DEBIT
     *
     * @return array{outcome:string,message:string}
     */
    public function credit(Savings $savings, string $reference, string $amount, string $channel, string $narration, ?string $payer = null): array
    {
        if (! $this->available()) {
            throw new PortalException('Funding the wallet this way is not available yet.', 'wallet');
        }

        $amount = number_format((float) $amount, 2, '.', '');

        try {
            $tx = $this->movements->run([
                'reference' => $reference,
                'type' => 'wallet_funding',
                'account_number' => $savings->account_number,
                'amount' => $amount,
                'company_id' => $savings->company_id,
                'savings_id' => $savings->id,
                'request' => ['channel' => $channel, 'narration' => $narration, 'originator_name' => $payer],
            ], fn (BaasGateway $gateway) => $gateway->credit($savings->account_number, $amount, $reference, $narration));
        } catch (BaasRejectedException $e) {
            Log::error('Wallet funding refused by BaaS', ['reference' => $reference, 'error' => $e->getMessage()]);

            return ['outcome' => self::REFUSED, 'message' => 'The payment could not be added to your wallet. Please contact support with reference ' . $reference . '.'];
        } catch (BaasUnknownOutcomeException $e) {
            Log::warning('Wallet funding outcome unknown', ['reference' => $reference, 'error' => $e->getMessage()]);

            return ['outcome' => self::PROCESSING, 'message' => 'Your payment is being added to your wallet. It will show shortly.'];
        }

        $posted = $this->poster->post([
            'reference' => $reference,
            'account_number' => $savings->account_number,
            'amount' => $amount,
            'channel' => $channel,
            'originator_name' => $payer,
            'narration' => $narration,
        ]);

        if (in_array($posted['outcome'], [InboundCreditPoster::POSTED, InboundCreditPoster::DUPLICATE], true)) {
            return ['outcome' => self::CREDITED, 'message' => 'Your wallet has been credited.'];
        }

        // BaaS has the money in the wallet; the books catch up on the reconciler's next run.
        return ['outcome' => self::PROCESSING, 'message' => 'Your payment is being added to your wallet. It will show shortly.'];
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\CscnAssigned;
use App\Mail\OfferSubscriptionConfirmed;
use App\Mail\OfferSubscriptionPendingCscn;
use App\Models\AccountGlMapping;
use App\Models\OfferSubscription;
use App\Models\Savings;
use App\Scopes\CompanyScope;
use App\Services\NgxOfferService;
use App\Services\PaystackService;
use App\Services\RexPayPgpService;
use App\Services\SavingsLedgerService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OfferController extends Controller
{
    use ApiResponse;

    public function __construct(
        private NgxOfferService $ngx,
        private PaystackService $paystack
    ) {}

    public function getOffers(Request $request)
    {
        $request->validate([
            'type' => 'nullable|string|in:ipo,rights,IPO,RIGHTS,PRIMARY_OFFER',
        ]);

        $filterType = match (strtolower((string) $request->query('type'))) {
            'ipo', 'primary_offer' => 'PRIMARY_OFFER',
            'rights'               => 'RIGHTS',
            default                => null,
        };

        $result = $this->ngx->getOffers($filterType);

        if (($result['status'] ?? '') === 'error') {
            $upstream = $result['http_status'] ?? 502;
            $code = $upstream >= 400 && $upstream < 500 ? 422 : 502;
            return $this->error($result['message'] ?? 'Failed to fetch offers.', $code);
        }

        return $this->success($result['data'] ?? $result, 'Offers retrieved successfully');
    }

    public function getBrokers(Request $request)
    {
        $result = $this->ngx->getBrokers($request->only(['page', 'size', 'brokerId', 'brokerName']));

        if (($result['status'] ?? '') === 'error') {
            return $this->error($result['message'] ?? 'Failed to fetch brokers.', 502);
        }

        return $this->success($result['data'] ?? $result, 'Brokers retrieved successfully');
    }

    public function brokerageLookup(Request $request)
    {
        $request->validate([
            'id'   => 'required|string',
            'type' => 'required|string|in:CHN,CSCS',
        ]);

        $result = $this->ngx->brokerageLookup($request->input('id'), $request->input('type'));

        if (($result['status'] ?? '') === 'error') {
            return $this->error($result['message'] ?? 'Brokerage lookup failed.', 422);
        }

        return $this->success($result['data'] ?? $result, 'Account validated successfully');
    }

    public function rightsEligibility(Request $request)
    {
        $request->validate([
            'chn'      => 'required|string',
            'offer_id' => 'required|string',
        ]);

        $result = $this->ngx->getRightsEligibility(
            $request->input('chn'),
            $request->input('offer_id')
        );

        if (($result['status'] ?? '') === 'error') {
            return $this->error($result['message'] ?? 'Eligibility check failed.', 422);
        }

        return $this->success($result['data'] ?? $result, 'Eligibility checked successfully');
    }

    public function getSubscriptions(Request $request)
    {
        $userId     = $request->user()?->id;
        $investorId = $request->query('investorId');

        if (!$investorId) {
            $investorId = OfferSubscription::where('borrower_id', $userId)
                ->whereNotNull('ngx_investor_id')
                ->value('ngx_investor_id');
        }

        // Always build local subscriptions — they are the source of truth
        $localRaw = OfferSubscription::where('borrower_id', $userId)
            ->where('status', 'success')
            ->orderByDesc('created_at')
            ->get();

        $localSubs = $localRaw->map(fn($s) => [
            'id'               => $s->ngx_subscription_id ?? (string) $s->id,
            'offerName'        => $s->offer_name ?? 'Unknown Offer',
            'offerCode'        => null,
            'sector'           => null,
            'totalShares'      => $s->units,
            'totalAmount'      => $s->amount,
            'reference'        => $s->reference,
            'status'           => strtoupper($s->status),
            'subscriptionType' => 'SUBSCRIPTION',
            'transactions'     => [],
            'logo'             => null,
            'unitSharePrice'   => $s->unit_share_price,
            'createdAt'        => $s->created_at->toIso8601String(),
        ])->values();

        if (!$investorId) {
            return response()->json([
                'status'     => true,
                'page'       => 1,
                'size'       => 20,
                'totalPages' => $localSubs->isEmpty() ? 0 : 1,
                'totalCount' => $localSubs->count(),
                'data'       => ['subscriptions' => $localSubs->all()],
            ]);
        }

        $result = $this->ngx->getSubscriptions($investorId, $request->only(['page', 'size', 'offerId']));

        if (($result['status'] ?? '') === 'error') {
            Log::info('Subscriptions NGX fallback to local', ['investorId' => $investorId]);
            return response()->json([
                'status'     => true,
                'page'       => 1,
                'size'       => 20,
                'totalPages' => $localSubs->isEmpty() ? 0 : 1,
                'totalCount' => $localSubs->count(),
                'data'       => ['subscriptions' => $localSubs->all()],
            ]);
        }

        // Merge: local subs always shown; append any NGX-only subs not already tracked locally
        $trackedNgxIds = $localRaw->pluck('ngx_subscription_id')->filter()->all();
        $ngxExtra      = collect(data_get($result, 'data.subscriptions', []))
            ->filter(fn($s) => !in_array($s['id'] ?? null, $trackedNgxIds));
        $merged        = $localSubs->concat($ngxExtra)->values();

        return response()->json(array_merge($result, [
            'data'       => ['subscriptions' => $merged->all()],
            'totalCount' => $merged->count(),
        ]));
    }

    public function getSubscription(string $id): \Illuminate\Http\JsonResponse
    {
        $userId = request()->user()?->id;

        $local = OfferSubscription::where('ngx_subscription_id', $id)
            ->where('borrower_id', $userId)
            ->first();

        // Fallback: ID may be the local integer primary key when ngx_subscription_id was null
        if (!$local && is_numeric($id)) {
            $local = OfferSubscription::where('id', (int) $id)
                ->where('borrower_id', $userId)
                ->first();
        }

        $ngxSubId   = $local?->ngx_subscription_id ?? (is_numeric($id) ? null : $id);
        $investorId = $local?->ngx_investor_id
            ?? OfferSubscription::where('borrower_id', $userId)
            ->whereNotNull('ngx_investor_id')
            ->value('ngx_investor_id');

        if ($investorId && $ngxSubId) {
            $result = $this->ngx->getSubscription($investorId, $ngxSubId);

            if (($result['status'] ?? '') !== 'error') {
                return response()->json($result);
            }
        }

        if ($local) {
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'subscription' => [
                        'id'               => $local->ngx_subscription_id ?? (string) $local->id,
                        'offerName'        => $local->offer_name ?? 'Unknown Offer',
                        'offerCode'        => null,
                        'sector'           => null,
                        'totalShares'      => $local->units,
                        'totalAmount'      => $local->amount,
                        'reference'        => $local->reference,
                        'status'           => strtoupper($local->status),
                        'subscriptionType' => 'SUBSCRIPTION',
                        'transactions'     => [],
                        'logo'             => null,
                        'unitSharePrice'    => $local->unit_share_price,
                        'createdAt'         => $local->created_at->toIso8601String(),
                    ],
                ],
            ]);
        }

        return $this->error('Subscription not found.', 404);
    }

    public function getSupportedBanks()
    {
        $result = $this->ngx->getCscsBanks();

        if (($result['status'] ?? '') === 'error') {
            return $this->error($result['message'] ?? 'Failed to fetch supported banks.', 502);
        }

        return $this->success($result['data'] ?? $result, 'Supported banks retrieved successfully');
    }

    public function getTransactions(Request $request)
    {
        $ref    = $request->query('transactionReference');
        $result = $this->ngx->getTransactions($ref);

        if (($result['status'] ?? true) !== 'error') {
            return response()->json($result);
        }

        // NGX doesn't know about this reference (e.g. it was from a mock subscription).
        // Fall back to local record so the user sees their subscription data.
        if ($ref) {
            $local = OfferSubscription::where('reference', $ref)
                ->orWhere('ngx_transaction_reference', $ref)
                ->where('borrower_id', $request->user()?->id)
                ->first();

            if ($local) {
                Log::info('getTransactions local fallback', ['reference' => $ref]);

                return response()->json([
                    'status' => true,
                    'data'   => [
                        'transactionReference' => $local->reference,
                        'offerName'            => $local->offer_name,
                        'offerId'              => $local->offer_id,
                        'totalShares'          => $local->units,
                        'totalAmount'          => $local->amount,
                        'paymentMethod'        => $local->payment_method,
                        'subscriptionStatus'   => strtoupper($local->status),
                        'chn'                  => $local->chn,
                        'brokerId'             => $local->broker_id,
                        'brokerName'           => $local->broker_name,
                    ],
                ]);
            }
        }

        return $this->error($result['message'] ?? 'Failed to fetch transactions.', 502);
    }

    public function paystackInit(Request $request)
    {
        $request->validate([
            'offer_id'     => 'required|string',
            'units'        => 'required|integer|min:1',
            'chn'          => 'nullable|string',
            'csc'          => 'nullable|string',
            'broker_id'    => 'nullable|string',
            'amount'       => 'required|numeric|min:1',
            'callback_url' => 'required|url',
        ]);

        $borrower   = $request->user();
        $reference  = 'OFFER_PS_' . strtoupper(uniqid()) . '_' . time();
        $amountKobo = (int) round((float) $request->input('amount') * 100);
        $chnValue   = $request->input('chn') ?: $request->input('csc');

        try {
            $data = $this->paystack->initializeTransaction([
                'email'        => $borrower->email,
                'amount'       => $amountKobo,
                'reference'    => $reference,
                'currency'     => 'NGN',
                'callback_url' => $request->input('callback_url'),
                'metadata'     => [
                    'offer_id'  => $request->input('offer_id'),
                    'units'     => (int) $request->input('units'),
                    'chn'       => $chnValue,
                    'broker_id' => $request->input('broker_id'),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Paystack init failed', ['error' => $e->getMessage()]);
            return $this->error('Unable to initialize card payment. Please try again.', 422);
        }

        Log::info('Paystack offer init', ['reference' => $reference, 'offer_id' => $request->input('offer_id')]);

        return response()->json([
            'status'     => 'success',
            'reference'  => $reference,
            'paymentUrl' => $data['authorization_url'],
        ]);
    }

    public function paystackVerify(Request $request)
    {
        $request->validate([
            'reference' => 'required|string',
            'offer_id'  => 'required|string',
            'units'     => 'required|integer|min:1',
            'chn'       => 'nullable|string',
            'csc'       => 'nullable|string',
            'broker_id' => 'nullable|string',
        ]);

        try {
            $data = $this->paystack->verifyTransaction($request->input('reference'));
        } catch (\Exception $e) {
            Log::error('Paystack verify failed', ['error' => $e->getMessage(), 'reference' => $request->input('reference')]);
            return $this->error('Payment verification failed. Please contact support.', 422);
        }

        Log::info('Paystack offer verify', [
            'reference' => $request->input('reference'),
            'status'    => $data['status'] ?? null,
        ]);

        if (($data['status'] ?? '') !== 'success') {
            $raw = strtolower($data['gateway_response'] ?? '');
            $message = match (true) {
                str_contains($raw, 'insufficient') => 'Your transaction was declined due to insufficient funds in your bank account. Please top up and try again.',
                str_contains($raw, 'invalid card') => 'Your card details are invalid. Please check and try again.',
                str_contains($raw, 'declined')     => 'Your card was declined by your bank. Please contact your bank or use a different card.',
                str_contains($raw, 'expired')      => 'Your card has expired. Please use a different card.',
                str_contains($raw, 'do not honor') => 'Your bank declined the transaction. Please contact your bank or use a different payment method.',
                default                            => $data['gateway_response'] ?? 'Payment was not successful. Please try again.',
            };
            return $this->error($message, 422);
        }

        return $this->finalizeCardSubscription($request, $request->input('reference'));
    }

    public function rexpayCardCharge(Request $request)
    {
        $request->validate([
            'offer_id'    => 'required|string',
            'units'       => 'required|integer|min:1',
            'chn'         => 'nullable|string',
            'csc'         => 'nullable|string',
            'broker_id'   => 'nullable|string',
            'amount'      => 'required|numeric|min:1',
            'pan'         => 'required|string',
            'expiry'      => 'required|string',
            'cvv'         => 'required|string',
            'pin'         => 'required|string',
            'investor_id' => 'nullable|string',
        ]);

        $baseUrl   = config('rexpay.base_url');
        $clientId  = config('rexpay.client_id');
        $secretKey = config('rexpay.secret_key');
        $reference = 'OFFER_' . strtoupper(uniqid()) . '_' . time();
        $chnValue  = $request->input('chn') ?: $request->input('csc');
        $userId    = $request->input('investor_id') ?? $chnValue ?? $request->user()->email;

        $createPaymentPayload = [
            'reference'   => $reference,
            'userId'      => $userId,
            'amount'      => round((float) $request->input('amount'), 2),
            'currency'    => 'NGN',
            'callbackUrl' => config('rexpay.callback_url', ''),
            'metadata'    => [
                'email' => $request->user()->email,
            ],
        ];

        Log::info('RexPay card createPayment request', $createPaymentPayload);

        $paymentRes = Http::withBasicAuth($clientId, $secretKey)
            ->post("{$baseUrl}/api/pgs/payment/v2/createPayment", $createPaymentPayload);

        $paymentBody = $paymentRes->json();

        if (!$paymentRes->successful()) {
            Log::error('RexPay card createPayment failed', [
                'status'    => $paymentRes->status(),
                'body'      => $paymentBody,
                'reference' => $reference,
            ]);
            return $this->error(
                data_get($paymentBody, 'responseMessage') ?? data_get($paymentBody, 'message') ?? 'Failed to create payment.',
                422
            );
        }

        Log::info('RexPay card createPayment', ['status' => $paymentRes->status(), 'body' => $paymentBody]);

        $paymentUrlReference = data_get($paymentBody, 'paymentUrlReference');

        $chargePayload = [
            'reference'   => $reference,
            'amount'      => (string) round((float) $request->input('amount'), 2),
            'customerId'  => data_get($paymentBody, 'clientId') ?? $userId,
            'currency' => 'NGN',
            'cardDetails' => [
                'authDataVersion' => '1',
                'pan'             => $request->input('pan'),
                'expiryDate'      => str_replace('/', '', $request->input('expiry')),
                'cvv2'            => $request->input('cvv'),
                'pin'             => $request->input('pin'),
            ],
        ];

        Log::info('RexPay chargeCard payload (non-sensitive)', ['chargePayload' => array_merge($chargePayload, ['cardDetails' => ['authDataVersion' => '1', 'pan' => $request->input('pan') . substr($request->input('pan'), -4), 'expiryDate' => $chargePayload['cardDetails']['expiryDate'], 'cvv2' => $request->input('cvv'), 'pin' => $request->input('pin')]])]);

        $publicKey = $this->resolvePublicKey();
        if (!$publicKey) {
            return $this->error('Payment configuration error.', 500);
        }

        $pgp = new RexPayPgpService();

        try {

            // $myPublicKeyPath = config('rexpay.my_public_key_path');
            // $myPublicKeyContent = file_get_contents($myPublicKeyPath);

            // Log::info('RexPay inserting public key', ['clientId' => $clientId, 'publicKeyPath' => $myPublicKeyContent]);

            // $insertPublicKeyRes = Http::withBasicAuth($clientId, $secretKey)
            //     ->post("{$baseUrl}/api/pgs/clients/v1/publicKey", ['clientId' => $clientId, 'publicKey' => $myPublicKeyContent]);
            // $insertPubRes = $insertPublicKeyRes->json();
            // Log::info('Insert public key', ['status' => $insertPublicKeyRes->status(), 'body' => $insertPubRes]);


            // return false;



            $encryptedRequest = $pgp->encrypt(json_encode($chargePayload), $publicKey);
        } catch (\Exception $e) {
            Log::error('RexPay PGP encrypt failed', ['error' => $e->getMessage()]);
            return $this->error('Card encryption failed. Please try again.', 500);
        }


        Log::info('RexPay chargeCard encrypted payload', ['reference' => $reference, 'encryptedRequest' => $encryptedRequest]);

        $chargeRes  = Http::withBasicAuth($clientId, $secretKey)
            ->post("{$baseUrl}/api/cps/v1/chargeCard", ['encryptedRequest' => $encryptedRequest]);
        $chargeBody = $chargeRes->json();
        Log::info('RexPay chargeCard', ['status' => $chargeRes->status(), 'body' => $chargeBody]);

        $encryptedResponse = data_get($chargeBody, 'encryptedResponse');
        if (!$encryptedResponse) {
            return $this->error(
                data_get($chargeBody, 'responseMessage') ?? data_get($chargeBody, 'message') ?? 'Card charge failed.',
                422
            );
        }

        $privateKeyPath = config('rexpay.client_private_key_path');
        $passphrase     = config('rexpay.client_passphrase', '');

        if (!file_exists($privateKeyPath)) {
            Log::error('RexPay client private key not found', ['path' => $privateKeyPath]);
            return $this->error('Payment configuration error.', 500);
        }

        try {
            $decrypted = $pgp->decrypt($encryptedResponse, file_get_contents($privateKeyPath), $passphrase);
            $result    = json_decode($decrypted, true) ?? [];
        } catch (\Exception $e) {
            Log::error('RexPay PGP decrypt failed', ['error' => $e->getMessage()]);
            return $this->error('Card response decryption failed.', 500);
        }

        $responseCode = $result['responseCode'] ?? data_get($result, 'data.responseCode');
        $paymentId    = $result['paymentId']            ?? data_get($result, 'data.paymentId')
            ?? $result['paymentUrlReference'] ?? data_get($result, 'data.paymentUrlReference');

        Log::info('RexPay chargeCard responseCode', ['reference' => $reference, 'responseCode' => $responseCode]);

        if ($responseCode === '00') {
            // Immediate success — finalize subscription
            return $this->finalizeCardSubscription($request, $reference);
        } elseif (in_array($responseCode, ['T0', 'TO'])) {
            // OTP required
            if (!$paymentId) {
                Log::error('RexPay chargeCard TO missing paymentUrlReference', ['result' => $result]);
                return $this->error($result['responseMessage'] ?? 'Card charge failed. Please try again.', 422);
            }

            return response()->json([
                'status'     => 'otp_required',
                'reference'  => $reference,
                'payment_id' => $paymentId,
                'message'    => 'Please enter the OTP sent to your phone.',
            ]);
        } elseif (in_array($responseCode, ['S0', 'SO'])) {
            // 3DS redirect required
            return response()->json([
                'status'       => 'redirect_required',
                'reference'    => $reference,
                'payment_id'   => $paymentId,
                'redirect_url' => $result['redirectUrl'] ?? data_get($result, 'data.redirectUrl'),
                'method'       => $result['method'] ?? 'GET',
            ]);
        } else {
            Log::error('RexPay chargeCard unexpected responseCode', ['reference' => $reference, 'result' => $result]);
            return $this->error(
                $result['responseMessage'] ?? data_get($result, 'message', 'Card charge failed. Please try again.'),
                422
            );
        }
    }

    public function rexpayAuthorize(Request $request)
    {
        $request->validate([
            'reference'  => 'required|string',
            'payment_id' => 'required|string',
            'otp'        => 'required|string',
            'offer_id'   => 'required|string',
            'units'      => 'required|integer|min:1',
            'chn'        => 'nullable|string',
            'csc'        => 'nullable|string',
            'broker_id'  => 'nullable|string',
        ]);

        $baseUrl        = config('rexpay.base_url');
        $clientId       = config('rexpay.client_id');
        $secretKey      = config('rexpay.secret_key');
        $privateKeyPath = config('rexpay.client_private_key_path');
        $passphrase     = config('rexpay.client_passphrase', '');

        $publicKey = $this->resolvePublicKey();
        if (!$publicKey || !file_exists($privateKeyPath)) {
            return $this->error('Payment configuration error.', 500);
        }

        $pgp = new RexPayPgpService();

        try {
            $encryptedRequest = $pgp->encrypt(
                json_encode([
                    'paymentId' => $request->input('payment_id'),
                    'otp'       => $request->input('otp'),
                ]),
                $publicKey
            );
        } catch (\Exception $e) {
            Log::error('RexPay authorize encrypt failed', ['error' => $e->getMessage()]);
            return $this->error('Encryption failed.', 500);
        }

        $authRes  = Http::withBasicAuth($clientId, $secretKey)
            ->post("{$baseUrl}/api/cps/v1/authorizeTransaction", ['encryptedRequest' => $encryptedRequest]);
        $authBody = $authRes->json();
        Log::info('RexPay authorize', ['status' => $authRes->status(), 'body' => $authBody]);

        $encryptedResponse = data_get($authBody, 'encryptedResponse');
        if (!$encryptedResponse) {
            return $this->error(data_get($authBody, 'message') ?? 'Authorization failed.', 422);
        }

        try {
            $decrypted = $pgp->decrypt($encryptedResponse, file_get_contents($privateKeyPath), $passphrase);
            $result    = json_decode($decrypted, true) ?? [];
        } catch (\Exception $e) {
            Log::error('RexPay authorize decrypt failed', ['error' => $e->getMessage()]);
            return $this->error('Response decryption failed.', 500);
        }

        $responseCode = $result['responseCode'] ?? data_get($result, 'data.responseCode');

        if ($responseCode !== '00') {
            return $this->error($result['responseMessage'] ?? 'Authorization failed.', 422);
        }

        // Step 5: Get Transaction Status
        try {
            $encryptedStatusReq = $pgp->encrypt(
                json_encode(['paymentId' => $request->input('payment_id')]),
                $publicKey
            );

            $statusRes  = Http::withBasicAuth($clientId, $secretKey)
                ->post("{$baseUrl}/api/cps/v1/getTransactionStatus", [
                    'encryptedRequest' => $encryptedStatusReq,
                ]);
            $statusBody = $statusRes->json();

            $encryptedStatusResp = data_get($statusBody, 'encryptedResponse');

            if ($encryptedStatusResp) {
                $decryptedStatus = $pgp->decrypt($encryptedStatusResp, file_get_contents($privateKeyPath), $passphrase);
                $statusResult    = json_decode($decryptedStatus, true) ?? [];
                $statusCode      = $statusResult['responseCode'] ?? data_get($statusResult, 'data.responseCode');

                Log::info('RexPay getTransactionStatus', [
                    'payment_id'   => $request->input('payment_id'),
                    'responseCode' => $statusCode,
                ]);

                if ($statusCode !== '00') {
                    return $this->error(
                        $statusResult['responseMessage'] ?? 'Transaction status check failed.',
                        422
                    );
                }
            }
        } catch (\Exception $e) {
            Log::warning('RexPay getTransactionStatus skipped', ['error' => $e->getMessage()]);
        }

        return $this->finalizeCardSubscription($request, $request->input('reference'));
    }

    private function resolvePublicKey(): ?string
    {
        // $inline = config('rexpay.pgp_public_key');
        // if ($inline) {
        //     return $inline;
        // }

        $path = config('rexpay.pgp_public_key_path');
        if (!file_exists($path)) {
            Log::error('RexPay PGP public key not found', ['path' => $path]);
            return null;
        }

        return file_get_contents($path);
    }

    private function sanitizeNgxString(?string $value): string
    {
        return trim(preg_replace("/[^a-zA-Z.\-' ]/", '', $value ?? ''));
    }

    private function refundPaystackIfApplicable(string $reference): void
    {
        if (!str_starts_with($reference, 'OFFER_PS_')) {
            return;
        }

        try {
            $result = $this->paystack->refundTransaction($reference);
            Log::info('Paystack refund issued', ['reference' => $reference, 'result' => $result]);
        } catch (\Throwable $e) {
            Log::error('Paystack refund failed', ['reference' => $reference, 'error' => $e->getMessage()]);
        }
    }

    private function finalizeCardSubscription(Request $request, string $reference): \Illuminate\Http\JsonResponse
    {
        $borrower      = $request->user()->load(['nextOfKin', 'businessApplication']);
        $nok           = $borrower->nextOfKin;
        $biz           = $borrower->businessApplication;
        $nokName       = trim(($nok?->first_name ?? '') . ' ' . ($nok?->last_name ?? ''));
        $state         = $this->sanitizeNgxString($borrower->state ?? $biz?->state);
        $lga           = $this->sanitizeNgxString($borrower->city);
        $dob           = \Carbon\Carbon::parse($borrower->dob)->format('d-m-Y');
        $bankAccountNo = config('ngx.test_bank_account_number', '0236763310');

        Log::info('NGX finalize card subscription fields', [
            'reference'   => $reference,
            'state_raw'   => $borrower->state ?? $biz?->state,
            'state_clean' => $state,
            'lga_raw'     => $borrower->city,
            'lga_clean'   => $lga,
        ]);

        $missing = [];
        if (empty($state))         $missing[] = 'State';
        if (empty($lga))           $missing[] = 'LGA';
        if (empty($borrower->bvn)) $missing[] = 'BVN';
        if (empty($borrower->nin)) $missing[] = 'NIN';
        if (empty($nokName))       $missing[] = 'Next of Kin Name';

        if (!empty($missing)) {
            Log::warning('NGX finalize card subscription missing fields — refunding', [
                'reference' => $reference,
                'missing'   => $missing,
            ]);
            $this->refundPaystackIfApplicable($reference);
            return $this->error(
                'Subscription failed — profile incomplete: ' . implode(', ', $missing) . '. Your payment has been refunded. Please complete your profile and try again.',
                422
            );
        }

        $payload = [
            'investor' => [
                'bvn'               => $borrower->bvn,
                'firstName'         => $borrower->first_name,
                'lastName'          => $borrower->last_name,
                'dateOfBirth'       => $dob,
                'address'           => $borrower->address,
                'nationality'       => 'Nigerian',
                'state'             => $state,
                'lga'               => $lga,
                'phoneNumber'       => $borrower->phone,
                'email'             => $borrower->email,
                'gender'            => $borrower->gender ? strtoupper($borrower->gender) : null,
                'maidenName'        => $borrower->maiden_name,
                'nextOfKinName'     => $nokName,
                'nextOfKinPhone'    => $nok?->phone,
                'nin'               => $borrower->nin,
                'enrollmentBank'    => config('ngx.test_bank_code', '044'),
                'maritalStatus'     => $borrower->marital_status ?? 'SINGLE',
                'type'              => 'INDIVIDUAL',
                'bankAccountNumber' => config('ngx.test_bank_account_number', '0236763310'),
                'bankCode'          => config('ngx.test_bank_code', '044'),
            ],
            'subscribe' => [
                'offerId'               => $request->input('offer_id'),
                'numberOfShares'        => (int) $request->input('units'),
                'subscriptionReference' => $reference,
            ],
            'brokerageInformation' => [
                'isExisting' => (bool) $request->input('is_existing_investor', false),
                'brokerId'   => $request->input('broker_id'),
                'chn'        => $request->input('chn') ?: $request->input('csc'),
            ],
        ];

        $offerName  = $this->ngx->lookupOfferName($request->input('offer_id'));
        $brokerName = $request->input('broker_id') ? $this->ngx->lookupBrokerName($request->input('broker_id')) : null;

        $result     = $this->ngx->subscribe($payload);
        $investorId = data_get($result, 'data.investor.id');
        $success    = ($result['status'] ?? '') !== 'error' && !($result['mock'] ?? false);

        if (!$success) {
            Log::warning('NGX card subscription API failed — refunding', [
                'reference' => $reference,
                'message'   => $result['message'] ?? null,
                'mocked'    => $result['mock'] ?? false,
                'response'  => $result,
            ]);

            $this->refundPaystackIfApplicable($reference);

            return $this->error(
                ($result['mock'] ?? false)
                    ? 'The subscription service is temporarily unavailable. Your payment has been refunded. Please try again later.'
                    : ($result['message'] ?? 'Subscription failed. Your payment has been refunded.'),
                422
            );
        }

        Log::info('NGX card subscription API succeeded', [
            'reference'       => $reference,
            'investor_id'     => $investorId,
            'subscription_id' => data_get($result, 'data.subscription.id'),
        ]);

        $offerSubscription = OfferSubscription::create([
            'borrower_id'               => $borrower->id,
            'reference'                 => $reference,
            'offer_id'                  => $request->input('offer_id'),
            'offer_name'                => $offerName ?? data_get($result, 'data.subscription.offerName'),
            'units'                     => (int) $request->input('units'),
            'chn'                       => $request->input('chn') ?: $request->input('csc'),
            'broker_id'                 => $request->input('broker_id'),
            'broker_name'               => $brokerName ?? data_get($result, 'data.subscription.brokerName'),
            'payment_method'            => 'card',
            'ngx_investor_id'           => $investorId,
            'ngx_subscription_id'       => data_get($result, 'data.subscription.id'),
            'ngx_transaction_reference' => data_get($result, 'data.subscription.transactionReference'),
            'status'                    => 'success',
            'ngx_response'              => $result,
            'amount'                    => data_get($result, 'data.subscription.amount'),
            'unit_share_price'           => data_get($result, 'data.subscription.unitSharePrice'),
        ]);

        $isExisting = (bool) $request->input('is_existing_investor', false);
        $mailable   = $isExisting
            ? new OfferSubscriptionConfirmed($offerSubscription, $borrower)
            : new OfferSubscriptionPendingCscn($offerSubscription, $borrower);

        try {
            Mail::to($borrower->email)->send($mailable);
        } catch (\Throwable $e) {
            Log::error('Offer subscription email failed', [
                'reference' => $reference,
                'error'     => $e->getMessage(),
            ]);
        }

        return response()->json([
            'status'      => 'success',
            'message'     => 'Payment successful. Subscription confirmed.',
            'investor_id' => $investorId,
            'data'        => $result['data'] ?? null,
        ]);
    }

    public function subscribe(Request $request)
    {
        $request->validate([
            'offer_id'       => 'required|string',
            'units'          => 'required|integer|min:1',
            'chn'            => 'nullable|string',
            'csc'            => 'nullable|string',
            'payment_method' => 'required|string',
            'broker_id'      => 'required|string',
            'amount'         => 'required_if:payment_method,wallet|nullable|numeric|min:0',
        ]);

        $borrower = $request->user()->load(['nextOfKin', 'businessApplication']);
        $nok      = $borrower->nextOfKin;
        $biz      = $borrower->businessApplication;

        $bankAccountNo  = config('ngx.test_bank_account_number', '0236763310');
        $bankCode       = config('ngx.test_bank_code', '044');

        $nokName = trim(($nok?->first_name ?? '') . ' ' . ($nok?->last_name ?? ''));
        $state   = $this->sanitizeNgxString($borrower->state ?? $biz?->state);

        $missing = [];
        if (empty($borrower->bvn))     $missing[] = 'BVN';
        if (empty($borrower->nin))     $missing[] = 'NIN';
        if (empty($borrower->dob))     $missing[] = 'Date of Birth';
        if (empty($borrower->address)) $missing[] = 'Address';
        if (empty($state))             $missing[] = 'State';
        if (empty($borrower->city))    $missing[] = 'LGA';
        if (empty($nokName))           $missing[] = 'Next of Kin Name';
        if (empty($nok?->phone))       $missing[] = 'Next of Kin Phone';
        if (empty($bankAccountNo))     $missing[] = 'Bank Account Number';

        if (!empty($missing)) {
            return $this->error(
                'Your profile is incomplete. Please update the following before subscribing: ' . implode(', ', $missing),
                422
            );
        }

        if ($request->input('payment_method') === 'wallet') {
            $amount           = (float) $request->input('amount');
            $availableBalance = (float) Savings::where('borrower_id', $borrower->id)->sum('available_balance');

            if ($amount > $availableBalance) {
                return $this->error(
                    'Insufficient RexMFB balance. Your balance is ₦' .
                        number_format($availableBalance, 2) .
                        ' but this investment requires ₦' .
                        number_format($amount, 2) . '.',
                    422
                );
            }
        }

        $dob      = \Carbon\Carbon::parse($borrower->dob)->format('d-m-Y');
        $chnValue = $request->input('chn') ?: $request->input('csc');

        $reference = 'OFFER_' . strtoupper(uniqid()) . '_' . time();

        $payload = [
            'investor' => [
                'bvn'               => $borrower->bvn,
                'firstName'         => $borrower->first_name,
                'lastName'          => $borrower->last_name,
                'dateOfBirth'       => $dob,
                'address'           => $borrower->address,
                'nationality'       => 'Nigerian',
                'state'             => $state,
                'lga'               => $this->sanitizeNgxString($borrower->city),
                'phoneNumber'       => $borrower->phone,
                'email'             => $borrower->email,
                'gender'            => $borrower->gender ? strtoupper($borrower->gender) : null,
                'maidenName'        => $borrower->maiden_name,
                'nextOfKinName'     => $nokName,
                'nextOfKinPhone'    => $nok->phone,
                'nin'               => $borrower->nin,
                'enrollmentBank'    => (string) $bankCode,
                'maritalStatus'     => $borrower->marital_status ?? 'SINGLE',
                'type'              => 'INDIVIDUAL',
                'bankAccountNumber' => $bankAccountNo,
                'bankCode'          => (string) $bankCode,
            ],
            'subscribe' => [
                'offerId'               => $request->input('offer_id'),
                'numberOfShares'        => (int) $request->input('units'),
                'subscriptionReference' => $reference,
            ],
            'brokerageInformation' => [
                'isExisting' => (bool) $request->input('is_existing_investor', false),
                'brokerId'   => $request->input('broker_id'),
                'chn'        => $chnValue,
            ],
        ];

        Log::info('Offer subscription attempt', [
            'borrower_id'    => $borrower->id,
            'borrower_email' => $borrower->email,
            'offer_id'       => $payload['subscribe']['offerId'],
            'units'          => $payload['subscribe']['numberOfShares'],
            'broker_id'      => $request->input('broker_id'),
            'is_existing'    => $payload['brokerageInformation']['isExisting'],
            'reference'      => $reference,
        ]);

        $offerName  = $this->ngx->lookupOfferName($payload['subscribe']['offerId']);
        $brokerName = $payload['brokerageInformation']['brokerId']
            ? $this->ngx->lookupBrokerName($payload['brokerageInformation']['brokerId'])
            : null;

        $result  = $this->ngx->subscribe($payload);
        $success = ($result['status'] ?? '') !== 'error' && !($result['mock'] ?? false);

        $logContext = [
            'borrower_id'    => $borrower->id,
            'borrower_email' => $borrower->email,
            'offer_id'       => $payload['subscribe']['offerId'],
            'units'          => $payload['subscribe']['numberOfShares'],
            'broker_id'      => $payload['brokerageInformation']['brokerId'],
            'reference'      => $reference,
            'ngx_message'    => data_get($result, 'message') ?? data_get($result, 'data.message'),
        ];

        if (!$success) {
            Log::channel('offers')->warning('NGX subscription API failed — wallet not charged', array_merge($logContext, [
                'response' => $result,
                'mocked'   => $result['mock'] ?? false,
            ]));

            return $this->error(
                ($result['mock'] ?? false)
                    ? 'The subscription service is temporarily unavailable. Your account has not been charged. Please try again later.'
                    : ($result['message'] ?? 'Subscription failed.'),
                422
            );
        }

        Log::channel('offers')->info('NGX subscription API succeeded', array_merge($logContext, [
            'subscription_id' => data_get($result, 'data.subscription.id') ?? data_get($result, 'data.id'),
            'investor_id'     => data_get($result, 'data.investor.id'),
        ]));

        $paymentMethod = $request->input('payment_method');

        $offerSubscription = OfferSubscription::create([
            'borrower_id'               => $borrower->id,
            'reference'                 => $reference,
            'offer_id'                  => $payload['subscribe']['offerId'],
            'offer_name'                => $offerName ?? data_get($result, 'data.subscription.offerName'),
            'units'                     => $payload['subscribe']['numberOfShares'],
            'chn'                       => $payload['brokerageInformation']['chn'],
            'broker_id'                 => $payload['brokerageInformation']['brokerId'],
            'broker_name'               => $brokerName ?? data_get($result, 'data.subscription.brokerName'),
            'payment_method'            => $paymentMethod,
            'ngx_investor_id'           => data_get($result, 'data.investor.id'),
            'ngx_subscription_id'       => data_get($result, 'data.subscription.id'),
            'ngx_transaction_reference' => data_get($result, 'data.subscription.transactionReference'),
            'status'                    => 'success',
            'ngx_response'              => $result,
            'amount'                    => data_get($result, 'data.subscription.amount'),
            'unit_share_price'           => data_get($result, 'data.subscription.unitSharePrice'),
        ]);

        if ($paymentMethod === 'wallet') {
            $savings = Savings::where('borrower_id', $borrower->id)->first();
            $offerGl = (int) AccountGlMapping::withoutGlobalScope(CompanyScope::class)
                ->where('product_type', 'offer_subscription')
                ->where('product_id', 0)
                ->where('company_id', $savings?->company_id)
                ->value('control_gl');

            if ($savings && $offerGl) {
                $ledgerRef = 'OFFER-SUB-' . $offerSubscription->id;
                $narration = 'Offer subscription - ' . ($offerName ?? $payload['subscribe']['offerId']);

                app(SavingsLedgerService::class)->postBatch([[
                    'savings_id'        => $savings->id,
                    'borrower_id'       => $borrower->id,
                    'direction'         => 'debit',
                    'amount'            => (float) $request->input('amount'),
                    'second_leg_coa_id' => $offerGl,
                    'transaction_date'  => now()->toDateString(),
                    'description'       => $narration,
                    'narration'         => $narration,
                    'reference'         => $ledgerRef,
                    'company_id'        => $savings->company_id,
                    'branch_id'         => $savings->branch_id,
                    'link_id'           => $offerSubscription->id,
                    'link_type'         => 'OfferSubscription',
                    'apply_holds'       => false,
                ]], [
                    'batch_ref' => $ledgerRef,
                    'now'       => now()->toDateTimeString(),
                ]);
            } else {
                Log::warning('Offer subscription wallet deduction skipped — GL not configured', [
                    'reference'    => $reference,
                    'has_savings'  => (bool) $savings,
                    'offer_gl_set' => (bool) $offerGl,
                ]);
            }
        }

        $isExisting = $payload['brokerageInformation']['isExisting'] ?? false;
        $mailable   = $isExisting
            ? new OfferSubscriptionConfirmed($offerSubscription, $borrower)
            : new OfferSubscriptionPendingCscn($offerSubscription, $borrower);

        try {
            Mail::to($borrower->email)->send($mailable);
        } catch (\Throwable $e) {
            Log::error('Offer subscription email failed', [
                'reference' => $reference,
                'error'     => $e->getMessage(),
            ]);
        }

        return $this->success($result['data'] ?? $result, 'Subscription submitted successfully');
    }
}

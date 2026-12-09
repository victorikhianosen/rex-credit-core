<?php

namespace App\Services\Bills\Providers;

use App\Services\Bills\BillsProviderInterface;
use App\Models\BillProvider;
use Illuminate\Support\Facades\Log;

class BuyPowerAdapter implements BillsProviderInterface
{
    // Minimum wallet balance (₦) required before attempting any vend.
    // Prevents hard failures when the B2B wallet is near-empty.
    private const MIN_BALANCE_THRESHOLD = 500;

    // ── HTTP helpers ─────────────────────────────────────────────────────────

    private function baseUrl(): string
    {
        return rtrim(config('services.buypower.base_url'), '/');
    }

    private function headers(): array
    {
        return [
            'Content-Type: application/json',
            'Authorization: Bearer ' . config('services.buypower.token'),
        ];
    }

    private function get(string $endpoint): array
    {
        $url  = $this->baseUrl() . $endpoint;
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'GET',
            CURLOPT_HTTPHEADER     => $this->headers(),
        ]);

        $response = curl_exec($curl);
        $errno    = curl_errno($curl);
        curl_close($curl);

        if ($errno) {
            Log::error('BuyPowerAdapter: GET curl error', [
            'headers' => $this->headers(), 
            'url' => $url,
            'response' => $response]);
            return [];
        }

        return json_decode($response, true) ?? [];
    }

    private function post(string $endpoint, array $payload): array
    {
        $url  = $this->baseUrl() . $endpoint;
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $this->headers(),
        ]);

        $response = curl_exec($curl);
        $errno    = curl_errno($curl);
        curl_close($curl);

        if ($errno) {
            Log::error('BuyPowerAdapter: POST curl error', ['url' => $url, 
            'response' => $response, 
            'headers' => $this->headers(),
            'payload' => $payload]);
            return [];
        }

        return json_decode($response, true) ?? [];
    }

    // ── Balance ──────────────────────────────────────────────────────────────

    /**
     * Fetch the B2B wallet balance from BuyPower.
     * Returns: ['status' => 'success'|'error', 'balance' => float, 'message' => string]
     */
    public function balance(): array
    {
        $provider = $this->resolveLocalProvider();

        if (!$provider) {
            return [
                'status' => 'error',
                'balance' => 0,
                'balance_with_provider' => 0,
                'message' => 'BuyPower provider record not found in local database.',
                'raw' => null,
            ];
        }

        $res = $this->get('/wallet/balance');
        $providerBalance = $this->extractProviderBalance($res);

        if ($providerBalance === null) {
            Log::warning('BuyPowerAdapter: unable to extract wallet balance from response', [
                'provider_id' => $provider->id,
                'response' => $res,
            ]);

            return [
                'status' => 'error',
                'balance' => (float) ($provider->balance ?? 0),
                'balance_with_provider' => (float) ($provider->balance_with_provider ?? 0),
                'message' => 'Unable to read BuyPower wallet balance from provider response.',
                'raw' => $res,
            ];
        }

        $provider->forceFill([
            'balance_with_provider' => $providerBalance,
        ])->save();

        return [
            'status' => 'success',
            'balance' => (float) ($provider->balance ?? 0),
            'balance_with_provider' => $providerBalance,
            'message' => 'Balance retrieved successfully from BuyPower.',
            'raw' => [
                'id' => $provider->id,
                'name' => $provider->name,
                'display_name' => $provider->display_name,
                'status' => $provider->status,
                'provider_response' => $res,
            ],
        ];
    }

    private function extractProviderBalance(array $payload): ?float
    {
        foreach ($this->balanceCandidatePaths() as $path) {
            $value = $this->valueAtPath($payload, $path);

            if (($numeric = $this->numericMoneyValue($value)) !== null) {
                return $numeric;
            }
        }

        return $this->findBalanceValueByKey($payload);
    }

    private function balanceCandidatePaths(): array
    {
        return [
            ['balance'],
            ['walletBalance'],
            ['wallet_balance'],
            ['availableBalance'],
            ['available_balance'],
            ['currentBalance'],
            ['current_balance'],
            ['balance', 'amount'],
            ['data', 'balance'],
            ['data', 'balance', 'amount'],
            ['data', 'walletBalance'],
            ['data', 'wallet_balance'],
            ['data', 'availableBalance'],
            ['data', 'available_balance'],
            ['data', 'currentBalance'],
            ['data', 'current_balance'],
            ['data', 'wallet', 'balance'],
            ['data', 'wallet', 'availableBalance'],
            ['data', 'wallet', 'available_balance'],
            ['wallet', 'balance'],
            ['wallet', 'balance', 'amount'],
            ['wallet', 'availableBalance'],
            ['wallet', 'available_balance'],
        ];
    }

    private function valueAtPath(array $payload, array $path): mixed
    {
        $value = $payload;

        foreach ($path as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return null;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    private function findBalanceValueByKey(array $payload): ?float
    {
        foreach ($payload as $key => $value) {
            if (is_string($key) && str_contains(strtolower($key), 'balance')) {
                if (($numeric = $this->numericMoneyValue($value)) !== null) {
                    return $numeric;
                }
            }

            if (is_array($value) && ($numeric = $this->findBalanceValueByKey($value)) !== null) {
                return $numeric;
            }
        }

        return null;
    }

    private function numericMoneyValue(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $normalized = preg_replace('/[^\d.\-]/', '', $value);

        if ($normalized === '' || ! is_numeric($normalized)) {
            return null;
        }

        return (float) $normalized;
    }

    /**
     * Check wallet balance and throw if below threshold + requested amount.
     * Call this before every vend operation.
     */
    private function guardBalance(float $amount): void
    {
        $result = $this->balance();

        if ($result['status'] !== 'success') {
            Log::warning('BuyPowerAdapter: balance check failed — proceeding anyway', $result);
            return; // non-fatal: don't block the vend if balance endpoint fails
        }

        $walletBalance = $result['balance_with_provider'] ?? $result['balance'];
        $required      = $amount + self::MIN_BALANCE_THRESHOLD;
 
        Log::info('BuyPowerAdapter: balance guard', [
            'wallet_balance' => $walletBalance,
            'amount'         => $amount,
            'required'       => $required,
        ]);

        if (app()->isProduction() && $walletBalance < $required) {
            throw new \RuntimeException(
                "BuyPower wallet balance (₦" . number_format($walletBalance, 2) . ") is insufficient for this transaction."
            );
        }
    }

    private function resolveLocalProvider(): ?BillProvider
    {
        $providerName = config('bills.default', 'buypower');

        return BillProvider::query()
            ->where(function ($query) use ($providerName) {
                $query->where('name', $providerName)
                    ->orWhere('name', 'buypower')
                    ->orWhere('display_name', 'BuyPower');
            })
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->first();
    }

    // ── Airtime ──────────────────────────────────────────────────────────────

    /**
     * Buy airtime via BuyPower.
     * Payload: phone, network (MTN|AIRTEL|GLO|ETISALAT), amount, [order_id], [email], [name]
     */
    public function buy_airtime(array $payload): array
    {
        return $this->airtime($payload);
    }

    public function airtime(array $payload): array
    {
        $amount  = (float) ($payload['amount'] ?? 0);
        $network = strtoupper($payload['network'] ?? $payload['disco'] ?? '');
        $phone   = $payload['phone'] ?? '';

        $this->guardBalance($amount);

        $body = [
            'orderId'     => $payload['order_id'] ?? ('WA-AIR-' . time() . rand(10, 99)),
            'meter'       => $phone,
            'disco'       => $network,
            'phone'       => $phone,
            'paymentType' => 'ONLINE',
            'vendType'    => 'PREPAID',
            'vertical'    => 'VTU',
            'amount'      => $amount,
        ];

        if (! empty($payload['email'])) $body['email'] = $payload['email'];
        if (! empty($payload['name']))  $body['name']  = $payload['name'];

        if (! app()->isProduction()) {
            return [
                'status'             => '2000',
                'response'           => 'Success',
                'message'            => 'Airtime purchase successful (simulated)',
                'amount'             => (float) $amount,
                'referenceNumber'    => (string) $body['orderId'],
                'customer_reference' => (string) $body['orderId'],
                'units'              => null,
                'token'              => null,
                'disco'              => (string) $network,
                'raw'                => null,
            ];
        }

        Log::info('BuyPowerAdapter: buy_airtime request', ['body' => $body]);

        $res = $this->post('/vend?strict=1', $body);

        if (isset($res['status']) && $res['status'] !== '2000') {
            $bpStatus = (string) $res['status'];

            // 201x codes mean BuyPower queued the vend — it may still complete.
            // Do NOT fall back or the customer gets double airtime.
            if (str_starts_with($bpStatus, '20')) {
                Log::warning('BuyPowerAdapter: buy_airtime pending/queued — skipping fallback to avoid double-vend', ['response' => $res]);
            } else {
                Log::warning('BuyPowerAdapter: buy_airtime failed — falling back to Topupbox', ['response' => $res]);
                $ress    = (new TopupboxAdapter())->buy_airtime($payload);
                $tbStatus = (string) ($ress['status'] ?? '');

                // Topupbox returns a flat response shape; map it explicitly rather than
                // running it through normalizeVendResponse which expects BuyPower's nested structure.
                if ($tbStatus === '2000' || strtolower($tbStatus) === 'success') {
                    return [
                        'status'             => '2000',
                        'response'           => 'Success',
                        'message'            => (string) ($ress['message'] ?? 'Airtime purchase successful'),
                        'amount'             => isset($ress['amount']) ? (float) $ress['amount'] : null,
                        'referenceNumber'    => (string) ($ress['referenceNumber'] ?? $ress['confirmationCode'] ?? $body['orderId']),
                        'customer_reference' => (string) ($ress['customer_reference'] ?? $ress['referenceNumber'] ?? $body['orderId']),
                        'units'              => null,
                        'token'              => null,
                        'disco'              => $network,
                        'raw'                => $ress,
                    ];
                }

                return [
                    'status'   => 'error',
                    'response' => 'Failed',
                    'message'  => (string) ($ress['message'] ?? 'Airtime purchase failed'),
                    'raw'      => $ress,
                ];
            }
        }

        Log::info('BuyPowerAdapter: buy_airtime response', ['response' => $res]);

        return $this->normalizeVendResponse($res, $body['orderId'], 'airtime');
    }

    // ── Data ─────────────────────────────────────────────────────────────────

    /**
     * Buy data via BuyPower.
     * Payload: phone, network (MTN|AIRTEL|GLO|ETISALAT), amount, tariff_class/plan_code/tariffTypeId, [order_id], [email], [name]
     *
     * tariff_class examples: TMSIE20 (MTN 1GB), AIRDATA1GB, etc.
     * Call get_data_plans($network) to fetch available plan codes.
     */
    public function data(array $payload): array
    {
        $amount      = (float) ($payload['amount'] ?? 0);
        $network     = strtoupper($payload['network'] ?? $payload['disco'] ?? '');
        $phone       = $payload['phone'] ?? '';
        $tariffClass = $payload['tariff_class']
            ?? $payload['plan_code']
            ?? $payload['tariffTypeId']
            ?? $payload['data_plan']
            ?? '';

        $this->guardBalance($amount);

        $body = [
            'orderId'     => $payload['order_id'] ?? ('WA-DAT-' . time() . rand(10, 99)),
            'meter'       => $phone,
            'disco'       => $network,
            'phone'       => $phone,
            'paymentType' => 'B2B',
            'vendType'    => 'PREPAID',
            'vertical'    => 'DATA',
            'amount'      => (string) $amount,
        ];

        if ($tariffClass) $body['tariffClass'] = $tariffClass;
        if (! empty($payload['email'])) $body['email'] = $payload['email'];
        if (! empty($payload['name']))  $body['name']  = $payload['name'];

        if (! app()->isProduction()) {
            return [
                'status'             => '2000',
                'response'           => 'Success',
                'message'            => 'Data purchase successful (simulated)',
                'amount'             => (float) $amount,
                'referenceNumber'    => (string) $body['orderId'],
                'customer_reference' => (string) $body['orderId'],
                'units'              => null,
                'token'              => null,
                'disco'              => (string) $network,
                'raw'                => null,
            ];
        }

        Log::info('BuyPowerAdapter: buy_data request', ['body' => $body]);

        $res = $this->post('/vend', $body);

        Log::info('BuyPowerAdapter: buy_data response', ['response' => $res]);

        return $this->normalizeVendResponse($res, $body['orderId'], 'data');
    }

    // ── Cable TV ─────────────────────────────────────────────────────────────

    /**
     * Buy cable TV subscription via BuyPower.
     * Payload: smartcard_number, disco (DSTV|GOTV|STARTIMES), amount, phone,
     *          [tariff_class] (package code), [order_id], [email], [name],
     *          [smartcard_check] (pre-fetched name_lookup result to skip re-verification)
     */
    public function cable(array $payload): array
    {
        $amount      = (float) ($payload['amount'] ?? 0);
        $disco       = $this->normalizeTvProviderType($payload['disco'] ?? $payload['service_type'] ?? '');
        $smartcard   = $payload['smartcard_number'] ?? $payload['meter_number'] ?? $payload['account_number'] ?? '';
        $phone       = $payload['phone'] ?? '';
        $tariffClass = $payload['tariff_class'] ?? $payload['package_code'] ?? '';

        $cached = $payload['smartcard_check'] ?? null;
        if ($cached && ($cached['error'] ?? true) === false && in_array($cached['responseCode'] ?? null, [100, '100'], true)) {
            $smartcardCheck = $cached;
            Log::info('BuyPowerAdapter: cable using cached smartcard check', ['smartcard' => $smartcard]);
        } else {
            $smartcardCheck = $this->checkSmartcard($smartcard, $disco);
            Log::info('BuyPowerAdapter: cable smartcard check response', ['response' => $smartcardCheck]);

            if (app()->isProduction() && (($smartcardCheck['error'] ?? true) === true || ! in_array($smartcardCheck['responseCode'] ?? null, [100, '100'], true))) {
                return [
                    'status'  => 'error',
                    'message' => $smartcardCheck['message'] ?? 'Smartcard verification failed',
                    'raw'     => $smartcardCheck,
                ];
            }
        }

        $this->guardBalance($amount);

        $body = [
            'orderId'     => $payload['order_id'] ?? ('WA-CAB-' . time() . rand(10, 99)),
            'meter'       => $smartcard,
            'disco'       => $disco,
            'phone'       => $phone,
            'paymentType' => 'ONLINE',
            'vendType'    => 'PREPAID',
            'vertical'    => 'TV',
            'amount'      => (string) $amount,
        ];

        if ($tariffClass) $body['tariffClass'] = $tariffClass;
        if (! empty($payload['email'])) $body['email'] = $payload['email'];
        if (! empty($payload['name']))  $body['name']  = $payload['name'];

        if (! app()->isProduction()) {
            return [
                'status'             => '2000',
                'response'           => 'Success',
                'message'            => 'Cable subscription successful (simulated)',
                'amount'             => (float) $amount,
                'referenceNumber'    => (string) $body['orderId'],
                'customer_reference' => (string) $body['orderId'],
                'units'              => null,
                'token'              => null,
                'disco'              => (string) $disco,
                'raw'                => null,
            ];
        }

        Log::info('BuyPowerAdapter: cable request', ['body' => $body]);

        $res = $this->post('/vend', $body);

        Log::info('BuyPowerAdapter: cable response', ['response' => $res]);

        return $this->normalizeVendResponse($res, $body['orderId'], 'cable');
    }

    // ── Electricity ───────────────────────────────────────────────────────────

    /**
     * Buy electricity via BuyPower.
     * Payload: meter_number, disco (AEDC|EKEDC|IKEDC|...), amount, phone,
     *          [meter_type] (PREPAID|POSTPAID), [order_id], [email]
     */
    public function buy_electricity(array $payload): array
    {
        $amount      = (float) ($payload['amount'] ?? 0);
        $meterNumber = $payload['meter_number'];
        $disco       = $this->normalizeElectricityDisco($payload['disco'] ?? $payload['service_type'] ?? '');
        $meterType   = strtoupper($payload['meter_type'] ?? 'PREPAID');

        $cached = $payload['meter_check'] ?? null;
        if ($cached && ($cached['error'] ?? true) === false && in_array($cached['responseCode'] ?? null, [100, '100'], true)) {
            $meterCheck = $cached;
            Log::info('BuyPowerAdapter: buy_electricity using cached meter check', ['meter' => $meterNumber]);
        } else {
            $meterCheck = $this->checkMeter($meterNumber, $disco, $meterType);
            Log::info('BuyPowerAdapter: buy_electricity meter check response', ['response' => $meterCheck]);

            //this will happen in production only, in dev/test we want to be able to simulate vends without valid meter numbers
            if (app()->isProduction() && (($meterCheck['error'] ?? true) === true || !in_array($meterCheck['responseCode'] ?? null, [100, '100'], true))) {
                return [
                    'status' => 'error',
                    'message' => $meterCheck['message'] ?? $meterCheck['responseMessage'] ?? 'Meter verification failed',
                    'raw' => $meterCheck,
                ];
            }
        }

        $this->guardBalance($amount);

        $body = [
            'orderId'     => $payload['order_id'] ?? ('WA-ELC-' . time() . rand(10, 99)),
            'meter'       => $meterNumber,
            'disco'       => $disco,
            'phone'       => $payload['phone'] ?? '',
            'paymentType' => 'ONLINE',
            'vendType'    => $meterType,
            'vertical'    => 'ELECTRICITY',
            'amount'      => (string) $amount,
        ];

        if (! empty($payload['email'])) $body['email'] = $payload['email'];
        if (! empty($payload['name']))  $body['name']  = $payload['name'];

        //if not productiotn, return fake success response for testing
        if (!app()->isProduction()) {
            return [
                'status'  => 'success',
                'message' => 'Electricity purchase successful (simulated response in non-production environment)',
                'data'    => [
                    'transaction_reference' => (string) $body['orderId'],
                    'order_id'              => (string) $body['orderId'],
                    'meter_number'          => (string) $meterNumber,
                    'disco'                 => (string) $disco,
                    'amount'                => (float)  $amount,
                    'token'                 => 'SIMULATED-TOKEN-123456',
                    'units'                 => (float)  42,
                    'customer_name'         => (string) ($payload['name'] ?? 'John Doe'),
                    'customer_address'      => '123 Main Street, Anytown, Nigeria',
                    'min_vend_amount'       => (float)  350,
                    'max_vend_amount'       => (float)  10000000,
                    'tariff_class'          => 'R1',
                    'response_time'         => now()->toDateTimeString(),
                ],
                'raw' => null,
            ];
        }  

        Log::info('BuyPowerAdapter: buy_electricity request', ['body' => $body]);

        $res = $this->post('/vend', $body);

        Log::info('BuyPowerAdapter: buy_electricity response', ['response' => $res]);

         

        if ($this->vendSucceeded($res)) {
            return [
                'status'  => 'success',
                'message' => 'Electricity purchase successful',
                'data'    => [
                    'transaction_reference' => (string) ($res['data']['id']           ?? $body['orderId']),
                    'order_id'              => (string) $body['orderId'],
                    'meter_number'          => (string) $meterNumber,
                    'disco'                 => (string) $disco,
                    'amount'                => (float)  $amount,
                    'token'                 => isset($res['data']['token'])            ? (string) $res['data']['token']            : null,
                    'units'                 => isset($res['data']['units'])            ? (float)  $res['data']['units']            : null,
                    'customer_name'         => isset($res['data']['name'])             ? (string) $res['data']['name']             : (isset($meterCheck['name'])         ? (string) $meterCheck['name']         : null),
                    'customer_address'      => isset($res['data']['address'])          ? (string) $res['data']['address']          : (isset($meterCheck['address'])      ? (string) $meterCheck['address']      : null),
                    'min_vend_amount'       => isset($meterCheck['minVendAmount'])     ? (float)  $meterCheck['minVendAmount']     : null,
                    'max_vend_amount'       => isset($meterCheck['maxVendAmount'])     ? (float)  $meterCheck['maxVendAmount']     : null,
                    'tariff_class'          => isset($res['data']['tariffClass'])      ? (string) $res['data']['tariffClass']      : (isset($meterCheck['tariffClass'])  ? (string) $meterCheck['tariffClass']  : null),
                    'response_time'         => now()->toDateTimeString(),
                ],
                'raw' => $res,
            ];
        }

        return [
            'status'  => 'error',
            'message' => $res['message'] ?? 'Electricity purchase failed',
            'raw'     => $res,
        ];
    }

    // ── Meter / smartcard verification ────────────────────────────────────────

    /**
     * Verify a meter number (electricity) or smartcard number (cable TV) and
     * return customer details. Works for both verticals — disco determines which:
     *   TV:          DSTV | GOTV | STARTIMES
     *   Electricity: AEDC | EKEDC | IKEDC | IBEDC | PHED | EEDC | JED | KEDCO | KAEDCO
     *
     * Payload: meter_number / smartcard_number / account_number, disco,
     *          [meter_type] (PREPAID|POSTPAID, electricity only)
     */
    public function name_lookup(array $payload): array
    {
        $rawDisco  = strtoupper(trim($payload['disco'] ?? $payload['service_type'] ?? ''));
        $meter     = $payload['meter_number'] ?? $payload['smartcard_number'] ?? $payload['account_number'] ?? '';
        $meterType = strtoupper($payload['meter_type'] ?? 'PREPAID');
        $isTV      = $this->isTvDisco($rawDisco);

        if ($isTV) {
            $disco    = $this->normalizeTvProviderType($rawDisco);
            $vertical = 'TV';
        } else {
            $disco    = $this->normalizeElectricityDisco($rawDisco);
            $vertical = 'ELECTRICITY';
        }

        if (! app()->isProduction()) {
            Log::info('BuyPowerAdapter: name_lookup (non-prod static)', [
                'meter' => $meter, 'disco' => $disco, 'vertical' => $vertical,
            ]);

            $base = [
                'customerName'    => (string) 'John Doe',
                'customerAddress' => (string) '123 Main Street, Anytown, Nigeria',
                'meterNumber'     => (string) $meter,
                'minimumAmount'   => (float) ($isTV ? 4400 : 350),
                'maximumAmount'   => (float) ($isTV ? 69000 : 10000000),
                'disco'           => (string) $disco,
                'vertical'        => (string) $vertical,
                'orderId'         => (string) 'TEST-ORDER-' . time(),
                'tariffClass'     => (string) ($isTV ? 'STANDARD' : 'R1'),
                'demandCategory'  => (string) 'NMD',
            ];

            if (! $isTV) {
                $base['meter_type'] = (string) $meterType;
            }

            return ['status' => 'success', 'data' => $base, 'raw' => null];
        }

        if ($isTV) {
            $res = $this->checkSmartcard($meter, $disco);
            Log::info('BuyPowerAdapter: name_lookup (TV) response', ['response' => $res]);
        } else {
            $res = $this->checkMeter($meter, $disco, $meterType);
            Log::info('BuyPowerAdapter: name_lookup (electricity) response', ['response' => $res]);
        }

        if (! empty($res) && ($res['error'] ?? true) === false && in_array($res['responseCode'] ?? null, [100, '100'], true)) {
            $data = [
                'customerName'    => isset($res['name'])           ? (string) $res['name']           : null,
                'customerAddress' => isset($res['address'])        ? (string) $res['address']        : null,
                'meterNumber'     => (string) ($res['meterNo']     ?? $meter),
                'minimumAmount'   => isset($res['minVendAmount'])  ? (float)  $res['minVendAmount']  : null,
                'maximumAmount'   => isset($res['maxVendAmount'])  ? (float)  $res['maxVendAmount']  : null,
                'disco'           => (string) $disco,
                'vertical'        => (string) $vertical,
                'orderId'         => isset($res['orderId'])        ? (string) $res['orderId']        : null,
                'tariffClass'     => isset($res['tariffClass'])    ? (string) $res['tariffClass']    : null,
                'demandCategory'  => isset($res['demandCategory']) ? (string) $res['demandCategory'] : null,
            ];

            if (! $isTV) {
                $data['meter_type'] = (string) $meterType;
            }

            return ['status' => 'success', 'data' => $data, 'raw' => $res];
        }

        return [
            'status'  => 'error',
            'message' => $res['message'] ?? ($isTV ? 'Smartcard verification failed' : 'Meter verification failed'),
            'raw'     => $res,
        ];
    }

    // ── Data plans ────────────────────────────────────────────────────────────

    /**
     * Return data plans for a network from the local data_plans.json file.
     * Network: MTN | AIRTEL | GLO | 9MOBILE (case-insensitive).
     *
     * Every plan is normalised to:
     *   id, name, description, price, tarrifTypeId
     */
    public function get_data_plans(string $network): array
    {
        $key  = strtolower(trim($network));
        $key  = ($key === 'etisalat') ? '9mobile' : $key;
        $path = public_path('data_plans.json');

        if (! file_exists($path)) {
            Log::error('BuyPowerAdapter: data_plans.json not found', ['path' => $path]);
            return ['status' => 'error', 'message' => 'Data plans file not found.', 'data' => []];
        }

        $all = json_decode(file_get_contents($path), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('BuyPowerAdapter: data_plans.json parse error', ['error' => json_last_error_msg()]);
            return ['status' => 'error', 'message' => 'Data plans file is malformed.', 'data' => []];
        }

        $raw = $all[$key]['data'] ?? null;
       

        if ($raw === null) {
            Log::warning('BuyPowerAdapter: no data plans for network', ['network' => $key]);
            return ['status' => 'error', 'message' => "No plans found for network '{$key}'.", 'data' => []];
        }


        $plans = array_map(fn(array $plan) => [
            'id'           => (string) ($plan['id']          ?? $plan['code'] ?? ''),
            'name'         => (string) ($plan['name']         ?? $plan['desc'] ?? ''),
            'description'  => (string) ($plan['description']  ?? $plan['desc'] ?? ''),
            'price'        => isset($plan['price']) ? (string) $plan['price'] : null,
            'tarrifTypeId' => (string) ($plan['tarrifTypeId'] ?? $plan['code'] ?? ''),
        ], $raw);
       

        return ['status' => 'success', 'data' => $plans];
    }

    public function data_plans(): array
    {
        return $this->get_data_plans('MTN');
    }

    // ── Requery ──────────────────────────────────────────────────────────────

    /**
     * Re-query a transaction by order ID.
     * Payload: order_id (or customer_reference)
     */
    public function requery(array $payload): array
    {
        $orderId = $payload['order_id'] ?? $payload['customer_reference'] ?? '';
        $res     = $this->get("/transaction/{$orderId}/query");

        Log::info('BuyPowerAdapter: requery response', ['order_id' => $orderId, 'response' => $res]);

        return $res;
    }

    public function customer_transactions(array $payload): array
    {
        $phone = trim((string) ($payload['phone'] ?? $payload['customer_phone'] ?? $payload['customer_id'] ?? ''));
        $limit = (int) ($payload['limit'] ?? 5);

        if ($phone === '') {
            return [
                'status' => 'error',
                'message' => 'Customer phone is required.',
                'data' => [],
            ];
        }

        if ($limit <= 0) {
            $limit = 5;
        }

        $res = $this->get('/customers/' . rawurlencode($phone) . '/transactions?limit=' . $limit);

        Log::info('BuyPowerAdapter: customer_transactions response', [
            'phone' => $phone,
            'limit' => $limit,
            'response' => $res,
        ]);

        if (($res['status'] ?? null) === 'ok' && is_array($res['data'] ?? null)) {
            return [
                'status' => 'success',
                'message' => $res['message'] ?? 'Customer transactions fetched successfully.',
                'data' => $res['data'],
                'raw' => $res,
            ];
        }

        return [
            'status' => 'error',
            'message' => $res['message'] ?? 'Failed to fetch customer transactions.',
            'data' => [],
            'raw' => $res,
        ];
    }

    // ── Disco lists ───────────────────────────────────────────────────────────

    public function electricity_plans(): array
    {
        return [
            'status' => 'success',
            'data'   => [
                ['code' => 'AEDC',   'name' => 'Abuja Electricity Distribution Company'],
                ['code' => 'EKEDC',  'name' => 'Eko Electricity Distribution Company'],
                ['code' => 'PHED',   'name' => 'Port Harcourt Electricity Distribution Company'],
                ['code' => 'IBEDC',  'name' => 'Ibadan Electricity Distribution Company'],
                ['code' => 'IKEDC',  'name' => 'Ikeja Electric'],
                ['code' => 'EEDC',   'name' => 'Enugu Electricity Distribution Company'],
                ['code' => 'KAEDCO', 'name' => 'Kaduna Electricity Distribution Company'],
                ['code' => 'KEDCO',  'name' => 'Kano Electricity Distribution Company'],
                ['code' => 'JED',    'name' => 'Jos Electricity Distribution Company'],
            ],
        ];
    }

    /**
     * Return TV/cable plans from the local tv_plans.json file.
     * Provider: DSTV | GOTV | STARTIMES (case-insensitive). Pass null for all providers.
     *
     * Every plan is normalised to:
     *   id, name, description, price, tarrifTypeId, provider
     */
    public function cable_plans(?string $provider = null): array
    {
        $path = public_path('tv_plans.json');

        if (! file_exists($path)) {
            Log::error('BuyPowerAdapter: tv_plans.json not found', ['path' => $path]);
            return ['status' => 'error', 'message' => 'TV plans file not found.', 'data' => []];
        }

        $all = json_decode(file_get_contents($path), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('BuyPowerAdapter: tv_plans.json parse error', ['error' => json_last_error_msg()]);
            return ['status' => 'error', 'message' => 'TV plans file is malformed.', 'data' => []];
        }

        $keys = $provider
            ? [strtoupper(trim($provider))]
            : ['DSTV', 'GOTV', 'STARTIMES'];

        $plans = [];

        foreach ($keys as $key) {
            $raw = $all[$key]['data'] ?? null;

            if (! is_array($raw)) {
                Log::warning('BuyPowerAdapter: no TV plans for provider', ['provider' => $key]);
                continue;
            }

            foreach ($raw as $item) {
                $plans[] = [
                    'id'           => (string) ($item['code']     ?? ''),
                    'name'         => (string) ($item['desc']     ?? ''),
                    'description'  => (string) ($item['desc']     ?? ''),
                    'price'        => isset($item['price'])        ? (float) $item['price'] : null,
                    'tarrifTypeId' => (string) ($item['code']     ?? ''),
                    'provider'     => (string) ($item['provider'] ?? $key),
                ];
            }
        }

        if (empty($plans) && $provider !== null) {
            return ['status' => 'error', 'message' => "No plans found for provider '{$provider}'.", 'data' => []];
        }

        return ['status' => 'success', 'data' => $plans];
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function vendSucceeded(array $res): bool
    {
        $status = $res['status'] ?? $res['responseCode'] ?? null;
        return in_array($status, [true, 'true', 'success', 'SUCCESS', 200, '200', 100, '100', '2000', 2000], true);
    }

    private function normalizeDataProvider(string $network): string
    {
        return match (strtoupper(trim($network))) {
            '9MOBILE', 'ETISALAT' => '9MOBILE',
            'AIRTEL' => 'AIRTEL',
            'GLO' => 'GLO',
            default => 'MTN',
        };
    }

    private function getTvBouquets(string $provider): array
    {
        $type = $this->normalizeTvProviderType($provider);
        $url = "/tariff/?vertical=TV&provider={$type}";
        $res = $this->get($url);
        return $res;
    }

    private function normalizeTvProviderType(string $provider): string
    {
        return match (strtoupper(trim($provider))) {
            'GOTV' => 'GOTV',
            'STARTIMES', 'STARTIME' => 'STARTIMES',
            default => 'DSTV',
        };
    }

    private function normalizeElectricityDisco(string $disco): string
    {
        return match (strtoupper(trim($disco))) {
            'AEDC', 'ABUJA' => 'ABUJA',
            'EKEDC', 'EKO' => 'EKO',
            'IKEDC', 'IKEJA' => 'IKEJA',
            'IBEDC', 'IBADAN' => 'IBADAN',
            'PHED', 'PH' => 'PH',
            'EEDC', 'ENUGU' => 'ENUGU',
            'JED', 'JOS' => 'JOS',
            'KEDCO', 'KANO' => 'KANO',
            'KAEDCO', 'KADUNA' => 'KADUNA',
            default => strtoupper(trim($disco)),
        };
    }

    private function isTvDisco(string $disco): bool
    {
        return in_array(strtoupper(trim($disco)), ['DSTV', 'GOTV', 'STARTIMES'], true);
    }

    private function checkMeter(string $meterNumber, string $disco, string $meterType): array
    {
        $orderId  = rawurlencode('false');
        $meter    = rawurlencode($meterNumber);
        $disco    = rawurlencode($disco);
        $vendType = rawurlencode($meterType);

        return $this->get("/check/meter?meter={$meter}&disco={$disco}&vendType={$vendType}&vertical=ELECTRICITY&orderId={$orderId}");
    }

    private function checkSmartcard(string $smartcard, string $disco): array
    {
        $orderId  = rawurlencode('false');
        $meter    = rawurlencode($smartcard);
        $discoEnc = rawurlencode($disco);
        $endpoint = "/check/meter?meter={$meter}&disco={$discoEnc}&vendType=PREPAID&vertical=TV&orderId={$orderId}";

        Log::info('BuyPowerAdapter: checkSmartcard request', [
            'full_url'  => $this->baseUrl() . $endpoint,
            'smartcard' => $smartcard,
            'disco'     => $disco,
        ]);

        return $this->get($endpoint);
    }

    /**
     * Normalize the /vend response into a consistent shape for airtime/data/cable.
     */
    private function normalizeVendResponse(array $res, string $orderId, string $type): array
    {
        if ($this->vendSucceeded($res)) {
            return [
                'status'             => '2000',
                'response'           => 'Success',
                'message'            => (string) ($res['message'] ?? 'Successful transaction'),
                'amount'             => isset($res['data']['totalAmountPaid'])  ? (float)  $res['data']['totalAmountPaid']  : (isset($res['data']['amountGenerated']) ? (float) $res['data']['amountGenerated'] : null),
                'referenceNumber'    => (string) ($res['data']['vendRef']       ?? $res['data']['orderId'] ?? $orderId),
                'customer_reference' => (string) $orderId,
                'units'              => isset($res['data']['units']) ? (string) $res['data']['units'] : null,
                'token'              => isset($res['data']['token']) ? (string) $res['data']['token'] : null,
                'disco'              => isset($res['data']['disco']) ? (string) $res['data']['disco'] : null,
                'raw'                => $res,
            ];
        }

        return [
            'status'   => 'error',
            'response' => 'Failed',
            'message'  => (string) ($res['message'] ?? ucfirst($type) . ' purchase failed'),
            'raw'      => $res,
        ];
    }
}

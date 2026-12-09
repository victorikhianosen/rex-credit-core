<?php

namespace App\Services\VirtualAccounts\Adapters;

use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Support\Facades\Http;
use App\Services\ApiLoggerService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Savings;
use GPBMetadata\Google\Api\Log;
use Illuminate\Support\Str;
use stdClass;

class RexBankAdapter implements VirtualAccountProviderInterface
{
    protected $logger;

    public function __construct(ApiLoggerService $logger)
    {
        $this->logger = $logger;
    }


    public function createVirtualAccount(array $data): array
    {
        // validate required inputs
        $missing = [];
        foreach (['borrower_id', 'company_id', 'branch_id'] as $field) {
            if (empty($data[$field])) {
                $missing[] = $field;
            }
        }
        if (empty($data['account_name']) && (empty($data['first_name']) || empty($data['last_name']))) {
            $missing[] = 'account_name or first_name/last_name';
        }
        if (!empty($missing)) {
            throw new \InvalidArgumentException('Missing required fields: ' . implode(', ', $missing));
        }

        //temporary account number for rexbank
        $data['preferred_bank'] = 'Rex Microfinance Bank'; // Example: specify a preferred bank
        $data["country"] = "NG";
        if (config('app.env') == 'production' || config('app.env') == 'staging') {
            $data['account_number'] = $acctNo = generateCompanyAccountNumber($data['company_id']);
        } else {
            $data['account_number'] = $acctNo = generateCustomerAccountNumber();  //fake account
        }

        return [
            'account_name'     => $data['account_name'] ?? ($data['first_name'] . ' ' . $data['last_name']),
            'account_number'   => $acctNo,
            'bank_name'        => $data['preferred_bank'],
            'bank_code'        => '000',
            'account_reference' => null,
            'status'           => 'Active',
            'created' => true,
        ];
    }

    public function getAccountDetails(string $reference): array
    {
        return [];
    }

    public function deactivateAccount(string $reference): bool
    {
        return false;
    }

    public function name_inquiry(array $data): array
    {
        $savings = Savings::where('borrower_id', $data['borrower_id'] ?? null)->first();
        if (!$savings) {
            return [
                'error' => 'Something went wrong! Savings account not found.'
            ];
        }

        $bankCode = $this->normalizeBankCode($data['bank_code'] ?? '');
        $banks = $this->getBankCodeMap();
        // dd($banks);
        if (!$bankCode || !isset($banks[$bankCode])) {
            return [
                'error' => 'Invalid bank code supplied.'
            ];
        }

        $payload = [
            'bankCode' => $bankCode,
            'accountNumber' => (string) ($data['account_number'] ?? ''),
        ];

        $existingNameEnquiry = $this->findExistingNameInquiry(
            (int) $savings->borrower_id,
            $bankCode,
            $payload['accountNumber']
        );

        if ($existingNameEnquiry !== null) {
            return $this->formatStoredNameInquiryResponse($existingNameEnquiry);
        }

        $config = $this->getRexRequestConfig('enquiry');
        $response = Http::withHeaders([
            'x-source-code' => $config['source_code'],
        ])->post($config['url'], $payload);

        $responseBody = $response->json() ?? [];
        \Log::info('RexBank Name Enquiry Response', [
            'config' => $config,
            'payload' => $payload,
            'response' => $responseBody,
        ]);

        $this->logger->log(
            $config['url'],
            $payload,
            $responseBody,
            'POST',
            $response->status(),
            $data['borrower_id'] ?? null
        );

        $responseData = is_array($responseBody['data'] ?? null) ? $responseBody['data'] : [];
        $isSuccessful = in_array($responseBody['responseCode'] ?? null, ['000', '001'], true);
        $accountName = $responseData['accountName']
            ?? $responseData['name']
            ?? $responseData['beneficiaryName']
            ?? $responseData['account_name']
            ?? $responseData['accountNameEnquiry']
            ?? null;
        $reference = $this->resolveNameInquiryReference($responseData);

        $normalizedResponse = $responseBody;
        $normalizedResponse['data'] = $responseData;
        $normalizedResponse['data']['recipient_code'] = $reference;
        $normalizedResponse['data']['details'] = [
            'account_number' => $payload['accountNumber'],
            'account_name' => $accountName,
            'bank_code' => $bankCode,
            'bank_name' => $banks[$bankCode],
        ];

        $log = [
            'company_id' => $savings->company_id ?? 9,
            'branch_id' => $savings->branch_id ?? 9,
            'borrower_id' => $savings->borrower_id,
            'type' => 'NAME_ENQUIRY',
            'provider_code' => 'rexbank',
            'reference' => $reference,
            'resolved_name' => $accountName,
            'raw_response' => json_encode($normalizedResponse),
            'success' => $isSuccessful ? 1 : 0,
            'bank_name' => $banks[$bankCode],
            'bank_code' => $bankCode,
            'service_type' => 'NAME_ENQUIRY',
            'product_code' => null,
            'initiated_by' => auth()->check() ? auth()->user()->name : 'SYSTEM',
            'source_ip' => request()->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $existingByReference = DB::table('name_enquiries')
            ->where('borrower_id', $savings->borrower_id)
            ->where('reference', $reference)
            ->where('service_type', 'NAME_ENQUIRY')
            ->first();

        if ($existingByReference !== null) {
            return $this->formatStoredNameInquiryResponse($existingByReference);
        }

        DB::table('name_enquiries')->insert($log);

        if (!$isSuccessful) {
            return [
                'status' => false,
                'message' => $responseBody['responseMessage'] ?? 'Name inquiry failed',
                'data' => [
                    'recipient_code' => $reference,
                    'account_number' => $payload['accountNumber'],
                    'bank_code' => $bankCode,
                    'bank_name' => $banks[$bankCode],
                    'account_name' => $accountName,
                ],
            ];
        }

        return [
            'status' => true,
            'message' => $responseBody['responseMessage'] ?? 'Name inquiry successful',
            'data' => [
                'recipient_code' => $reference,
                'account_number' => $payload['accountNumber'],
                'account_name' => $accountName,
                'bank_code' => $bankCode,
                'bank_name' => $banks[$bankCode],
                'provider_response' => $responseData,
            ],
        ];
    }

    private function findExistingNameInquiry(int $borrowerId, string $bankCode, string $accountNumber): ?stdClass
    {
        return DB::table('name_enquiries')
            ->where('borrower_id', $borrowerId)
            ->where('provider_code', 'rexbank')
            ->where('service_type', 'NAME_ENQUIRY')
            ->where('bank_code', $bankCode)
            ->whereNotNull('reference')
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(raw_response, '$.data.details.account_number')) = ?", [$accountNumber])
            ->orderByDesc('id')
            ->first();
    }

    private function formatStoredNameInquiryResponse(stdClass $nameEnquiry): array
    {
        $rawResponse = json_decode($nameEnquiry->raw_response ?? '{}', true);
        $details = is_array($rawResponse['data']['details'] ?? null) ? $rawResponse['data']['details'] : [];

        return [
            'status' => (bool) ($nameEnquiry->success ?? false),
            'message' => $rawResponse['responseMessage']
                ?? ((bool) ($nameEnquiry->success ?? false) ? 'Name inquiry successful' : 'Name inquiry failed'),
            'data' => [
                'recipient_code' => $nameEnquiry->reference,
                'account_number' => $details['account_number'] ?? null,
                'account_name' => $nameEnquiry->resolved_name,
                'bank_code' => $nameEnquiry->bank_code,
                'bank_name' => $nameEnquiry->bank_name,
                'provider_response' => is_array($rawResponse['data'] ?? null) ? $rawResponse['data'] : [],
            ],
        ];
    }

    // public function sendMoney(array $data): array
    // {
    //     /// using paystack transfer api

    //     $response = Http::withToken(env('PAYSTACK_SECRET_KEY'))
    //         ->post('https://api.paystack.co/transfer', [
    //             'source' => 'balance',
    //             'amount' => $data['amount'] * 100,
    //             'recipient' => $data['recipient_code'],
    //             'reason' => $data['reason'] ?? 'Transfer',
    //         ]);

    //     $this->logger->log(
    //         'https://api.paystack.co/transfer',
    //         [
    //             'source' => 'balance',
    //             'amount' => $data['amount'],
    //             'recipient' => $data['recipient_code'],
    //             'reason' => $data['reason'] ?? 'Transfer',
    //         ],
    //         $response->json(),
    //         'POST',
    //         $response->status(),
    //         $data['borrower_id'] ?? null
    //     );

    //     return $response->json();
    // }

    //RexBank not working yet
    public function sendMoney(array $data): array
    {
        //using Rexbank API to send money
        //get the beneficiary details from the name inquiry table using the recipient_code
        $nameEnquiry = DB::table('name_enquiries')
            ->where('reference', $data['recipient_code'])
            ->where('resolved_name', '!=', '')
            ->first();
        if (!$nameEnquiry) {
            return [
                'error' => 'Beneficiary not found. Please perform a name enquiry first.'
            ];
        }
        $details = $nameEnquiry->raw_response;
        $detailsArr = json_decode($details, true);

        $result = [];
        // Use the caller-supplied reference as the idempotency key sent to the provider.
        $result['data']['reference'] = $data['reference'] ?? ('RexTXN' . uniqid());
        $result['data']['status'] = 'pending';
        $result['data']['amount'] = $data['amount'];
        $result['data']['beneficiary_account'] = $detailsArr['data']['details']['account_number'] ?? '';
        $result['data']['narration'] = $data['reason'] ?? 'Transfer';
        $result['data']['created_at'] = now()->toDateTimeString();

        $amount = (float) $data['amount'];

        $sourceAccount = config('app.env') == 'production' || config('app.env') == 'staging' ? "1100193172" : "7777777788";

        $payload = [
            "externalRefNo"      => $result['data']['reference'],
            "sourceAccount"      => $sourceAccount,
            "beneficiaryAccount" => $detailsArr['data']['details']['account_number'] ?? '',
            "beneficiaryName"    => $nameEnquiry->resolved_name,
            "beneficiaryMobile"  => '08000000000',
            "beneficiaryBankCode" => $detailsArr['data']['details']['bank_code'] ?? '',
            "amount"             => $amount,
            "charge"             => 0,
            "currencyCode"       => "NGN",
            "geolocation"        => "0,0",
            "narration"          => $data['reason'] ?? 'Transfer',
        ];

        \Log::info('Data payload', [$data]);
        \Log::info('Payload Info', [$payload]);
        \Log::info('Data Array', [$detailsArr]);

        $config = $this->getRexRequestConfig('transfer');
        $sourceCode = $config['source_code'];
        $url = $config['url'];
        $res = generateSignature($payload, $config['secret']);



        // Make API request
        $response = Http::withHeaders([
            'X-source-code' => $sourceCode,
            'X-signature'   => $res['signature'],
        ])->post($url, $res['payload']);

        $res = $response->json();

        $this->logger->log(
            $url,
            $payload,
            $response->json(),
            'POST',
            $response->status(),
            $data['borrower_id'] ?? null
        );

        // dd($response->json(), $res);
        \Log::info('MIFOS Response', [$res, $payload]);

        // //Mock the response
        // $result['data']['status'] = 'success';
        // $result['data']['message'] =  'Transfer successful';
        // $result['data']['reference'] =  uniqid();
        // return $result;

        if ($res['responseCode'] == '000' || $res['responseCode'] == '001') {
            $result['data']['status'] = 'success';
            $result['data']['message'] = $res['responseMessage'] ?? 'Transfer successful';
            $result['data']['reference'] =  $res['data']['tranUniqRefNo'];
        } else {
            $result['data']['status'] = 'failed';
            $result['data']['message'] = $res['responseMessage'] ?? 'Transfer failed';
            $result['data']['reference'] =  $res['data']['tranUniqRefNo'] ?? null;
            $result['error'] = $res['responseMessage'] ?? 'Transfer failed';
            $result['data']['error_code'] = $res['responseCode'] ?? 'Unknown';
            $result['data']['error_details'] = $res['data'] ?? null;
        }

        return $result;
    }

    public function createRecipient(array $data): array
    {
        return $this->name_inquiry($data);
    }

    public function getBanks(): array
    {
        return $this->getRexBanks();
    }

    public function getRexBanks(): array
    {
        $banks = [];
        foreach ($this->getBankCodeMap() as $code => $name) {
            $banks[] = [
                'code' => $code,
                'name' => $name,
            ];
        }

        return [
            'status' => true,
            'data' => $banks,
        ];
    }

    private function getRexRequestConfig(string $endpoint): array
    {
        $isLive = in_array(config('app.env'), ['production', 'staging'], true);

        return [
            'url' => $isLive
                ? "https://rexbank.globalaccelerex.com/baas/api/v1/partners/inter-bank/{$endpoint}"
                : "https://baascore-dev.globalaccelerex.com/baas/api/v1/partners/inter-bank/{$endpoint}",
            'source_code' => 'Rexgo',
            'secret' => $isLive ? config('services.rexapp.api_key') : config('services.rexapp.api_key_dev'),
        ];
    }

    private function normalizeBankCode(string $bankCode): string
    {
        $bankCode = trim($bankCode);
        if ($bankCode === '') {
            return '';
        }

        return ctype_digit($bankCode)
            ? str_pad($bankCode, 6, '0', STR_PAD_LEFT)
            : $bankCode;
    }

    private function resolveNameInquiryReference(array $responseData): string
    {
        foreach (['nameEnquiryRef', 'reference'] as $key) {
            $value = trim((string) ($responseData[$key] ?? ''));
            if ($value !== '' && $value !== '0') {
                return $value;
            }
        }

        $accountId = $responseData['accountId'] ?? null;
        if (is_scalar($accountId)) {
            $accountId = trim((string) $accountId);
            if ($accountId !== '' && $accountId !== '0') {
                return 'rex-' . $accountId;
            }
        }

        return 'rex-' . strtoupper(Str::random(10));
    }

    private function getBankCodeMap(): array
    {
        $banks = [];
        $file = resource_path('data/rex-bank-codes.csv');
        if (!is_file($file) || !is_readable($file)) {
            return $banks;
        }

        $cacheKey = 'rex_bank_code_map:' . md5($file . '|' . (string) filemtime($file));

        return Cache::rememberForever($cacheKey, function () use ($file, $banks) {
            if (($handle = fopen($file, 'r')) === false) {
                return $banks;
            }

            fgetcsv($handle);

            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 2) {
                    continue;
                }

                $code = $this->normalizeBankCode((string) $row[0]);
                $name = trim((string) $row[1]);

                if ($code !== '' && $name !== '') {
                    $banks[$code] = $name;
                }
            }

            fclose($handle);

            return $banks;
        });
    }
}

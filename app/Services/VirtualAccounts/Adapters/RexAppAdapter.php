<?php

namespace App\Services\VirtualAccounts\Adapters;

use App\Events\NibssInflowSucceeded;
use App\Models\Borrower;
use App\Services\VirtualAccounts\Contracts\VirtualAccountProviderInterface;
use Illuminate\Support\Facades\Http;
use App\Services\ApiLoggerService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Savings;
use App\Models\AccountGlMapping;
use App\Services\SavingsLedgerService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use stdClass;

class RexAppAdapter implements VirtualAccountProviderInterface
{
    protected $logger;

    public function __construct(ApiLoggerService $logger)
    {
        $this->logger = $logger;
    }

    public function createVirtualAccount(array $data): array
    {
        $missing = [];
        foreach (['borrower_id', 'company_id', 'branch_id'] as $field) {
            if (empty($data[$field])) {
                $missing[] = $field;
            }
        }
        if (empty($data['first_name']) || empty($data['last_name'])) {
            $missing[] = 'first_name/last_name';
        }
        if (!empty($missing)) {
            throw new \InvalidArgumentException('Missing required fields: ' . implode(', ', $missing));
        }

        // Mint from a locally-tracked reserved range instead of calling the third party.
        if (config('services.rex_app.local_account_numbers')) {
            $acctNo = $this->nextLocalAccountNumber();

            return [
                'account_name'      => $data['account_name'] ?? ($data['first_name'] . ' ' . $data['last_name']),
                'account_number'    => $acctNo,
                'bank_name'         => config('services.rex_app.bank_name'),
                'bank_code'         => config('services.rex_app.bank_code'),
                'account_reference' => null,
                'status'            => 'Active',
                'created'           => true,
            ];
        }

        $rawPhone = (string) ($data['phone'] ?? $data['mobile'] ?? '');
        $rawPhone = preg_replace('/\D/', '', $rawPhone);
        if (str_starts_with($rawPhone, '234') && strlen($rawPhone) === 13) {
            $rawPhone = '0' . substr($rawPhone, 3);
        } elseif (str_starts_with($rawPhone, '0') && strlen($rawPhone) === 11) {
            // already correct
        } elseif (strlen($rawPhone) === 10) {
            $rawPhone = '0' . $rawPhone;
        }
        $phoneNumber = $rawPhone;

        $payload = [
            'firstName'   => $data['first_name'],
            'lastName'    => $data['last_name'],
            'email'       => $data['email'] ?? '',
            'phoneNumber' => $phoneNumber,
        ];

        $config = $this->getConfig();
        $url = $config['base_url'] . '/services/virtual-account/create';
        
        $response = Http::withToken($config['api_key'])->post($url, $payload);
        $body = $response->json() ?? [];
        \Log::info('RexApp Create Virtual Account Response', [
            'url' => $url,
            'payload' => $payload,
            'response' => $body,
        ]);
        $this->logger->log($url, $payload, $body, 'POST', $response->status(), $data['borrower_id'] ?? null);

        if (!($body['success'] ?? false)) {
            throw new \RuntimeException($body['message'] ?? 'Virtual account creation failed.');
        }

        $responseData = $body['data'] ?? [];
        $bankName = $responseData['bank'] ?? 'Rex MFBank';
        $banks = $this->getBankCodeMap();
        $bankCode = (string) (array_search($bankName, $banks) ?: config('services.rex_app.bank_code'));

        return [
            'account_name'      => $responseData['accountName'] ?? '',
            'account_number'    => $responseData['accountNumber'] ?? '',
            'bank_name'         => $bankName,
            'bank_code'         => $bankCode,
            'account_reference' => $responseData['accountNumber'] ?? null,
            'status'            => 'Active',
            'created'           => true,
        ];
    }

    /**
     * Mints the next account number from a fixed, globally-shared reserved range
     * (config('services.rex_app.local_account_range_start'/'_end')), tracked in
     * virtual_account_number_sequences. Hard-fails once the range is exhausted —
     * no wraparound, since a reused number could collide with a still-live account.
     */
    private function nextLocalAccountNumber(): string
    {
        return DB::transaction(function () {
            $provider = 'rex_app_local';

            $row = DB::table('virtual_account_number_sequences')
                ->where('provider', $provider)
                ->lockForUpdate()
                ->first();

            if (!$row) {
                DB::table('virtual_account_number_sequences')->insert([
                    'provider'    => $provider,
                    'range_start' => (string) (int) config('services.rex_app.local_account_range_start'),
                    'range_end'   => (string) (int) config('services.rex_app.local_account_range_end'),
                    'last_minted' => null,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                $row = DB::table('virtual_account_number_sequences')
                    ->where('provider', $provider)
                    ->lockForUpdate()
                    ->first();
            }

            $rangeStart = (int) $row->range_start;
            $rangeEnd   = (int) $row->range_end;
            $next = $row->last_minted ? ((int) $row->last_minted + 1) : $rangeStart;

            // A NULLed / corrupted cursor can sit below the floor — the next
            // number to hand out is still range_start.
            if ($next < $rangeStart) {
                $next = $rangeStart;
            }

            while (Savings::withoutGlobalScopes()->where('account_number', (string) $next)->exists()) {
                $next++;
            }

            if ($next <= 0 || $next < $rangeStart || $next > $rangeEnd) {
                Log::error('RexAppAdapter: local account number range exceeded', [
                    'provider'    => $provider,
                    'range_start' => (string) $row->range_start,
                    'range_end'   => (string) $row->range_end,
                    'last_minted' => $row->last_minted !== null ? (string) $row->last_minted : null,
                    'next'        => (string) $next,
                ]);

                throw new \RuntimeException("Local virtual account number range ({$row->range_start}-{$row->range_end}) exhausted or exceeded.");
            }

            DB::table('virtual_account_number_sequences')
                ->where('provider', $provider)
                ->update(['last_minted' => (string) $next, 'updated_at' => now()]);

            return (string) $next;
        });
    }

    /**
     * Rex-owned account name enquiry via GET /services/virtual-account/:accountNo/name-enquiry.
     * Also serves as the cache check + store point for Rex account lookups.
     */
    public function getAccountDetails(string $accountNumber): array
    {

        $existingQuery = DB::table('name_enquiries')
            ->where('provider_code', $accountNumber)
            ->orderByDesc('id');

        $existing = $existingQuery->first();
        if ($existing !== null) {
            return $this->formatRexAccountEnquiryResponse($existing);
        }

        // Account not found locally — fall through to external Rex endpoint
        $config = $this->getConfig();
        // $url = $config['base_url'] . '/services/virtual-account/' . $accountNumber . '/name-enquiry';
        $url = $config['base_url'] . '/partners/internal/rexgo/enquiry?accountNumber=' . $accountNumber;
        $response = Http::withToken($config['api_key'])->get($url);
        $body = $response->json() ?? [];

        $this->logger->log($url, [], $body, 'GET', $response->status(), null);

        $responseData = $body['data'] ?? [];
        $accountName  = $responseData['name'] ?? $responseData['accountName'] ?? null;
        $isSuccessful = (bool) ($body['success'] ?? false);
        $reference    = 'rexapp-' . $accountNumber;
        $rexBankCode  = config('services.rex_app.bank_code');
        $bankName     = 'Rex MFBank';
        $context = $this->resolveNameEnquiryContext(null);

        $normalizedResponse = [
            'success' => $isSuccessful,
            'data' => array_merge($responseData, [
                'recipient_code' => $reference,
                'details' => [
                    'account_number' => $responseData['accountNumber'] ?? $accountNumber,
                    'account_name' => $accountName,
                    'bank_code' => $rexBankCode,
                    'bank_name' => $bankName,
                ],
            ]),
        ];

        //only save when successful
        if ($isSuccessful && !empty($context['company_id'])) {
            DB::table('name_enquiries')->insert([
                'company_id'    => $context['company_id'],
                'branch_id'     => $context['branch_id'],
                'borrower_id'   => $context['borrower_id'],
                'type'          => 'NAME_ENQUIRY',
                'provider_code' => 'rexapp',
                'reference'     => $reference,
                'resolved_name' => $accountName,
                'raw_response'  => json_encode($normalizedResponse),
                'success'       => $isSuccessful ? 1 : 0,
                'bank_name'     => $bankName,
                'bank_code'     => $rexBankCode,
                'service_type'  => 'REX_ACCOUNT_ENQUIRY',
                'product_code'  => $accountNumber,
                'initiated_by'  => auth()->check() ? auth()->user()->name : 'SYSTEM',
                'source_ip'     => request()->ip(),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        } elseif ($isSuccessful) {
            Log::warning('RexApp account enquiry cache skipped: company context missing.', [
                'account_number' => $accountNumber,
                'reference' => $reference,
                'borrower_id' => $context['borrower_id'],
            ]);
        }

        return [
            'status'  => $isSuccessful,
            'message' => $body['message'] ?? ($isSuccessful ? 'Name enquiry successful' : 'Name enquiry failed'),
            'data'    => [
                'recipient_code' => $reference,
                'account_number' => $responseData['accountNumber'] ?? $accountNumber,
                'account_name'   => $accountName,
                'bank_code'      => $rexBankCode,
                'bank_name'      => $bankName,
            ],
        ];
    }

    /**
     * GET /services/virtual-account/:accountNo/wallet-balance
     * Not on the interface — called directly when balance is needed.
     */
    public function getAccountBalance(string $accountNumber): array
    {
        $config = $this->getConfig();
        $url = $config['base_url'] . '/services/virtual-account/' . $accountNumber . '/wallet-balance';
        $response = Http::withToken($config['api_key'])->get($url);
        $body = $response->json() ?? [];

        $this->logger->log($url, [], $body, 'GET', $response->status(), null);

        if (!($body['success'] ?? false)) {
            return [
                'status'  => false,
                'message' => $body['message'] ?? 'Balance fetch failed',
                'data'    => [],
            ];
        }

        $responseData = $body['data'] ?? [];

        return [
            'status'  => true,
            'message' => $body['message'] ?? 'Wallet balance fetched.',
            'data'    => [
                'account_name'   => $responseData['accountName'] ?? '',
                'wallet_balance' => (float) ($responseData['walletBalance'] ?? 0),
            ],
        ];
    }

    public function deactivateAccount(string $reference): bool
    {
        return false;
    }

    /**
     * Two-path dispatch:
     *   - bank_code matches REX_APP_BANK_CODE → GET virtual-account name-enquiry (Rex account)
     *   - anything else → POST /partners/inter-bank/enquiry (other banks)
     */
    public function name_inquiry(array $data): array
    {
        

        $bankCode = $this->normalizeBankCode($data['bank_code'] ?? '');
        $rexBankCode = $this->normalizeBankCode(config('services.rex_app.bank_code'));
       
        // Inter-bank path
        $banks = $this->getBankCodeMap();
        if (!$bankCode || !isset($banks[$bankCode])) {
            return ['error' => 'Invalid bank code supplied.'];
        }

        $payload = [
            'bankCode'      => $bankCode,
            'accountNumber' => (string) ($data['account_number'] ?? ''),
        ];

        $existingNameEnquiry = $this->findExistingNameInquiry(
            $bankCode,
            $payload['accountNumber'],
            (int) ($data['borrower_id'] ?? 0)
        );

        // dd($existingNameEnquiry, $bankCode, $payload['accountNumber']);
        if ($existingNameEnquiry) {
            return $this->formatStoredNameInquiryResponse($existingNameEnquiry);
        }

        if (app()->environment('local')) {
            // $savings = Savings::where('account_number',$data['account_number'])->first();
            // if (!$savings) return ['error' => 'Account not found.', 'data' => []];
           
            // return $this->fakeInterBankNameInquiry($savings, $bankCode, $payload['accountNumber'], $banks);
        }


        $config = $this->getConfig();
        $rexInternalCodes = array_filter(['090449', '00000', config('services.rex_app.bank_code')]);
        $isRexInternal    = in_array($bankCode, $rexInternalCodes, true);

        if ($isRexInternal) {
            $url      = $config['base_url'] . '/partners/internal/rexgo/enquiry';
            Log::info('RexAppAdapter::name_inquiry sending Rex internal enquiry', ['url' => $url, 'payload' => $payload]);
            $response = Http::withHeaders(['x-source-code' => 'Rexgo'])->get($url, ['accountNumber' => $payload['accountNumber']]);
        } else {
            $url      = $config['base_url'] . '/partners/inter-bank/enquiry';
            Log::info('RexAppAdapter::name_inquiry sending inter-bank enquiry', ['url' => $url, 'payload' => $payload]);
            $response = Http::withHeaders(['x-source-code' => 'Rexgo'])->post($url, $payload);
        }

        $responseBody = $response->json() ?? [];

        \Log::info('RexApp Name Enquiry Response', [
            'url'      => $url,
            'payload'  => $payload,
            'response' => $responseBody,
        ]);

        $this->logger->log($url, $payload, $responseBody, $isRexInternal ? 'GET' : 'POST', $response->status(), $data['borrower_id'] ?? null);

        $responseData = is_array($responseBody['data'] ?? null) ? $responseBody['data'] : [];
        $isSuccessful = in_array($responseBody['responseCode'] ?? null, ['000', '001'], true);
        $accountName  = $responseData['accountName']
            ?? $responseData['name']
            ?? $responseData['beneficiaryName']
            ?? $responseData['account_name']
            ?? $responseData['accountNameEnquiry']
            ?? null;
        $reference = 'rex-' . $payload['accountNumber'];

        $normalizedResponse = $responseBody;
        $normalizedResponse['data'] = $responseData;
        $normalizedResponse['data']['recipient_code'] = $reference;
        $normalizedResponse['data']['details'] = [
            'account_number' => $payload['accountNumber'],
            'account_name'   => $accountName,
            'bank_code'      => $bankCode,
            'bank_name'      => $banks[$bankCode],
        ];


        if (!$isSuccessful) {
            return [
                'status'  => false,
                'message' => $responseBody['responseMessage'] ?? 'Name inquiry failed',
                'data'    => [
                    'recipient_code' => $reference,
                    'account_number' => $payload['accountNumber'],
                    'bank_code'      => $bankCode,
                    'bank_name'      => $banks[$bankCode],
                    'account_name'   => $accountName,
                ],
            ];
        }


        $borrower = DB::table('borrowers')->where('id', $data['borrower_id'])->first();

        if (empty($borrower->company_id)) {
            Log::warning('RexApp inter-bank name enquiry cache skipped: company context missing.', [
                'borrower_id'    => $data['borrower_id'] ?? null,
                'bank_code'      => $bankCode,
                'account_number' => $payload['accountNumber'],
            ]);

            return ['error' => 'Company context missing for name enquiry.'];
        }

        $companyId  = $borrower->company_id;
        $branchId   = $borrower->branch_id ?? 1;
        $borrowerId = $borrower->id;

        DB::table('name_enquiries')->insert([
            'company_id'    => $companyId,
            'branch_id'     => $branchId,
            'borrower_id'   => $borrowerId,
            'type'          => 'NAME_ENQUIRY',
            'provider_code' => 'rexapp',
            'reference'     => $reference,
            'resolved_name' => ucwords($accountName),
            'raw_response'  => json_encode($normalizedResponse),
            'success'       => $isSuccessful ? 1 : 0,
            'bank_name'     => $banks[$bankCode],
            'bank_code'     => $bankCode,
            'service_type'  => 'NAME_ENQUIRY',
            'product_code'  => $data['account_number'],
            'initiated_by'  => auth()->check() ? auth()->user()->name : 'SYSTEM',
            'source_ip'     => request()->ip(),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return [
            'status'  => true,
            'message' => $responseBody['responseMessage'] ?? 'Name inquiry successful',
            'data'    => [
                'recipient_code'    => $reference,
                'account_number'    => $payload['accountNumber'],
                'account_name'      => ucwords($accountName),
                'bank_code'         => $bankCode,
                'bank_name'         => $banks[$bankCode],
                'provider_response' => $responseData,
            ],
        ];
    }

    public function sendMoney(array $data): array
    {


        //there are 3 scenarios for sending money from a Rex virtual account:
        //1. Inter-bank transfer to other banks (requires pre-debit on CBA + NIBSS transfer)
        //2. Internal transfer to another Rex account (handled entirely within Rex, no CBA debit or NIBSS involvement)
        //3. Transfer to non-Rex account that happens to have a Rex bank code (treated as inter-bank transfer, goes through CBA debit + NIBSS, but likely to fail at NIBSS if the account is not actually a Rex account)    


        // ── Resolve beneficiary from name enquiry ────────────────────────────────
        $nameEnquiry = DB::table('name_enquiries')
            ->where('reference', $data['recipient_code'])
            ->where('resolved_name', '!=', '')
            ->when(!empty($data['borrower_id']), function ($query) use ($data) {
                $query->where('borrower_id', $data['borrower_id']);
            })
            ->first();
        if (!$nameEnquiry) {
            return ['error' => 'Beneficiary not found. Please perform a name enquiry first.'];
        }

        // dd($nameEnquiry);
        $detailsArr       = json_decode($nameEnquiry->raw_response, true);
        $beneficiaryAcct  = $detailsArr['data']['details']['account_number'] ?? '';
        $beneficiaryName  = $nameEnquiry->resolved_name;
        $beneficiaryBank  = $detailsArr['data']['details']['bank_name'] ?? '';
        $beneficiaryCode  = $detailsArr['data']['details']['bank_code'] ?? '';
        $narration        = $data['reason'] ??  $data['narration'] ?? 'Transfer';
        $amount           = (float) $data['amount'];
        $detailsArr['data']['details']['account_name'] = $beneficiaryName;

      
        // ── Resolve sender's VAS account number nuban or account_number ──────────────────────────────────
        $savings = $data['savings'] ?? null;
        if (! $savings instanceof Savings) {
            throw new \InvalidArgumentException("sendMoney requires a Savings model in \$data['savings'].");
        }
        $senderSavings    = $savings;
        $vasAccountNumber = $savings->account_number;

       
        // ── Step 2: NIBSS inter-bank transfer ────────────────────────────────────
        $result = [];
        // Use the caller-supplied reference as the idempotency key sent to NIBSS.
        // Fall back to a locally-generated one only when called without a reference (legacy path).
        $result['data']['reference']           = $data['reference'] ?? ('RexTXN' . uniqid());
        $result['data']['status']              = 'pending';
        $result['data']['amount']              = $amount;
        $result['data']['beneficiary_account'] = $beneficiaryAcct;
        $result['data']['narration']           = $narration;
        $result['data']['created_at']          = now()->toDateTimeString();

        $sourceAccount = app()->environment(['production', 'staging']) ? '1100193172' : '7777777788';

        //if its local, return fake version of what is expected so its successful, 
        if(!app()->environment('production')) {
            // $result['data']['status']    = 'success';
            // $result['data']['message']   = 'Transfer successful (simulated)';
            // $result['data']['reference'] = $result['data']['reference'];
            // $result['data']['beneficiary'] = $detailsArr['data']['details'];

            // return $result;
        }
  
        $channel = request()->attributes->get('x_channel', 'system');

        $nibssPayload = [
            'reference'       => $result['data']['reference'],
            'sourceAccountNo'       => $vasAccountNumber,
            'beneficiaryAccountNo'  => $beneficiaryAcct,
            'beneficiaryName'     => $beneficiaryName,
            'beneficiaryMobile'   => '08000000000',
            'beneficiaryBankCode' => $beneficiaryCode,
            'amount'              => $amount,
            'charge'              => 0,
            'channel' => $channel,
            'currencyCode'        => 'NGN',
            'geolocation'         => '0,0',
            'narration'           => $narration,
        ];

        Log::info('sendMoney: NIBSS payload', ['payload' => $nibssPayload]);

        // Rex internal accounts (090449 = Rex MFBank code, 00000 = internal sentinel).
        // Bypass NIBSS and call the Rex internal transaction endpoint instead.
        $rexInternalCodes = ['090449', '090446', '00000', config('services.rex_app.bank_code')];
        
        if (in_array($beneficiaryCode, array_filter($rexInternalCodes), true)) {
            return $this->sendRexInternalTransfer(
                result:          $result,
                sourceAccount:   $vasAccountNumber,
                beneficiaryAcct: $beneficiaryAcct,
                amount:          $amount,
                narration:       $narration,
                detailsArr:      $detailsArr,
                borrowerId:      $data['borrower_id'] ?? null,
            );
        }

        $config = $this->getRexTransferConfig();

        if ($config['use_bearer']) {
            $response = Http::withToken($config['token'])
                ->post($config['url'], $nibssPayload);
        } else {
            $signed = generateSignature($nibssPayload, $config['secret']);
            $response = Http::withHeaders([
                'X-source-code' => $config['source_code'],
                'X-signature'   => $signed['signature'],
            ])->post($config['url'], $signed['payload']);
        }

        $res = $response->json();

        $this->logger->log($config['url'], $nibssPayload, $res, 'POST', $response->status(), $data['borrower_id'] ?? null);

        Log::info('sendMoney: NIBSS response', ['response' => $res]);

        $txnStatus = strtolower((string) ($res['data']['transactionStatus'] ?? ''));
        $isSuccess = in_array($res['responseCode'] ?? '', ['000', '001'], true)
            || ($res['success'] ?? false) === true
            || in_array($txnStatus, ['processing', 'success', 'successful'], true);

        if ($isSuccess) {
            $result['data']['status']      = 'success';
            $result['data']['message']     = $res['message'] ?? $res['responseMessage'] ?? 'Transfer successful';
            $result['data']['reference']   = $res['data']['tranUniqRefNo'] ?? $res['data']['txnRef'] ?? null;
            $result['data']['beneficiary'] = $detailsArr['data']['details'];
        } else {
            // CBA was already debited — log critical for manual reconciliation
            Log::critical('sendMoney: NIBSS failed after CBA debit. Manual reconciliation required.', [
                'vas_account'   => $vasAccountNumber,
                'amount'        => $amount,
                'nibss_ref'     => $result['data']['reference'],
                'nibss_code'    => $res['responseCode'] ?? null,
                'nibss_message' => $res['message'] ?? $res['responseMessage'] ?? null,
            ]);

            $result['data']['status']        = 'failed';
            $result['data']['message']       = $res['message'] ?? $res['responseMessage'] ?? 'Transfer failed';
            $result['data']['reference']     = $res['data']['tranUniqRefNo'] ?? $res['data']['txnRef'] ?? null;
            $result['error']                 = $res['message'] ?? $res['responseMessage'] ?? 'Transfer failed';
            $result['data']['error_code']    = $res['responseCode'] ?? 'Unknown';
            $result['data']['error_details'] = $res['data'] ?? null;
        }

        return $result;
    }

    /**
     * Debit the sender's mirror account on the external CBA before an outbound NIBSS transfer.
     * notCredit=true signals the CBA that this is a one-sided debit (credit arrives via NIBSS).
     */
    private function postCbaDebit(
        string  $vasAccount,
        float   $amount,
        string  $narration,
        string  $beneficiaryAcct,
        string  $beneficiaryName,
        string  $beneficiaryBank,
        ?int    $borrowerId,
    ): array {
        if (app()->environment('local')) {
            Log::info('sendMoney: CBA pre-debit skipped (local mock)', [
                'vasAccount' => $vasAccount,
                'amount'     => $amount,
            ]);
            return ['ok' => true, 'message' => 'CBA debit successful (simulated)'];
        }

        $config = $this->getConfig();
        $url    = $config['base_url'] . '/services/virtual-account/post-transaction';

        $payload = [
            'accountNumber'  => $vasAccount,
            'amount'         => $amount,
            'transactionType'=> 'DEBIT',
            'platform'       => 'WEB',
            'channel'        => '',
            'narration'      => $narration,
            'senderAccount'  => $beneficiaryAcct,
            'senderName'     => $beneficiaryName,
            'senderBank'     => $beneficiaryBank,
            'notCredit'      => true,
        ];

        Log::info('sendMoney: CBA pre-debit payload', ['payload' => $payload]);

        try {
            $response = Http::withToken($config['api_key'])->post($url, $payload);
            $body     = $response->json() ?? [];

            $this->logger->log($url, $payload, $body, 'POST', $response->status(), $borrowerId);

            Log::info('sendMoney: CBA pre-debit response', ['body' => $body]);

            if (($body['responseCode'] ?? '') === '000') {
                return ['ok' => true, 'message' => $body['responseMessage'] ?? 'CBA debit successful'];
            }

            return [
                'ok'      => false,
                'message' => $body['responseMessage'] ?? 'CBA debit failed. Transfer aborted.',
            ];
        } catch (\Throwable $e) {
            Log::error('sendMoney: CBA pre-debit exception', ['error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'CBA debit request failed: ' . $e->getMessage()];
        }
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
            // PHP auto-casts numeric CSV keys (e.g. "000013") to integers internally.
            // Re-normalize back to zero-padded string so JSON always encodes as "000013", not 13.
            $banks[] = ['code' => $this->normalizeBankCode((string) $code), 'name' => $name];
        }

        return ['status' => true, 'data' => $banks];
    }

    /**
     * Process an incoming NIBSS CREDIT notification (virtual account inflow).
     *
     * Expected payload shape:
     *   $payload['data']['vasAccountNumber']  – virtual account number used to look up the savings account
     *   $payload['data']['fboAccountNumber']  – pool/FBO account at the bank (for logging only)
     *   $payload['data']['txnRef']            – unique NIBSS reference (used for idempotency)
     *   $payload['data']['amount']            – credit amount (numeric)
     *   $payload['data']['senderName']        – sender name
     *   $payload['data']['senderAccount']     – sender account number
     *   $payload['data']['narration']         – payment narration
     *   $payload['data']['status']            – must be "success"
     *   $payload['data']['txnType']           – must be "CREDIT"
     *   $payload['data']['valueDate']         – ISO-8601 value date
     *   $payload['data']['channel']           – e.g. "NIBSS INWARD"
     *
     * Returns ['ok' => bool, 'message' => string, 'data' => array]
     */
    public function processNibssInflow(array $payload): array
    {
        Log::info('processNibssInflow: raw payload', ['payload' => $payload]);

        if (($payload['data']['eventName'] ?? '') === 'internal_transfer.transaction.completed') {
            return $this->processInternalTransferCredit($payload);
        }

        if (($payload['data']['eventName'] ?? '') === 'internal_transfer.transaction.reversed') {
            return $this->processInternalTransferReversal($payload);
        }

        if (($payload['data']['eventName'] ?? '') === 'outward_transfer.transaction.completed') {
            return $this->processOutwardTransferSettlement($payload);
        }

        if (($payload['data']['eventName'] ?? '') === 'outward_transfer.transaction.failed') {
            return $this->processOutwardTransferFailed($payload);
        }

        $data = $payload['data'] ?? [];

        $txnRef        = trim((string) ($data['txnRef']        ?? ''));
        $fboAccount    = trim((string) ($data['fboAccountNumber'] ?? ''));
        $vasAccount    = trim((string) ($data['vasAccountNumber'] ?? ''));
        $amount        = (float) ($data['amount']    ?? 0);
        $status        = strtolower(trim((string) ($data['status']  ?? '')));
        $txnType       = strtoupper(trim((string) ($data['txnType'] ?? '')));
        $senderName    = trim((string) ($data['senderName']    ?? 'Unknown'));
        $senderAccount = trim((string) ($data['senderAccount'] ?? ''));
        $narration     = trim((string) ($data['narration']     ?? ''));
        $channel       = trim((string) ($data['channel']       ?? 'NIBSS INWARD'));
        $valueDate     = trim((string) ($data['valueDate']     ?? ''));
        $senderBank     = trim((string) ($data['senderBank']     ?? ''));
        Log::info('RexAppAdapter::processNibssInflow received', [
            'txnRef'     => $txnRef,
            'vasAccount' => $vasAccount,
            'fboAccount' => $fboAccount,
            'amount'     => $amount,
            'status'     => $status,
            'txnType'    => $txnType,
            'senderBank' => $senderBank,    
        ]);

        // ── 1. Validate ──────────────────────────────────────────────────────────
        if ($status !== 'success') {
            return ['ok' => false, 'message' => "Skipped: status is '{$status}', not 'success'.", 'data' => []];
        }
        if ($txnType !== 'CREDIT') {
            return ['ok' => false, 'message' => "Skipped: txnType is '{$txnType}', not 'CREDIT'.", 'data' => []];
        }
        if ($amount <= 0) {
            return ['ok' => false, 'message' => 'Skipped: amount must be greater than zero.', 'data' => []];
        }
        if ($txnRef === '') {
            return ['ok' => false, 'message' => 'Skipped: txnRef is empty.', 'data' => []];
        }
        if ($vasAccount === '') {
            return ['ok' => false, 'message' => 'Skipped: vasAccountNumber is empty.', 'data' => []];
        }

        // ── 2. Idempotency check ─────────────────────────────────────────────────
        $exists = DB::table('savings_transactions')
            ->where('reference', $txnRef)
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            Log::info('RexAppAdapter::processNibssInflow already processed', ['txnRef' => $txnRef]);
            return ['ok' => true, 'message' => 'Already processed.', 'data' => ['txnRef' => $txnRef, 'duplicate' => true]];
        }

        // ── 3. Resolve savings account ───────────────────────────────────────────
        $savings = Savings::withoutGlobalScopes()
            ->where('account_number', $vasAccount)
            ->first();

        if (! $savings) {
            Log::warning('RexAppAdapter::processNibssInflow savings account not found', [
                'vasAccountNumber' => $vasAccount,
                'txnRef'           => $txnRef,
            ]);
            return ['ok' => false, 'message' => "Savings account '{$vasAccount}' not found.", 'data' => []];
        }

        // ── 4. Resolve second-leg GL ─────────────────────────────────────────────
        $glMapping     = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();
        $secondLegCoa  = $glMapping?->bank_gl ?? (int) config('services.rex_app.nibss_inflow_gl');

        if (! $secondLegCoa) {
            Log::error('RexAppAdapter::processNibssInflow missing GL COA for NIBSS inflow', [
                'savings_id'         => $savings->id,
                'savings_product_id' => $savings->savings_product_id,
            ]);
            return ['ok' => false, 'message' => 'GL account not configured for this savings product. Set NIBSS_INFLOW_GL_COA_ID.', 'data' => []];
        }

        // ── 5. Parse value date ──────────────────────────────────────────────────
        try {
            $txDate = Carbon::parse($valueDate);
        } catch (\Throwable) {
            $txDate = now();
        }

        $fullNarration = "{$channel}: {$senderName}" . ($senderAccount !== '' ? "/{$senderAccount}" : '')
            . ($narration !== '' ? " - {$narration}" : '');

        // ── 6. Post credit via SavingsLedgerService ──────────────────────────────
        try {
            $batchRef = 'NIBSS-' . $txnRef;

            app(SavingsLedgerService::class)->postBatch([[
                'company_id'        => $savings->company_id,
                'branch_id'         => $savings->branch_id,
                'borrower_id'       => $savings->borrower_id,
                'savings_id'        => $savings->id,
                'direction'         => 'credit',
                'amount'            => $amount,
                'second_leg_coa_id' => $secondLegCoa,
                'transaction_date'  => $txDate->toDateString(),
                'transaction_time'  => $txDate->toTimeString(),
                'description'       => $narration !== '' ? $narration : $channel,
                'narration'         => $fullNarration,
                'reference'         => $txnRef,
                'link_id'           => $savings->id,
                'link_type'         => 'savings',
                'apply_holds'       => true,
                'status_id'         => 'successful',
                'posted_by_name'    => 'NIBSS INWARD',
                'data'              => [
                    'channel'        => $channel,
                    'receiver_name'   => $savings->account_name,
                    'receiver_account' => $savings->account_number,
                    'receiver_bank'   => config('services.rex_app.bank_name'),
                    'vas_account'    => $vasAccount,
                    'sender_name'    => $senderName,
                    'sender_account' => $senderAccount,
                    'sender_bank'    => $senderBank,
                    'nibss_ref'      => $txnRef,
                ],
            ]], [
                'batch_ref' => $batchRef,
                'now'       => now()->toDateTimeString(),
            ]);

            Log::info('RexAppAdapter::processNibssInflow credited successfully', [
                'txnRef'     => $txnRef,
                'savings_id' => $savings->id,
                'amount'     => $amount,
            ]);

            $borrower = Borrower::withoutGlobalScopes()->find($savings->borrower_id);
            if ($borrower) {
                event(new NibssInflowSucceeded(
                    borrower:   $borrower,
                    savings:    $savings,
                    amount:     $amount,
                    txnRef:     $txnRef,
                    senderName: $senderName,
                    senderBank: $senderBank,
                ));
            }

            return [
                'ok'      => true,
                'message' => 'Credit posted successfully.',
                'data'    => [
                    'txnRef'         => $txnRef,
                    'savings_id'     => $savings->id,
                    'account_number' => $vasAccount,
                    'fbo_account'    => $fboAccount,
                    'amount'         => $amount,
                    'batch_ref'      => $batchRef,
                    'sender_name'    => $senderName,
                    'sender_bank'    => $senderBank,
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('RexAppAdapter::processNibssInflow posting failed', [
                'txnRef' => $txnRef,
                'error'  => $e->getMessage(),
            ]);
            return ['ok' => false, 'message' => 'Ledger posting failed: ' . $e->getMessage(), 'data' => []];
        }
    }

    // --- Private helpers ---

    private function processInternalTransferCredit(array $payload): array
    {
        $outer  = $payload['data'] ?? [];
        $data   = $outer['data']   ?? [];

        $txnRef             = trim((string) ($data['txnRef']                   ?? ''));
        $beneficiaryAccount = trim((string) ($data['beneficiaryAccountNumber'] ?? ''));
        $amount             = (float) ($data['amount']                         ?? 0);
        $transactionStatus  = strtolower(trim((string) ($data['transactionStatus'] ?? '')));
        $sourceAccountName  = trim((string) ($data['sourceAccountName']        ?? 'Unknown'));
        $sourceAccountNo    = trim((string) ($data['sourceAccountNumber']      ?? ''));
        $sourceBankName     = trim((string) ($data['sourceBankName']           ?? ''));
        $narration          = trim((string) ($data['narration']                ?? ''));
        $channel            = trim((string) ($data['channel']                  ?? 'INTERNAL'));
        $transactionDate    = trim((string) ($data['transactionDate']          ?? ''));

        Log::info('RexAppAdapter::processInternalTransferCredit received', [
            'txnRef'             => $txnRef,
            'beneficiaryAccount' => $beneficiaryAccount,
            'amount'             => $amount,
            'transactionStatus'  => $transactionStatus,
        ]);

        // ── 1. Validate ──────────────────────────────────────────────────────────
        if ($transactionStatus !== 'success') {
            return ['ok' => false, 'message' => "Skipped: transactionStatus is '{$transactionStatus}', not 'success'.", 'data' => []];
        }
        if ($amount <= 0) {
            return ['ok' => false, 'message' => 'Skipped: amount must be greater than zero.', 'data' => []];
        }
        if ($txnRef === '') {
            return ['ok' => false, 'message' => 'Skipped: txnRef is empty.', 'data' => []];
        }
        if ($beneficiaryAccount === '') {
            return ['ok' => false, 'message' => 'Skipped: beneficiaryAccountNumber is empty.', 'data' => []];
        }

        // ── 2. Resolve savings account ───────────────────────────────────────────
        $savings = Savings::withoutGlobalScopes()
            ->where('account_number', $beneficiaryAccount)
            ->first();

        if (! $savings) {
            Log::warning('RexAppAdapter::processInternalTransferCredit savings account not found', [
                'beneficiaryAccountNumber' => $beneficiaryAccount,
                'txnRef'                   => $txnRef,
            ]);
            return ['ok' => false, 'message' => "Savings account '{$beneficiaryAccount}' not found.", 'data' => []];
        }

        // ── 3. Idempotency check ─────────────────────────────────────────────────
        // Scoped to beneficiary savings_id so the debit savings_transaction posted
        // by postInternalSavingsTransfer (same reference, different savings_id) does
        // not falsely block this credit posting.
        $exists = DB::table('savings_transactions')
            ->where('reference', $txnRef)
            ->where('savings_id', $savings->id)
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            Log::info('RexAppAdapter::processInternalTransferCredit already processed', ['txnRef' => $txnRef]);
            return ['ok' => true, 'message' => 'Already processed.', 'data' => ['txnRef' => $txnRef, 'duplicate' => true]];
        }

        // ── 4. Resolve second-leg GL ─────────────────────────────────────────────
        $glMapping    = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();
        $secondLegCoa = $glMapping?->internal_transfer_suspense_gl ?? $glMapping?->bank_gl ?? (int) config('services.rex_app.nibss_inflow_gl');

        if (! $secondLegCoa) {
            Log::error('RexAppAdapter::processInternalTransferCredit missing GL COA', [
                'savings_id'         => $savings->id,
                'savings_product_id' => $savings->savings_product_id,
            ]);
            return ['ok' => false, 'message' => 'GL account not configured for this savings product.', 'data' => []];
        }

        // ── 5. Parse transaction date ────────────────────────────────────────────
        try {
            $txDate = Carbon::parse($transactionDate);
        } catch (\Throwable) {
            $txDate = now();
        }

        $fullNarration = "INTERNAL: {$sourceAccountName}"
            . ($sourceAccountNo !== '' ? "/{$sourceAccountNo}" : '')
            . ($narration !== '' ? " - {$narration}" : '');

        // ── 6. Post credit via SavingsLedgerService ──────────────────────────────
        try {
            $batchRef = 'INTERNAL-' . $txnRef;

            app(SavingsLedgerService::class)->postBatch([[
                'company_id'        => $savings->company_id,
                'branch_id'         => $savings->branch_id,
                'borrower_id'       => $savings->borrower_id,
                'savings_id'        => $savings->id,
                'direction'         => 'credit',
                'amount'            => $amount,
                'second_leg_coa_id' => $secondLegCoa,
                'transaction_date'  => $txDate->toDateString(),
                'transaction_time'  => $txDate->toTimeString(),
                'description'       => $narration !== '' ? $narration : $channel,
                'narration'         => $fullNarration,
                'reference'         => $txnRef,
                'link_id'           => $savings->id,
                'link_type'         => 'savings',
                'apply_holds'       => true,
                'status_id'         => 'successful',
                'posted_by_name'    => 'system',
                'data'              => [
                    'channel'          => $channel,
                    'receiver_name'    => $savings->account_name,
                    'receiver_account' => $savings->account_number,
                    'receiver_bank'    => config('services.rex_app.bank_name'),
                    'sender_name'      => $sourceAccountName,
                    'sender_account'   => $sourceAccountNo,
                    'sender_bank'      => $sourceBankName,
                    'internal_ref'     => $txnRef,
                ],
            ]], [
                'batch_ref' => $batchRef,
                'now'       => now()->toDateTimeString(),
            ]);

            // Mark the sender's pending debit transaction as successful now that credit has landed
            DB::table('savings_transactions')
                ->where('reference', $txnRef)
                ->where('savings_id', '!=', $savings->id)
                ->where('status_id', 'pending')
                ->whereNull('deleted_at')
                ->update(['status_id' => 'successful', 'updated_at' => now()]);

            Log::info('RexAppAdapter::processInternalTransferCredit credited successfully', [
                'txnRef'     => $txnRef,
                'savings_id' => $savings->id,
                'amount'     => $amount,
            ]);

            return [
                'ok'      => true,
                'message' => 'Credit posted successfully.',
                'data'    => [
                    'txnRef'         => $txnRef,
                    'savings_id'     => $savings->id,
                    'account_number' => $beneficiaryAccount,
                    'amount'         => $amount,
                    'batch_ref'      => $batchRef,
                    'sender_name'    => $sourceAccountName,
                    'sender_bank'    => $sourceBankName,
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('RexAppAdapter::processInternalTransferCredit posting failed', [
                'txnRef' => $txnRef,
                'error'  => $e->getMessage(),
            ]);
            return ['ok' => false, 'message' => 'Ledger posting failed: ' . $e->getMessage(), 'data' => []];
        }
    }

    private function processInternalTransferReversal(array $payload): array
    {
        $outer = $payload['data'] ?? [];
        $data  = $outer['data']  ?? [];

        $txnRef            = trim((string) ($data['txnRef']                   ?? ''));
        $sourceAccountNo   = trim((string) ($data['sourceAccountNumber']      ?? ''));
        $amount            = (float) ($data['amount']                         ?? 0);
        $narration         = trim((string) ($data['narration']                ?? ''));
        $transactionDate   = trim((string) ($data['transactionDate']          ?? ''));

        Log::info('RexAppAdapter::processInternalTransferReversal received', [
            'txnRef'          => $txnRef,
            'sourceAccountNo' => $sourceAccountNo,
            'amount'          => $amount,
        ]);

        if ($txnRef === '' || $sourceAccountNo === '' || $amount <= 0) {
            return ['ok' => false, 'message' => 'Skipped: missing txnRef, sourceAccountNumber, or amount.', 'data' => []];
        }

        $savings = Savings::withoutGlobalScopes()
            ->where('account_number', $sourceAccountNo)
            ->first();

        if (! $savings) {
            Log::warning('RexAppAdapter::processInternalTransferReversal sender savings not found', ['sourceAccountNo' => $sourceAccountNo]);
            return ['ok' => false, 'message' => "Sender savings account '{$sourceAccountNo}' not found.", 'data' => []];
        }

        $reversalRef = 'REV-' . $txnRef;

        $alreadyReversed = DB::table('savings_transactions')
            ->where('reference', $reversalRef)
            ->where('savings_id', $savings->id)
            ->whereNull('deleted_at')
            ->exists();

        if ($alreadyReversed) {
            return ['ok' => true, 'message' => 'Already reversed.', 'data' => ['txnRef' => $txnRef, 'duplicate' => true]];
        }

        $glMapping  = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();
        $suspenseGl = $glMapping?->internal_transfer_suspense_gl ?? $glMapping?->bank_gl ?? (int) config('services.rex_app.nibss_inflow_gl');

        if (! $suspenseGl) {
            return ['ok' => false, 'message' => 'GL account not configured for this savings product.', 'data' => []];
        }

        try {
            $txDate = Carbon::parse($transactionDate);
        } catch (\Throwable) {
            $txDate = now();
        }

        try {
            app(SavingsLedgerService::class)->postBatch([[
                'company_id'        => $savings->company_id,
                'branch_id'         => $savings->branch_id,
                'borrower_id'       => $savings->borrower_id,
                'savings_id'        => $savings->id,
                'direction'         => 'credit',
                'amount'            => $amount,
                'second_leg_coa_id' => $suspenseGl,
                'transaction_date'  => $txDate->toDateString(),
                'transaction_time'  => $txDate->toTimeString(),
                'narration'         => $narration ?: "Reversal of {$txnRef}",
                'description'       => "Reversal of {$txnRef}",
                'reference'         => $reversalRef,
                'link_id'           => $savings->id,
                'link_type'         => 'savings',
                'apply_holds'       => false,
                'status_id'         => 'reversed',
                'posted_by_name'    => 'system',
            ]], ['batch_ref' => $reversalRef, 'now' => now()->toDateTimeString()]);

            // Mark the original sender debit as reversed
            DB::table('savings_transactions')
                ->where('reference', $txnRef)
                ->where('savings_id', $savings->id)
                ->whereIn('status_id', ['pending', 'successful'])
                ->whereNull('deleted_at')
                ->update(['status_id' => 'reversed', 'updated_at' => now()]);

            Log::info('RexAppAdapter::processInternalTransferReversal reversed successfully', [
                'txnRef'      => $txnRef,
                'reversalRef' => $reversalRef,
                'savings_id'  => $savings->id,
                'amount'      => $amount,
            ]);

            return ['ok' => true, 'message' => 'Reversal posted successfully.', 'data' => ['txnRef' => $txnRef, 'reversalRef' => $reversalRef]];
        } catch (\Throwable $e) {
            Log::error('RexAppAdapter::processInternalTransferReversal posting failed', [
                'txnRef' => $txnRef,
                'error'  => $e->getMessage(),
            ]);
            return ['ok' => false, 'message' => 'Reversal posting failed: ' . $e->getMessage(), 'data' => []];
        }
    }

    public function queryTransferStatus(string $reference): array
    {
        try {
            $config  = $this->getRexTransferConfig();
            $baseUrl = rtrim(preg_replace('#/interbank-transfer$#', '', $config['url']), '/');
            $url     = $baseUrl . '/transfer-status/' . urlencode($reference);

            if ($config['use_bearer']) {
                $response = Http::withToken($config['token'] ?? $config['secret'] ?? '')->get($url);
            } else {
                $response = Http::withHeaders([
                    'X-source-code' => $config['source_code'],
                ])->get($url);
            }

            $res    = $response->json() ?? [];
            $txnSt  = strtolower((string) ($res['data']['transactionStatus'] ?? $res['data']['status'] ?? ''));
            $isSucc = in_array($res['responseCode'] ?? '', ['000', '001'], true)
                || ($res['success'] ?? false) === true
                || in_array($txnSt, ['success', 'successful'], true);
            $isFail = in_array($txnSt, ['failed', 'failure', 'reversed'], true)
                || (isset($res['error']) && !$isSucc);

            Log::info('queryTransferStatus: response', ['reference' => $reference, 'response' => $res]);

            return [
                'status'    => $isSucc ? 'success' : ($isFail ? 'failed' : 'processing'),
                'reference' => $res['data']['tranUniqRefNo'] ?? $res['data']['txnRef'] ?? $reference,
                'message'   => $res['message'] ?? $res['responseMessage'] ?? '',
            ];
        } catch (\Throwable $e) {
            Log::warning('queryTransferStatus: exception', ['reference' => $reference, 'error' => $e->getMessage()]);
            return ['status' => 'unknown', 'reference' => $reference, 'message' => $e->getMessage()];
        }
    }

    private function processOutwardTransferSettlement(array $payload): array
    {
        $outer  = $payload['data'] ?? [];
        $data   = $outer['data']   ?? [];

        $txnRef           = trim((string) ($data['txnRef']               ?? ''));
        $sourceAccountNo  = trim((string) ($data['sourceAccountNumber']  ?? ''));
        $amount           = (float) ($data['amount']                     ?? 0);
        $narration        = trim((string) ($data['narration']            ?? ''));
        $transactionDate  = trim((string) ($data['transactionDate']      ?? ''));

        Log::info('RexAppAdapter::processOutwardTransferSettlement received', [
            'txnRef'         => $txnRef,
            'sourceAccountNo' => $sourceAccountNo,
            'amount'         => $amount,
        ]);

        if ($txnRef === '' || $sourceAccountNo === '' || $amount <= 0) {
            return ['ok' => false, 'message' => 'Skipped: missing txnRef, sourceAccountNumber, or amount.', 'data' => []];
        }

        $savings = Savings::withoutGlobalScopes()
            ->where('account_number', $sourceAccountNo)
            ->first();

        if (! $savings) {
            Log::warning('RexAppAdapter::processOutwardTransferSettlement savings not found', ['sourceAccountNo' => $sourceAccountNo]);
            return ['ok' => false, 'message' => "Savings account '{$sourceAccountNo}' not found.", 'data' => []];
        }

        $settleRef = 'SETTLE-' . $txnRef;

        $alreadySettled = DB::table('journals')
            ->where('batch_ref', $settleRef)
            ->exists();

        if ($alreadySettled) {
            return ['ok' => true, 'message' => 'Already settled.', 'data' => ['txnRef' => $txnRef, 'duplicate' => true]];
        }

        $glMapping  = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();
        $suspenseGl = $glMapping?->outward_transfer_suspense_gl ?? $glMapping?->bank_gl;
        $bankGl     = $glMapping?->bank_gl;

        if (! $suspenseGl || ! $bankGl) {
            Log::error('RexAppAdapter::processOutwardTransferSettlement missing GL', ['savings_id' => $savings->id]);
            return ['ok' => false, 'message' => 'GL account not configured for this savings product.', 'data' => []];
        }

        try {
            $txDate      = Carbon::parse($transactionDate);
        } catch (\Throwable) {
            $txDate = now();
        }

        $journalDate = $txDate->toDateString();
        $description = "{$settleRef} - outward transfer settlement {$sourceAccountNo}";

        try {
            DB::transaction(function () use (
                $savings, $suspenseGl, $bankGl, $amount,
                $narration, $journalDate, $description, $settleRef, $txnRef,
            ) {
                // Post settlement clearing: Dr suspense → Cr bank_gl
                app(SavingsLedgerService::class)->post([
                    [
                        'coa_id'        => (int) $suspenseGl,
                        'type'          => 'debit',
                        'debit_amount'  => $amount,
                        'credit_amount' => 0,
                        'narration'     => $narration ?: "Outward transfer settlement {$txnRef}",
                        'description'   => $description,
                        'journal_date'  => $journalDate,
                        'company_id'    => $savings->company_id,
                        'branch_id'     => $savings->branch_id,
                        'link_id'       => $savings->id,
                        'link_type'     => 'savings',
                        'batch_ref'     => $settleRef,
                        'status'        => 'approved',
                    ],
                    [
                        'coa_id'        => (int) $bankGl,
                        'type'          => 'credit',
                        'debit_amount'  => 0,
                        'credit_amount' => $amount,
                        'narration'     => $narration ?: "Outward transfer settlement {$txnRef}",
                        'description'   => $description,
                        'journal_date'  => $journalDate,
                        'company_id'    => $savings->company_id,
                        'branch_id'     => $savings->branch_id,
                        'link_id'       => $savings->id,
                        'link_type'     => 'savings',
                        'batch_ref'     => $settleRef,
                        'status'        => 'approved',
                    ],
                ]);

                // Promote any still-pending outward debit row to successful
                DB::table('savings_transactions')
                    ->where('reference', $txnRef)
                    ->where('savings_id', $savings->id)
                    ->where('status_id', 'pending')
                    ->whereNull('deleted_at')
                    ->update(['status_id' => 'successful', 'updated_at' => now()]);
            });

            Log::info('RexAppAdapter::processOutwardTransferSettlement settled successfully', [
                'txnRef'     => $txnRef,
                'settleRef'  => $settleRef,
                'savings_id' => $savings->id,
                'amount'     => $amount,
            ]);

            return ['ok' => true, 'message' => 'Settlement posted successfully.', 'data' => ['txnRef' => $txnRef, 'settleRef' => $settleRef]];
        } catch (\Throwable $e) {
            Log::error('RexAppAdapter::processOutwardTransferSettlement posting failed', [
                'txnRef' => $txnRef,
                'error'  => $e->getMessage(),
            ]);
            return ['ok' => false, 'message' => 'Settlement posting failed: ' . $e->getMessage(), 'data' => []];
        }
    }

    private function processOutwardTransferFailed(array $payload): array
    {
        $outer  = $payload['data'] ?? [];
        $data   = $outer['data']   ?? [];

        $txnRef          = trim((string) ($data['txnRef']               ?? ''));
        $sourceAccountNo = trim((string) ($data['sourceAccountNumber']  ?? ''));
        $amount          = (float) ($data['amount']                     ?? 0);
        $narration       = trim((string) ($data['narration']            ?? ''));

        Log::info('RexAppAdapter::processOutwardTransferFailed received', [
            'txnRef'          => $txnRef,
            'sourceAccountNo' => $sourceAccountNo,
            'amount'          => $amount,
        ]);

        if ($txnRef === '' || $sourceAccountNo === '' || $amount <= 0) {
            return ['ok' => false, 'message' => 'Skipped: missing txnRef, sourceAccountNumber, or amount.', 'data' => []];
        }

        $savings = Savings::withoutGlobalScopes()
            ->where('account_number', $sourceAccountNo)
            ->first();

        if (! $savings) {
            Log::warning('RexAppAdapter::processOutwardTransferFailed savings not found', ['sourceAccountNo' => $sourceAccountNo]);
            return ['ok' => false, 'message' => "Savings account '{$sourceAccountNo}' not found.", 'data' => []];
        }

        $alreadyHandled = DB::table('savings_transactions')
            ->where('reference', $txnRef)
            ->where('savings_id', $savings->id)
            ->whereIn('status_id', ['failed', 'reversed'])
            ->whereNull('deleted_at')
            ->exists();

        if ($alreadyHandled) {
            return ['ok' => true, 'message' => 'Already failed/reversed.', 'data' => ['txnRef' => $txnRef, 'duplicate' => true]];
        }

        $glMapping  = AccountGlMapping::withoutGlobalScopes()
            ->where('product_type', 'savings')
            ->where('product_id', $savings->savings_product_id)
            ->first();
        $suspenseGl = $glMapping?->outward_transfer_suspense_gl ?? $glMapping?->bank_gl;

        if (! $suspenseGl) {
            Log::error('RexAppAdapter::processOutwardTransferFailed missing GL', ['savings_id' => $savings->id]);
            return ['ok' => false, 'message' => 'GL account not configured for this savings product.', 'data' => []];
        }

        $reversalRef = 'REV-' . $txnRef;

        try {
            DB::transaction(function () use ($savings, $suspenseGl, $amount, $narration, $txnRef, $reversalRef) {
                // Mark the pending debit as failed
                DB::table('savings_transactions')
                    ->where('reference', $txnRef)
                    ->where('savings_id', $savings->id)
                    ->where('status_id', 'pending')
                    ->whereNull('deleted_at')
                    ->update(['status_id' => 'failed', 'updated_at' => now()]);

                // Post GL reversal (Dr suspense / Cr control_gl) + restore balance
                app(SavingsLedgerService::class)->postBatch([[
                    'company_id'        => $savings->company_id,
                    'branch_id'         => $savings->branch_id,
                    'borrower_id'       => $savings->borrower_id,
                    'savings_id'        => $savings->id,
                    'direction'         => 'credit',
                    'amount'            => $amount,
                    'second_leg_coa_id' => $suspenseGl,
                    'transaction_date'  => now()->toDateString(),
                    'transaction_time'  => now()->toTimeString(),
                    'narration'         => $narration ?: "Reversal of failed outward transfer {$txnRef}",
                    'description'       => "Reversal of {$txnRef}",
                    'reference'         => $reversalRef,
                    'link_id'           => $savings->id,
                    'link_type'         => 'savings',
                    'apply_holds'       => false,
                    'status_id'         => 'reversed',
                    'posted_by_name'    => 'system',
                ]], ['batch_ref' => $reversalRef, 'now' => now()->toDateTimeString(), 'skip_transaction' => true]);
            });

            Log::info('RexAppAdapter::processOutwardTransferFailed reversed successfully', [
                'txnRef'      => $txnRef,
                'reversalRef' => $reversalRef,
                'savings_id'  => $savings->id,
                'amount'      => $amount,
            ]);

            return ['ok' => true, 'message' => 'Outward transfer reversed successfully.', 'data' => ['txnRef' => $txnRef, 'reversalRef' => $reversalRef]];
        } catch (\Throwable $e) {
            Log::error('RexAppAdapter::processOutwardTransferFailed reversal posting failed', [
                'txnRef' => $txnRef,
                'error'  => $e->getMessage(),
            ]);
            return ['ok' => false, 'message' => 'Reversal posting failed: ' . $e->getMessage(), 'data' => []];
        }
    }

    private function fakeInterBankNameInquiry(
        Savings $savings,
        string  $bankCode,
        string  $accountNumber,
        array   $banks,
    ): array {
        $bankName  = $banks[$bankCode] ?? 'Unknown Bank';
        $reference = 'local-mock-' . $bankCode . '-' . $accountNumber;

        $normalizedResponse = [
            'responseCode'    => '000',
            'responseMessage' => 'Name inquiry successful (local mock)',
            'data'            => [
                'accountName'    => 'John Doe',
                'recipient_code' => $reference,
                'details'        => [
                    'account_number' => $accountNumber,
                    'account_name'   => 'John Doe',
                    'bank_code'      => $bankCode,
                    'bank_name'      => $bankName,
                ],
            ],
        ];

        $context = $this->resolveNameEnquiryContext($savings);

        if (!empty($context['company_id'])) {
            DB::table('name_enquiries')->insert([
                'company_id'    => $context['company_id'],
                'branch_id'     => $context['branch_id'],
                'borrower_id'   => $context['borrower_id'],
                'type'          => 'NAME_ENQUIRY',
                'provider_code' => 'rexapp',
                'reference'     => $reference,
                'resolved_name' => 'John Doe',
                'raw_response'  => json_encode($normalizedResponse),
                'success'       => 1,
                'bank_name'     => $bankName,
                'bank_code'     => $bankCode,
                'service_type'  => 'NAME_ENQUIRY',
                'product_code'  => $accountNumber,
                'initiated_by'  => auth()->check() ? auth()->user()->name : 'SYSTEM',
                'source_ip'     => request()->ip(),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }

        return [
            'status'  => true,
            'message' => 'Name inquiry successful (local mock)',
            'data'    => [
                'recipient_code'    => $reference,
                'account_number'    => $accountNumber,
                'account_name'      => 'John Doe',
                'bank_code'         => $bankCode,
                'bank_name'         => $bankName,
                'provider_response' => $normalizedResponse['data'],
            ],
        ];
    }

    private function getConfig(): array
    {
        $isLive = in_array(app()->environment(), ['production', 'staging'], true);

        return [
            'base_url' => $isLive
                ? rtrim(config('services.rex_app.base_url', ''), '/')
                : config('services.rex_app.base_url_dev', ''),
            'api_key'  => $isLive
                ? config('services.rex_app.api_key', '')
                : config('services.rex_app.api_key_dev', ''),
        ];
    }

    // sendMoney still uses the old RexBank transfer endpoint — unchanged per spec
    private function getRexTransferConfig(): array
    {
        $isLive = app()->environment(['production', 'staging']);

        if ($isLive) {
            return [
                'url'        => 'https://rexbank.globalaccelerex.com/baas/api/v1/services/virtual-account/interbank-transfer',
                'source_code' => 'Rexgo',
                'secret'     => config('services.rex_app.transfer_secret'),
                'use_bearer' => true,
            ];
        }

        return [
            'url'        => 'https://baascore-dev.rexafrica.com/baas/api/v1/services/virtual-account/interbank-transfer',
            'source_code' => 'Rexgo',
            'token'      => config('services.rex_app.api_key_dev'),
            'use_bearer' => true,
        ];
    }

    private function getRexInternalTransferConfig(): array
    {
        $isLive = app()->environment(['production', 'staging']);
        $base   = $isLive
            ? config('services.rex_app.base_url')
            : config('services.rex_app.base_url_dev', config('services.rex_app.base_url'));

        return [
            'url'   => rtrim($base, '/') . '/services/virtual-account/internal-transfer',
            'token' => $isLive
                ? config('services.rex_app.api_key')
                : config('services.rex_app.api_key_dev', config('services.rex_app.api_key')),
        ];
    }


    private function sendRexInternalTransfer(
        array  $result,
        string $sourceAccount,
        string $beneficiaryAcct,
        float  $amount,
        string $narration,
        array  $detailsArr,
        ?int   $borrowerId,
    ): array {
        $config = $this->getRexInternalTransferConfig();

        $location = $borrowerId
            ? DB::table('borrower_locations')
                ->where('borrower_id', $borrowerId)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderByDesc('recorded_at')
                ->select('latitude', 'longitude')
                ->first()
            : null;

        $geolocation = $location ? "{$location->latitude},{$location->longitude}" : '';
        $channel     = request()->attributes->get('x_channel', 'system');


   
        $payload = [
            'sourceAccountNo'      => $sourceAccount,
            'beneficiaryAccountNo' => $beneficiaryAcct,
            'geolocation'          => $geolocation,
            'amount'               => $amount,
            'narration'            => $narration,
            'channel'              => strtoupper($channel),
            'reference'            => $result['data']['reference'] ?? uniqid('TRF-'),
        ];

        Log::info('sendRexInternalTransfer: payload', ['payload' => $payload]);

        // dd($config['url'], $payload);

        $response = Http::withToken($config['token'])
            ->post($config['url'], $payload);

        $res = $response->json() ?? [];

        $this->logger->log($config['url'], $payload, $res, 'POST', $response->status(), $borrowerId);

        Log::info('sendRexInternalTransfer: response', ['response' => $res]);

        $resData           = $res['data'] ?? [];
        $transactionStatus = strtolower((string) ($resData['transactionStatus'] ?? ''));
        $isSuccess         = ($res['success'] ?? false) === true
            || in_array($transactionStatus, ['processing', 'success', 'successful'], true)
            || in_array($res['responseCode'] ?? '', ['000', '001'], true);

        if ($isSuccess) {
            $result['data']['status']      = 'success';
            $result['data']['message']     = $res['message'] ?? $res['responseMessage'] ?? 'Transfer successful';
            $result['data']['reference']   = $resData['txnRef'] ?? $res['data']['data']['tranUniqRefNo'] ?? $result['data']['reference'];
            $result['data']['beneficiary'] = $detailsArr['data']['details'];
        } else {
            Log::critical('sendRexInternalTransfer: failed after CBA debit. Manual reconciliation required.', [
                'ref'     => $result['data']['reference'],
                'code'    => $res['responseCode'] ?? null,
                'message' => $res['message'] ?? $res['responseMessage'] ?? null,
            ]);

            $result['data']['status']        = 'failed';
            $result['data']['message']       = $res['message'] ?? $res['responseMessage'] ?? 'Transfer failed';
            $result['data']['reference']     = $resData['txnRef'] ?? $res['data']['data']['tranUniqRefNo'] ?? null;
            $result['error']                 = $res['message'] ?? $res['responseMessage'] ?? 'Transfer failed';
            $result['data']['error_code']    = $res['responseCode'] ?? 'Unknown';
            $result['data']['error_details'] = $resData ?? null;
        }

        return $result;
    }

    private function findExistingNameInquiry(string $bankCode, string $accountNumber, int $borrowerId): ?stdClass
    {
        return DB::table('name_enquiries')
            ->where('product_code', $accountNumber)
            ->where('service_type', 'NAME_ENQUIRY')
            ->where('bank_code', $bankCode)
            ->where('borrower_id', $borrowerId)
            ->whereNotNull('reference')
            ->orderByDesc('id')
            ->first();
    }

    private function resolveNameEnquiryContext(?Savings $savings): array
    {
        $companyId = $savings?->company_id ?? 9;
        $branchId = $savings?->branch_id ?? 1;
        $borrowerId = $savings?->borrower_id;

        if ((!$companyId || !$branchId) && $borrowerId) {
            $borrower = DB::table('borrowers')
                ->where('id', $borrowerId)
                ->first(['company_id', 'branch_id']);

            $companyId = $companyId ?: ($borrower->company_id ?? null);
            $branchId = $branchId ?: ($borrower->branch_id ?? null);
        }

        return [
            'company_id' => $companyId ? (int) $companyId : null,
            'branch_id' => $branchId ? (int) $branchId : null,
            'borrower_id' => $borrowerId ? (int) $borrowerId : null,
        ];
    }

    private function formatStoredNameInquiryResponse(stdClass $nameEnquiry): array
    {
        $rawResponse = json_decode($nameEnquiry->raw_response ?? '{}', true);
        $details = is_array($rawResponse['data']['details'] ?? null) ? $rawResponse['data']['details'] : [];

        return [
            'status'  => (bool) ($nameEnquiry->success ?? false),
            'message' => $rawResponse['responseMessage']
                ?? ((bool) ($nameEnquiry->success ?? false) ? 'Name inquiry successful' : 'Name inquiry failed'),
            'data'    => [
                'recipient_code'    => $nameEnquiry->reference,
                'account_number'    => $details['account_number'] ?? null,
                'account_name'      => $nameEnquiry->resolved_name,
                'bank_code'         => $nameEnquiry->bank_code,
                'bank_name'         => $nameEnquiry->bank_name,
                'provider_response' => is_array($rawResponse['data'] ?? null) ? $rawResponse['data'] : [],
            ],
        ];
    }

    private function formatRexAccountEnquiryResponse(stdClass $nameEnquiry): array
    {
        $rawResponse  = json_decode($nameEnquiry->raw_response ?? '{}', true);
        $responseData = $rawResponse['data'] ?? [];
        $details = is_array($responseData['details'] ?? null) ? $responseData['details'] : [];

        return [
            'status'  => (bool) ($nameEnquiry->success ?? false),
            'message' => (bool) ($nameEnquiry->success ?? false) ? 'Name enquiry successful' : 'Name enquiry failed',
            'data'    => [
                'recipient_code' => $nameEnquiry->reference,
                'account_number' => $details['account_number'] ?? $responseData['accountNumber'] ?? null,
                'account_name'   => $nameEnquiry->resolved_name,
                'bank_code'      => $nameEnquiry->bank_code,
                'bank_name'      => $nameEnquiry->bank_name,
            ],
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
        $file  = resource_path('data/rex-bank-codes.csv');
        if (!is_file($file) || !is_readable($file)) {
            return $banks;
        }

        $cacheKey = 'rex_bank_code_map:' . md5($file . '|' . (string) filemtime($file));

        return Cache::rememberForever($cacheKey, function () use ($file, $banks) {
            if (($handle = fopen($file, 'r')) === false) {
                return $banks;
            }

            fgetcsv($handle); // skip header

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

<?php

namespace App\Http\Controllers;

use App\Events\BillPaymentSucceeded;
use App\Models\AccountGlMapping;
use App\Models\BillProvider;
use App\Models\ChartOfAccount;
use App\Models\Journal;
use App\Models\NameEnquiry;
use App\Models\Savings;
use App\Models\SavingsProduct;
use App\Models\SavingsTransaction;
use Illuminate\Http\Request;
use App\Services\Bills\BillProviderBalanceService;
use App\Services\Bills\BillsService;
use App\Services\ChartOfAccountService;
use App\Services\SavingsLedgerService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillsController extends Controller
{
    use ApiResponse;

    private function borrowerDisplayName(?\App\Models\Borrower $borrower): ?string
    {
        if (!$borrower) {
            return null;
        }

        $name = trim(implode(' ', array_filter([
            $borrower->first_name ?? null,
            $borrower->middle_name ?? null,
            $borrower->last_name ?? null,
        ])));

        if ($name !== '') {
            return $name;
        }

        return $borrower->business_name ?? null;
    }

    private function buildBillEntry(
        \App\Models\Savings $savings,
        float $amount,
        string $description,
        string $narration,
        string $reference,
        AccountGlMapping $mapping,
        string $billType,
        array $extra = [],
    ): array {
        $feeAmount = (float) (($mapping->bill_type_fees ?? [])[$billType] ?? 0);
        $netAmount = round($amount - $feeAmount, 2);
        $canSplit  = $feeAmount > 0 && $netAmount > 0 && !empty($mapping->interest_income_gl);

        $entry = array_merge([
            'savings_id'       => $savings->id,
            'borrower_id'      => $savings->borrower_id,
            'direction'        => 'debit',
            'amount'           => $amount,
            'transaction_date' => now()->toDateString(),
            'transaction_time' => now()->toTimeString(),
            'description'      => $description,
            'narration'        => $narration,
            'reference'        => $reference,
            'company_id'       => $savings->company_id,
            'branch_id'        => $savings->branch_id,
            'link_id'          => $savings->id,
            'link_type'        => 'savings',
            'apply_holds'      => false,
            'status_id'        => 'successful',
        ], $extra);

        if ($canSplit) {
            $entry['second_legs'] = [
                ['coa_id' => (int) $mapping->control_gl,         'amount' => $netAmount],
                ['coa_id' => (int) $mapping->interest_income_gl,  'amount' => $feeAmount],
            ];
        } else {
            $entry['second_leg_coa_id'] = (int) $mapping->control_gl;
        }

        return $entry;
    }

    public function index()
    {
        $providers = BillProvider::all();
        $chartOfAccounts = ChartOfAccount::where('company_id', auth()->user()->company_id)->get();
        $routedFor = \App\Models\BillProviderRoute::where('is_active', true)
            ->orderBy('priority')
            ->get()
            ->groupBy('bill_provider_id');
        return view('bills_provider.index', compact(['providers', 'chartOfAccounts', 'routedFor']));
    }

    public function create(Request $request, $id = null)
    {


        if ($id) {
            $id = base64_decode($id);
        }

        if ($request->isMethod('post')) {
            $request->validate([
                // Must name an adapter rexmobileapp has (BillsProviderFactory), or
                // nothing can ever be routed to it.
                'name'          => ['required', 'string', function ($attribute, $value, $fail) {
                    if (! array_key_exists(strtolower(trim((string) $value)), (array) config('bills.capabilities', []))) {
                        $fail('Provider name must be one of: ' . implode(', ', array_keys((array) config('bills.capabilities', []))) . '.');
                    }
                }],
                'display_name'  => 'required|string',
                'configuration' => 'nullable|string',
                'status'        => 'required|string',
                'control_gl'    => 'required',
                'income_gl'     => 'required',
                'income_mode'   => 'required|in:instant,deferred',
                'bill_type_fees.*' => 'nullable|numeric|min:0',
            ]);

            $requestData = $request->all();
            $requestData['type'] = is_array($request->type) ? implode(',', $request->type) : null;
            $requestData['status'] = $request->status == 'active' ? 'active' : 'inactive';
            // Several providers are active at once now — each bill type is routed to
            // its own provider on the Bill Routing screen — so activating one no
            // longer deactivates the others.

            $biller = BillProvider::updateOrCreate(['id' => $id], $requestData);

            //create accountglmapping
            // Build per-type fee map — only store types with a positive fee.
            $billTypeFees = collect($request->input('bill_type_fees', []))
                ->map(fn($v) => (float) $v)
                ->filter(fn($v) => $v > 0)
                ->toArray();

            $glData = [
                'product_type'       => 'bills_payment',
                'product_id'         => $biller->id,
                'control_gl'         => $request->control_gl ?? null,
                'interest_income_gl' => $request->income_gl ?? null,
                'income_mode'        => $request->income_mode,
                'bill_type_fees'     => !empty($billTypeFees) ? $billTypeFees : null,
                'branch_id'          => auth()->user()->branch_id,
                'company_id'         => auth()->user()->company_id,
            ];

            $glMapping = AccountGlMapping::where('product_id', $biller->id)
                ->where('product_type', 'bills_payment')
                ->first();

            if ($glMapping) {
                $glMapping->fill($glData)->save();
            } else {
                AccountGlMapping::create($glData);
            }

            return redirect()->route('bills_providers.index')->with('success', 'Bill Provider added successfully.');
        }


        $mapping = AccountGlMapping::where('product_type', 'bills_payment')
            ->where('product_id', $id)
            ->first();
        $chartOfAccounts = ChartOfAccount::where('company_id', auth()->user()->company_id)->get();
        $data = [
            'chartOfAccounts' => $chartOfAccounts,
        ];
        $provider = $id ? BillProvider::find($id) : new BillProvider();
        return view('bills_provider.add_provider', compact(['provider', 'data', 'mapping']));
    }


    public function destroy(BillProvider $provider)
    {
        $provider->delete();
        return redirect()->route('bills_providers.index')
            ->with('success', 'BillProvider deleted successfully.');
    }




    public function fundProvider(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'bank_gl' => 'required|exists:chart_of_accounts,id',
        ]);

        DB::beginTransaction();
        try {
            $provider = BillProvider::findOrFail($id);
            $amount = $request->amount;

            // Update provider balance
            $provider->balance += $amount;
            $provider->save();

            // Get provider GL mapping
            $mapping = AccountGlMapping::where('product_type', 'bills_payment')
                ->where('product_id', $provider->id)
                ->first();

            if (!$mapping) {
                return back()->with('error', 'No GL mapping found for Bill provider!');
            }

            $batch_ref = uniqid();
            // Post journal entries
            // Debit provider GL
            Journal::create([
                'type' => 'debit',
                'description' => 'Provider Wallet Funding',
                'link_id' => $provider->id,
                'link_type' => 'bills_payment',
                'debit_amount' => $amount,
                'journal_date' => now(),
                'narration' => 'Funding Bill Provider Wallet',
                'coa_id' => $mapping->control_gl,
                'batch_ref' =>  $batch_ref,
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
            ]);

            // Credit bank GL
            Journal::create([
                'type' => 'credit',
                'description' => 'Provider Wallet Funding',
                'link_id' => $provider->id,
                'link_type' => 'bills_payment',
                'credit_amount' => $amount,
                'journal_date' => now(),
                'narration' => 'Funding Bill Provider Wallet',
                'coa_id' => $request->bank_gl,
                'batch_ref' =>  $batch_ref,
                'company_id' => auth()->user()->company_id,
                'branch_id' => auth()->user()->branch_id,
            ]);

            DB::commit();
            return back()->with('success', 'Provider wallet funded successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error funding provider wallet: ' . $e->getMessage());
        }
    }



    public function requeryTransaction(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required|integer|exists:savings_transactions,id',
        ]);

        $transaction = SavingsTransaction::find($request->transaction_id);

        if (!$transaction || !$transaction->data) {
            return $this->error('Transaction or customer reference not found.', 404);
        }

        $payload = json_decode($transaction->data, true);
        // dd($payload);
        try {
            $service = new BillsService();
            $res = $service->requery($payload);
            // Call the Topupbox API
            $status = $res['status'] == "2000" ? 'Transaction Successful' : 'Transaction failed';
            return response()->json([
                'status' => 'success',
                'message' => $status,
                'data' => $res['data']
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Requery failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function requeryByOrderId(string $orderId): \Illuminate\Http\JsonResponse
    {
        try {
            $service = new BillsService();
            $res     = $service->requery(['order_id' => $orderId]);

            $succeeded = in_array($res['status'] ?? null, ['success', 'SUCCESS', '2000', 200, 100, '100'], true);
            $data      = $res['data'] ?? [];

            return response()->json([
                'status' => $succeeded ? 'success' : 'error',
                'data'   => [
                    'transaction_reference' => $data['id']          ?? $data['vendRef']   ?? $orderId,
                    'order_id'              => $data['orderId']      ?? $orderId,
                    'meter_number'          => $data['meter']        ?? $data['meterNo']   ?? null,
                    'disco'                 => $data['disco']        ?? null,
                    'amount'                => $data['totalAmountPaid'] ?? $data['amount'] ?? null,
                    'token'                 => $data['token']        ?? null,
                    'units'                 => $data['units']        ?? null,
                    'customer_name'         => $data['name']         ?? null,
                    'transaction_status'    => $data['status']       ?? ($succeeded ? 'success' : 'failed'),
                    'response_time'         => $data['transactionDate'] ?? now()->toDateTimeString(),
                ],
                'message' => $res['message'] ?? ($succeeded ? 'Transaction found' : 'Transaction not found or failed'),
            ], $succeeded ? 200 : 422);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Requery failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function buyAirtime(Request $request)
    {
        $request->validate([
            'phone'   => 'required|regex:/^0\d{10}$/',
            'amount'  => 'required|numeric|min:50',
            'network' => 'required|string|in:mtn,glo,airtel,9mobile',
            'account_number'  => 'required|string|min:9|max:10',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        //start DB transaction
        try {
            DB::beginTransaction();

            $service = new BillsService();

            // Get the authenticated user and their savings account
            $borrowerId = auth()->guard('borrower')->user()->id;
            $savings = Savings::where('borrower_id', $borrowerId)
                ->where('account_number', $request->account_number)
                ->where('status', 'active')
                ->first();

            if (!$savings) {
                return $this->error('Customer does not have active savings account!', 404);
            }

            //check if customer has sufficient balance
            if ($savings->available_balance < $request->amount) {
                return $this->error("Insufficient balance, you have left N$savings->available_balance", 400);
            }


            // Find the configured bills provider by env BILLS_PROVIDER
            $providerName = config('bills.default');
            $activeProvider = BillProvider::where('name', $providerName)->first();
            if (!$activeProvider) {
                return $this->error("No Bill provider record found for '$providerName'. Check BILLS_PROVIDER env.", 404);
            }

            $mapping = AccountGlMapping::where('product_type', 'bills_payment')
                ->where('product_id', $activeProvider->id)
                ->first();

            if (!$mapping) {
                return $this->error('No GL mapping found for Bill provider!', 404);
            }

            //is there enough money in provider wallet
            if ($activeProvider->balance < $request->amount) {
                //send email to Admin to reload

                return $this->error('This service is not available at the moment! Please try again in 30mins', 404);
            }

            // Attempt to buy airtime
            $response = $service->buy_airtime([
                'phone'       => $request->phone,
                'amount'      => $request->amount,
                'network'     => $request->network,
            ]);

            if (($response['status'] ?? null) == "2000" || ($response['messageFromNetwork'] ?? null) == "Success") {
                $reference = $response['referenceNumber']
                    ?? $response['customer_reference']
                    ?? ('BILL-AIR-' . strtoupper(Str::random(8)));

                $desc = 'Airtime purchase for ' . $request->phone;
                app(SavingsLedgerService::class)->postBatch([
                    $this->buildBillEntry($savings, (float) $request->amount, $desc, $desc, $reference, $mapping, 'airtime', [
                        'data' => $response,
                    ]),
                ], ['batch_ref' => $reference, 'now' => now()->toDateTimeString(), 'skip_transaction' => false]);

                // $savings->refresh();

                app(BillProviderBalanceService::class)->recordSuccessfulPurchase($activeProvider, (float) $request->amount, $service);

                //end DB transaction
                DB::commit();

                event(new BillPaymentSucceeded(
                    borrower:  auth()->guard('borrower')->user(),
                    savings:   $savings,
                    billType:  'airtime',
                    amount:    (float) $request->amount,
                    recipient: $request->phone,
                    reference: $reference,
                ));

                return response()->json(['status' => 'success', 'message' => 'Airtime purchased successfully.', 'data' => $response]);
            } else {
                //end DB transaction
                DB::commit();

                return response()->json(['status' => 'error', 'message' => 'Airtime purchase failed.']);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Transaction failed: ' . $e->getMessage()], 500);
        }
    }



    public function get_data_plans(Request $request)
    {
        $request->validate([
            'network' => 'required|string|in:mtn,glo,airtel,9mobile',
        ]);

        try {
            $service = new BillsService();
            $response = $service->get_data_plans($request->network);

            return response()->json([
                'status' => 'success',
                'data' => $response['data']
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch data plans: ' . $e->getMessage()
            ], 500);
        }
    }


    public function buyData(Request $request)
    {
        $request->validate([
            'amount'  => 'required|numeric|min:50',
            'phone'    => 'required|regex:/^0\d{10}$/',
            'tariffTypeId' => 'required|string', // depends on provider (e.g. MTN1GB)
            'network' => 'required|string|max:15',
            'account_number'=>'required|string|min:9|max:10',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);


        try {
            DB::beginTransaction();

            $service = new BillsService();


            // Get the authenticated user and their savings account
            $borrowerId = auth()->guard('borrower')->user()->id;
            $savings = Savings::where('borrower_id', $borrowerId)
                ->where('account_number', $request->account_number)
                ->where('status', 'active')
                ->first();

            if (!$savings) {
                return $this->error('Customer does not have active savings account!', 404);
            }

            //check if customer has sufficient balance
            if ($savings->available_balance < $request->amount) {
                return $this->error("Insufficient balance, you have left N$savings->available_balance", 400);
            }


            // Find the configured bills provider by env BILLS_PROVIDER
            $providerName = config('bills.default');
            $activeProvider = BillProvider::where('name', $providerName)->first();
            if (!$activeProvider) {
                return $this->error("No Bill provider record found for '$providerName'. Check BILLS_PROVIDER env.", 404);
            }

            $mapping = AccountGlMapping::where('product_type', 'bills_payment')
                ->where('product_id', $activeProvider->id)
                ->first();

            if (!$mapping) {
                return $this->error('No GL mapping found for Bill provider!', 404);
            }

            //is there enough money in provider wallet
            if ($activeProvider->balance < $request->amount) {
                //send email to Admin to reload

                return $this->error('This service is not available at the moment! Please try again in 30mins', 404);
            }

            $payload = [
                'phone' => $request->phone,
                'amount' => (float) $request->amount,
                'network' => $request->network,
                'tariff_class' => $request->tariffTypeId,
                'tariffTypeId' => $request->tariffTypeId,
                'email' => $request->email,
                'name' => $this->borrowerDisplayName(auth()->guard('borrower')->user()),
                'account_number' => $request->account_number,
            ];

            // Attempt to buy data
            $response = $service->data($payload);

            if (($response['status'] ?? null) == "2000" || ($response['messageFromNetwork'] ?? null) == "Success") {
                $reference = $response['referenceNumber']
                    ?? $response['customer_reference']
                    ?? ('BILL-DAT-' . strtoupper(Str::random(8)));

                $desc = 'Data purchase for ' . $request->phone;
                app(SavingsLedgerService::class)->postBatch([
                    $this->buildBillEntry($savings, (float) $request->amount, $desc, $desc, $reference, $mapping, 'data', [
                        'data' => $response,
                    ]),
                ], ['batch_ref' => $reference, 'now' => now()->toDateTimeString(), 'skip_transaction' => false]);

                $savings->refresh();

                app(BillProviderBalanceService::class)->recordSuccessfulPurchase($activeProvider, (float) $request->amount, $service);

                //end DB transaction
                DB::commit();

                event(new BillPaymentSucceeded(
                    borrower:  auth()->guard('borrower')->user(),
                    savings:   $savings,
                    billType:  'data',
                    amount:    (float) $request->amount,
                    recipient: $request->phone,
                    reference: $reference,
                ));

                return response()->json(['status' => 'success', 'message' => 'Data purchased successfully.', 'data' => $response]);
            } else {
                //end DB transaction
                DB::commit();

                return response()->json(['status' => 'error', 'message' => 'Data purchase failed.']);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Transaction failed: ' . $e->getMessage()], 500);
        }
    }



    public function airtime_providers()
    {
        $providers = [
            [
                'name' => 'MTN',
                'code' => 'mtn',
                'logo' => asset('images/networks/mtn.png'),
            ],
            [
                'name' => 'Glo',
                'code' => 'glo',
                'logo' => asset('images/networks/glo.png'),
            ],
            [
                'name' => 'Airtel',
                'code' => 'airtel',
                'logo' => asset('images/networks/airtel.png'),
            ],
            [
                'name' => '9mobile',
                'code' => '9mobile',
                'logo' => asset('images/networks/9mobile.png'),
            ],
        ];

        return $this->success($providers, 'Airtime providers retrieved successfully');
    }


    public function electricity_plans()
    {

        try {
            $service = new BillsService();
            $response = $service->electricity_plans();

            return response()->json([
                'status' => 'success',
                'data' => $response['data']
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch data plans: ' . $e->getMessage()
            ], 500);
        }
    }

    public function tv_bouquets(Request $request)
    {
       
        $request->validate([
            'provider' => 'required|string|in:DSTV,GOTV,STARTIMES,dstv,gotv,startimes',
        ]);

        try {
            $service = new BillsService();
            $response = $service->cable_plans();

            $data = $response['data'] ?? [];
            if ($request->filled('provider')) {
                $provider = strtoupper($request->provider);
                $data = array_values(array_filter($data, fn ($item) => strtoupper((string) ($item['provider'] ?? '')) === $provider));
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch TV bouquets: ' . $e->getMessage(),
            ], 500);
        }
    }


    public function name_lookup(Request $request)
    {
        $request->validate([
            'account_number' => 'required|string|min:5|max:50',
            'service_type'   => 'required|string|max:150',
            'type' => 'required|in:electricity,cable,jamb,waec,betting',
        ]);

        try {
            DB::beginTransaction();

            $service = new BillsService();
            $response = $service->name_lookup([
                'account_number' => $request->account_number,
                'service_type'   => $request->service_type,
            ]);

            // Extract company, branch, borrower from auth or context
            $user = auth()->user();
            $companyId = $user->company_id ?? null;
            $branchId  = $user->branch_id ?? null;
            $borrowerId = auth()->guard('borrower')->user()->id;

            // Determine success and resolved name
            $success = isset($response['status']) && in_array(strtolower($response['status']), ['success', '2000', 'true']);
            $resolvedName = $response['data']['customerName'] ?? null;

            // Save enquiry record
            NameEnquiry::create([
                'company_id'     => $companyId,
                'branch_id'      => $branchId,
                'borrower_id'    => $borrowerId,
                'type'           => $request->type,
                'provider_code'  => config('bills.default') ?? null,
                'reference'      => $request->account_number,
                'resolved_name'  => $resolvedName,
                'raw_response'   => $response ? json_encode($response) : null,
                'success'        => $success,
                'bank_name'      => null,
                'bank_code'      => null,
                'service_type'   => $request->service_type,
                'product_code'   => null,
                'initiated_by'   => $user->first_name ?? 'system',
                'source_ip'      => $request->ip(),
            ]);

            DB::commit();

            if (strtolower((string) ($response['status'] ?? 'error')) !== 'success') {
                return response()->json([
                    'status'  => 'error',
                    'message' => $response['message'] ?? 'Name lookup failed. Please check the account number and try again.',
                    'data'    => [],
                ], 422);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Name lookup completed successfully.',
                'data'    => $response['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Name Lookup Error: ' . $e->getMessage());

            return response()->json([
                'status'  => 'error',
                'message' => 'An error occurred during name lookup: ' . $e->getMessage(),
            ], 500);
        }
    }


    public function providerBalance()
    {
        try {
            $service = new BillsService();
            $result = $service->balance();
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }


    public function buy_electricity(Request $request)
    {

        $request->validate([
            'meter_number'  => 'required|string|min:9|max:15',
            'service_type'    => 'required|string|max:150',
            "amount" => 'required|numeric|min:100|max:1000000',
            'phone' => 'required|regex:/^0\d{10}$/',
            'account_number'  => 'required|string|min:9|max:10',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);


        try {
            DB::beginTransaction();

            $borrower = auth()->guard('borrower')->user();
            $borrowerId = $borrower->id;

            $savings = Savings::where('borrower_id', $borrowerId)
                ->where('account_number', $request->account_number)
                ->where('status', 'active')
                ->first();

            if (!$savings) {
                return $this->error('Customer does not have active savings account!', 404);
            }

            if ($savings->available_balance < $request->amount) {
                return $this->error("Insufficient balance, you have left N$savings->available_balance", 400);
            }

            $exist = NameEnquiry::where('reference', $request->meter_number)->where('service_type', $request->service_type)->first();
            if (!$exist) {
                return $this->error('Complete Name Inquiry before initiating a transaction!');
            }

            $providerName = config('bills.default');
            $activeProvider = BillProvider::where('name', $providerName)->first();
            if (!$activeProvider) {
                return $this->error("No Bill provider record found for '$providerName'. Check BILLS_PROVIDER env.", 404);
            }

            $mapping = AccountGlMapping::where('product_type', 'bills_payment')
                ->where('product_id', $activeProvider->id)
                ->first();

            if (!$mapping || !$mapping->control_gl) {
                return $this->error('No GL mapping found for Bill provider!', 404);
            }

            if ($activeProvider->balance < $request->amount) {
                return $this->error('This service is not available at the moment! Please try again in 30mins', 404);
            }

            $service = new BillsService();
            $response =  $service->buy_electricity([
                'meter_number' => $request->meter_number,
                'service_type'    => $request->service_type,
                "amount" => $request->amount,
                "metadata" => "",
                "phone" => $request->phone,
                "agentId" => "205",
                "secret" => "WXNDTYASBSS",
                'meter_check'  => $exist->raw_response['raw'] ?? null,
            ]);

            if (($response['status'] ?? '') !== 'success') {
                DB::commit();

                return response()->json([
                    'status'  => 'error',
                    'message' => $response['message'] ?? 'Electricity purchase failed',
                ], 422);
            }

            $reference = $response['data']['vendRef']
                ?? $response['data']['orderId']
                ?? $response['referenceNumber']
                ?? $response['customer_reference']
                ?? ('BILL-ELE-' . strtoupper(Str::random(8)));

            $desc = 'Electricity purchase for ' . strtoupper($request->service_type) . ' ' . $request->meter_number;
            app(SavingsLedgerService::class)->postBatch([
                $this->buildBillEntry($savings, (float) $request->amount, $desc, $desc, $reference, $mapping, 'electricity', [
                    'data' => $response,
                ]),
            ], [
                'batch_ref' => $reference,
                'now' => now()->toDateTimeString(),
                'skip_transaction' => false,
            ]);

            $savings->refresh();
            app(BillProviderBalanceService::class)->recordSuccessfulPurchase($activeProvider, (float) $request->amount, $service);

            DB::commit();

            $data = $response['data'] ?? [];

            $token = $data['token'] ?? null;
            if ($token && $borrower->email) {
                $firstName    = $borrower->first_name ?? 'Customer';
                $meterNo      = $data['meter_number'] ?? $request->meter_number;
                $disco        = $data['disco']         ?? strtoupper($request->service_type);
                $amount       = number_format((float) ($data['amount'] ?? $request->amount), 2);
                $units        = $data['units']         ?? null;
                $responseTime = $data['response_time'] ?? now()->toDateTimeString();

                $html = view('emails.electricity_token', compact(
                    'firstName', 'token', 'meterNo', 'disco', 'amount', 'units', 'reference', 'responseTime',
                ))->render();

                tribearcSendMail(
                    'Your Electricity Token — ' . $meterNo,
                    $html,
                    $borrower->email,
                );
            }

            event(new BillPaymentSucceeded(
                borrower:  $borrower,
                savings:   $savings,
                billType:  'electricity',
                amount:    (float) $request->amount,
                recipient: $request->meter_number,
                reference: $reference,
                token:     $data['token'] ?? null,
            ));

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'transaction_reference' => $data['transaction_reference'] ?? $reference,
                    'order_id'              => $data['order_id']              ?? $reference,
                    'meter_number'          => $data['meter_number']          ?? $request->meter_number,
                    'disco'                 => $data['disco']                 ?? strtoupper($request->service_type),
                    'amount'                => $data['amount']                ?? (float) $request->amount,
                    'token'                 => $data['token']                 ?? null,
                    'units'                 => $data['units']                 ?? null,
                    'customer_name'         => $data['customer_name']         ?? null,
                    'customer_address'      => $data['customer_address']      ?? null,
                    'min_vend_amount'       => $data['min_vend_amount']       ?? null,
                    'max_vend_amount'       => $data['max_vend_amount']       ?? null,
                    'tariff_class'          => $data['tariff_class']          ?? null,
                    'response_time'         => $data['response_time']         ?? now()->toDateTimeString(),
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' =>  $e->getMessage()], 500);
        }
    }

    public function buy_tv(Request $request)
    {
        $request->validate([
            'smartcard_number' => 'required|string|min:5|max:50',
            'service_type' => 'required|string|in:DSTV,GOTV,STARTIMES,dstv,gotv,startimes',
            'amount' => 'required|numeric|min:100|max:1000000',
            'phone' => 'required|regex:/^0\d{10}$/',
            'tariffTypeId' => 'required|string',
            'account_number'  => 'required|string|min:9|max:10',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        try {
            DB::beginTransaction();

            $service = new BillsService();

            $borrowerId = auth()->guard('borrower')->user()->id;
            $savings = Savings::where('borrower_id', $borrowerId)
                ->where('account_number', $request->account_number)
                ->where('status', 'active')
                ->first();

            if (!$savings) {
                return $this->error('Customer does not have active savings account!', 404);
            }

            if ($savings->available_balance < $request->amount) {
                return $this->error("Insufficient balance, you have left N$savings->available_balance", 400);
            }

            $providerName = config('bills.default');
            $activeProvider = BillProvider::where('name', $providerName)->first();
            if (!$activeProvider) {
                return $this->error("No Bill provider record found for '$providerName'. Check BILLS_PROVIDER env.", 404);
            }

            $mapping = AccountGlMapping::where('product_type', 'bills_payment')
                ->where('product_id', $activeProvider->id)
                ->first();

            if (!$mapping) {
                return $this->error('No GL mapping found for Bill provider!', 404);
            }

            if ($activeProvider->balance < $request->amount) {
                return $this->error('This service is not available at the moment! Please try again in 30mins', 404);
            }

            $borrower = auth()->guard('borrower')->user();
            $response = $service->cable([
                'smartcard_number' => $request->smartcard_number,
                'disco' => strtoupper($request->service_type),
                'service_type' => strtoupper($request->service_type),
                'amount' => (float) $request->amount,
                'phone' => $request->phone,
                'tariff_class' => $request->tariffTypeId,
                'package_code' => $request->tariffTypeId,
                'email' => $borrower->email,
                'name' => $this->borrowerDisplayName($borrower),
            ]);

            if (($response['status'] ?? null) == "2000" || ($response['response'] ?? null) == "Success") {
                $reference = $response['referenceNumber']
                    ?? $response['customer_reference']
                    ?? ('BILL-TV-' . strtoupper(Str::random(8)));

                $desc = 'TV subscription for ' . strtoupper($request->service_type) . ' ' . $request->smartcard_number;
                app(SavingsLedgerService::class)->postBatch([
                    $this->buildBillEntry($savings, (float) $request->amount, $desc, $desc, $reference, $mapping, 'cable', [
                        'data' => $response,
                    ]),
                ], [
                    'batch_ref' => $reference,
                    'now' => now()->toDateTimeString(),
                    'skip_transaction' => false,
                ]);

                $savings->refresh();
                app(BillProviderBalanceService::class)->recordSuccessfulPurchase($activeProvider, (float) $request->amount, $service);

                DB::commit();

                event(new BillPaymentSucceeded(
                    borrower:  $borrower,
                    savings:   $savings,
                    billType:  'cable',
                    amount:    (float) $request->amount,
                    recipient: $request->smartcard_number,
                    reference: $reference,
                ));

                return response()->json([
                    'status' => 'success',
                    'message' => 'TV subscription purchased successfully.',
                    'data' => $response,
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => 'error',
                'message' => $response['message'] ?? 'TV subscription failed.',
                'data' => $response,
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Transaction failed: ' . $e->getMessage()], 500);
        }
    }
}

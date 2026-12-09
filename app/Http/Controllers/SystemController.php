<?php

namespace App\Http\Controllers;

use Symfony\Component\Process\Process;
use App\Exports\GenericExport;
use App\Jobs\BackupFactoryResetJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Artisan;
use App\Jobs\EndOfDayJob;
use App\Jobs\ExportParReportJob;
use App\Jobs\ProcessPosConfirmPurchasePostingJob;
use App\Jobs\ProcessPosInvoiceNotificationsJob;
use App\Jobs\SendCompanyWebhookJob;
use App\Jobs\RollbackBusinessDayJob;
use Illuminate\Support\Facades\Bus;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use App\Services\LoanProvisioningReportService;
use App\Services\SavingsLedgerService;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Illuminate\Support\Facades\File;



use App\Models\{
    AccountGlMapping,
    ChartOfAccount,
    Borrower,
    BusinessApplication,
    BusinessDirector,
    FixedDeposit,
    InterestAccrual,
    InterestAccrualDetail,
    Journal,
    CustomField,
    KycDocument,
    Loan,
    LoanAccountTransaction,
    LoanApplication,
    LoanFile,
    NameEnquiry,
    Notification,
    Placement,
    Repayment,
    Saving,
    SavingsTransaction
};
use Carbon\Carbon;
use Exception;
use App\Services\Pos\PosSocketService;
use App\Services\Pos\ReservedTransferAccountService;
use App\Services\VirtualAccounts\Adapters\RexAppAdapter;
use App\Models\BotConversation;
use App\Services\WhatsApp\WhatsAppSender;

class SystemController extends Controller
{
    public function runDailyDbBackup(Request $request)
    {
        $token = $request->query('token') ?: $request->header('X-Backup-Token');
        $expected = config('app.backup_cron_token');

        if (!$expected || !$token || !hash_equals($expected, (string) $token)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        try {
            Artisan::call('db:backup-daily');
            return response()->json([
                'status' => 'ok',
                'message' => 'Backup started',
                'output' => trim(Artisan::output()),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function factoryReset(Request $request)
    {
        // user is not eopeyemi.tv@gmail.com
        if (!app()->environment('local') && Auth::user()->email !== 'eopeyemi.tv@gmail.com') {
            return redirect('/admin/index')->with('error', 'Factory reset is only available in local environment.');
        }

        //check pin 
        $request->validate([
            'pin' => 'required|string',
        ]);

        $pin = $request->input('pin');
        if ($pin !== config('app.factory_reset_pin')) {
            return redirect('/admin/index')->with('error', 'Invalid PIN provided.');
        }

        $companyId = Auth::user()->company_id;
        if (!$companyId) {
            return redirect('/admin/index')->with('error', 'No company associated with user.');
        }

        try {
            // 1. Run backup without notifications
            Artisan::call('backup:run', [
                '--only-db' => true,
                '--disable-notifications' => true, // Spatie flag
                '--filename' => 'factory_reset_' . now()->format('Ymd_His') . '.sql',
            ]);

            // 2. Tables to clear

            $tables = [
                // 'chart_of_accounts',
                'borrowers', //isolate borrowers to avoid deleting user accounts
                // 'borrower_files',
                // 'business_applications',
                // 'business_directors',
                'fixed_deposits',
                'interest_accruals',
                'interest_accruals_details',
                'journals',
                'schedules',
                // 'kyc_documents',
                'loans',
                'loan_account_transactions',
                'loan_applications',
                // 'loan_files',
                'notifications',
                'assets',
                'repayments',
                'savings',
                'savings_transactions',
                'savings_daily_balances',
                'customer_balance_snapshots',
                'gl_balances',
            ];


            \Illuminate\Support\Facades\Bus::chain([
                new BackupFactoryResetJob($tables, $companyId),
                new \App\Jobs\FactoryResetClearJob($tables, $companyId, '2026-06-30'),
            ])->onQueue(config('eod.queues.backup', 'default'))->dispatch();

            return redirect('/admin/index')->with('success', 'Factory reset started in background. You will be notified once completed.');
        } catch (Exception $e) {
            Log::error("Factory reset failed: " . $e->getMessage());

            return redirect('/admin/index')->with('error', 'Factory reset failed. Please check logs.');
        }
    }

    public function lookup(Request $request)
    {


        // Log::info('Inward Transfer Name Inquiry MIFOS: ' . json_encode($request->all()));

        $validated = $request->validate([
            'sessionId' => 'required|string',
            'accountNo' => 'required|string',
            'destinationInstitutionCode' => 'nullable|string',
        ]);

        $sessionId = $validated['sessionId'];
        $accountNo = $validated['accountNo'];
        $destCode  = $validated['destinationInstitutionCode'] ?? null;

        //  Generate reference
        $reference = 'rex-' . strtoupper(Str::random(10));

        //  Find savings account
        $savings = DB::table('savings')->where('account_number', $accountNo)->orWhere('nuban', $accountNo)->first();
        $reservedAccount = null;
        $resolvedName = null;
        $resolvedBorrowerId = null;

        if ($savings) {
            $resolvedName = $savings->account_name ?? 'POS Transfer';
            $resolvedBorrowerId = $savings->borrower_id ?? null;
        }

        if (!$savings) {
            // Fallback to reserved transfer account pool
            $reservedAccount = DB::table('reserved_transfer_accounts')
                ->where('account_number', $accountNo)
                ->first();

            if ($reservedAccount) {
                $reservedSavings = DB::table('savings')->where('id', $reservedAccount->savings_id)->first();
                $resolvedName = 'POS Transfer';
                $resolvedBorrowerId = $reservedSavings->borrower_id ?? null;
            }

            if (!$reservedAccount) {

                // Check if accountNo falls within another company's account_number_range
                // and forward the name enquiry to that platform
                $companies = DB::table('companies')
                    ->whereNotNull('account_number_range')
                    ->whereNotNull('webhook_url')
                    ->get();

                foreach ($companies as $rangeCompany) {
                    $range = json_decode($rangeCompany->account_number_range, true);
                    $rangeMin = isset($range['min']) ? (string) $range['min'] : null;
                    $rangeMax = isset($range['max']) ? (string) $range['max'] : null;

                    if (!$rangeMin || !$rangeMax) {
                        continue;
                    }
                    //
                    // dd(strcmp($accountNo, $rangeMin) >= 0 && strcmp($accountNo, $rangeMax) <= 0);

                    if (strcmp($accountNo, $rangeMin) >= 0 && strcmp($accountNo, $rangeMax) <= 0) {

                        // Account belongs to this platform — forward the name enquiry
                        $baseUrl = rtrim((string) $rangeCompany->website, '/');
                        $forwardUrl = $baseUrl . '/api/nameenquiry';

                        // dd($baseUrl);

                        try {
                            $remoteResponse = Http::timeout(15)
                                ->withHeaders([
                                    'x-client-id'     => $rangeCompany->public_key ?? '',
                                    'x-client-secret' => $rangeCompany->secret_key ?? '',
                                    'x-source-code'   => $rangeCompany->business_reg_number ?? '',
                                ])
                                ->post($forwardUrl, [
                                    'sessionId'                  => $sessionId,
                                    'accountNo'                  => $accountNo,
                                    'destinationInstitutionCode' => $destCode,
                                ]);

                            Log::info('lookup: forwarded name enquiry to platform', [
                                'url'         => $forwardUrl,
                                'accountNo'   => $accountNo,
                                'status'      => $remoteResponse->status(),
                                'response'    => $remoteResponse->json(),
                            ]);

                            $remoteData = $remoteResponse->json();
                            if (($remoteData['responseCode'] ?? null) === '00') {
                                return response()->json($remoteData, 200);
                            }
                        } catch (\Throwable $e) {
                            Log::warning('lookup: forward to platform failed', [
                                'url'   => $forwardUrl,
                                'error' => $e->getMessage(),
                            ]);
                        }

                        break; // matched a range — stop looking even if remote failed
                    }
                }

                return response()->json([
                    'sessionId' => $sessionId,
                    'accountNo' => $accountNo,
                    'responseCode' => '91',
                    'responseMessage' => 'Account not found',
                ], 404);
            }
        }

        // Prepare log data
        $log = [
            'company_id'     => auth()->user()->company_id ?? 9,
            'branch_id'      => auth()->user()->branch_id ?? 9,
            'borrower_id'    => $resolvedBorrowerId,
            'type'           => 'NAME_ENQUIRY',
            'provider_code'  => $destCode,
            'reference'      => $reference,
            'resolved_name'  => $resolvedName,
            'raw_response'   => json_encode($validated),
            'success'        => ($savings || $reservedAccount) ? 1 : 0,
            'bank_name'      => 'Rex Microfinance Bank',
            'bank_code'      => $destCode,
            'service_type'   => 'NAME_ENQUIRY',
            'product_code'   => $accountNo,
            'initiated_by'   => auth()->user()->name ?? 'SYSTEM',
            'source_ip'      => $request->ip(),
            'created_at'     => now(),
            'updated_at'     => now(),
        ];

        NameEnquiry::updateOrCreate(
            [
                'product_code' => $accountNo,
                'borrower_id' => $resolvedBorrowerId
            ],
            $log
        );

        return response()->json([
            'sessionId' => $sessionId,
            'accountNo' => $accountNo,
            'destinationInstitutionCode' => $destCode,
            'accountName' => $resolvedName,
            'nameEnquiryRef' => $reference,
            'responseCode' => '00',
            'responseMessage' => 'Name enquiry successful',
        ], 200);
    }


    public function processTransfer(Request $request)
    {

        Log::info('Inward Transfer Request MIFOS: ' . json_encode($request->all()));

        try {
            $data = $request->validate([
                'sessionId'                 => 'required|string',
                'destinationInstitutionCode' => 'nullable|string',
                'nameEnquiryRef'            => 'required|string',
                'beneficiaryAccountName'    => 'required|string',
                'beneficiaryAccountNo'      => 'required|string',
                'originatorAccountName'     => 'required|string',
                'originatorAccountNo'       => 'required|string',
                'narration'                 => 'nullable|string|max:255',
                'paymentReference'          => 'required|string',
                'amount'                    => 'required|numeric|min:10',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Inward Transfer validation failed', [
                'error' => $e->getMessage(),
                'payload' => $request->all(),
            ]);

            return response()->json([
                'sessionId' => $request->input('sessionId'),
                'destinationInstitutionCode' => $request->input('destinationInstitutionCode'),
                'nameEnquiryRef' => $request->input('nameEnquiryRef'),
                'paymentReference' => $request->input('paymentReference'),
                'responseCode' => '00',
                'message' => 'Accepted',
            ], 200);
        }


        DB::beginTransaction();

        try {

            //check if not duplocate transaction
            $existing = DB::table('savings_transactions')
                ->where('reference', $data['paymentReference'])
                ->first();
            if ($existing) {
                Log::warning("Duplicate fund transfer attempt: " . $data['paymentReference']);
                DB::rollBack();
                return response()->json([
                    'sessionId' => $data['sessionId'],
                    'destinationInstitutionCode' => $data['destinationInstitutionCode'],
                    'nameEnquiryRef' => $data['nameEnquiryRef'],
                    'paymentReference' => $data['paymentReference'],
                    'responseCode' => '00',
                    'message' => 'Duplicate Transaction',
                ], 200);
            }

            //replace the , in the amount if present
            $amount = floatval($data['amount']);
            $reservationService = app(ReservedTransferAccountService::class);
            $reservationForAccount = null;
            $matchedInvoiceId = null;
            $matchedSerialNo = null;
            $matchedTerminal = null;

            //  3. Find Beneficiary (Credit)
            $beneficiary = DB::table('savings')->where('account_number', $data['beneficiaryAccountNo'])->lockForUpdate()->first();
            $reservationForAccount = $reservationService->findReservationForTransfer($data['beneficiaryAccountNo']);

            // dd($beneficiary, $reservationForAccount);

            if (!$beneficiary && !$reservationForAccount) {
                // Check if beneficiary account falls within another platform's account_number_range
                // and forward the full transfer to that platform's /ft/dc endpoint
                $companies = DB::table('companies')
                    ->whereNotNull('account_number_range')
                    ->whereNotNull('website')
                    ->get();

                foreach ($companies as $rangeCompany) {
                    $range = json_decode($rangeCompany->account_number_range, true);
                    $rangeMin = isset($range['min']) ? (string) $range['min'] : null;
                    $rangeMax = isset($range['max']) ? (string) $range['max'] : null;

                    if (!$rangeMin || !$rangeMax) {
                        continue;
                    }

                    if (strcmp($data['beneficiaryAccountNo'], $rangeMin) >= 0 && strcmp($data['beneficiaryAccountNo'], $rangeMax) <= 0) {
                        $baseUrl = rtrim((string) $rangeCompany->website, '/');
                        $forwardUrl = $baseUrl . '/api/ft/dc';

                        try {
                            $remoteResponse = Http::timeout(30)
                                ->withHeaders([
                                    'x-client-id'     => $rangeCompany->public_key ?? '',
                                    'x-client-secret' => $rangeCompany->secret_key ?? '',
                                    'x-source-code'   => $rangeCompany->business_reg_number ?? '',
                                ])
                                ->post($forwardUrl, $data);

                            Log::info('processTransfer: forwarded transfer to platform', [
                                'url'               => $forwardUrl,
                                'beneficiaryAccount' => $data['beneficiaryAccountNo'],
                                'paymentReference'  => $data['paymentReference'],
                                'status'            => $remoteResponse->status(),
                                'response'          => $remoteResponse->json(),
                            ]);

                            DB::rollBack();
                            return response()->json($remoteResponse->json(), $remoteResponse->status());
                        } catch (\Throwable $e) {
                            Log::warning('processTransfer: forward to platform failed', [
                                'url'   => $forwardUrl,
                                'error' => $e->getMessage(),
                            ]);
                        }

                        break; // matched a range — stop looking even if remote failed
                    }
                }


                Log::warning('Beneficiary account not found and no active reservation for account', [
                    'beneficiary_account' => $data['beneficiaryAccountNo'],
                    'payment_reference' => $data['paymentReference'],
                ]);

                DB::rollBack();
                Log::warning('Inward Transfer: Beneficiary account not found', $data);
                return response()->json([
                    'sessionId' => $data['sessionId'],
                    'destinationInstitutionCode' => $data['destinationInstitutionCode'],
                    'nameEnquiryRef' => $data['nameEnquiryRef'],
                    'paymentReference' => $data['paymentReference'],
                    'responseCode' => '00',
                    'message' => 'Accepted',
                ], 200);
            }


            if ($reservationForAccount) {
                $beneficiary = DB::table('savings')->where('id', $reservationForAccount->savings_id)->lockForUpdate()->first();
                if ($reservationForAccount->expires_at && now()->greaterThan($reservationForAccount->expires_at)) {
                    $reservationService->expireReservation($reservationForAccount);
                    $reservationForAccount = null;
                } elseif (!$reservationService->isActiveForAmount($reservationForAccount, $amount)) {
                    Log::warning('Reserved transfer account amount mismatch', [
                        'beneficiary_account' => $data['beneficiaryAccountNo'],
                        'payment_reference' => $data['paymentReference'],
                        'amount' => $amount,
                        'expected_amount' => $reservationForAccount->expected_amount,
                        'invoice_id' => $reservationForAccount->invoice_id,
                    ]);

                    DB::rollBack();
                    return response()->json([
                        'sessionId' => $data['sessionId'],
                        'destinationInstitutionCode' => $data['destinationInstitutionCode'],
                        'nameEnquiryRef' => $data['nameEnquiryRef'],
                        'paymentReference' => $data['paymentReference'],
                        'responseCode' => '12',
                        'message' => 'Rejected: reserved account amount mismatch',
                    ], 422);
                } else {
                    $matchedInvoiceId = $reservationForAccount->invoice_id;
                    $matchedSerialNo = $reservationForAccount->serial_no;
                    if (!empty($reservationForAccount->terminal_id)) {
                        $matchedTerminal = DB::table('terminals')
                            ->where('id', $reservationForAccount->terminal_id)
                            ->where('company_id', $reservationForAccount->company_id)
                            ->first();
                    }

                    if (!$matchedTerminal && !empty($matchedSerialNo)) {
                        $matchedTerminal = DB::table('terminals')
                            ->where('company_id', $reservationForAccount->company_id)
                            ->where('serial_no', $matchedSerialNo)
                            ->first();
                    }

                    if (!$matchedTerminal) {
                        Log::warning('Matched reservation has no linked terminal. Falling back to reserved beneficiary account posting.', [
                            'reservation_id' => $reservationForAccount->id,
                            'invoice_id' => $matchedInvoiceId,
                            'serial_no' => $matchedSerialNo,
                        ]);
                    }
                }
            }

            $postingBeneficiary = $beneficiary;
            if ($matchedInvoiceId && $matchedTerminal) {
                if (!empty($matchedTerminal->savings_id)) {
                    $terminalSavings = DB::table('savings')->where('id', $matchedTerminal->savings_id)->lockForUpdate()->first();
                } elseif (!empty($matchedTerminal->savings_account_number)) {
                    $terminalSavings = DB::table('savings')->where('account_number', $matchedTerminal->savings_account_number)->lockForUpdate()->first();
                } else {
                    $terminalSavings = null;
                }

                if ($terminalSavings) {
                    $postingBeneficiary = $terminalSavings;
                } else {
                    Log::warning('Matched reservation terminal has no linked savings. Falling back to reserved beneficiary account posting.', [
                        'terminal_id' => $matchedTerminal->id ?? null,
                        'serial_no' => $matchedTerminal->serial_no ?? null,
                        'invoice_id' => $matchedInvoiceId,
                    ]);
                }
            }

            $savingsMapping = AccountGlMapping::where('product_type', 'savings')->where('product_id', $postingBeneficiary->savings_product_id)->first();
            // dd($savingsMapping);
            if (
                empty($savingsMapping) ||
                empty($savingsMapping->bank_gl) ||
                empty($savingsMapping->control_gl)
            ) {
                Log::warning("GL Mapping for beneficiary savings product {$postingBeneficiary->savings_product_id} not found");
                Log::warning('Inward Transfer payload', $data);
            }

            $newBeneficiaryAvail = $postingBeneficiary->available_balance + $amount;
            $newBeneficiaryLedger = $postingBeneficiary->ledger_balance + $amount;

            DB::table('savings')->where('id', $postingBeneficiary->id)->update([
                'available_balance' => $newBeneficiaryAvail,
                'ledger_balance' => $newBeneficiaryLedger,
                'updated_at' => now(),
            ]);

            //  5. Create savings transactions
            $narration = $data['narration'] ?? "Fund Transfer to {$data['beneficiaryAccountNo']}";
            $ref = $data['paymentReference'] ?? 'Rex-' . strtoupper(Str::random(10));

            $transactionId = DB::table('savings_transactions')->insertGetId([
                'data'   =>     json_encode($request->all()),
                'borrower_id'   => $postingBeneficiary->borrower_id,
                'savings_id'     => $postingBeneficiary->id,
                'company_id'     => $postingBeneficiary->company_id,
                'transaction_type' => 'credit',
                'debit' => 0,
                'credit' => $amount,
                'transaction_amount' => $amount,
                'transaction_date' => date('Y-m-d', strtotime(now())),
                'transaction_time' => now(),
                'balance' => $newBeneficiaryAvail,
                'transaction_description'      => "Fund Transfer from {$data['originatorAccountNo']}, {$data['originatorAccountName']}, {$data['narration']}",
                'reference'      => $ref,
                'receipt' => $matchedInvoiceId,
                'status_id' => 'successful',
                'category' => 'inbound_transfer',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            // Dispatch webhook: savings-level URL takes priority over company-level URL
            $webhookCompanyId = (int) ($beneficiary->company_id ?? 0);
            $savingsWebhookUrl = $postingBeneficiary->webhook_url ?? $beneficiary->webhook_url ?? null;
            $webhookPayload = [
                'event'                  => 'inward_transfer',
                'sessionId'              => $data['sessionId'],
                'transaction_reference'  => $ref,
                'transactionId'          => $transactionId,
                'amount'                 => $amount,
                'narration'              => $data['narration'] ?? '',
                'virtual_account_number' => $data['beneficiaryAccountNo'],
                'beneficiaryAccountName' => $data['beneficiaryAccountName'],
                'originatorAccountNo'    => $data['originatorAccountNo'],
                'originatorAccountName'  => $data['originatorAccountName'],
                'balance'                => $newBeneficiaryAvail,
                'status'                 => 'SUCCESS',
                'timestamp'              => now()->toDateTimeString(),
            ];

            if (!empty($savingsWebhookUrl)) {
                // Savings-specific webhook — send directly to that URL
                SendCompanyWebhookJob::dispatchWithUrl($webhookCompanyId, $savingsWebhookUrl, $webhookPayload);
            } elseif ($webhookCompanyId) {
                // Fall back to company-wide webhook_url
                $company = DB::table('companies')->where('id', $webhookCompanyId)->first();
                if ($company && !empty($company->webhook_url)) {
                    SendCompanyWebhookJob::dispatch($webhookCompanyId, $webhookPayload);
                }
            }

            if ($matchedInvoiceId) {
                $existingPayload = is_array($request->all()) ? $request->all() : [];
                $existingPayload['invoiceId'] = $matchedInvoiceId;
                $existingPayload['reservationSerialNo'] = $matchedSerialNo;

                DB::table('savings_transactions')->where('id', $transactionId)->update([
                    'data' => json_encode($existingPayload),
                    'updated_at' => now(),
                ]);
            }

            if (!empty($savingsMapping) && !empty($savingsMapping->bank_gl) && !empty($savingsMapping->control_gl)) {
                try {
                    app(SavingsLedgerService::class)->post([
                        [
                            'coa_id' => $savingsMapping->control_gl,
                            'type' => 'credit',
                            'company_id' => $postingBeneficiary->company_id,
                            'branch_id' => $postingBeneficiary->branch_id,
                            'journal_date' => now(),
                            'description' => "Fund Transfer to {$postingBeneficiary->account_number}",
                            'borrower_id' => $postingBeneficiary->borrower_id,
                            'credit_amount' => $amount,
                            'narration' => $narration,
                            'batch_ref' => $ref,
                            'status' => 'approved',
                            'link_type' => 'savings',
                            'link_id' => $postingBeneficiary->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                        [
                            'coa_id' => $savingsMapping->bank_gl,
                            'type' => 'debit',
                            'company_id' => $postingBeneficiary->company_id,
                            'branch_id' => $postingBeneficiary->branch_id,
                            'journal_date' => now(),
                            'description' => "Fund Transfer to {$postingBeneficiary->account_number}",
                            'borrower_id' => $postingBeneficiary->borrower_id,
                            'debit_amount' => $amount,
                            'narration' => $narration,
                            'batch_ref' => $ref,
                            'status' => 'approved',
                            'link_type' => 'savings',
                            'link_id' => $postingBeneficiary->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('GL posting failed for inward transfer', [
                        'error' => $e->getMessage(),
                        'reference' => $ref,
                    ]);
                }
            }

            if ($matchedInvoiceId && $reservationForAccount) {
                $reservationService->releaseToAvailable($reservationForAccount, (int) $transactionId, $ref);
            }

            DB::commit();

            Log::info("Fund Transfer Success", $data);

            //check if the beneficiary is tied to a terminal and include terminal serial number in the payload
            $linked_terminal = null;
            if ($matchedTerminal) {
                $linked_terminal = $matchedTerminal;
            }

            if (!$linked_terminal && !empty($matchedSerialNo)) {
                $linked_terminal = DB::table('terminals')
                    ->where('company_id', $postingBeneficiary->company_id)
                    ->where('serial_no', $matchedSerialNo)
                    ->first();
            }

            if (!$linked_terminal) {
                $linked_terminal = DB::table('terminals')
                    ->where('savings_account_number', $postingBeneficiary->account_number)
                    ->first();
            }

            if ($linked_terminal) {
                $data['terminalSerialNo'] = $linked_terminal->serial_no;


                try {
                    $transferPayload = [
                        'amount' => number_format($amount, 6, '.', ''),
                        'tranCode' => 'INFT',
                        'tranType' => 'INWARD',
                        'tranUniqRefNo' => $ref,
                        'narration' => $data['narration'] ?? 'Transfer',
                        'beneficiaryBank' => config('pos.beneficiary_bank', 'Rex Bank'),
                        'beneficiaryAccountNo' => $postingBeneficiary->account_number,
                        'tranDate' => now()->toDateString(),
                        'beneficiaryName' => $data['beneficiaryAccountName'],
                        'sessionId' => $data['sessionId'],
                        'status' => 'SUCCESS',
                        'senderName' => $data['originatorAccountName'],
                        'senderAccountNumber' => $data['originatorAccountNo'],
                        'serialNo' => $data['terminalSerialNo'] ?? null,
                    ];

                    Log::info('Pushing POS socket notification', $transferPayload);

                    app(PosSocketService::class)->notifyInwardTransfer(
                        $transferPayload,
                        $postingBeneficiary->account_number,
                        $amount,
                        $data['originatorAccountName']
                    );

                    //check if webhook url is set on terminal
                    if (!empty($linked_terminal) && !empty($linked_terminal->webhook_url)) {
                        try {
                            if ($matchedInvoiceId) {
                                ProcessPosInvoiceNotificationsJob::dispatch([
                                    'company_id' => (int) $postingBeneficiary->company_id,
                                    'serial_no' => (string) $linked_terminal->serial_no,
                                    'borrower_id' => $postingBeneficiary->borrower_id,
                                    'webhook_payload' => [
                                        'status' => 'SUCCESS',
                                        'invoiceId' => $matchedInvoiceId,
                                        'rrn' => $ref,
                                        'amount' => $amount,
                                        'serialNo' => (string) $linked_terminal->serial_no,
                                        'savingsAccountNo' => $postingBeneficiary->account_number,
                                        'reference' => $ref,
                                        'paymentReference' => $data['paymentReference'],
                                        'sessionId' => $data['sessionId'],
                                        'timestamp' => now()->toDateTimeString(),
                                    ],
                                ]);
                            } else {
                                $queuedPayload = [
                                    'transaction_id' => (int) $transactionId,
                                    'company_id' => (int) $postingBeneficiary->company_id,
                                    'serial_no' => (string) $linked_terminal->serial_no,
                                ];

                                ProcessPosConfirmPurchasePostingJob::dispatch($queuedPayload);
                            }
                        } catch (\Throwable $e) {
                            Log::warning('Failed to send webhook to terminal', [
                                'error' => $e->getMessage(),
                                'terminal_id' => $linked_terminal->id,
                                'webhook_url' => $linked_terminal->webhook_url,
                            ]);
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('POS socket push failed', ['error' => $e->getMessage()]);
                }
            }

            // ── WhatsApp credit notification ──────────────────────────────────────
            // Non-fatal: never block the NIP response
            try {
                $botConversation = BotConversation::where('borrower_id', $postingBeneficiary->borrower_id)
                    ->first();

                if ($botConversation && $botConversation->phone) {
                    $whatsappPhone = $botConversation->phone;

                    $message = "💰 *Credit Alert*\n\n"
                        . "*Amount:* ₦" . number_format($amount, 2) . "\n"
                        . "*From:* {$data['originatorAccountName']} ({$data['originatorAccountNo']})\n"
                        . "*Narration:* " . ($data['narration'] ?? 'N/A') . "\n"
                        . "*Reference:* {$ref}\n"
                        . "*Balance:* ₦" . number_format($newBeneficiaryAvail, 2);

                    Log::info('processTransfer: sending WhatsApp credit notification', [
                        'whatsapp_phone' => $whatsappPhone,
                        'borrower_id'    => $postingBeneficiary->borrower_id,
                        'amount'         => $amount,
                        'reference'      => $ref,
                    ]);

                    app(WhatsAppSender::class)->sendText($whatsappPhone, $message);
                } else {
                    Log::info('processTransfer: no WhatsApp conversation found for borrower', [
                        'borrower_id' => $postingBeneficiary->borrower_id,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('processTransfer: WhatsApp notification failed', [
                    'error'       => $e->getMessage(),
                    'borrower_id' => $postingBeneficiary->borrower_id,
                ]);
            }

            //  7. Return acknowledgment
            return response()->json([
                'sessionId' => $data['sessionId'],
                'destinationInstitutionCode' => $data['destinationInstitutionCode'],
                'nameEnquiryRef' => $data['nameEnquiryRef'],
                'paymentReference' => $data['paymentReference'],
                'responseCode' => '00',
                'message' => 'Transaction successful',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Fund Transfer Error: ' . $e->getMessage());
            return response()->json([
                'sessionId' => $data['sessionId'] ?? $request->input('sessionId'),
                'destinationInstitutionCode' => $data['destinationInstitutionCode'] ?? $request->input('destinationInstitutionCode'),
                'nameEnquiryRef' => $data['nameEnquiryRef'] ?? $request->input('nameEnquiryRef'),
                'paymentReference' => $data['paymentReference'] ?? $request->input('paymentReference'),
                'responseCode' => '00',
                'message' => 'Accepted',
            ], 200);
        }
    }


    private function createMysqldumpBackup($company)
    {
        $businessDate = business_date() ?? now()->format('Y-m-d');
        $companyId = $company->id;
        $sqlFilePath = storage_path("app/backups/businessday_{$companyId}_{$businessDate}.sql");
        $zipFilePath = storage_path("app/backups/businessday_{$companyId}_{$businessDate}.zip");

        $tables = [
            'borrowers',
            'fixed_deposits',
            'interest_accruals',
            'interest_accruals_details',
            'journals',
            'loans',
            'loan_account_transactions',
            'loan_status_histories',
            'repayments',
            'savings',
            'savings_transactions',
            'schedules',
        ];

        $database = config('database.connections.mysql.database');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');
        $host = config('database.connections.mysql.host');

        $tableList = implode(' ', $tables);

        // Create mysqldump command
        $command = "mysqldump --host={$host} --user={$username} --password={$password} {$database} {$tableList} > {$sqlFilePath}";

        $process = Process::fromShellCommandline($command);
        $process->setTimeout(300); // 5 minutes timeout
        $process->run();

        if ($process->isSuccessful()) {
            // Create zip file
            $zip = new \ZipArchive;
            if ($zip->open($zipFilePath, \ZipArchive::CREATE) === true) {
                $zip->addFile($sqlFilePath, "backup.sql");
                $zip->close();
            }

            // Delete SQL file
            unlink($sqlFilePath);

            return true;
        } else {
            Log::error('Backup failed: ' . $process->getErrorOutput());
            return false;
        }
    }


    public function closeBusinessDay(Request $request)
    {
        $request->validate([
            'pin' => 'required|string',
        ]);

        if ($request->input('pin') !== config('app.factory_reset_pin')) {
            return redirect()->back()->with('error', 'Invalid PIN provided.');
        }

        $user = auth()->user();
        $company = Company::find($user->company_id);

        if (!$company->is_business_open) {
            return redirect()->back()->with('message', 'Business is already closed.');
        }

        // Closing advances the business date by one day, so block if business date
        // is already today or ahead — that would push it into the future.
        $businessDate = business_date($user->company_id) ?? now()->format('Y-m-d');
        if ($businessDate >= now()->format('Y-m-d')) {
            return redirect()->back()->with('error', 'Cannot close business day beyond today\'s date.');
        }

        DB::transaction(function () use ($company) {
            $company->update([
                'is_business_open' => false,
            ]);

            // // Backup target tables
            // $tables = [
            //     'borrowers',
            //     'fixed_deposits',
            //     'interest_accruals',
            //     'interest_accruals_details',
            //     'journals',
            //     'loans',
            //     'loan_account_transactions',
            //     'loan_status_histories',
            //     'repayments',
            //     'savings',
            //     'savings_transactions',
            //     'schedules',
            // ];

            // $businessDate = business_date() ?? now()->format('Y-m-d');
            // $companyId = $company->id;
            // $backupDir = storage_path("app/backups/temp_{$companyId}_{$businessDate}");
            // $zipFilePath = storage_path("app/backups/businessday_{$companyId}_{$businessDate}.zip");

            // // Ensure backup folder exists
            // File::ensureDirectoryExists($backupDir);

            // // Create individual table dumps
            // foreach ($tables as $table) {
            //     $data = DB::table($table)->get();
            //     File::put("{$backupDir}/{$table}.json", $data->toJson(JSON_PRETTY_PRINT));
            // }

            // // Create zip file
            // $zip = new \ZipArchive;
            // if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            //     foreach ($tables as $table) {
            //         $filePath = "{$backupDir}/{$table}.json";
            //         $zip->addFile($filePath, "{$table}.json");
            //     }
            //     $zip->close();
            // }

            // // Clean up temp folder
            // File::deleteDirectory($backupDir);

            // $this->createMysqldumpBackup($company);
            // Dispatch end-of-day job


            dispatch(new EndOfDayJob($company->id));
        });

        return redirect()->back()->with('message', 'Business closed and EOD started.');
    }



    public function rollbackToPreviousBusinessDay()
    {
        $user = auth()->user();
        $company = Company::find($user->company_id);

        if (!$company) {
            return back()->with('error', 'No company associated with user.');
        }

        $backupName = config('app.name', 'laravel-backup');
        $backupDir = storage_path('app/' . $backupName);
        $pattern = "{$backupDir}/*.zip";
        $backups = glob($pattern) ?: [];

        $items = collect($backups)->map(function ($path) use ($company) {
            $filename = basename($path);
            $date = null;
            $timestamp = file_exists($path) ? filemtime($path) : null;

            if (preg_match('/_(\d{4}-\d{2}-\d{2})_(\d{6})\.zip$/', $filename, $m)) {
                $date = $m[1];
                $timestamp = strtotime($date . ' ' . substr($m[2], 0, 2) . ':' . substr($m[2], 2, 2) . ':' . substr($m[2], 4, 2)) ?: $timestamp;
            }

            return [
                'filename' => $filename,
                'path' => $path,
                'date' => $date,
                'timestamp' => $timestamp,
                'size' => file_exists($path) ? filesize($path) : 0,
                'size_human' => $this->formatBytes(file_exists($path) ? filesize($path) : 0),
            ];
        })->sortByDesc('timestamp')->values();

        return view('system.rollback-business-day', [
            'company' => $company,
            'backups' => $items,
        ]);
    }

    public function backupRollbackTables(Request $request)
    {
        $user = auth()->user();
        $companyId = $user?->company_id;

        if (!$companyId) {
            return back()->with('error', 'No company associated with user.');
        }

        $validated = $request->validate([
            'backup_label' => 'nullable|string|max:80',
        ]);

        $customLabel = trim((string) ($validated['backup_label'] ?? ''));

        $tables = $this->rollbackBackupTables();

        $cacheKey = 'backup_job_status_' . $companyId . '_' . uniqid();
        Cache::put($cacheKey, ['status' => 'pending', 'message' => 'Backup is running in the background...'], now()->addHours(2));

        BackupFactoryResetJob::dispatch($tables, $companyId, $customLabel, $cacheKey);

        return back()
            ->with('message', 'Backup started in the background. You will be notified when it completes.')
            ->with('backup_cache_key', $cacheKey);
    }

    public function backupJobStatus(Request $request)
    {
        $cacheKey = $request->query('key');
        if (!$cacheKey || !str_starts_with($cacheKey, 'backup_job_status_')) {
            return response()->json(['status' => 'invalid'], 400);
        }

        $result = Cache::get($cacheKey);
        if (!$result) {
            return response()->json(['status' => 'expired']);
        }

        return response()->json($result);
    }

    public function controllerCatalog()
    {
        $controllerPath = app_path('Http/Controllers');
        $files = File::allFiles($controllerPath);
        $routesByMethod = $this->buildControllerRouteMap();

        $controllers = [];
        $methodIndex = [];
        $bodyIndex = [];

        foreach ($files as $file) {
            $path = $file->getPathname();
            $contents = File::get($path);

            if (!preg_match('/namespace\s+([^;]+);/m', $contents, $nsMatch)) {
                continue;
            }
            if (!preg_match('/class\s+([A-Za-z0-9_]+)/m', $contents, $classMatch)) {
                continue;
            }

            $class = $nsMatch[1] . '\\' . $classMatch[1];
            if (!class_exists($class)) {
                continue;
            }
            if (!is_subclass_of($class, \App\Http\Controllers\Controller::class)) {
                continue;
            }

            $ref = new \ReflectionClass($class);
            if ($ref->isAbstract()) {
                continue;
            }

            $methods = [];
            foreach ($ref->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->class !== $class) {
                    continue;
                }
                $name = $method->getName();
                if ($name === '__construct') {
                    continue;
                }

                $routes = $routesByMethod[$class][$name] ?? [];
                $summary = $this->docSummary($method->getDocComment());
                $bodyHash = $this->methodBodyHash($method);

                $methods[] = [
                    'name' => $name,
                    'summary' => $summary,
                    'routes' => $routes,
                    'used' => !empty($routes),
                    'body_hash' => $bodyHash,
                ];

                $methodIndex[$name][] = $class;
                if ($bodyHash) {
                    $bodyIndex[$bodyHash][] = "{$class}@{$name}";
                }
            }

            $controllers[] = [
                'class' => $class,
                'file' => str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path),
                'methods' => $methods,
            ];
        }

        $duplicates = [];
        foreach ($methodIndex as $method => $classes) {
            $unique = array_values(array_unique($classes));
            if (count($unique) > 1) {
                $duplicates[] = [
                    'method' => $method,
                    'controllers' => $unique,
                ];
            }
        }

        $similar = [];
        foreach ($bodyIndex as $hash => $methods) {
            $unique = array_values(array_unique($methods));
            if (count($unique) > 1) {
                $similar[] = [
                    'hash' => $hash,
                    'methods' => $unique,
                ];
            }
        }

        usort($controllers, fn($a, $b) => strcmp($a['class'], $b['class']));
        usort($duplicates, fn($a, $b) => strcmp($a['method'], $b['method']));
        usort($similar, fn($a, $b) => count($b['methods']) <=> count($a['methods']));

        return view('system.controller-catalog', [
            'controllers' => $controllers,
            'duplicates' => $duplicates,
            'similar' => $similar,
        ]);
    }

    public function runRollbackToBusinessDay(Request $request)
    {
        $request->validate([
            'backup' => 'required|string',
        ]);

        $user = auth()->user();
        $company = Company::find($user->company_id);
        if (!$company) {
            return back()->with('error', 'No company associated with user.');
        }

        $backupName = config('app.name', 'laravel-backup');
        $backupDir = storage_path('app/' . $backupName);
        $filename = basename($request->input('backup'));
        $expectedPattern = '/\.zip$/i';

        if (!preg_match($expectedPattern, $filename)) {
            return back()->with('error', 'Invalid backup selection.');
        }

        $backupPath = $backupDir . DIRECTORY_SEPARATOR . $filename;
        if (!file_exists($backupPath)) {
            return back()->with('error', 'Selected backup file not found.');
        }

        // Pre-rollback snapshot then restore, both run synchronously so the user sees the result immediately.
        //should be in a Bus chain

        
        Bus::chain([
            new BackupFactoryResetJob($this->rollbackBackupTables(), $company->id),
            new RollbackBusinessDayJob($company->id, $backupPath),
        ])->dispatch();

        return back()->with('message', 'Rollback running in the background.');
    }

    public function bulkDeleteRollbackBackups(Request $request)
    {
        $request->validate([
            'backups'   => 'required|array|min:1',
            'backups.*' => 'required|string',
        ]);

        $backupName = config('app.name', 'laravel-backup');
        $backupDir  = storage_path('app/' . $backupName);

        $deleted = 0;
        $failed  = [];

        foreach ($request->input('backups') as $raw) {
            $filename = basename((string) $raw);

            if (!preg_match('/\.zip$/i', $filename)) {
                $failed[] = $filename . ' (invalid)';
                continue;
            }

            $backupPath = $backupDir . DIRECTORY_SEPARATOR . $filename;

            if (!file_exists($backupPath)) {
                $failed[] = $filename . ' (not found)';
                continue;
            }

            if (@unlink($backupPath)) {
                $deleted++;
            } else {
                $failed[] = $filename . ' (could not delete)';
            }
        }

        $msg = "{$deleted} backup(s) deleted.";
        if (!empty($failed)) {
            $msg .= ' Failed: ' . implode(', ', $failed);
        }

        return back()->with($failed ? 'error' : 'message', $msg);
    }

    public function deleteRollbackBackup(Request $request)
    {
        $request->validate([
            'backup' => 'required|string',
        ]);

        $user = auth()->user();
        $company = Company::find($user->company_id);
        if (!$company) {
            return back()->with('error', 'No company associated with user.');
        }

        $backupName = config('app.name', 'laravel-backup');
        $backupDir = storage_path('app/' . $backupName);
        $filename = basename($request->input('backup'));
        $expectedPattern = '/\.zip$/i';

        if (!preg_match($expectedPattern, $filename)) {
            return back()->with('error', 'Invalid backup selection.');
        }

        $backupPath = $backupDir . DIRECTORY_SEPARATOR . $filename;
        if (!file_exists($backupPath)) {
            return back()->with('error', 'Selected backup file not found.');
        }

        if (!@unlink($backupPath)) {
            return back()->with('error', 'Unable to delete selected backup file.');
        }

        return back()->with('message', "Backup {$filename} deleted successfully.");
    }

    public function downloadRollbackBackup(Request $request)
    {
        $request->validate([
            'backup' => 'required|string',
        ]);

        $backupName = config('app.name', 'laravel-backup');
        $backupDir = storage_path('app/' . $backupName);
        $filename = basename($request->input('backup'));

        if (!preg_match('/\.zip$/i', $filename)) {
            return back()->with('error', 'Invalid backup selection.');
        }

        $backupPath = $backupDir . DIRECTORY_SEPARATOR . $filename;

        if (!file_exists($backupPath)) {
            return back()->with('error', 'Backup file not found.');
        }

        return response()->download($backupPath, $filename);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return number_format($value, 2) . ' ' . $units[$power];
    }

    private function rollbackBackupTables(): array
    {
        return [
            'migrations',
            'account_gl_mappings',
            'account_tier_checklists',
            'account_types',
            'account_type_mains',
            'assets',
            'bill_providers',
            'borrowers',
            'chart_of_accounts',
            'companies',
            'fixed_deposits',
            'interest_accruals',
            'interest_accruals_details',
            'journals',
            'loans',
            'loan_account_transactions',
            'loan_status_histories',
            'repayments',
            'roles',
            'savings',
            'savings_transactions',
            'schedules',
            'staffs',
            'staff_permissions',
            'users',
        ];
    }

    private function buildControllerRouteMap(): array
    {
        $map = [];
        $routes = app('router')->getRoutes();

        foreach ($routes as $route) {
            $action = $route->getActionName();
            if (!$action || $action === 'Closure') {
                continue;
            }

            if (str_contains($action, '@')) {
                [$class, $method] = explode('@', $action, 2);
            } else {
                $class = $action;
                $method = '__invoke';
            }

            $map[$class][$method][] = [
                'uri' => $route->uri(),
                'methods' => $route->methods(),
                'name' => $route->getName(),
            ];
        }

        return $map;
    }

    private function docSummary(?string $docblock): string
    {
        if (!$docblock) {
            return 'No description.';
        }

        $lines = preg_split('/\R/', $docblock);
        foreach ($lines as $line) {
            $line = trim($line);
            $line = ltrim($line, "/* \t");
            if ($line === '' || str_starts_with($line, '@')) {
                continue;
            }
            return rtrim($line, '.');
        }

        return 'No description.';
    }

    private function methodBodyHash(\ReflectionMethod $method): ?string
    {
        $file = $method->getFileName();
        if (!$file || !is_file($file)) {
            return null;
        }
        $start = $method->getStartLine();
        $end = $method->getEndLine();
        if (!$start || !$end || $end <= $start) {
            return null;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return null;
        }
        $slice = array_slice($lines, $start - 1, $end - $start + 1);
        $body = implode("\n", $slice);
        $body = preg_replace('/\/\*.*?\*\//s', '', $body);
        $body = preg_replace('/\/\/.*$/m', '', $body);
        $body = preg_replace('/\s+/', ' ', $body);
        $body = trim($body);
        if ($body === '') {
            return null;
        }

        return sha1($body);
    }


    // public function closeBusinessDay()
    // {
    //     $user = auth()->user();
    //     $company = Company::find($user->company_id);

    //     if (!$company->is_business_open) {
    //         return redirect()->back()->with('message', 'Business is already closed.');
    //     }

    //     DB::transaction(function () use ($company) {
    //         $company->update([
    //             'is_business_open' => false,
    //         ]);

    //         //create a datadump of these tables with businessdate before dispatching below
    //         /*
    //             borrowers
    //             fixed_deposits
    //             interest_accruals
    //             interest_accruals_details
    //             journals
    //             loans
    //             loan_account_transactions
    //             loan_status_histories
    //             repayments
    //             savings 
    //             savings_transactions
    //             schedules
    //         */



    //         // Dispatch end-of-day job
    //         dispatch(new EndOfDayJob($company->id))->onQueue('eod');
    //     });

    //     return redirect()->back()->with('message', 'Business closed and EOD started.');
    // }

    public function openBusinessDay(Request $request)
    {
        $request->validate([
            'pin' => 'required|string',
        ]);

        if ($request->input('pin') !== config('app.factory_reset_pin')) {
            return redirect()->back()->with('error', 'Invalid PIN provided.');
        }

        $user = auth()->user();
        $company = Company::find($user->company_id);

        if ($company->is_business_open) {
            return redirect()->back()->with('message', 'Business is already open.');
        }

        $company->update([
            'is_business_open' => true,
        ]);

        return redirect()->back()->with('message', "Business opened for date " . ($company->business_date ?? now()->format('Y-m-d')) . ".");
    }


    public function export_customers(Request $request)
    {
        $format = $request->get('format', 'xlsx'); // or csv, pdf
        $downloadUrl = $this->exportCustomerData($format);

        return response()->json([
            'message' => 'Export complete!',
            'download_url' => $downloadUrl,
        ]);
    }


    public static function exportCustomerData(string $format = 'xlsx')
    {
        $filename = 'customer_export_' . now()->format('Ymd_His') . '.' . $format;
        $path = 'exports/' . $filename;

        // Build the query efficiently (joins + minimal columns)
        $rows = DB::table('borrowers as b')
            ->join('savings as s', 'b.id', '=', 's.borrower_id')
            ->leftJoin('branches as br', 'b.branch_id', '=', 'br.id')
            ->select([
                DB::raw("CONCAT(b.first_name, ' ', b.last_name) as account_name"),
                's.account_number',
                's.nuban',
                's.old_account_number as reference_no',
                'b.bvn',
                's.savings_product_id',
                's.ledger_balance',
                's.available_balance',
                DB::raw("'0' as linked_savings_bal"),
                'br.branch_name as branch',

                // Use 'N/A' for missing values
                DB::raw("'N/A' as region"),
                'b.phone as mobile',
                's.status',
                's.account_tier',
                's.created_at as date_opened',
                's.updated_at as last_activity_date',
                'b.gender',
                'b.dob',
                'b.address',
                'b.email',

                DB::raw("'N/A' as tin"),
                'b.nin',
                DB::raw("'N/A' as account_officer"),
                DB::raw("'N/A' as account_officer_code"),
                DB::raw("'N/A' as group_code"),
            ])
            ->orderBy('b.id')
            ->chunk(1000, function ($chunk) use (&$data) {
                foreach ($chunk as $row) {
                    $data[] = (array) $row;
                }
            });

        $headings = [
            'Account Name',
            'Account Number',
            'NUBAN',
            'Reference No.',
            'BVN',
            'Savings Product',
            'Ledger Balance',
            'Available Balance',
            'Linked Savings Bal.',
            'Branch',
            'Region',
            'Mobile',
            'Status',
            'Account Tier Level',
            'Date Opened',
            'Last Activity Date',
            'Gender',
            'D.O.B.',
            'Address',
            'Email Address',
            'TIN',
            'NIN',
            'Account Officer',
            'Account Officer Code',
            'Group Code'
        ];

        // Save using Maatwebsite\Excel
        $export = new class($data ?? [], $headings) implements FromArray, WithHeadings, ShouldAutoSize {
            protected $data, $headings;
            public function __construct($data, $headings)
            {
                $this->data = $data;
                $this->headings = $headings;
            }
            public function array(): array
            {
                return $this->data;
            }
            public function headings(): array
            {
                return $this->headings;
            }
        };

        // Built on this server's scratch disk, then kept with the other permanent files in S3.
        Excel::store($export, $path, 'local');
        $contents = Storage::disk('local')->get($path);
        Storage::disk('local')->delete($path);

        $files = app(\App\Services\FileUploadService::class);

        return $files->downloadUrl($files->putGenerated($path, $contents));
    }


    public function export_par_report(Request $request)
    {
        $date = Carbon::now()->format('Y-m-d_His');
        $fileType = 'csv';
        $filename = "PAR_Report_{$date}.{$fileType}";
        $path = "exports/{$filename}";
        $companyId = Auth::user()->company_id;

        $rows = DB::table('loans as l')
            ->join('borrowers as b', 'l.borrower_id', '=', 'b.id')
            ->leftJoin('savings as s', 'b.id', '=', 's.borrower_id')
            ->leftJoin('branches as br', 'b.branch_id', '=', 'br.id')
            ->leftJoin('loan_products as lp', 'l.loan_product_id', '=', 'lp.id')
            ->select([
                'l.id',
                'l.loan_account_number',
                's.nuban',
                's.account_name as borrower_name',
                'b.gender',
                'l.loan_release_date',
                'l.maturity_date',
                'lp.loan_product_name as loan_product_name',
                's.old_account_number as linked_account_no',
                's.available_balance as customer_account_balance',
                'l.loan_amount',
                'l.total_outstanding_principal',
                'l.past_due_principal',
                'l.past_due_interest',
                'l.days_past_due',
                'l.past_due_date',
                'l.provision_status',
                'l.principal_balance',
                'l.paid_principal',
                'l.loan_status_name',
                'l.last_payment_amount',
                'l.next_repayment_date',
                'b.bvn',
                'l.loan_interest_rate',
                'l.loan_duration',
                'l.interest_start_date',
            ])
            ->where('l.company_id', '=', $companyId)
            ->where(function ($q) {
                $q->where('l.principal_balance', '>', 0)
                    ->orWhere('l.loan_arrears', '>', 0);
            });

        // ✅ Apply filters if provided
        if ($request->filled('start_date')) {
            $rows->whereDate('l.created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $rows->whereDate('l.created_at', '<=', $request->end_date);
        }

        $rows = $rows->orderBy('l.id')->cursor();

        $fullPath = tempnam(sys_get_temp_dir(), 'export_');
        $handle = fopen($fullPath, 'w');

        // CSV Header
        fputcsv($handle, [
            'S/N',
            'Account Number',
            'NUBAN',
            'Customer Name',
            'Gender',
            'Disbursement Date',
            'Maturation Date',
            'Loan Product',
            'Linked Account No.',
            'Customer Account Balance',
            'Loan Amount',
            'Total Outst. Prin.',
            'Past Due Prin.',
            'Past Due Interest',
            'Days Past Due',
            'Past Due Date',
            'Provision Status',
            'Principal Balance',
            'Paid Principal',
            'Status',
            'Last Payment Amount',
            'Next repayment Date',
            'BVN',
            'Loan Interest Rate',
            'Loan Duration',
            'Repayment Start Date',
        ]);

        $sn = 1;
        foreach ($rows as $row) {
            fputcsv($handle, [
                $sn++,
                $row->loan_account_number,
                $row->nuban,
                $row->borrower_name,
                $row->gender,
                $row->loan_release_date,
                $row->maturity_date,
                $row->loan_product_name,
                $row->linked_account_no,
                $row->customer_account_balance,
                $row->loan_amount,
                $row->total_outstanding_principal,
                $row->past_due_principal,
                $row->past_due_interest,
                $row->days_past_due,
                $row->past_due_date,
                $row->provision_status,
                $row->principal_balance,
                $row->paid_principal,
                $row->loan_status_name,
                $row->last_payment_amount,
                $row->next_repayment_date,
                $row->bvn,
                $row->loan_interest_rate,
                $row->loan_duration,
                $row->interest_start_date,
            ]);
        }

        fclose($handle);

        // Kept in S3 with the other permanent files; the link is signed and lasts a day.
        $files = app(\App\Services\FileUploadService::class);
        $reference = $files->putGenerated($path, file_get_contents($fullPath));
        @unlink($fullPath);

        return response()->json([
            'status' => 'success',
            'file' => $filename,
            'download_url' => $files->downloadUrl($reference),
        ]);
    }



    // public function export_par_report(Request $request)
    // {
    //     $date = Carbon::now()->format('Y-m-d_His');
    //     $fileType = 'csv';
    //     $filename = "PAR_Report_{$date}.{$fileType}";
    //     $path = "exports/{$filename}";
    //     $companyId = Auth::user()->company_id;

    //     // Fetch only necessary columns with aliases for clarity
    //     $rows = DB::table('loans as l')
    //         ->join('borrowers as b', 'l.borrower_id', '=', 'b.id')
    //         ->leftJoin('savings as s', 'b.id', '=', 's.borrower_id')
    //         ->leftJoin('branches as br', 'b.branch_id', '=', 'br.id')
    //         ->leftJoin('loan_products as lp', 'l.loan_product_id', '=', 'lp.id')
    //         ->leftJoin('savings_products as sp', 's.savings_product_id', '=', 'sp.id')
    //         ->select([
    //             'l.id',
    //             'l.loan_account_number',
    //             's.nuban',
    //             's.account_name as borrower_name',
    //             'b.gender',
    //             'l.loan_release_date',
    //             'l.maturity_date',
    //             'lp.loan_product_name as loan_product_name',
    //             's.old_account_number as linked_account_no',
    //             's.available_balance as customer_account_balance',

    //             'l.loan_amount',
    //             'l.total_outstanding_principal',
    //             'l.past_due_principal',
    //             'l.past_due_interest',
    //             'l.principal_balance',

    //             'l.paid_principal',
    //             'l.loan_status_name',

    //             'l.last_payment_amount',
    //             'l.next_repayment_date',
    //             'b.bvn',
    //             'l.loan_interest_rate',
    //             'l.loan_duration',
    //             'l.interest_start_date',
    //         ])
    //         ->where('l.company_id','=',$companyId )
    //         ->orderBy('l.id')
    //         ->cursor(); // Streams results for low memory usage

    //     // Uncomment this line if you want to preview one record for debugging
    //     // dd($rows->first());

    //     // Create directory if not exists
    //     Storage::disk('public')->makeDirectory('exports');

    //     // Open file for writing
    //     $fullPath = storage_path("app/public/{$path}");
    //     $handle = fopen($fullPath, 'w');

    //     // Write CSV header
    //     fputcsv($handle, [
    //         'S/N',
    //         'Account Number',
    //         'NUBAN',
    //         'Customer Name',
    //         'Gender',
    //         'Disbursement Date',
    //         'Maturation Date',
    //         'Loan Product',
    //         'Linked Account No.',
    //         'Customer Account Balance',

    //         'Loan Amount',
    //         'Total Outst. Prin.',
    //         'Past Due Prin.',
    //         'Past Due Interest',
    //         'Principal Balance',

    //         'Paid Principal',
    //         'Status',

    //         'Last Payment Amount',
    //         'Next repayment Date',
    //         'BVN',
    //         'Loan Interest Rate',
    //         'Loan Duration ',
    //         'Repayment Start Date'
    //     ]);

    //     // Stream each row into CSV
    //     $sn = 1;
    //     foreach ($rows as $row) {
    //         fputcsv($handle, [
    //             $sn++,
    //             $row->loan_account_number,
    //             $row->nuban,
    //             $row->borrower_name,
    //             $row->gender,
    //             $row->loan_release_date,
    //             $row->maturity_date,
    //             $row->loan_product_name,
    //             $row->linked_account_no,
    //             $row->customer_account_balance,

    //             $row->loan_amount,
    //             $row->total_outstanding_principal,
    //             $row->past_due_principal,
    //             $row->past_due_interest,
    //             $row->principal_balance,

    //             $row->paid_principal,
    //             $row->loan_status_name,

    //             $row->last_payment_amount,
    //             $row->next_repayment_date,
    //             $row->bvn,
    //             $row->loan_interest_rate,
    //             $row->loan_duration,
    //             $row->interest_start_date,
    //         ]);
    //     }

    //     fclose($handle);

    //     $downloadUrl = Storage::disk('public')->url($path);

    //     return response()->json([
    //         'status' => 'success',
    //         'file' => $filename,
    //         'download_url' => $downloadUrl,
    //     ]);
    // }



    public function export_fixed_deposit(Request $request)
    {
        $date = Carbon::now()->format('Y-m-d_His');
        $filename = "Fixed_Deposits_{$date}.csv";
        $path = "exports/{$filename}";
        $fullPath = storage_path("app/public/{$path}");

        // Stream to CSV file
        $handle = fopen($fullPath, 'w');

        // Write headers
        fputcsv($handle, [
            'S/N',
            'FD Account No',
            'Account Name',
            'NUBAN',
            'Amount',
            'Duration',
            'Savings Product',
            'Start Date',
            'Maturation Date',
            'Interest Rate (%)',
            'Interest Payment Type',
            'Total Interest Payable',
            'Total Interest Payable To Date',
            'Total Interest Accrued',
            'Account Officer',
            'Roll Over Option',
        ]);

        // Fetch data efficiently (streamed)
        $query = DB::table('fixed_deposits as f')
            ->leftJoin('borrowers as b', 'f.owner_id', '=', 'b.id')
            ->leftJoin('savings as s', 'f.owner_id', '=', 's.borrower_id')
            ->leftJoin('savings_products as sp', 'f.savings_product_id', '=', 'sp.id')
            ->select([
                'f.id',
                'f.fd_account_no',
                DB::raw("CONCAT(b.first_name, ' ', b.last_name) as account_name"),
                's.nuban',
                'f.amount',
                'f.duration_days',
                'sp.product_name as savings_product',
                'f.maturity_date',
                'f.start_date',
                'f.interest_rate',
                'f.interest_payment_type',
                'f.total_interest_payable',
                'f.total_interest_payable_to_date',
                'f.total_interest_accrued',
                DB::raw("'N/A' as account_officer"),
                'f.roll_over_option',
            ])
            ->where('f.account_type', 'fixed_deposit')
            ->where('f.status', 'active');

        if ($request->filled('start_date')) {
            $query->whereDate('f.start_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('f.start_date', '<=', $request->end_date);
        }

        $query->orderBy('f.id')
            ->chunk(500, function ($rows) use ($handle) {
                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $row->id,
                        $row->fd_account_no,
                        $row->account_name,
                        $row->nuban,
                        $row->amount,
                        $row->duration_days,
                        $row->savings_product,
                        $row->start_date,
                        $row->maturity_date,
                        $row->interest_rate,
                        $row->interest_payment_type,
                        $row->total_interest_payable,
                        $row->total_interest_payable_to_date,
                        $row->total_interest_accrued,
                        $row->account_officer,
                        $row->roll_over_option,
                    ]);
                }
            });

        fclose($handle);

        // Trigger immediate download
        return response()->download($fullPath)->deleteFileAfterSend(true);
    }



    public function export_loan_provisioning_report(Request $request)
    {
        $date     = Carbon::now()->format('Y-m-d_His');
        $filename = "Loan_Provisioning_Report_{$date}.csv";
        $path     = "exports/{$filename}";

        $fullPath = tempnam(sys_get_temp_dir(), 'export_');
        $handle = fopen($fullPath, 'w');

        $companyId = Auth::user()->company_id;
        $service   = app(LoanProvisioningReportService::class);

        // Use cache if available, otherwise build fresh (no force-refresh on export)
        $computedMap = $service->getComputedMap($companyId);

        fputcsv($handle, [
            'S/N',
            'Account No.',
            'Account Officer',
            'Customer Name',
            'Gender',
            'Branch',
            'Disbursement Date',
            'Maturation Date',
            'Loan Product',
            'Linked Account No.',
            'Customer Account Balance',
            'Loan Amount',
            'Principal Balance',
            'Total Outst. Principal',
            'Past Due Principal',
            'Past Due Interest',
            'Total Outstanding Amount',
            'Days Past Due',
            'Past Due Date',
            'Provision Status',
            'Last Repayment Date',
            'Next Repayment Date',
            'Last Payment Amount',
            'Loan Status',
            'Repayment Mode',
            'NUBAN',
            'BVN',
            'Branch Code',
            'Region',
        ]);

        $baseQuery = $service->baseQuery($companyId);

        if ($request->filled('start_date')) {
            $baseQuery->whereDate('loans.loan_release_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $baseQuery->whereDate('loans.loan_release_date', '<=', $request->end_date);
        }

        $sn = 1;
        // cursor() streams rows one at a time — safe for 50k+ rows
        foreach ($baseQuery->orderBy('loans.id')->cursor() as $row) {
            $c = $computedMap[$row->id] ?? $service->emptyComputed();

            fputcsv($handle, [
                $sn++,
                $row->AccountNo,
                $row->AccountOfficer,
                $row->CustomerName,
                $row->gender,
                $row->Branch,
                $row->DisbursementDate,
                $row->MaturationDate,
                $row->Product,
                $row->LinkedAccountNo,
                $row->CustomerAccountBal,
                $row->LoanAmount,
                $row->PrincipalBal,
                $row->TotalOutstandingPrincipal,
                $row->past_due_principal,
                $row->past_due_interest,
                $row->TotalOutstandingAmount,
                $c['days_past_due'],
                $c['past_due_date'],
                $c['provision_status'],
                $c['last_repayment_date'],
                $c['next_repayment_date'],
                $c['last_payment_amount'],
                $row->Status,
                $row->RepaymentMode,
                $row->nuban,
                $row->bvn,
                $row->BranchCode,
                $row->Region,
            ]);
        }

        fclose($handle);

        // Kept in S3 with the other permanent files; the link is signed and lasts a day.
        $files = app(\App\Services\FileUploadService::class);
        $reference = $files->putGenerated($path, file_get_contents($fullPath));
        @unlink($fullPath);

        return response()->json([
            'status'       => 'success',
            'file'         => $filename,
            'download_url' => $files->downloadUrl($reference),
        ]);
    }

    /**
     * POST /webhooks/nibss-inflow
     *
     * Receives NIBSS CREDIT notifications from Rex App and credits the
     * matching savings account. Protected by NIBSS_WEBHOOK_SECRET header.
     */
    public function nibssInflow(Request $request): \Illuminate\Http\JsonResponse
    {
        $secret = config('services.rexapp.nibss_webhook_secret', '');
        if ($secret !== '') {
            $provided = (string) $request->header('X-Webhook-Secret', '');
            if (! hash_equals($secret, $provided)) {
                Log::warning('nibssInflow: invalid webhook secret', ['ip' => $request->ip()]);
                return response()->json(['ok' => false, 'message' => 'Unauthorized.'], 401);
            }
        }

        $payload = $request->json()->all();

        if (empty($payload['data'])) {
            Log::warning('nibssInflow: missing data key', ['payload' => $payload]);
            return response()->json(['ok' => false, 'message' => 'Invalid payload: missing data key.'], 400);
        } else {
            Log::info('nibssInflow: received', [
                'payload' => $payload,
                'ip'      => $request->ip(),
            ]);
        }



        $result = app(RexAppAdapter::class)->processNibssInflow($payload);

        // Fire notification event — only for a fresh (non-duplicate) credit
        if ($result['ok'] && empty($result['data']['duplicate'])) {
            $savingsId  = $result['data']['savings_id']  ?? null;
            $amount     = $result['data']['amount']      ?? 0;
            $txnRef     = $result['data']['txnRef']      ?? '';
            $senderName = $result['data']['sender_name'] ?? '';
            $senderBank = $result['data']['sender_bank'] ?? '';

            $savings  = \App\Models\Savings::with('borrower')->find($savingsId);
            $borrower = $savings?->borrower;

            if ($borrower && $savings) {
                event(new \App\Events\NibssInflowSucceeded(
                    borrower:   $borrower,
                    savings:    $savings,
                    amount:     (float) $amount,
                    txnRef:     $txnRef,
                    senderName: $senderName,
                    senderBank: $senderBank,
                ));
            }
        }

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}

<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessBulkRepaymentJob;
use App\Models\Loan;
use App\Models\Schedule;
use App\Models\Repayment;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Models\Staff;
use App\Models\DepositUpload;
use App\Models\LoanAccountTransaction;
use App\Models\AccountGlMapping;
use App\Models\PaymentGateway;
use App\Exceptions\MultipleSavingsAccountsException;
use App\Exceptions\NoSavingsAccountException;
use App\Exceptions\SavingsAccountNotFoundException;
use App\Services\ApiLoggerService;
use App\Services\SavingsAccountResolver;
use Illuminate\Http\Request;
use App\Services\ChartOfAccountService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use League\Csv\Reader;
use League\Csv\Exception as CsvException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use League\Csv\Writer;
use SplTempFileObject;

class RepaymentController extends Controller
{

    protected $logger;

    public function __construct(ApiLoggerService $logger)
    {
        $this->logger = $logger;
    }


    function view_repayments_branch()
    {
        $repayments = Repayment::with(["loan"])->where("company_id", authCompany()->id)->paginate(20);
        return view('repayments.view_repayments_branch', compact("repayments"));
    }


    /**
     * Collect a loan's next installment from the customer's account now, exactly as end of day
     * would on the due date: the wallet is charged the amount due, and if it is short the
     * shortfall goes on hold (available balance negative, ledger untouched) until money arrives.
     * The accounting, GL postings and BaaS collection are the end-of-day ones, not a second copy.
     */
    private function collectInstallmentNow(Request $request, Loan $loan)
    {
        $back = '/loans/view_loan_details?loan_id=' . $loan->id;

        $schedule = Schedule::where('loan_id', $loan->id)->where('status', 'pending')->orderBy('repayment_date')->first();
        if (! $schedule) {
            return redirect($back)->with('error', 'This loan has no pending installment.');
        }

        $hasHold = Repayment::where('schedule_id', $schedule->id)->whereIn('status', ['principal_hold', 'interest_hold'])->exists();
        if ($hasHold) {
            return redirect($back)->with('error', 'This installment is already waiting for funds. It is collected automatically when money reaches the customer\'s account.');
        }

        $alreadyPaid = (float) Repayment::where('schedule_id', $schedule->id)->where('status', 'approved')->sum('total_amount_paid');
        $outstanding = round((float) $schedule->due_amount - $alreadyPaid, 2);
        if ($outstanding <= 0) {
            return redirect($back)->with('error', 'This installment has already been paid.');
        }

        if (abs(convertFloat($request->repayment_amount) - $outstanding) > 0.01) {
            return redirect($back)->with('error', 'An installment is collected in full. The amount due is ₦' . number_format($outstanding, 2) . '.');
        }

        $before = (int) Repayment::max('id');

        \App\Jobs\ProcessLoanRepaymentJob::dispatchSync([$loan->id], (int) $loan->company_id, [$schedule->id]);

        $created = Repayment::where('id', '>', $before)->where('schedule_id', $schedule->id)->get();
        if ($created->isEmpty()) {
            return redirect($back)->with('error', 'The installment could not be collected. Check the customer\'s savings account and the loan\'s GL mapping.');
        }

        Repayment::whereIn('id', $created->pluck('id'))->update([
            'collected_by' => $request->repayment_collector_id,
            'repayment_method' => $request->repayment_method_id,
        ]);

        // The books are written; now the cash follows, same as after end of day.
        $cash = app(\App\Services\Baas\LoanCashMovements::class);
        $cash->sweepCollections((int) $loan->company_id, (string) business_date($loan->company_id));
        $cash->sweepHoldSettlements();

        $onHold = $created->contains(fn ($r) => in_array($r->status, ['principal_hold', 'interest_hold'], true));

        return redirect($back)->with('success', $onHold
            ? 'Installment collected as far as the customer\'s balance allows. The rest is on hold and is taken when their account is funded.'
            : 'Repayment collected.');
    }

    function add_repayment($loan)
    {
        $loan = Loan::where("id", $loan)->first();
        $isEdit = request()->query("edit_repayment") == 1;
        $repaymentId = request()->query("repayment_id");
        $repayment = null;
        if ($repaymentId) {
            $repayment = Repayment::where("id", $repaymentId)->first();
        }

        $loanSchedule = Schedule::where("loan_id", $loan->id)->where("status", "pending")->first();
        $staff = Staff::with("user")->where("company_id", auth()->user()->company_id)->get();
        return view('repayments.add_repayment', ["loan" => $loan, "schedule" => $loanSchedule, "allstaff" => $staff, "repayment" => $repayment]);
    }


    function add_repayment_post(Request $request, $loan)
    {
        // Validate request data
        $this->validate($request, [
            "repayment_collected_date" => "required",
            "repayment_method_id" => "required",
            "repayment_amount" => "required",
            "loan_id" => "required",
            "repayment_collector_id" => "required",
        ]);

        $loan = Loan::findOrFail($request->loan_id); // Fetch the loan

        if ($request->add_repayment == 1) {
            // Collecting an installment is the end-of-day collection run on demand.
            return $this->collectInstallmentNow($request, $loan);
        } else {
            DB::beginTransaction();


            $repayment = Repayment::findOrFail($request->repayment_id);
            $loanSchedule = Schedule::find($repayment->schedule_id);

            $repayment->update([
                "collection_date" => $request->repayment_collected_date,
                "collected_by" => $request->repayment_collector_id,
                "repayment_method" => $request->repayment_method_id,
                "total_amount_paid" => $request->repayment_amount,
                "description" => $request->repayment_description,
            ]);

            if ($loanSchedule) {
                $allRepaymentsForThisSchedule = Repayment::where("schedule_id", $loanSchedule->id)->sum("total_amount_paid");
                $loanSchedule->status = $allRepaymentsForThisSchedule >= $loanSchedule->due_amount ? "completed" : "pending";
                $loanSchedule->save();
            }
        }

        // Update loan metrics after repayment
        $totalPaid = Repayment::where("loan_id", $loan->id)->sum("total_amount_paid");
        $balanceDue = max(0, $loan->total_outstanding_amount - $totalPaid);

        // Update loan status if fully paid
        $loanStatus = $balanceDue == 0 ? "fully paid" : "open";

        $loan->update([
            "paid_principal" => $totalPaid,
            "principal_balance" => $balanceDue,
            "status" => $loanStatus, // Update the status
        ]);

        //commit
        DB::commit();

        return redirect("/loans/view_loan_details?loan_id=" . $loan->id)->with(["success" => "Repayment added"]);
    }

    function approve_repayments_branch()
    {
        $repayments = Repayment::with(["loan"])->where("company_id", authCompany()->id)->where("status", "pending")->get();
        return view('repayments.approve_repayments_branch', compact("repayments"));
    }
    function approve($id)
    {
        $repayments = Repayment::where("company_id", authCompany()->id)->where("status", "pending")->where("id", $id)->firstOrFail();
        $repayments->status = Repayment::$approved;
        $repayments->save();
        return back()->with("success", "Repayment approved");
    }
    public function approveBulk(Request $request)
    {
        foreach ($request->repayments as $id) {
            $repayments = Repayment::where("company_id", authCompany()->id)->where("status", "pending")->where("id", $id)->firstOrFail();
            $repayments->status = Repayment::$approved;
            $repayments->save();
        }
        return response()->json(["status" => true]);
    }
    public function deleteBulk(Request $request)
    {
        foreach ($request->repayments as $id) {
            $repayments = Repayment::where("company_id", authCompany()->id)->where("status", "pending")->where("id", $id)->firstOrFail();
            $repayments->delete();
        }
        return response()->json(["status" => true]);
    }

    function deleteRepayment($id)
    {
        $repayments = Repayment::where("company_id", authCompany()->id)->where("status", "pending")->where("id", $id)->firstOrFail();
        $repayments->delete();
        return back()->with("success", "Repayment deleted");
    }

    function process_repayments()
    {
        $repayments = Repayment::with(["loan"])->where("company_id", authCompany()->id)->where("status", "pending")->get();

        return view('repayments.approve_repayments_branch', compact("repayments"));
    }

    function add_loan_repayments_csv(Request $request)
    {

        if ($request->isMethod('post')) {

            $request->validate([
                'upload_csv_file' => 'required|file|mimes:csv,xlsx,txt|mimetypes:text/plain,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ]);

            $file = $request->file('upload_csv_file');
            $extension = $file->getClientOriginalExtension();
            $filename = $file->getClientOriginalName();
            $content = file_get_contents($file->getRealPath());
            $fileHash = hash('sha256', $content);

            // Check for duplicate file hash
            if (DepositUpload::where('file_hash', $fileHash)->exists()) {
                return redirect()->back()->with('error', 'This file has already been uploaded.');
            }


            $rows = [];
            try {
                if ($extension === 'csv') {
                    $csv = Reader::createFromPath($file->getRealPath(), 'r');
                    $csv->setHeaderOffset(0);
                    $originalHeaders = $csv->getHeader();

                    // Normalize headers: lowercase + trim
                    $normalizedHeaders = array_map(fn($h) => strtolower(trim($h)), $originalHeaders);

                    // Build a mapping of original to normalized header
                    $headerMap = [];
                    foreach ($originalHeaders as $original) {
                        $normalized = strtolower(trim($original));
                        $headerMap[$original] = $normalized;
                    }

                    // Read and normalize each row
                    $rows = iterator_to_array($csv->getRecords());
                    $rows = array_map(function ($row) use ($headerMap) {
                        $cleaned = [];
                        foreach ($headerMap as $originalKey => $normalizedKey) {
                            $value = $row[$originalKey] ?? null;
                            $cleaned[$normalizedKey] = is_string($value) ? trim($value) : $value;
                        }
                        return $cleaned;
                    }, $rows);
                } else {
                    $raw = Excel::toArray([], $file)[0]; // First sheet

                    $headers = array_map(fn($h) => strtolower(trim($h)), $raw[0]);
                    $rows = array_slice($raw, 1);

                    $rows = array_map(function ($row) use ($headers) {
                        $cleaned = [];
                        foreach ($headers as $index => $key) {
                            $value = $row[$index] ?? null;
                            $cleaned[$key] = is_string($value) ? trim($value) : $value;
                        }
                        return $cleaned;
                    }, $rows);
                }
            } catch (CsvException | \Exception $e) {
                return redirect()->back()->with('error',  'Invalid file format or corrupted file.');
            }

            if (empty($rows)) {
                return redirect()->back()->with('error',  'The file is empty.');
            }

            // Normalize headers
            $headers = array_map(function ($header) {
                return strtolower(trim($header));
            }, array_keys($rows[1]));

            if (!in_array('nuban', $headers) || !in_array('amount', $headers)) {
                return redirect()->back()->with('error', 'File must contain "NUBAN" and "Amount" in column headers.');
            }

            $preview = json_encode(array_slice($rows, 0, 3));
            $recordCount = count($rows);

            // Check similar file by preview + record count
            if (DepositUpload::where('row_preview', $preview)->where('record_count', $recordCount)->exists()) {
                return redirect()->back()->with('error', 'A similar file has already been uploaded.');
            }

            $processed = 0;

            DB::beginTransaction();
            try {
                foreach ($rows as $k => $row) {
                    // dd($row);
                    $nuban = trim($row['nuban']);
                    $amount = isset($row['amount']) ? floatval(str_replace(',', '', $row['amount'])) : 0.0;

                    if (!$nuban || $amount <= 0) {
                        continue; // skip invalid rows
                    }

                    $savings = Savings::where('account_number', $nuban)->first();


                    if ($savings) {
                        $savings->deposit($amount); // Implement this method in the model

                        $transaction = SavingsTransaction::create([
                            'borrower_id' => $savings->borrower_id ?? null,
                            'savings_id' => $savings->id ?? null,
                            'transaction_amount' => $amount ?? null,
                            'balance' => $savings->available_balance,
                            'transaction_date' => date('Y-m-d'),
                            'transaction_time' => date('H:i:s'),
                            'transaction_type' => 'credit' ?? null,
                            'transaction_description' => 'Loan Repayment deposit' ?? null,
                            'debit' =>  0.00,
                            'credit' => $amount ?? 0.00,
                            'staff_id' => 1,
                            'bank_account_id' => 1, //default to 1
                            "branch_id" => auth()->user()->branch_id,
                            "company_id" => auth()->user()->company_id,
                            'category' => 'loan_disbursement',
                        ]);

                        $processed++;

                        $results[$k]['nuban'] = $nuban;
                        $results[$k]['amount'] = $amount;
                        $results[$k]['processed'] = true;
                    } else {
                        $results[$k]['nuban'] = $nuban;
                        $results[$k]['amount'] = $amount;
                        $results[$k]['processed'] = 'Savings account not found for NUBAN: ' . $nuban;
                    }
                }

                DepositUpload::create([
                    'filename' => $filename,
                    'file_hash' => $fileHash,
                    'row_preview' => $preview,
                    'record_count' => $recordCount,
                ]);

                // Optional: Add headers if needed
                $headers = ['nuban', 'amount', 'processed'];

                // Write CSV to temp memory
                $csv = Writer::createFromFileObject(new SplTempFileObject());
                $csv->insertOne($headers);
                foreach ($results as $row) {
                    $csv->insertOne([
                        $row['nuban'],
                        $row['amount'],
                        $row['processed']
                    ]);
                }

                $filename = 'processed_deposits_' . now()->format('Ymd_His') . '.csv';
                $files = app(\App\Services\FileUploadService::class);
                $reportUrl = $files->downloadUrl($files->putGenerated("reports/{$filename}", $csv->toString()));

                DB::commit();
                return redirect()->back()->with('success', "$processed deposits processed successfully.")->with('report_url', $reportUrl);
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Failed to process file: ' . $e->getMessage());
            }
        }

        return view('repayments.add_loan_repayments_csv');
    }

    function add_bulk_repayments_csv(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'upload_csv_file' => 'required|file|mimes:csv,txt|max:20480', // allow bigger files
            ]);

            $filePath = app(\App\Services\FileUploadService::class)->tempStore($request->file('upload_csv_file'));

            // Dispatch the job
            ProcessBulkRepaymentJob::dispatch($filePath, auth()->user());

            return back()->with('success', 'Your CSV file is being processed. You will be notified when it’s done.');
        }

        return view('repayments.add_bulk_repayments_csv');
    }


    function add_bulk_repayments_csvPost(Request $request)
    {
        $request->validate([
            'upload_csv_file' => 'required|mimes:csv,txt|max:2048',
        ]);

        $filePath =  $request->file('upload_csv_file')->getRealPath();

        // Open the file and read its contents
        $file = fopen($filePath, 'r');
        $stream = fgetcsv($file);
        // dd($stream);
        fclose($file);
        if (count($stream) < 6) {
            return back()->with("error", "Invalid csv file");
        }

        $unique = time() . '-' . uniqid();
        $fileName =  $unique . '.' . $request->file('upload_csv_file')->getClientOriginalExtension();
        $request->file('upload_csv_file')->move(public_path('csvs'), $fileName);
        return redirect("repayments/add_bulk_repayments_csv/" . $unique);
    }


    function add_bulk_repayments_csv2($unique)
    {
        $filePath = public_path("csvs/" . $unique . ".csv");

        // Open the file and read its contents
        $file = fopen($filePath, 'r');
        $stream = fgetcsv($file);
        $allData = [];
        while (($row = fgetcsv($file, 1000, ",")) !== FALSE) {
            $allData[] = $row;  // Store each row
        }

        fclose($file);

        $staff = Staff::with("user")->where("company_id", authCompany()->id)->get();
        $data = [
            "header" => $stream,
            "csv" => $allData,
            "allstaff" => $staff
        ];
        return view('repayments.add_bulk_repayments_csv2', $data);
    }

    public function add_bulk_repayments_csv2Post(Request $request, $unique)
    {

        $request->validate([
            'row_upload_csv' => 'required|array',
        ]);
        $allrows = $request->row_upload_csv;
        foreach ($allrows as $key => $row) {
            $loan = $row[1];
            $data = [
                "repayment_collected_date" => $row[4],
                "repayment_collector_id" => $row[5],
                "repayment_description" => $row[6],
                "repayment_method_id" => $row[3],
                "repayment_amount" => $row[2],
                "installment" => $key + 1,
            ];

            // dd($data, $loan);
            $this->addRepayment($data, $loan, 'loan_account_number');
        }

        return redirect("/repayments/add_bulk_repayments_csv")->with("success", "Bulk repayment upload successful");
    }

    protected function addRepayment($request, $loan, $column = 'id')
    {
        $loan = Loan::where($column, $loan)->where("company_id", authCompany()->id)->first();

        if ($loan) {
            $loanSchedule = Schedule::where("loan_id", $loan->id)->where("status", "pending")->first();

            if (!$loanSchedule) {
                Repayment::create([
                    "loan_id" => $loan->id,
                    "borrower_id" => $loan->borrower_id,
                    "collection_date" => $request["repayment_collected_date"],
                    "collected_by" => $request["repayment_collector_id"],
                    "description" => $request["repayment_description"],
                    "repayment_method" => $request["repayment_method_id"],
                    "total_amount_paid" => convertFloat($request["repayment_amount"]),
                    "branch_id" => auth()->user()->branch_id,
                    "company_id" => auth()->user()->company_id,
                    "installment_number" => $request["installment"] ?? null,
                ]);
            } else {
                Repayment::create([
                    "schedule_id" => $loanSchedule->id,
                    "loan_id" => $loan->id,
                    "borrower_id" => $loan->borrower_id,
                    "collection_date" => $request["repayment_collected_date"],
                    "collected_by" => $request["repayment_collector_id"],
                    "description" => $request["repayment_description"],
                    "repayment_method" => $request["repayment_method_id"],
                    "total_amount_paid" => convertFloat($request["repayment_amount"]),
                    "branch_id" => auth()->user()->branch_id,
                    "company_id" => auth()->user()->company_id,
                    "installment_number" => $request["installment"] ?? null,
                ]);
                $allRepaymentsForThisSchedule = Repayment::where("schedule_id", $loanSchedule->id)->sum("total_amount_paid");
                if ($allRepaymentsForThisSchedule >= $loanSchedule->due_amount) {
                    $loanSchedule->status = "completed";


                    $loanSchedule->branch_id = auth()->user()->branch_id;
                    $loanSchedule->company_id = auth()->user()->company_id;

                    $loanSchedule->save();
                }
            }
        }
    }
    function repayments_charts(Request $request)
    {

        return view('repayments.repayments_charts');
    }



    public function generatePaystackLink(Request $request, $loanId)
    {
        $loan = Loan::findOrFail($loanId);
        $amount = (float) $request->input('amount', 0);
        $email = $request->input('email', $loan->borrower->email ?? null);

        if (!$email || $amount <= 0) {
            return back()->with('error', 'Invalid email or amount.');
        }

        // dd(auth()->user()->company_id);
        $paystack = PaymentGateway::where('company_id', authCompany()->id)
            ->where('name', 'paystack')
            ->firstOrFail();

        $paystackSecret = $paystack->secret_key;
        // $callbackUrl = route('paystack.webhook');
        ///loans/view_loan_details?loan_id=267&trxref=xypm19pvcz&reference=xypm19pvcz

        $response = Http::withToken($paystackSecret)
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $email,
                'amount' => intval($amount * 100), // Paystack expects amount in kobo
                'metadata' => [
                    'loan_id' => $loan->id,
                    'borrower_id' => $loan->borrower_id,
                ],
                'callback_url' => url('/loans/view_loan_details?loan_id=' . $loan->id),
            ]);

        if ($response->successful() && isset($response['data']['authorization_url'])) {
            return redirect($response['data']['authorization_url']);
        }

        return back()->with('error', 'Unable to generate Paystack payment link.');
    }

    public function facebookWebhook(Request $request)
    {
        $verifyToken = 'my-super-secret-token-123';
        \Log::info(['Facebook webhook incoming.',$request->query()]);
        // Log the entire request payload
        // GET request for verification
        if ($request->isMethod('get')) {
            $hub = $request->query(); // get all query params
            $mode = $hub['hub_mode'] ?? null;
            $token = $hub['hub_verify_token'] ?? null;
            $challenge = $hub['hub_challenge'] ?? null;
            // dd($request->query(), $mode, $token, $challenge);
            if ($mode === 'subscribe' && $token === $verifyToken) {
                \Log::info('Facebook webhook verified.');
                return response($challenge, 200); // plain text
            } else {
                \Log::warning('Facebook webhook verification failed.', [
                    'mode' => $mode,
                    'token' => $token,
                ]);
                return response('Verification failed', 403);
            }
        }

        // POST request for webhook events
        if ($request->isMethod('post')) {
            // Do not log the raw body or headers — they carry signatures and
            // potentially PII. Log only a lightweight shape summary.
            \Log::info('Facebook webhook received', [
                'object' => $request->input('object'),
                'entry_count' => is_array($request->input('entry')) ? count($request->input('entry')) : 0,
            ]);

            return response('Webhook received', 200);
        }

        return response('Method not allowed', 405);
    }

    public function paystackWebhook(Request $request)
    {


        $data = $request->input('data');
        Log::info('Paystack Webhook Data:', ['data' => $data]);

        // A card payment started from the customer portal funds the customer's wallet (signed, verified with Paystack).
        if (($data['metadata']['purpose'] ?? null) === \App\Services\Portal\CardPaymentService::PURPOSE) {
            return app(\App\Services\Portal\CardPaymentService::class)->handleWebhook($request)
                ? response('ok', 200)
                : response('Invalid signature', 401);
        }
        // $this->logger->log(
        //     'webhook inflow',
        //     $data['metadata'] ?? [],
        //     json_encode($data),
        //     'POST',
        //      null,
        //     $data['borrower_id'] ?? null,
        //     $data['id'] ?? null,
        // );

        // dd($data);

        if ($request->input('event') === 'transfer.success' && isset($data['status']) && $data['status'] == 'success') {

            //process outflow of money
            $reference = $data['reference'];
            $amount = $data['amount'] / 100;

            $trans = SavingsTransaction::where('reference', $reference)->where('status_id', 'pending')->first();
            if ($trans) {
                $savings = Savings::find($trans->savings_id);
                $trans->status_id = 'successful';
                $trans->transaction_description = "Transfer N{$amount} to " . $data['recipient']['details']['account_name'] . ' - ' . $data['reason'] . ' - ' . $data['reference'];
                $trans->external_response = json_encode($data);
                $trans->data = json_encode($data);
                $trans->save();

                //available balance already reduced prior to transfer initiation
                $savings->ledger_balance -= $amount;
                $savings->save();
            }
        } elseif ($request->input('event') === 'charge.success' && isset($data['metadata']['receiver_account_number'])) {
            //process normal inflow of money
            $accountNumber = $data['metadata']['receiver_account_number'];
            $savings = Savings::where('account_number', $accountNumber)->first();
            if (!$savings) {
                Log::info('Savings Account Not found: ' . $accountNumber);
                return response('Savings Account not found', 404);
            }

            // Validate Paystack signature
            $paystackSecret = PaymentGateway::where('company_id', $savings->company_id)
                ->where('name', 'paystack')
                ->value('secret_key') ?? '';
            // dd($paystackSecret);
            if (!$paystackSecret) {
                Log::info('Paystack secret key not configured for company: ' . $savings->company_id);
                return response('Paystack secret key not configured', 500);
            }
            $signature = $request->header('x-paystack-signature');
            $computedSignature = hash_hmac('sha512', $request->getContent(), $paystackSecret);

            if ($signature !== $computedSignature) {
                Log::info('Invalid Paystack signature for Savings: ' . $savings->id);
                return response('Invalid signature', 401);
            }

            $amountDeposited = $data['amount'] / 100; // Convert from kobo
            //create a savings transaction and increment savings available balance and ledger
            $trans = new SavingsTransaction;
            $trans->borrower_id = $savings->borrower_id;
            $trans->savings_id = $savings->id;
            $trans->transaction_type = 'credit';
            $trans->transaction_amount = $amountDeposited;
            $trans->transaction_date = date('Y-m-d', strtotime($data['paid_at']));
            $trans->transaction_time  = date('h:i:s', strtotime($data['paid_at']));
            $trans->transaction_description = 'Deposit from ' . $data['authorization']['sender_name'] . ' - ' . $data['authorization']['narration'] . ' - ' . $data['reference'];
            $trans->balance =  $savings->available_balance + $amountDeposited;
            $trans->credit = $amountDeposited;
            $trans->company_id = $savings->company_id;
            $trans->branch_id = $savings->branch_id;
            $trans->reference = $data['reference'];
            $trans->currency = $data['currency'];
            $trans->external_response = json_encode($data);
            $trans->status_id = 'successful';
            $trans->data = json_encode($data);
            $trans->save();

            //update savings account balance
            $savings->available_balance += $amountDeposited;
            $savings->ledger_balance += $amountDeposited;
            $savings->save();
        } elseif ($request->input('event') === 'charge.success' && isset($data['metadata']['loan_id'])) {
            //process loan repayment
            //get the user company id from the loan id
            $loanId = $data['metadata']['loan_id'];
            $loan = Loan::find($loanId);
            if (!$loan) {
                Log::info('Loan Not found: ' . $loanId);
                return response('Loan not found', 404);
            }

            // Validate Paystack signature
            $paystackSecret = PaymentGateway::where('company_id', $loan->company_id)
                ->where('name', 'paystack')
                ->value('secret_key') ?? '';
            if (!$paystackSecret) {
                Log::info('Paystack secret key not configured for company: ' . $loan->company_id);
                return response('Paystack secret key not configured', 500);
            }
            $signature = $request->header('x-paystack-signature');
            $computedSignature = hash_hmac('sha512', $request->getContent(), $paystackSecret);

            if ($signature !== $computedSignature) {
                Log::info('Invalid Paystack signature for loan: ' . $loanId);
                return response('Invalid signature', 401);
            }
            //get teh repayment with reference, if exist, reject
            $existingRepayment = Repayment::where('receipt', $data['reference'])
                ->where('loan_id', $loanId)
                ->first();
            if ($existingRepayment) {
                Log::info('Duplicate repayment detected for loan: ' . $loanId . ' with
                 reference: ' . $data['reference']);
                return response('Duplicate repayment detected', 409);
            }

            $loanId = $data['metadata']['loan_id'];
            $amountPaid = $data['amount'] / 100; // Convert from kobo

            $loan = Loan::find($loanId);
            if ($loan) {
                // Mark repayment as completed (create a new repayment record)
                $schedule = Schedule::where('loan_id', $loan->id)->where('status', 'pending')->first();
                if ($schedule) {
                    Repayment::create([
                        'schedule_id' => $schedule->id,
                        'loan_id' => $loan->id,
                        'collection_date' => now(),
                        'borrower_id' => $loan->borrower_id,
                        'collected_by' => 'System', // or use a specific user ID
                        'description' => 'Paystack repayment',
                        'repayment_method' => 'paystack',
                        'total_amount_paid' => $amountPaid,
                        'branch_id' => $loan->branch_id,
                        'company_id' => $loan->company_id,
                        'status' => 'approved',
                        'receipt' => $data['reference'],
                    ]);
                    // Mark schedule as completed if fully paid
                    $totalPaid = Repayment::where('schedule_id', $schedule->id)->sum('total_amount_paid');
                    if ($totalPaid >= $schedule->due_amount) {
                        $schedule->status = 'completed';
                        $schedule->save();
                    }
                    // Update loan status
                    $loan->paid_principal += $amountPaid;
                    $loan->principal_balance = max(0, $loan->total_outstanding_amount - $loan->paid_principal);
                    $loan->loan_status = $loan->principal_balance == 0 ? 25 : 21;
                    $loan->loan_status_name =  $loan->principal_balance == 0 ? 'Fully Paid' : 'Open';
                    $loan->save();
                }
            }
        }

        return response('Webhook handled', 200);
    }



    public function make_repayment_paystack()
    {


        if ($request->add_repayment == 1) {
            // Fetch the first pending loan schedule
            $loanSchedule = Schedule::where("loan_id", $loan->id)->where("status", "pending")->first();
            $repayment_amount = convertFloat($request->repayment_amount);

            try {
                $savings = app(SavingsAccountResolver::class)->resolve(
                    (int) $loan->borrower_id,
                    $request->input('account_number')
                );
            } catch (NoSavingsAccountException) {
                return redirect()->back()->with('error', 'Savings account not found for this borrower!');
            } catch (MultipleSavingsAccountsException) {
                return redirect()->back()->with('error', 'Borrower has multiple savings accounts. Specify account_number to select which to debit.');
            } catch (SavingsAccountNotFoundException) {
                return redirect()->back()->with('error', 'The specified savings account was not found for this borrower.');
            }
            $savingsbalance = $savings->available_balance;

            if ($repayment_amount > $savingsbalance) {
                return redirect()->back()->with('error', 'Insufficient savings balance to make this repayment!');
            }
            if (!$loanSchedule) {
                return redirect()->back()->with('error', 'No pending loan schedule found for this loan!');
            }



            $LoanGlMapping = AccountGlMapping::where("product_id", $loan->loan_product_id)->where("product_type", "loan")->first();
            $SavingGlMapping = AccountGlMapping::where("product_id", $savings->savings_product_id)->where("product_type", "savings")->first();

            if (!$SavingGlMapping) {
                return redirect()->back()->with('error', 'GL Mapping not found for this savings product!');
            } elseif (!$savings) {
                return redirect()->back()->with('error', 'Savings account not found!');
            } elseif (!$LoanGlMapping) {
                return redirect()->back()->with('error', 'GL Mapping not found for this Loan Product!');
            }

            // dd($LoanGlMapping, $SavingGlMapping);

            if ($LoanGlMapping && $SavingGlMapping) {
                // dd( $loanSchedule->due_amount, $repayment_amount,  $savingsbalance,  $loanSchedule->interest_repayment, $loanSchedule);

                if ($loanSchedule && $loanSchedule->due_amount > $repayment_amount && $savingsbalance >= $loanSchedule->interest_repayment && $repayment_amount >= $loanSchedule->interest_repayment) {
                    //If the customer has partial moeny to pay and savings balance can pay interest

                    // Take the Interest first and then send principal to principal overdue
                    // Debit the customer savings account
                    $savingsAccount = new SavingsTransaction();
                    $savingsAccount->borrower_id = $loan->borrower_id;
                    $savingsAccount->savings_id = $savings->id;
                    $savingsAccount->transaction_type = 'debit';
                    $savingsAccount->transaction_amount = $loanSchedule->interest_repayment;
                    $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                    $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                    $savingsAccount->transaction_description = 'Loan Interest Repayment for loan #' . $loan->loan_account_number;
                    // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  
                    $savingsAccount->balance =  $savingsbalance - $loanSchedule->interest_repayment;
                    $savingsAccount->debit = $loanSchedule->interest_repayment;
                    $savingsAccount->company_id = auth()->user()->company_id;
                    $savingsAccount->branch_id = auth()->user()->branch_id;
                    $savingsAccount->save();

                    //update the savings account balance
                    $savings->available_balance = $savingsbalance - $loanSchedule->interest_repayment;
                    $savings->ledger_balance =  $savingsbalance - $loanSchedule->interest_repayment;
                    $savings->save();

                    //Make A Journal Entry 
                    //Debit the customer savings account of the interest amount and credit income receivables
                    $chartOfAccountService = new ChartOfAccountService;
                    $narration = 'Loan Interest Repayment for loan #' . $loan->loan_account_number;
                    //($amount, $debit_coa_id, $credit_coa_id, $narration, $date,  $category, $debit_link_id=null, $debit_link_type=null , $credit_link_id=null, $credit_link_type=null, $tax_rate=0)
                    $chartOfAccountService->addJournalEntry($loanSchedule->interest_repayment, $SavingGlMapping->control_gl, $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $savings->id, 'savings',  $loan->id, 'loan');


                    // Take the amount left as principal part payment 
                    // Debit the customer savings account and credit the loan account
                    $part_payment = $repayment_amount - $loanSchedule->interest_repayment;
                    if ($part_payment > 0) {

                        $savingsAccount = new SavingsTransaction();
                        $savingsAccount->borrower_id = $loan->borrower_id;
                        $savingsAccount->savings_id = $savings->id;
                        $savingsAccount->transaction_type = 'debit';
                        $savingsAccount->transaction_amount =  $part_payment;
                        $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                        $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                        $savingsAccount->transaction_description = 'Part Payment for loan #' . $loan->loan_account_number;
                        // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  
                        $savingsAccount->balance =  $savingsbalance - $part_payment;
                        $savingsAccount->debit =  $part_payment;
                        $savingsAccount->company_id = auth()->user()->company_id;
                        $savingsAccount->branch_id = auth()->user()->branch_id;
                        $savingsAccount->save();

                        //update the savings account balance
                        $savings->available_balance = $savingsbalance - $part_payment;
                        $savings->ledger_balance =  $savingsbalance - $part_payment;
                        $savings->save();

                        //Make A Journal Entry 
                        //Debit the customer savings account of the part principal amount and credit loan account
                        $chartOfAccountService = new ChartOfAccountService;
                        $narration = 'Part Payment for loan #' . $loan->loan_account_number;
                        //($amount, $debit_coa_id, $credit_coa_id, $narration, $date,  $category, $debit_link_id=null, $debit_link_type=null , $credit_link_id=null, $credit_link_type=null, $tax_rate=0)
                        $chartOfAccountService->addJournalEntry($part_payment, $SavingGlMapping->control_gl, $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $savings->id, 'savings',  $loan->id, 'loan');
                    }


                    //then treat leftover principal as if customer has no money for the balance left
                    //Debit the Principal Overdue	Credit the Loan account
                    // Credit the customer loan account

                    { //I'm thinking this is not necessary for manual repayment but useful for automatic repayment  by cron
                        // $principal_left = $loanSchedule->loan_amount - $part_payment;
                        // $loanAccount = new LoanAccountTransaction();
                        // $loanAccount->loan_id = $loan->id;
                        // $loanAccount->transaction_type = 'credit';
                        // $loanAccount->amount = $principal_left;    
                        // $loanAccount->transaction_date = now();
                        // $loanAccount->reference = 'Loan Repayment for loan #' . $loan->loan_account_number;
                        // $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;  // Debit the control GL account
                        // $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;   // Credit the customer savings account
                        // $loanAccount->balance_after += $principal_left;
                        // $loanAccount->company_id = auth()->user()->company_id;
                        // $loanAccount->branch_id = auth()->user()->branch_id;
                        // $loanAccount->save();

                        // $chartOfAccountService->addJournalEntry($principal_left, $LoanGlMapping->principal_overdue_gl, $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $loan->id,'loan');
                    }

                    //create a pending repayment that will be released when customer has money
                    $repayment = Repayment::create([
                        "schedule_id" => $loanSchedule->id,
                        "loan_id" => $loan->id,
                        "collection_date" => $request->repayment_collected_date,
                        "borrower_id" => $loan->borrower_id,
                        "collected_by" => $request->repayment_collector_id,
                        "description" => 'Repayment',
                        "repayment_method" => $request->repayment_method_id,
                        "total_amount_paid" => $repayment_amount,
                        "branch_id" => auth()->user()->branch_id,
                        "company_id" => auth()->user()->company_id,
                        'status' => 'approved'
                    ]);
                } elseif ($loanSchedule && $loanSchedule->due_amount == $repayment_amount && $savingsbalance < convertFloat($loanSchedule->interest_repayment)) {
                    //Customer has no money at all to pay and cannot even pay interest
                    //everything below is for automatic repayment by cron job


                    // Credit the customer loan account
                    $loanAccount = new LoanAccountTransaction();
                    $loanAccount->loan_id = $loan->id;
                    $loanAccount->transaction_type = 'credit';
                    $loanAccount->amount = $loanSchedule->loan_amount;
                    $loanAccount->transaction_date = now();
                    $loanAccount->reference = 'Loan Repayment for loan #' . $loan->loan_account_number;
                    $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;  // Debit the control GL account
                    $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;   // Credit the customer savings account
                    $loanAccount->balance_after += $loanSchedule->loan_amount;
                    $loanAccount->company_id = auth()->user()->company_id;
                    $loanAccount->branch_id = auth()->user()->branch_id;
                    $loanAccount->save();

                    //Make A Journal Entry 
                    $chartOfAccountService = new ChartOfAccountService;
                    $narration = 'Loan Repayment for loan #' . $loan->loan_account_number;

                    // Debit the Principal Overdue	Credit the Loan account
                    $chartOfAccountService->addJournalEntry($loan->loan_amount, $LoanGlMapping->principal_overdue_gl, $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $loan->id, 'loan');

                    //create a pending repayment that will be released when customer has money
                    $repayment = Repayment::create([
                        "schedule_id" => $loanSchedule->id,
                        "loan_id" => $loan->id,
                        "collection_date" => $request->repayment_collected_date,
                        "borrower_id" => $loan->borrower_id,
                        "collected_by" => $request->repayment_collector_id,
                        "description" => 'Principal-Overdue',
                        "repayment_method" => $request->repayment_method_id,
                        "total_amount_paid" => convertFloat($loanSchedule->loan_amount),
                        "branch_id" => auth()->user()->branch_id,
                        "company_id" => auth()->user()->company_id,
                        'status' => 'hold'
                    ]);

                    // Debit interest income (Specific Product)	Credit the interest in suspense  (Specific Product)
                    $chartOfAccountService->addJournalEntry(convertFloat($loanSchedule->interest_repayment), $LoanGlMapping->interest_income_gl, $LoanGlMapping->interest_in_suspense_gl, $narration, now(), 'Repayment', $loan->id, 'loan');

                    //create a pending repayment that will be released when customer has money
                    $repayment = Repayment::create([
                        "schedule_id" => $loanSchedule->id,
                        "loan_id" => $loan->id,
                        "collection_date" => $request->repayment_collected_date,
                        "borrower_id" => $loan->borrower_id,
                        "collected_by" => $request->repayment_collector_id,
                        "description" => 'Income-Suspense-overdue-receivable',
                        "repayment_method" => $request->repayment_method_id,
                        "total_amount_paid" => convertFloat($loanSchedule->interest_repayment),
                        "branch_id" => auth()->user()->branch_id,
                        "company_id" => auth()->user()->company_id,
                        'status' => 'hold'
                    ]);

                    // Debit interest overdue  (Specific Product)	Credit interest receivable  (Specific Product)
                    $chartOfAccountService->addJournalEntry(convertFloat($loanSchedule->interest_repayment), $LoanGlMapping->interest_overdue_gl, $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $loan->id, 'loan');
                } elseif ($loanSchedule && $loanSchedule->due_amount <= $repayment_amount && $savingsbalance >= convertFloat($loanSchedule->due_amount)) {

                    //check if there is pending repayment in overdue or suspense, if yes, reverse those ones first
                    $hold_repayment = Repayment::where('borrower_id', $loan->borrower_id)->where('status', 'hold')->get();
                    if ($hold_repayment->isNotEmpty()) {
                        foreach ($hold_repayment as $hold) {
                            //debit the customer savings account and approve repayment

                            //To repay Principal 	 Debit the customer savings account	Credit the principal overdue
                            if ($hold->description == 'Principal Overdue') {
                                // Debit the customer savings account
                                $savingsAccount = new SavingsTransaction();
                                $savingsAccount->borrower_id = $loan->borrower_id;
                                $savingsAccount->savings_id = $savings->id;
                                $savingsAccount->transaction_type = 'debit';
                                $savingsAccount->transaction_amount = $hold->total_amount_paid;
                                $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                                $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                                $savingsAccount->transaction_description = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                                $savingsAccount->balance =  $savingsbalance - $hold->total_amount_paid;
                                $savingsAccount->debit = $hold->total_amount_paid;
                                $savingsAccount->company_id = auth()->user()->company_id;
                                $savingsAccount->branch_id = auth()->user()->branch_id;
                                $savingsAccount->save();

                                //update the savings account balance
                                $savings->available_balance = $savingsbalance - $hold->total_amount_paid;
                                $savings->ledger_balance =  $savingsbalance - $hold->total_amount_paid;
                                $savings->save();


                                //Make A Journal Entry 
                                $chartOfAccountService = new ChartOfAccountService;
                                $narration = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                //($amount, $debit_coa_id, $credit_coa_id, $narration, $date,  $category, $debit_link_id=null, $debit_link_type=null , $credit_link_id=null, $credit_link_type=null, $tax_rate=0)
                                $chartOfAccountService->addJournalEntry($hold->total_amount_paid, $SavingGlMapping->control_gl, $LoanGlMapping->principal_overdue_gl, $narration, now(), 'Repayment', $savings->id, 'savings',  $loan->id, 'loan');

                                //approve the repayment
                                $hold->status = 'approved';
                                $hold->save();
                            }

                            if ($hold->description == 'Income-Suspense-overdue-receivable') {

                                //To repay interest: Debit interest in suspense (Specific Product)	 Credit interest income  (Specific Product)

                                $chartOfAccountService = new ChartOfAccountService;
                                $narration = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                $chartOfAccountService->addJournalEntry($hold->total_amount_paid, $LoanGlMapping->interest_in_suspense_gl, $LoanGlMapping->interest_income_gl, $narration, now(), 'Repayment', $loan->id, 'loan');


                                // To repay interest	Debit the customer savings account.	Credit interest overdue
                                // Debit the customer savings account
                                $savingsAccount = new SavingsTransaction();
                                $savingsAccount->borrower_id = $loan->borrower_id;
                                $savingsAccount->savings_id = $savings->id;
                                $savingsAccount->transaction_type = 'debit';
                                $savingsAccount->transaction_amount = $hold->total_amount_paid;
                                $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                                $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                                $savingsAccount->transaction_description = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                                $savingsAccount->balance =  $savingsbalance - $hold->total_amount_paid;
                                $savingsAccount->debit = $hold->total_amount_paid;
                                $savingsAccount->company_id = auth()->user()->company_id;
                                $savingsAccount->branch_id = auth()->user()->branch_id;
                                $savingsAccount->save();

                                //update the savings account balance
                                $savings->available_balance = $savingsbalance - $hold->total_amount_paid;
                                $savings->ledger_balance =  $savingsbalance - $hold->total_amount_paid;
                                $savings->save();

                                $chartOfAccountService = new ChartOfAccountService;
                                $narration = 'Loan Repayment for loan #' . $loan->loan_account_number;
                                $chartOfAccountService->addJournalEntry($hold->total_amount_paid, $SavingGlMapping->control_gl, $LoanGlMapping->interest_overdue_gl, $narration, now(), 'Repayment', $savings->id, 'savings',  $loan->id, 'loan');

                                //approve the repayment
                                $hold->status = 'approved';
                                $hold->save();
                            }
                        }
                    } else {

                        //customer has full money to pay
                        // Credit the customer loan account
                        $loanAccount = new LoanAccountTransaction();
                        $loanAccount->loan_id = $loan->id;
                        $loanAccount->transaction_type = 'credit';
                        $loanAccount->amount = $loanSchedule->loan_amount;
                        $loanAccount->transaction_date = now();
                        $loanAccount->reference = 'Principal Repayment for loan #' . $loan->loan_account_number;
                        $loanAccount->gl_debit_coa_id = $LoanGlMapping->control_gl;  // Debit the control GL account
                        $loanAccount->gl_credit_coa_id = $SavingGlMapping->control_gl;   // Credit the customer savings account
                        $loanAccount->balance_after += $loanSchedule->loan_amount;
                        $loanAccount->company_id = auth()->user()->company_id;
                        $loanAccount->branch_id = auth()->user()->branch_id;
                        $loanAccount->save();


                        // Debit the customer savings account
                        $savingsAccount = new SavingsTransaction();
                        $savingsAccount->borrower_id = $loan->borrower_id;
                        $savingsAccount->savings_id = $savings->id;
                        $savingsAccount->transaction_type = 'debit';
                        $savingsAccount->transaction_amount = $loanSchedule->loan_amount;
                        $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                        $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                        $savingsAccount->transaction_description = 'Principal Repayment for loan #' . $loan->loan_account_number;
                        // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                        $savingsAccount->balance =  $savingsbalance - $loanSchedule->loan_amount;
                        $savingsAccount->debit = $loanSchedule->loan_amount;
                        $savingsAccount->company_id = auth()->user()->company_id;
                        $savingsAccount->branch_id = auth()->user()->branch_id;
                        $savingsAccount->save();

                        //update the savings account balance
                        $savings->available_balance = $savingsbalance - $loanSchedule->loan_amount;
                        $savings->ledger_balance =  $savingsbalance - $loanSchedule->loan_amount;
                        $savings->save();


                        //Make A Journal Entry 
                        $chartOfAccountService = new ChartOfAccountService;
                        $narration = 'Loan Repayment for loan #' . $loan->loan_account_number;
                        //($amount, $debit_coa_id, $credit_coa_id, $narration, $date,  $category, $debit_link_id=null, $debit_link_type=null , $credit_link_id=null, $credit_link_type=null, $tax_rate=0)
                        $chartOfAccountService->addJournalEntry($loanSchedule->loan_amount, $SavingGlMapping->control_gl, $LoanGlMapping->control_gl, $narration, now(), 'Repayment', $savings->id, 'savings',  $loan->id, 'loan');


                        //Pay the interest
                        // Credit the interest receivable for this Loan product
                        // Debit the customer savings account
                        $savingsAccount = new SavingsTransaction();
                        $savingsAccount->borrower_id = $loan->borrower_id;
                        $savingsAccount->savings_id = $savings->id;
                        $savingsAccount->transaction_type = 'debit';
                        $savingsAccount->transaction_amount = $loanSchedule->interest_repayment;
                        $savingsAccount->transaction_date = date('Y-m-d', strtotime(now()));
                        $savingsAccount->transaction_time  = date('h:i:s', strtotime(now()));
                        $savingsAccount->transaction_description = 'Interest Repayment for loan #' . $loan->loan_account_number;
                        // $savingsAccount->coa_id = $SavingGlMapping->control_gl;  // Credit the control GL account
                        $savingsAccount->balance =  $savingsbalance - $loanSchedule->interest_repayment;
                        $savingsAccount->debit = $loanSchedule->interest_repayment;
                        $savingsAccount->company_id = auth()->user()->company_id;
                        $savingsAccount->branch_id = auth()->user()->branch_id;
                        $savingsAccount->save();

                        //update the savings account balance
                        $savings->available_balance = $savingsbalance - $loanSchedule->interest_repayment;
                        $savings->ledger_balance =  $savingsbalance - $loanSchedule->interest_repayment;
                        $savings->save();

                        //Make A Journal Entry 
                        $chartOfAccountService = new ChartOfAccountService;
                        $narration = 'Interest Repayment for loan #' . $loan->loan_account_number;
                        //($amount, $debit_coa_id, $credit_coa_id, $narration, $date,  $category, $debit_link_id=null, $debit_link_type=null , $credit_link_id=null, $credit_link_type=null, $tax_rate=0)
                        $chartOfAccountService->addJournalEntry($loanSchedule->interest_repayment, $SavingGlMapping->control_gl, $LoanGlMapping->interest_receivable_gl, $narration, now(), 'Repayment', $savings->id, 'savings');


                        //create a repayment
                        $repayment = Repayment::create([
                            "schedule_id" => $loanSchedule->id,
                            "loan_id" => $loan->id,
                            "collection_date" => $request->repayment_collected_date,
                            "borrower_id" => $loan->borrower_id,
                            "collected_by" => $request->repayment_collector_id,
                            "description" => 'Loan Repayment for loan #' . $loan->loan_account_number,
                            "repayment_method" => $request->repayment_method_id,
                            "total_amount_paid" => convertFloat($loanSchedule->loan_amount + $loanSchedule->interest_repayment),
                            "branch_id" => auth()->user()->branch_id,
                            "company_id" => auth()->user()->company_id,
                            'status' => 'approved'
                        ]);
                    }
                } else {
                    return redirect("/loans/view_loan_details?loan_id=" . $loan->id)->with(["error" => "Repayment amount must at least cover the interest repayment!"]);
                }
            }


            //update schedule status, if all repayments for that schedule is fully paid
            if ($loanSchedule) {
                // Update schedule status if fully paid
                $allRepaymentsForThisSchedule = Repayment::where("schedule_id", $loanSchedule->id)->where('status', 'approved')->sum("total_amount_paid");
                if ($allRepaymentsForThisSchedule >= $loanSchedule->due_amount) {
                    $loanSchedule->status = "completed";
                    $loanSchedule->save();
                }
            }
        }

        //show success page without login outside the portal
        return redirect("/loans/view_loan_details?loan_id=" . $loan->id)->with(["success" => "Repayment made successfully!"]);
    }
}

<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Jobs\SendMailJob;
use App\Models\LoanApplication;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Scopes\CompanyScope;
use App\Services\MyBankStatementService;
use App\Services\SavingsStatementService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class BankStatementController extends Controller
{
    use ApiResponse;

    public function download(Request $request)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'account_number' => 'nullable|string',
        ]);

        $savings = $this->resolveSavings($borrower->id, $borrower->company_id, $request->query('account_number'));
        if (!$savings) {
            return $this->error('Savings account not found for this borrower.', 404);
        }

        $service = app(SavingsStatementService::class);
        $data = $service->buildStatementData($savings, $request->query('start_date'), $request->query('end_date'));
        $pdf = $service->renderPdf($data);

        $filename = 'bank_statement_' . $borrower->id . '_' . $savings->id . '_' . $request->query('start_date') . '_' . $request->query('end_date') . '.pdf';
        $path = 'statements/' . $filename;
        Storage::disk('public')->put($path, $pdf);

        return $this->success([
            'download_url' => $this->statementDownloadUrl($filename),
            'filename' => $filename,
        ], 'Bank statement generated successfully');
    }

    public function email(Request $request)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'account_number' => 'nullable|string',
            'email' => 'sometimes|required|email',
        ]);

        $savings = $this->resolveSavings($borrower->id, $borrower->company_id, $request->input('account_number'));
        if (!$savings) {
            return $this->error('Savings account not found for this borrower.', 404);
        }

        $service = app(SavingsStatementService::class);
        $data = $service->buildStatementData($savings, $request->input('start_date'), $request->input('end_date'));
        $pdf = $service->renderPdf($data);

        $filename = 'bank_statement_' . $borrower->id . '_' . $savings->id . '_' . $request->input('start_date') . '_' . $request->input('end_date') . '.pdf';
        $path = 'statements/' . $filename;
        Storage::disk('public')->put($path, $pdf);

        $absolutePath = storage_path('app/public/' . $path);

        $msg = 'Hello ' . ($borrower->first_name ?? 'Customer') . ',<br><br>';
        $msg .= 'Please find your bank statement attached to this email.<br><br>';
        $msg .= 'Thank you.';

        $email = $request->email ?? $borrower->email ?? 'eopeyemi.tv@gmail.com';
        $htmlContent = (string) view('emails.generic', ['msg' => $msg]);

        SendMailJob::dispatch(
            config('app.name') . ' - Bank Statement',
            $htmlContent,
            array_values(array_filter(array_map('trim', explode(',', $email)))),
            mailBccRecipients(),
            config('mail.from.address'),
            config('app.name'),
            [$absolutePath],
        );

        return $this->success([
            'email' => $borrower->email,
        ], 'Bank statement email sent successfully');
    }

    public function serve(string $filename)
    {
        $filename = basename($filename);
        if (!preg_match('/^bank_statement_[A-Za-z0-9_-]+_[A-Za-z0-9_-]+_\d{4}-\d{2}-\d{2}_\d{4}-\d{2}-\d{2}\.pdf$/', $filename)) {
            abort(404);
        }

        $path = 'statements/' . $filename;
        if (!Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return response(Storage::disk('public')->get($path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    private function statementDownloadUrl(string $filename): string
    {
        return URL::temporarySignedRoute(
            'api.bank-statement.file',
            now()->addDay(),
            ['filename' => $filename]
        );
    }

    // ─── MyBankStatement (external) API methods ───────────────────────────────

    public function getActiveBanks()
    {
        $result = app(MyBankStatementService::class)->getActiveBanks();

        if (!$result['ok']) {
            return $this->error($result['message'] ?? 'Failed to fetch banks', 502);
        }

        $banks = $result['data']['result'] ?? [];

        // Replace each MBS sortCode with the correct Paystack bank code so that
        // name inquiry (which calls Paystack) receives a code Paystack recognises.
        $paystackBanks = $this->getPaystackBankList();
        $banks = array_map(function (array $bank) use ($paystackBanks) {
            $resolved = $this->matchPaystackBank($paystackBanks, $bank['sortCode'] ?? '', $bank['name'] ?? '');
            if ($resolved) {
                $bank['sortCode'] = $resolved;
            }
            return $bank;
        }, $banks);

        return $this->success($banks, 'Banks retrieved successfully');
    }

    public function requestExternalStatement(Request $request)
    {
        $request->validate([
            'account_no'     => 'required|string|size:10',
            'bank_id'        => 'required|integer',
            'start_date'     => 'required|date_format:d-M-Y',
            'end_date'       => 'required|date_format:d-M-Y',
            'phone'          => 'required|string',
            'applicant_name' => 'required|string',
        ]);

        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $result = app(MyBankStatementService::class)->requestStatement(
            $request->input('account_no'),
            (int) $request->input('bank_id'),
            $request->input('start_date'),
            $request->input('end_date'),
            $request->input('phone'),
            $request->input('applicant_name'),
            (string) $borrower->id
        );

        Log::info('MBS requestStatement response', [
            'borrower_id' => $borrower->id,
            'account_no'  => $request->input('account_no'),
            'bank_id'     => $request->input('bank_id'),
            'ok'          => $result['ok'],
            'message'     => $result['message'] ?? null,
            'data'        => $result['data'] ?? null,
        ]);

        if (!$result['ok']) {
            return $this->error($result['message'] ?? 'Failed to request statement', 502);
        }

        $requestId = $result['data']['result'];

        // Save request_id to the loan application so the confirmation step can
        // use it for feedback polling without relying on the frontend to pass it back.
        $loanId = base64_decode($request->header('Loan-ID'));
        if ($loanId) {
            $loanApplication = LoanApplication::withoutGlobalScope(CompanyScope::class)
                ->where('id', $loanId)
                ->where('borrower_id', $borrower->id)
                ->first();

            if ($loanApplication) {
                $loanApplication->update([
                    'data' => array_merge($loanApplication->data ?? [], [
                        'mbs_request_id' => (int) $requestId,
                    ]),
                ]);
            }
        }

        return $this->success([
            'request_id' => $requestId,
        ], 'Statement request submitted successfully');
    }

    public function getFeedback($requestId)
    {
        $feedback = app(MyBankStatementService::class)->getFeedbackByRequestID((int) $requestId);

        if (!$feedback['ok']) {
            return $this->error($feedback['message'] ?? 'Failed to get feedback', 502);
        }

        return $this->success([
            'status'   => $feedback['data']['result']['status'] ?? 'Unknown',
            'feedback' => $feedback['data']['result']['feedback'] ?? '',
        ], 'Feedback retrieved successfully');
    }

    public function confirmExternalStatement(Request $request)
    {
        $request->validate([
            'ticket_no' => 'required|string',
            'password'  => 'required|string',
        ]);

        $result = app(MyBankStatementService::class)->confirmStatement(
            $request->input('ticket_no'),
            $request->input('password')
        );

        if (!$result['ok']) {
            return $this->error($result['message'] ?? 'Failed to confirm statement', 502);
        }

        return $this->success($result['data'] ?? [], 'Statement confirmed successfully');
    }

    public function fetchStatementJSON(Request $request)
    {
        $request->validate([
            'ticket_no'           => 'required|string',
            'password'            => 'required|string',
            'loan_application_id' => 'required|integer',
        ]);

        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $loanApplication = LoanApplication::withoutGlobalScope(CompanyScope::class)
            ->where('id', $request->input('loan_application_id'))
            ->where('borrower_id', $borrower->id)
            ->first();

        if (!$loanApplication) {
            return $this->error('Loan application not found', 404);
        }

        $result = app(MyBankStatementService::class)->getStatementJSONObject(
            $request->input('ticket_no'),
            $request->input('password')
        );

        if (!$result['ok']) {
            return $this->error($result['message'] ?? 'Failed to fetch statement', 502);
        }

        // result is base64-encoded JSON — decode both layers
        $raw = $result['data']['result'] ?? null;
        if (!$raw) {
            return $this->error('No statement data returned', 502);
        }

        $statementJson = base64_decode($raw, true);
        if ($statementJson === false) {
            $statementJson = $raw; // fallback: already a plain JSON string
        }

        $statement = json_decode($statementJson, true);
        if (!is_array($statement)) {
            return $this->error('Invalid statement format returned', 502);
        }

        // Map MBS Details to the format expected by BankStatementAnalyticsService
        $transactions = collect($statement['Details'] ?? [])->map(function ($row) {
            try {
                $date = Carbon::createFromFormat('n/j/Y', $row['PTransactionDate'])->format('Y-m-d');
            } catch (\Exception $e) {
                $date = $row['PTransactionDate'] ?? null;
            }

            return [
                'Date'      => $date,
                'Narration' => $row['PNarration'] ?? '',
                'Credit'    => (float) ($row['PCredit'] ?? 0),
                'Debit'     => (float) ($row['PDebit'] ?? 0),
                'Balance'   => (float) ($row['PBalance'] ?? 0),
            ];
        })->values()->all();

        // Save full statement to bank_statement_summary (for rules evaluation)
        // Save mapped transactions into data so memo generation uses them directly
        // instead of re-parsing the uploaded PDF via OpenAI
        $loanApplication->bank_statement_summary = $statement;
        $loanApplication->data = array_merge($loanApplication->data ?? [], [
            'bank_statement_transactions' => $transactions,
        ]);
        $loanApplication->save();

        return $this->success([
            'account_name'      => $statement['Name'] ?? null,
            'account_number'    => $statement['Nuban'] ?? null,
            'period'            => $statement['Period'] ?? null,
            'total_credit'      => $statement['TotalCredit'] ?? null,
            'total_debit'       => $statement['TotalDebit'] ?? null,
            'transaction_count' => count($transactions),
        ], 'Bank statement fetched and saved successfully');
    }

    public function downloadExternalStatement($ticketNo, $format)
    {
        $service = app(MyBankStatementService::class);

        if ($format === 'pdf') {
            $result = $service->getPDFStatement($ticketNo);
            if (!$result['ok']) {
                return $this->error($result['message'] ?? 'Failed to download PDF statement', 502);
            }
            $content = base64_decode($result['data']['result']);
            return response($content)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', "attachment; filename=\"BankStatement_{$ticketNo}.pdf\"");
        }

        if ($format === 'csv') {
            $result = $service->getCSVStatement($ticketNo);
            if (!$result['ok']) {
                return $this->error($result['message'] ?? 'Failed to download CSV statement', 502);
            }
            $content = base64_decode($result['data']['result']);
            return response($content)
                ->header('Content-Type', 'application/zip')
                ->header('Content-Disposition', "attachment; filename=\"BankStatement_{$ticketNo}.zip\"");
        }

        if ($format === 'json') {
            $result = $service->getJSONStatement($ticketNo);
            if (!$result['ok']) {
                return $this->error($result['message'] ?? 'Failed to download JSON statement', 502);
            }
            $content = base64_decode($result['data']['result']);
            return response($content)
                ->header('Content-Type', 'application/zip')
                ->header('Content-Disposition', "attachment; filename=\"BankStatement_{$ticketNo}.zip\"");
        }

        return $this->error('Invalid format. Use pdf, csv, or json.', 422);
    }

    public function nameInquiry(Request $request)
    {
        $request->validate([
            'account_number' => 'required|string|size:10',
            'bank_code'      => 'required|string',
        ]);

        $accountNumber   = $request->input('account_number');
        $bankCode        = $request->input('bank_code');
        $paystackCode    = $this->resolvePaystackBankCode($bankCode);

        if (!$paystackCode) {
            return $this->error('Invalid or unrecognised bank code', 422);
        }

        $response = Http::withToken(config('services.paystack.secret_key'))
            ->post('https://api.paystack.co/transferrecipient', [
                'type'           => 'nuban',
                'name'           => 'Anonymous',
                'account_number' => $accountNumber,
                'bank_code'      => $paystackCode,
                'currency'       => 'NGN',
            ]);

        $body = $response->json();

        Log::info('MBS name inquiry (Paystack transferrecipient)', [
            'account_number' => $accountNumber,
            'bank_code'      => $bankCode,
            'paystack_code'  => $paystackCode,
            'status_code'    => $response->status(),
            'response'       => $body,
        ]);

        if (!$response->successful() || !($body['status'] ?? false)) {
            return $this->error(
                $body['message'] ?? 'Name inquiry failed',
                502
            );
        }

        $details = $body['data']['details'] ?? [];

        return $this->success([
            'account_number' => $details['account_number'] ?? $accountNumber,
            'account_name'   => $details['account_name'] ?? null,
            'bank_code'      => $bankCode,
        ], $body['message'] ?? 'Account number resolved');
    }

    private function resolvePaystackBankCode(string $bankCode): ?string
    {
        $resolved = $this->matchPaystackBank($this->getPaystackBankList(), $bankCode, '');
        return $resolved ?? ($bankCode ?: null);
    }

    /**
     * Fetch and cache Paystack's full bank list for 24 hours.
     */
    private function getPaystackBankList(): array
    {
        return Cache::remember('paystack_bank_list', 86400, function () {
            $response = Http::withToken(config('services.paystack.secret_key'))
                ->get('https://api.paystack.co/bank', ['country' => 'nigeria', 'perPage' => 200]);
            return $response->json()['data'] ?? [];
        });
    }

    /**
     * Match a Paystack bank entry by code (exact / longcode) then by bank name.
     * Returns the Paystack bank code on success, null if nothing matched.
     */
    private function matchPaystackBank(array $paystackBanks, string $code, string $name): ?string
    {
        // 1. Exact code / longcode match
        foreach ($paystackBanks as $bank) {
            $pCode     = (string) ($bank['code'] ?? '');
            $pLongcode = (string) ($bank['longcode'] ?? '');
            if ($pCode === $code || $pLongcode === $code) {
                return $pCode;
            }
        }

        // 2. Name-based match (used when code doesn't align — e.g. Kuda "00211" vs "50211")
        if ($name !== '') {
            $needle = $this->normalizeBankName($name);
            foreach ($paystackBanks as $bank) {
                if ($this->normalizeBankName((string) ($bank['name'] ?? '')) === $needle) {
                    return (string) $bank['code'];
                }
            }

            // Partial: one name contains the other
            foreach ($paystackBanks as $bank) {
                $haystack = $this->normalizeBankName((string) ($bank['name'] ?? ''));
                if ($haystack !== '' && (str_contains($haystack, $needle) || str_contains($needle, $haystack))) {
                    return (string) $bank['code'];
                }
            }
        }

        return null;
    }

    /**
     * Strip common suffixes so "Kuda Bank" and "Kuda MFB" both normalise to "kuda".
     */
    private function normalizeBankName(string $name): string
    {
        $name = strtolower(trim($name));
        foreach (['microfinance bank', 'microfinance', 'mfb', 'mf b', ' bank', ' limited', ' plc', ' ng'] as $suffix) {
            if (str_ends_with($name, $suffix)) {
                $name = rtrim(substr($name, 0, -strlen($suffix)));
            }
        }
        return trim($name);
    }

    // ──────────────────────────────────────────────────────────────────────────

    private function resolveSavings(int $borrowerId, int $companyId, ?string $accountNumber): ?Savings
    {
        $query = Savings::withoutGlobalScope(CompanyScope::class)
            ->where('borrower_id', $borrowerId)
            ->where('company_id', $companyId);

        if ($accountNumber) {
            $query->where('account_number', $accountNumber);
        }

        return $query->first();
    }
}

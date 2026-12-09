<?php

namespace App\Http\Controllers;

use App\Models\LoanFile;
use App\Models\Savings;
use App\Services\FileUploadService;
use App\Services\MyBankStatementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MyBankStatementController extends Controller
{
    private MyBankStatementService $service;

    public function __construct(MyBankStatementService $service)
    {
        $this->service = $service;
    }

    public function showRequestForm(Request $request, $savingsId)
    {
        $savings = Savings::with('borrower')->findOrFail($savingsId);
        $borrower = $savings->borrower;

        $banks = $this->service->getActiveBanks();
        $bankList = $banks['ok'] ? ($banks['data']['result'] ?? []) : [];

        return view('bank_statement.request', [
            'savings_id'          => $savingsId,
            'loan_application_id' => $request->query('loan_application_id'),
            'savings'             => $savings,
            'borrower'            => $borrower,
            'banks'               => $bankList,
        ]);
    }

    public function requestStatement(Request $request)
    {
        $request->validate([
            'account_no'          => 'required|string|size:10',
            'bank_id'             => 'required|integer',
            'start_date'          => 'required|date_format:d-M-Y',
            'end_date'            => 'required|date_format:d-M-Y',
            'phone'               => 'required|string',
            'applicant_name'      => 'required|string',
            'savings_id'          => 'required',
            'loan_application_id' => 'nullable|integer',
        ]);

        $result = $this->service->requestStatement(
            $request->input('account_no'),
            (int) $request->input('bank_id'),
            $request->input('start_date'),
            $request->input('end_date'),
            $request->input('phone'),
            $request->input('applicant_name'),
            (string) $request->input('savings_id', '')
        );

        if (!$result['ok']) {
            return redirect()->back()
                ->withInput()
                ->with('error', $result['message'] ?? 'Failed to request statement.');
        }

        $requestId = $result['data']['result'];

        $params = ['requestId' => $requestId];
        if ($request->filled('loan_application_id')) {
            $params['loan_application_id'] = $request->input('loan_application_id');
        }

        return redirect()->route('bank-statement.status', $params)
            ->with('success', 'Statement request submitted successfully. Request ID: ' . $requestId);
    }

    public function checkStatus(Request $request, $requestId)
    {
        $feedback = $this->service->getFeedbackByRequestID((int) $requestId);

        return view('bank_statement.status', [
            'requestId'          => $requestId,
            'loan_application_id' => $request->query('loan_application_id'),
            'feedback'           => $feedback['ok'] ? ($feedback['data']['result'] ?? null) : null,
            'error'              => !$feedback['ok'] ? $feedback['message'] : null,
        ]);
    }

    public function getFeedback($requestId)
    {
        $feedback = $this->service->getFeedbackByRequestID((int) $requestId);

        if (!$feedback['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $feedback['message'],
            ]);
        }

        return response()->json([
            'ok' => true,
            'status' => $feedback['data']['result']['status'] ?? 'Unknown',
            'feedback' => $feedback['data']['result']['feedback'] ?? '',
        ]);
    }

    public function confirmStatement(Request $request)
    {
        $request->validate([
            'ticket_no' => 'required|string',
            'password' => 'required|string',
            'request_id' => 'required',
        ]);

        $result = $this->service->confirmStatement(
            $request->input('ticket_no'),
            $request->input('password')
        );

        if (!$result['ok']) {
            return redirect()->back()
                ->withInput()
                ->with('error', $result['message'] ?? 'Failed to confirm statement.');
        }

        $params = ['requestId' => $request->input('request_id')];
        if ($request->filled('loan_application_id')) {
            $params['loan_application_id'] = $request->input('loan_application_id');
        }

        return redirect()->route('bank-statement.status', $params)
            ->with('success', 'Statement confirmed successfully. Please wait for processing then download.');
    }

    public function downloadStatement(Request $request, $ticketNo, $format)
    {
        $loanApplicationId = $request->query('loan_application_id');

        if ($format === 'pdf') {
            $result = $this->service->getPDFStatement($ticketNo);
            if (!$result['ok']) {
                return back()->with('error', $result['message'] ?? 'Failed to download PDF statement.');
            }
            $content = base64_decode($result['data']['result']);

            if ($loanApplicationId) {
                $path = 'loan_docs/' . $loanApplicationId . '/mbs_bank_statement.pdf';
                $path = app(FileUploadService::class)->put($path, $content);

                LoanFile::updateOrCreate(
                    ['loan_id' => $loanApplicationId, 'field_key' => 'bank_statement'],
                    ['file' => $path]
                );
            }

            return response($content)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', "attachment; filename=\"BankStatement_{$ticketNo}.pdf\"");
        }

        if ($format === 'csv') {
            $result = $this->service->getCSVStatement($ticketNo);
            if (!$result['ok']) {
                return back()->with('error', $result['message'] ?? 'Failed to download CSV statement.');
            }
            $content = base64_decode($result['data']['result']);
            return response($content)
                ->header('Content-Type', 'application/zip')
                ->header('Content-Disposition', "attachment; filename=\"BankStatement_{$ticketNo}.zip\"");
        }

        if ($format === 'json') {
            $result = $this->service->getJSONStatement($ticketNo);
            if (!$result['ok']) {
                return back()->with('error', $result['message'] ?? 'Failed to download JSON statement.');
            }
            $content = base64_decode($result['data']['result']);
            return response($content)
                ->header('Content-Type', 'application/zip')
                ->header('Content-Disposition', "attachment; filename=\"BankStatement_{$ticketNo}.zip\"");
        }

        return back()->with('error', 'Invalid format specified.');
    }

    public function getActiveBanks()
    {
        $result = $this->service->getActiveBanks();

        if (!$result['ok']) {
            return response()->json(['ok' => false, 'message' => $result['message']]);
        }

        return response()->json([
            'ok' => true,
            'banks' => $result['data']['result'] ?? [],
        ]);
    }
}

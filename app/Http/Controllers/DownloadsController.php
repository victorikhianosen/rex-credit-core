<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Repayment;
use App\Models\Schedule;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DownloadsController extends Controller
{
    public function download_loan_statement(Request $request) {
        $startFrom = Carbon::parse($request->statement_from_date)->startOfDay();
        $endDate = Carbon::parse($request->statement_to_date)->endOfDay();
        $order = $request->statement_order === 'desc' ? 'desc' : 'asc';
        $loan = Loan::with(["borrower"])->where("id", $request->input('loan_id'))->firstOrFail();
        $loanRepayments = Repayment::where('loan_id', $loan->id)->whereBetween("created_at", [$startFrom, $endDate])->orderBy("id", $order)->get();
        $pdf = Pdf::loadView('pdf.loan_statement', [
            'data' => $loanRepayments,
            'loan' => $loan
        ]);
        return $pdf->download($loan->borrower->first_name.'-'.$loan->borrower->last_name.'-Loan-Statement-'.$loan->id.'.pdf');
    }
}

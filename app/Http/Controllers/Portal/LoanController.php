<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\PortalException;
use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\Repayment;
use App\Models\Schedule;
use App\Services\Baas\BaasGateway;
use App\Services\DirectDebit\MandateService;
use App\Services\Portal\CardPaymentService;
use App\Services\Portal\PortalLoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/** Loans the customer has been given: balance, schedule, repayments, paying the next installment. */
class LoanController extends Controller
{
    public function __construct(private PortalLoanService $loans) {}

    public function index(): View
    {
        return view('portal.loans.index', [
            'loans' => Loan::with('application')->where('borrower_id', auth()->id())->latest('id')->get(),
        ]);
    }

    public function show(int $id, CardPaymentService $cards, MandateService $mandates, BaasGateway $baas): View|RedirectResponse
    {
        try {
            $loan = $this->loans->mine(auth()->user(), $id);
        } catch (PortalException $e) {
            return redirect()->route('portal.loans.index')->withErrors([$e->field => $e->getMessage()]);
        }

        $next = $this->loans->nextInstallment($loan);
        $wallet = $this->loans->wallet($loan);
        $outstanding = $next ? $this->loans->outstanding($next) : 0;

        return view('portal.loans.show', [
            'loan' => $loan,
            'wallet' => $wallet,
            'cardAvailable' => $cards->available(),
            // What the wallet is short of for the next installment: a sensible card amount.
            'suggested' => $next && $wallet ? max(0, round($outstanding - max(0, (float) $wallet->available_balance), 2)) : 0,
            'autoDebitAvailable' => $mandates->available(),
            'mandate' => $mandates->available() ? $mandates->openFor($loan) : null,
            'banks' => $mandates->available() ? collect($baas->banks())->sortBy('name')->values()->all() : [],
            'schedules' => Schedule::where('loan_id', $loan->id)->orderBy('repayment_date')->get(),
            'repayments' => Repayment::where('loan_id', $loan->id)->where('status', 'approved')->latest('collection_date')->get(),
            'next' => $next,
            'nextOutstanding' => $next ? $this->loans->outstanding($next) : 0,
            'nextOnHold' => $next ? $this->loans->isOnHold($next) : false,
        ]);
    }

    public function pay(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'string'],
            'amount' => ['nullable', 'numeric', 'min:1'],
        ]);

        try {
            $loan = $this->loans->mine(auth()->user(), $id);
        } catch (PortalException $e) {
            return redirect()->route('portal.loans.index')->withErrors([$e->field => $e->getMessage()]);
        }

        $borrower = auth()->user();
        if (empty($borrower->pin)) {
            return back()->withErrors(['pin' => 'No transfer PIN set. Please set up your PIN first.']);
        }
        if (! Hash::check($data['pin'], $borrower->pin)) {
            return back()->withErrors(['pin' => 'Invalid PIN. Please try again.']);
        }

        $result = $this->loans->pay(auth()->user(), $loan, isset($data['amount']) ? (float) $data['amount'] : null);

        return $result['ok'] ? back()->with('status', $result['message']) : back()->withErrors(['loan' => $result['message']]);
    }
}

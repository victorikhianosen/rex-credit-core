<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\PortalException;
use App\Http\Controllers\Controller;
use App\Models\AutoDebitMandate;
use App\Services\DirectDebit\MandateService;
use App\Services\Portal\CardPaymentService;
use App\Services\Portal\PortalLoanService;
use App\Services\Portal\WalletFundingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Putting money into the wallet that repays a loan: by card, or by setting up an auto-debit on a bank account. */
class PaymentController extends Controller
{
    public function __construct(private PortalLoanService $loans) {}

    // ── card ─────────────────────────────────────────────────────────────────

    public function card(Request $request, int $id, CardPaymentService $cards): RedirectResponse
    {
        $data = $request->validate(['amount' => 'required|numeric|min:1']);

        try {
            $loan = $this->loans->mine(auth()->user(), $id);
            $started = $cards->start(auth()->user(), $loan, (float) $data['amount'], route('portal.payments.callback'));
        } catch (PortalException $e) {
            return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
        }

        return redirect()->away($started['url']);
    }

    /** Where Paystack sends the customer back. Nothing is credited on the strength of this request alone. */
    public function callback(Request $request, CardPaymentService $cards): RedirectResponse
    {
        $payment = $cards->find((string) $request->query('reference', $request->query('trxref')));
        if (! $payment || (int) $payment->borrower_id !== (int) auth()->id()) {
            return redirect()->route('portal.loans.index')->withErrors(['loan' => 'We could not find that payment.']);
        }

        $payment = $cards->settle($payment);
        $back = $payment->loan_id ? route('portal.loans.show', $payment->loan_id) : route('portal.loans.index');

        return match (true) {
            $payment->status === 'completed' && $payment->wallet_credited_at => redirect($back)->with('status', $this->afterCredit($payment)),
            $payment->status === 'completed' => redirect($back)->with('status', 'Payment received. It is being added to your wallet and will show shortly.'),
            in_array($payment->status, ['failed', 'abandoned'], true) => redirect($back)->withErrors(['loan' => 'The card payment did not go through. You have not been charged' . ($payment->failure_reason ? " ({$payment->failure_reason})" : '') . '.']),
            default => redirect($back)->with('status', 'We are confirming your payment. Check back in a moment.'),
        };
    }

    /** The wallet now holds the money; if the next installment can be paid from it, pay it now. */
    private function afterCredit($payment): string
    {
        $message = 'Payment received. Your wallet has been credited.';

        if ($payment->loan_id) {
            $loan = $this->loans->mine(auth()->user(), (int) $payment->loan_id);
            $paid = $this->loans->payNext(auth()->user(), $loan);
            $message .= $paid['ok'] ? ' Your installment has been paid.' : ' It is used for your installment on its due date.';
        }

        return $message;
    }

    // ── auto-debit ───────────────────────────────────────────────────────────

    public function setUpAutoDebit(Request $request, int $id, MandateService $mandates): RedirectResponse
    {
        $data = $request->validate([
            'bank_code' => 'required|string|max:10',
            'account_number' => 'required|digits:10',
            'consent' => 'accepted',
        ], ['consent.accepted' => 'Confirm that you allow Rex Credit to debit this account.']);

        try {
            $loan = $this->loans->mine(auth()->user(), $id);
            $mandates->request(auth()->user(), $loan, $data['bank_code'], $data['account_number']);
        } catch (PortalException $e) {
            return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
        }

        return back()->with('status', 'Auto-debit requested. Approve it with your bank, then check its status here.');
    }

    public function refreshAutoDebit(int $mandate, MandateService $mandates): RedirectResponse
    {
        $record = $this->mandate($mandate);
        $record = $mandates->refresh($record);

        return back()->with('status', match ($record->status) {
            'active' => 'Auto-debit is active.',
            'failed' => 'Your bank did not authorise the auto-debit. You can set it up again.',
            default => 'Still waiting for your bank to approve it.',
        });
    }

    public function cancelAutoDebit(int $mandate, MandateService $mandates): RedirectResponse
    {
        $mandates->cancel($this->mandate($mandate));

        return back()->with('status', 'Auto-debit cancelled.');
    }

    private function mandate(int $id): AutoDebitMandate
    {
        return AutoDebitMandate::where('id', $id)->where('borrower_id', auth()->id())->firstOrFail();
    }
}

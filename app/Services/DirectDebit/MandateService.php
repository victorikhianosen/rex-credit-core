<?php

namespace App\Services\DirectDebit;

use App\Exceptions\PortalException;
use App\Models\Borrower;
use App\Models\AutoDebitMandate;
use App\Models\Loan;
use App\Services\Baas\BaasGateway;
use App\Services\Baas\Exceptions\BaasException;
use App\Services\Portal\PortalLoanService;
use Illuminate\Support\Str;

/** A customer's standing permission for RexCredit to debit their bank account towards a loan. */
class MandateService
{
    public function __construct(
        private DirectDebitProvider $provider,
        private BaasGateway $baas,
        private PortalLoanService $loans,
    ) {}

    public function available(): bool
    {
        return $this->provider->available();
    }

    /** The mandate that is open (waiting to be authorised, or active) for a loan. */
    public function openFor(Loan $loan): ?AutoDebitMandate
    {
        return AutoDebitMandate::withoutGlobalScopes()
            ->where('loan_id', $loan->id)->whereIn('status', [DirectDebitProvider::PENDING_AUTHORIZATION, DirectDebitProvider::ACTIVE])
            ->latest('id')->first();
    }

    public function request(Borrower $borrower, Loan $loan, string $bankCode, string $accountNumber): AutoDebitMandate
    {
        if (! $this->available()) {
            throw new PortalException('Auto-debit is not available yet.', 'account_number');
        }
        if ($this->openFor($loan)) {
            throw new PortalException('This loan already has an auto-debit. Cancel it first to set up another.', 'account_number');
        }

        $wallet = $this->loans->wallet($loan);
        if (! $wallet) {
            throw new PortalException('We could not find the account for this loan.', 'account_number');
        }

        // The bank account must belong to the customer: the name on it has to share a name with theirs.
        try {
            $resolved = $this->baas->nameEnquiry($accountNumber, $bankCode);
        } catch (BaasException) {
            throw new PortalException('We could not check that bank account. Check the number and bank and try again.', 'account_number');
        }
        $accountName = trim((string) ($resolved['account_name'] ?? ''));
        if ($accountName === '' || ! $this->namesOverlap($accountName, $borrower)) {
            throw new PortalException('The name on that account does not match yours. Use an account in your own name.', 'account_number');
        }

        $ends = $loan->maturity_date ? \Illuminate\Support\Carbon::parse($loan->maturity_date)->addMonths(2) : now()->addYears(2);
        $starts = now()->toDateString();
        $reference = 'DDM-' . strtoupper(Str::random(12));

        $result = $this->provider->createMandate([
            'reference' => $reference,
            'account_number' => $accountNumber,
            'bank_code' => $bankCode,
            'account_name' => $accountName,
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'max_amount' => number_format((float) $loan->total_outstanding_amount, 2, '.', ''),
            'starts_on' => $starts,
            'ends_on' => $ends->toDateString(),
        ]);

        return AutoDebitMandate::create([
            'company_id' => $borrower->company_id,
            'borrower_id' => $borrower->id,
            'savings_id' => $wallet->id,
            'loan_id' => $loan->id,
            'provider' => $this->provider->name(),
            'provider_mandate_id' => $result['mandate_id'],
            'status' => $result['status'],
            'bank_code' => $bankCode,
            'account_number' => $accountNumber,
            'account_name' => $accountName,
            'max_amount' => number_format((float) $loan->total_outstanding_amount, 2, '.', ''),
            'starts_on' => $starts,
            'ends_on' => $ends->toDateString(),
            'instructions' => $result['instructions'] ?? null,
            'authorization_url' => $result['authorization_url'] ?? null,
        ]);
    }

    /** Asks the scheme where the authorisation stands. */
    public function refresh(AutoDebitMandate $mandate): AutoDebitMandate
    {
        if ($mandate->status !== DirectDebitProvider::PENDING_AUTHORIZATION || ! $mandate->provider_mandate_id) {
            return $mandate;
        }

        $status = $this->provider->mandateStatus($mandate->provider_mandate_id);
        if ($status !== $mandate->status) {
            $mandate->update(['status' => $status, 'failure_reason' => $status === DirectDebitProvider::FAILED ? 'The bank did not authorise the mandate.' : null]);
        }

        return $mandate;
    }

    public function cancel(AutoDebitMandate $mandate): AutoDebitMandate
    {
        if (in_array($mandate->status, [DirectDebitProvider::CANCELLED, DirectDebitProvider::FAILED], true)) {
            return $mandate;
        }

        if ($mandate->provider_mandate_id) {
            $this->provider->cancelMandate($mandate->provider_mandate_id);
        }
        $mandate->update(['status' => DirectDebitProvider::CANCELLED]);

        return $mandate;
    }

    private function namesOverlap(string $accountName, Borrower $borrower): bool
    {
        $tokens = fn (string $s) => array_values(array_filter(preg_split('/[^a-z]+/', strtolower($s)), fn ($t) => strlen($t) > 2));
        $theirs = array_merge($tokens((string) $borrower->first_name), $tokens((string) $borrower->last_name), $tokens((string) $borrower->displayName()));

        return count(array_intersect($tokens($accountName), $theirs)) > 0;
    }
}

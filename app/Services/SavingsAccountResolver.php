<?php

namespace App\Services;

use App\Exceptions\MultipleSavingsAccountsException;
use App\Exceptions\NoSavingsAccountException;
use App\Exceptions\SavingsAccountNotFoundException;
use App\Models\FixedDeposit;
use App\Models\Savings;

class SavingsAccountResolver
{
    /**
     * Resolve which savings account to use for a money-movement operation.
     *
     * Rules (in order):
     *   1. $accountNumber provided → look it up directly for this borrower;
     *      throw SavingsAccountNotFoundException if not found or inactive.
     *   2. No $accountNumber, 0 active accounts → throw NoSavingsAccountException.
     *   3. No $accountNumber, exactly 1 active account → return it (auto-select).
     *   4. No $accountNumber, >1 active accounts → throw MultipleSavingsAccountsException;
     *      the caller must surface account_number from the user and retry.
     */
    public function resolve(int $borrowerId, ?string $accountNumber = null): Savings
    {
        if ($accountNumber !== null && $accountNumber !== '') {
            $account = Savings::where('borrower_id', $borrowerId)
                ->where('account_number', $accountNumber)
                ->where('status', 'active')
                ->first();

            if (!$account) {
                throw new SavingsAccountNotFoundException($borrowerId, $accountNumber);
            }

            return $account;
        }

        $accounts = Savings::where('borrower_id', $borrowerId)
            ->where('status', 'active')
            ->get();

        if ($accounts->isEmpty()) {
            throw new NoSavingsAccountException($borrowerId);
        }

        if ($accounts->count() === 1) {
            return $accounts->first();
        }

        throw new MultipleSavingsAccountsException($borrowerId, $accounts);
    }

    /**
     * The customer's default account: the first active one opened for them.
     */
    public function defaultFor(int $borrowerId): ?Savings
    {
        return Savings::where('borrower_id', $borrowerId)
            ->where('status', 'active')
            ->orderBy('id')
            ->first();
    }

    /**
     * Resolve the savings account a fixed deposit / target savings plan settles against.
     *
     * The account recorded on the plan at booking wins, because that is the account the
     * money actually came out of — the customer chose it once and should not have to
     * name it again to top up, withdraw or terminate, and operations should not have to
     * guess it at approval time.
     *
     * $accountNumber is only an override for plans booked before the funding account was
     * recorded; passing one for a plan that has a funding account does not redirect the
     * payout. Legacy plans fall through to the ordinary borrower-level rules, so a
     * customer with a single account is still handled without any input at all.
     */
    public function resolveForPlan(FixedDeposit $plan, ?string $accountNumber = null): Savings
    {
        $funding = $plan->resolveFundingSavings();

        if ($funding) {
            return $funding;
        }

        return $this->resolve((int) $plan->owner_id, $accountNumber);
    }
}

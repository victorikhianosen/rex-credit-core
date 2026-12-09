<?php

namespace App\Services\DirectDebit;

use App\Models\Borrower;
use App\Models\AutoDebitCollection;
use App\Models\AutoDebitMandate;
use App\Models\Loan;
use App\Models\Savings;
use App\Models\Schedule;
use App\Scopes\CompanyScope;
use App\Services\Portal\PortalLoanService;
use App\Services\Portal\WalletFundingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Collects from customers' bank accounts what their wallet is short of, so end of day can take the installment
 * from the wallet as usual. A collection is requested, then reports back; success credits the wallet.
 *
 * It only asks for the shortfall: money already in the wallet is never debited from the bank twice.
 */
class CollectionService
{
    public function __construct(
        private DirectDebitProvider $provider,
        private WalletFundingService $wallet,
        private PortalLoanService $loans,
    ) {}

    /**
     * Requests a collection for every active mandate whose next installment is due and not covered by the wallet.
     *
     * @return int how many collections were requested
     */
    public function requestDue(): int
    {
        if (! $this->provider->available()) {
            return 0;
        }

        $requested = 0;
        $mandates = AutoDebitMandate::withoutGlobalScopes()->where('status', DirectDebitProvider::ACTIVE)->get();

        foreach ($mandates as $mandate) {
            try {
                $requested += $this->requestFor($mandate) ? 1 : 0;
            } catch (\Throwable $e) {
                Log::error('Direct debit: collection could not be requested', ['mandate' => $mandate->id, 'error' => $e->getMessage()]);
            }
        }

        return $requested;
    }

    private function requestFor(AutoDebitMandate $mandate): bool
    {
        $loan = Loan::withoutGlobalScopes()->find($mandate->loan_id);
        $wallet = Savings::withoutGlobalScope(CompanyScope::class)->find($mandate->savings_id);
        if (! $loan || ! $wallet) {
            return false;
        }

        $today = (string) business_date($loan->company_id);
        $schedule = Schedule::withoutGlobalScopes()->where('loan_id', $loan->id)->where('status', 'pending')
            ->whereDate('repayment_date', '<=', $today)->orderBy('repayment_date')->first();
        if (! $schedule) {
            return false;
        }

        // When end of day found the wallet short it put the shortfall on hold, which shows as a negative available
        // balance: that is exactly what is missing. Otherwise the missing part is the installment less the wallet.
        $available = (float) $wallet->available_balance;
        $shortfall = $this->loans->isOnHold($schedule)
            ? round(max(0.0, -$available), 2)
            : round(max(0.0, $this->loans->outstanding($schedule) - $available), 2);
        if ($shortfall <= 0) {
            return false;
        }
        $shortfall = min($shortfall, (float) $mandate->max_amount);

        $existing = AutoDebitCollection::withoutGlobalScopes()->where('schedule_id', $schedule->id)->orderByDesc('attempt')->get();
        if ($existing->contains('status', 'pending')) {
            return false; // one in flight for this installment
        }
        if ($existing->contains('status', 'success') && $existing->first()->wallet_credited_at) {
            return false; // already collected for it
        }
        if ($existing->whereIn('status', ['failed'])->count() >= (int) config('directdebit.max_attempts')) {
            return false;
        }
        if ($existing->first()?->created_at?->isToday()) {
            return false; // at most one try a day
        }

        $attempt = ($existing->max('attempt') ?? 0) + 1;
        $collection = AutoDebitCollection::create([
            'company_id' => $mandate->company_id,
            'mandate_id' => $mandate->id,
            'loan_id' => $loan->id,
            'schedule_id' => $schedule->id,
            'attempt' => $attempt,
            'reference' => sprintf('DD-%d-%d-%d', $mandate->id, $schedule->id, $attempt),
            'amount' => number_format($shortfall, 2, '.', ''),
            'status' => DirectDebitProvider::COLLECTION_PENDING,
        ]);

        $result = $this->provider->collect((string) $mandate->provider_mandate_id, (string) $collection->amount, $collection->reference);
        $this->apply($collection, $result);

        return true;
    }

    /** Asks the scheme about every collection still waiting. */
    public function sweepPending(): int
    {
        $done = 0;

        foreach (AutoDebitCollection::withoutGlobalScopes()->where('status', DirectDebitProvider::COLLECTION_PENDING)->get() as $collection) {
            try {
                $this->apply($collection, $this->provider->collectionStatus($collection->reference));
                $done++;
            } catch (\Throwable $e) {
                Log::error('Direct debit: collection status failed', ['reference' => $collection->reference, 'error' => $e->getMessage()]);
            }
        }

        // A collection the scheme said yes to whose wallet credit has not landed is finished here.
        foreach (AutoDebitCollection::withoutGlobalScopes()->where('status', DirectDebitProvider::COLLECTION_SUCCESS)->whereNull('wallet_credited_at')->get() as $collection) {
            $this->credit($collection);
        }

        return $done;
    }

    private function apply(AutoDebitCollection $collection, array $result): void
    {
        if ($result['status'] === DirectDebitProvider::COLLECTION_PENDING) {
            return;
        }

        $collection->update([
            'status' => $result['status'],
            'provider_reference' => $result['provider_reference'] ?? null,
            'failure_reason' => $result['status'] === DirectDebitProvider::COLLECTION_FAILED ? ($result['reason'] ?? 'Not collected') : null,
        ]);

        if ($result['status'] === DirectDebitProvider::COLLECTION_SUCCESS) {
            $this->credit($collection);
        }
    }

    private function credit(AutoDebitCollection $collection): void
    {
        $lock = Cache::lock('direct-debit-credit:' . $collection->reference, 60);
        if (! $lock->get()) {
            return;
        }

        try {
            $collection->refresh();
            if ($collection->wallet_credited_at) {
                return;
            }

            $mandate = AutoDebitMandate::withoutGlobalScopes()->find($collection->mandate_id);
            $savings = Savings::withoutGlobalScope(CompanyScope::class)->find($mandate->savings_id);
            $payer = Borrower::withoutGlobalScope(CompanyScope::class)->find($mandate->borrower_id)?->displayName();

            $result = $this->wallet->credit($savings, 'DD-' . $collection->reference, (string) $collection->amount, 'DIRECT DEBIT', 'Auto-debit ' . $collection->reference, $payer);

            if ($result['outcome'] === WalletFundingService::CREDITED) {
                $collection->update(['wallet_credited_at' => now()]);
            }
        } finally {
            $lock->release();
        }
    }
}

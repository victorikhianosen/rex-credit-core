<?php

namespace App\Services\SavingsSubAccounts;

use App\Models\Savings;
use App\Models\SavingsSubAccount;
use App\Models\Terminal;
use App\Services\AccountNumberMinterService;
use Illuminate\Support\Facades\DB;

/**
 * Plain concrete class, no interface — matching this repo's own existing
 * precedent (App\Services\SavingsAccountService, called directly from
 * BusinessController). Deliberately NOT named a "LedgerGateway": nothing
 * here posts a ledger entry or touches total_received. Canonical ledger
 * ownership (creation via minting for the mobile/API path,
 * receiveExternalCredit(), the balance guard) lives in rexmobileapp's
 * App\Services\SavingsSubAccounts\SavingsSubAccountLedgerGateway — see
 * that class and the savings_sub_accounts migration's own docblock. This
 * service exists only for rexcore's admin-side row lifecycle: creating an
 * unassigned sub-account, assigning/detaching it to/from a terminal, and
 * importing legacy rows with their own already-issued account numbers.
 */
class SavingsSubAccountAdminService
{
    /**
     * Highest savings_sub_account number reserved for legacy (Mifos-era) virtual
     * accounts — the same reservation migration
     * 2026_08_27_000005_advance_savings_sub_account_sequence_cursor applies.
     */
    public const LEGACY_RESERVED_THROUGH = 9973000499;

    public function __construct(private AccountNumberMinterService $minter) {}

    /**
     * Mints a fresh number — the "new/future accounts" path, distinct from
     * createFromImport()'s raw-number reuse. No terminal at creation time;
     * assign one afterward via assignToTerminal().
     */
    public function createUnassignedSubAccount(Savings $parent, array $identity): SavingsSubAccount
    {
        return SavingsSubAccount::create([
            'company_id' => $parent->company_id,
            'business_id' => $parent->business_id,
            'parent_savings_id' => $parent->id,
            'borrower_id' => $parent->borrower_id,
            'terminal_id' => null,
            'account_number' => $this->minter->mint('savings_sub_account'),
            'account_name' => $identity['account_name'],
            'label' => $identity['label'] ?? null,
            'status' => 'active',
            'total_received' => 0,
        ]);
    }

    /**
     * Import path for a legacy terminal that never had a sub-account of its
     * own (it settled straight into the merchant's main account): mints a
     * fresh savings_sub_account number and binds it to the terminal in one
     * step. $identity carries account_name, and optionally label, business_id
     * and status, exactly like createFromImport().
     *
     * @throws \RuntimeException SUB_ACCOUNT_ALREADY_EXISTS|SEQUENCE_CURSOR_INSIDE_LEGACY_RANGE
     */
    public function createMintedForTerminal(Savings $parent, Terminal $terminal, array $identity): SavingsSubAccount
    {
        if (SavingsSubAccount::where('terminal_id', $terminal->id)->exists()) {
            throw new \RuntimeException('SUB_ACCOUNT_ALREADY_EXISTS');
        }

        // Legacy virtual-account numbers occupy the bottom of this same range and
        // are not in any rexcore table, so mint() cannot see them. Never mint while
        // the cursor still points inside the reserved block — a corrupted or reset
        // cursor would otherwise hand a legacy merchant's live number to a new
        // terminal.
        if ((int) $this->minter->peek('savings_sub_account') <= self::LEGACY_RESERVED_THROUGH) {
            throw new \RuntimeException('SEQUENCE_CURSOR_INSIDE_LEGACY_RANGE');
        }

        return SavingsSubAccount::create([
            'company_id' => $parent->company_id,
            'business_id' => $identity['business_id'] ?? $parent->business_id,
            'parent_savings_id' => $parent->id,
            'borrower_id' => $parent->borrower_id,
            'terminal_id' => $terminal->id,
            'account_number' => $this->minter->mint('savings_sub_account'),
            'account_name' => $identity['account_name'],
            'label' => $identity['label'] ?? null,
            'status' => $identity['status'] ?? 'active',
            'total_received' => 0,
        ]);
    }

    /**
     * Guarantees a terminal that was just put on a business has a working
     * sub-account under that business's parent savings. Idempotent:
     *  - already has one under this parent → returned untouched;
     *  - has one under a different business/parent (reassignment) → detached first;
     *  - the business has a free (unassigned) sub-account → reused;
     *  - otherwise a fresh number is minted.
     *
     * Call after the terminal row carries the new business_id.
     *
     * @throws \RuntimeException SEQUENCE_CURSOR_INSIDE_LEGACY_RANGE|TERMINAL_ALREADY_ASSIGNED|TERMINAL_BUSINESS_MISMATCH
     */
    public function ensureForTerminal(Savings $parent, Terminal $terminal, string $accountName): SavingsSubAccount
    {
        return DB::transaction(function () use ($parent, $terminal, $accountName) {
            $existing = SavingsSubAccount::where('terminal_id', $terminal->id)->lockForUpdate()->first();

            if ($existing) {
                if ((int) $existing->parent_savings_id === (int) $parent->id) {
                    return $existing;
                }

                $this->detachFromTerminal($existing);
            }

            $free = SavingsSubAccount::where('parent_savings_id', $parent->id)
                ->whereNull('terminal_id')
                ->where('status', 'active')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($free) {
                return $this->assignToTerminal($free, $terminal);
            }

            return $this->createMintedForTerminal($parent, $terminal, [
                'account_name' => $accountName,
                'label' => $terminal->terminal_tag ?? null,
            ]);
        });
    }

    /**
     * Assigns (or moves) an existing sub-account onto a terminal. terminal_id
     * is unique — rejects rather than silently detaching a conflicting
     * existing assignment. Callers should do their own friendly pre-check
     * first; this lock-protected check is the race-safe last line of defense.
     *
     * A sub-account is permanently bound to the parent savings (and therefore
     * the business) it was created under — it can be moved between that
     * business's terminals freely, but never onto a terminal belonging to a
     * different business, which would silently mirror that terminal's credits
     * onto an unrelated merchant's account.
     *
     * @throws \RuntimeException TERMINAL_ALREADY_ASSIGNED|TERMINAL_BUSINESS_MISMATCH
     */
    public function assignToTerminal(SavingsSubAccount $account, Terminal $terminal): SavingsSubAccount
    {
        if ($account->business_id && $terminal->business_id && (int) $account->business_id !== (int) $terminal->business_id) {
            throw new \RuntimeException('TERMINAL_BUSINESS_MISMATCH');
        }

        return DB::transaction(function () use ($account, $terminal) {
            $conflict = SavingsSubAccount::where('terminal_id', $terminal->id)
                ->where('id', '!=', $account->id)
                ->lockForUpdate()
                ->first();

            if ($conflict) {
                throw new \RuntimeException('TERMINAL_ALREADY_ASSIGNED');
            }

            $account->update(['terminal_id' => $terminal->id]);

            return $account->refresh();
        });
    }

    /**
     * Frees a sub-account from whichever terminal it's currently assigned
     * to, so that terminal becomes available for a different sub-account
     * via assignToTerminal(). A no-op (not an error) if the account is
     * already unassigned.
     */
    public function detachFromTerminal(SavingsSubAccount $account): SavingsSubAccount
    {
        if ($account->terminal_id !== null) {
            $account->update(['terminal_id' => null]);
        }

        return $account->refresh();
    }

    /**
     * Import-only creation: $rawAccountNumber is a real, already-issued
     * legacy NUBAN — never minted. Performs the full multi-table collision
     * check itself, then advances the savings_sub_account sequence cursor
     * so a future mint() can never re-issue it. $identity may carry
     * business_id (when the parent's own business_id is not the terminal's
     * business — an account owning two businesses) and status.
     *
     * @throws \RuntimeException SUB_ACCOUNT_ALREADY_EXISTS|ACCOUNT_NUMBER_ALREADY_IN_USE:{table}
     */
    public function createFromImport(Savings $parent, Terminal $terminal, string $rawAccountNumber, array $identity): SavingsSubAccount
    {
        if (SavingsSubAccount::where('terminal_id', $terminal->id)->exists()) {
            throw new \RuntimeException('SUB_ACCOUNT_ALREADY_EXISTS');
        }

        $collision = $this->minter->isAccountNumberInUse($rawAccountNumber);
        if ($collision) {
            throw new \RuntimeException("ACCOUNT_NUMBER_ALREADY_IN_USE:{$collision}");
        }

        $account = SavingsSubAccount::create([
            'company_id' => $parent->company_id,
            'business_id' => $identity['business_id'] ?? $parent->business_id,
            'parent_savings_id' => $parent->id,
            'borrower_id' => $parent->borrower_id,
            'terminal_id' => $terminal->id,
            'account_number' => $rawAccountNumber,
            'account_name' => $identity['account_name'],
            'label' => $identity['label'] ?? null,
            'status' => $identity['status'] ?? 'active',
            'total_received' => 0,
        ]);

        $this->minter->reserveIfWithinRange('savings_sub_account', $rawAccountNumber);

        return $account;
    }
}

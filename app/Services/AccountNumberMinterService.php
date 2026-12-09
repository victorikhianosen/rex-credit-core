<?php

namespace App\Services;

use App\Models\AccountNumberSequence;
use App\Models\Savings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AccountNumberMinterService
{
    /**
     * Mint the next account number for the given sequence slug.
     *
     * @param  string   $slug       Sequence identifier: 'individual', 'corporate', 'business', 'virtual', 'pwt'
     * @param  int|null $companyId  Pass a company ID to use a per-company override row if one exists;
     *                              falls back to the global (company_id = null) row automatically.
     * @return string               Zero-padded 10-digit account number string
     *
     * @throws \RuntimeException    If slug not found, inactive, is phone-based, or range exhausted
     */
    public function mint(string $slug, ?int $companyId = null): string
    {
        return DB::transaction(function () use ($slug, $companyId) {
            $sequence = $this->resolveSequence($slug, $companyId, lockForUpdate: true);

            if ($sequence->is_phone_based) {
                throw new \RuntimeException(
                    "Sequence '{$slug}' is phone-based. Use mintPhone() instead."
                );
            }

            $rangeStart = (int) $sequence->range_start;
            $rangeEnd   = (int) $sequence->range_end;

            $next = $sequence->last_minted !== null
                ? (int) $sequence->last_minted + 1
                : $rangeStart;

            // A hand-edited / NULLed / legacy-corrupted row can leave the cursor
            // below the range floor. The next number to hand out is still
            // range_start — never a value derived from scanning minted rows;
            // last_minted only ever holds a number this method actually minted.
            if ($next < $rangeStart) {
                $next = $rangeStart;
            }

            // Walk past any number already assigned in a table a value from this
            // range can land in (savings, reserved_transfer_accounts,
            // savings_sub_accounts, baas_* when present).
            while ($next <= $rangeEnd && $this->isTaken($next, (int) $sequence->pad_to)) {
                $next++;
            }

            // The floor is guaranteed above; only range exhaustion can fail now.
            $this->assertNextWithinRange($sequence, $slug, $companyId, $rangeStart, $rangeEnd, $next);

            // Bind as a string: a 10-digit number exceeds a signed 32-bit int and
            // a native-prepared-statement driver would otherwise truncate it to
            // its low 32 bits on write.
            $sequence->last_minted = (string) $next;
            $sequence->save();

            return str_pad((string) $next, $sequence->pad_to, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Format a phone number as an account number without consuming any sequence.
     *
     * Accepts 10-digit (0803...) or 11-digit (08031234567) Nigerian numbers.
     * Returns a 10-digit string (strips leading country code if present).
     *
     * @throws \InvalidArgumentException
     */
    public function mintPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        // Strip country code prefix (234 / +234) or leading zero
        if (str_starts_with($digits, '234')) {
            $digits = substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) !== 10) {
            throw new \InvalidArgumentException(
                "Invalid phone number for account minting: '{$phone}'. Must resolve to 10 digits after stripping prefix."
            );
        }

        return $digits;
    }

    /**
     * Return what the next minted number would be WITHOUT consuming it.
     */
    public function peek(string $slug, ?int $companyId = null): string
    {
        $sequence = $this->resolveSequence($slug, $companyId, lockForUpdate: false);

        if ($sequence->is_phone_based) {
            return '(phone-based — no sequence)';
        }

        $next = $sequence->last_minted !== null
            ? (int) $sequence->last_minted + 1
            : (int) $sequence->range_start;

        if ($next < (int) $sequence->range_start) {
            $next = (int) $sequence->range_start;
        }

        return str_pad((string) $next, $sequence->pad_to, '0', STR_PAD_LEFT);
    }

    /**
     * Return how many numbers remain in the range.
     */
    public function remaining(string $slug, ?int $companyId = null): int
    {
        $sequence = $this->resolveSequence($slug, $companyId, lockForUpdate: false);

        if ($sequence->is_phone_based) {
            return PHP_INT_MAX;
        }

        $lastMinted = $sequence->last_minted !== null ? (int) $sequence->last_minted : (int) $sequence->range_start - 1;

        return max(0, (int) $sequence->range_end - $lastMinted);
    }

    /**
     * Programmatically register a new sequence (e.g. from an admin panel or seeder).
     * Uses firstOrCreate so it's safe to call multiple times.
     */
    public function registerSequence(array $attributes): AccountNumberSequence
    {
        $slug      = $attributes['slug'] ?? throw new \InvalidArgumentException('slug is required');
        $companyId = $attributes['company_id'] ?? null;

        return AccountNumberSequence::firstOrCreate(
            ['slug' => $slug, 'company_id' => $companyId],
            array_merge(['is_active' => true, 'pad_to' => 10], $attributes)
        );
    }

    /**
     * Checks whether $accountNumber is already claimed in any table a minted or
     * imported number can occupy: savings, reserved_transfer_accounts,
     * savings_sub_accounts, plus baas_virtual_accounts / baas_merchant_accounts
     * when those tables exist. mint()'s walk-loop uses this (via isTaken()) so a
     * freshly minted number can't collide with an existing sub-account; raw
     * imports use it directly.
     *
     * @return string|null The colliding table name, or null if free.
     */
    public function isAccountNumberInUse(string $accountNumber): ?string
    {
        if (Savings::withoutGlobalScopes()->where('account_number', $accountNumber)->exists()) {
            return 'savings';
        }

        if (DB::table('reserved_transfer_accounts')->where('account_number', $accountNumber)->exists()) {
            return 'reserved_transfer_accounts';
        }

        // baas_virtual_accounts/baas_merchant_accounts are a rexmobileapp-owned
        // feature — this repo's own DB (and some deployment topologies) may
        // not have them at all, so guard existence rather than assuming.
        if (Schema::hasTable('baas_virtual_accounts') && DB::table('baas_virtual_accounts')->where('account_number', $accountNumber)->exists()) {
            return 'baas_virtual_accounts';
        }

        if (Schema::hasTable('baas_merchant_accounts') && DB::table('baas_merchant_accounts')->where('account_number', $accountNumber)->exists()) {
            return 'baas_merchant_accounts';
        }

        if (DB::table('savings_sub_accounts')->where('account_number', $accountNumber)->exists()) {
            return 'savings_sub_accounts';
        }

        return null;
    }

    /**
     * Advances a sequence's last_minted cursor to $rawAccountNumber, but
     * only if it falls within the sequence's own range AND exceeds the
     * current cursor — a no-op if the number is already <= last_minted
     * ("no impact on the sequence if less than the highest already
     * minted") or falls outside the range entirely (a number from a
     * different numbering scheme is simply not this sequence's concern).
     * Locks the sequence row the same way mint() does, so a concurrent
     * import/mint can't race past it.
     */
    public function reserveIfWithinRange(string $slug, string $rawAccountNumber, ?int $companyId = null): void
    {
        DB::transaction(function () use ($slug, $rawAccountNumber, $companyId) {
            $sequence = $this->resolveSequence($slug, $companyId, lockForUpdate: true);

            if ($sequence->is_phone_based) {
                return;
            }

            $number = (int) $rawAccountNumber;
            $rangeStart = (int) $sequence->range_start;
            $rangeEnd = (int) $sequence->range_end;

            if ($number < $rangeStart || $number > $rangeEnd) {
                return;
            }

            $lastMinted = $sequence->last_minted !== null ? (int) $sequence->last_minted : null;

            if ($lastMinted !== null && $number <= $lastMinted) {
                return;
            }

            $sequence->last_minted = (string) $number;
            $sequence->save();
        });
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function resolveSequence(string $slug, ?int $companyId, bool $lockForUpdate): AccountNumberSequence
    {
        $query = AccountNumberSequence::active()->bySlug($slug);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        // Try per-company row first, then fall back to global
        if ($companyId !== null) {
            $sequence = (clone $query)->forCompany($companyId)->first()
                     ?? $query->forCompany(null)->first();
        } else {
            $sequence = $query->forCompany(null)->first();
        }

        if (! $sequence) {
            throw new \RuntimeException(
                "Account number sequence not found or inactive: '{$slug}'"
            );
        }

        return $sequence;
    }

    /**
     * Is $number already assigned anywhere a value from a mint range can live?
     * Delegates to isAccountNumberInUse() (savings, reserved_transfer_accounts,
     * savings_sub_accounts, and the baas_* tables when present) so the mint
     * walk-loop can't hand out a number an existing sub-account already holds —
     * the old savings + reserved_transfer_accounts pair missed
     * savings_sub_accounts, which is exactly where the savings_sub_account slug
     * writes.
     */
    private function isTaken(int $number, int $padTo): bool
    {
        $padded = str_pad((string) $number, $padTo, '0', STR_PAD_LEFT);

        return $this->isAccountNumberInUse($padded) !== null;
    }

    /**
     * Guard against a corrupted/overflowed last_minted producing a negative or
     * out-of-range $next, which str_pad() would otherwise turn into a malformed
     * account number (e.g. "-2094967275") instead of failing loudly.
     */
    private function assertNextWithinRange(
        AccountNumberSequence $sequence,
        string $slug,
        ?int $companyId,
        int $rangeStart,
        int $rangeEnd,
        int $next
    ): void {
        if ($next > 0 && $next >= $rangeStart && $next <= $rangeEnd) {
            return;
        }

        Log::error('AccountNumberMinterService: account number range exceeded', [
            'slug'        => $slug,
            'company_id'  => $companyId,
            'row_id'      => $sequence->id,
            'range_start' => (string) $sequence->range_start,
            'range_end'   => (string) $sequence->range_end,
            'last_minted' => $sequence->last_minted !== null ? (string) $sequence->last_minted : null,
            'next'        => (string) $next,
            'pad_to'      => $sequence->pad_to,
        ]);

        throw new \RuntimeException(
            "Account number range exceeded for sequence: '{$slug}'. " .
            "Range {$rangeStart}-{$rangeEnd} cannot mint next value {$next}."
        );
    }
}

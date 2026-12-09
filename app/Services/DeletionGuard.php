<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Loan;
use App\Models\Savings;
use App\Models\SavingsTransaction;
use App\Models\Terminal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lists what is still tied to a record so the delete can be refused instead of
 * cascading. Each method returns human-readable blockers; an empty list means
 * the record can be deleted. Soft-deleted rows do not count.
 */
class DeletionGuard
{
    /** @return string[] */
    public function forBusiness(BusinessApplication $business): array
    {
        $blockers = [];

        $this->add($blockers, Savings::where('business_id', $business->id)->count(), 'savings account(s)');
        $this->add($blockers, Terminal::where('business_id', $business->id)->count(), 'terminal(s)');
        $this->add($blockers, $this->count('savings_sub_accounts', 'business_id', $business->id), 'sub-account(s)');
        $this->add($blockers, $this->count('business_members', 'business_id', $business->id), 'business member(s)');

        return $blockers;
    }

    /** @return string[] */
    public function forBorrower(Borrower $borrower, ?int $exceptBusinessId = null): array
    {
        $blockers = [];

        $this->add($blockers, Loan::where('borrower_id', $borrower->id)->count(), 'loan(s)');
        $this->add($blockers, Savings::where('borrower_id', $borrower->id)->count(), 'savings account(s)');
        $this->add($blockers, Terminal::where('borrower_id', $borrower->id)->count(), 'terminal(s)');
        $this->add($blockers, BusinessApplication::withoutGlobalScopes()
            ->where('borrower_id', $borrower->id)
            ->whereNull('deleted_at')
            ->when($exceptBusinessId, fn ($q) => $q->where('id', '!=', $exceptBusinessId))
            ->count(), 'business(es)');

        return $blockers;
    }

    /** @return string[] */
    public function forSavings(Savings $savings): array
    {
        $blockers = [];

        $this->add($blockers, SavingsTransaction::where('savings_id', $savings->id)->count(), 'transaction(s)');
        $this->add($blockers, Terminal::where('savings_id', $savings->id)->count(), 'terminal(s)');
        $this->add($blockers, $this->count('savings_sub_accounts', 'parent_savings_id', $savings->id), 'sub-account(s)');

        if (($balance = $savings->deletionBlocker()) !== null) {
            $blockers[] = "it still holds money ({$balance})";
        }

        return $blockers;
    }

    /** "Delete the tied records first" message for a refused delete. */
    public function message(string $what, array $blockers): string
    {
        return "Cannot delete {$what}: it still has ".implode(', ', $blockers).'. Delete or move these first.';
    }

    private function add(array &$blockers, int $count, string $label): void
    {
        if ($count > 0) {
            $blockers[] = "{$count} {$label}";
        }
    }

    private function count(string $table, string $column, int $id): int
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return 0;
        }

        $query = DB::table($table)->where($column, $id);
        if (Schema::hasColumn($table, 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        return $query->count();
    }
}

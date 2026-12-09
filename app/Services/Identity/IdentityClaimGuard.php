<?php

namespace App\Services\Identity;

use App\Models\Borrower;
use App\Scopes\CompanyScope;
use App\Support\IdentityHash;

/**
 * Answers "does another borrower in this company already own this BVN / NIN?", looking at the
 * blind-index hash and at the legacy plain id_value column (rows not yet backfilled).
 */
class IdentityClaimGuard
{
    public function isClaimed(int $companyId, string $type, string $value, ?int $exceptBorrowerId = null): bool
    {
        $type = strtolower(trim($type));
        $hash = IdentityHash::for($type, $value);
        if ($hash === null) {
            return false; // unsupported type, or a non-production test BVN
        }

        return Borrower::withoutGlobalScope(CompanyScope::class)
            ->withTrashed()
            ->where('company_id', $companyId)
            ->when($exceptBorrowerId, fn ($q) => $q->where('id', '!=', $exceptBorrowerId))
            ->where(function ($q) use ($type, $hash, $value) {
                $q->where($type . '_hash', $hash)
                    ->orWhere(fn ($q2) => $q2->where('id_type', $type)->where('id_value', $value));
            })
            ->exists();
    }
}

<?php

namespace App\Support;

use App\Models\Borrower;

/**
 * Keyed blind index for BVN / NIN. The borrowers.bvn / nin columns are encrypted with a
 * random IV so they cannot be queried; borrowers.bvn_hash / nin_hash can.
 */
class IdentityHash
{
    public static function for(string $type, ?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || ! in_array($type, ['bvn', 'nin'], true)) {
            return null;
        }

        // Reusable test BVNs (see TestBvns) must not claim the unique slot.
        if ($type === 'bvn' && in_array($value, TestBvns::list(), true)) {
            return null;
        }

        return hash_hmac('sha256', $type . ':' . $value, (string) config('app.key'));
    }

    /** @return array{bvn_hash: ?string, nin_hash: ?string} */
    public static function forBorrower(Borrower $borrower): array
    {
        $idType  = strtolower((string) $borrower->id_type);
        $idValue = $borrower->id_value;

        return [
            'bvn_hash' => self::for('bvn', $borrower->bvn ?: ($idType === 'bvn' ? $idValue : null)),
            'nin_hash' => self::for('nin', $borrower->nin ?: ($idType === 'nin' ? $idValue : null)),
        ];
    }
}

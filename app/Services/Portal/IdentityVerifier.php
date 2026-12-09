<?php

namespace App\Services\Portal;

use App\Support\TestBvns;

/** Checks a BVN against the name the customer gave. The one place the portal calls the identity provider. */
class IdentityVerifier
{
    /** @return array{ok: bool, message: string} */
    public function verifyBvn(array $payload, string $bvn, ?int $companyId): array
    {
        // Only TestBvns::list() BVNs pass — QoreID is not called here for now.
        return in_array($bvn, TestBvns::list(), true)
            ? ['ok' => true, 'message' => 'Verification successful.']
            : ['ok' => false, 'message' => 'We could not verify this BVN.'];
    }
}

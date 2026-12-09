<?php

namespace App\Services\Portal;

use App\Exceptions\PortalException;
use App\Scopes\CompanyScope;
use App\Models\Borrower;
use App\Services\Identity\IdentityClaimGuard;
use App\Support\IdentityHash;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;

/**
 * Registers a new customer: checks they are not already one, verifies the BVN against their name,
 * creates the borrower at KYC tier 1 and opens their Rex Channels wallet through BaaS.
 *
 * A BaaS outage must not lose the registration: the borrower is kept and the account is opened on
 * their next visit (PortalAccountService::ensureAccount is idempotent).
 */
class RegistrationService
{
    public function __construct(
        private IdentityVerifier $identity,
        private PortalAccountService $accounts,
        private IdentityClaimGuard $claims,
    ) {}

    /** Throws when this person already has an account here. */
    public function assertNew(int $companyId, string $email, string $phone, ?string $bvn): void
    {
        $taken = Borrower::withoutGlobalScope(CompanyScope::class)->withTrashed()
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->where('email', $email)->orWhere('phone', $phone))
            ->first(['id', 'email', 'phone']);

        if ($taken) {
            $field = strtolower((string) $taken->email) === $email ? 'email' : 'phone';
            throw new PortalException(
                'An account with this ' . ($field === 'email' ? 'email address' : 'phone number') . ' already exists. Log in, or use "Forgot password" to set a password for the account.',
                $field,
            );
        }

        if ($bvn && $this->claims->isClaimed($companyId, 'bvn', $bvn)) {
            throw new PortalException('This BVN is already registered. Log in, or use "Forgot password" to set a password for your account.', 'id_number');
        }
    }

    /**
     * @param array{first_name:string,last_name:string,phone:string,email:string,bvn:string,password_hash:string} $d
     * @return array{borrower: Borrower, account_ready: bool}
     */
    public function register(int $companyId, array $d): array
    {
        $idType   = $d['id_type']   ?? 'bvn';
        $idNumber = $d['id_number'] ?? $d['bvn'] ?? null;
        $bvn      = $idType === 'bvn' ? $idNumber : ($d['bvn'] ?? null);

        $this->assertNew($companyId, $d['email'], $d['phone'], $bvn);

        if ($idType === 'bvn' && $idNumber) {
            $check = $this->identity->verifyBvn(['firstname' => $d['first_name'], 'lastname' => $d['last_name']], $idNumber, $companyId);
            if (! $check['ok']) {
                throw new PortalException($check['message'] ?: 'We could not verify this BVN against your name.', 'id_number');
            }
        }

        try {
            $borrower = Borrower::withoutGlobalScope(CompanyScope::class)->create([
                'company_id' => $companyId,
                // Hardcoded to 1 for now, same reason as config('rexcredit.company_id'):
                // branchId() was resolving to the wrong branch under the misconfigured
                // company. Revert to `$this->accounts->branchId($companyId) ?? 1` once
                // that's confirmed fixed.
                'branch_id' => 1,
                'customer_type' => 'individual',
                'first_name' => $d['first_name'],
                'last_name' => $d['last_name'],
                'email' => $d['email'],
                'phone' => $d['phone'],
                'id_type' => $idType,
                'id_value' => $idNumber,
                'bvn' => $bvn,
                'unique_number' => $d['phone'],
                'password' => $d['password_hash'],
                'status' => 'active',
                'kyc_status' => 'pending',
                'kyc_tier' => 1,
                'origin' => 'portal',
                'email_verified_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new PortalException('This BVN or NIN is already registered. Log in, or use "Forgot password" to set a password for your account.', 'id_number');
        }

        $account = $this->accounts->ensureAccount($borrower);
        if (! $account['ok']) {
            Log::warning('Portal registration: borrower created without an account', ['borrower_id' => $borrower->id]);
        }

        return ['borrower' => $borrower, 'account_ready' => $account['ok']];
    }
}

<?php

namespace App\Services\PublicLoan;

use App\Exceptions\ApplicantRejected;
use App\Models\Borrower;
use App\Scopes\CompanyScope;
use App\Support\IdentityHash;
use App\Support\Phone;

/**
 * Decides whose a quick-form application is. The email the applicant proved with the emailed code is the only
 * thing that identifies them; the phone, BVN and NIN they type afterwards may never attach the application to
 * another customer.
 *
 *   - a borrower has that email           -> the application belongs to them (their record is never changed)
 *   - nobody has that email               -> a new customer
 *   - and in either case, if the phone, BVN or NIN belongs to a different borrower, or the BVN is not the one on
 *     the email's own account, the application is refused: that person should sign in to apply.
 *
 * Nothing is saved here. Refusals are recorded by QuickFormRejections, not by this class, so the early-check
 * endpoint can ask the same question without raising alarms.
 */
class ApplicantResolver
{
    public const LOGIN_MESSAGE = ' Log in to the customer portal to apply for a loan.';

    /** @return array{borrower: ?Borrower, is_new: bool} */
    public function resolve(string $email, ?string $phone, ?string $bvn, ?string $nin): array
    {
        $companyId = (int) config('rexcredit.company_id');
        $email = strtolower(trim($email));

        $owners = $email === '' ? collect() : Borrower::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)->where('email', $email)->orderBy('id')->get();

        if ($owners->count() > 1) {
            throw new ApplicantRejected('We cannot take an application for this email address right now. Please contact support.', 'email', ApplicantRejected::REASON_DUPLICATE_EMAIL, $owners->first()->id);
        }

        $owner = $owners->first();
        if ($owner && in_array($owner->status, ['pnd', 'inactive', 'blocked'], true)) {
            throw new ApplicantRejected('We cannot take an application for this email address right now. Please contact support.', 'email', ApplicantRejected::REASON_RESTRICTED, $owner->id);
        }

        $bvnHash = IdentityHash::for('bvn', (string) $bvn);
        $ninHash = IdentityHash::for('nin', (string) $nin);
        $phoneVariants = $this->phoneVariants((string) $phone);

        // Is any of the details somebody else's?
        if ($phoneVariants || $bvnHash || $ninHash) {
            $other = Borrower::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId)
                ->when($owner, fn ($q) => $q->where('id', '!=', $owner->id))
                ->where(function ($q) use ($phoneVariants, $bvnHash, $ninHash) {
                    $q->when($phoneVariants, fn ($q) => $q->orWhereIn('phone', $phoneVariants))
                        ->when($bvnHash, fn ($q) => $q->orWhere('bvn_hash', $bvnHash))
                        ->when($ninHash, fn ($q) => $q->orWhere('nin_hash', $ninHash));
                })
                ->orderBy('id')
                ->first();

            if ($other) {
                if ($bvnHash && hash_equals((string) $other->bvn_hash, $bvnHash)) {
                    throw new ApplicantRejected('This BVN is already registered to a customer.' . self::LOGIN_MESSAGE, 'bvn', ApplicantRejected::REASON_BVN, $other->id);
                }
                if ($ninHash && hash_equals((string) $other->nin_hash, $ninHash)) {
                    throw new ApplicantRejected('This NIN is already registered to a customer.' . self::LOGIN_MESSAGE, 'nin', ApplicantRejected::REASON_NIN, $other->id);
                }

                throw new ApplicantRejected('This phone number is already registered to a customer.' . self::LOGIN_MESSAGE, 'phone', ApplicantRejected::REASON_PHONE, $other->id);
            }
        }

        // The email's owner typing a different BVN from the one on their account is not them.
        if ($owner && $bvnHash && filled($owner->bvn_hash) && ! hash_equals((string) $owner->bvn_hash, $bvnHash)) {
            throw new ApplicantRejected('This BVN does not match the account for your email address.' . self::LOGIN_MESSAGE, 'bvn', ApplicantRejected::REASON_BVN_MISMATCH, $owner->id);
        }

        return ['borrower' => $owner, 'is_new' => $owner === null];
    }

    /** The ways a number may be stored on a borrower: 080…, 23480…, +23480… */
    private function phoneVariants(string $phone): array
    {
        $local = Phone::local($phone);
        if (strlen($local) !== 11 || ! str_starts_with($local, '0')) {
            return $local === '' ? [] : [$local];
        }

        return [$local, '234' . substr($local, 1), '+234' . substr($local, 1)];
    }
}

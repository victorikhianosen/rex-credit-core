<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A quick loan form cannot be accepted because the details would attach the application to someone the
 * applicant has not proved they are. Carries the field to blame and why, for the form and for the audit log.
 */
class ApplicantRejected extends RuntimeException
{
    public const REASON_PHONE = 'phone_registered';
    public const REASON_BVN = 'bvn_registered';
    public const REASON_NIN = 'nin_registered';
    public const REASON_BVN_MISMATCH = 'bvn_mismatch';
    public const REASON_RESTRICTED = 'account_restricted';
    public const REASON_DUPLICATE_EMAIL = 'duplicate_email';

    public function __construct(
        string $message,
        public readonly string $field,
        public readonly string $reason,
        public readonly ?int $conflictingBorrowerId = null,
    ) {
        parent::__construct($message);
    }

    /** The customer should sign in rather than use a quick form. */
    public function shouldLogIn(): bool
    {
        return $this->reason !== self::REASON_RESTRICTED && $this->reason !== self::REASON_DUPLICATE_EMAIL;
    }
}

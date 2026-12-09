<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoanRepaymentPlan extends Model
{
    public const PLANNED = 'planned';
    public const COLLECTED = 'collected';        // BaaS debited; journal not yet written
    public const BAAS_FAILED = 'baas_failed';     // BaaS refused; nothing to book
    public const BAAS_UNKNOWN = 'baas_unknown';   // no answer; reconciler must resolve
    public const BOOKED = 'booked';               // BaaS debited and the journal is written
    public const BOOKING_BLOCKED = 'booking_blocked'; // BaaS debited but state moved; reconciler must resolve

    public const CASE_NO_MONEY = 'no_money';
    public const CASE_PARTIAL_INTEREST = 'partial_interest';
    public const CASE_INTEREST_COVERED = 'interest_covered';
    public const CASE_FULL_PAYMENT = 'full_payment';

    protected $guarded = [];

    protected $casts = [
        'business_date' => 'date',
        'amounts' => 'array',
        'concurrency_snapshot' => 'array',
    ];

    /** Money moved at BaaS but the books have not caught up — never safe to ignore. */
    public function needsReconciliation(): bool
    {
        return in_array($this->status, [self::COLLECTED, self::BAAS_UNKNOWN, self::BOOKING_BLOCKED], true);
    }
}

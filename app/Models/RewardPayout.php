<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A signup or referral reward (see rexmobileapp RewardService). rexcore reviews held
 * rewards: approving clears held_for_review and rexmobileapp's rewards:process pays
 * it; rejecting sets status=rejected and rewards:process returns its budget.
 */
class RewardPayout extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESSFUL = 'successful';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REJECTED = 'rejected';

    protected $table = 'reward_payouts';

    protected $guarded = ['id'];

    protected $casts = [
        'amount'            => 'decimal:2',
        'qualifying_amount' => 'decimal:2',
        'held_for_review'   => 'boolean',
        'review_flags'      => 'array',
        'qualified_at'      => 'datetime',
        'reviewed_at'       => 'datetime',
        'last_attempt_at'   => 'datetime',
        'paid_at'           => 'datetime',
        'notified_at'       => 'datetime',
    ];
}

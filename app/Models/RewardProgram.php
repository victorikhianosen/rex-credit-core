<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The single, global signup/referral reward program (no CompanyScope). Table and
 * payout engine live in rexmobileapp (RewardService); rexcore only edits the settings
 * columns and reopens the program. The budget counters (budget_committed/paid) are
 * owned by rexmobileapp — never write them from here.
 */
class RewardProgram extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $table = 'reward_programs';

    protected $guarded = ['id', 'budget_committed', 'budget_paid'];

    protected $casts = [
        'enabled'            => 'boolean',
        'starts_at'          => 'datetime',
        'ends_at'            => 'datetime',
        'opened_at'          => 'datetime',
        'closed_at'          => 'datetime',
        'signup_amount'      => 'decimal:2',
        'referral_amount'    => 'decimal:2',
        'min_funding_amount' => 'decimal:2',
        'budget_total'       => 'decimal:2',
        'budget_committed'   => 'decimal:2',
        'budget_paid'        => 'decimal:2',
        'alerts_sent'        => 'array',
    ];

    public static function current(bool $lock = false): ?self
    {
        $query = static::query()->where('key', 'signup_referral');

        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    public function remaining(): float
    {
        return max(0.0, round((float) $this->budget_total - (float) $this->budget_committed, 2));
    }

    public function smallestReward(): float
    {
        return min((float) $this->signup_amount, (float) $this->referral_amount);
    }
}

<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A captured privileged action awaiting maker–checker approval.
 * See docs/maker-checker-plan.md §4.3 for the state machine.
 */
class PendingAction extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_EXECUTING = 'executing';

    public const STATUS_EXECUTED = 'executed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    /** Terminal states — no further transitions. */
    public const TERMINAL = [
        self::STATUS_EXECUTED,
        self::STATUS_REJECTED,
        self::STATUS_EXPIRED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'company_id', 'branch_id', 'action_key', 'title', 'summary',
        'payload', 'payload_hash', 'amount', 'currency', 'status',
        'approvals_required', 'maker_id', 'maker_name', 'made_at',
        'ttl_expires_at', 'idempotency_key', 'executed_at',
        'execution_result', 'execution_error',
        'subject_type', 'subject_id', 'origin',
    ];

    protected $casts = [
        'payload' => 'array',
        'execution_result' => 'array',
        'amount' => 'decimal:4',
        'approvals_required' => 'integer',
        'made_at' => 'datetime',
        'ttl_expires_at' => 'datetime',
        'executed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new CompanyScope);
    }

    public function approvals()
    {
        return $this->hasMany(PendingActionApproval::class);
    }

    public function events()
    {
        return $this->hasMany(PendingActionEvent::class)->orderBy('created_at');
    }

    public function maker()
    {
        return $this->belongsTo(User::class, 'maker_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /* ---------- scopes ---------- */

    public function scopeAwaiting($q)
    {
        return $q->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_FAILED]);
    }

    public function scopeOpen($q)
    {
        return $q->whereNotIn('status', self::TERMINAL);
    }

    /* ---------- helpers ---------- */

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL, true);
    }

    public function approvalCount(): int
    {
        return $this->approvals()->where('decision', PendingActionApproval::DECISION_APPROVED)->count();
    }

    public function hasRejection(): bool
    {
        return $this->approvals()->where('decision', PendingActionApproval::DECISION_REJECTED)->exists();
    }
}

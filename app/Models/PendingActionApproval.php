<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingActionApproval extends Model
{
    public const DECISION_APPROVED = 'approved';

    public const DECISION_REJECTED = 'rejected';

    protected $fillable = [
        'pending_action_id', 'checker_id', 'checker_name', 'decision',
        'comment', 'checker_role_snapshot', 'decided_at',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    public function pendingAction()
    {
        return $this->belongsTo(PendingAction::class);
    }

    public function checker()
    {
        return $this->belongsTo(User::class, 'checker_id');
    }
}

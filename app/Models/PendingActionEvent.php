<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Append-only transition log for a PendingAction. No updated_at.
 */
class PendingActionEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'pending_action_id', 'event', 'actor_id', 'actor_name', 'context', 'created_at',
    ];

    protected $casts = [
        'context' => 'array',
        'created_at' => 'datetime',
    ];

    public function pendingAction()
    {
        return $this->belongsTo(PendingAction::class);
    }
}

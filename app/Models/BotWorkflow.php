<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotWorkflow extends Model
{
    protected $fillable = [
        'bot_conversation_id',
        'action',
        'step',
        'payload',
        'execution_ref',
        'expires_at',
    ];

    protected $casts = [
        'payload'    => 'array',
        'expires_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(BotConversation::class, 'bot_conversation_id');
    }

    public function isActive(): bool
    {
        return ! in_array($this->step, ['done', 'cancelled', 'failed'], true)
            && (! $this->expires_at || $this->expires_at->isFuture());
    }
}

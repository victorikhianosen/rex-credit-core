<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InAppBotMessage extends Model
{
    protected $table = 'in_app_bot_messages';

    protected $fillable = [
        'borrower_id',
        'session_id',
        'message_type',
        'text',
        'media_url',
        'status',
        'error_message',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }
}

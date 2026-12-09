<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotConversation extends Model
{
    protected $table = 'bot_conversations';

    protected $fillable = [
        'phone',
        'channel',
        'workflow',
        'workflow_version',
        'borrower_id',
        'state',
        'history',
        'pending_data',
        'pending_action',
        'confirmed_at',
        'completed_at',
        'failed_at',
        'failed_reason',
        'expires_at',
    ];

    protected $casts = [
        'history'          => 'array',
        'pending_data'     => 'array',
        'confirmed_at'     => 'datetime',
        'completed_at'     => 'datetime',
        'failed_at'        => 'datetime',
        'expires_at'       => 'datetime',
        // Integers
        'borrower_id' => 'integer',
        // Dates
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }
}

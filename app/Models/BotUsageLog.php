<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotUsageLog extends Model
{
    protected $fillable = [
        'identifier',
        'borrower_id',
        'window_start',
        'message_count',
        'drift_count',
        'consecutive_drift_count',
        'tokens_used',
        'cooled_until',
        'cooldown_level',
    ];

    protected $casts = [
        'window_start' => 'datetime',
        'cooled_until' => 'datetime',
    ];
}

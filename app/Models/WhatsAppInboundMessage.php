<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppInboundMessage extends Model
{
    protected $table = 'whatsapp_inbound_messages';

    protected $fillable = [
        'message_id',
        'phone',
        'message_type',
        'text',
        'media_id',
        'payload',
        'status',
        'processed_at',
        'error_message',
        'transcript',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppFeedback extends Model
{
    protected $table = 'whatsapp_feedback';

    protected $fillable = [
        'borrower_id',
        'bot_conversation_id',
        'phone',
        'message',
        'status',
        'source',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function conversation()
    {
        return $this->belongsTo(BotConversation::class, 'bot_conversation_id');
    }
}

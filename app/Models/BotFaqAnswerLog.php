<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotFaqAnswerLog extends Model
{
    protected $fillable = [
        'company_id',
        'borrower_id',
        'bot_faq_id',
        'identifier',
        'channel',
        'question',
        'source',
        'confidence',
        'metadata',
    ];

    protected $casts = [
        'confidence' => 'float',
        'metadata' => 'array',
    ];

    public function faq()
    {
        return $this->belongsTo(BotFaq::class, 'bot_faq_id');
    }
}

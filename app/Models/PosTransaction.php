<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosTransaction extends Model
{
    protected $table = 'pos_transactions';

    protected $fillable = [
        'terminal_id',
        'rrn',
        'stan',
        'customer_id',
        'card_id',
        'amount',
        'status_code',
        'message',
        'balance',
        'correlation_id',
        'request_payload',
        'response_payload',
        'ledger_transaction_id',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
    ];
}

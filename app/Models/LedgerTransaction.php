<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LedgerTransaction extends Model
{
    protected $table = 'ledger_transactions';

    protected $fillable = [
        'wallet_id',
        'amount',
        'type',
        'reference',
        'balance_after',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];
}

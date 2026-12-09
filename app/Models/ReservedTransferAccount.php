<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservedTransferAccount extends Model
{
    protected $fillable = [
        'company_id',
        'savings_id',
        'terminal_id',
        'serial_no',
        'account_number',
        'status',
        'invoice_id',
        'expected_amount',
        'reserved_at',
        'expires_at',
        'funded_at',
        'funded_transaction_id',
        'last_payment_reference',
        'metadata',
    ];

    protected $casts = [
        'reserved_at' => 'datetime',
        'expires_at' => 'datetime',
        'funded_at' => 'datetime',
        'metadata' => 'array',
        'expected_amount' => 'float',
    ];
}


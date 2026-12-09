<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NfcCard extends Model
{
    protected $table = 'nfc_cards';

    protected $fillable = [
        'customer_id',
        'card_id',
        'status',
        'pin_hash',
        'pin_threshold',
        'failed_pin_attempts',
        'locked_until',
    ];

    protected $casts = [
        'locked_until' => 'datetime',
    ];
}

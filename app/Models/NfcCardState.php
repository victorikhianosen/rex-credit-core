<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NfcCardState extends Model
{
    protected $table = 'nfc_card_state';

    protected $fillable = [
        'card_id',
        'last_seen_at',
        'last_rrn',
        'last_stan',
        'replay_hashes',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'replay_hashes' => 'array',
    ];
}

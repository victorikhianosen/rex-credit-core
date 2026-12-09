<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosToken extends Model
{
    protected $table = 'pos_tokens';

    protected $fillable = [
        'company_id',
        'serial_no',
        'token_hash',
        'expires_at',
        'last_used_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];
}

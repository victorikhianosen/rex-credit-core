<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosDispute extends Model
{
    protected $table = 'pos_disputes';

    protected $fillable = [
        'company_id',
        'serial_no',
        'trans_unique_ref',
        'rrn',
        'amount',
        'dispute_reason',
        'description',
        'status',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];
}

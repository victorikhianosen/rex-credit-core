<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BorrowerLocation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'borrower_id',
        'latitude',
        'longitude',
        'source',
        'ip_address',
        'device_id',
        'is_flagged',
        'reference',
        'recorded_at',
    ];

    protected $casts = [
        'borrower_id' => 'integer',
        'latitude'    => 'decimal:7',
        'longitude'   => 'decimal:7',
        'is_flagged'  => 'boolean',
        'recorded_at' => 'datetime',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }
}

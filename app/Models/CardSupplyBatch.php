<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CardSupplyBatch extends Model
{
    protected $fillable = [
        'company_id', 'batch_ref', 'card_product_code', 'card_type',
        'total_cards', 'available_cards', 'raw_response', 'fetched_by', 'fetched_at',
    ];

    protected $casts = [
        'raw_response' => 'array',
        'fetched_at'   => 'datetime',
    ];

    public function cards()
    {
        return $this->hasMany(CardInventory::class, 'supply_batch_id');
    }

    public function fetchedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'fetched_by');
    }
}

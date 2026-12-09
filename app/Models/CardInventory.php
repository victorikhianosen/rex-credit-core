<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class CardInventory extends Model
{
    protected $table = 'card_inventory';

    protected $fillable = [
        'company_id', 'supply_batch_id', 'providus_card_id', 'masked_pan',
        'pan_encrypted', 'card_product_code', 'card_type', 'expiry_date',
        'status', 'linked_to_request_id', 'linked_at',
    ];

    protected $casts = [
        'pan_encrypted' => SafeEncrypted::class,
        'expiry_date'   => 'date',
        'linked_at'     => 'datetime',
    ];

    protected $hidden = ['pan_encrypted'];

    public function batch()
    {
        return $this->belongsTo(CardSupplyBatch::class, 'supply_batch_id');
    }

    public function request()
    {
        return $this->belongsTo(DebitCardRequest::class, 'linked_to_request_id');
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', 'AVAILABLE');
    }

    public function scopeForCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }
}

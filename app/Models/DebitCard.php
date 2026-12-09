<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class DebitCard extends Model
{
    protected $fillable = [
        'borrower_id', 'savings_id', 'card_request_id', 'company_id',
        'providus_card_id', 'card_token_ref', 'masked_pan', 'pan_encrypted',
        'expiry_date', 'name_on_card', 'card_type', 'card_product_code',
        'card_status', 'force_pin_change',
        'linked_by', 'linked_at', 'activated_at', 'blocked_at',
    ];

    protected $casts = [
        'pan_encrypted'   => SafeEncrypted::class,
        'force_pin_change' => 'boolean',
        'expiry_date'     => 'date',
        'linked_at'       => 'datetime',
        'activated_at'    => 'datetime',
        'blocked_at'      => 'datetime',
    ];

    protected $hidden = ['pan_encrypted'];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function savings()
    {
        return $this->belongsTo(Savings::class);
    }

    public function request()
    {
        return $this->belongsTo(DebitCardRequest::class, 'card_request_id');
    }
}

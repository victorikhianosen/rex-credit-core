<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferSubscription extends Model
{
    protected $fillable = [
        'borrower_id',
        'reference',
        'offer_id',
        'offer_name',
        'units',
        'amount',
        'chn',
        'broker_id',
        'broker_name',
        'payment_method',
        'ngx_investor_id',
        'ngx_subscription_id',
        'ngx_transaction_reference',
        'status',
        'ngx_response',
        'unit_share_price',
    ];

    protected $casts = [
        'ngx_response' => 'array',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }
}

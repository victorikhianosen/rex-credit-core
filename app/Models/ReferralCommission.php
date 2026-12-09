<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralCommission extends Model
{
    protected $table = 'referral_commissions';

    protected $fillable = [
        'referrer_id',
        'referred_id',
        'amount',
        'referrer_amount',
        'referred_amount',
        'status',
        'referrer_status',
        'referred_status',
        'referrer_cashed_out_at',
        'referred_cashed_out_at',
        'referral_code_used',
    ];

    public function referrer()
    {
        return $this->belongsTo(Borrower::class, 'referrer_id');
    }

    public function referred()
    {
        return $this->belongsTo(Borrower::class, 'referred_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionPayoutRequest extends Model
{
    protected $table = 'commission_payout_requests';

    protected $fillable = [
        'recipient_borrower_id',
        'savings_id',
        'total_amount',
        'status',
        'filter_start',
        'filter_end',
        'requested_at',
        'approved_at',
        'paid_at',
        'approved_by',
        'meta',
        'company_id',
        'branch_id',
    ];

    protected $casts = [
        'filter_start' => 'date',
        'filter_end' => 'date',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
        'meta' => 'array',
    ];

    public function recipient()
    {
        return $this->belongsTo(Borrower::class, 'recipient_borrower_id');
    }
}

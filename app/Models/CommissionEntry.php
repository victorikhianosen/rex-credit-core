<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionEntry extends Model
{
    protected $table = 'commission_entries';

    protected $fillable = [
        'savings_transaction_ref',
        'merchant_borrower_id',
        'terminal_id',
        'recipient_borrower_id',
        'role_key',
        'transaction_type',
        'transaction_amount',
        'msc_amount',
        'rex_share_amount',
        'commission_amount',
        'status',
        'payout_request_id',
        'meta',
        'company_id',
        'branch_id',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function recipient()
    {
        return $this->belongsTo(Borrower::class, 'recipient_borrower_id');
    }

    public function merchant()
    {
        return $this->belongsTo(Borrower::class, 'merchant_borrower_id');
    }

}

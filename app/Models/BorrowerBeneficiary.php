<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BorrowerBeneficiary extends Model
{
    protected $table = 'borrower_beneficiaries';

    protected $fillable = [
        'borrower_id',
        'type',
        'nickname',
        'phone_number',
        'network_provider',
        'smartcard_number',
        'cable_provider',
        'meter_number',
        'meter_type',
        'disco_code',
        'account_number',
        'bank_code',
        'bank_name',
        'account_name',
        'recipient_code',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }
}

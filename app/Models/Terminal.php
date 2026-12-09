<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\BusinessApplication;
use App\Models\Savings;

class Terminal extends Model
{
    use \App\Models\Concerns\Auditable;
    protected $table = 'terminals';

    protected $fillable = [
        'terminal_app_version',
        'base_app_version',
        'terminal_model',
        'serial_no',
        'borrower_id',
        'terminal_id',
        'merchant_id',
        'company_id',
        'business_id',
        'provider_company_id',
        'status',
        'geo_location',
        'state',
        'city',
        'savings_id',
        'savings_account_number',
        'webhook_url',
        'tipping_enabled',
        'invoice_enabled',
    ];

    protected $casts = [
        'tipping_enabled' => 'boolean',
        'invoice_enabled' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(BusinessApplication::class, 'business_id');
    }

    public function savings()
    {
        return $this->belongsTo(Savings::class, 'savings_id');
    }

    public function subAccount()
    {
        return $this->hasOne(SavingsSubAccount::class, 'terminal_id');
    }
}

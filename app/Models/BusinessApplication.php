<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessApplication extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'borrower_id',
        'state',
        'lga',
        'city',
        'business_name',
        'cac_regno',
        'date_of_incorporation',
        'nature_of_business',
        'industry',
        'business_address',
        'website',
        'business_email',
        'country',
        'tax_id',
        'business_type',
        'status',
        'onboarding_step',
        'serial_number',
        'terminal_type',
        'merchant_id',
        'bank_name',
        'bank_code',
        'bank_account_name',
        'bank_account_no',
        'terminal_id',
        'terminal_ids',
        'terminal_serial_nos',
        'device_id',
        'years_in_business',
        'business_phone',
        'years_at_office_location',
        'company_id',
        'branch_id',
        'staff_name',
        'logo',
        'caution_fee_paid',
        'rejection_reason',
        'rejected_at',
    ];

    //cast
    protected $casts = [
        'date_of_incorporation' => 'date',
        'available_balance' => 'float',
        'ledger_balance' => 'float',
        'company_id' => 'integer',
        'branch_id' => 'integer',
        'borrower_id' => 'integer',
        'terminal_ids' => 'array',
        'terminal_serial_nos' => 'array',   
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];



    public function directors()
    {
        return $this->hasMany(Director::class);
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function nextOfKin()
    {
        return $this->hasOneThrough(
            NextOfKin::class,
            Borrower::class,
            'id',           // Foreign key on Borrowers table
            'borrower_id',  // Foreign key on NextOfKin table
            'borrower_id',  // Local key on this model
            'id'            // Local key on Borrower model
        );
    }

    public function kycDocuments()
    {
        return $this->hasMany(KycDocument::class, 'business_id');
    }


    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }
}

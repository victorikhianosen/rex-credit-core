<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\SoftDeletes;


class LoanApplication extends Model
{
    use HasFactory;

    use SoftDeletes; // Enable soft delete

    protected $fillable = [
        'first_name',
        'last_name',
        'middle_name',
        'dob',
        'phone',
        'other_phone',
        'bvn',
        'bvn_verification_id',
        'nin',
        'nin_verification_id',
        'email',
        'gender',
        'address',
        'state',
        'employment_type',
        'employer',
        'ippis',
        'employment_date',
        'grade_level',
        'net_pay',
        'tenor',
        'loan_amount',
        'purpose',
        'customer_status',
        'photo',
        'id_card',
        'payslip',
        'bank_statement',
        'account_officer_code',
        'officer_email',
        'feedback',
        'agreement',
        'bank_name',
        'genda',
        'command',
        'next_of_kin_name',
        'next_of_kin_phone',
        'next_of_kin_relationship',
        'account_name',
        'loan_form',
        'status',
        'other_files',
        'account_number',
        'customer_details',
        'credit_approval',
        'audit_approval',
        'manager_approval',
        'loan_product',
        'officer_name',
        'in_charge',
        'rejection_reason',
        'approved_amount',
        'approved_tenor',
        'branch_id',
        'company_id',
        'loan_officer_id',
        'loan_status',
        'loan_title',
        'borrower_id',
        'savings_id',
        'loan_id',
        'savings_product_id',
        'savings_account_no',
        'date_approved',
        'in_charge_time',
        'pay_off', // New field for pay off amount
        'withdrawal', // New field for withdrawal amount
        'first_repayment_date',
        'loan_type',
        'data',
        'bank_statement_summary',
        'next_of_kin_address',
        'next_of_kin_email',
        'city',
        'lga',
        'client_id',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function loanProduct()
    {
        return $this->belongsTo(LoanProduct::class, 'loan_product');
    }

    public function approvals()
    {
        return $this->hasMany(Approval::class);
    }

    public function creditScore()
    {
        return $this->hasOne(CreditScore::class);
    }

    public function documents()
    {
        return $this->hasMany(LoanFile::class, 'loan_id');
    }

    public function bvnVerification()
    {
        return $this->belongsTo(IdentityVerification::class, 'bvn_verification_id');
    }

    public function ninVerification()
    {
        return $this->belongsTo(IdentityVerification::class, 'nin_verification_id');
    }

    protected $casts = [
        'data'                   => 'array',
        'bank_statement_summary' => 'array',
        'bvn'                    => \App\Casts\SafeEncrypted::class,
        'nin'                    => \App\Casts\SafeEncrypted::class,
        'dob'                    => \App\Casts\SafeEncrypted::class,
        // Integers
        'tenor'          => 'integer',
        'company_id'     => 'integer',
        'branch_id'      => 'integer',
        'borrower_id'    => 'integer',
        'savings_id'     => 'integer',
        'loan_id'        => 'integer',
        'approved_tenor' => 'integer',
        // Booleans
        'bvn_verified' => 'boolean',
        'nin_verified' => 'boolean',
        // Decimals / Money
        'net_pay'         => 'decimal:2',
        'loan_amount'     => 'decimal:2',
        'pay_off'         => 'decimal:2',
        'withdrawal'      => 'decimal:2',
        'approved_amount' => 'decimal:2',
        // Dates
        'employment_date'      => 'date',
        'date_approved'        => 'date',
        'first_repayment_date' => 'date',
        'in_charge_time'       => 'datetime',
        'created_at'           => 'datetime',
        'updated_at'           => 'datetime',
    ];

    /** A short reference the applicant can quote and track their application with. */
    public static function newReference(): string
    {
        do {
            $reference = 'LA-' . now()->format('ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6));
        } while (static::withoutGlobalScopes()->where('reference', $reference)->exists());

        return $reference;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InterestAccrual extends Model
{
    use HasFactory;

    protected $casts = [
        // Money
        'interest_per_annum'      => 'decimal:6',
        'interest_per_day'        => 'decimal:6',
        'daily_accrued_interest'  => 'decimal:6',
        // Integers
        'link_id'     => 'integer',
        'borrower_id' => 'integer',
        'company_id'  => 'integer',
        'branch_id'   => 'integer',
        'no_of_days'  => 'integer',
        // Dates
        'start_date'       => 'date',
        'last_accrual_date' => 'date',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
    ];

    protected $fillable = [
        'link_type',
        'link_id',
        'borrower_id',
        'start_date',
        'interest_per_annum',
        'interest_per_day',
        'daily_accrued_interest',
        'company_id',
        'branch_id',
        'no_of_days',
        'last_accrual_date',
        'status',
    ];
    
}

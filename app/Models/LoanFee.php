<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;

class LoanFee extends Model
{
    use HasFactory;

     protected $table = 'loan_fees';




    protected $casts = [
        'company_id'      => 'integer',
        'branch_id'       => 'integer',
        'control_gl'      => 'integer',
        'deductable_fees' => 'boolean',
    ];

    // Define the fillable fields for mass assignment
    protected $fillable = [
        'name',
        'fee_calculation_type',
        'fee_percentage_of',
        'deductable_fees',
    ];


    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }
  

}

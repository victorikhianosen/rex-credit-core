<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use HasFactory;
    use SoftDeletes;

   protected $guarded = [];
   protected $casts = [
       // Integers
       'home_branch_id'             => 'integer',
       'financial_year_start_day'   => 'integer',
       'financial_year_start_month' => 'integer',

       // Decimals / Money
       'min_loan_amount'        => 'decimal:2',
       'max_loan_amount'        => 'decimal:2',
       'min_loan_interest_rate' => 'decimal:2',
       'max_loan_interest_rate' => 'decimal:2',

       // Dates
       'deleted_at'       => 'datetime',
       'branch_open_date' => 'date',
       'created_at'       => 'datetime',
       'updated_at'       => 'datetime',

       // Other
       'id' => 'int',
   ];


    // protected static function booted()
    // {
    //     static::addGlobalScope(new CompanyScope);
    // }

    public function loanProducts()
    {
        return $this->hasMany(LoanProduct::class, 'branch_id'); // 'branch_id' is the foreign key
    }

}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;

class Income extends Model
{
    use HasFactory;

    protected $guarded = ["id"];
    protected $table = "incomes";

    protected $casts = [
        // Money
        'income_amount'   => 'decimal:4',
        // Integers
        'company_id'      => 'integer',
        'branch_id'       => 'integer',
        'loan_id'         => 'integer',
        'coa_id'          => 'integer',
        'bank_account_id' => 'integer',
        // Booleans
        'is_recurring'    => 'boolean',
        // Dates
        'income_date' => 'date',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }


    public function bank()
    {
        return $this->belongsTo(BankAccount::class,  'bank_account_id', 'id');
    }

    public function coa()
    {
        return $this->belongsTo(ChartOfAccount::class,  'coa_id');
    }
}

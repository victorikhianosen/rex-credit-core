<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;

class Expense extends Model
{
    use HasFactory;

    protected $guarded = ["id"];
    protected $table = "expenses";

    protected $casts = [
        // Money
        'expense_amount'  => 'decimal:4',
        // Integers
        'company_id'      => 'integer',
        'branch_id'       => 'integer',
        'loan_id'         => 'integer',
        'coa_id'          => 'integer',
        'bank_account_id' => 'integer',
        // Booleans
        'is_recurring'    => 'boolean',
        // Dates
        'expense_date' => 'date',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }


    public function bank()
    {
        return $this->belongsTo(BankAccount::class,  'bank_account_id', 'id');
    }

    public function ExpenseType()
    {
        return $this->belongsTo(ExpenseType::class,  'expense_type', 'id');
    }


    public function coa()
    {
        return $this->belongsTo(ChartOfAccount::class,  'coa_id');
    }
}

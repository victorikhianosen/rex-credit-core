<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\SoftDeletes;

class Repayment extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = ["id"];
    protected $table = "repayments";
    static $approved = "approved";
    static $pending = "pending";

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    protected $casts = [
        // Dates
        // 'collection_date'   => 'date',
        'created_at'        => 'datetime',
        'updated_at'        => 'datetime',

        // Integers
        'borrower_id'       => 'integer',
        'loan_id'           => 'integer',
        'installment'       => 'integer',
        'paid_principal'    => 'decimal:4',
        'paid_interest'     => 'decimal:4',
        'schedule_id'       => 'integer',
        'company_id'        => 'integer',
        'branch_id'         => 'integer',
        'coa_id'            => 'integer',

        // Decimals / Money
        'total_amount_paid' => 'decimal:4',
        // Dates
        'collection_date' => 'date',
    ];


    public function Loan()
    {
        return $this->hasOne(Loan::class, "id", "loan_id");
    }

    public function bank()
    {
        return $this->belongsTo(BankAccount::class,  'bank_account_id');
    }

    public function coa()
    {
        return $this->belongsTo(ChartOfAccount::class,  'coa_id');
    }
}

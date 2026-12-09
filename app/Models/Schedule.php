<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    use HasFactory;
    use SoftDeletes;
    
    protected $guarded = [];

    protected $casts = [
        // Money
        'amount_paid'         => 'decimal:4',
        'loan_amount'         => 'decimal:4',
        'due_amount'          => 'decimal:4',
        'principal_balance'   => 'decimal:4',
        'interest_repayment'  => 'decimal:4',
        // Integers
        'loan_id'      => 'integer',
        'company_id'   => 'integer',
        'branch_id'    => 'integer',
        'installment'  => 'integer',
        'paid_principal' => 'integer',
        'paid_interest'  => 'integer',
        // Dates
        'repayment_date' => 'date',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
    ];
    static $completed = "completed";
    static $pending = "pending";

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    public function repayments() {
        return $this->hasMany(Repayment::class);
    }
    public function TotalPaid() {
        $allRepaymentsForThisSchedule = Repayment::where('status','approved')->where("schedule_id", $this->id)->sum("total_amount_paid");
        return $allRepaymentsForThisSchedule;
    }
    
    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}

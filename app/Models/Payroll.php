<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;

class Payroll extends Model
{
    use HasFactory;

    protected $guarded = ["id"];
    protected $table = "payrolls";

    protected $casts = [
        // Money
        'basic_pay'           => 'decimal:4',
        'overtime'            => 'decimal:4',
        'paid_leaves'         => 'decimal:4',
        'transport_allowance' => 'decimal:4',
        'medical_allowance'   => 'decimal:4',
        'bonus'               => 'decimal:4',
        'other_allowance'     => 'decimal:4',
        'pension'             => 'decimal:4',
        'health_insurance'    => 'decimal:4',
        'unpaid_leave'        => 'decimal:4',
        'tax_deduction'       => 'decimal:4',
        'salary_loan'         => 'decimal:4',
        'total_pay'           => 'decimal:4',
        'total_deductions'    => 'decimal:4',
        'net_pay'             => 'decimal:4',
        'paid_amount'         => 'decimal:4',
        // Integers
        'company_id'      => 'integer',
        'branch_id'       => 'integer',
        'bank_account_id' => 'integer',
        'coa_id'          => 'integer',
        // Booleans
        'is_payroll_recurring' => 'boolean',
        'send_payslip'         => 'boolean',
        // Dates
        'payroll_date' => 'date',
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

    public function coa()
    {
        return $this->belongsTo(ChartOfAccount::class,  'coa_id');
    }
}

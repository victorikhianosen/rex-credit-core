<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use App\Models\Company;
use Illuminate\Database\Eloquent\SoftDeletes;


class Journal extends Model
{
    use HasFactory;
    use SoftDeletes;
    
    protected $guarded = ["id"];
    protected $casts = [
        // Integers
        'company_id'        => 'integer',
        'branch_id'         => 'integer',
        'posted_by_user_id' => 'integer',
        'coa_id'            => 'integer',
        'borrower_id'       => 'integer',
        'terminal_id'       => 'integer',
        'link_id'           => 'integer',

        // Decimals / Money
        'tax_rate'      => 'decimal:4',
        'debit_amount'  => 'decimal:4',
        'credit_amount' => 'decimal:4',
        'balance_after' => 'decimal:4',

        // Dates
        'deleted_at'   => 'datetime',
        'journal_date' => 'date',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',

        // Other
        'id' => 'int',
    ];


    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function coa()
    {
        return $this->belongsTo(ChartOfAccount::class,  'coa_id');
    }

    public function savingsAccount()
    {
        return $this->belongsTo(Savings::class, 'link_id');
    }

    public function borrowerLink()
    {
        return $this->belongsTo(Borrower::class, 'borrower_id');
    }

    public function terminal()
    {
        return $this->belongsTo(Terminal::class, 'terminal_id');
    }

    public function borrower()
    {
        if ($this->borrower_id) {
            return $this->borrowerLink;
        }

        if ($this->link_type === 'savings') {
            return $this->savingsAccount?->borrower;
        }

        return null;
    }


    public function getBorrowerFirstName()
    {
        if ($this->link_type === 'savings' && $this->savingsAccount && $this->savingsAccount->borrower) {
            return $this->savingsAccount->borrower->first_name . ' ' . $this->savingsAccount->borrower->last_name;
        }

        return null;
    }

    public function scopeForCompanyIds($query, array $companyIds)
    {
        return $query->whereIn('company_id', $companyIds);
    }

    public function scopeForCompanyTree($query, int $companyId)
    {
        $companyIds = Company::descendantIds($companyId);

        return $query->withoutGlobalScope(CompanyScope::class)
            ->whereIn('company_id', $companyIds);
    }

    public function scopeForBorrower($query, int $borrowerId)
    {
        return $query->where('borrower_id', $borrowerId);
    }

    public function scopeForTerminal($query, int $terminalId)
    {
        return $query->where('terminal_id', $terminalId);
    }
}

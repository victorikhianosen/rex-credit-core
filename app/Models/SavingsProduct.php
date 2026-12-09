<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SavingsProduct extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;
    use SoftDeletes;

    protected $table = 'savings_products';
    protected $guarded = ['id'];

    protected $fillable = [
        'allow_savings_overdrawn',
        'overdraft_interest_rate',
        'overdraft_limit',
        "company_id",
        "branch_id",
        "product_name",
        "display_name",
        "account_type",
        "configuration",
        "allow_duplicate_transactions",
        "interest_rate_per_annum",
        'withholding_tax_rate',
        'cot_rate',
        'penalty_rate',
        'max_withdrawal_count',
        "interest_method",
        "interest_posting_frequency",
        "when_should_interest_be_added",
        "minimum_balance_for_interest_rate",
        "minimum_balance_for_withdrawal",
        "branch_ids"
    ];
    protected $casts = [
        // Integers
        'company_id' => 'integer',
        'branch_id'  => 'integer',

        // Booleans
        'allow_duplicate_transactions' => 'boolean',
        'allow_savings_overdrawn'      => 'boolean',

        // Decimals / Money
        'developer_fee_percent'             => 'decimal:2',
        'interest_rate_per_annum'           => 'decimal:2',
        'withholding_tax_rate'              => 'decimal:2',
        'cot_rate'                          => 'decimal:4',
        'penalty_rate'                      => 'decimal:2',
        'max_withdrawal_count'              => 'integer',
        'minimum_balance_for_interest_rate' => 'decimal:2',
        'minimum_balance_for_withdrawal'    => 'decimal:2',

        // Dates
        'deleted_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',

        // JSON — holds `tiers` (interest-rate tiers, see ProductRateResolver)
        'configuration' => 'array',

        // Other
        'id' => 'int',
    ];


    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    public function savings()
    {
        return $this->hasMany(Savings::class, 'savings_product_id');
    }

    public function transactionFees(): HasMany
    {
        return $this->hasMany(SavingsProductFee::class, 'savings_product_id');
    }

    public function branches()
    {
        $branchIds = explode(',', $this->branch_ids);
        return Branch::whereIn('id', $branchIds)->get();
    }
}

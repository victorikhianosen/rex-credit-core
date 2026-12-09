<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'parent_company_id',
        'company_type',
        'company_name',
        'accounting_type',
        'country',
        'website',
        'timezone',
        'currency',
        'currency_in_words',
        'date_format',
        'decimal_separator',
        'thousand_separator',
        'monthly_repayment_cycle',
        'yearly_loans_repayment_cycle',
        'days_in_month_interest_calculation',
        'days_in_year_interest_calculation',
        'city',
        'state',
        'address',
        'business_reg_number',
        'zipcode',
        'public_key',
        'secret_key',
        'active_branch_id',
        'business_date',
        'is_business_open',
        'company_logo',
        'account_number_range'
    ];
    protected $casts = [
        // Integers
        'parent_company_id'    => 'integer',
        'user_id'              => 'integer',
        'show_result_per_page' => 'integer',
        'active_branch_id'     => 'integer',

        // Booleans
        'is_business_open' => 'boolean',

        // Dates
        'deleted_at'      => 'datetime',
        'created_at'      => 'datetime',
        'updated_at'      => 'datetime',
        'setup_seeded_at' => 'datetime',
        'business_date'   => 'date',

        // Other
        'id' => 'int',
    ];

    
    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_company_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_company_id');
    }

    public function activeBranch () {
        return $this->hasOne(Branch::class, 'id', 'branch_id');
    }
    public function Branches () {
        return $this->hasMany(Branch::class, 'id', 'home_brand_id');
    }

    public static function descendantIds(int $companyId): array
    {
        $ids = [$companyId];
        $queue = [$companyId];

        while (!empty($queue)) {
            $children = self::whereIn('parent_company_id', $queue)->pluck('id')->all();
            if (empty($children)) {
                break;
            }
            $ids = array_merge($ids, $children);
            $queue = $children;
        }

        return array_values(array_unique($ids));
    }
}

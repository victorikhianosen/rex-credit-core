<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BorrowerWorkInfo extends Model
{
    use HasFactory;

    protected $table = 'borrower_work_info';

    protected $fillable = [
        'borrower_id',
        'company_id',
        'branch_id',
        'occupation',
        'employer_name',
        'employer_address',
        'employer_district',
        'religion',
        'employer_state',
        'employer_lga',
        'business_sector',
        'employer_country',
        'employer_phone',
        'annual_income',
        'bank_name',
        'bank_sort_code',
        'bank_account_number',
        'tin',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }
}

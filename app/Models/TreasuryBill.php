<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TreasuryBill extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'owner',
        'owner_id',
        'amount',
        'face_value',
        'discount_rate',
        'purchase_price',
        'interest_rate',
        'duration_days',
        'start_date',
        'maturity_date',
        'description',
        'recurring',
        'bank_gl',
        'status',
        'company_id',
        'branch_id',
        'gl_configuration'
    ];

    protected $casts = [
        'start_date' => 'date',
        'maturity_date' => 'date',
        'recurring' => 'boolean',
        'gl_configuration' => 'array',
    ];

    public function ownership()
    {
        return $this->belongsTo(Borrower::class, 'owner_id');
    }
}

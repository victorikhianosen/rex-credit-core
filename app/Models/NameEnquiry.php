<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NameEnquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'borrower_id',
        'type',
        'provider_code',
        'reference',
        'resolved_name',
        'raw_response',
        'success',
        'bank_name',
        'bank_code',
        'service_type',
        'product_code',
        'initiated_by',
        'source_ip',
    ];

    protected $casts = [
        'raw_response' => 'array',
        'success' => 'boolean',
        // Integers
        'company_id'  => 'integer',
        'branch_id'   => 'integer',
        'borrower_id' => 'integer',
        // Dates
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // === RELATIONSHIPS ===
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    // === SCOPES ===
    public function scopeSuccessful($query)
    {
        return $query->where('success', true);
    }

    public function scopeByReference($query, $reference)
    {
        return $query->where('reference', $reference);
    }
}

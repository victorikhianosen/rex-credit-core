<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;

class KycTierRequest extends Model
{
    protected $fillable = ['company_id', 'borrower_id', 'from_tier', 'to_tier', 'status', 'decision_note', 'decided_by', 'decided_at'];

    protected $casts = ['decided_at' => 'datetime', 'from_tier' => 'integer', 'to_tier' => 'integer'];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guarantor extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;
    use SoftDeletes;

    protected $casts = [
        'company_id'         => 'integer',
        'branch_id'          => 'integer',
        'loan_office_access' => 'boolean',
        'dob'                => 'date',
        'created_at'         => 'datetime',
        'updated_at'         => 'datetime',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    public function files()
    {
        return $this->hasMany(GuarantorFile::class,  'guarantor_id');
    }
    
}

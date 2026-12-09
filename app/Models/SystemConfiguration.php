<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;

class SystemConfiguration extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'data',
    ];

    protected $casts = [
        'company_id' => 'integer',
        'data' => 'array',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }
}

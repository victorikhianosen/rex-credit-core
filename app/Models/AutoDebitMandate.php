<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;

class AutoDebitMandate extends Model
{
    protected $guarded = ['id'];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }
}

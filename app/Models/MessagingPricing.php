<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;

class MessagingPricing extends Model
{
    protected $table = 'messaging_pricing';

    protected $fillable = [
        'company_id',
        'channel',
        'price_per_unit',
        'currency',
    ];

    protected $casts = [
        'company_id'     => 'integer',
        'price_per_unit' => 'decimal:4',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new CompanyScope);
    }
}

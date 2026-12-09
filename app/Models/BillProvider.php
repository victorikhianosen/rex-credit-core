<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillProvider extends Model
{
    use HasFactory;

    protected $table = 'bill_providers';

    protected $fillable = [
        'name',
        'display_name',
        'type',
        'configuration',
        'status',
        'balance',
        'balance_with_provider',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'balance_with_provider' => 'decimal:2',
        // Dates
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}

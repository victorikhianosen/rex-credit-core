<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FixedAsset extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'assets';

    protected $casts = [
        'gl_configuration' => 'array',
        'depreciation_value_over_time' => 'array',
        'book_value' => 'decimal:2',
        'replacement_value' => 'decimal:2',
        'sold_value' => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'scrap_value' => 'decimal:2',
        'net_book_value' => 'decimal:2',
    ];

    protected $fillable = [
        'asset_type',
        'name',
        'gl_configuration',
        'is_purchased_or_opening_value',
        'date',
        'book_value',
        'bank_account_id',
        'asset_sold',
        'sold_date',
        'sold_value',
        'destination_sold_bank_account_id',
        'replacement_value',
        'serial_number',
        'bought_from',
        'description_of_asset',
        'invoice_or_receipt_photo',
        'depreciation_value_over_time',
        'depreciate_rate',
        'lifespan',
        'scrap_value',
        'depreciation_frequency',
        'accumulated_depreciation',
        'net_book_value',
        'status',
        'company_id',
        'branch_id',
    ];
}

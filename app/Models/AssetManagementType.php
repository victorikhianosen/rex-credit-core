<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetManagementType extends Model
{
    protected $table = 'asset_management_types';

    protected $fillable = [
        'name',
        'category',
        'depreciation_frequency',
        'gl_configuration',
        'company_id',
        'branch_id',
    ];

    protected $casts = [
        'gl_configuration' => 'array',
    ];
}

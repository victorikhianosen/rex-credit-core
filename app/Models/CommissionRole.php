<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionRole extends Model
{
    protected $table = 'commission_roles';

    protected $fillable = [
        'role_key',
        'label',
        'percent',
        'is_active',
        'company_id',
        'branch_id',
    ];
}

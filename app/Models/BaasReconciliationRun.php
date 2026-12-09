<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaasReconciliationRun extends Model
{
    protected $guarded = [];

    protected $casts = ['report' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BaasPartnerAdmin extends Model
{
    protected $table = 'baas_partner_admins';

    protected $fillable = [
        'user_id',
        'granted_by',
        'granted_at',
        'revoked_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'granted_by' => 'integer',
        'granted_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grantedBy()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }
}

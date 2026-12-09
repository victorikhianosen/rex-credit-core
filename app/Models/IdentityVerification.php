<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IdentityVerification extends Model
{
    use HasFactory;

    protected $table = 'identity_verifications';

    protected $fillable = [
        'company_id',
        'type',
        'id_number',
        'request_payload',
        'response_payload',
        'id_photo_path',
        'status',
        'verified',
        'message',
        'source',
        'verified_at',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'verified' => 'boolean',
        'verified_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }
}

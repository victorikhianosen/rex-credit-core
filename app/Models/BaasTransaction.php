<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaasTransaction extends Model
{
    public const PENDING = 'pending';
    public const SUCCEEDED = 'succeeded';   // BaaS did it; journal not yet written
    public const FAILED = 'failed';         // BaaS definitely did not do it
    public const UNKNOWN = 'unknown';       // no answer; may or may not have happened
    public const POSTED = 'posted';         // BaaS did it and the journal is written

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'request' => 'array',
        'response' => 'array',
        'last_attempt_at' => 'datetime',
        'resolved_at' => 'datetime',
        'posted_at' => 'datetime',
    ];

    public function isFinal(): bool
    {
        return in_array($this->status, [self::FAILED, self::POSTED], true);
    }
}

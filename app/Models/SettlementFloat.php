<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tracked balance of a prefunded provider float (see SettlementFloatService).
 * Deliberately has no CompanyScope: the sync command runs without an
 * authenticated user, and controllers filter by company explicitly.
 */
class SettlementFloat extends Model
{
    public const PROVIDER_CIP = 'cip';

    protected $fillable = [
        'company_id', 'provider', 'balance', 'low_threshold', 'critical_threshold',
        'fee_per_transfer', 'alert_emails', 'last_synced_tx_id', 'last_synced_at',
        'last_alert_level', 'last_alerted_at',
    ];

    protected $casts = [
        'balance'            => 'float',
        'low_threshold'      => 'float',
        'critical_threshold' => 'float',
        'fee_per_transfer'   => 'float',
        'last_synced_tx_id'  => 'integer',
        'last_synced_at'     => 'datetime',
        'last_alerted_at'    => 'datetime',
    ];

    public function movements()
    {
        return $this->hasMany(SettlementFloatMovement::class);
    }

    public function alertEmailList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $this->alert_emails))));
    }

    /** null | 'low' | 'critical' — a zero threshold disables that level. */
    public function alertLevel(): ?string
    {
        if ($this->critical_threshold > 0 && $this->balance <= $this->critical_threshold) {
            return 'critical';
        }
        if ($this->low_threshold > 0 && $this->balance <= $this->low_threshold) {
            return 'low';
        }

        return null;
    }
}

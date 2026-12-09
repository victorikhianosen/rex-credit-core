<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A reserve → vend → finalize bill purchase recorded by rexmobileapp's
 * BillVendService (table owned by rexmobileapp, migration 2026_09_28_000002).
 * Pending / manual_review rows are settled by rexmobileapp's
 * `bills:requery-pending`; this app only lists them and can bring a re-query
 * forward.
 */
class BillVend extends Model
{
    public const UNRESOLVED = ['pending', 'manual_review'];

    protected $table = 'bill_vends';

    protected $guarded = ['*'];

    protected $casts = [
        'id'                 => 'integer',
        'company_id'         => 'integer',
        'borrower_id'        => 'integer',
        'savings_id'         => 'integer',
        'bill_provider_id'   => 'integer',
        'provider'           => 'string',
        'bill_type'          => 'string',
        'channel'            => 'string',
        'reference'          => 'string',
        'request_reference'  => 'string',
        'recipient'          => 'string',
        'amount'             => 'decimal:2',
        'fee_amount'         => 'decimal:2',
        'status'             => 'string',
        'provider_code'      => 'string',
        'provider_reference' => 'string',
        'message'            => 'string',
        'request_payload'    => 'array',
        'provider_response'  => 'array',
        'requery_attempts'   => 'integer',
        'next_requery_at'    => 'datetime',
        'last_requeried_at'  => 'datetime',
        'resolved_at'        => 'datetime',
        'created_at'         => 'datetime',
        'updated_at'         => 'datetime',
    ];
}

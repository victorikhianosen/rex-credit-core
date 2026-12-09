<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An inward NIP credit to a POS reserved account that rexmobileapp held on the
 * suspense GL instead of crediting (InwardSuspenseService there; the table and its
 * migration live in rexmobileapp). Resolved here — refund the sender, or credit
 * the merchant — with a second approver: InwardSuspenseResolutionService.
 */
class InwardSuspenseItem extends Model
{
    public const REASON_AMOUNT_MISMATCH = 'amount_mismatch';

    public const REASON_NOT_RESERVED = 'not_reserved';

    public const STATUS_OPEN = 'open';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_CREDITED_TO_MERCHANT = 'credited_to_merchant';

    public const RESOLUTION_REFUND = 'refund';

    public const RESOLUTION_CREDIT_MERCHANT = 'credit_merchant';

    protected $fillable = [
        'company_id', 'branch_id',
        'payment_reference', 'session_id', 'reason', 'amount', 'expected_amount',
        'beneficiary_account', 'narration',
        'reservation_id', 'invoice_id', 'terminal_id', 'savings_id',
        'originator_name', 'originator_account', 'originator_institution_code', 'originator_bank',
        'settlement_gl_id', 'suspense_gl_id', 'batch_ref', 'posted_at',
        'status', 'resolution_type', 'resolution_reference', 'resolution_note',
        'requested_by', 'requested_at', 'approved_by', 'approved_at', 'resolution_batch_ref',
        'payload',
    ];

    protected $casts = [
        'id' => 'integer',
        'company_id' => 'integer',
        'branch_id' => 'integer',
        'payment_reference' => 'string',
        'session_id' => 'string',
        'reason' => 'string',
        'amount' => 'decimal:2',
        'expected_amount' => 'decimal:2',
        'beneficiary_account' => 'string',
        'narration' => 'string',
        'reservation_id' => 'integer',
        'invoice_id' => 'string',
        'terminal_id' => 'integer',
        'savings_id' => 'integer',
        'originator_name' => 'string',
        'originator_account' => 'string',
        'originator_institution_code' => 'string',
        'originator_bank' => 'string',
        'settlement_gl_id' => 'integer',
        'suspense_gl_id' => 'integer',
        'batch_ref' => 'string',
        'posted_at' => 'datetime',
        'status' => 'string',
        'resolution_type' => 'string',
        'resolution_reference' => 'string',
        'resolution_note' => 'string',
        'requested_by' => 'integer',
        'requested_at' => 'datetime',
        'approved_by' => 'integer',
        'approved_at' => 'datetime',
        'resolution_batch_ref' => 'string',
        'payload' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function isPosted(): bool
    {
        return $this->batch_ref !== null;
    }
}

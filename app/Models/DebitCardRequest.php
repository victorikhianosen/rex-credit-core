<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DebitCardRequest extends Model
{
    protected $fillable = [
        'borrower_id', 'savings_id', 'company_id', 'branch_id',
        'card_type', 'card_product_code', 'name_on_card',
        'address', 'city', 'state', 'delivery_type', 'delivery_phone',
        'issuance_fee', 'fee_journal_ref',
        'status', 'current_stage', 'rejection_reason',
        'approved_by', 'approved_at', 'dispatched_at', 'delivered_at',
        'is_replacement', 'replaced_card_id',
    ];

    protected $casts = [
        'current_stage'  => 'array',
        'issuance_fee'   => 'float',
        'is_replacement' => 'boolean',
        'approved_at'    => 'datetime',
        'dispatched_at'  => 'datetime',
        'delivered_at'   => 'datetime',
    ];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function savings()
    {
        return $this->belongsTo(Savings::class);
    }

    public function card()
    {
        return $this->hasOne(DebitCard::class, 'card_request_id');
    }

    public function replacedCard()
    {
        return $this->belongsTo(DebitCard::class, 'replaced_card_id');
    }

    public static function initialStages(): array
    {
        return [
            ['name' => 'Card Requested', 'status' => false, 'description' => 'Your card request has been received',      'date' => null],
            ['name' => 'Card Linked',    'status' => false, 'description' => 'Your card has been linked to your account', 'date' => null],
            ['name' => 'Card Shipped',   'status' => false, 'description' => 'Your card is on its way to you',            'date' => null],
            ['name' => 'Card Delivered', 'status' => false, 'description' => 'Your card has been delivered to you',       'date' => null],
            ['name' => 'Card Activated', 'status' => false, 'description' => 'You have set your PIN and activated card',  'date' => null],
        ];
    }
}

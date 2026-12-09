<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;

class InterBankTransfer extends Model
{
    use HasFactory;

    protected $guarded = ["id"];
    protected $casts = [
        // Integers
        'branch_id'            => 'integer',
        'from_bank_account_id' => 'integer',
        'to_bank_account_id'   => 'integer',

        // Decimals / Money
        'transfer_amount' => 'decimal:2',

        // Dates
        'transfer_date' => 'date',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',

        // Other
        'id' => 'int',
    ];

    protected $table = "interbank_transfers";

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }


    public function from_bank()
    {
        return $this->belongsTo(BankAccount::class,  'from_bank_account_id');
    }
    public function to_bank()
    {
        return $this->belongsTo(BankAccount::class,  'to_bank_account_id');
    }
    public function branch()
    {
        return $this->belongsTo(Branch::class,  'branch_id');
    }
}

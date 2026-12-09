<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class SavingsTransaction extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = ["id"];
    protected $table = "savings_transactions";

    protected $fillable = [
        'company_id',
        'branch_id',
        'borrower_id',
        'savings_id',
        'transaction_amount',
        'balance',
        'transaction_date',
        'transaction_time',
        'transaction_type',
        'transaction_description',
        'debit',
        'credit',
        'status_id',
        'coa',
        'receipt',
        'staff_id',
        'coa_id',
        'reference', 'data', 'comment', 'channel',
        'amount_signed', 'balance_after', 'effective_at', 'posted_at',
        'category', 'financial_date', 'provider', 'session_id', 'external_response',
        // POS single-ledger terminal tags (written by rexmobileapp; read-only here).
        'serial_no', 'terminal_id', 'sub_account_number',
    ];
    protected $casts = [
        // Integers
        'company_id'              => 'integer',
        'branch_id'               => 'integer',
        'borrower_id'             => 'integer',
        'savings_id'              => 'integer',
        'reverses_transaction_id' => 'integer',

        // Decimals / Money
        'transaction_amount' => 'decimal:4',
        'balance'            => 'decimal:4',
        'amount_signed'      => 'decimal:4',
        'balance_after'      => 'decimal:4',
        'debit'              => 'decimal:4',
        'credit'             => 'decimal:4',
        'rates'              => 'decimal:6',

        // Dates
        'deleted_at'       => 'datetime',
        'transaction_date' => 'date',
        'effective_at'     => 'datetime',
        'posted_at'        => 'datetime',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',

        // Location
        'latitude'  => 'decimal:7',
        'longitude' => 'decimal:7',

        // POS terminal tags
        'serial_no'          => 'string',
        'terminal_id'        => 'integer',
        'sub_account_number' => 'string',

        // Other
        'id' => 'int',
    ];


    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
        static::addGlobalScope(new \App\Scopes\HideAbandonedTransactionsScope);
        static::creating(function ($transaction) {
            if (empty($transaction->reference)) {
                $transaction->reference = self::generateReference();
            }

            $allowed = ['admin', 'mobile', 'pos', 'whatsapp', 'system', 'web'];
            if (empty($transaction->channel) || !in_array($transaction->channel, $allowed)) {
                $transaction->channel = 'system';
            }

            $data = [];
            if (is_array($transaction->data)) {
                $data = $transaction->data;
            } elseif (is_object($transaction->data)) {
                $data = (array) $transaction->data;
            } elseif (is_string($transaction->data) && $transaction->data !== '') {
                $decoded = json_decode($transaction->data, true);
                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }

            if (empty($data['source'])) {
                if (!empty($transaction->staff_name) && is_string($transaction->staff_name)) {
                    $data['source'] = trim($transaction->staff_name);
                } elseif (!empty($transaction->posted_by_name) && is_string($transaction->posted_by_name)) {
                    $data['source'] = trim($transaction->posted_by_name);
                } elseif (!empty($transaction->staff_id)) {
                    $staffId = (int) $transaction->staff_id;
                    if (Schema::hasTable('users')) {
                        $user = User::query()->withoutGlobalScopes()->find($staffId);
                        $fullName = trim((string) (($user->first_name ?? '') . ' ' . ($user->last_name ?? '')));
                        $data['source'] = $fullName !== '' ? $fullName : ($user->name ?? ('staff_' . $staffId));
                    } else {
                        $data['source'] = 'staff_' . $staffId;
                    }
                } elseif (!app()->runningInConsole() && request()->is('api/*')) {
                    $data['source'] = 'api_triggered';
                } elseif (Auth::check()) {
                    $user = Auth::user();
                    $fullName = trim((string) (($user->first_name ?? '') . ' ' . ($user->last_name ?? '')));
                    $data['source'] = $fullName !== '' ? $fullName : ($user->name ?? 'system');
                } else {
                    $data['source'] = 'system';
                }
            }

            $transaction->data = json_encode($data);
        });
    }

   

    /**
     * Generate a unique transaction reference
     */
    public static function generateReference(): string
    {
        do {
            $reference = 'rex-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));
        } while (self::where('reference', $reference)->exists());

        return $reference;
    }

    
    public function bank()
    {
        return $this->belongsTo(BankAccount::class,  'bank_account_id', 'id');
    }

    public function coa()
    {
        return $this->belongsTo(ChartOfAccount::class,  'coa_id');
    }

    public function savings()
    {
        return $this->belongsTo(Savings::class,  'savings_id');
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class,  'borrower_id');
    }

    public function status()
    {
        return $this->belongsTo(SavingsStatus::class,  'status_id');
    }

    public function staff()
    {
        return $this->belongsTo(SavingsStatus::class,  'staff_id');
    }

    public function transactionType()
    {
        return $this->belongsTo(SavingsTransactionType::class,  'transaction_type');
    }
}

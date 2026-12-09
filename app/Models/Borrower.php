<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class Borrower extends Authenticatable implements JWTSubject
{
    use \App\Models\Concerns\Auditable;

    /** Running figures already covered by the ledger; not worth a row each time. */
    protected array $auditExclude = ['commission_balance', 'last_known_lat', 'last_known_lon', 'last_location_logged_at', 'session_version', 'fcm_token', 'totp_last_used_at', 'totp_last_used_counter'];
    use Notifiable;

    use SoftDeletes;

    protected $table = 'borrowers';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $dateFormat = 'Y-m-d H:i:s';

    use HasFactory;

    protected $fillable = [
        'first_name',
        'middle_name',
        'maiden_name',
        'last_name',
        'business_name',
        'unique_number',
        'mifos_client_id',
        'mifos_last_synced_at',
        'referral_code',
        'commission_balance',
        'gender',
        'title',
        'phone',
        'email',
        'dob',
        'address',
        'city',
        'state',
        'zipcode',
        'working_status',
        'credit_score',
        'photo',
        'description',
        'customer_status',
        'customer_type',
        'id_type',
        'id_value',
        'password',          // hashed
        'status',            // e.g. 'pending_otp','active','blocked','pnd'
        'origin',
        'phone_verified_at',
        'email_verified_at',
        'loan_officer_id',
        'landline',
        'company_id',
        'branch_id',
        'bvn',
        'nin',
        'icad_user_id',
        'passport_photo',
        'nin_slip_image',
        'sign',
        'utility_bill',
        'kyc_tier',
        'kyc_status',
        'district',
        'lga',
        'home_town',
        'place_of_birth',
        'marital_status',
        'nationality',
        'mothers_maiden_name',
        'mothers_name',
        'date_id_issued',
        'place_id_issued',
        'id_expiry_date',
        'id_issuing_authority',
        'resident_permit_number',
        'permit_issue_date',
        'permit_expiry_date',
        'is_politically_exposed',
        // Watchlist (compliance)
        'is_watchlisted',
        'watchlist_reason',
        'watchlisted_at',
        'watchlisted_by',
        // Device binding
        'device_id',
        'device_platform',
        'device_registered_at',
        'device_verified_at',
        // Google Authenticator TOTP
        'totp_secret',
        'totp_enabled_at',
        'totp_last_used_at',
    ];

    protected $hidden = [
        'password',
        'pin'
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return custom claims for JWT
     */
    public function getJWTCustomClaims()
    {
        return [];
    }

    protected $casts = [
        'liveness_attempts_reset_at' => 'datetime',
        'phone_verified_at'        => 'datetime',
        'email_verified_at'        => 'datetime',
        'email_otp_expires_at'     => 'datetime',
        'notification_preferences' => 'array',
        'kyc_tier'                 => 'integer',
        'bvn'                      => \App\Casts\SafeEncrypted::class,
        'nin'                      => \App\Casts\SafeEncrypted::class,
        'dob'                      => \App\Casts\SafeEncrypted::class,
        // Integers
        'borrower_parent_id' => 'integer',
        'branch_id'          => 'integer',
        'company_id'         => 'integer',
        // Booleans
        'wallet_created'               => 'boolean',
        'pin_created'                  => 'boolean',
        'passcode_created'             => 'boolean',
        'biometrics_created'           => 'boolean',
        'two_fa_enabled'               => 'boolean',
        'show_account_balance'         => 'boolean',
        'allow_notification'           => 'boolean',
        'updates_notification'         => 'boolean',
        'balance_changes_notification' => 'boolean',
        'is_watchlisted'                => 'boolean',
        'watchlisted_at'                => 'datetime',
        // Decimals / Money
        'commission_balance' => 'decimal:2',
        // Dates
        'otp_expires_at'    => 'datetime',
        'created_at'        => 'datetime',
        'updated_at'        => 'datetime',
        'two_fa_expires_at'      => 'datetime',
        // Location
        'last_known_lat'          => 'decimal:7',
        'last_known_lon'          => 'decimal:7',
        'last_location_logged_at' => 'datetime',
        // Device binding
        'device_registered_at' => 'datetime',
        'device_verified_at'   => 'datetime',
        // TOTP
        'totp_secret'          => \App\Casts\SafeEncrypted::class,
        'totp_enabled_at'      => 'datetime',
        'totp_last_used_at'    => 'datetime',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);

        // Keep the BVN/NIN blind indexes in step with whichever column the identity was written to.
        static::saving(function (Borrower $borrower) {
            if ($borrower->exists && ! $borrower->isDirty(['bvn', 'nin', 'id_type', 'id_value'])) {
                return;
            }
            foreach (\App\Support\IdentityHash::forBorrower($borrower) as $column => $hash) {
                $borrower->setAttribute($column, $hash);
            }
        });
    }

    protected function firstName(): Attribute
    {
        return Attribute::make(
            set: fn(?string $v) => $v !== null ? ucwords(strtolower(trim($v))) : $v,
        );
    }

    protected function lastName(): Attribute
    {
        return Attribute::make(
            set: fn(?string $v) => $v !== null ? ucwords(strtolower(trim($v))) : $v,
        );
    }

    protected function businessName(): Attribute
    {
        return Attribute::make(
            set: fn(?string $v) => $v !== null ? ucwords(strtolower(trim($v))) : $v,
        );
    }

    // Blank phone/email must be stored as null: (company_id, phone) and (company_id, email)
    // are unique, and MySQL treats '' as a value that collides while nulls never do.
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn(?string $v) => $v !== null && trim($v) !== '' ? trim($v) : null,
        );
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn(?string $v) => $v !== null && trim($v) !== '' ? trim($v) : null,
        );
    }

    public function company()
    {
        return $this->belongsTo(Company::class,  'company_id');
    }

    public function Loans()
    {
        return $this->hasMany(Loan::class);
    }


    public function OpenLoans()
    {
        return $this->hasMany(Loan::class)->where("loan_status", "21")->orWhere('loan_status', '20');
    }

    public function getOpenLoansAvailableBalanceSumAttribute()
    {
        return $this->OpenLoans()->sum('loan_amount');
    }

    public function CurrentLoanAmountRequested()
    {
        // Retrieve the first open loan's amount_requested, or return null if none
        return $this->OpenLoans->first()?->amount_requested ?? null;
    }

    public function Officer()
    {
        return $this->belongsTo(Staff::class, 'loan_officer_id');
    }


    public function savings()
    {
        return $this->hasOne(Savings::class,  'borrower_id');
    }

    public function transactions()
    {
        return $this->hasMany(SavingsTransaction::class,  'borrower_id');
    }

    public function getNameAttribute(): string
    {
        $name = trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));

        if ($name !== '') {
            return $name;
        }

        return $this->business_name ?: 'N/A';
    }

    public function name(): string
    {
        return $this->getNameAttribute();
    }

    public function isBusinessCustomer(): bool
    {
        return strtolower(trim((string) $this->customer_type)) === 'business';
    }

    /**
     * Name to show on screen: the registered business name for business
     * customers, the personal name otherwise.
     */
    public function displayName(): string
    {
        if ($this->isBusinessCustomer()) {
            $businessName = $this->business_name ?: $this->businessApplication?->business_name;

            if (filled($businessName)) {
                return $businessName;
            }
        }

        return $this->getNameAttribute();
    }

    public function groupMembers()
    {
        return $this->hasOne(BorrowersGroupMembers::class, 'borrower_id', 'id');
    }

    public function GroupName()
    {
        return $this->groupMembers ? $this->groupMembers->group->group_name : null;
    }

    public function GroupId()
    {
        return $this->groupMembers ? $this->groupMembers->group_id : null;
    }

    //get custom values for this borrower
    public function customValues()
    {
        return $this->hasMany(CustomFieldValue::class, 'borrower_id', 'id');
    }

    public function nextOfKin()
    {
        return $this->hasOne(NextOfKin::class);
    }

    public function workInfo()
    {
        return $this->hasOne(BorrowerWorkInfo::class);
    }

    public function businessApplication()
    {
        return $this->hasOne(BusinessApplication::class, 'borrower_id');
    }


    public function confirmPin(Borrower $borrower, string $inputPin): bool
    {
        // Check if PIN exists
        if (!$borrower->pin) {
            return false; // or throw an exception if PIN is required
        }

        // Verify the PIN against the hashed one
        return Hash::check($inputPin, $borrower->pin);
    }


    public function deviceChangeOtps()
    {
        return $this->hasMany(DeviceChangeOtp::class);
    }

    public function recoveryCodes()
    {
        return $this->hasMany(BorrowerRecoveryCode::class);
    }

    public function hasTotpEnabled(): bool
    {
        return $this->totp_enabled_at !== null;
    }

    public function isDeviceBound(): bool
    {
        return $this->device_id !== null && $this->device_verified_at !== null;
    }

    // ///-------Autogenerate unique numbers for borrowers sequentially
    // protected static function boot()
    // {
    //     // parent::boot();

    //     // static::creating(function ($borrower) {
    //     //     $borrower->unique_number = self::generateBorrowerNumber();
    //     // });
    // }

    // public static function generateBorrowerNumber()
    // {
    //     // Get the last borrower's number or start at a base number
    //     $lastBorrowerNumber = self::withoutGlobalScope(CompanyScope::class)->max('unique_number') ?? '1000000'; // Starting base number

    //     // Extract the numeric part using a regular expression
    //     preg_match('/(\D+)(\d+)$/', $lastBorrowerNumber, $matches);

    //     // If a match is found, increment the numeric part
    //     if (isset($matches[2])) {
    //         // Get the non-numeric prefix
    //         $prefix = $matches[1];

    //         // Convert the numeric part to an integer, increment it, and format it back to the original length
    //         $nextNumber = str_pad((int)$matches[2] + 1, strlen($matches[2]), '0', STR_PAD_LEFT);

    //         // Return the new unique number
    //         return $prefix . $nextNumber;
    //     }

    //     // If no match is found, simply increment the last borrower number normally
    //     return (string)((int)$lastBorrowerNumber + 1);
    // }
}

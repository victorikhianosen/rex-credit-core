<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class PreRegistrationOtp extends Model
{
    protected $table = 'pre_registration_otps';

    protected $fillable = [
        'company_id', 'branch_id', 'email', 'phone', 'channel', 'step',
        'otp', 'expires_at', 'verified_at', 'completed_at', 'borrower_id',
        'first_name', 'last_name', 'dob', 'id_type', 'id_value',
        'selfie_path', 'passport_media_id', 'qoreid_result', 'face_match_result',
        'bot_conversation_id',
    ];

    protected $casts = [
        'expires_at'        => 'datetime',
        'verified_at'       => 'datetime',
        'completed_at'      => 'datetime',
        'qoreid_result'     => 'array',
        'face_match_result' => 'array',
        'id_value'          => SafeEncrypted::class,
    ];

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->whereNull('completed_at');
    }

    public function scopeCompleted($query)
    {
        return $query->whereNotNull('completed_at');
    }

    public function scopeForPhone($query, string $phone)
    {
        return $query->where('phone', $phone);
    }

    public function scopeForEmail($query, string $email)
    {
        return $query->where('email', $email);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Return the key of the next personal-info field that still needs collecting.
     * Returns null when all personal-info fields are present.
     */
    public function nextPersonalField(): ?string
    {
        // Phone is only collected here when the identifier wasn't a real phone number
        // (e.g. InApp channel users whose identifier is 'app:{id}').
        if (! preg_match('/^0\d{10}$/', $this->phone ?? '')) {
            return 'phone';
        }

        foreach (['first_name', 'last_name', 'dob', 'id_type', 'id_value'] as $field) {
            if (empty($this->$field)) {
                return $field;
            }
        }
        return null;
    }

    /**
     * Human-readable prompt for each personal-info field.
     */
    public static function personalFieldPrompt(string $field): string
    {
        return match ($field) {
            'phone'      => "What is your *mobile phone number*? (e.g. 08012345678)",
            'first_name' => "What is your *first name*?",
            'last_name'  => "What is your *last name*?",
            'dob'        => "What is your *date of birth*? (e.g. 1990-05-20)",
            'id_type'    => "Do you have a *BVN* or *NIN*? Please reply with one.",
            'id_value'   => "Please enter your *ID number* (11 digits).",
            default      => "Please provide the requested information.",
        };
    }
}

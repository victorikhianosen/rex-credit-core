<?php

namespace App\Services\WhatsApp\Actions;

use App\Models\Borrower;
use App\Models\IdentityVerification;
use App\Models\PreRegistrationOtp;
use App\Scopes\CompanyScope;
use App\Services\Bot\Contracts\BotActionInterface;
use App\Services\Bot\Data\BotActionContext;
use App\Services\Bot\Data\BotActionResult;
use App\Services\Bot\Data\BotButtonMessage;
use App\Services\FileUploadService;
use App\Services\PreRegistrationService;
use App\Services\QoreIdVerificationService;
use App\Services\SavingsAccountService;
use App\Services\WhatsApp\ConversationSessionService;
use App\Services\WhatsApp\MediaDownloadService;
use App\Support\SensitiveLogSanitizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 6-step bot registration flow (WhatsApp only).
 *
 * Step registry (stored in pre_registration_otps.step):
 *   started               → prompt for email
 *   otp_sent              → waiting for 6-digit OTP
 *   otp_verified          → collecting personal info (first_name → last_name → dob → id_type → id_value)
 *   awaiting_confirmation → all fields collected; summary shown, awaiting user confirm/edit
 *   identity_verified     → Qoreid passed; waiting for selfie photo
 *   complete              → account created
 *
 * The record in pre_registration_otps is the source of truth for where the user
 * is in the flow. bot_conversations.pending_data is used only as a cache.
 */
class RegisterAction implements BotActionInterface
{
    /**
     * Keywords that must never be accepted as personal-field values.
     * "nin" and "bvn" are allowed only for the id_type field (handled separately).
     */
    private const BOT_KEYWORDS = [
        'cancel', 'stop', 'quit', 'exit', 'abort', 'nevermind', 'never mind',
        'reset', 'start over', 'restart', 'login', 'log in', 'sign in', 'signin',
        'hi', 'hello', 'hey', 'start', 'menu', 'help', 'register', 'registration',
        'confirm', 'yes', 'no', 'proceed', 'back', 'update', 'change',
        'name', 'dob', 'id', 'id number',
    ];

    /** Keywords that are valid ONLY for the id_type field. */
    private const ID_TYPE_VALUES = ['nin', 'bvn'];

    public function __construct(
        private PreRegistrationService    $preRegService,
        private MediaDownloadService      $media,
        private ConversationSessionService $sessions,
        private SavingsAccountService     $savingsAccountService,
        private FileUploadService         $uploader,
    ) {}

    // ── Entry point ───────────────────────────────────────────────────────────

    public function execute(BotActionContext $context): BotActionResult
    {
        $phone      = $context->identifier;
        $localPhone = $this->toLocalPhone($phone);
        $companyId  = (int) (config('app.company_id') ?? 9);
        $channel    = $context->channel->value;
        $session    = $context->session;
        $text       = trim((string) ($context->text ?? ''));
        $isImage    = $context->messageType === 'image';

        // Duplicate guard: already a full account?
        if ($this->preRegService->isFullyRegistered($localPhone, null, $companyId)) {
            return BotActionResult::reply(
                "You already have an account with us! 🎉\n\n"
                . "Say *login* to verify your identity, or just tell me what you'd like to do — "
                . "e.g. *check balance*, *buy airtime*, *send money*, *pay electricity*."
            );
        }

        // Load or create pre-registration record.
        $preReg = $this->preRegService->findPending(phone: $localPhone, email: null, companyId: $companyId);

        if (! $preReg) {
            $preReg = $this->preRegService->createForBot(
                $localPhone,
                $channel,
                $companyId,
                (int) $session->id
            );
        } elseif ((int) $preReg->bot_conversation_id !== (int) $session->id) {
            $preReg->update(['bot_conversation_id' => (int) $session->id]);
        }

        $step = $preReg->step ?? 'started';

        // ── Image handling ────────────────────────────────────────────────────
        if ($isImage) {
            if ($step !== 'identity_verified') {
                return BotActionResult::collect(
                    "Please send your selfie when I ask for it. " . $this->currentPrompt($preReg)
                );
            }
            return $this->handlePhoto($preReg, $context, $localPhone, $companyId, $session);
        }

        // ── Text routing by step ──────────────────────────────────────────────
        return match ($step) {
            'started'               => $this->handleEmailStep($preReg, $text),
            'otp_sent'              => $this->handleOtpStep($preReg, $text, $companyId),
            'otp_verified'          => $this->handlePersonalInfoStep($preReg, $text, $localPhone, $companyId),
            'awaiting_confirmation' => $this->handleConfirmationStep($preReg, $text, $localPhone, $companyId),
            'identity_verified'     => BotActionResult::collect(
                "Please send a clear photo of your face (selfie) to continue. Look directly at the camera. 📸"
            ),
            'complete'              => BotActionResult::reply(
                "Your account is already set up! Say *login* to verify your identity and get started."
            ),
            default                 => $this->handleEmailStep($preReg, $text),
        };
    }

    // ── Step 1: Email collection and OTP dispatch ────────────────────────────

    private function handleEmailStep(PreRegistrationOtp $preReg, string $text): BotActionResult
    {
        if (! filter_var($text, FILTER_VALIDATE_EMAIL)) {
            return BotActionResult::collect(
                "Welcome! Let's create your account.\n\n"
                . "Please enter your *email address* to get started:"
            );
        }

        $email     = strtolower($text);
        $companyId = $preReg->company_id;

        // Duplicate email check — fully registered borrower or completed pre-reg
        if ($this->preRegService->isFullyRegistered(null, $email, $companyId)) {
            return BotActionResult::reply(
                "An account already exists with that email address.\n\n"
                . "If it's yours, you can login to access your account."
            );
        }

        // Another incomplete pre-reg already holds this email (e.g. abandoned earlier attempt).
        // Adopt that record instead of colliding with the unique constraint.
        $conflicting = PreRegistrationOtp::where('company_id', $companyId)
            ->where('email', $email)
            ->where('id', '!=', $preReg->id)
            ->whereNull('completed_at')
            ->whereNull('borrower_id')
            ->latest()
            ->first();

        if ($conflicting) {
            if (empty($conflicting->phone)) {
                $conflicting->update(['phone' => $preReg->phone]);
            }
            $preReg->delete();
            $preReg = $conflicting;
            $preReg->update(['step' => 'started']);
        }

        $preReg->update(['email' => $email]);
        $this->preRegService->sendEmailOtp($preReg);
        $preReg->refresh();

        $masked = SensitiveLogSanitizer::maskEmail($email);

        return BotActionResult::collect(
            "A 6-digit verification code has been sent to *{$masked}*.\n\n"
            . "Please enter the code here to continue. It expires in 10 minutes."
        );
    }

    // ── Step 2: OTP verification ─────────────────────────────────────────────

    private function handleOtpStep(PreRegistrationOtp $preReg, string $text, int $companyId): BotActionResult
    {
        $lower = strtolower(trim($text));

        // Resend request
        if (in_array($lower, ['resend', 'resend code', 'send code', 'new code'], true)) {
            $this->preRegService->sendEmailOtp($preReg);
            $masked = SensitiveLogSanitizer::maskEmail($preReg->email);
            return BotActionResult::collect(
                "A new code has been sent to *{$masked}*. Please enter it here."
            );
        }

        $code = preg_replace('/\D/', '', $text);

        if (strlen($code) !== 6) {
            $masked = SensitiveLogSanitizer::maskEmail($preReg->email);
            return BotActionResult::collect(
                "Please enter the *6-digit code* sent to *{$masked}*. "
                . "If you didn't get the code, Type *resend* to get a new code."
            );
        }

        try {
            $valid = $this->preRegService->verifyEmailOtp($preReg, $code);
        } catch (\RuntimeException $e) {
            return BotActionResult::collect($e->getMessage());
        }

        if (! $valid) {
            return BotActionResult::collect(
                "That code is incorrect. Please try again, or type *resend* for a new code."
            );
        }

        // Advance handled inside verifyEmailOtp — step is now 'otp_verified'
        $preReg->refresh();

        $firstField = $preReg->nextPersonalField() ?? 'first_name';
        $intro      = "Email verified! ✅\n\n";

        if ($firstField === 'id_type') {
            return BotActionResult::collectWithButtons($intro . "Do you have a *BVN* or *NIN*?", self::idTypeButtons());
        }

        return BotActionResult::collect($intro . PreRegistrationOtp::personalFieldPrompt($firstField));
    }

    // ── Step 3: Personal info collection ────────────────────────────────────

    private function handlePersonalInfoStep(
        PreRegistrationOtp $preReg,
        string             $text,
        string             $localPhone,
        int                $companyId,
    ): BotActionResult {
        $next = $preReg->nextPersonalField();

        // All fields already present — show summary (never jump straight to QoreID)
        if ($next === null) {
            return $this->showRegistrationSummary($preReg);
        }

        // No input yet — show prompt for the next field
        if ($text === '') {
            return $this->fieldPromptResult($next);
        }

        // Keyword guard: never let bot commands bleed in as field values
        if ($this->isBotKeyword($next, $text)) {
            Log::info('RegisterAction: keyword blocked as field value', [
                'field'   => $next,
                'keyword' => $text,
            ]);
            return $this->fieldPromptResult($next);
        }

        // Validate and save the answer for the current field
        $error = $this->savePersonalField($preReg, $next, $text);
        if ($error) {
            return $next === 'id_type'
                ? BotActionResult::collectWithButtons($error, self::idTypeButtons())
                : BotActionResult::collect($error);
        }

        $preReg->refresh();
        $nextField = $preReg->nextPersonalField();

        if ($nextField !== null) {
            return $this->fieldPromptResult($nextField);
        }

        // All fields now collected — show summary before QoreID
        return $this->showRegistrationSummary($preReg);
    }

    // ── Step 3b: Summary confirmation / field edit ──────────────────────────

    private function handleConfirmationStep(
        PreRegistrationOtp $preReg,
        string             $text,
        string             $localPhone,
        int                $companyId,
    ): BotActionResult {
        $lower = strtolower(trim($text));

        // ── Confirm → run QoreID ──────────────────────────────────────────────
        if (in_array($lower, ['confirm', 'yes', 'proceed', 'ok', 'okay', 'sure', 'go ahead', 'submit'], true)
            || str_starts_with($lower, 'yes')
            || str_starts_with($lower, 'confirm')
        ) {
            return $this->runQoreid($preReg, $localPhone, $companyId);
        }

        // ── Field edit requests ───────────────────────────────────────────────
        $editField = $this->detectEditRequest($lower);

        if ($editField !== null) {
            $this->clearFieldsForEdit($preReg, $editField);
            // Drop back to otp_verified so handlePersonalInfoStep picks up next time
            $preReg->update(['step' => 'otp_verified']);
            $preReg->refresh();

            $firstEmpty = $preReg->nextPersonalField() ?? $editField;
            return $this->fieldPromptResult($firstEmpty);
        }

        // ── Unrecognised input → re-show summary ─────────────────────────────
        return $this->showRegistrationSummary($preReg);
    }

    /**
     * Detect which group of fields the user wants to edit.
     * Returns 'name', 'dob', or 'id' — or null if not recognised.
     */
    private function detectEditRequest(string $lower): ?string
    {
        if (in_array($lower, ['name', 'firstname', 'first name', 'lastname', 'last name', 'first_name', 'last_name', 'my name'], true)) {
            return 'name';
        }
        if (in_array($lower, ['dob', 'date', 'birth', 'birthday', 'date of birth', 'birthdate'], true)) {
            return 'dob';
        }
        if (in_array($lower, ['id', 'id number', 'nin', 'bvn', 'id type', 'id no', 'identification'], true)) {
            return 'id';
        }
        return null;
    }

    /**
     * Clear the relevant pre_reg columns when a user requests an edit.
     */
    private function clearFieldsForEdit(PreRegistrationOtp $preReg, string $editField): void
    {
        match ($editField) {
            'name' => $preReg->update(['first_name' => null, 'last_name' => null]),
            'dob'  => $preReg->update(['dob' => null]),
            'id'   => $preReg->update(['id_type' => null, 'id_value' => null]),
            default => null,
        };
    }

    /**
     * Build and return the pre-QoreID summary message.
     * Advances the pre_reg step to 'awaiting_confirmation'.
     */
    private function showRegistrationSummary(PreRegistrationOtp $preReg): BotActionResult
    {
        $preReg->update(['step' => 'awaiting_confirmation']);

        $idType  = strtoupper($preReg->id_type ?? '');
        $idValue = $preReg->id_value ?? ''; // decrypted by SafeEncrypted cast
        $maskedId = $idValue
            ? str_repeat('●', max(0, strlen($idValue) - 4)) . substr($idValue, -4)
            : '—';

        $summary = "Please review your details before we verify your identity:\n\n"
            . "• *Name:*    {$preReg->first_name} {$preReg->last_name}\n"
            . "• *DOB:*     {$preReg->dob}\n"
            . "• *ID Type:* {$idType}\n"
            . "• *ID No:*   {$maskedId}\n\n"
            . "Reply *confirm* to proceed.\n\n"
            . "To update a field, type:\n"
            . "  *name* — update your name\n"
            . "  *dob*  — update date of birth\n"
            . "  *id*   — update ID type / number";

        return BotActionResult::collect($summary);
    }

    /**
     * Save a single personal-info field after basic validation.
     * Returns an error message to show the user, or null on success.
     */
    private function savePersonalField(PreRegistrationOtp $preReg, string $field, string $text): ?string
    {
        switch ($field) {
            case 'phone':
                $digits = preg_replace('/\D/', '', $text);
                if (strlen($digits) === 13 && str_starts_with($digits, '234')) {
                    $digits = '0' . substr($digits, 3);
                }
                if (! preg_match('/^0\d{10}$/', $digits)) {
                    return "That doesn't look like a valid Nigerian phone number. Please enter an 11-digit number starting with 0 (e.g. 08012345678).";
                }
                $preReg->update(['phone' => $digits]);
                return null;

            case 'first_name':
            case 'last_name':
                if (strlen($text) < 2) {
                    return "That doesn't look like a valid name. Please enter your *{$field}*:";
                }
                $preReg->update([$field => ucfirst(strtolower($text))]);
                return null;

            case 'dob':
                $parsed = null;
                foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd/m/y'] as $fmt) {
                    // Strip internal whitespace before parsing
                    $clean = preg_replace('/\s+/', '', $text);
                    $fmtClean = str_replace([' '], '', $fmt);
                    $dt = \DateTime::createFromFormat($fmtClean, $clean);
                    if ($dt && $dt->format($fmtClean) === $clean) {
                        $parsed = $dt->format('Y-m-d');
                        break;
                    }
                }
                if (! $parsed) {
                    return "Please enter your date of birth in the format *YYYY-MM-DD* (e.g. 1990-05-20). Year-Month-Day order is important.";
                }
                $preReg->update(['dob' => $parsed]);
                return null;

            case 'id_type':
                $type = strtolower(trim($text));
                if (! in_array($type, ['bvn', 'nin'], true)) {
                    return "Please reply with *BVN* or *NIN*.";
                }
                $preReg->update(['id_type' => $type]);
                return null;

            case 'id_value':
                $digits = preg_replace('/\D/', '', $text);
                if (strlen($digits) !== 11) {
                    $idType = strtoupper($preReg->id_type ?? 'ID');
                    return "Your {$idType} must be exactly *11 digits*. Please try again.";
                }
                $preReg->update(['id_value' => $digits]);
                return null;
        }

        return null;
    }

    /**
     * Run Qoreid identity verification silently.
     * Advances step to 'identity_verified' on success.
     * Resets to 'otp_verified' + clears ID fields on failure so user can re-enter.
     */
    private function runQoreid(PreRegistrationOtp $preReg, string $localPhone, int $companyId): BotActionResult
    {
        $idType  = $preReg->id_type;
        $idValue = $preReg->id_value; // decrypted by cast

        if (! $idValue || ! in_array($idType, ['bvn', 'nin'], true)) {
            $preReg->update(['step' => 'otp_verified', 'id_type' => null, 'id_value' => null]);
            return BotActionResult::collect("Something went wrong with your ID details. " . PreRegistrationOtp::personalFieldPrompt('id_type'));
        }

        Log::info('RegisterAction: running Qoreid', [
            'phone'    => SensitiveLogSanitizer::maskPhone($localPhone),
            'id_type'  => $idType,
        ]);

        $qoreidPhone = preg_match('/^0\d{10}$/', $preReg->phone ?? '')
            ? $preReg->phone
            : $localPhone;

        $payload = [
            'firstname' => $preReg->first_name ?? '',
            'lastname'  => $preReg->last_name  ?? '',
            'dob'       => $preReg->dob        ?? null,
            'phone'     => $qoreidPhone,
            'email'     => $preReg->email      ?? '',
        ];

        $verification = $idType === 'bvn'
            ? QoreIdVerificationService::verifyBvnBasic($payload, $idValue, $companyId)
            : QoreIdVerificationService::verifyNinWithNin($payload, $idValue, $companyId);

        if (! ($verification['ok'] ?? false)) {
            $msg = $verification['message'] ?? strtoupper($idType) . ' verification failed.';
            Log::warning('RegisterAction: Qoreid verification failed', [
                'phone'   => SensitiveLogSanitizer::maskPhone($localPhone),
                'id_type' => $idType,
                'message' => $msg,
            ]);

            // Reset step to otp_verified and clear ID fields so user re-enters them,
            // then the summary will be shown again once all fields are collected.
            $preReg->update([
                'step'     => 'otp_verified',
                'id_type'  => null,
                'id_value' => null,
            ]);

            return BotActionResult::collect(
                "We couldn't verify your {$idType} details: *{$msg}*\n\n"
                . "Please double-check and try again.\n\n"
                . PreRegistrationOtp::personalFieldPrompt('id_type')
            );
        }

        $preReg->update([
            'step'          => 'identity_verified',
            'qoreid_result' => $verification,
        ]);

        return BotActionResult::collect(
            "Identity confirmed! ✅\n\n"
            . "Now please send a clear photo of your face (selfie). Look directly at the camera. 📸"
        );
    }

    // ── Step 4: Selfie photo → face match → create account ──────────────────

    private function handlePhoto(
        PreRegistrationOtp $preReg,
        BotActionContext    $context,
        string             $localPhone,
        int                $companyId,
        \App\Models\BotConversation $session,
    ): BotActionResult {
        $mediaId = $context->mediaId;
        $phone   = $context->identifier;

        $binary = $this->media->downloadBinary((string) $mediaId, $phone);
        if ($binary === null) {
            return BotActionResult::collect(
                "I couldn't download that photo. Please try sending it again."
            );
        }

        $passportPath = $this->media->saveBinary($binary, $phone, 'passport');

        $preReg->update([
            'selfie_path'       => $passportPath,
            'passport_media_id' => $mediaId,
        ]);

        $idType  = $preReg->id_type;
        $idValue = $preReg->id_value; // decrypted

        $b64Photo = base64_encode($binary);
        $meta     = [
            'photo_path' => $passportPath,
            'file_name'  => basename($passportPath),
            'mime_type'  => 'image/' . (pathinfo($passportPath, PATHINFO_EXTENSION) ?: 'jpeg'),
        ];

        $faceMatch = $idType === 'bvn'
            ? QoreIdVerificationService::verifyBvnFaceMatch($idValue, $b64Photo, $meta, $companyId)
            : QoreIdVerificationService::verifyNinFaceMatch($idValue, $b64Photo, $meta, $companyId);

        $kycStatus = ($faceMatch['ok'] ?? false) ? 'verified' : 'review';

        if ($kycStatus === 'review') {
            Log::warning('RegisterAction: face match failed — account flagged for review', [
                'phone'   => SensitiveLogSanitizer::maskPhone($localPhone),
                'message' => $faceMatch['message'] ?? null,
            ]);
        }

        $preReg->update([
            'face_match_result' => $faceMatch,
        ]);

        // ── Create borrower ───────────────────────────────────────────────────
        $existing = Borrower::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->where('phone', $localPhone)->orWhere('email', $preReg->email))
            ->where('status', 'active')
            ->first();

        if ($existing) {
            $this->sessions->attachBorrower($session, $existing->id);
            $this->preRegService->markComplete($preReg, $existing->id);
            $this->storeFaceVerification($existing->id, $idType, $idValue, $companyId, $phone, $passportPath, $faceMatch);
            return $this->buildSuccessReply($existing->first_name, $existing->last_name, $companyId, $existing->id);
        }

        $tempPassword = Hash::make(Str::random(16));

        $borrower = Borrower::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('phone', $localPhone)
            ->where('status', 'pending_otp')
            ->first();

        if ($borrower) {
            $borrower->fill([
                'first_name'        => $preReg->first_name,
                'last_name'         => $preReg->last_name,
                'email'             => $preReg->email,
                'dob'               => $preReg->dob,
                'id_type'           => $preReg->id_type,
                'id_value'          => $preReg->id_value,
                'kyc_status'        => $kycStatus,
                'status'            => 'active',
                'phone_verified_at' => now(),
                'passport_photo'    => $passportPath,
            ])->save();
        } else {
            $borrower = Borrower::create([
                'company_id'        => $companyId,
                'first_name'        => $preReg->first_name,
                'last_name'         => $preReg->last_name,
                'email'             => $preReg->email,
                'phone'             => $localPhone,
                'dob'               => $preReg->dob,
                'id_type'           => $preReg->id_type,
                'id_value'          => $preReg->id_value,
                'customer_type'     => 'Individual',
                'password'          => $tempPassword,
                'status'            => 'active',
                'kyc_status'        => $kycStatus,
                'unique_number'     => $preReg->id_value,
                'business_name'     => $preReg->first_name . ' ' . $preReg->last_name,
                'passport_photo'    => $passportPath,
                'phone_verified_at' => now(),
            ]);
        }

        $this->sessions->attachBorrower($session, $borrower->id);
        $this->preRegService->markComplete($preReg, $borrower->id);
        $this->storeFaceVerification($borrower->id, $idType, $idValue, $companyId, $phone, $passportPath, $faceMatch);

        return $this->buildSuccessReply($borrower->first_name, $borrower->last_name, $companyId, $borrower->id);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Return true when $text is a bot keyword that must never be stored as a field value.
     * "nin" and "bvn" are allowed only when the field being collected IS id_type.
     */
    private function isBotKeyword(string $field, string $text): bool
    {
        $lower = strtolower(trim($text));

        if (in_array($lower, self::BOT_KEYWORDS, true)) {
            return true;
        }

        // nin / bvn are valid answers for id_type only; for all other fields they are keywords
        if ($field !== 'id_type' && in_array($lower, self::ID_TYPE_VALUES, true)) {
            return true;
        }

        return false;
    }

    private function storeFaceVerification(
        int    $borrowerId,
        string $idType,
        string $idValue,
        int    $companyId,
        string $phone,
        string $selfiePath,
        array  $faceMatch,
    ): void {
        try {
            $idRecord = IdentityVerification::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId)
                ->where('type', $idType)
                ->where('id_number', $idValue)
                ->where('verified', true)
                ->latest()
                ->first();

            $idImagePath = null;
            if ($idRecord) {
                $idPhotoBase64 = data_get($idRecord->response_payload, "{$idType}.photo")
                    ?? data_get($idRecord->response_payload, 'applicant.photo');

                if ($idPhotoBase64) {
                    $raw    = str_contains($idPhotoBase64, ',') ? explode(',', $idPhotoBase64, 2)[1] : $idPhotoBase64;
                    $binary = base64_decode($raw, true);
                    if ($binary) {
                        $digits      = preg_replace('/\D/', '', $phone);
                        $idImagePath = 'borrower_photos/kyc/' . $digits . '/id_photo.jpg';
                        $idImagePath = $this->uploader->put($idImagePath, $binary);
                    }
                }
            }

            $similarity = (float) ($faceMatch['match_score'] ?? 0);
            $isMatch    = (bool)  ($faceMatch['match']       ?? false);

            $exists = DB::table('face_verifications')->where('borrower_id', $borrowerId)->exists();

            $payload = [
                'id_type'           => $idType,
                'bvn'               => $idType === 'bvn' ? $idValue : null,
                'nin'               => $idType === 'nin' ? $idValue : null,
                'selfie_image_path' => $selfiePath,
                'id_image_path'     => $idImagePath,
                'bvn_image_path'    => $idType === 'bvn' ? $idImagePath : null,
                'similarity_score'  => $similarity,
                'is_match'          => $isMatch,
                'status'            => $isMatch ? 'verified' : 'review',
                'rekognition_raw'   => json_encode($faceMatch['response'] ?? []),
                'updated_at'        => now(),
            ];

            if ($exists) {
                DB::table('face_verifications')->where('borrower_id', $borrowerId)->update($payload);
            } else {
                DB::table('face_verifications')->insert(array_merge($payload, [
                    'borrower_id' => $borrowerId,
                    'created_at'  => now(),
                ]));
            }

            Log::info('RegisterAction: face_verifications record saved', [
                'borrower_id'  => $borrowerId,
                'id_type'      => $idType,
                'is_match'     => $isMatch,
                'similarity'   => $similarity,
                'has_id_image' => $idImagePath !== null,
            ]);
        } catch (\Throwable $e) {
            Log::error('RegisterAction: storeFaceVerification failed', [
                'borrower_id' => $borrowerId,
                'error'       => $e->getMessage(),
            ]);
        }
    }

    private function buildSuccessReply(
        string  $firstName,
        ?string $lastName,
        int     $companyId,
        int     $borrowerId,
    ): BotActionResult {
        $result = $this->savingsAccountService->createSavingsAccount([
            'borrower_id'  => $borrowerId,
            'account_type' => 'individual',
            'company_id'   => $companyId,
            'branch_id'    => 1,
            'account_name' => $lastName ? "{$firstName} {$lastName}" : $firstName,
            'first_name'   => $firstName,
            'last_name'    => $lastName ?? '',
        ], true);

        Log::info('RegisterAction: savings account creation result', ['result' => $result]);

        $accountNumber = $result['data']['account_number'] ?? null;
        $bankName      = $result['data']['bank_name']      ?? 'Rex MFBank';
        $accountName   = $result['data']['account_name']   ?? $firstName;

        if ($accountNumber) {
            $reply = "Welcome to Rex MFBank, *{$firstName}*! 🎉\n\n"
                   . "Your account has been created successfully.\n\n"
                   . "Account Name:   *{$accountName}*\n"
                   . "Account Number: *{$accountNumber}*\n"
                   . "Bank:           *{$bankName}*\n\n"
                   . "You can now send money, buy airtime, check your balance and more. "
                   . "Say *login* to verify your identity and get started.";
        } else {
            Log::error('RegisterAction: savings account creation failed', ['borrower_id' => $borrowerId]);
            $reply = "Welcome to Rex MFBank, *{$firstName}*! ✅\n\n"
                   . "Your identity has been verified. We're finalising your account number — "
                   . "it will be ready shortly.\n\n"
                   . "Type *Open Account* anytime to check your account details and get your account number once it's ready.";
        }

        return BotActionResult::done($reply);
    }

    private function currentPrompt(PreRegistrationOtp $preReg): string
    {
        return match ($preReg->step) {
            'started'               => "Please enter your *email address* to continue.",
            'otp_sent'              => "Please enter the *6-digit code* sent to your email.",
            'otp_verified'          => PreRegistrationOtp::personalFieldPrompt($preReg->nextPersonalField() ?? 'first_name'),
            'awaiting_confirmation' => "Please reply *confirm* to proceed, or type the field you'd like to update.",
            'identity_verified'     => "Please send a *selfie photo* to continue.",
            default                 => "Please continue with your registration.",
        };
    }

    private function toLocalPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '234') && strlen($digits) === 13) {
            return '0' . substr($digits, 3);
        }
        return $phone;
    }

    private function fieldPromptResult(string $field): BotActionResult
    {
        if ($field === 'id_type') {
            return BotActionResult::collectWithButtons(
                "Do you have a *BVN* or *NIN*?",
                self::idTypeButtons(),
            );
        }

        return BotActionResult::collect(PreRegistrationOtp::personalFieldPrompt($field));
    }

    private static function idTypeButtons(): BotButtonMessage
    {
        return new BotButtonMessage(
            body:    "Do you have a *BVN* or *NIN*?",
            buttons: [
                ['id' => 'bvn', 'title' => 'BVN'],
                ['id' => 'nin', 'title' => 'NIN'],
            ],
        );
    }
}

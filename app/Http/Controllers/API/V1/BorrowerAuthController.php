<?php

namespace App\Http\Controllers\API\V1;

use App\Traits\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\CardMandate;
use App\Models\Director;
use App\Models\Guarantor;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanFile;
use App\Models\LoanFormSchema;
use App\Models\LoanProduct;
use App\Models\Repayment;
use App\Models\Savings;
use App\Models\Schedule;
use App\Services\BankStatementExtractionService;
use App\Services\FileUploadService;
use App\Services\MyBankStatementService;
use App\Services\PaymentService;
use App\Services\PaystackService;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

use App\Services\DeviceBindingService;
use App\Services\LocationService;
use App\Services\LoanRepaymentService;
use Illuminate\Support\Facades\DB;
use App\Models\NextOfKin;
use App\Scopes\CompanyScope;
use App\Http\Controllers\API\V1\KycController;
use Illuminate\Support\Facades\Log;

class BorrowerAuthController extends Controller
{
    use ApiResponse;
    use \App\Http\Traits\BuildsLoginResponse;

    public function login(Request $request)
    {
        //use email or phone to login
        $request->validate([
            'email'    => 'sometimes|string|max:100|email',
            'phone' => 'sometimes|regex:/^0\d{10}$/',
            'password' => 'required|string|min:6|max:50',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        // dd(Hash::make($request->password));

        if ($request->has('phone')) {
            $credentials = ['phone' => $request->phone, 'password' => $request->password];
        } else {
            $credentials = ['email' => $request->email, 'password' => $request->password];
        }

        if (! $token = Auth::guard('borrower')->attempt($credentials)) {
            app(AuditLogService::class)->log([
                'action' => 'login_failed',
                'category' => 'auth',
                'message' => 'Borrower login failed',
                'user_type' => 'borrower',
                'user_id' => null,
                'status_code' => 401,
            ], $request);
            return $this->error('Invalid email or password', 401);
        }

        $borrower = auth('borrower')->user(); 
        //if no company_id
        if ($borrower && $borrower->company_id === null) {
            Auth::guard('borrower')->logout();
            return $this->error('You are not registered to any company. Please contact support.', 403);
        }

        if ($borrower && ($borrower->status === 'inactive')) {
            Auth::guard('borrower')->logout();
            return $this->error('Account is inactive. Please contact support.', 403);
        }


        app(AuditLogService::class)->log([
            'action' => 'login',
            'category' => 'auth',
            'message' => 'Borrower login successful',
            'user_type' => 'borrower',
            'status_code' => 200,
        ], $request);

        // Invalidate the plain token from attempt(); we'll issue one with claims.
        Auth::guard('borrower')->logout();

        // Kill-switch: bypass all second-factor logic and return a full token directly.
        if (! config('auth.borrower_second_factor_enabled', true)) {
            $locationService = app(LocationService::class);
            $location        = $locationService->extractFromRequest($request);
            if ($location) {
                $locationService->logLoginLocation($borrower, $location['lat'], $location['lon'], $request);
            }

            $token = Auth::guard('borrower')
                ->claims(['device_verified' => true, 'totp_verified' => true])
                ->fromUser($borrower);

            return $this->respondWithToken($token, 'Login successful', $borrower);
        }

        $deviceId = $request->header('x-device-id');

        if ($deviceId) {
            return $this->handleMobileLogin($request, $borrower, $deviceId);
        }

        return $this->handleWebLogin($borrower);
    }

    private function handleMobileLogin($request, Borrower $borrower, string $deviceId): \Illuminate\Http\JsonResponse
    {
        $platform = $request->header('x-platform');
        $result   = app(DeviceBindingService::class)->check($borrower, $deviceId, $platform);

        if ($result !== 'ok') {
            // Device changed — OTP already emailed inside DeviceBindingService::check()
            $preAuth = Auth::guard('borrower')
                ->claims(['device_verified' => false, 'pre_auth' => true, 'purpose' => 'device'])
                ->fromUser($borrower);

            return $this->success([
                'status'         => 'device_change_required',
                'pre_auth_token' => $preAuth,
                'token_type'     => 'bearer',
                'message'        => 'A new device was detected. Check your email for a 6-digit code.',
            ], 'Device verification required');
        }

        // ── Location check ────────────────────────────────────────────────────
        $locationService = app(LocationService::class);
        $location        = $locationService->extractFromRequest($request);

        if ($location) {
            if ($locationService->isNewLocation($borrower, $location['lat'], $location['lon'])) {
                $otpToken = $locationService->issueLocationOtp($borrower, $location['lat'], $location['lon']);

                return $this->success([
                    'status'                => 'location_otp_required',
                    'requires_location_otp' => true,
                    'otp_token'             => $otpToken,
                    'token_type'            => 'bearer',
                    'message'               => 'New location detected. Please verify with the OTP sent to your email.',
                ], 'Location verification required');
            }

            $locationService->logLoginLocation($borrower, $location['lat'], $location['lon'], $request);
        }
        // ─────────────────────────────────────────────────────────────────────

        $token = Auth::guard('borrower')
            ->claims(['device_verified' => true])
            ->fromUser($borrower);

        return $this->respondWithToken($token, 'Login successful', $borrower);
    }

    private function handleWebLogin(Borrower $borrower): \Illuminate\Http\JsonResponse
    {
        if ($borrower->hasTotpEnabled()) {
            $preAuth = Auth::guard('borrower')
                ->claims(['totp_verified' => false, 'pre_auth' => true, 'purpose' => '2fa'])
                ->fromUser($borrower);

            return $this->success([
                'status'         => 'totp_required',
                'pre_auth_token' => $preAuth,
                'token_type'     => 'bearer',
            ], '2FA verification required');
        }

        // TOTP not yet set up — issue limited pre-auth token so they can reach the setup endpoint
        $preAuth = Auth::guard('borrower')
            ->claims(['totp_verified' => false, 'pre_auth' => true, 'purpose' => '2fa_setup'])
            ->fromUser($borrower);

        return $this->success([
            'status'         => 'totp_setup_required',
            'pre_auth_token' => $preAuth,
            'token_type'     => 'bearer',
            'message'        => 'Two-factor authentication setup is required to access your account.',
        ], '2FA setup required');
    }

    public function logout()
    {
        app(AuditLogService::class)->log([
            'action' => 'logout',
            'category' => 'auth',
            'message' => 'Borrower logout',
            'user_type' => 'borrower',
            'status_code' => 200,
        ], request());
        Auth::guard('borrower')->logout();
        return $this->success(null, 'Successfully logged out');
    }

    /**
     * Refresh token
     */
    public function refresh()
    {
        try {
            $newToken = Auth::guard('borrower')->refresh();
            return $this->respondWithToken($newToken, 'Token refreshed');
        } catch (\Exception $e) {
            return $this->error('Token refresh failed', 401, $e->getMessage());
        }
    }

    public function sessionStatus(Request $request)
    {
        $borrower = Auth::guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Session expired or invalid token', 401);
        }

        return $this->success([
            'active' => true,
            'borrower_id' => $borrower->id,
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'token_type' => 'bearer',
            'ttl_minutes' => (int) config('jwt.ttl'),
        ], 'Session is active');
    }



    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'    => 'required|email|exists:borrowers,email',
            'otp'      => 'required|numeric',
            'password' => 'required|min:6|confirmed',
        ]);

        $record = Borrower::where('email', $request->email)->first();

        // dd($request->otp,$record->otp, base64_decode($record->email_otp));
        if (!$record || decodeBorrowerId($record->email_otp) !== $request->otp) {
            return $this->error('Invalid OTP', 400);
        }

        $record->password = Hash::make($request->password);
        $record->otp = null; // Clear OTP after successful reset
        $record->save();

        return $this->success('Password reset successfully');
    }


    public function resetPin(Request $request)
    {
        $request->validate([
            'email'    => 'required|email|exists:borrowers,email',
            'otp'      => 'required|numeric',
            'pin' => 'required|min:4|confirmed',
        ]);

        $record = Borrower::where('email', $request->email)->first();

        if (!$record || decodeBorrowerId($record->email_otp) !== $request->otp) {
            return $this->error('Invalid OTP', 400);
        }

        $record->pin = Hash::make($request->pin);
        $record->otp = null; // Clear OTP after successful reset
        $record->save();

        return $this->success('Pin changed successfully');
    }

    public function changePin(Request $request)
    {
        $request->validate([
            'old_pin' => ['required', 'regex:/^[0-9]{4,6}$/'],
            'new_pin' => ['required', 'regex:/^[0-9]{4,6}$/', 'confirmed'],
        ], [
            'old_pin.regex' => 'Old PIN must be 4 to 6 digits.',
            'new_pin.regex' => 'New PIN must be 4 to 6 digits.',
        ]);

        $borrower = auth()->guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        if (!$borrower->pin) {
            return $this->error('PIN not set. Please set a transaction PIN first.', 400);
        }

        if (!Hash::check($request->old_pin, $borrower->pin)) {
            return $this->error('Old PIN is incorrect', 400);
        }

        $borrower->pin = Hash::make($request->new_pin);
        $borrower->save();

        return $this->success(null, 'PIN changed successfully');
    }

    public function deactivateAccount(Request $request)
    {
        $request->validate([
            'pin' => ['required', 'regex:/^[0-9]{4,6}$/'],
        ], [
            'pin.regex' => 'PIN must be 4 to 6 digits.',
        ]);

        $borrower = auth()->guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $borrower =  Borrower::find($borrower->id);
        if (!$borrower->pin) {
            return $this->error('PIN not set. Please set a transaction PIN first.', 400);
        }

        if (!Hash::check($request->pin, $borrower->pin)) {
            return $this->error('Invalid PIN', 400);
        }

        $borrower->status = 'inactive';
        $borrower->save();

        auth()->guard('borrower')->logout();

        return $this->success(null, 'Account deactivated successfully');
    }



    /**
     * Step 1 of pre-registration email verification.
     * Accepts email + phone, checks neither is already registered, then sends OTP to email only.
     * The companyId comes from the resolve.tenant middleware (request attribute).
     */
    public function sendPreRegistrationOtp(Request $request)
    {
        $request->validate([
            'email'     => 'required|email|max:150',
            'phone'     => 'required|string|max:20',
            'branch_id' => 'nullable|integer',
        ]);

        $email     = strtolower(trim($request->email));
        $phone     = trim($request->phone);
        $companyId = (int) $request->attributes->get('company_id', 0);
        $branchId  = $request->input('branch_id');

        // 1. Already a fully-registered borrower?
        $existing = Borrower::withoutGlobalScopes()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where(fn ($q) => $q->where('email', $email)->orWhere('phone', $phone))
            ->first(['email', 'phone']);

        if ($existing) {
            $field = $existing->email === $email ? 'email' : 'phone number';
            return $this->error("An account with this {$field} already exists. Please log in instead.", 409);
        }

        // 2. Already completed via any channel?
        $completed = \App\Models\PreRegistrationOtp::where('company_id', $companyId)
            ->completed()
            ->where(fn ($q) => $q->where('email', $email)->orWhere('phone', $phone))
            ->exists();

        if ($completed) {
            return $this->error('An account already exists for this email or phone. Please log in instead.', 409);
        }

        $otp = random_int(100000, 999999);

        // Upsert — one row per company+email; only refreshes OTP fields on conflict,
        // preserving any personal-info fields already collected.
        DB::table('pre_registration_otps')->upsert(
            [[
                'company_id'  => $companyId,
                'branch_id'   => $branchId,
                'email'       => $email,
                'phone'       => $phone,
                'channel'     => 'mobile',
                'step'        => 'otp_sent',
                'otp'         => base64_encode($otp),
                'expires_at'  => now()->addMinutes(10),
                'verified_at' => null,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]],
            ['company_id', 'email'],
            ['phone', 'otp', 'expires_at', 'verified_at', 'step', 'updated_at']
        );

        $msg  = 'Use this OTP to verify your email address before completing registration: ' . $otp;
        $msg .= "\n\nThis code expires in 10 minutes.";
        $msg .= "\n\nIf you did not request this, please ignore this message.";

        $view = view('emails.generic', ['msg' => $msg]);
        tribearcSendMail(config('app.name') . ' - Verify your email', $view, $email);

        Log::info('sendPreRegistrationOtp: OTP sent', ['email' => $email, 'company_id' => $companyId]);

        return $this->success([
            'email'      => $email,
            'expires_in' => 600,
        ], 'OTP sent successfully. Please check your email.');
    }

    /**
     * Step 2 of pre-registration email verification.
     * Validates the OTP from the DB and marks the email as verified (30 min window).
     * The /register endpoint checks this flag before creating the borrower.
     */
    public function verifyPreRegistrationOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:150',
            'otp'   => 'required|digits:6',
        ]);

        $email     = strtolower(trim($request->email));
        $companyId = (int) $request->attributes->get('company_id', 0);

        $record = DB::table('pre_registration_otps')
            ->where('company_id', $companyId)
            ->where('email', $email)
            ->first();

        if (!$record) {
            return $this->error('OTP was never requested. Please request one first.', 410);
        }

        if (now()->greaterThan($record->expires_at)) {
            return $this->error('OTP has expired. Please request a new one.', 410);
        }

        if ((string) $request->otp !== (string) base64_decode($record->otp)) {
            return $this->error('Invalid OTP.', 400);
        }

        // OTP matched — stamp verified_at and advance step
        DB::table('pre_registration_otps')
            ->where('company_id', $companyId)
            ->where('email', $email)
            ->update(['verified_at' => now(), 'step' => 'otp_verified', 'updated_at' => now()]);

        Log::info('verifyPreRegistrationOtp: email verified', ['email' => $email, 'company_id' => $companyId]);

        return $this->success([
            'email'             => $email,
            'verified'          => true,
            'valid_for_minutes' => 30,
        ], 'Email verified. You may now complete registration.');
    }

    public function sendResetOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:borrowers,email',
        ]);

        $borrower = Borrower::where('email', $request->email)->first();
        if (!$borrower) {
            return $this->error('Borrower not found', 404);
        }

        $otp = random_int(100000, 999999);

        $borrower->email_otp            = base64_encode($otp);
        $borrower->email_otp_expires_at = now()->addMinutes(5);
        $borrower->save();

        $msg  = 'Please use the following OTP to verify your email address: ' . $otp . '. It will expire in 5 minutes.';
        $msg .= "\n\nIf you did not request this, please ignore this message.";
        $msg .= "\n\nThank you for using our service.";

        $view = view("emails.generic", ['msg' => $msg]);
        tribearcSendMail(config('app.name') . " - Your OTP is here...", $view, $borrower->email);

        return $this->success([
            'email'      => $borrower->email,
            'expires_in' => 300,
        ], 'OTP sent successfully', 200);
    }

    public function verifyResetOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:borrowers,email',
            'otp'   => 'required|string|max:6',
        ]);

        $record = Borrower::where('email', $request->email)->first();
        if (!$record) {
            return $this->error('Borrower not found', 404);
        }

        if (empty($record->email_otp) || (string) $request->otp !== (string) base64_decode($record->email_otp)) {
            return $this->error('Invalid OTP', 400);
        }

        if (!$record->email_otp_expires_at || now()->greaterThan($record->email_otp_expires_at)) {
            return $this->error('OTP has expired. Please request a new one.', 410);
        }

        $record->email_verified_at    = now();
        $record->email_otp            = null;
        $record->email_otp_expires_at = null;
        $record->save();

        return $this->success([
            'email'       => $record->email,
            'verified_at' => $record->email_verified_at->toDateTimeString(),
        ], 'Email verified successfully');
    }

    public function saveFcmToken(Request $request)
    {
        $fcmToken = $request->header('fcm_token') ?? $request->input('fcm_token');

        if (empty($fcmToken)) {
            return $this->error('fcm_token is required (header or body).', 422);
        }

        $borrower = auth()->guard('borrower')->user();
        $borrower->fcm_token = $fcmToken;
        $borrower->save();

        return $this->success(null, 'FCM token saved.');
    }

    public function testPush(Request $request)
    {
        $borrower = auth()->guard('borrower')->user();

        if (empty($borrower->fcm_token)) {
            return $this->error('No FCM token on record. Call POST /fcm-token first.', 422);
        }

        $title = $request->input('title', 'Test Notification');
        $body  = $request->input('body', 'Push notifications are working!');

        [$success, $failure] = \App\Services\FcmService::dispatchPublic(
            [$borrower->fcm_token],
            ['title' => $title, 'body' => $body, 'type' => 'general', 'uri' => ''],
            []
        );

        if ($failure > 0 && $success === 0) {
            return $this->error('FCM delivery failed. Token may be invalid or Firebase credentials are misconfigured. Check logs.', 502);
        }

        if ($failure > 0 && $success === 0) {
            return $this->error('FCM delivery failed — token may be invalid or Firebase credentials misconfigured.', 502);
        }

        return $this->success([
            'fcm_token' => substr($borrower->fcm_token, 0, 20) . '...',
            'delivered' => $success,
            'failed'    => $failure,
        ], $success > 0 ? 'Push sent. Check your device.' : 'FCM accepted but delivery unconfirmed.');
    }

    public function testSms(Request $request)
    {
        $borrower = auth()->guard('borrower')->user();

        $phone = $request->input('phone', $borrower->phone);
        if (empty($phone)) {
            return $this->error('No phone number available.', 422);
        }

        $message = $request->input('message', 'Test SMS from ' . config('app.name') . '. Notifications are working!');

        $result = \App\Services\Sms\SmsService::send($phone, $message);

        if (!$result['success']) {
            return $this->error('SMS failed: ' . $result['message'], 502);
        }

        return $this->success([
            'provider'    => config('services.sms.provider'),
            'phone'       => $phone,
            'status_code' => $result['status_code'],
            'response'    => $result['raw'],
        ], 'SMS sent successfully.');
    }

    public function getNotificationPreferences()
    {
        $borrower = Auth::guard('borrower')->user();

        $defaults = [
            'credit' => [
                'enabled'  => true,
                'push'     => true,
                'email'    => true,
                'sms'      => false,
                'whatsapp' => false,
            ],
            'debit' => [
                'enabled'  => true,
                'push'     => true,
                'email'    => true,
                'sms'      => false,
                'whatsapp' => false,
            ],
        ];

        $stored = is_array($borrower->notification_preferences)
            ? $borrower->notification_preferences
            : [];

        $preferences = array_replace_recursive($defaults, $stored);

        return $this->success($preferences, 'Notification preferences fetched');
    }

    public function updateNotificationPreferences(Request $request)
    {
        $request->validate([
            'credit'           => 'nullable|array',
            'credit.enabled'   => 'nullable|boolean',
            'credit.push'      => 'nullable|boolean',
            'credit.email'     => 'nullable|boolean',
            'credit.sms'       => 'nullable|boolean',
            'credit.whatsapp'  => 'nullable|boolean',
            'debit'            => 'nullable|array',
            'debit.enabled'    => 'nullable|boolean',
            'debit.push'       => 'nullable|boolean',
            'debit.email'      => 'nullable|boolean',
            'debit.sms'        => 'nullable|boolean',
            'debit.whatsapp'   => 'nullable|boolean',
        ]);

        $borrower = Auth::guard('borrower')->user();

        $defaults = [
            'credit' => [
                'enabled'  => true,
                'push'     => true,
                'email'    => true,
                'sms'      => false,
                'whatsapp' => false,
            ],
            'debit' => [
                'enabled'  => true,
                'push'     => true,
                'email'    => true,
                'sms'      => false,
                'whatsapp' => false,
            ],
        ];

        $stored = is_array($borrower->notification_preferences)
            ? $borrower->notification_preferences
            : [];

        $payload = [];
        foreach (['credit', 'debit'] as $type) {
            $section = [];
            foreach (['enabled', 'push', 'email', 'sms', 'whatsapp'] as $key) {
                $path = "{$type}.{$key}";
                if ($request->has($path)) {
                    $section[$key] = (bool) $request->input($path);
                }
            }
            if (!empty($section)) {
                $payload[$type] = $section;
            }
        }

        $preferences = array_replace_recursive($defaults, $stored, $payload);
        $borrower->notification_preferences = $preferences;
        $borrower->save();

        return $this->success($preferences, 'Notification preferences updated');
    }


    public function showChecklist(Request $request, $borrowerId)
    {
        $borrower = Borrower::find($borrowerId);
        if (!$borrower) {
            return $this->error('Customer not found!');
        }

        $checklist = \App\Services\TierChecklistService::getChecklist($borrower);

        return $this->success([
            'borrower_id' => $borrower->id,
            'kyc_tier' => $borrower->kyc_tier,
            'checklist'   => $checklist
        ], 'Checklist retrieved successfully', 200);
    }


    public function getEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:borrowers,email',
        ]);

        $borrower = Borrower::where('email', $request->email)->first();

        if (!$borrower) {
            return $this->error('Borrower not found', 404);
        }

        return $this->success([
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
        ], 'Borrower details retrieved successfully', 200);
    }

    //Loan application flow

    //get states in nigeria
    public function getStates()
    {
        $states = [
            'Abia',
            'Adamawa',
            'Akwa Ibom',
            'Anambra',
            'Bauchi',
            'Bayelsa',
            'Benue',
            'Borno',
            'Cross River',
            'Delta',
            'Ebonyi',
            'Edo',
            'Ekiti',
            'Enugu',
            'Gombe',
            'Imo',
            'Jigawa',
            'Kaduna',
            'Kano',
            'Katsina',
            'Kebbi',
            'Kogi',
            'Kwara',
            'Lagos',
            'Nasarawa',
            'Niger',
            'Ogun',
            'Ondo',
            'Osun',
            'Oyo',
            'Plateau',
            'Rivers     ',
            'Sokoto',
            'Taraba',
            'Yobe',
            'Zamfara',
            'FCT'
        ];

        return $this->success($states, 'States retrieved successfully', 200);
    }

    public function getIndustry()
    {
        // Fetch industries from a JSON file
        $industries = [
            "Agriculture",
            "Manufacturing",
            "Technology",
            "Finance",
            "Healthcare",
            "Education",
            "Construction",
            "Retail",
            "Transportation",
            "Hospitality"
        ];
        // dd($industries);
        return $this->success($industries, 'Industries retrieved successfully', 200);
    }

    //get list Agencies and employers in those agencies
    public function getAgencies()
    {
        //fecth agencies with employers from a json file
        $agencies = json_decode(Storage::disk('public')->get('agency.json'), true);
        return $this->success($agencies, 'Agencies retrieved successfully', 200);
    }


    public function startLoanApplication(Request $request)
    {
        //receive the loan_amount, duration, purpose, save and return the loan_id
        $request->validate([
            'loan_amount' => 'required|numeric|min:1000',
            'tenor'    => 'required|integer|min:1|max:24', // in months
            'purpose'     => 'required|string|max:255',
            'loan_type' => 'required'
        ]);

        //get borrower from auth
        $borrower = auth()->guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Unauthorized', 401);
        }

        //check if there is next of kin for the borrower
        if (!$borrower->nextOfKin) {
            // return $this->error('You must have at least on next of kin to take a loan', 422);
        }

        // dd($request->loan_type);
        //create a loan application
        $loan = LoanApplication::create([
            'borrower_id' => $borrower->id,
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'dob' => date('Y-m-d', strtotime($borrower->dob)) ?? now(),
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'gender' => $borrower->gender,
            'bvn' => $borrower->bvn,
            'address' => $borrower->address ?? " ",
            'state' => $borrower->state,
            'loan_amount' => $request->loan_amount,
            'nin' => $borrower->nin ?? null,
            'employment_type' => '',
            'employer' => '',
            'ippis' => '',
            'employment_date' => now(),
            'grade_level' => '',
            'net_pay' => 0,
            'account_name' => '',
            'customer_status' => '',
            'photo' => '',
            'id_card' => '',
            'payslip' => '',
            'loan_form' => '',
            'account_officer_code' => '',
            'agreement' => '',
            'loan_type' => $request->loan_type,
            'data' => '',
            'tenor'    => $request->tenor,
            'purpose'     => $request->purpose,
            'status'      => 'pending',
            'next_of_kin_name' => optional($borrower->nextofkin)->first_name || optional($borrower->nextofkin)->last_name
                ? trim(optional($borrower->nextofkin)->first_name . ' ' . optional($borrower->nextofkin)->last_name)
                : null,
            'next_of_kin_phone' => optional($borrower->nextofkin)->phone,
            'next_of_kin_relationship' => optional($borrower->nextofkin)->relationship,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
        ]);

        return $this->success([
            'loan_id' => base64_encode($loan->id),
            'loan_amount' => $loan->loan_amount,
            'duration' => $loan->duration,
            'purpose' => $loan->purpose,
            'status' => $loan->status,
        ], 'Loan application started successfully', 200);
    }


    //calculate loan repayment
    public function calculateRepayment(Request $request)
    {
        $request->validate([
            'loan_type' => 'required|string',
            'loan_amount' => 'required|numeric|min:1000',
            'tenor'    => 'required|integer|min:1|max:24', // in months
        ]);




        $loanAmount = $request->loan_amount;
        $tenor = $request->tenor;

        //get loan product and get interest rate
        //LoanProduct where loan_product_name is like SLS STRESS FREE



        $loanProduct = LoanProduct::where('loan_product_name', $request->loan_type)->first();

        Log::info('loan repayment', [
            'loan product' => $loanProduct
        ]);
        if (!$loanProduct) {
            return $this->error('Loan product not found', 404);
        }


        //if not greater than 0, set to 1%
        // $monthlyInterestRate = $loanProduct->interest_rate > 0 ? $loanProduct->interest_rate : 1;
        $monthlyInterestRate = $loanProduct->default_loan_interest > 0 ? $loanProduct->default_loan_interest : 1;
        $loanInterestAmount = calculateLoanInterest($request->loan_amount, $monthlyInterestRate, $request->tenor);
        $totalRepayment = $loanAmount + $loanInterestAmount;
        $monthlyRepayment =  $totalRepayment / $request->tenor;

        return $this->success([
            'loan_amount' => $loanAmount,
            'tenor' => $tenor,
            'monthly_repayment' => round($monthlyRepayment, 2),
            'total_repayment' => round($totalRepayment, 2),
            'total_interest' => round($loanInterestAmount, 2),
            'interest_rate' => $monthlyInterestRate . '%',
        ], 'Repayment calculated successfully', 200);
    }


    public function updateLoanDetails(Request $request, $loanType, $section)
    {
        $schema = LoanFormSchema::where('loan_type', $loanType)->firstOrFail();
        // Log::info('loanType', ['schema' => $schema]);



        // Only pull rules for this section
        if (!isset($schema->schema[$section])) {
            return response()->json(['message' => 'Invalid section'], 422);
        }

        //get borrower from auth
        $borrower = auth()->guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Unauthorized', 401);
        }

        //check if there is next of kin for the borrower
        if (!$borrower->nextOfKin) {
            // return $this->error('You must have at least one next of kin to take a loan', 422);
        }

        $rules = [];
        $sectionData = $schema->schema[$section];

        // financial_info (and any future section) may be a nested object of sub-groups
        // rather than a flat array of field definitions. Flatten before building rules.
        $firstItem = reset($sectionData);
        if (is_array($firstItem) && !isset($firstItem['key'])) {
            $fields = array_merge(...array_values($sectionData));
        } else {
            $fields = $sectionData;
        }

        foreach ($fields as $field) {
            if ($field['type'] === 'file') {
                // files are uploaded separately, so skip
                $rules[$field['key']] = 'sometimes|nullable|string';
            } elseif ($field['required']) {
                $rules[$field['key']] = 'sometimes|required';
            } else {
                $rules[$field['key']] = 'sometimes|nullable';
            }
        }

        // Additional fixed rules
        $rules['bank_code']            = ['nullable', 'string'];
        $rules['account_number']       = ['nullable', 'string'];
        $rules['account_name']         = ['nullable', 'string'];
        $rules['settlement_file_path'] = ['nullable', 'string'];

        // dd($rules);
        $validated = $request->validate($rules);

        $borrower = auth()->guard('borrower')->user();
        // dd($borrower->id, $loanType);
        // Find or create pending loan application for this borrower + type

        $loanId = base64_decode($request->header('Loan-ID')); // capture from headers




        $check = LoanApplication::find($loanId);
        // dd($check);
        if (!$check) return $this->error('Loan application not found!');

        if ($loanId) {
            //check if loan exist

            // Update by Loan-ID
            $updates = array_filter($request->only([
                'employment_type',
                'employer',
                'ippis',
                'employment_date',
                'grade_level',
                'net_pay',
                'account_name',
                'account_number',
                'bank_code',
                'settlement_file_path',
                'customer_status',
                'photo',
                'id_card',
                'payslip',
                'loan_form',
                'account_officer_code',
                'agreement',
            ]), fn($value) => !is_null($value) && $value !== '');

            // Defaults only for new records
            $defaults = [
                'grade_level' => '',
                'net_pay' => 0,
                'account_name' => '',
                'customer_status' => '',
                'photo' => '',
                'id_card' => '',
                'payslip' => '',
                'loan_form' => '',
                'account_officer_code' => '',
                'agreement' => '',
            ];

            $application = LoanApplication::updateOrCreate(
                ['id' => $loanId],
                $loanId ? $updates : array_merge($defaults, $updates)
            );

            // Merge new section data into JSON (do not overwrite existing)
            if (!empty($validated)) {
                $currentData = $application->data == "" ? [] : $application->data;
                $currentData[$section] = $validated;
                $application->data = $currentData;

                // If financial_info section, also persist banking fields to model columns
                if ($section === 'financial_info') {
                    if (array_key_exists('bank_code', $validated))      $application->bank_code      = $validated['bank_code'];
                    if (array_key_exists('account_number', $validated)) $application->account_number = $validated['account_number'];
                    if (array_key_exists('account_name', $validated))   $application->account_name   = $validated['account_name'];
                }

                $application->save();
            }
        }

        // else {
        //     // Update by borrower_id
        //     $application = LoanApplication::updateOrCreate(
        //         [
        //             'borrower_id' => $borrower->id,
        //         ],
        //         [
        //             'first_name' => $borrower->first_name,
        //             'last_name' => $borrower->last_name,
        //             'dob' => date('Y-m-d', strtotime($borrower->dob)) ?? now(),
        //             'email' => $borrower->email,
        //             'phone' => $borrower->phone,
        //             'gender' => $borrower->gender,
        //             'bvn' => $borrower->bvn,
        //             'address' => $borrower->address ?? " ",
        //             'state' => $borrower->state,
        //             'loan_amount' => $request->loan_amount ?? 0,
        //             'nin' => $borrower->nin,
        //             'employment_type' => $request->employment_type ?? '',
        //             'employer' => $request->employer ?? '',
        //             'ippis' => $request->ippis ?? '',
        //             'employment_date' => $request->employment_date ?? now(),
        //             'grade_level' => '',
        //             'net_pay' => 0,
        //             'account_name' => '',
        //             'customer_status' => '',
        //             'photo' => '',
        //             'id_card' => '',
        //             'payslip' => '',
        //             'loan_form' => '',
        //             'account_officer_code' => '',
        //             'agreement' => '',
        //             'loan_type' => $loanType,
        //             'tenor'    => $request->tenor ?? 0,
        //             'purpose'     => $request->purpose ?? '',
        //             'status'      => 'pending',
        //             'next_of_kin_name' => optional($borrower->nextofkin)->first_name || optional($borrower->nextofkin)->last_name
        //                 ? trim(optional($borrower->nextofkin)->first_name . ' ' . optional($borrower->nextofkin)->last_name)
        //                 : null,
        //             'next_of_kin_phone' => optional($borrower->nextofkin)->phone,
        //             'next_of_kin_relationship' => optional($borrower->nextofkin)->relationship,
        //             'company_id' => $borrower->company_id,
        //             'branch_id' => $borrower->branch_id
        //         ]
        //     );
        // }






        // If mbs_token and mbs_pin were submitted, confirm the statement only.
        // The actual fetch happens separately via POST /borrower/bank-statement/fetch-json
        // once MBS has finished processing (triggered by the user from the loan app).
        $mbsToken = $validated['mbs_token'] ?? ($application->data[$section]['mbs_token'] ?? null);
        $mbsPin   = $validated['mbs_pin']   ?? ($application->data[$section]['mbs_pin']   ?? null);

        $mbsResult = null;
        if (!empty($mbsToken) && !empty($mbsPin)) {
            $confirm = app(MyBankStatementService::class)->confirmStatement($mbsToken, $mbsPin);

            if (!$confirm['ok']) {
                return response()->json([
                    'message'   => 'Section saved but bank statement confirmation failed: ' . ($confirm['message'] ?? 'Unknown error'),
                    'id'        => $application->id,
                    'data'      => $application->data,
                    'mbs_error' => true,
                ], 422);
            }

            $mbsResult = [
                'confirmed' => true,
                'message'   => 'Bank statement confirmed. ',
                'ticket_no' => $mbsToken,
            ];
        }

        $response = [
            'message'      => 'Section submitted successfully',
            'id'           => $application->id,
            'data'         => $application->data,
            'bank_statement' => $mbsResult,
        ];

        Log::info('updateLoanDetails response', $response);

        return response()->json($response);
    }


    public function uploadLoanFile(Request $request)
    {
        $request->validate([
            'loan_id'   => 'required|string',
            'field_key' => 'required|string',
            'file'      => 'required|file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,csv,xlsx',
        ]);

        $loan_id  = base64_decode($request->input('loan_id'));
        $fieldKey = $request->input('field_key');

        \Log::info('loan id' . $loan_id);

        $loan = LoanApplication::find($loan_id);

        if (!$loan) {
            return $this->error('Loan Application not found!', 200);
        }

        $uploadedFile = $request->file('file');
        $path = app(FileUploadService::class)->store($uploadedFile, "loan_docs/{$loan_id}");

        // If this upload is a bank statement, parse it and store extracted transactions
        $isBankStatement = str_contains(strtolower($fieldKey), 'bank_statement')
            || str_contains(strtolower($fieldKey), 'bank statement');

        $extension   = strtolower($uploadedFile->getClientOriginalExtension());
        $isParseable = \in_array($extension, ['pdf', 'csv', 'xlsx']);

        if ($isBankStatement && $isParseable) {
            try {
                $extracted = app(BankStatementExtractionService::class)->extract($uploadedFile);

                $transactions = collect($extracted['transactions'] ?? [])->map(fn($t) => [
                    'Date'      => $t['date'] ?? null,
                    'Narration' => $t['narration'] ?? '',
                    'Credit'    => (float) ($t['credit'] ?? 0),
                    'Debit'     => (float) ($t['debit'] ?? 0),
                    'Balance'   => isset($t['balance']) ? (float) $t['balance'] : null,
                ])->values()->all();

                $loan->bank_statement_summary = [
                    'source'      => 'upload',
                    'file_type'   => $extracted['file_type'] ?? $extension,
                    'metadata'    => $extracted['metadata'] ?? [],
                    'diagnostics' => $extracted['diagnostics'] ?? [],
                ];
                $loan->data = [
                    ...($loan->data ?? []),
                    'bank_statement_transactions' => $transactions,
                ];
                $loan->save();

                \Log::info('Bank statement parsed on upload', [
                    'loan_id'           => $loan_id,
                    'field_key'         => $fieldKey,
                    'transaction_count' => \count($transactions),
                ]);
            } catch (\Throwable $e) {
                \Log::warning('Bank statement parse failed on upload', [
                    'loan_id'   => $loan_id,
                    'field_key' => $fieldKey,
                    'error'     => $e->getMessage(),
                ]);
            }
        }

        // Update or create the loan file record
        $existingDoc = LoanFile::where('loan_id', $loan_id)
            ->where('field_key', $fieldKey)
            ->first();

        if ($existingDoc) {
            $existingDoc->file = $path;
            $existingDoc->save();
            return $this->success($existingDoc, 'Document updated successfully', 200);
        }

        $doc = LoanFile::create([
            'loan_id'   => $loan_id,
            'field_key' => $fieldKey,
            'file'      => $path,
        ]);

        return $this->success($doc, 'Document uploaded successfully', 200);
    }


    //get loan application details
    public function getLoanApplication($loanId)
    {
        $loan = LoanApplication::find(base64_decode($loanId));

        if (!$loan) {
            return $this->error('Loan application not found!', 400);
        }

        // Convert to array first
        $loanData = $loan->toArray();

        // 1. Uploaded documents (loan_files)
        $loanFiles = LoanFile::where('loan_id', $loan->id)
            ->get();

        $loanData['uploaded_documents'] = $loanFiles;
        $loanData['data'] = $loanData['data'] ?? []; //so we don't return empty string

        // 2. Business info (business_applications)
        $business = BusinessApplication::where('borrower_id', $loan->borrower_id)
            ->first();

        if ($business) {
            $loanData['business'] = $business->toArray();

            // 3. Directors (business_directors)
            $directors = Director::where('business_application_id', $business->id)
                ->get();

            $loanData['business']['directors'] = $directors;
        } else {
            $loanData['business'] = null;
        }

        return $this->success($loanData, 'Loan application retrieved successfully', 200);
    }


    public function myLoans()
    {
        $borrower = auth()->guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Customer not found!', 400);
        }

        // Loan Applications
        $applications = LoanApplication::where('borrower_id', $borrower->id)
            ->get(['id', 'loan_amount', 'tenor', 'purpose', 'status', 'loan_type', 'created_at', 'data'])
            ->map(function ($app) {
                $loanType = strtolower($app->loan_type ?? '');
                $data = is_array($app->data) ? $app->data : (json_decode($app->data, true) ?? []);

                if (str_contains($loanType, 'invoice') && str_contains($loanType, 'discount')) {
                    $isSubmitted = !empty($data['domiciliation_letter']);
                } elseif (str_contains($loanType, 'working') && str_contains($loanType, 'capital')) {
                    $isSubmitted = !empty($data['board_resolution_letter']);
                } else {
                    $isSubmitted = !empty($data['collateral']);
                }

                return [
                    'id'           => base64_encode($app->id),
                    'loan_amount'  => $app->loan_amount,
                    'loan_type'    => $app->loan_type,
                    'tenor'        => $app->tenor,
                    'purpose'      => $app->purpose,
                    'status'       => $app->status,
                    'is_submitted' => $isSubmitted,
                    'created_at'   => $app->created_at,
                ];
            });

        // Active Loans with schedules
        $loans = Loan::with(['schedules:id,loan_id,repayment_date,due_amount,status'])
            ->where('borrower_id', $borrower->id)
            ->get([
                'id',
                'loan_amount',
                'loan_release_date',
                'interest_amount',
                'total_outstanding_amount',
                'loan_duration',
                'loan_status',
                'loan_status_name',
                'loan_title',
                'paid_principal',
                'principal_balance',
                'created_at'
            ])
            ->map(function ($loan) {
                return [
                    'id'                => base64_encode($loan->id), // encode ID
                    'loan_amount'  => $loan->loan_amount,
                    'loan_release_date' => $loan->loan_release_date,
                    'interest_amount'   => $loan->interest_amount,
                    'total_outstanding_amount'  => $loan->total_outstanding_amount,
                    'loan_duration'     => $loan->loan_duration,
                    'loan_status'       => $loan->loan_status,
                    'loan_status_name'  => $loan->loan_status_name,
                    'loan_title'        => $loan->loan_title,
                    'paid_principal'       => $loan->paid_principal,
                    'principal_balance'    => $loan->principal_balance,
                    'created_at'        => $loan->created_at,
                    'schedules'         => $loan->schedules->map(function ($s) {
                        return [
                            'id'             => base64_encode($s->id), // encode schedule ID too (optional)
                            'loan_id'        => base64_encode($s->loan_id),
                            'repayment_date' => $s->repayment_date,
                            'due_amount'     => $s->due_amount,
                            'status'         => $s->status,
                        ];
                    }),
                ];
            });

        return $this->success([
            'applications' => $applications,
            'loans'        => $loans,
            'total_loans'   => $loans->count(),
            'total_loan_amount' => $loans->sum('loan_amount'),
            'total_repayment_amount' => $loans->sum('total_outstanding_amount'),
        ]);
    }

    //get loan application details
    public function getLoanDetails($loanId)
    {
        //treat whether base64 or normal id is passed with schedules
        $loan = Loan::with(['schedules', 'repayments'])->find(base64_decode($loanId)) ?? Loan::with(['schedules', 'repayments'])->find($loanId);

        // dd($loan, $loanId, base64_decode($loanId) );
        if (!$loan) {
            return $this->error('Loan application not found!', 400);
        }

        return $this->success($loan->toArray(), 'Loan details retrieved successfully', 200);
    }


    //get loan offer
    public function getLoanOffer($loanId)
    {
        $loan = Loan::find(base64_decode($loanId));

        if (!$loan) {
            return $this->error('Loan not found', 400);
        }

        $loanIdEncoded = base64_encode($loan->id);

        $template = Storage::disk('local')->get('loan_offers/default.html');
        $type = $loan->interest_type == 'percentage' ? '%' : '';
        // Replace placeholders with loan details
        $content = str_replace([
            '{{loan_id}}',
            '{{loan_amount}}',
            '{{duration}}',
            '{{interest_rate}}',
            '{{monthly_repayment}}',
            '{{total_repayment}}',
            '{{status}}'
        ], [
            $loanIdEncoded,
            number_format($loan->loan_amount, 2),
            $loan->loan_duration . ' ' . $loan->loan_duration_period,
            $loan->loan_interest_rate . $type,
            number_format($loan->total_outstanding_amount, 2),
            number_format($loan->total_outstanding_amount, 2),
            ucfirst($loan->loan_status_name)
        ], $template);



        return $this->success([
            'loan_id'           => $loanIdEncoded,
            'loan_amount'       => $loan->loan_amount,
            'duration'          => $loan->loan_duration . ' ' . $loan->loan_duration_period,
            'interest_rate'     => $loan->loan_interest_rate . $type,
            'monthly_repayment' => $loan->loan_amount / $loan->loan_duration,
            'total_repayment'   => $loan->total_outstanding_amount,
            'status'            => $loan->loan_status_name,
            'offer_letter_html' => $content
        ], 'Loan offer retrieved successfully', 200);
    }


    //make a lump sum repayment via debit card or bank transfer
    //make next repayment or lump sum at once
    public function makeRepayment(Request $request, $loanId)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1000',
            'account_number' => 'required|digits:10'
        ]);

        $borrower = auth()->guard('borrower')->user();

        $loan = Loan::where('id', base64_decode($loanId))->where('borrower_id', $borrower->id)->first();

        if (!$loan) {
            return $this->error('Loan not found!');
        }

        $savings = Savings::where('borrower_id', $borrower->id)->where('account_number', $request->account_number)->first();
        // dd($savings);
        $amount = $request->input('amount');

        $service = new LoanRepaymentService();
        if ($loan && $savings && $amount) {
            return $service->processRepayment($loan, $savings, $amount);
        }

        return $this->error("Something went wrong!", 400);
    }



    public function repayLoan(Request $request, $loanId, PaymentService $paymentService)
    {
        $borrower = auth()->guard('borrower')->user();
        $loan = Loan::findOrFail($loanId);

        $amount = (int) ($loan->repayment_amount * 100); // convert ₦ to kobo

        $response = $paymentService->charge(
            $borrower,
            $amount,
            'Loan Repayment',
            ['loan_id' => $loan->id]
        );

        if ($response['status'] === 'success') {
            // mark repayment as successful
            $loan->repayments()->create([
                'amount' => $loan->repayment_amount,
                'status' => 'paid',
                'reference' => $response['data']['reference'] ?? null
            ]);
        }

        return response()->json($response);
    }

    public function getLoanDocuments()
    {
        // Map document names to storage paths
        $files = [
            'Offer_Letter'              => 'assets/offer_letter.pdf',
            'Letter_of_Introduction'    => 'assets/letter_of_introduction.pdf',
            'Sample_Guarantor_Letter'   => 'assets/sample_guarantor_letter.pdf',
            'Sample_Domiciliation_Letter' => 'assets/sample_domiciliation_letter.pdf',
            'Sample_Board_Resolution_Letter' => 'assets/sample_board_resolution_letter.pdf',
            'Sample_Cooperative_Resolution_Letter' => 'assets/sample_cooperative_resolution_letter.pdf',
        ];

        $result = [];

        foreach ($files as $name => $path) {
            $fullPath = public_path($path);

            if (file_exists($fullPath)) {
                $result[] = [
                    'name' => $name,
                    'url'  => asset($path), // generates full URL: https://your-app.com/assets/...
                ];
            }
        }

        return response()->json($result);
    }

    public function updateProfile(Request $request)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $request->validate([
            'account_number'      => 'required|string',
            'email'               => 'sometimes|email',
            'city'                => 'sometimes|string|max:100',
            'state'               => 'sometimes|string|max:100',
            'id_type'             => 'sometimes|string|max:50',
            'id_value'            => 'sometimes|digits:11',
            'middle_name'         => 'sometimes|string|max:100',
            'dob'                 => 'sometimes|date',
            'phone'               => 'sometimes|regex:/^0\d{10}$/',
            'address'             => 'sometimes|string|max:500',
            'next_of_kin'         => 'sometimes|array',
            'next_of_kin.first_name'   => 'sometimes|string|max:100',
            'next_of_kin.last_name'    => 'sometimes|string|max:100',
            'next_of_kin.phone'        => 'sometimes|string|max:20',
            'next_of_kin.relationship' => 'sometimes|string|max:100',
            'next_of_kin.address'      => 'sometimes|string|max:255',
            'next_of_kin.email'        => 'sometimes|email',
            // business fields
            'business_name'            => 'sometimes|string|max:255',
            'cac_regno'                => 'sometimes|string|max:100',
            'date_of_incorporation'    => 'sometimes|date',
            'nature_of_business'       => 'sometimes|string|max:255',
            'industry'                 => 'sometimes|string|max:100',
            'business_address'         => 'sometimes|string|max:500',
            'website'                  => 'sometimes|string|max:255',
            'tax_id'                   => 'sometimes|string|max:100',
            'years_in_business'        => 'sometimes|string|max:50',
            'business_phone'           => 'sometimes|string|max:20',
            'lga'                      => 'sometimes|string|max:100',
            'years_at_office_location' => 'sometimes|string|max:50',
        ]);

        // Resolve the savings account
        $savings = Savings::withoutGlobalScope(CompanyScope::class)
            ->where('account_number', $request->input('account_number'))
            ->where('borrower_id', $borrower->id)
            ->where('company_id', $borrower->company_id)
            ->first();

        if (!$savings) {
            return $this->error('Savings account not found.', 404);
        }

        // ── Borrower fields ──────────────────────────────────────────────────
        $borrowerFields = ['email', 'city', 'state', 'id_type', 'id_value', 'middle_name', 'dob', 'phone', 'address'];
        $borrowerData   = array_filter(
            $request->only($borrowerFields),
            fn($v) => !is_null($v)
        );

        if (!empty($borrowerData)) {
            // Uniqueness checks for sensitive fields — exclude current borrower
            foreach (['email', 'phone', 'id_value'] as $unique) {
                if (!isset($borrowerData[$unique])) {
                    continue;
                }
                $col = $unique === 'id_value' ? 'id_value' : $unique;
                $taken = Borrower::where('company_id', $borrower->company_id)
                    ->where($col, $borrowerData[$unique])
                    ->where('id', '!=', $borrower->id)
                    ->exists();
                if ($taken) {
                    return $this->error(ucfirst($unique) . ' is already in use by another account.', 422);
                }
            }

            $borrower->fill($borrowerData)->save();
        }

        // ── Next of kin ──────────────────────────────────────────────────────
        if ($request->has('next_of_kin') && is_array($request->input('next_of_kin'))) {
            $nok = array_filter(
                $request->input('next_of_kin'),
                fn($v) => !is_null($v)
            );

            if (!empty($nok)) {
                NextOfKin::updateOrCreate(
                    ['borrower_id' => $borrower->id],
                    array_merge($nok, [
                        'company_id' => $borrower->company_id,
                        'branch_id'  => $borrower->branch_id,
                    ])
                );
            }
        }

        // ── Business fields ──────────────────────────────────────────────────
        $accountType = strtolower((string) ($savings->account_type ?? $borrower->customer_type ?? 'individual'));

        if ($accountType === 'business') {
            $business = $savings->business_id
                ? BusinessApplication::withoutGlobalScope(CompanyScope::class)->find($savings->business_id)
                : BusinessApplication::withoutGlobalScope(CompanyScope::class)
                    ->where('borrower_id', $borrower->id)
                    ->latest()
                    ->first();

            if ($business) {
                $bizFields = [
                    'business_name', 'cac_regno', 'date_of_incorporation', 'nature_of_business',
                    'industry', 'business_address', 'website', 'tax_id',
                    'years_in_business', 'business_phone', 'lga', 'years_at_office_location',
                ];
                $bizData = array_filter(
                    $request->only($bizFields),
                    fn($v) => !is_null($v)
                );
                if (!empty($bizData)) {
                    $business->fill($bizData)->save();
                }
            }
        }

        // ── Return updated completion ─────────────────────────────────────────
        /** @var Savings $freshSavings */
        $freshSavings = Savings::withoutGlobalScope(CompanyScope::class)->find($savings->id);

        $kycController = app(KycController::class);
        $profile = $kycController->buildAccountProfile($freshSavings, app(\App\Services\FileUploadService::class));

        return $this->success([
            'account_number' => $freshSavings->account_number,
            'account_type'   => $profile['account_type'],
            'completion'     => $profile['completion'],
        ], 'Profile updated successfully');
    }
}

<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Support\TestBvns;

use App\Traits\ApiResponse;
use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Company;
use App\Models\Director;
use App\Models\WebhookLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Services\SavingsAccountService;
use App\Services\VirtualAccounts\VirtualAccountService;
use App\Events\AccountCreated;
use App\Models\AccountGlMapping;
use App\Models\AccountTierChecklist;
use App\Models\NextOfKin;
use App\Models\Savings;
use App\Services\OutwardTransferService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use App\Services\BusinessAccountService;
use App\Services\FileUploadService;
use App\Models\KycDocument;
use App\Services\QoreIdVerificationService;
use App\Mail\RegistrationIdentityFailedMail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;


class RegistrationController extends Controller
{
    use ApiResponse;

    protected BusinessAccountService $businessAccountService;
    protected VirtualAccountService $virtualAccountService;
    protected SavingsAccountService $savingsAccountService;
    protected OutwardTransferService $transferService;

    public function __construct(
        SavingsAccountService  $savingsAccountService,
        BusinessAccountService $businessAccountService,
        VirtualAccountService  $virtualAccountService,
        OutwardTransferService $transferService,
    ) {
        $this->savingsAccountService  = $savingsAccountService;
        $this->businessAccountService = $businessAccountService;
        $this->virtualAccountService  = $virtualAccountService;
        $this->transferService        = $transferService;
    }

    public function getCompany(Request $request)
    {
        try {
            $companyId = (int) $request->attributes->get('company_id');

            if (!$companyId) {
                return $this->error('Company ID not provided', 400);
            }

            $company = Company::select('id', 'company_name', 'company_logo', 'website')
                ->where('id', $companyId)
                ->first();

            if (!$company) {
                return $this->error('Company not found', 404);
            }

            // Walkthrough screens (could later come from DB or config)
            $walkthrough = [
                [
                    'image' => asset('assets/images/step1.jpeg'),
                    'title' => 'Save Smart, Reach Your Goals',
                    'description' => 'Set savings targets and let your money grow automatically with our flexible plans.',
                ],
                [
                    'image' => asset('assets/images/step2.jpeg'),
                    'title' => 'Instant Loans, Zero Stress',
                    'description' => 'Apply and receive instant loan approvals powered by your credit profile.',
                ],
                [
                    'image' => asset('assets/images/step3.jpeg'),
                    'title' => 'Pay Bills & Buy Airtime',
                    'description' => 'Top up airtime, pay electricity, internet, and more—all in one app.',
                ],
                [
                    'image' => asset('assets/images/step4.jpeg'),
                    'title' => 'Safe & Secure Transactions',
                    'description' => 'Your data and funds are protected with bank-grade security and encryption.',
                ],
            ];

            $data = [
                'company_name' => $company->company_name,
                'company_logo' => ($company->company_logo),
                'website'      => $company->website,
                'walkthrough'  => $walkthrough,
            ];

            return $this->success($data, 'Company details retrieved successfully');
        } catch (\Exception $e) {
            return $this->error(safe_api_error($e, 'Something went wrong. Please try again.'), 500);
        }
    }


    /**
     * GET /registration/status
     * Returns the current onboarding step for a mobile user so the app can
     * navigate them directly to the right screen on resume.
     */
    public function registrationStatus(Request $request): JsonResponse
    {
        $email     = strtolower(trim((string) $request->query('email', '')));
        $phone     = trim((string) $request->query('phone', ''));
        $companyId = (int) $request->attributes->get('company_id', 0);

        if (! $email && ! $phone) {
            return $this->error('Provide email or phone to check status.', 422);
        }

        $record = \App\Models\PreRegistrationOtp::where('company_id', $companyId)
            ->when($email && $phone, fn($q) => $q->where(fn($i) => $i->where('email', $email)->orWhere('phone', $phone)))
            ->when($email && ! $phone, fn($q) => $q->where('email', $email))
            ->when($phone && ! $email, fn($q) => $q->where('phone', $phone))
            ->latest()
            ->first();

        if (! $record) {
            return $this->success(['step' => null, 'registered' => false], 'No registration in progress.');
        }

        $fieldsCollected = array_keys(array_filter([
            'email'      => $record->email,
            'first_name' => $record->first_name,
            'last_name'  => $record->last_name,
            'id_type'    => $record->id_type,
        ]));

        return $this->success([
            'step'             => $record->step,
            'registered'       => $record->isComplete(),
            'channel'          => $record->channel,
            'fields_collected' => $fieldsCollected,
        ], 'Registration status retrieved.');
    }

    public function register(Request $request): JsonResponse
    {
        // dd($request->all());
        $companyId = (int) $request->attributes->get('company_id');
        $branchId  = $request->attributes->get('branch_id'); // can be null

        // Basic guard: ensure CompanyScope (if it relies on app() binding)
        app()->instance('tenant.company_id', $companyId);

        //validate information, 'customer_type' must be either 'individual' or 'business'
        $request->validate([
            'customer_type' => 'required|string|in:Individual,Business',
            'first_name'    => 'required|string|max:100',
            'last_name'     => 'required|string|max:100',
            'phone'         => 'required|regex:/^0\d{10}$/',
            'email'         => 'required|email',
            'idtype'        => 'required|string|max:10',
            'idvalue'       => 'required|digits:11',
            'password'      => 'required|string|min:6', //
            'referral_code' => 'nullable|string|max:50',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        // Email must have been verified via /send-pre-registration-otp → /verify-pre-registration-otp
        $emailNorm = strtolower(trim((string) $request->input('email')));
        $verified  = DB::table('pre_registration_otps')
            ->where('company_id', $companyId)
            ->where('email', $emailNorm)
            ->whereNotNull('verified_at')
            ->exists();

        if (!$verified) {
            return $this->error('Email address has not been verified. Please verify your email before registering.', 422);
        }

        return DB::transaction(function () use ($request, $companyId, $branchId, $emailNorm) {
            $referralCode = trim((string) $request->input('referral_code'));
            $referrer = null;
            if ($referralCode !== '') {
                $referrer = Borrower::where('company_id', $companyId)
                    ->where('referral_code', $referralCode)
                    ->first();
                if (!$referrer) {
                    return $this->error('Invalid referral code', 422);
                }
            }

            // Normalize payload keys
            $payload = [
                'customer_type' => $request->string('customer_type'),
                'first_name'    => trim((string) $request->input('first_name')),
                'last_name'     => trim((string) $request->input('last_name')),
                'phone'         => $request->string('phone'),
                'email'         => $request->input('email'),
                'id_type'       => strtolower(trim((string) $request->input('idtype'))),
                'id_value'      => $request->string('idvalue'),
                'password'      => Hash::make($request->input('password')),
            ];

            //

            // Check if a borrower with the same phone already exists under this company
            $existing = Borrower::where('company_id', $companyId)
                ->where('phone', $payload['phone'])
                ->first();

            if ($existing) {
                if ($existing->status === 'active') {
                    return $this->error('Phone number already exists', 422);
                }

                // Incomplete registration found — email must match to allow continuation
                if (strtolower(trim((string) $existing->email)) !== $emailNorm) {
                    return $this->error('Phone number already in use', 422);
                }

                // Phone + email match an incomplete registration — update and continue
                if ($referrer && $referrer->id === $existing->id) {
                    return $this->error('Self-referral is not allowed', 422);
                }

                $identityCheck = $this->verifyIdentityForRegistration(
                    $payload['id_type'],
                    (string) $payload['id_value'],
                    ['firstname' => $payload['first_name'], 'lastname' => $payload['last_name']],
                    $companyId
                );
                if (! $identityCheck['ok']) {
                    $this->notifyAdminOfIdentityFailure($payload, $emailNorm, $companyId, $identityCheck['message']);
                    return $this->error($identityCheck['message'], 422);
                }

                // Not verified yet: update record (idempotent behavior)
                $existing->fill([
                    'company_id'    => $companyId,
                    'branch_id'     => $branchId,
                    'customer_type' => $payload['customer_type'],
                    'first_name'    => $payload['first_name'],
                    'last_name'     => $payload['last_name'],
                    'email'         => $payload['email'],
                    'id_type'       => $payload['id_type'],
                    'id_value'      => $payload['id_value'],
                    'bvn'           => $payload['id_type'] === 'bvn' ? $payload['id_value'] : null,
                    'nin'           => $payload['id_type'] === 'nin' ? $payload['id_value'] : null,
                    'password'      => $payload['password'],
                    'status'        => 'pending_otp',
                ])->save();

                DB::table('identity_verifications')
                    ->where('company_id', $companyId)
                    ->where('type', $payload['id_type'])
                    ->where('id_number', (string) $payload['id_value'])
                    ->whereNull('borrower_id')
                    ->update(['borrower_id' => $existing->id]);

                $data = [
                    'borrower_id'   => $existing->id,
                    'phone'         => $existing->phone,
                    'status'        => $existing->status,
                    'first_name'    => $existing->first_name,
                    'last_name'     => $existing->last_name,
                    'email'         => $existing->email,
                    'id_type'       => $existing->id_type,
                    'id_value'      => $existing->id_value,
                    'customer_type' => $existing->customer_type,
                ];

                Log::info("Existing incomplete registration found, updating record", [
                    'borrower_id' => $existing->id,
                    'company_id'  => $companyId,
                ]);

                DB::table('pre_registration_otps')
                    ->where('company_id', $companyId)
                    ->where('email', $emailNorm)
                    ->whereNull('completed_at')
                    ->update([
                        'step'        => 'registered',
                        'first_name'  => $payload['first_name'],
                        'last_name'   => $payload['last_name'],
                        'id_type'     => $payload['id_type'],
                        'borrower_id' => $existing->id,
                        'updated_at'  => now(),
                    ]);

                return $this->success($data, 'Registration Successful!', 200);
            }

            //validate unique phone, email and id_value and not exist
            //use validator and return the right responses
            $idvalueUnique = in_array($request->input('idvalue'), TestBvns::list(), true)
                ? 'required|digits:11'
                : 'required|digits:11|unique:borrowers,id_value,NULL,id,company_id,' . $companyId;

            $validator = Validator::make($request->all(), [
                'email'   => 'required|email|unique:borrowers,email,NULL,id,company_id,' . $companyId,
                'idvalue' => $idvalueUnique,
            ], [
                'email.unique'   => 'Email already exists',
                'idvalue.unique' => $request->idvalue . ' already exists',
            ]);

            if ($validator->fails()) {
                return $this->error($validator->errors()->first(), 422);
            }

            $identityCheck = $this->verifyIdentityForRegistration(
                $payload['id_type'],
                (string) $payload['id_value'],
                ['firstname' => $payload['first_name'], 'lastname' => $payload['last_name']],
                $companyId
            );
            Log::info("Identity check for registration", [
                'id_type' => $payload['id_type'],
                'id_value' => $payload['id_value'],
                'result'   => $identityCheck,
            ]);
            if (! $identityCheck['ok']) {
                $this->notifyAdminOfIdentityFailure($payload, $emailNorm, $companyId, $identityCheck['message']);
                return $this->error($identityCheck['message'], 422);
            }

            // Create new borrower
            $borrower = Borrower::query()->create([
                'company_id'    => $companyId,
                'branch_id'     => $branchId,
                'customer_type' => $payload['customer_type'],
                'first_name'    => $payload['first_name'],
                'last_name'     => $payload['last_name'],
                'phone'         => $payload['phone'],
                'email'         => $payload['email'],
                'id_type'       => $payload['id_type'],
                'id_value'      => $payload['id_value'],
                'bvn'           => $payload['id_type'] === 'bvn' ? $payload['id_value'] : null,
                'nin'           => $payload['id_type'] === 'nin' ? $payload['id_value'] : null,
                'password'      => $payload['password'],
                'status'        => 'pending_otp',
                'unique_number' => $payload['phone'],
            ]);

            DB::table('identity_verifications')
                ->where('company_id', $companyId)
                ->where('type', $payload['id_type'])
                ->where('id_number', (string) $payload['id_value'])
                ->whereNull('borrower_id')
                ->update(['borrower_id' => $borrower->id]);

            if ($referrer && $referrer->id === $borrower->id) {
                return $this->error('Self-referral is not allowed', 422);
            }

            $data = [
                'borrower_id'   => $borrower->id,
                'phone'         => $borrower->phone,
                'status'        => $borrower->status,
                'first_name'    => $borrower->first_name,
                'last_name'     => $borrower->last_name,
                'email'         => $borrower->email,
                'id_type'       => $borrower->id_type,
                'id_value'      => $borrower->id_value,
                'customer_type' => $borrower->customer_type,
            ];

            // Advance the pre-registration record to 'registered' (do NOT delete it;
            // /face-compare will mark it 'complete' when the selfie step is done).
            DB::table('pre_registration_otps')
                ->where('company_id', $companyId)
                ->where('email', $emailNorm)
                ->whereNull('completed_at')
                ->update([
                    'step'        => 'registered',
                    'first_name'  => $payload['first_name'],
                    'last_name'   => $payload['last_name'],
                    'id_type'     => $payload['id_type'],
                    'borrower_id' => $borrower->id,
                    'updated_at'  => now(),
                ]);

            return $this->success($data, 'Registration successful.', 201);
        });
    }


    public function createAccount($data)
    {
        return $this->savingsAccountService->createSavingsAccount($data, true);
    }



    public function createWallet(Request $request)
    {

        //validate first_name, last_name, email, phone, and then create the borrower record
        $validator = Validator::make($request->all(), [
            'borrower_id' => 'required|integer',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $rawBorrowerId = (string) $request->borrower_id;
        $decodedBorrowerId = base64_decode($rawBorrowerId, true);
        if (!is_numeric($rawBorrowerId) && !is_numeric($decodedBorrowerId)) {
            return $this->error('Invalid borrower_id format.', 422);
        }
        $borrower = Borrower::where('id', $rawBorrowerId)
            ->orWhere('id', $decodedBorrowerId)
            ->first();
        if (!$borrower) {
            return $this->error('Borrower not found', 404);
        }

        $accountType = strtolower((string) $borrower->customer_type);
        if (!in_array($accountType, ['individual', 'business'], true)) {
            $accountType = !empty($borrower->business_name) ? 'business' : 'individual';
        }

        $businessId = null;
        if ($accountType === 'business') {
            $business = BusinessApplication::where('borrower_id', $borrower->id)->latest()->first();
            if ($business) {
                $businessId = $business->id;
            } else {
                return $this->error('Business application not found for this borrower.', 404);
            }
        }

        $accountName = $accountType === 'business'
            ? ($borrower->business_name ?: trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? '')))
            : trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? ''));

        //create account for borrower
        $accountData = [
            'borrower_id' => $borrower->id,
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id ?? 1,
            'account_name' => $accountName,
            'account_type' => $accountType,
            'business_id' => $businessId,
        ];

        // dd($accountData);

        $res = $this->createAccount($accountData);
        if (($res['status'] ?? null) === 409 && !empty($res['data'])) {
            \Log::warning('Account creation conflict for borrower ID ' . $borrower->id . '. Existing account data returned.', ['response' => $res]);
            return $this->success($res['data'], $res['message'] ?? 'Savings account already exists.');
        }

        if (empty($res['ok'])) {
            return $this->error($res['message'] ?? 'Wallet creation failed.', $res['status'] ?? 422);
        }

        return $this->success($res['data'] ?? $res, $res['message'] ?? 'Wallet created successfully');
    }

    public function createBorrowerWithSavings(Request $request): JsonResponse
    {
        Log::info('createBorrowerWithSavings: incoming payload', $request->except(['nin_slip']));

        $company = $request->attributes->get('company');
        if (!$company || empty($company->id)) {
            return $this->error('Company context is missing from dual auth headers.', 401);
        }

        $companyId = (int) $company->id;
        $branchId = (int) ($request->input('branch_id') ?? 1);

        // Normalize phone to local 11-digit format (0XXXXXXXXXX) before validation
        if ($request->has('phone')) {
            $phone = preg_replace('/\D/', '', (string) $request->input('phone'));
            if (str_starts_with($phone, '234') && strlen($phone) === 13) {
                $phone = '0' . substr($phone, 3);
            }
            $request->merge(['phone' => $phone]);
        }

        $hasBvn = $request->filled('bvn');

        $rules = [
            'first_name' => 'required|string|max:100',
            'last_name'  => 'required|string|max:100',
            'email' => [
                'required',
                'email',
                Rule::unique('borrowers', 'email')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'phone' => [
                'required',
                'regex:/^0\d{10}$/',
                Rule::unique('borrowers', 'phone')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'dob'      => 'required|date',
            'nin_slip' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'branch_id' => 'nullable|integer|min:1',
        ];

        if ($hasBvn) {
            $rules['bvn'] = [
                'required',
                'digits:11',
                Rule::unique('borrowers', 'bvn')->where(fn($q) => $q->where('company_id', $companyId)),
            ];
        } else {
            $rules['nin'] = [
                'required',
                'digits:11',
                Rule::unique('borrowers', 'nin')->where(fn($q) => $q->where('company_id', $companyId)),
            ];
        }

        $validator = Validator::make($request->all(), $rules, [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        return DB::transaction(function () use ($request, $companyId, $branchId, $hasBvn) {
            $identityType = $hasBvn ? 'bvn' : 'nin';
            $identityNumber = (string) ($hasBvn ? $request->input('bvn') : $request->input('nin'));
            $identityPayload = [
                'firstname' => trim((string) $request->input('first_name')),
                'lastname' => trim((string) $request->input('last_name')),
                'dob' => $request->input('dob'),
                'phone' => (string) $request->input('phone'),
                'email' => strtolower(trim((string) $request->input('email'))),
            ];

            $verification = $this->verifyIdentityForRegistration(
                $identityType,
                $identityNumber,
                $identityPayload,
                $companyId
            );

            if (!$verification['ok']) {
                return $this->error($verification['message'], 422);
            }

            $ninSlipPath = $request->hasFile('nin_slip')
                ? app(FileUploadService::class)->store($request->file('nin_slip'), 'nin_slips')
                : null;

            $borrower = Borrower::create([
                'company_id'          => $companyId,
                'branch_id'           => $branchId,
                'customer_type'       => 'individual',
                'first_name'          => trim((string) $request->input('first_name')),
                'last_name'           => trim((string) $request->input('last_name')),
                'email'               => strtolower(trim((string) $request->input('email'))),
                'phone'               => (string) $request->input('phone'),
                'dob'                 => $request->input('dob'),
                'nin'                 => $hasBvn ? null : (string) $request->input('nin'),
                'bvn'                 => $hasBvn ? (string) $request->input('bvn') : null,
                'unique_number'       => $hasBvn
                    ? (string) $request->input('bvn')
                    : (string) $request->input('nin'),
                'nin_slip_image' => $ninSlipPath,
                'password'      => Hash::make(Str::random(20)),
                'status'              => 'active',
            ]);

            $accountName = trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? ''));
            $accountData = [
                'borrower_id' => $borrower->id,
                'first_name' => $borrower->first_name,
                'last_name' => $borrower->last_name,
                'email' => $borrower->email,
                'phone' => $borrower->phone,
                'company_id' => $borrower->company_id,
                'branch_id' => $borrower->branch_id ?? 1,
                'account_name' => $accountName,
                'account_type' => 'individual',
            ];

            $res = $this->createAccount($accountData);
            if (($res['status'] ?? null) === 409 && !empty($res['data'])) {
                return $this->success([
                    'borrower_id' => $borrower->id,
                    'account_name' => $res['data']['account_name'] ?? $accountName,
                    'account_number' => $res['data']['account_number'] ?? null,
                ], $res['message'] ?? 'Savings account already exists.');
            }

            if (empty($res['ok'])) {
                return $this->error($res['message'] ?? 'Savings account creation failed.', $res['status'] ?? 422);
            }

            $payload = $res['data'] ?? [];

            return $this->success([
                'borrower_id' => $borrower->id,
                'account_name' => $payload['account_name'] ?? $accountName,
                'account_number' => $payload['account_number'] ?? null,
            ], 'Borrower and savings account created successfully.', 201);
        });
    }

    private function verifyIdentityForRegistration(string $type, string $idNumber, array $payload, ?int $companyId): array
    {

        // BVN verification does not call QoreID for now: only TestBvns::list() BVNs pass.
        if ($type === 'bvn') {
            return in_array($idNumber, TestBvns::list(), true)
                ? ['ok' => true, 'message' => 'Verification successful.']
                : ['ok' => false, 'message' => 'This BVN is not in the approved test list.'];
        }

        if ($type === 'nin') {
            return QoreIdVerificationService::verifyNinWithNin($payload, $idNumber, $companyId);
        }

        return [
            'ok' => false,
            'message' => 'Unsupported identity type.',
        ];
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $companyId = (int) $request->attributes->get('company_id');
        $phone = $request->query('phone');

        if (!$phone) {
            return $this->error('Phone number is required as query param.', 422);
        }

        $borrower = Borrower::query()
            ->where('company_id', $companyId)
            ->where('phone', $phone)
            ->first();

        if (!$borrower) {
            return $this->error('Borrower not found for this company.', 404);
        }

        if ($borrower->phone_verified_at) {
            return $this->error('Phone already verified.', 409);
        }

        $otp = random_int(100000, 999999);


        $borrower->otp = base64_encode($otp);
        $borrower->otp_expires_at = now()->addMinutes(5);
        $borrower->status = 'pending_otp';
        $borrower->save();

        //send the OTP via tribearc mail in helpers
        //define the email message for the otp
        $msg = 'Please use the following OTP to verify your phone number: ' . $otp . '. It will expire in 5 minutes.';
        $msg .= "\n\nIf you did not request this, please ignore this message.";
        $msg .= "\n\nThank you for using our service.";

        $view = view("emails.generic", ['msg' => $msg]);
        $email =  $borrower->email; //$borrower->email
        tribearcSendMail(config('app.name') . " - Your OTP is here...", $view, $email);


        return $this->success([
            'phone'      => $borrower->phone,
            'expires_in' => 300
        ], 'OTP sent successfully.');
    }


    public function verifyOtp(Request $request): JsonResponse
    {
        $companyId = (int) $request->attributes->get('company_id');

        $request->validate([
            'phone' => 'required|regex:/^0\d{10}$/',
            'otp'   => 'required|string|max:6'
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        $borrower = Borrower::query()
            ->where('company_id', $companyId)
            ->where('phone', $request->input('phone'))
            ->first();

        if (!$borrower) {
            return $this->error('Customer not found for this company.', 404);
        }

        if ($borrower->phone_verified_at) {
            return $this->error('Phone already verified.', 409);
        }

        if (!$borrower->otp_expires_at || now()->greaterThan($borrower->otp_expires_at)) {
            return $this->error('OTP has expired. Please request a new one.', 410);
        }

        if ($request->input('otp') != base64_decode($borrower->otp)) {
            return $this->error('Invalid OTP provided.', 422);
        }

        $borrower->phone_verified_at = now();
        $borrower->status = 'pending_facial';
        $borrower->otp = null;
        $borrower->otp_expires_at = null;
        $borrower->save();

        return $this->success([
            'borrower_id' => $borrower->id,
            'status'      => $borrower->status,
            'verified_at' => $borrower->phone_verified_at->toDateTimeString(),
        ], 'Email verified successfully.');
    }


    public function facialId(Request $request): JsonResponse
    {
        $companyId = (int) $request->attributes->get('company_id');

        $request->validate([
            'phone'            => 'required|regex:/^0\d{10}$/',
            'verification_id'  => 'required|string|max:100',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        $borrower = Borrower::query()
            ->where('company_id', $companyId)
            ->where('phone', $request->input('phone'))
            ->first();

        if (!$borrower) {
            return $this->error('Customer not found for this company.', 404);
        }

        if (!$borrower->phone_verified_at) {
            return $this->error('Phone must be verified before facial ID.', 400);
        }

        $borrower->facial_verification_id = $request->input('verification_id');

        //find the webkook payload in the webhook log table
        $webhookLog = WebhookLog::where('webhook_id', $request->input('verification_id'))
            ->where('source', 'qoreid')
            ->first();
        if (!$webhookLog) {
            $borrower->kyc_status === 'kyc_pending';
            $borrower->save();
            return $this->error('Facial verification pending.', 404);
        }

        // If the webhook log exists, update the borrower status, check the similarity score
        $webhookData = $webhookLog->payload;
        // dd($webhookData, $webhookData['summary']['bvn_check']['status']);

        if ($webhookData['summary']['bvn_check']['status'] == 'EXACT_MATCH' || ($webhookData['metadata']['match'] && $webhookData['metadata']['isLive'] && $webhookData['metadata']['percentageSimilarity'] > 97)) {
            $borrower->kyc_status = 'verified';
            $borrower->first_name = $webhookData['bvn']['firstname'] ?? 'Anonymous';
            $borrower->last_name = $webhookData['bvn']['lastname'] ?? 'Anonymous';
            $borrower->middle_name = $webhookData['bvn']['middlename'] ?? 'Anonymous';
            $borrower->gender = $webhookData['bvn']['gender'];
            $borrower->nin = $webhookData['bvn']['nin'] ?? null;
            $borrower->bvn = $webhookData['bvn']['bvn'] ?? $borrower->bvn; //update it or leave it as what was there before
            $borrower->dob = Carbon::createFromFormat('d-m-Y', $webhookData['bvn']['birthdate'])->toDateString() ?? null;
            $borrower->photo = $webhookData['metadata']['imageUrl'] ?? null;
            $borrower->passport_photo = $webhookData['bvn']['photo'] ?? null;
            $borrower->country = $webhookData['bvn']['nationality'] ?? null;
            $borrower->city = $webhookData['bvn']['lga_of_residence'] ?? null;
            $borrower->state = $webhookData['bvn']['state_of_residence'] ?? null;
            $borrower->status = 'pending_account';
        } else {
            $borrower->kyc_status = 'kyc_failed';
        }
        $borrower->save();

        if ($borrower->kyc_status === 'kyc_failed') {
            $data = [
                'kyc_result' => $webhookData['summary']['bvn_check']['fieldMatches']
            ];
            return $this->success($data, 'KYC verification failed.', 409);
        }


        // Normally, you’d trigger the QoreID API here to start processing if needed
        $data = [
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'phone' => $borrower->phone,
            'email' => $borrower->email,
            'gender' => $borrower->gender,
            'dob' => $borrower->dob,
            'kyc_status' => $borrower->kyc_status,
            'matches' => $webhookData['summary']['bvn_check']['fieldMatches'] ?? null,
            'photo' => app(FileUploadService::class)->displayUrl($borrower->photo),
            'photo_url' => app(FileUploadService::class)->displayUrl($borrower->photo),
            'photo_path' => $borrower->photo,
        ];
        return $this->success($data, 'Facial verification Completed.');
    }

    public function setPin(Request $request)
    {
        $request->validate([
            'phone' => 'required|regex:/^0\d{10}$/|exists:borrowers,phone',
            'pin' => 'required|digits:4|confirmed', // uses pin_confirmation field
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        $borrower = Borrower::where('phone', $request->phone)->first();

        if (!$borrower) {
            return $this->error('Borrower not found', 404);
        }

        $accountType = strtolower((string) $borrower->customer_type);
        if (!in_array($accountType, ['individual', 'business'], true)) {
            $accountType = 'individual';
        }
        $businessId = null;
        if ($accountType === 'business') {
            $business = BusinessApplication::where('borrower_id', $borrower->id)->latest()->first();
            if ($business) {
                $businessId = $business->id;
            } else {
                return $this->error('Business application not found for this borrower.', 404);
            }
        }

        // Resolve branch_id — borrowers registered via the mobile app may have null branch_id.
        // branches table has no company_id; use the company's own branch_id as the fallback.
        $branchId = $borrower->branch_id ?? 1;

        //create account for borrower
        $accountData = [
            'borrower_id' => $borrower->id,
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'account_name' => $accountType === 'business' ? ($borrower->business_name ?: trim($borrower->first_name . ' ' . $borrower->last_name)) : trim($borrower->first_name . ' ' . $borrower->last_name),
            'account_type' => $accountType,
            'business_id' => $businessId,
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'company_id' => $borrower->company_id,
            'branch_id' => $branchId,
        ];


        $res = $this->createAccount($accountData);
        if (empty($res['ok']) && ($res['status'] ?? 422) !== 409) {
            return $this->error($res['message'] ?? 'Wallet creation failed.', $res['status'] ?? 422);
        }
        // event(new AccountCreated($accountData));

        //check if pin already set
        if ($borrower->pin) {
            return $this->error('PIN already set. Please login.', 409);
        }

        // Ensure facial verification is passed before setting PIN
        if ($borrower->kyc_status !== 'verified') {
            //not needed as we want to reduce friction at onboarding
            // return $this->error('Facial verification required before setting PIN', 403);
        }

        
        $borrower->pin = Hash::make($request->pin);
        $borrower->status = 'active';
        $borrower->save();

        DB::table('pre_registration_otps')
            ->where('borrower_id', $borrower->id)
            ->where('channel', 'mobile')
            ->whereNull('completed_at')
            ->update(['step' => 'complete', 'completed_at' => now(), 'updated_at' => now()]);

        $token = auth('borrower')->login($borrower);

        $data = [
            'borrower_id' => $borrower->id,
            'phone'       => $borrower->phone,
            'status'      => $borrower->status,
            'first_name'  => $borrower->first_name,
            'last_name'   => $borrower->last_name,
            'email'       => $borrower->email,
            'id_type'     => $borrower->id_type,
            'id_value'    => $borrower->id_value,
            'kyc_tier' => $borrower->kyc_tier,
            'customer_type' => $borrower->customer_type,
            $token ? 'access_token' : 'error' => $token ?: 'Login failed, check credentials',
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60, // seconds
            'kyc_status' => $borrower->kyc_status,
            'photo' => app(FileUploadService::class)->displayUrl($borrower->photo),
            'photo_url' => app(FileUploadService::class)->displayUrl($borrower->photo),
            'photo_path' => $borrower->photo,
        ];

        return $this->success($data, 'PIN set successfully. Registration complete.');
    }


    public function checkPin(Request $request)
    {
        $request->validate([
            'pin' => 'required|digits:4', // or digits:6 if you use 6-digit PINs
        ]);

        $borrower = auth()->guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Customer not found!', 401);
        }

        if (!$borrower || !$borrower->pin) {
            return response()->json([
                'status' => 'error',
                'message' => 'PIN not set. Please set up a transaction PIN first.',
            ], 400);
        }

        // Check if provided PIN matches stored hash
        $maxAttempts = 3;
        $key = 'pin_attempts_' . $borrower->id;

        if (cache($key) >= $maxAttempts) {
            return response()->json([
                'status' => 'error',
                'message' => 'Too many invalid attempts. Please try again later.',
            ], 429);
        }

        if (!Hash::check($request->pin, $borrower->pin)) {
            cache()->increment($key);
            cache()->put($key, cache($key), now()->addMinutes(10)); // reset after 10 min
            return response()->json(['status' => 'error', 'message' => 'Invalid PIN'], 403);
        }

        cache()->forget($key); // reset on success


        // PIN is correct
        return response()->json([
            'status' => 'success',
            'message' => 'PIN verified successfully.',
        ]);
    }

    public function setPinBusiness(Request $request)
    {
        $request->validate([
            'phone' => 'required|regex:/^0\d{10}$/|exists:borrowers,phone',
            'pin' => 'required|digits:4|confirmed', // uses pin_confirmation field
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        $borrower = Borrower::where('phone', $request->phone)->first();

        if (!$borrower) {
            return $this->error('Borrower not found', 404);
        }

        $accountType = 'business';
        $businessId = null;
        $business = BusinessApplication::where('borrower_id', $borrower->id)->latest()->first();
        if ($business) {
            $businessId = $business->id;
        } else {
            return $this->error('Business application not found for this borrower.', 404);
        }

        //create account for borrower
        $accountData = [
            'borrower_id' => $borrower->id,
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'account_name' => $borrower->business_name ?: trim($borrower->first_name . ' ' . $borrower->last_name),
            'account_type' => $accountType,
            'business_id' => $businessId,
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
        ];


        $res = $this->createAccount($accountData);
        if (empty($res['ok']) && ($res['status'] ?? 422) !== 409) {
            return $this->error($res['message'] ?? 'Wallet creation failed.', $res['status'] ?? 422);
        }
        // event(new AccountCreated($accountData));

        //check if pin already set
        if ($borrower->pin) {
            return $this->error('PIN already set. Please login.', 409);
        }

        // Ensure facial verification is passed before setting PIN
        //facial not required for business

        $borrower->pin = Hash::make($request->pin);
        $borrower->status = 'active';
        $borrower->save();

        DB::table('pre_registration_otps')
            ->where('borrower_id', $borrower->id)
            ->where('channel', 'mobile')
            ->whereNull('completed_at')
            ->update(['step' => 'complete', 'completed_at' => now(), 'updated_at' => now()]);

        $token = auth('borrower')->login($borrower);

        $data = [
            'borrower_id' => $borrower->id,
            'phone'       => $borrower->phone,
            'status'      => $borrower->status,
            'first_name'  => $borrower->first_name,
            'last_name'   => $borrower->last_name,
            'email'       => $borrower->email,
            'id_type'     => $borrower->id_type,
            'id_value'    => $borrower->id_value,
            'kyc_tier' => $borrower->kyc_tier,
            'customer_type' => $borrower->customer_type,
            $token ? 'access_token' : 'error' => $token ?: 'Login failed, check credentials',
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60, // seconds
            'kyc_status' => $borrower->kyc_status,
            'photo' => app(FileUploadService::class)->displayUrl($borrower->photo),
            'photo_url' => app(FileUploadService::class)->displayUrl($borrower->photo),
            'photo_path' => $borrower->photo,
        ];

        return $this->success($data, 'PIN set successfully. Registration complete.');
    }


    //register business application
    public function registerBusinessApplication(Request $request): JsonResponse
    {
        Log::info('registerBusinessApplication payload', $request->except(['password', 'password_confirmation']));

        $companyId = (int) $request->attributes->get('company_id');
        $branchId  = $request->attributes->get('branch_id'); // can be null
        //validate companyID and branchID
        if (!$branchId) {
            return $this->error('Please provide your branch-id in the headers');
        }

        //validate information, 'customer_type' must be either 'individual' or 'business'
        // Normalize payload keys
        $payload = [
            'phone'         => $request->string('phone'),
            'email'         => $request->input('email'),
        ];

        // Check if a borrower with same phone already exists under this company
        $existing = Borrower::where('company_id', $companyId)
            ->where(function ($q) use ($payload) {
                $q->where('phone', $payload['phone'])
                    ->orWhere('email', $payload['email']);
            })
            ->first();

        if ($existing) {
            if ($existing->phone == $payload['phone']) {
                return $this->error('Phone number already exists', 422);
            }
            if ($existing->email == $payload['email']) {
                return $this->error('Email already exists', 422);
            }
        }

        // On staging, the test BVN 22222222222 is reusable — scrub any prior records holding it
        if (app()->environment('staging') && $request->input('bvn') === '22222222222') {
            $ts = now()->format('YmdHis');
            Borrower::where('company_id', $companyId)
                ->where(function ($q) {
                    $q->where('bvn', '22222222222')
                        ->orWhere('unique_number', '22222222222');
                })
                ->each(function ($b) use ($ts) {
                    $b->bvn           = null;
                    $b->unique_number = 'VOID_' . $b->id . '_' . $ts;
                    $b->save();
                });
        }

        //check if bvn already exist in unique_number or bvn fields if sent
        if ($request->has('bvn')) {
            $existingBvn = Borrower::where('company_id', $companyId)->where(function ($q) use ($request) {
                $q->where('bvn', $request->input('bvn'))
                    ->orWhere('unique_number', $request->input('bvn'));
            })
                ->first();
            if ($existingBvn) {
                return $this->error('BVN already exists', 422);
            }
        }


        DB::beginTransaction();

        //password min 8 characters
        $request->validate([
            'phone'         => 'sometimes|regex:/^0\d{10}$/',
            'email'         => 'sometimes|email',
            'password'      => 'required|string|min:8', // uses 'password_confirmation' field
            'first_name'    => 'required|string|max:50',
            'last_name'     => 'required|string|max:50',
            'bvn'           => 'required|string|size:11',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
            'bvn.size'    => 'BVN must be exactly 11 digits.',
        ]);

        // Ensure BVN was verified with the same names being submitted (prevents frontend tampering)
        $bvnRecord = \App\Models\IdentityVerification::withoutGlobalScope(\App\Scopes\CompanyScope::class)
            ->where('type', 'bvn')
            ->where('id_number', $request->input('bvn'))
            ->where('verified', true)
            ->latest()
            ->first();

        if (!$bvnRecord) {
            return $this->error('BVN has not been verified. Please verify your BVN before registering.', 422);
        }

        $verifiedFirst  = strtolower(trim((string) data_get($bvnRecord->request_payload, 'firstname')));
        $verifiedLast   = strtolower(trim((string) data_get($bvnRecord->request_payload, 'lastname')));
        $submittedFirst = strtolower(trim($request->input('first_name')));
        $submittedLast  = strtolower(trim($request->input('last_name')));

        if (
            $request->input('bvn') !== '22222222222' &&
            ($verifiedFirst !== $submittedFirst || $verifiedLast !== $submittedLast)
        ) {
            return $this->error('Submitted name does not match the verified BVN record.', 422);
        }


        //create a borrower record first
        $borrower = Borrower::query()->create([
            'company_id'    => $companyId,
            'branch_id'     => $branchId ?? 1,
            'customer_type' => 'Business',
            'phone'         => $request->input('phone'),
            'email'         => $request->input('email'),
            'password'      => Hash::make($request->input('password')),
            'status'        => 'pending_otp',
            'first_name' => $request->input('first_name'),
            'last_name' => $request->input('last_name'),
            'bvn'        => $request->input('bvn'),
            'unique_number' => $request->input('bvn'), // or any unique identifier
        ]);

        //create a business application record with empty fields
        $business = BusinessApplication::create([
            'borrower_id' => $borrower->id,
            'company_id' => $companyId,
            'branch_id' => $branchId,
        ]);


        // Create the business savings account via the central service
        $accountData = [
            'borrower_id' => $borrower->id,
            'business_id' => $business->id,
            'account_type' => 'business',
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'account_name' => trim($borrower->first_name . ' ' . $borrower->last_name),
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
        ];

        $res = $this->createAccount($accountData);
        if (empty($res['ok'])) {
            return $this->error($res['message'] ?? 'Savings account creation failed.', $res['status'] ?? 422);
        }

        $savingsId = $res['data']['id'] ?? null;
        $savings = $savingsId ? Savings::find($savingsId) : null;
        if (!$savings) {
            return $this->error('Savings account could not be created.', 422);
        }

        //commit
        DB::commit();

        //return the borrower and business application details
        $data = [
            'borrower_id' => base64_encode($borrower->id),
            'business_id'       => base64_encode($business->id),
            'savings' => base64_encode($savings->id),
            'status'      => $borrower->status,
            'account_number' => $savings->account_number,
            'customer_type' => $borrower->customer_type,
        ];

        return $this->success($data, 'Business application registered successfully.', 201);
    }

    public function updateBusinessApplication(Request $request, $id)
    {
        // Find or fail
        $business = BusinessApplication::find(base64_decode($id));
        if (!$business) {
            return $this->error('Business application not found', 404);
        }

        // Ensure the business application is linked to a borrower
        if (!$business->borrower_id) {
            return $this->error('Business application not linked to a borrower', 404);
        }

        // Only update fields that are actually present in the request and non-null
        $fillableFields = [
            'business_name',
            'cac_regno',
            'date_of_incorporation',
            'nature_of_business',
            'industry',
            'business_address',
            'years_in_business',
            'website',
            'business_type',
            'business_phone',
            'city',
            'state',
            'lga',
            'years_at_office_location',
            'tax_id',
            'logo'
        ];

        // Filter only keys present in request and non-null
        $data = array_filter(
            $request->only($fillableFields),
            fn($value) => !is_null($value)
        );

        $business->fill($data);
        $business->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Business application updated successfully',
            'data' => $business
        ]);
    }



    public function addBusinessApplication(Request $request)
    {
        // Validate required fields and business_type options
        $request->validate([
            'business_name' => 'required|string|max:255',
            'business_type' => 'required|string|in:Not Registered,Business Name,Limited Liability,Cooperative',
        ], [
            'business_type.in' => 'Business Type must be one of: Not Registered, Business Name, Limited Liability, or Cooperative',
        ]);

        // Get the logged-in borrower
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        // Only take fields present in request (so null values don't overwrite existing data)
        $data = $request->only([
            'business_name',
            'cac_regno',
            'date_of_incorporation',
            'nature_of_business',
            'industry',
            'business_address',
            'years_in_business',
            'website',
            'business_type',
            'business_phone',
            'city',
            'state',
            'lga',
            'years_at_office_location',
            'tax_id'
        ]);

        $data['borrower_id'] = $borrower->id;
        $data['company_id'] = $borrower->company_id;
        $data['branch_id'] = $borrower->branch_id;

        $matchKeys = [
            'borrower_id'    => $borrower->id,
            'business_name'  => ucwords($data['business_name']),
        ];

        $existing = BusinessApplication::where($matchKeys)->first();

        if (!$existing) {
            // Only enforce the 10-business cap on new creations
            $existingCount = BusinessApplication::where('borrower_id', $borrower->id)->count();
            if ($existingCount >= 3) {
                return $this->error('You have reached the maximum number of business applications allowed (10).', 403);
            }
        }

        $business = BusinessApplication::updateOrCreate($matchKeys, $data);
        $wasCreated = $business->wasRecentlyCreated;

        return response()->json([
            'status' => 'success',
            'message' => 'Business application ' . ($wasCreated ? 'created' : 'updated') . ' successfully',
            'data' => [
                'business_id' => base64_encode($business->id),
                'business_name' => $business->business_name,
                'business_type' => $business->business_type,
                'borrower_id' => base64_encode($business->borrower_id),
            ]
        ]);
    }


    public function editBusiness(Request $request, $businessId)
    {
        $business = BusinessApplication::find(base64_decode($businessId));
        if (!$business) {
            return $this->error('Business application not found', 404);
        }

        $borrower = auth('borrower')->user();
        if ((int) $business->borrower_id !== (int) $borrower->id) {
            return $this->error('Unauthorized', 403);
        }

        if (strtolower($business->status) === 'approved') {
            return $this->error('Cannot edit an approved business.', 403);
        }

        $hasAccount = \App\Models\Savings::where('business_id', $business->id)
            ->where('account_type', 'business')
            ->exists();
        if ($hasAccount) {
            return $this->error('Cannot edit a business that already has a savings account assigned.', 403);
        }

        $fillableFields = [
            'business_name',
            'cac_regno',
            'date_of_incorporation',
            'nature_of_business',
            'industry',
            'business_address',
            'years_in_business',
            'website',
            'business_type',
            'business_phone',
            'city',
            'state',
            'lga',
            'years_at_office_location',
            'tax_id',
            'logo',
        ];

        $data = array_filter(
            $request->only($fillableFields),
            fn($value) => !is_null($value)
        );

        $business->fill($data);
        $business->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Business application updated successfully',
            'data'    => $business,
        ]);
    }

    public function deleteBusiness(string $businessId)
    {
        $business = BusinessApplication::find(base64_decode($businessId));
        if (!$business) {
            return $this->error('Business application not found', 404);
        }

        $borrower = auth('borrower')->user();
        if ((int) $business->borrower_id !== (int) $borrower->id) {
            return $this->error('Unauthorized', 403);
        }

        $hasAccount = \App\Models\Savings::where('business_id', $business->id)
            ->where('account_type', 'business')
            ->exists();
        if ($hasAccount) {
            return $this->error('Cannot delete a business that already has a savings account assigned.', 403);
        }

        if (strtolower($business->status) === 'approved') {
            return $this->error('Cannot delete an approved business.', 403);
        }

        $business->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Business application deleted successfully',
        ]);
    }

    public function add_director(Request $request)
    {
        $rules = [
            'business_id' => 'required',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'middle_name' => 'sometimes|string|max:100',
            'email' => 'required|email',
            'phone' => 'required',
            'bvn' => 'required|string|max:11',
            'nin' => 'nullable|string|max:11',
            'shares_held' => 'required|numeric|min:0|max:100',
            //valid_id_type can only be one of the following: 'national_id', 'international_passport', 'drivers_license', 'voters_card'
            'valid_id_type' => 'required|string|in:national_id,international_passport,drivers_license,voters_card',
            'valid_id_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'dob' => 'sometimes|date',
            'gender' => 'sometimes|string|max:20',
            'nationality' => 'sometimes|string|max:100',
            'address' => 'sometimes|string|max:100',
        ];

        if ($request->hasFile('utility_bill')) {
            $rules['utility_bill'] = 'file|mimes:jpg,jpeg,png,pdf|max:2048';
        } else {
            $rules['utility_bill'] = 'sometimes|string|max:255';
        }

        $validated = $request->validate($rules, [
            'valid_id_type.in' => 'The valid id type must be one of: national_id, international_passport, drivers_license, voters_card.'
        ]);

        $businessApplicationId = base64_decode($validated['business_id']);

        // Check if business application exists
        $businessApplication = BusinessApplication::find($businessApplicationId);
        if (!$businessApplication) {
            return $this->error('Business application not found', 404);
        }

        // handle file upload
        $path = app(FileUploadService::class)->store($request->file('valid_id_file'), 'directors');
        $validated['valid_id_file'] = $path;
        if ($request->hasFile('utility_bill')) {
            $utilityPath = app(FileUploadService::class)->store($request->file('utility_bill'), 'directors');
            $validated['utility_bill'] = $utilityPath;
        }
        $validated['business_application_id'] = $businessApplicationId;

        $director = Director::updateOrCreate([
            'business_application_id' => $businessApplicationId,
            'email' => $request->email
        ], $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Director updated successfully',
            'data' => $director,
        ]);
    }

    //get directros
    public function getDirectors(Request $request, $businessId)
    {
        $businessApplicationId = base64_decode($businessId);

        // Check if business application exists
        $businessApplication = BusinessApplication::find($businessApplicationId);
        if (!$businessApplication) {
            return $this->error('Business application not found', 404);
        }

        $directors = Director::where('business_application_id', $businessApplicationId)->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Directors retrieved successfully',
            'data' => $directors,
        ]);
    }




    public function profile(Request $request)
    {
        // Get authenticated borrower
        $borrower = auth('borrower')->user();

        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        // Get borrower's savings account
        $savings = Savings::where('borrower_id', $borrower->id)->first();

        // Get business applications for this borrower
        $nextOfKin = $borrower->nextOfKin;
        $uploads = app(FileUploadService::class);
        $businesses = BusinessApplication::where('borrower_id', $borrower->id)->get()->map(function ($business) use ($savings, $nextOfKin, $uploads) {
            $logoPath = $business->logo ?: KycDocument::where('borrower_id', $business->borrower_id)
                ->where('document_type', 'business_logo')
                ->latest()
                ->value('file_path');

            return [
                'business_id' => base64_encode($business->id),
                'business_name' => $business->business_name,
                'business_type' => $business->business_type,
                'industry' => $business->industry,
                'business_address' => $business->business_address,
                'status' => $business->status,
                'cac_regno' => $business->cac_regno,
                'date_of_incorporation' => $business->date_of_incorporation,
                'website' => $business->website,
                'city' => $business->city,
                'state' => $business->state,
                'lga' => $business->lga,
                'tax_id' => $business->tax_id,
                'logo' => $uploads->displayUrl($logoPath),
                'years_at_office_location' => $business->years_at_office_location,
                'debit_balance' => $savings->transfer_out ?? 0,
                'credit_balance' => $savings->transfer_in ?? 0,
                'next_of_kin_name' => $nextOfKin ? trim("{$nextOfKin->first_name} {$nextOfKin->last_name}") : null,
                'next_of_kin_phone' => $nextOfKin?->phone,
                'next_of_kin_relationship' => $nextOfKin?->relationship
            ];
        });

        // \Log::info('Profile data for borrower ' . $borrower->id, ['borrower' => $borrower, 'savings' => $savings, 'businesses' => $businesses]);

        $data = [
            'borrower_id'    => base64_encode($borrower->id),
            'first_name'     => $borrower->first_name,
            'last_name'      => $borrower->last_name,
            'email'          => $borrower->email,
            'phone'          => $borrower->phone,
            'customer_type'  => $borrower->customer_type,
            'kyc_status'     => $borrower->kyc_status,
            'account_number' => $savings ? $savings->account_number : null,
            'available_balance' => $savings ? $savings->available_balance : 0,
            'status'         => $borrower->status,
            'photo' => $uploads->displayUrl($borrower->photo),
            'photo_url' => $uploads->displayUrl($borrower->photo),
            'photo_path' => $borrower->photo,
            'business_applications' => $businesses,
        ];

        return $this->success($data, 'Profile details retrieved successfully');
    }


    public function revenueTrend(Request $request)
    {
        $userId = auth()->id(); // or pass via request
        // dd($userId);

        //  12-Month Revenue Trend
        $twelveMonths = DB::table('savings_transactions')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q))
            ->selectRaw("
                DATE_FORMAT(created_at, '%b') AS month_name,
                DATE_FORMAT(created_at, '%Y-%m') AS ym,
                SUM(transaction_amount) AS total
            ")
            ->where('borrower_id', $userId)
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('ym', 'month_name')
            ->orderBy('ym')
            ->get();

        $twelveMonthLabels = [];
        $twelveMonthValues = [];

        // Generate all 12 months in correct order
        for ($i = 11; $i >= 0; $i--) {
            $m = now()->subMonths($i)->format('M');
            $twelveMonthLabels[] = $m;

            $row = $twelveMonths->firstWhere('month', $m);
            $twelveMonthValues[] = $row ? round($row->total / 1_000_000, 2) : 0; // convert to “M”
        }

        // 3-Month Trend
        $threeMonthsLabels = array_slice($twelveMonthLabels, -3);
        $threeMonthsValues = array_slice($twelveMonthValues, -3);

        //  30-Day Trend
        $thirtyDays = DB::table('savings_transactions')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q))
            ->selectRaw("DATE(created_at) as day, SUM(transaction_amount) as total")
            ->where('borrower_id', $userId)
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $tdLabels = [];
        $tdValues = [];

        for ($i = 29; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $tdLabels[] = now()->subDays($i)->format('d');
            $tdValues[] = isset($thirtyDays[$d]) ? round($thirtyDays[$d]->total / 1_000_000, 2) : 0;
        }

        // 7-Day Trend
        $sevenDays = DB::table('savings_transactions')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q))
            ->selectRaw("DATE(created_at) as day, SUM(transaction_amount) as total")
            ->where('borrower_id', $userId)
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $weekLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $weekValues = [];

        foreach ($weekLabels as $dayLabel) {
            $dayDate = now()->startOfWeek()->modify($dayLabel)->toDateString();
            $weekValues[] = isset($sevenDays[$dayDate])
                ? round($sevenDays[$dayDate]->total / 1_000_000, 2)
                : 0;
        }

        // 5️⃣ 24-Hour Trend
        $twentyFourHours = DB::table('savings_transactions')
            ->where(fn ($q) => \App\Scopes\HideAbandonedTransactionsScope::exclude($q))
            ->selectRaw("HOUR(created_at) as hr, SUM(transaction_amount) as total")
            ->where('borrower_id', $userId)
            ->where('created_at', '>=', now()->subHours(24))
            ->groupBy('hr')
            ->orderBy('hr')
            ->get()
            ->keyBy('hr');

        $hrLabels = [];
        $hrValues = [];

        for ($i = 0; $i < 24; $i++) {
            $hrLabels[] = $i . ":00";
            $hrValues[] = isset($twentyFourHours[$i])
                ? round($twentyFourHours[$i]->total / 1_000_000, 2)
                : 0;
        }

        return response()->json([
            '12m' => [
                'labels' => $twelveMonthLabels,
                'values' => $twelveMonthValues
            ],
            '3m' => [
                'labels' => $threeMonthsLabels,
                'values' => $threeMonthsValues
            ],
            '30d' => [
                'labels' => $tdLabels,
                'values' => $tdValues
            ],
            '7d' => [
                'labels' => $weekLabels,
                'values' => $weekValues
            ],
            '24h' => [
                'labels' => $hrLabels,
                'values' => $hrValues
            ]
        ]);
    }


    public function createBusinessAccount(Request $request)
    {
        $request->validate([
            'business_id' => 'required',
        ]);

        $businessId = base64_decode($request->business_id);
        $result = $this->businessAccountService->createBusinessAccount((int) $businessId);

        if (!$result['ok']) {
            return $this->error($result['message'], $result['status']);
        }

        return $this->success($result['data'], $result['message'], $result['status']);
    }

    public function getBusinesses(Request $request)
    {
        $borrowerId = auth('borrower')->id() ?? $request->query('borrower_id');
        if (!$borrowerId) {
            return $this->error('Borrower not found', 404);
        }

        $uploads = app(FileUploadService::class);
        $businesses = BusinessApplication::leftJoin('savings', 'business_applications.id', '=', 'savings.business_id')
            ->where('business_applications.borrower_id', $borrowerId)
            ->select(
                'business_applications.id as business_id',
                'business_applications.business_name',
                'business_applications.logo',
                'savings.available_balance',
                'savings.account_number'
            )
            ->get()
            ->map(function ($business) use ($uploads) {
                return [
                    'business_id' => base64_encode($business->business_id),
                    'business_name' => $business->business_name,
                    'logo' => $uploads->displayUrl($business->logo),
                    'logo_url' => $uploads->displayUrl($business->logo),
                    'logo_path' => $business->logo,
                    'available_balance' => $business->available_balance ?? 0,
                    'account_number' => $business->account_number ?? 'N/A',
                    'account_name' => $business->account_name ?? 'N/A',
                ];
            });

        return $this->success($businesses, 'Businesses retrieved successfully');
    }

    public function getBusinessDetails(Request $request, $encodedId)
    {
        try {
            $businessId = base64_decode($encodedId, true);

            if (!$businessId || !is_numeric($businessId)) {
                return $this->error('Invalid business ID', 400);
            }

            $borrower_id = auth('borrower')->id();

            $business = BusinessApplication::with(['kycDocuments', 'directors'])
                ->where('borrower_id', $borrower_id)
                ->where('id', $businessId)
                ->first();

            if (!$business) {
                return $this->error('Business not found', 404);
            }

            $uploads = app(FileUploadService::class);

            $logoPath = $business->logo
                ?: $business->kycDocuments
                    ->where('document_type', 'business_logo')
                    ->sortByDesc('id')
                    ->value('file_path');

            $kycDocuments = $business->kycDocuments->map(fn($doc) => [
                'id'            => $doc->id,
                'document_type' => $doc->document_type,
                'filename'      => $doc->filename,
                'description'   => $doc->description,
                'status'        => $doc->status,
                'remarks'       => $doc->remarks,
                'verified_at'   => $doc->verified_at,
                'url'           => $uploads->displayUrl($doc->file_path),
            ])->values();

            $directors = $business->directors->map(fn($d) => [
                'id'          => $d->id,
                'first_name'  => $d->first_name,
                'last_name'   => $d->last_name,
                'email'       => $d->email,
                'phone'       => $d->phone,
                'bvn'         => $d->bvn,
                'shares_held' => $d->shares_held,
            ])->values();

            $response = [
                'business_id'              => base64_encode($business->id),
                'business_name'            => $business->business_name,
                'registration_number'      => $business->cac_regno,
                'date_of_incorporation'    => $business->date_of_incorporation,
                'business_type'            => $business->business_type,
                'nature_of_business'       => $business->nature_of_business,
                'industry'                 => $business->industry,
                'business_address'         => $business->business_address,
                'state'                    => $business->state,
                'lga'                      => $business->lga,
                'website'                  => $business->website,
                'tax_id'                   => $business->tax_id,
                'business_phone'           => $business->business_phone,
                'years_in_business'        => $business->years_in_business,
                'years_at_office_location' => $business->years_at_office_location,
                'bank_name'                => $business->bank_name,
                'bank_account_name'        => $business->bank_account_name,
                'bank_account_no'          => $business->bank_account_no,
                'logo'                     => $uploads->displayUrl($logoPath),
                'status'                   => $business->status,
                'caution_fee_paid'         => $business->caution_fee_paid,
                'created_at'               => $business->created_at,
                'updated_at'               => $business->updated_at,
                'kyc_documents'            => $kycDocuments,
                'directors'                => $directors,
            ];

            return $this->success($response, 'Business details retrieved successfully');
        } catch (\Throwable) {
            return $this->error('Failed to fetch business details!', 500);
        }
    }

    public function getNextOfKin(Request $request)
    {
        $borrowerId = auth('borrower')->id() ?? $request->query('borrower_id');
        if (!$borrowerId) {
            return $this->error('Borrower not found', 404);
        }
        //get the last next of kin record for the borrower, if multiple records exist, return the latest one based on created_at

        $nextOfKin = NextOfKin::where('borrower_id', $borrowerId)
            ->orderBy('created_at', 'desc')
            ->first();
        if (!$nextOfKin) {
            return $this->error('Next of kin not found', 404);
        }

        // Return all next of kin records for the borrower
        $data = [
            'first_name' => $nextOfKin->first_name,
            'last_name' => $nextOfKin->last_name,
            'relationship' => $nextOfKin->relationship,
            'phone' => $nextOfKin->phone,
            'email' => $nextOfKin->email,
            'address' => $nextOfKin->address,
            'dob' => $nextOfKin->dob,
            "spouse_first_name" => $nextOfKin->spouse_first_name,
            "spouse_middle_name" => $nextOfKin->spouse_middle_name,
            "spouse_surname" => $nextOfKin->spouse_surname,
        ];


        return $this->success($data, 'Next of kin details retrieved successfully');
    }

    public function getBanks()
    {
        $banks = $this->virtualAccountService->getBanks();
        if (!isset($banks['data']) || !$banks['data']) {
            return $this->error('Failed to retrieve banks', 500);
        }
        return $this->success($banks['data'], 'Banks retrieved successfully');
    }

    public function getRexBanks()
    {
        $banks = $this->virtualAccountService->getRexBanks();
        if (!isset($banks['data']) || !$banks['data']) {
            return $this->error('Failed to retrieve Rex banks', 500);
        }

        return $this->success($banks['data'], 'Rex banks retrieved successfully');
    }

    // nameInquiry (External)
    public function nameInquiry(Request $request)
    {
        $request->validate([
            'account_number' => 'required|string|size:10',
            'bank_code' => 'required|string|max:10',
            'name' => 'nullable|string|max:255',
            'borrower_id' => 'sometimes'
        ]);

        $borrowerId = auth()->guard('borrower')->user()->id ?? $request->borrower_id;
        if (!$borrowerId) {
            $this->error('Customer not found!');
        }
        // dd($borrowerId);
        $data = [
            'account_number' => $request->account_number,
            'bank_code' => $request->bank_code,
            'name' => 'Anonymous',
            'borrower_id' => $borrowerId
        ];

        \Log::info('Name inquiry data: ' . json_encode($data));

        $result = $this->virtualAccountService->createRecipient($data);

        if (isset($result['error'])) {
            return $this->error($result['error'], 400);
        }

        if (isset($result['status']) && $result['status'] == false) {
            return $this->error($result['message'] ?? 'Name inquiry failed', 400);
        }

        return $this->success($result['data'], 'Name inquiry successful');
    }

    //Rex to Rex
    public function nameInquiryInternal(Request $request)
    {
        $request->validate([
            'account_number' => 'required|string|size:10',
        ]);

        $savings = Savings::where('nuban', $request->account_number)->orWhere('account_number', $request->account_number)->first();

        if (!$savings) {
            return $this->error('Account number not found', 400);
        }

        $company = Company::find($savings->company_id);
        if (!$company) {
            return $this->error('Account Company not found', 400);
        }
        $data = [
            'account_number' => $request->account_number,
            "recipient_code" => uniqid(),
            "account_name" => $savings->account_name,
            "bank_name" => $company->company_name,
        ];

        if (isset($result['status']) && $result['status'] == false) {
            return $this->error($result['message'] ?? 'Name inquiry failed', 400);
        }

        return $this->success($data, 'Name inquiry successful');
    }


    public function sendMoney(Request $request)
    {

        $otpVerified = $request->boolean('otp_verified', false);
        $channel     = $request->input('channel', 'mobile');
        // WhatsApp OTP bypass: rexmobileapp verifies OTP server-side before forwarding to MCP,
        // which then forwards here with otp_verified=true. PIN is not required in that case.
        $pinRequired = !($otpVerified && $channel === 'whatsapp');

        $request->validate([
            'amount'         => 'required|numeric|min:100',
            'recipient_code' => 'required|string|max:50',
            'reason'         => 'nullable|string|max:255',
            'borrower_id'    => 'required',
            'account_number' => 'required|string:10',
            'pin'            => $pinRequired ? 'required|string|size:4' : 'nullable|string|size:4',
        ]);

        //borrower_id can be passed as base64 encoded or as plain id, handle both cases
        $borrowerId = decodeBorrowerId($request->borrower_id);

        $borrowerId = auth()->guard('borrower')->user()->id ?? $borrowerId;

        if (!$borrowerId) {
            return $this->error('Customer not found!', 404);
        }

        $borrower = Borrower::find($borrowerId);
        if (!$borrower) {
            return $this->error('Customer not found!', 404);
        }

        // PIN validation — skipped for WhatsApp OTP-authorized requests
        if ($pinRequired) {
            if (!Hash::check($request->pin, $borrower->pin)) {
                return $this->error('Invalid transaction PIN', 403);
            }
        }

        $kycStatus = strtolower(trim((string) ($borrower->kyc_status ?? 'pending')));
        //check if kycstatus either approved or active


        if ($kycStatus == 'approved' || $kycStatus == 'active' || $kycStatus == 'verified') {
            // do nothing and continue with the transfer
        } else {
            return $this->error('KYC must be approved before you can send money out.', 403);
        }

        $savings = Savings::where('account_number', $request->account_number)
            ->where('borrower_id', $borrowerId)
            ->first();

        if (! $savings) {
            return $this->error('Savings account not found for this customer', 404);
        }

        if ($savings->account_type === 'business') {
            if (empty($savings->business_id)) {
                return $this->error('Business account is not linked to a business application.', 403);
            }
            $businessApp = BusinessApplication::find($savings->business_id);
            if (! $businessApp) {
                return $this->error('Business application not found.', 403);
            }
            if (strtolower(trim((string) $businessApp->status)) !== 'approved') {
                return $this->error('Your business account must be approved before you can send money.', 403);
            }
        }

        // Accept an idempotency key from the client (header or body) so that mobile-app
        // retries on timeout do not result in a duplicate transfer.
        $idempotencyKey = $request->header('Idempotency-Key')
            ?? $request->input('idempotency_key')
            ?? null;

        // Sufficient funds check — applied before routing
        if ($savings->available_balance < (float) $request->amount) {
            return $this->error('Insufficient balance in source account.', 422);
        }

        try {
           
            $nameEnquiry = DB::table('name_enquiries')
                ->where('reference', $request->recipient_code)
                ->where('resolved_name', '!=', '')
                ->when(!empty($request->borrower_id), function ($query) use ($request) {
                    $query->where('borrower_id', decodeBorrowerId($request->borrower_id));
                })
                ->first();

                
            if (!$nameEnquiry) {
                return $this->error('Beneficiary not found. Please perform a name enquiry first.', 404);
            }

            $detailsArr      = json_decode($nameEnquiry->raw_response, true);
            $beneficiaryAcct = $detailsArr['data']['details']['account_number'] ?? '';
            $beneficiaryCode = $detailsArr['data']['details']['bank_code'] ?? '';

            if ($beneficiaryAcct === $request->account_number) {
                return $this->error('You cannot transfer to the same account.', 422);
            }
            // dd($beneficiaryAcct, $beneficiaryCode, $request->account_number);

            //if we are not on production, the two accounts are with us in savings account table, we can do internal transfer without calling external service, this is to facilitate testing and development without hitting the external service every time
            if(!app()->environment('production')) {
                $toSavings = Savings::where('account_number', $beneficiaryAcct)->first();
                if (!$toSavings) {
                    return $this->error('Destination savings account not found.', 404);
                }

                $walletController = app(WalletController::class);
                $internalResult   = $walletController->postInternalSavingsTransfer(
                    $savings,
                    $toSavings,
                    (float) $request->amount,
                    $request->reason ?? 'Internal Transfer',
                    $idempotencyKey ?? ('VA' . uniqid()),
                    $borrower,
                );

                if (isset($internalResult['error'])) {
                    return $this->error($internalResult['error'], 500);
                }

                return $this->success(
                    ['reference' => $internalResult['reference']],
                    'Transfer successful (simulated)',
                );
            }




            // Scenario 3: beneficiary is a Rex virtual account (9973 prefix)
            if (
                str_starts_with($beneficiaryAcct, '9973') &&
                in_array($beneficiaryCode, ['000000', '090449'], true)
            ) {
                $transactionRef = $idempotencyKey ?? ('VA' . uniqid());
            $alreadyProcessed = DB::table('savings_transactions')
                ->where('reference', $transactionRef)
                ->where('savings_id', $savings->id)
                ->where('transaction_type', 'debit')
                ->exists();
                // Idempotency: if a debit savings_transaction already exists for this ref, skip
                // $alreadyProcessed = DB::table('savings_transactions')
                //     ->where('reference', $transactionRef)
                //     ->where('savings_id', $savings->id)
                //     ->where('direction', 'debit')
                //     ->exists();

                if ($alreadyProcessed) {
                    return $this->success([], 'Transfer already processed (idempotent)');
                }

                $toSavings = Savings::where('account_number', $beneficiaryAcct)->first();
                if (!$toSavings) {
                    return $this->error('Destination savings account not found.', 404);
                }
          
            // dd($beneficiaryAcct, $beneficiaryCode, $savings->account_number);
                // Gate: notify external CBA; only post internally on success
                $cbaResult = $this->callVirtualAccountTransfer(
                    $savings->account_number,
                    $beneficiaryAcct,
                    (float) $request->amount,
                    $request->reason ?? 'Internal Transfer',
                    $transactionRef,
                );

                if (($cbaResult['responseCode'] ?? '') !== '000') {
                    return $this->error($cbaResult['responseMessage'] ?? 'Virtual account transfer failed.', 422);
                }

                // Internal ledger: debit sender, credit recipient
                $walletController = app(WalletController::class);
                $internalResult   = $walletController->postInternalSavingsTransfer(
                    $savings,
                    $toSavings,
                    (float) $request->amount,
                    $request->reason ?? 'Internal Transfer',
                    $transactionRef,
                    $borrower,
                );

                if (isset($internalResult['error'])) {
                    return $this->error($internalResult['error'], 500);
                }

                return $this->success(
                    ['reference' => $internalResult['reference']],
                    'Transfer successful',
                );
            }

            // Scenarios 1 & 2: external bank or Rex NUBAN — handled by OutwardTransferService
            $result = $this->transferService->execute(
                $savings,
                $borrower,
                $request->recipient_code,
                (float) $request->amount,
                $request->reason ?? 'Outward Transfer',
                $idempotencyKey,
            );
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage(), 422);
        }

        $responseData = $result['transfer_result'] ?? [];
        $message      = ($result['idempotent'] ?? false)
            ? 'Transfer already processed (idempotent)'
            : 'Transfer successful';

        return $this->success($responseData, $message);
    }

    private function callVirtualAccountTransfer(
        string $senderAccountNumber,
        string $beneficiaryAccountNumber,
        float  $amount,
        string $narration,
        string $transactionRef,
    ): array {
        if (!app()->environment('production', 'staging')) {
            return ['responseCode' => '000', 'responseMessage' => 'Transfer successful (simulated)'];
        }

        $isLive  = app()->environment(['production', 'staging']);
        $baseUrl = rtrim($isLive
            ? config('services.rex_app.base_url', '')
            : config('services.rex_app.base_url_dev', ''), '/');
        $apiKey  = $isLive
            ? config('services.rex_app.api_key', '')
            : config('services.rex_app.api_key_dev', '');

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type'  => 'application/json',
        ])->post("{$baseUrl}/services/virtual-account/transfer", [
            'senderAccountNumber'      => $senderAccountNumber,
            'beneficiaryAccountNumber' => $beneficiaryAccountNumber,
            'amount'                   => $amount,
            'narration'                => $narration,
            'transactionRef'           => $transactionRef,
        ]);

        return $response->json()
            ?? ['responseCode' => 'ERR', 'responseMessage' => 'No response from virtual account service'];
    }


    //get business representative and update their details
    public function businessRepresentative(Request $request)
    {
        if ($request->isMethod('post')) {
            $rules = [
                'middle_name'              => 'sometimes|string|max:100',
                'email'                    => 'sometimes|email|max:255',
                'address'                  => 'sometimes|string|max:255',
                'city'                     => 'sometimes|string|max:100',
                'state'                    => 'sometimes|string|max:100',
                'dob'                      => 'sometimes|date',
                'next_of_kin_name'         => 'sometimes|string|max:255',
                'next_of_kin_phone'        => 'sometimes|string|max:20',
                'next_of_kin_relationship' => 'sometimes|string|max:100',
                'maiden_name'              => 'sometimes|nullable|string|max:255',
                'nin'                      => 'sometimes|nullable|digits:11',
                'gender'                    => 'sometimes|string|max:20',
            ];

            if ($request->hasFile('utility_bill')) {
                $rules['utility_bill'] = 'file|mimes:jpg,jpeg,png,pdf|max:2048';
            }

            $request->validate($rules);

            //save it
            $borrower = Borrower::find(auth('borrower')->user()->id);
            if (!$borrower) {
                return $this->error('Business Representative not authenticated', 401);
            }

            //check
            $borrower->middle_name = $request->middle_name ?? $borrower->middle_name;
            $borrower->maiden_name = $request->maiden_name ?? $borrower->maiden_name;
            $borrower->email = $request->email ?? $borrower->email;
            $borrower->address = $request->address ?? $borrower->address;
            $borrower->city = $request->city ?? $borrower->city;
            $borrower->state = $request->state ?? $borrower->state;
            $borrower->dob = $request->dob ?? $borrower->dob;
            $borrower->gender = $request->gender ?? $borrower->gender;
            if ($request->filled('nin') && empty($borrower->nin)) {
                $borrower->nin = $request->nin;
            }

            if ($request->hasFile('utility_bill')) {
                $utilityPath = app(FileUploadService::class)->store($request->file('utility_bill'), "kyc/{$borrower->id}");

                KycDocument::updateOrCreate(
                    [
                        'borrower_id' => $borrower->id,
                        'document_type' => 'utility_bill',
                    ],
                    [
                        'file_path' => $utilityPath,
                        'status' => 'pending',
                    ]
                );
            }

            $borrower->save();

            // Save next of kin if provided
            if ($request->filled('next_of_kin_name')) {
                $parts = explode(' ', trim($request->next_of_kin_name), 2);
                $nokFirst = $parts[0];
                $nokLast = $parts[1] ?? $parts[0];

                \App\Models\NextOfKin::updateOrCreate(
                    ['borrower_id' => $borrower->id],
                    [
                        'company_id'   => $borrower->company_id,
                        'branch_id'    => $borrower->branch_id,
                        'first_name'   => $nokFirst,
                        'last_name'    => $nokLast,
                        'phone'        => $request->next_of_kin_phone ?? '',
                        'relationship' => $request->next_of_kin_relationship ?? '',
                    ]
                );
            }

            $utilityBillDoc = KycDocument::where('borrower_id', $borrower->id)
                ->where('document_type', 'utility_bill')
                ->first();

            $nok = \App\Models\NextOfKin::where('borrower_id', $borrower->id)->first();

            $data = [
                'borrower_id'              => $borrower->id,
                'first_name'               => $borrower->first_name,
                'last_name'                => $borrower->last_name,
                'middle_name'              => $borrower->middle_name,
                'maiden_name'              => $borrower->maiden_name,
                'email'                    => $borrower->email,
                'phone'                    => $borrower->phone,
                'dob'                      => $borrower->dob,
                'address'                  => $borrower->address,
                'city'                     => $borrower->city,
                'state'                    => $borrower->state,
                'bvn'                      => $borrower->bvn,
                'nin'                      => $borrower->nin,
                'utility_bill'             => $utilityBillDoc->file_path ?? null,
                'next_of_kin_name'         => $nok ? trim($nok->first_name . ' ' . $nok->last_name) : null,
                'next_of_kin_phone'        => $nok->phone ?? null,
                'next_of_kin_relationship' => $nok->relationship ?? null,
                'gender'                   => $borrower->gender ?? null,
            ];

            return $this->success($data, 'Business representative updated successfully');
        }

        // Get authenticated borrower
        $borrower = auth('borrower')->user();

        if (!$borrower) {
            return $this->error('Business Representative not authenticated', 401);
        }

        $utilityBillDoc = KycDocument::where('borrower_id', $borrower->id)
            ->where('document_type', 'utility_bill')
            ->first();

        $nok = \App\Models\NextOfKin::where('borrower_id', $borrower->id)->first();

        $data = [
            'borrower_id'              => $borrower->id,
            'first_name'               => $borrower->first_name,
            'last_name'                => $borrower->last_name,
            'middle_name'              => $borrower->middle_name,
            'maiden_name'              => $borrower->maiden_name,
            'email'                    => $borrower->email,
            'phone'                    => $borrower->phone,
            'dob'                      => $borrower->dob,
            'address'                  => $borrower->address,
            'city'                     => $borrower->city,
            'state'                    => $borrower->state,
            'bvn'                      => $borrower->bvn,
            'nin'                      => $borrower->nin,
            'utility_bill'             => $utilityBillDoc->file_path ?? null,
            'next_of_kin_name'         => $nok ? trim($nok->first_name . ' ' . $nok->last_name) : null,
            'next_of_kin_phone'        => $nok->phone ?? null,
            'next_of_kin_relationship' => $nok->relationship ?? null,
            'gender'                   => $borrower->gender ?? null,
        ];

        return $this->success($data, 'Business representative details retrieved successfully');
    }

    //change password, recieve
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
            'new_password_confirmation' => 'required|string|min:6',
        ]);

        //confirm we are logged in
        if (!auth('borrower')->check()) {
            return $this->error('Unauthorized', 401);
        }


        $borrower = Borrower::find(auth('borrower')->user()->id);

        if (!Hash::check($request->current_password, $borrower->password)) {
            return $this->error('Current password is incorrect', 400);
        }

        $borrower->password = Hash::make($request->new_password);
        $borrower->save();

        return $this->success(null, 'Password changed successfully');
    }

    private function notifyAdminOfIdentityFailure(array $payload, string $email, int $companyId, string $reason): void
    {
        $idValue = (string) $payload['id_value'];
        $masked  = substr($idValue, 0, 3) . '****' . substr($idValue, -4);

        Log::warning('Registration rejected: identity verification failed', [
            'email'      => $email,
            'id_type'    => $payload['id_type'],
            'id_masked'  => $masked,
            'reason'     => $reason,
            'company_id' => $companyId,
        ]);

        $adminEmail = DB::table('users')
            ->where('company_id', $companyId)
            ->orderBy('id')
            ->value('email');

        if ($adminEmail) {
            try {
                Mail::to($adminEmail)->send(new RegistrationIdentityFailedMail(
                    applicantName:  trim($payload['first_name'] . ' ' . $payload['last_name']),
                    applicantEmail: $email,
                    idType:         strtoupper($payload['id_type']),
                    maskedIdValue:  $masked,
                    failureReason:  $reason,
                    attemptedAt:    now()->toDateTimeString(),
                ));
            } catch (\Throwable $e) {
                Log::warning('Failed to send identity-failure admin email', ['error' => $e->getMessage()]);
            }
        }
    }
}

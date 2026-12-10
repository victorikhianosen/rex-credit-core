<?php

// namespace App\Http\Controllers\Auth;

// use App\Http\Controllers\Controller;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Validator;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Http\Request;

// use App\Models\User;
// use App\Models\Company;

namespace App\Http\Controllers;

use App\Jobs\PushBusinessToPortal;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Company;
use App\Models\Country;
use App\Models\LoanApplication;
use App\Models\PasswordResetToken;
use App\Models\Province;
use App\Models\LoanProduct;
use App\Models\SavingsProduct;
use App\Models\Approval;
use App\Models\Role;
use App\Models\Staff;
use App\Models\StaffBranch;
use App\Models\Schedule;
use App\Models\ChartOfAccount;
use App\Models\User;
use App\Models\Borrower;
use App\Models\LogTrail;
use App\Models\Savings;
use App\Models\Loan;
use Database\Seeders\Setup\CompanySetupSeeder;
use App\Models\LoanStatusHistory;
use App\Services\ChartOfAccountService;
use App\Exceptions\MultipleSavingsAccountsException;
use App\Exceptions\NoSavingsAccountException;
use App\Exceptions\SavingsAccountNotFoundException;
use App\Services\LoanService;
use App\Services\Baas\LoanCashMovements;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasException;
use App\Services\SavingsAccountResolver;
use App\Services\SavingsAccountService;
use App\Services\QoreIdVerificationService;
use App\Services\AuditLogService;
use App\Services\MerchantAuditService;
use App\Services\CreditAssessmentService;
use App\Models\LoanFee;
use App\Models\LoanFeesValue;
use App\Models\SavingsTransaction;
use App\Models\LoanAccountTransaction;
use App\Models\AccountGlMapping;
use App\Models\ApiKey;
use App\Models\Repayment;
use App\Models\BusinessApplication;
use App\Models\Director;
use App\Models\KycDocument;
use App\Models\NextOfKin;
use App\Models\Terminal;
use App\Scopes\CompanyScope;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\FileUploadService;

class UserController extends Controller
{
    private const LOAN_FORMS_DIR = 'loan_applications/loan_forms';
    private const LOAN_FORMS_FALLBACK_DIR = 'loan_applications/loan_forms';

    // a function to view apikeys
    public function apikeys()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect('/login')->with('error', __('You must be logged in to view API keys.'));
        }

        // Fetch API keys for the user
        $apiKeys = ApiKey::where('company_id', $user->company_id)->get();
        if (!$apiKeys) {
            //generate a new api key
            $secretKey = generateApiKey('secret');
            $publicKey = generateApiKey('public');

            // Optionally store in DB
            $apiKeys = ApiKey::create([
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'public_key' => $publicKey,
                'secret_key' => $secretKey,
                'type' => 'test',
            ]);
        }

        // dd($apiKeys);

        return view('admin.apikeys', compact('apiKeys'));
    }

    public function listLoanFormFiles(Request $request)
    {
        $disk = Storage::disk('public');
        $dir = self::LOAN_FORMS_DIR;
        if (!$disk->exists($dir)) {
            $dir = self::LOAN_FORMS_FALLBACK_DIR;
        }

        $files = $disk->files($dir);
        $items = [];
        foreach ($files as $path) {
            $items[] = [
                'path' => $path,
                'name' => basename($path),
                'size' => $disk->size($path),
                'modified' => $disk->lastModified($path),
            ];
        }

        usort($items, function ($a, $b) {
            return $b['modified'] <=> $a['modified'];
        });

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = count($items);
        $offset = ($page - 1) * $perPage;
        $pageItems = array_slice($items, $offset, $perPage);

        $paginator = new LengthAwarePaginator(
            $pageItems,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('loan_applications.loan_forms_list', [
            'files' => $paginator,
            'directory' => $dir,
        ]);
    }

    public function viewLoanFormFile(string $encodedPath)
    {
        $path = $this->decodeLoanFormPath($encodedPath);
        if (!$path) {
            return redirect()->back()->with('error', 'Invalid file.');
        }
        $disk = Storage::disk('public');
        if (!$disk->exists($path)) {
            return redirect()->back()->with('error', 'File not found.');
        }

        return response()->file($disk->path($path));
    }

    public function downloadLoanFormFile(string $encodedPath)
    {
        $path = $this->decodeLoanFormPath($encodedPath);
        if (!$path) {
            return redirect()->back()->with('error', 'Invalid file.');
        }
        $disk = Storage::disk('public');
        if (!$disk->exists($path)) {
            return redirect()->back()->with('error', 'File not found.');
        }

        return $disk->download($path);
    }

    private function decodeLoanFormPath(string $encodedPath): ?string
    {
        $padded = strtr($encodedPath, '-_', '+/');
        $padLen = 4 - (strlen($padded) % 4);
        if ($padLen < 4) {
            $padded .= str_repeat('=', $padLen);
        }
        $decoded = base64_decode($padded, true);
        if (!$decoded) {
            return null;
        }

        if (!Str::startsWith($decoded, self::LOAN_FORMS_DIR) && !Str::startsWith($decoded, self::LOAN_FORMS_FALLBACK_DIR)) {
            return null;
        }

        return $decoded;
    }

    public function registerUser(Request $request)
    {
        $passcode = config('app.register_passcode');

        // if (!$passcode) {
        //     abort(404);
        // }

        if ($request->isMethod('post')) {
            if ($request->register_passcode !== $passcode) {
                // return redirect()->back()->with('error', __('Invalid registration passcode.'));
            }

            $this->validate($request, [
                "first_name"        => "required",
                "last_name"         => "required",
                'register_email'    => 'required|string|email|unique:users,email',
                'register_passcode' => 'required',
                'new_password'      => [
                    'required',
                    'string',
                    'min:8',
                    'max:64',
                    'regex:/[a-z]/',
                    'regex:/[A-Z]/',
                    'regex:/[0-9]/',
                    'regex:/[@$!%*?&_]/',
                ],
            ]);

            if ($request->new_password != $request->retype_password) {
                return redirect()->back()->with('error', __('Password does not match, try again!'));
            }

            $user = new User();
            $user->first_name = $request->first_name;
            $user->last_name = $request->last_name;
            $user->email = $request->register_email;
            $user->password = Hash::make($request->new_password);
            $token = randomToken(10);
            $user->verification_token = $token;
            $user->user_id = Auth::id() ?? 0;
            $user->save();
            logger($user);
            $view = view("emails.emailVerification", [
                "user"  => $user->first_name,
                "token" => $token,
                "email" => $user->email,
            ]);

            Auth::login($user);
            tribearcSendMail(config('app.name') . " - Account Verification", $view, $user->email);
            return redirect('/first_time')->with('success', __('User registered successfully'));
        }

        return view('register');
    }

    public function verify(Request $request)
    {
        $token = $request->query('token');
        if ($token) {
            $token = json_decode(base64_decode($token), true);
            if (isset($token['email']) && isset($token['token'])) {
                $user = User::where('verification_token', $token['token'])->where('email', $token['email'])->first();
                if ($user) {
                    $user->verified = 1;
                    $user->email_verified_at = date('Y-m-d', strtotime('now'));
                    if ($user->company_name != '' && $user->country != '' && $user->timezone != '') {
                        return redirect('/home/home_branch')->with('success', __('User verified successfully'));
                    }
                    return redirect('/first_time')->with('success', __('User verified successfully'));
                }
            }
        }

        return redirect('/login')->with('error', __('Invalid Verification link!'));
    }

    public function first_time(Request $request)
    {
        if ($request->isMethod('post')) {

            $validator = Validator::make($request->all(), [
                'company_name' => 'required|string|max:255',
                'country' => 'required|string',
                'timezone' => 'required|string',
                'currency' => 'required|string',
                'dateformat' => 'required|string',
                'decimal_separator' => 'required|string',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }


            $user = User::find(Auth::user()->id);
            $company = Company::where("user_id", Auth::user()->id)->first();
            if (!$company) $company = new Company();

            // Populate user fields
            $company->company_name = $request->company_name;
            $company->country = $request->country;
            $company->timezone = $request->timezone;
            $company->currency = $request->currency;
            $company->date_format = $request->dateformat;
            $company->decimal_separator = $request->decimal_separator;
            $company->user_id = Auth::user()->id;
            $company->save();
            $branch = Branch::where("home_branch_id", $company->id)->first();
            if (!$branch) {
                $branch = new Branch();
                $branch->branch_name = "Branch 1";
                $branch->country = $request->country;
                $branch->timezone = $request->timezone;
                $branch->currency = $request->currency;
                $branch->date_format = $request->dateformat;
                $branch->decimal_separator = $request->decimal_separator;
                $branch->home_branch_id = $company->id;
                $branch->branch_open_date = now();
                $branch->currency_in_words = $request->currency;
                $branch->accrual_or_cash_based_accounting = "cash";
                $branch->financial_year_start_day = 1;
                $branch->financial_year_start_month = 1;
                $branch->save();
                $company->active_branch_id = $branch->id;
                $company->save();
            }

            foreach (Role::$roles as $role) {
                $r = Role::where("role_name", $role)->where("company_id", $company->id)->first();

                if (!$r) {
                    Role::create([
                        "role_name" => $role,
                        "permissions" => "manager",
                        "branch_id" => $branch->id,
                        "company_id" => $company->id,
                    ]);
                }
            }

            $ownerRole = Role::firstOrCreate(
                ['role_name' => Role::$owner, 'company_id' => $company->id, 'branch_id' => $branch->id],
                ['permissions' => 'all', 'company_id' => $company->id, 'branch_id' => $branch->id]
            );

            $staffProfile = Staff::where("user_id", auth()->id())->first();
            if (!$staffProfile) $staffProfile = new Staff();
            $u = auth()->user();
            $staffProfile->first_name = $u->first_name;
            $staffProfile->last_name = $u->last_name;
            $staffProfile->email = $u->email;

            $staffProfile->role_id = $ownerRole->id;
            $staffProfile->user_id = $u->id;
            $staffProfile->company_id = $company->id;
            $staffProfile->branch_id = $branch->id;
            $staffProfile->save();
            $staffBranch = StaffBranch::where("staff_id", $staffProfile->id)->where("branch_id", $branch->id)->first();
            if (!$staffBranch) $staffBranch = new StaffBranch();
            $staffBranch->staff_id = $staffProfile->id;
            $staffBranch->branch_id = $branch->id;
            $staffBranch->save();


            //update user details
            $user->branch_id = $branch->id;
            $user->company_id = $company->id;
            $user->save();

            if ($request->boolean('run_setup_seeder')) {
                $seeded = (new CompanySetupSeeder())->run($company->id, $branch->id);
                if (!$seeded) {
                    return redirect('/')->with('success', __('Company created successfully'))
                        ->with('warning', __('Default data setup failed. Please contact your administrator to re-run the setup seeder.'));
                }
            }

            return redirect('/')->with('success', __('Company created successfully'));
        }

        return view('first_time');
    }

    public function showLoginForm()
    {
        return view('login');
    }

    public function login(Request $request)
    {

        if ($request->isMethod('post')) {
            // dd($request->all());
            // $validator = Validator::make($request->all(), [
            //     'email' => 'required|string|email|max:255',
            //     'password' => 'required|string|min:8',
            // ]);

            // if ($validator->fails()) {
            //     return redirect()->back()->withErrors($validator)->withInput();
            // }


            if (Auth::attempt(['email' => $request->email, 'password' => $request->password], $request->remember)) {
                app(AuditLogService::class)->log([
                    'action'   => 'login_credentials_accepted',
                    'category' => 'auth',
                    'severity' => 'critical',
                    'message'  => 'Staff credentials accepted — awaiting 2FA.',
                    'status_code' => 200,
                ], $request);

                $user = User::find(Auth::user()->id);

                // Redirect through 2FA before granting access (unless disabled globally)
                if (config('auth.two_fa_enabled', true)) {
                    if ($user->needsTotpSetup()) {
                        return redirect('/2fa/setup');
                    }

                    if ($user->hasTotpEnabled()) {
                        return redirect('/2fa/verify');
                    }
                }

                // Legacy path: 2FA not yet enforced on this account (should not happen
                // for new staff, but kept for accounts created before this feature)
                $website = $request->getHost();
                $company = Company::where('website', $website)->first();

                if ($company && $company->website === 'web.rexmfbank.com' && auth()->user()?->staff?->role?->role_name === 'Business Unit') {
                    return redirect('/businesses');
                } elseif ($company && $company->website === 'web.rexmfbank.com') {
                    return redirect('/borrowers/view_applications');
                }

                if ($user && $user->user_id != 0) {
                    return redirect('/home');
                }
                $hascompany = Company::where('id', auth()->user()->company_id)->first();
                if (!$hascompany) {
                    return redirect('/first_time');
                }
                return redirect('/home');
            }

            app(AuditLogService::class)->log([
                'action' => 'login_failed',
                'category' => 'auth',
                'message' => 'Staff login failed for email: ' . $request->email,
                'user_type' => 'staff',
                'status_code' => 401,
                'user_id' => null,
            ], $request);

            return redirect()->back()->withErrors(['email' => 'Invalid credentials'])->withInput();
        }
    }

    public function logout(Request $request)
    {
        if (auth()->check()) {
            app(AuditLogService::class)->log([
                'action'   => 'logout',
                'category' => 'auth',
                'severity' => 'critical',
                'message'  => 'Staff logout.',
                'status_code' => 200,
            ], $request);
        }

        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }


    public function forgotPassword()
    {
        return view('forgot_password');
    }


    public function submitForgotPassword(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|string|email|exists:users,email',
        ]);
        $user = User::where("email", $request->email)->first();
        $company = Company::find($user->company_id);

        if ($user) {
            $token = randomToken();
            $view = view("emails.forgotPassword", [
                "user" => $user->first_name,
                "token" => $token,
                "company" => $company,
            ]);
            $exists = PasswordResetToken::where("email", $user->email)->delete();
            PasswordResetToken::create([
                "email" => $user->email,
                "token" => $token,
            ]);

            // The sender must be an address actually verified with the mail provider (SES
            // rejects anything else with "Email address is not verified") — a per-company
            // "hello@{$websiteHost}" address built from the staging/company domain isn't
            // verified there and silently failed delivery, so this uses the one address
            // that is: config('mail.from.address').
            tribearcSendMail(config('app.name') . " - Forgot Password", $view, $user->email, $company->company_name ?? config('app.name'), config('mail.from.address'));

            return redirect('/reset-password')->with("success", "Please check your email for your password reset code");
        } else {
            return back()->with("error", "User with that email does not exist!");
        }
    }


    public function resetPassword()
    {
        return view('reset_password');
    }


    public function resetPasswordToken(Request $request)
    {
        // dd($request->all());
        $this->validate($request, [
            'code' => 'required|string',
            'password' => [
                'required',
                'string',
                'min:8', // At least 8 characters, anything but emoji
                'confirmed',
                function ($attribute, $value, $fail) {
                    if (preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{2300}-\x{23FF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{1F1E6}-\x{1F1FF}]/u', $value)) {
                        $fail('The :attribute may not contain emoji.');
                    }
                },
            ],
        ]);
        $token = PasswordResetToken::where("token", $request->code)->first();
        // dd($token);
        // The link is single-use (deleted right after a successful reset, below) and
        // expires 10 minutes after it was created — reject it past that even if it
        // was never used.
        if ($token && $token->created_at->lt(now()->subMinutes(10))) {
            // password_reset_tokens has no id column, so delete via the query
            // builder rather than the model instance (same as the single-use
            // delete below) — $token->delete() would try to match on `id`.
            PasswordResetToken::where('token', $token->token)->delete();
            $token = null;
        }
        if (!$token) {
            return redirect()->back()->with("error", "Invalid or expired token");
        }

        $user = User::where("email", $token->email)->first();
        $borrower = null;
        if (!$user) {
            $borrower = Borrower::withoutGlobalScope(CompanyScope::class)
                ->where("email", $token->email)
                ->first();
        }

        if (!$user && !$borrower) {
            return redirect()->back()->with("error", "Invalid or expired token");
        }

        if ($user) {
            $user->password = Hash::make($request->password);
            $user->save();
        } else {
            $borrower->password = Hash::make($request->password);
            $borrower->save();
        }

        PasswordResetToken::where('token', $token->token)->delete();
        Auth::logout();
        return redirect("/login")->with("success", "Password reset successful. Login to your account");
    }


    public function generateCapcha()
    {
        // Generate a random string
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $captcha_string = '';
        for ($i = 0; $i < 6; $i++) {
            $captcha_string .= $characters[mt_rand(0, strlen($characters) - 1)];
        }

        // Store the CAPTCHA string in a session variable
        session(['captcha_text' => $captcha_string]);

        // Create the image
        $image = imagecreatetruecolor(150, 50);

        // Set the background color
        $bg_color = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, 0, 0, 150, 50, $bg_color);

        // Set the text color
        $text_color = imagecolorallocate($image, 0, 0, 0);

        // Set the font size
        $font_size = 5;

        // Calculate the position of the text
        // Use a system font path for imagettfbbox
        $font_path = public_path('assets/fonts/NexaBold.otf');
        $text_box = imagettfbbox($font_size, 0, "", $captcha_string);
        $x = (150 - ($text_box[4] - $text_box[0])) / 2;
        $y = (50 - ($text_box[5] - $text_box[1])) / 2 + $font_size;

        // Add the text to the image
        imagettftext($image, $font_size, 0, $x, $y, $text_color, $font_path, $captcha_string);

        // Add some noise to the image
        for ($i = 0; $i < 50; $i++) {
            $noise_color = imagecolorallocate($image, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
            imagesetpixel($image, mt_rand(0, 150), mt_rand(0, 50), $noise_color);
        }

        // Output the image as a PNG
        ob_start();
        imagepng($image);
        $image_data = ob_get_clean();

        // Clean up
        imagedestroy($image);

        return response($image_data, 200)->header('Content-Type', 'image/png');
    }

    public function read($type)
    {
        // Define the path to the file in the public folder
        $filePath = public_path("{$type}.txt"); // Assuming the file is named based on the type, like 'privacy.txt' or 'terms.txt'

        // Check if the file exists
        if (file_exists($filePath)) {
            // Get the file contents
            $content = file_get_contents($filePath);

            // Pass the content to the view
            return view('read', compact('content', 'type'));
        } else {
            // Return an error message if the file does not exist
            return response()->json(['error' => 'File not found'], 404);
        }
    }


    public function getCountries()
    {
        $countries = Country::all(); // Fetch all countries from the DB
        return response()->json($countries);
    }


    // Function to fetch states based on country_id
    public function getStates($country_id)
    {
        $states = Province::where('country_id', $country_id)->get(); // Fetch states where the country_id matches
        return response()->json($states);
    }

    public function step1(Request $request, $id = null)
    {
        $page = 'step1';
        $borrower = null;
        $nextOfKin = null;
        $business = null;

        if ($id) {
            // Decode base64 id if passed
            $id = base64_decode($id);

            // Load business application and related borrower/next of kin
            $business = BusinessApplication::find($id);
            if ($business) {
                $borrower = Borrower::find($business->borrower_id);
                $nextOfKin = $borrower ? $borrower->nextOfKin : null;
            }
        }

        if ($request->isMethod('post')) {
            $isEdit = $request->application_id ? true : false;

            $companyId = auth()->user()->company_id ?? config('app.company_id');
            $phone = $request->input('phone');
            $email = $request->input('email');
            $existingByPhone = $phone
                ? Borrower::withoutGlobalScope(CompanyScope::class)
                ->where('phone', $phone)
                ->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId)->orWhereNull('company_id');
                })
                ->first()
                : null;
            $existingByEmail = $email
                ? Borrower::withoutGlobalScope(CompanyScope::class)
                ->where('email', $email)
                ->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId)->orWhereNull('company_id');
                })
                ->first()
                : null;

            if ($business) {
                // Editing a specific business: the target is fixed by the URL. Never swap in another
                // borrower because the phone/email match one; the unique rules below reject the clash.
            } elseif ($existingByPhone && $existingByEmail && $existingByPhone->id !== $existingByEmail->id) {
                // keep validation strict; phone/email belong to different borrowers
            } elseif ($existingByPhone && $existingByEmail && $existingByPhone->id == $existingByEmail->id) {
                $abandonedBorrower = $existingByPhone ?? $existingByEmail;
                $cond = BusinessApplication::where('borrower_id', $abandonedBorrower->id)->exists();
                if ($abandonedBorrower || $cond) {
                    $borrower = $abandonedBorrower;
                    $nextOfKin = $borrower->nextOfKin ?? null;
                    $isEdit = true;
                }
            }

            // dd($abandonedBorrower, $borrower, $nextOfKin);
            // Validation
            $validator = Validator::make($request->all(), [
                'firstname' => 'required|string|max:255|regex:/^[A-Za-z\s\-]+$/',
                'lastname'  => 'required|string|max:255|regex:/^[A-Za-z\s\-]+$/',
                'phone'     => [
                    'required',
                    'regex:/^0\d{10}$/',
                    Rule::unique('borrowers', 'phone')->ignore($borrower?->id),
                ],
                'email'     => [
                    'required',
                    'email',
                    'max:255',
                    Rule::unique('borrowers', 'email')->ignore($borrower?->id),
                ],
                'gender'    => 'required|in:Male,Female',
                'dob'       => [
                    'required',
                    'date',
                    'before_or_equal:' . now()->subYears(18)->format('Y-m-d'),
                ],
                'bvn' => [
                    'required',
                    'digits:11',
                    Rule::unique('borrowers', 'unique_number')
                        ->ignore($borrower?->id)
                        ->where(function ($query) {
                            $query->where('company_id', auth()->user()->company_id ?? config('app.company_id'));
                        }),
                ],
                'nin' => [
                    'required',
                    'digits:11',
                    Rule::unique('borrowers', 'nin')
                        ->ignore($borrower?->id)
                        ->where(function ($query) {
                            $query->where('company_id', auth()->user()->company_id ?? config('app.company_id'));
                        }),
                ],
                'residential_address' => 'required|string|max:255',
                'state'     => 'required|string',
                'lga'       => 'required|string',
                // Next of Kin validation
                'nok_first_name'   => 'required|string|max:255',
                'nok_last_name'    => 'required|string|max:255',
                'nok_relationship' => 'required|string|max:100',
                'nok_phone'        => [
                    'required',
                    'regex:/^0\d{10}$/',
                ],
                'nok_dob'          => [
                    'required',
                    'date',
                    'before_or_equal:' . now()->subYears(18)->format('Y-m-d'),
                ],
                'nok_email'        => 'nullable|email|max:255',
                'nok_address'      => 'nullable|string|max:500',

                // Files: required only if not editing
                'passport_photo' => ($isEdit ? 'nullable' : 'required') . '|mimes:pdf,jpeg,png,jpg,webp|max:5048',
                'nin_slip_image' => ($isEdit ? 'nullable' : 'required') . '|mimes:pdf,jpeg,png,jpg,webp|max:5048',
                'sign'           => ($isEdit ? 'nullable' : 'required') . '|mimes:pdf,jpeg,png,jpg,webp|max:5048',
            ], [
                'dob.before_or_equal' => 'Merchant must be at least 18 years old.',
                'nok_dob.before_or_equal' => 'Next of Kin must be at least 18 years old.',
                'phone.regex' => 'Must be exactly 11 digits and start with 0.',
                'nok_phone.regex' => 'Must be exactly 11 digits and start with 0.',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            // Snapshot for the audit trail when an existing merchant is being edited
            $auditBefore = null;
            if ($business) {
                $auditBefore = [
                    'status'      => (string) $business->status,
                    'application' => $business->attributesToArray(),
                    'borrower'    => $borrower ? $borrower->attributesToArray() : [],
                    'nok'         => $nextOfKin ? $nextOfKin->attributesToArray() : [],
                ];
            }

            // Upload files if present
            $uploads      = app(FileUploadService::class);
            $passportPath = $request->hasFile('passport_photo') ? $uploads->store($request->file('passport_photo'), 'passport_photos') : ($borrower->passport_photo ?? null);
            $ninSlipPath  = $request->hasFile('nin_slip_image') ? $uploads->store($request->file('nin_slip_image'), 'nin_slips') : ($borrower->nin_slip_image ?? null);
            $signPath     = $request->hasFile('sign') ? $uploads->store($request->file('sign'), 'signatures') : ($borrower->sign ?? null);

            // dd($passportPath, $ninSlipPath, $signPath, $borrower->id);
            $borrowerId = $borrower->id ?? null; //for new borrower, this will be null

            // Save or update Borrower
            $borrower = Borrower::updateOrCreate(
                ['id' => $borrowerId],
                [
                    'first_name'    => $request->firstname,
                    'last_name'     => $request->lastname,
                    'phone'         => $request->phone,
                    'email'         => $request->email,
                    'gender'        => $request->gender,
                    'dob'           => $request->dob,
                    'address'       => $request->residential_address,
                    'state'         => $request->state,
                    'city'          => $request->lga,
                    'bvn'           => $request->bvn,
                    'nin'           => $request->nin,
                    'id_type'      => 'BVN',
                    'id_value'     => $request->bvn,
                    'passport_photo' => $passportPath,
                    'nin_slip_image' => $ninSlipPath,
                    'sign'          => $signPath,
                    'customer_type' => 'Business',
                    'status'        => 'pending',
                    'kyc_status'    => 'pending',
                    'unique_number' => $request->bvn,
                    'company_id'    => auth()->user()->company_id ?? config('app.company_id'),
                    'branch_id'     => auth()->user()->branch_id ?? config('app.branch_id'),
                    'password'      => Hash::make($request->bvn), //default password
                ]
            );

            // dd($borrower);

            // Save or update NextOfKin
            $nok = $nextOfKin ?? new NextOfKin();
            $nok->company_id  = auth()->user()->company_id ?? config('app.company_id');
            $nok->branch_id   = auth()->user()->branch_id ?? config('app.branch_id');
            $nok->borrower_id = $borrower->id;
            $nok->first_name  = $request->nok_first_name;
            $nok->last_name   = $request->nok_last_name;
            $nok->relationship = $request->nok_relationship;
            $nok->dob         = $request->nok_dob;
            $nok->phone       = $request->nok_phone;
            $nok->email       = $request->nok_email;
            $nok->address       = $request->nok_address;
            $nok->save();

            $staffName = null;
            $user = auth()->user();
            if ($user) {
                $firstName = $user->staff->first_name ?? $user->first_name ?? null;
                $lastName = $user->staff->last_name ?? $user->last_name ?? null;
                $staffName = trim(($firstName ?? '') . ' ' . ($lastName ?? ''));
                if ($staffName === '') {
                    $staffName = null;
                }
            }

            // Create or update Business Application
            // A borrower can have multiple businesses: edits update the application from the URL, otherwise a new one is created
            $applicationPayload = [
                'borrower_id' => $borrower->id,
                'state'       => $request->state,
                'lga'         => $request->lga,
                'status'      => 'Pending',
                'company_id'  => auth()->user()->company_id ?? config('app.company_id'),
                'branch_id'   => auth()->user()->branch_id ?? config('app.branch_id')
            ];
            if ($staffName) {
                $applicationPayload['staff_name'] = $staffName;
            }
            if ($business) {
                // Editing must not reset an approved/submitted application back to Pending
                $business->update(Arr::except($applicationPayload, ['status']));
                $application = $business;
            } else {
                // Resume an application abandoned before step 2; anything further along is a separate business
                $application = BusinessApplication::where('borrower_id', $borrower->id)
                    ->where('status', 'Pending')
                    ->whereNull('business_type')
                    ->latest('id')
                    ->first();

                if ($application) {
                    $application->update($applicationPayload);
                } else {
                    $application = BusinessApplication::create($applicationPayload);
                }
            }

            if ($auditBefore && (int) $application->id === (int) $business->id) {
                $audit = app(MerchantAuditService::class);
                $audit->updated(
                    $application,
                    'personal details',
                    array_merge(
                        $audit->diff($auditBefore['borrower'], $borrower->fresh()->attributesToArray()),
                        $audit->diff($auditBefore['nok'], $nok->fresh()->attributesToArray(), 'nok_'),
                        $audit->diff($auditBefore['application'], $application->fresh()->attributesToArray(), 'business_')
                    ),
                    $auditBefore['status'],
                    [],
                    $request
                );
            }

            // Store application id in session for wizard
            session(['application_id' => $application->id]);

            // Redirect to next step
            return redirect("/wizard/step2/" . base64_encode($application->id))
                ->with('success', 'Personal details saved successfully!');
        }

        // Load states
        $json = file_get_contents(public_path('states.json'));
        $states = json_decode($json, true);

        return view('business', compact('page', 'states', 'borrower', 'nextOfKin', 'business'));
    }



    public function step2(Request $request, $id = null)
    {
        // Retrieve application ID from session or param
        $applicationId =  $id;

        if (!$applicationId) {
            return redirect()->route('wizard.step1')
                ->with('error', 'Please, kindly complete Step 1.');
        }

        $application = BusinessApplication::find(base64_decode($id));
        if (!$application) {
            return redirect()->route('wizard.step1')
                ->with('error', 'Please, kindly complete Step 1.');
        }

        if ($request->isMethod('post')) {
            $auditBefore = ['status' => (string) $application->status, 'application' => $application->attributesToArray()];

            // Validation rules
            $validator = Validator::make($request->all(), [
                'business_type' => 'required|string|in:Not Registered,Business Name,Limited Liability,Cooperative',

                // Business Name validations
                'bis_name.name' => 'required|string|max:255',
                'bis_name.cac_regno' => 'required_if:business_type,Business Name|nullable|string|max:50',
                'bis_name.date_of_incorporation' => [
                    'required_if:business_type,Business Name',
                    'nullable',
                    'date',
                    'before_or_equal:' . now()->format('Y-m-d'),
                ],

                // Limited Liability validations
                'limited_liability.cac_regno' => 'required_if:business_type,Limited Liability|nullable|string|max:50',
                'limited_liability.date_of_incorporation' => [
                    'required_if:business_type,Limited Liability',
                    'nullable',
                    'date',
                    'before_or_equal:' . now()->format('Y-m-d'),
                ],

                // Cooperative validations
                'cooperative.cac_regno' => 'required_if:business_type,Cooperative|nullable|string|max:50',
                'cooperative.date_of_incorporation' => [
                    'required_if:business_type,Cooperative',
                    'nullable',
                    'date',
                    'before_or_equal:' . now()->format('Y-m-d'),
                ],

                // Document validations (only validate files when updating/editing, not on initial load)
                'not_registered.utility_bill' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'bis_name.cac_cert' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'bis_name.application_doc' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'bis_name.utility_bill' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'limited_liability.cac_cert' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'limited_liability.utility_bill' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'limited_liability.form_c02' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'limited_liability.form_c07' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'limited_liability.status_report' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'limited_liability.memart' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'limited_liability.board_resolution' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'cooperative.cac_cert' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'cooperative.utility_bill' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'cooperative.board_resolution' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',
                'cooperative.constitution' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5048',

                // Directors Validation (only if business type is Limited Liability)
                'director_firstname.*' => 'required_if:business_type,Limited Liability|nullable|string|max:255',
                'director_lastname.*' => 'required_if:business_type,Limited Liability|nullable|string|max:255',
                'director_dob.*' => [
                    'required_if:business_type,Limited Liability',
                    'nullable',
                    'date',
                    'before_or_equal:' . now()->subYears(18)->format('Y-m-d'),
                ],
                'director_address.*' => 'required_if:business_type,Limited Liability|nullable|string',
                'director_bvn.*' => 'required_if:business_type,Limited Liability|nullable|digits:11',
                'director_gender.*' => 'required_if:business_type,Limited Liability|nullable|string',
                'director_nationality.*' => 'required_if:business_type,Limited Liability|nullable|string',
                'director_phone.*' => [
                    'required_if:business_type,Limited Liability',
                    'nullable',
                    'regex:/^0\d{10}$/',
                ],
            ], [
                'bis_name.date_of_incorporation.before_or_equal' => 'Date of incorporation cannot be a future date.',
                'bis_name.cac_regno.required_if' => 'CAC Registration Number is required for Business Name.',
                'limited_liability.cac_regno.required_if' => 'CAC Registration Number is required for Limited Liability companies.',
                'limited_liability.date_of_incorporation.before_or_equal' => 'Date of incorporation cannot be a future date.',
                'limited_liability.date_of_incorporation.required_if' => 'Date of incorporation is required for Limited Liability companies.',
                'cooperative.cac_regno.required_if' => 'CAC Registration Number is required for Cooperatives.',
                'cooperative.date_of_incorporation.before_or_equal' => 'Date of incorporation cannot be a future date.',
                'director_dob.*.before_or_equal' => 'Director must be at least 18 years old.',
                'director_phone.*.regex' => 'Must be exactly 11 digits and start with 0.',
            ]);

            $validator->after(function ($validator) use ($request, $application) {
                $existingDocs = DB::table('kyc_documents')
                    ->where('business_id', $application->id)
                    ->pluck('document_type')
                    ->toArray();

                $hasDoc = function (string $docKey, string $inputKey) use ($request, $existingDocs) {
                    if ($request->hasFile($inputKey)) {
                        return true;
                    }

                    return in_array($docKey, $existingDocs, true);
                };

                $type = $request->input('business_type');

                $requiredDocsByType = [
                    'Not Registered' => [
                        'utility_bill' => 'not_registered.utility_bill',
                    ],
                    'Business Name' => [
                        'cac_certificate' => 'bis_name.cac_cert',
                        'application_doc' => 'bis_name.application_doc',
                        'utility_bill' => 'bis_name.utility_bill',
                    ],
                    'Cooperative' => [
                        'cac_certificate' => 'cooperative.cac_cert',
                        'utility_bill' => 'cooperative.utility_bill',
                        'constitution' => 'cooperative.constitution',
                        'board_resolution' => 'cooperative.board_resolution',
                    ],
                    'Limited Liability' => [
                        'cac_certificate' => 'limited_liability.cac_cert',
                        'utility_bill' => 'limited_liability.utility_bill',
                        'memart' => 'limited_liability.memart',
                        'board_resolution' => 'limited_liability.board_resolution',
                    ],
                ];

                $requiredDocs = $requiredDocsByType[$type] ?? [];
                foreach ($requiredDocs as $docKey => $inputKey) {
                    if (!$hasDoc($docKey, $inputKey)) {
                        $validator->errors()->add($inputKey, 'This document is required.');
                    }
                }

                if ($type === 'Limited Liability') {
                    $hasStatusReport = $hasDoc('status_report', 'limited_liability.status_report');
                    $hasFormC02 = $hasDoc('form_c02', 'limited_liability.form_c02');
                    $hasFormC07 = $hasDoc('form_c07', 'limited_liability.form_c07');

                    if (!$hasStatusReport && !($hasFormC02 && $hasFormC07)) {
                        $validator->errors()->add(
                            'limited_liability.status_report',
                            'Upload a Status Report or both Form CO2 and Form CO7.'
                        );
                    }
                }
            });

            // Check if validation fails
            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            // Handle different business types and normalize fields
            $type = $request->business_type;
            $application->business_type = $type;
            $files = [];

            if ($type === 'Business Name') {
                $application->business_name = $request->input('bis_name.name');
                $application->cac_regno = $request->input('bis_name.cac_regno');
                $application->date_of_incorporation = $request->input('bis_name.date_of_incorporation');
                if ($request->hasFile('bis_name.cac_cert')) {
                    $files['cac_certificate'] = $request->file('bis_name.cac_cert');
                }
                if ($request->hasFile('bis_name.application_doc')) {
                    $files['application_doc'] = $request->file('bis_name.application_doc');
                }
                if ($request->hasFile('bis_name.utility_bill')) {
                    $files['utility_bill'] = $request->file('bis_name.utility_bill');
                }
            } elseif ($type === 'Limited Liability') {
                $application->business_name = $request->input('bis_name.name');
                $application->cac_regno = $request->input('limited_liability.cac_regno');
                $application->date_of_incorporation = $request->input('limited_liability.date_of_incorporation');
                if ($request->hasFile('limited_liability.cac_cert')) {
                    $files['cac_certificate'] = $request->file('limited_liability.cac_cert');
                }
                if ($request->hasFile('limited_liability.utility_bill')) {
                    $files['utility_bill'] = $request->file('limited_liability.utility_bill');
                }
                if ($request->hasFile('limited_liability.form_c02')) {
                    $files['form_c02'] = $request->file('limited_liability.form_c02');
                }
                if ($request->hasFile('limited_liability.form_c07')) {
                    $files['form_c07'] = $request->file('limited_liability.form_c07');
                }
                if ($request->hasFile('limited_liability.status_report')) {
                    $files['status_report'] = $request->file('limited_liability.status_report');
                }
                if ($request->hasFile('limited_liability.memart')) {
                    $files['memart'] = $request->file('limited_liability.memart');
                }
                if ($request->hasFile('limited_liability.board_resolution')) {
                    $files['board_resolution'] = $request->file('limited_liability.board_resolution');
                }
            } elseif ($type === 'Cooperative') {
                $application->business_name = $request->input('bis_name.name');
                $application->cac_regno = $request->input('cooperative.cac_regno');
                $application->date_of_incorporation = $request->input('cooperative.date_of_incorporation');
                if ($request->hasFile('cooperative.board_resolution')) {
                    $files['board_resolution'] = $request->file('cooperative.board_resolution');
                }
                if ($request->hasFile('cooperative.cac_cert')) {
                    $files['cac_certificate']  = $request->file('cooperative.cac_cert');
                }
                if ($request->hasFile('cooperative.utility_bill')) {
                    $files['utility_bill'] = $request->file('cooperative.utility_bill');
                }
                if ($request->hasFile('cooperative.constitution')) {
                    $files['constitution'] = $request->file('cooperative.constitution');
                }
            } else { // Not Registered
                $application->business_name = $request->input('bis_name.name');
                // $application->cac_regno = 'N/A';
                // $application->date_of_incorporation = 'N/A';
                // $application->cac_certificate = 'N/A';
                if ($request->hasFile('not_registered.utility_bill')) {
                    $files['utility_bill'] = $request->file('not_registered.utility_bill');
                }
            }


            // Remove empty values
            $data = array_filter($request->all(), fn($value) => !is_null($value) && $value !== '');
            $request->replace($data);

            $borrowerFiles = [];
            $now = Carbon::now();

            // dd($files, $request->all());
            if (count($files) > 0) {
                foreach ($files as $field => $file) {

                    // Check existing document
                    $existingFiles = DB::table('kyc_documents')
                        ->where('business_id', $application->id)
                        ->where('borrower_id', $application->borrower_id)
                        ->where('document_type', $field)
                        ->get();

                    foreach ($existingFiles as $doc) {
                        if ($doc->file_path && app(FileUploadService::class)->exists($doc->file_path)) {
                            app(FileUploadService::class)->delete($doc->file_path);
                        }
                    }

                    DB::table('kyc_documents')
                        ->where('business_id', $application->id)
                        ->where('borrower_id', $application->borrower_id)
                        ->where('document_type', $field)
                        ->delete();

                    // Store new file
                    $path = app(FileUploadService::class)->store($file, 'kyc_documents');

                    $borrowerFiles[] = [
                        'borrower_id'   => $application->borrower_id,
                        'business_id'   => $application->id,
                        'document_type' => $field,
                        'filename'      => $file->getClientOriginalName(),
                        'file_path'     => $path,
                        'status'        => 'pending',
                        'description'   => ucfirst(str_replace('_', ' ', $field)),
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ];
                }
            }


            // dd($application, $data, $borrowerFiles);
            // Update business application
            $application->save();

            // Upsert borrower files
            if (!empty($borrowerFiles)) {
                DB::table('kyc_documents')->upsert(
                    $borrowerFiles,
                    ['business_id', 'borrower_id', 'document_type'], // unique keys
                    ['file_path', 'filename', 'description', 'updated_at'] // columns to update
                );
            }

            // Save Limited Liability directors
            if ($request->business_type === 'Limited Liability' && $request->has('director_firstname')) {
                for ($i = 0; $i < count($request->director_firstname); $i++) {
                    Director::updateOrCreate(
                        [
                            'business_application_id' => $application->id,
                            'bvn' => $request->director_bvn[$i],
                        ],
                        [
                            'first_name'   => $request->director_firstname[$i],
                            'last_name'    => $request->director_lastname[$i],
                            'dob'          => $request->director_dob[$i],
                            'address'      => $request->director_address[$i],
                            'bvn'          => $request->director_bvn[$i],
                            'shares_held'  => $request->director_shares[$i],
                            'gender'       => $request->director_gender[$i],
                            'nationality'  => $request->director_nationality[$i],
                            'phone'        => $request->director_phone[$i],
                            'business_application_id' => $application->id
                        ]
                    );
                }
            }

            $audit = app(MerchantAuditService::class);
            $audit->updated(
                $application,
                'business KYC',
                $audit->diff($auditBefore['application'], $application->fresh()->attributesToArray()),
                $auditBefore['status'],
                array_filter([
                    'documents_uploaded' => array_column($borrowerFiles, 'document_type'),
                    'directors'          => $request->business_type === 'Limited Liability' ? count((array) $request->director_firstname) : null,
                ]),
                $request
            );

            $url = '/wizard/step3/' . base64_encode($application->id);
            return redirect($url)->with('success', 'Business KYC details saved successfully!');
        }

        // For GET request, show the form
        $page = 'step2';
        $states = [];
        $nextOfKin = NextOfKin::where('borrower_id', $application->borrower_id)->first();
        $borrower = Borrower::find($application->borrower_id);
        $kycDocuments = DB::table('kyc_documents')->where('business_id', $application->id)->get();
        return view('business', compact('page', 'states', 'application', 'nextOfKin', 'borrower', 'kycDocuments'));
    }


    public function step3(Request $request, $id = null)
    {
        // Retrieve application ID from session
        $applicationId = $id;

        // If no application ID found, redirect to step 1
        if (!$applicationId) {
            return redirect()->route('wizard.step1')->with('error', 'Please complete Step 1 first.');
        }

        if ($request->isMethod('post')) {
            $application = BusinessApplication::find(base64_decode($applicationId));
            if (!$application) {
                return redirect()->back()->with('error', 'Application not found. Please restart the process.');
            }
            $auditBefore = ['status' => (string) $application->status, 'application' => $application->attributesToArray()];

            $request->merge([
                'terminal_id' => array_map(function ($value) {
                    if ($value === null || $value === '') {
                        return $value;
                    }
                    return trim((string) $value);
                }, (array) $request->input('terminal_id', [])),
                'terminal_serial_no' => array_map(function ($value) {
                    if ($value === null || $value === '') {
                        return $value;
                    }
                    return trim((string) $value);
                }, (array) $request->input('terminal_serial_no', [])),
            ]);

            // dd($request->all());
            // Validate the request data
            $validator = Validator::make($request->all(), [
                'nature_of_business' => 'required|string',
                'industry' => 'required|string',
                'business_address' => 'required|string|max:255',
                'website' => 'nullable|url',
                'tax_id' => 'nullable|string|max:50',
                'years_in_business' => 'required|integer|min:0|max:100',
                'years_at_office_location' => 'nullable|integer|min:0|max:100',
                'caution_fee_paid' => 'required|in:YES,NO',
                'terminal_id' => 'nullable|array',
                'terminal_id.*' => 'nullable|string|max:100',
                'terminal_serial_no' => 'nullable|array',
                'terminal_serial_no.*' => 'nullable|string|max:100',
            ], [
                'years_in_business.required' => 'Number of years in business is required.',
            ]);

            $validator->after(function ($validator) use ($request) {
                $terminalIds = $request->input('terminal_id', []);
                $terminalSerials = $request->input('terminal_serial_no', []);

                $terminalIds = array_values(array_filter($terminalIds, function ($value) {
                    return $value !== null && $value !== '';
                }));
                $terminalSerials = array_values(array_filter($terminalSerials, function ($value) {
                    return $value !== null && $value !== '';
                }));

                if (count($terminalIds) > 0 && count($terminalIds) !== count($terminalSerials)) {
                    $validator->errors()->add('terminal_serial_no', 'Terminal IDs and serial numbers must match.');
                }
            });

            $validator->after(function ($validator) use ($request, $application) {
                $terminalSerials = $request->input('terminal_serial_no', []);
                foreach ($terminalSerials as $serial) {
                    if ($serial === null || $serial === '') {
                        continue;
                    }

                    $exists = Terminal::where('serial_no', $serial)
                        ->where('business_id', '!=', $application->id)
                        ->exists();
                    if ($exists) {
                        $validator->errors()->add('terminal_serial_no', "Terminal serial number {$serial} already exists.");
                    }
                }
            });

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            // Caution fee gate (same rule the BRM dashboard enforces), run only
            // once everything else has validated because it may debit the
            // merchant: a terminal can only be newly assigned when the fee is
            // paid or waived. Terminals the business already holds may still
            // be re-saved with the rest of the form.
            $cautionFeePaid = $request->caution_fee_paid;
            $heldSerials = Terminal::where('business_id', $application->id)->pluck('serial_no')->all();
            $newSerials = array_values(array_filter((array) $request->input('terminal_serial_no', []), function ($serial) use ($heldSerials) {
                return $serial !== null && $serial !== '' && !in_array($serial, $heldSerials, true);
            }));

            if (count($newSerials) > 0) {
                $businessSavings = Savings::where('business_id', $application->id)->where('account_type', 'business')->first()
                    ?? Savings::where('borrower_id', $application->borrower_id)->whereNull('business_id')->latest()->first();

                $caution = app(\App\Services\CautionFeeGate::class)->settle(
                    $application,
                    $businessSavings,
                    $newSerials[0],
                    $request->boolean(\App\Services\CautionFeeGate::CONFIRM_FIELD),
                    (string) $request->input('caution_fee_paid'),
                );

                if (! $caution['ok']) {
                    return redirect()->back()->withErrors(['terminal_serial_no' => $caution['message']])->withInput();
                }

                // Just debited: don't let the NO that was submitted overwrite it.
                if ($caution['charged']) {
                    $cautionFeePaid = 'YES';
                }
            }

            // Update the existing record
            $terminalIds = array_values(array_filter($request->input('terminal_id', []), function ($value) {
                return $value !== null && $value !== '';
            }));
            $terminalSerials = array_values(array_filter($request->input('terminal_serial_no', []), function ($value) {
                return $value !== null && $value !== '';
            }));

            $application->update([
                //     'business_name' => $request->business_name,
                //     'cac_regno' => $request->cac_regno,
                //     'date_of_incorporation' => $request->date_of_incorporation,
                'nature_of_business' => $request->nature_of_business,
                'industry' => $request->industry,
                'business_address' => $request->business_address,
                'website' => $request->website,
                'tax_id' => $request->tax_id,
                'years_in_business' => $request->years_in_business,
                'years_at_office_location' => $request->years_at_office_location,
                'caution_fee_paid' => $cautionFeePaid,
            ]);

            if (count($terminalSerials) > 0) {
                foreach ($terminalSerials as $index => $serial) {
                    $terminalId = $terminalIds[$index] ?? null;
                    Terminal::updateOrCreate(
                        ['serial_no' => $serial],
                        [
                            'terminal_id' => $terminalId,
                            'borrower_id' => $application->borrower_id,
                            'company_id' => $application->company_id,
                            'business_id' => $application->id,
                            'status' => 'active',
                            'state' => $application->state,
                            'city' => $application->lga,
                        ]
                    );
                }
            }

            $audit = app(MerchantAuditService::class);
            $audit->updated(
                $application,
                'business details',
                $audit->diff($auditBefore['application'], $application->fresh()->attributesToArray()),
                $auditBefore['status'],
                array_filter(['terminals' => $terminalSerials]),
                $request
            );

            $url = "/wizard/step4/" . base64_encode($application->id);
            return redirect($url)->with('success', 'Business details saved successfully!');
        }

        $states = [];
        $page = 'step3';
        $application = BusinessApplication::find(base64_decode($id));
        $terminals = Terminal::where('business_id', $application->id)
            ->orderBy('serial_no')
            ->get();

        return view('business', compact('page', 'states', 'application', 'terminals'));
    }


    public function submitFinalApplication(Request $request, $id = null)
    {
        // Retrieve application ID from session
        $applicationId = $id;

        // If no application ID found, redirect to step 1
        if (!$applicationId) {
            return redirect('/wizard/step1')->with('error', 'Please complete previous steps first.');
        }

        if ($request->isMethod('post')) {
            // Fetch the existing application
            $application = BusinessApplication::find(base64_decode($applicationId));

            // Update status to "submitted"
            $application->update([
                'status' => 'submitted',
            ]);

            // Clear session after final submission
            session()->forget('application_id');


            //inform the credit team
            $msg = "<p>Hello Team,</p>
            <p>A new merchant application has been submitted and is ready for your review. Below are the details of the application:</p>

            <p><b>Applicant Details:</b></p>

            <p>Merchant Name:  " . $application->first_name . " " . $application->last_name . " </p>
            <p> Business Name: " . $application->business_name . "</p>
            <p>Business Address: " . $application->business_address . "</p>
            <p>Submission Date: " . now() . "</p>
            <p>Username: " . $application->borrower->email . "</p>
            <p>Temporary Password: " . $application->borrower->bvn . "</p>
            <p>Please proceed with the necessary evaluation and approval process.</p>

            <p>Thank you for your prompt attention to this matter.</p>

            <p>Best regards,</p>

            ";
            $view = view("emails.generic", ['msg' => $msg]);

            $role = Role::where('role_name', 'Business Unit')->first();
            if ($role) {
                $staff = Staff::where('role_id', $role->id)->first();
                if ($staff) {
                    $email = $staff->email;
                } else {
                    $email = 'kfajuyigbe@rexmfbank.com';
                }

                if (config('app.env') == 'local' || config('app.env') == 'staging') {
                    $email = config('app.dev_email');
                    tribearcSendMail(config('app.name') . " - New Loan Application Submitted", $view, $email);
                } else {
                    tribearcSendMail(config('app.name') . " - New Loan Application Submitted", $view, $email);
                }
            }

            if (config('app.env') == 'production') {
                //create the mifos customer
                app(\App\Http\Controllers\BusinessController::class)->create_mifos($applicationId);
            }

            return redirect('/businesses')->with('success', 'Application submitted successfully!');
        }

        // Retrieve application details for confirmation
        $application = BusinessApplication::with('directors')->find(base64_decode($id));

        if (!$application) {
            return redirect('/wizard/step1')->with('error', 'Please complete previous steps first.');
        }
        $borrower = Borrower::find($application->borrower_id);
        $nextOfKin = NextOfKin::where('borrower_id', $application->borrower_id)->first();
        $kycDocuments = DB::table('kyc_documents')->where('business_id', $application->id)->get();
        $terminals = Terminal::where('business_id', $application->id)
            ->orderBy('serial_no')
            ->get();

        $page = 'step4';
        $states = [];
        return view('business', compact('page', 'application', 'states', 'borrower', 'nextOfKin', 'kycDocuments', 'terminals'));
    }



    public function topup(Request $request, $id = null)
    {
        if ($id) {
            $application = LoanApplication::find(base64_decode($id));
        } else {
            $application = null;
        }


        return view('apply_topup', compact('application'));
    }

    public function loan_topup(Request $request, $id = null)
    {
        if ($request->has('net_pay') &&  !empty($request->net_pay)) {
            $request->merge([
                'net_pay' => str_replace(',', '', $request->net_pay),
            ]);
        }
        if ($request->has('loan_amount')) {
            $request->merge([
                'loan_amount' => str_replace(',', '', $request->loan_amount),
            ]);
        }

        //validate the following loan_amount, tenor, pay_off, withdrawal, feedback,
        $validator = Validator::make($request->all(), [
            'loan_amount' => 'required|numeric',
            'tenor' => 'required|numeric',
            'phone' => 'nullable|regex:/^0\d{10}$/',
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'dob' => 'nullable|date',
            'employment_date' => 'nullable|date',
        ], [
            'phone.regex' => 'Must be exactly 11 digits and start with 0.',
        ]);

        $input = $request->all();

        // $dateFields = ['dob', 'employment_date', 'created_at', 'updated_at']; // Add other date fields if any

        // foreach ($input as $key => $value) {
        //     if (is_null($value)) {
        //         $validatedData[$key] = in_array($key, $dateFields) ? date('Y-m-d',strtotime(now())) : 'N/A';
        //     }else{
        //         $validatedData[$key] = $value;
        //     }
        // }

        $numericFields = ['net_pay', 'loan_amount', 'tenor']; // add any numeric/decimal fields
        $dateFields = ['dob', 'employment_date', 'created_at', 'updated_at'];

        foreach ($input as $key => $value) {
            if (is_null($value)) {
                if (in_array($key, $dateFields)) {
                    $validatedData[$key] = now()->toDateString();
                } elseif (in_array($key, $numericFields)) {
                    $validatedData[$key] = 0;
                } else {
                    $validatedData[$key] = 'N/A';
                }
            } else {
                $validatedData[$key] = $value;
            }
        }

        // first_name / last_name are 'nullable' in validation above (this is a
        // loan top-up on an existing borrower, so the form doesn't collect a
        // name), but loan_applications.first_name/last_name are NOT NULL with no
        // default — the foreach above only defaults a key that was present and
        // null, not one the request omitted entirely. Without this,
        // LoanApplication::create() below throws "Column cannot be null" the
        // same way terminals.status did.
        $validatedData['first_name'] = $validatedData['first_name'] ?? 'N/A';
        $validatedData['last_name']  = $validatedData['last_name']  ?? 'N/A';



        $validatedData['dob'] = date('Y-m-d', strtotime(now()));
        $validatedData['bvn'] = 'N/A';
        $validatedData['nin'] = 'N/A';
        $validatedData['customer_status'] = 'Yes';
        $validatedData['photo'] = 'N/A';
        $validatedData['id_card'] = 'N/A';
        $validatedData['account_officer_code'] = 'N/A';
        $validatedData['agreement'] = 'N/A';
        $validatedData['in_charge'] = 'Sales Manager';
        $validatedData['in_charge_time'] = date('Y-m-d h:i', strtotime(now()));
        $validatedData['officer_name'] = auth()->user()->staff ? auth()->user()->staff->getNameAttribute() : 'N/A';
        $validatedData['officer_email'] = auth()->user()->staff ? auth()->user()->staff->email : 'N/A';
        $validatedData['company_id'] = auth()->user()->company_id ?? config('app.company_id');
        $validatedData['branch_id'] = auth()->user()->branch_id ?? config('app.branch_id');
        $validatedData['account_officer_code'] = auth()->user()->staff ? auth()->user()->staff->id : 'N/A';
        $validatedData['status'] = 'pending';


        // dd($request->all(), $input, $validatedData);



        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }


        //find the staff with Sales Department Manager role and send the email to him
        $role = Role::where('role_name', 'Sales Department Manager')->first();
        if ($role) {
            $staff = Staff::where('role_id', $role->id)->first();
            if ($staff) {
                $email = $staff->email;
            } else {
                return redirect('/borrowers/view_applications')->with('success', 'No sales manager found!');
            }
        }

        if ((auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name != 'Sales Department')  && (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name != 'Credit Department') && (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name != 'Credit Manager')) {
            return redirect('/borrowers/view_applications')->with('success', 'Only Account officers or Credit officers can start a Loan top up or renewal!');
        }



        $feedback = $request->feedback;
        //flag duplication entries from two different officers using bvn

        $exist = LoanApplication::find(base64_decode($id));
        $newFeedback =  $feedback;
        if ($exist) {
            //payoff the old loan and create a new loan
            $loan = Loan::where('application_id', $exist->id)->first();
            if ($loan) {

                $schedules = Schedule::with("repayments")->where("loan_id", $loan->id)->get();

                if (!$loan || $schedules->isEmpty()) {
                    return redirect()->back()->with('error', 'Loan or schedules not found');
                }

                // Calculate the outstanding balance
                $outstandingBalance = Schedule::where("loan_id", $loan->id)->where('status', 'pending')->sum("due_amount");
                $amountPayingNow = request()->input('pay_off'); // Get amount user is paying

                $unpaidSchedules = $schedules->filter(function ($schedule) {
                    return !$schedule->repayments->isEmpty() && $schedule->repayments->where('status', 'pending')->count() > 0;
                });

                $totalUnpaidAmount = $unpaidSchedules->sum('due_amount'); // Total unpaid amount

                // If the amount the user is paying equals the balance, process repayments and close the loan
                if ($amountPayingNow == $outstandingBalance) {
                    foreach ($unpaidSchedules as $schedule) {
                        if ($schedule->status === 'pending') {
                            $schedule->status = 'completed';
                            $schedule->save();

                            //create a repayment for it
                            Repayment::create([
                                "schedule_id" => $schedule->id,
                                "loan_id" => $loan->id,
                                "borrower_id" => $loan->borrower_id,
                                "collection_date" => now(),
                                "collected_by" => auth()->user()->email,
                                "description" => 'Loan Top',
                                "repayment_method" => 'Loan Liquidation via Topup',
                                "total_amount_paid" => convertFloat($schedule["due_amount"]),
                                "branch_id" => auth()->user()->branch_id,
                                "company_id" => auth()->user()->company_id,
                            ]);
                        }
                    }

                    // Update loan status to closed
                    $totalPaid = Repayment::where("loan_id", $loan->id)->sum("total_amount_paid");
                    $balanceDue = max(0, $loan->total_outstanding_amount - $totalPaid);


                    $loan->loan_status = 25;
                    $loan->loan_status_name = 'fully paid';
                    $loan->paid_principal = $totalPaid;
                    $loan->principal_balance = $balanceDue;
                    $loan->save();

                    $newApplication = $exist->replicate(); // Clone the existing record

                    // Get website from the request's host or URL
                    $website = $request->getHost();

                    $newApplication->company_id = auth()->user()->company_id;
                    $newApplication->branch_id = auth()->user()->branch_id;
                    // $newApplication->onboardingId = uniqid('onboarding-');
                    //default password for all loan applicants
                    // $newApplication->password = substr(uniqid(),0, 4);


                    $newApplication->account_officer_code = auth()->user()->staff->id; //staff id
                    $newApplication->officer_name = auth()->user()->staff->getNameAttribute();
                    $newApplication->officer_email = auth()->user()->staff->email;


                    if ($request->hasFile('loan_form')) {
                        $newApplication->loan_form = app(FileUploadService::class)->store($request->file('loan_form'), 'loan_applications/loan_forms');
                    }

                    $newApplication->agreement =  true;
                    $newApplication->in_charge  = $email;
                    $newApplication->in_charge_time  = Carbon::now();

                    $staffName = auth()->user()->first_name . ' ' . auth()->user()->last_name;
                    $status = 'Pending';
                    $newFeedback = "Staff: {$staffName} <br>Remark: {$request->feedback}<br>Status: {$status}<br><br>";
                    $newFeedback .= "\n" . $feedback; //this is to auto flag top loan application when encountered

                    $newApplication->loan_amount = $request->loan_amount;
                    $newApplication->tenor = $request->tenor;
                    $newApplication->save(); // Save as a new record

                    return redirect()->back()->with('success', 'All repayments paid off. Loan closed successfully');
                } else {
                    return redirect()->back()->with('error', 'Amount paid does not match the loan balance');
                }
            } else {
                return redirect()->back()->with('error', 'Old Loan not found to pay off!!');
            }
        }

        if ($request->hasFile('payslip')) {
            $validatedData['payslip'] = app(FileUploadService::class)->store($request->file('payslip'), 'loan_applications/payslips');
        } else {
            unset($validatedData['payslip']); // Prevent overwriting old value with null
        }


        if ($request->hasFile('loan_form')) {
            $validatedData['loan_form'] = app(FileUploadService::class)->store($request->file('loan_form'), 'loan_applications/loan_forms');
        } else {
            unset($validatedData['loan_form']);
        }


        if ($id) {
            // Editing existing record
            $application = LoanApplication::find($id);
            if (!$application) {
                return redirect()->back()->with('success', 'Application not found!!');
            }

            $validatedData['feedback'] = $application->feedback . "\n" . $newFeedback;
            $application->update($validatedData);

            return redirect('/borrowers/view_applications')->with('success', 'Loan application updated successfully.');
        } else {
            // Creating new record
            // dd($validatedData) ;
            $validatedData['feedback'] = $newFeedback;
            $application = LoanApplication::create($validatedData);
            $m = 'Application submitted successfully!';
        }



        //inform the credit team
        $msg = "<p>Dear $staff->first_name,</p>
        <p>I am pleased to inform you that a top-up loan application has been submitted and is ready for your review. Below are the details of the application:</p>

        <p><b>Applicant Details:</b></p>

        <p>Name:  " . $validatedData['first_name'] . " " . $validatedData['last_name'] . " </p>
        <p> Loan Amount Requested: ₦" . number_format($validatedData['loan_amount'], 2, '.', ',') . "</p>
        <p>Tenor of Loan: " . $validatedData['tenor'] . "</p>
        <p>Submission Date: " . $application['created_at'] . "</p>
        <p>Please proceed with the necessary evaluation and approval process. If you require any additional information or documentation, kindly let me know.</p>

         <p>Thank you for your prompt attention to this matter.</p>

        <p>Best regards,</p>

        ";
        $view = view("emails.generic", ['msg' => $msg]);


        tribearcSendMail(config('app.name') . " - TopUp Loan Application", $view, $email);

        return redirect('/borrowers/view_applications')->with('success', 'Loan application submitted successfully.');
    }


    public function apply(Request $request)
    {


        // $url = '/webloan/product';
        // $loan_products =  json_decode($this->sendGetRequest($url), true);
        // if($loan_products['responseCode'] == '000'){
        //    $loan_products = $loan_products['data'];
        // }

        // //get loan officers
        // $url = '/webloan/accountOfficers';
        // $loan_officers =  json_decode($this->sendGetRequest($url), true);
        // if($loan_officers['responseCode']=='000'){
        //     $loan_officers = $loan_officers['data'];
        // }

        //  dd($loan_products, $loan_officers);
        //find the staff with Sales Department Manager role and send the email to him
        $role = Role::where('role_name', 'Sales Department Manager')->first();
        if ($role) {
            $staff = Staff::where('role_id', $role->id)->first();
            if (!$staff) {
                return redirect()->back()->with('error', 'Assign a Sales Department Manager to submit loan application!');
            }
        } else {
            return redirect()->back()->with('error', 'Create a Sales Department Manager Role to submit loan application!');
        }

        $role = Role::where('role_name', 'Sales Department Manager')->first();
        if (!$role) {
            return redirect()->back()->with('error', 'Create a Sales Department Role to submit loan application!');
        }
        $loan_officers =   Staff::where('role_id', $role->id)->get();
        $loan_products =  LoanProduct::where('loan_status', 1)->get();

        $application = null;
        //if editing loan application
        $application_id = $request->query('application_id');
        if ($application_id) {
            $application = LoanApplication::find($application_id);
            $url = "/borrowers/loan_application?application_id=$application_id";
        } else {
            $url = '/borrowers/loan_application';
        }

        return view('apply', compact('loan_officers', 'loan_products', 'application'));
    }

    public function apply_rexcredit(Request $request)
    {
        if ($request->isMethod('post')) {

            // dd($request->all());
            // Validation rules
            $rules = [
                // Loan Information
                'business_name' => 'required|string|max:255',
                'rc_number' => 'nullable|string|max:50',
                'industry' => 'required|string|max:100',
                'position' => 'nullable|string|max:50',
                'loan_amount' => 'required|numeric|min:1000',
                'loan_amount_words' => 'nullable|string|max:255',
                'loan_duration' => 'required|integer|min:1',
                'loan_purpose' => 'required|string|max:500',
                'referred_by' => 'nullable|string|max:100',
                'referrer_phone' => 'nullable|string|max:15',
                'loan_address' => 'required|string|max:255',
                'loan_city' => 'required|string|max:100',
                'loan_state' => 'required|string|max:100',

                // Bank Information
                'account_name' => 'required|string|max:100',
                'bvn' => 'required|digits:11',
                // 'nin' => 'required|digits',
                'bank_name' => 'required|string|max:100',
                'account_number' => 'required|string|max:20',

                // Documents
                'id_type' => 'required',
                'upload_id' => 'required|mimes:jpg,jpeg,png,pdf|max:5048',
                'upload_passport' => 'required|mimes:jpg,jpeg,png|max:5048',
                'upload_bank_statement' => 'required|mimes:jpg,jpeg,png,pdf|max:5048',
                'upload_utility_bill' => 'required|mimes:jpg,jpeg,png,pdf|max:5048',
                'upload_cac' => 'nullable|mimes:jpg,jpeg,png,pdf|max:5048',
                'upload_others_name.*' => 'nullable|string|max:100',
                'upload_others_file.*' => 'nullable|mimes:jpg,jpeg,png,pdf|max:5048',
            ];


            // $validated = $request->validate($rules);

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                //if api request, return json response
                //else redirect back with errors
                if ($request->wantsJson()) {
                    return response()->json(['errors' => $validator->errors()], 422);
                } else {
                    return redirect()->back()->withErrors($validator)->withInput();
                }
            }

            $validated = $validator->validated();

            try {

                DB::beginTransaction();

                $website = request()->getHost(); // Gets the host part of the URL, e.g. "example.com"

                $company = Company::where('website', 'like', '%' . $website . '%')->first();
                // dd($company, $website);
                if (!$company) {
                    $this->error('Company not recognized!');
                }
                $branch = Branch::where('home_branch_id', $company->id)->first();
                if (!$branch) {
                    $this->error('Branch not recognized!');
                }
                // dd($branch);

                $dob = Carbon::create($request->dob_year, $request->dob_month, $request->dob_day)->format('Y-m-d');

                // Check if borrower exists by BVN
                $borrower = Borrower::updateOrCreate(
                    ['bvn' => $request->bvn],
                    [
                        'first_name' => $request->first_name, // Or parse if you have separate first/last
                        'last_name' => $request->last_name,
                        'customer_type' => 'business',
                        'status' => 'pending',
                        'kyc_status' => 'pending',
                        'company_id' => $company->id,
                        'branch_id' => $branch->id ?? 1,
                        'id_type' => $request->id_type,
                        'phone' => $request->phone,
                        'email' => $request->email,
                        'gender' => $request->gender,
                        'dob' => $dob,
                        'address' => $request->address,
                        'state' => $request->state,
                        'city' => $request->lga,
                        'unique_number' => $request->bvn,
                    ]
                );

                // Handle file uploads
                $fileFields = [
                    'upload_id' => 'id_card',
                    'upload_passport' => 'passport_photo',
                    'upload_bank_statement' => 'bank_statement',
                    'upload_utility_bill' => 'utility_bill',
                    'upload_cac' => 'cac_certificate',
                ];

                $filePaths = [];
                foreach ($fileFields as $input => $column) {
                    if ($request->hasFile($input)) {
                        $filePaths[$column] = app(FileUploadService::class)->store($request->file($input), 'business_applications');
                    }
                }

                $otherDocuments = [];
                if ($request->hasFile('upload_others_file')) {
                    $otherNames = $request->input('upload_others_name', []);
                    foreach ($request->file('upload_others_file') as $index => $file) {
                        if (!$file) {
                            continue;
                        }
                        $path = app(FileUploadService::class)->store($file, 'business_applications');
                        $docName = $otherNames[$index] ?? null;
                        // Save $path to database using kyc_documents table
                        KycDocument::create([
                            'borrower_id' => $borrower->id,
                            'document_type' => 'other',
                            'filename' => $file->getClientOriginalName(),
                            'file_path' => $path,
                            'status' => 'pending',
                            'description' => $docName ?: 'Other Document',
                            'company_id' => $company->id,
                            'branch_id' => $branch->id ?? 1,
                        ]);

                        $otherDocuments[] = [
                            'name' => $docName,
                            'path' => $path,
                        ];
                    }
                }


                // Save file paths to borrower (optional: if you track ID docs per borrower)
                $borrower->update([
                    'passport_photo' => $filePaths['passport_photo'] ?? $borrower->passport_photo,
                    'id_value' => $filePaths['id_card'] ?? $borrower->id_value,
                ]);


                $nokData = [
                    'first_name'   => $request->nok_first_name,
                    'middle_name'  => $request->nok_middle_name,
                    'last_name'    => $request->nok_last_name,
                    'relationship' => $request->nok_relationship,
                    'dob'          => $request->nok_dob,
                    'email'        => $request->nok_email,
                    'phone'        => $request->nok_phone,
                    'address'      => $request->nok_address,
                    'company_id' => $company->id,
                    'branch_id' => $branch->id ?? 1,
                ];

                NextOfKin::updateOrCreate(
                    ['borrower_id' => $borrower->id],
                    $nokData
                );


                $cleanData = $request->except(array_keys($request->files->all()));
                if ($otherDocuments) {
                    $cleanData['other_documents'] = $otherDocuments;
                }

                $loan = LoanApplication::create([
                    'borrower_id' => $borrower->id,
                    'first_name' => $borrower->first_name,
                    'last_name' => $borrower->last_name,
                    'middle_name' => $borrower->middle_name,
                    'dob' => $borrower->dob,
                    'bvn' => $request->bvn,
                    'nin' => $request->nin ?? '',
                    'phone' => $request->phone,
                    'email' => $request->email,
                    'state' => $request->state,
                    'gender' => $request->email,
                    'address' => $request->address,
                    'bank_name' => $request->bank_name,
                    'account_number' => $request->account_number,
                    'account_name' => $request->account_name,
                    'loan_amount' => $request->loan_amount,
                    'tenor' => $request->loan_duration,
                    'purpose' => $request->loan_purpose,
                    'bank_statement' => $request->referred_by,
                    'next_of_kin_name' => $request->nok_first_name . ' ' . $request->nok_last_name,
                    'next_of_kin_phone' => $request->nok_phone,
                    'next_of_kin_relationship' => $request->nok_relationship,
                    'photo' => $filePaths['passport_photo'],
                    'id_card' => $filePaths['id_card'],
                    'in_charge' => '',
                    'status' => 'Pending',
                    'company_id' => $company->id,
                    'branch_id' => $branch->id ?? 1,
                    'employment_type' => 'N/A',
                    'employer' => 'N/A',
                    'savings_product_id' => 'N/A',
                    'ippis' => 'N/A',
                    'employment_date' => $borrower->dob,
                    'grade_level' => 'N/A',
                    'net_pay' => 0,
                    'customer_status' => 'N/A',
                    'payslip' => 'N/A',
                    'loan_form' => 'N/A',
                    'account_officer_code' => 'N/A',
                    'agreement' => 'N/A',
                    'loan_type' => 'N/A',
                    'data' => json_encode($cleanData),
                ]);

                // dd($loan);

                // Save application
                $applicationData = [
                    'borrower_id' => $borrower->id,
                    'business_name' => $request->business_name,
                    'rc_number' => $request->rc_number,
                    'industry' => $request->industry,
                    'position' => $request->position,
                    'loan_amount' => $request->loan_amount,
                    'loan_amount_words' => $request->loan_amount_words,
                    'loan_duration' => $request->loan_duration,
                    'loan_purpose' => $request->loan_purpose,
                    'referred_by' => $request->referred_by,
                    'referrer_phone' => $request->referrer_phone,
                    'loan_address' => $request->loan_address,
                    'loan_city' => $request->loan_city,
                    'loan_state' => $request->loan_state,
                    'account_name' => $request->account_name,
                    'bank_name' => $request->bank_name,
                    'account_number' => $request->account_number,
                    'bvn' => $request->bvn,
                    'id_card' => $filePaths['id_card'] ?? null,
                    'passport_photo' => $filePaths['passport_photo'] ?? null,
                    'bank_statement' => $filePaths['bank_statement'] ?? null,
                    'utility_bill' => $filePaths['utility_bill'] ?? null,
                    'cac_certificate' => $filePaths['cac_certificate'] ?? null,
                    'company_id' => $company->id,
                    'branch_id' => $branch->id ?? 1,
                    'status' => 'pending',
                    'bank_name' => $request->bank_name,
                    'bank_account_no' => $request->account_number,
                    'bank_account_name' => $request->account_name,
                    'company_id' => $company->id,
                    'branch_id' => $branch->id ?? 1,
                ];


                // dd($req)
                $application = BusinessApplication::create($applicationData);

                DB::commit();  // everything ok

                // The credit assessment (document reading, bureau check, model calls) runs
                // in the background: a public form must not wait on, or pay for, AI calls
                // while the applicant waits.
                if (config('credit_ai.enabled')) {
                    \App\Jobs\GenerateCreditAssessmentJob::dispatch($loan->id);
                }

                return back()->with("success", "Loan Application submitted successfully!");
            } catch (\Exception $e) {
                DB::rollBack(); // undo all changes

                // Optional: log or rethrow
                // Log::error($e->getMessage());

                return back()->with('error', 'Something went wrong. Please try again.');
            }
        }

        return view('apply_rexcredit');
    }

    public function viewCreditAssessmentMemo($loanApplicationId)
    {
        $loan = LoanApplication::findOrFail($loanApplicationId);
        $borrower = Borrower::with('businessApplication')->find($loan->borrower_id);

        // Laravel automatically casts data field as array
        $memo = $loan->data['credit_assessment_memo'] ?? null;

        $businessApplication = $borrower?->businessApplication;

        // Credit AI: every stored version, the one being viewed, and what it was based on.
        $versions = DB::table('credit_assessments')
            ->where('loan_application_id', $loan->id)
            ->orderByDesc('version')
            ->get(['id', 'version', 'kind', 'edited_section', 'model_used', 'cost_usd', 'created_by', 'created_at', 'feature_set_id']);
        $assessment = null;
        if ($versions->isNotEmpty()) {
            $wanted = request()->integer('version') ?: $versions->first()->version;
            $assessment = DB::table('credit_assessments')->where('loan_application_id', $loan->id)->where('version', $wanted)->first()
                ?? DB::table('credit_assessments')->where('id', $versions->first()->id)->first();
            $memo = ['raw_memo' => $assessment->raw_memo, 'assessment_id' => $assessment->id, 'version' => $assessment->version];
        }
        $risk = $assessment ? (json_decode((string) $assessment->risk, true) ?: []) : [];
        $featureSet = $assessment && $assessment->feature_set_id
            ? DB::table('credit_feature_sets')->where('id', $assessment->feature_set_id)->first()
            : null;
        $facts = $featureSet ? (json_decode((string) $featureSet->facts, true) ?: []) : [];
        $factSources = $featureSet ? (json_decode((string) $featureSet->fact_sources, true) ?: []) : [];
        $comparables = $assessment ? (json_decode((string) $assessment->comparables, true) ?: []) : [];
        $knowledge = $assessment && $assessment->knowledge_ids
            ? DB::table('credit_knowledge')->whereIn('id', json_decode($assessment->knowledge_ids, true) ?: [])->get(['id', 'kind', 'title'])
            : collect();
        $canVerifyFacts = (bool) optional(auth()->user()?->staff)->hasPermission('credit_memo_verify_facts');

        return view('credit_assessment_memo', compact(
            'loan',
            'borrower',
            'memo',
            'businessApplication',
            'versions',
            'assessment',
            'risk',
            'featureSet',
            'facts',
            'factSources',
            'comparables',
            'knowledge',
            'canVerifyFacts'
        ));
    }

    // Removed duplicate methods - now using CreditAssessmentService
    // - generateCreditAssessmentMemo()
    // - prepareDocumentInputs()
    // - buildDocumentSummary()
    // - extractDocumentText()
    // - extractPdfText()
    // - extractImageText()
    // - appendImagePayload()




    public function loan_applications(Request $request, $id = null)
    {


        $request->merge([
            'net_pay' => str_replace(',', '', $request->net_pay),
            'loan_amount_new' => str_replace(',', '', $request->loan_amount_new),
            'loan_amount_topup' => str_replace(',', '', $request->loan_amount_topup),
            'pay_off' => str_replace(',', '', $request->pay_off),
            'withdrawal' => str_replace(',', '', $request->withdrawal),
            'first_name' => (strtoupper($request->first_name)),
            'last_name' => (strtoupper($request->last_name)),
            'middle_name' => $request->middle_name ? (strtoupper($request->middle_name)) : null,
        ]);


        $isEditing = $id !== null;

        // Define validation rules
        $rules = [
            'first_name' => ($isEditing ? 'nullable' : 'required') . '|string|max:255',
            'last_name' => ($isEditing ? 'nullable' : 'required') . '|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'gender' => ($isEditing ? 'nullable' : 'required') . '|string|max:255',
            'dob' => ($isEditing ? 'nullable' : 'required') . '|date',
            'phone' => ($isEditing ? 'nullable' : 'required') . '|string|max:15',
            'other_phone' => 'nullable',
            'bvn' => ($isEditing ? 'nullable' : 'required') . '|string|max:11',
            'customer_status' => ($isEditing ? 'nullable' : 'required') . '|string|max:11',
            'nin' => ($isEditing ? 'nullable' : 'required') . '|string|max:11',
            'email' => 'nullable|email|max:255',
            'address' => ($isEditing ? 'nullable' : 'required') . '|string|max:500',
            'state' => 'nullable|string|max:255',
            'employment_type' => ($isEditing ? 'nullable' : 'required') . '|string|max:255',
            'employer' => ($isEditing ? 'nullable' : 'required') . '|string|max:255',
            'ippis' => ($isEditing ? 'nullable' : 'required') . '|string|max:50',
            'employment_date' => ($isEditing ? 'nullable' : 'required') . '|date',
            'grade_level' => ($isEditing ? 'nullable' : 'required') . '|string|max:50',
            'net_pay' => ($isEditing ? 'nullable' : 'required') . '|numeric|max:99999999',
            // 'tenor' => ($isEditing ? 'nullable' : 'required') . '|integer',
            // 'loan_amount' => ($isEditing ? 'nullable' : 'required') . '|numeric|max:99999999',
            'pay_off' => ($isEditing ? 'nullable' : 'nullable') . '|numeric|max:99999999',
            // 'withdrawal' => ($isEditing ? 'nullable' : 'nullable') . '|numeric|max:99999999',

            'customer_status' => 'required|in:Yes,No',
            // 'loan_amount_new' => 'required_if:customer_status,No|nullable|numeric|min:1000',
            // 'loan_amount_topup' => 'required_if:customer_status,Yes|nullable|numeric|min:1000',
            // 'pay_off' => 'required_if:customer_status,Yes|nullable|numeric|min:0',
            'withdrawal' => 'required_if:customer_status,Yes|nullable|numeric|min:0',

            'purpose' => 'nullable|string|max:255',
            'tenor' => ($isEditing ? 'nullable' : 'required') . '|integer|max:24',

            // Make document files optional when editing
            'photo' => ($isEditing ? 'nullable' : 'required') . '|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'id_card' => ($isEditing ? 'nullable' : 'required') . '|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'payslip' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'bank_statement' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5048',

            'loan_product' => 'nullable|max:255',
            'feedback' => 'nullable|string|max:500',
            'next_of_kin_name' => ($isEditing ? 'nullable' : 'required') . '|string|max:255',
            'next_of_kin_phone' => ($isEditing ? 'nullable' : 'required') . '|string|max:15',
            'next_of_kin_relationship' => ($isEditing ? 'nullable' : 'required') . '|string|max:50',
            'bank_name' => ($isEditing ? 'nullable' : 'required') . '|string|max:255',
            'account_number' => ($isEditing ? 'nullable' : 'required') . '|string|max:16',
            'account_name' => ($isEditing ? 'nullable' : 'required') . '|string|max:60',
            'genda' => ($isEditing ? 'nullable' : 'nullable') . '|string|max:100',
            'command' => ($isEditing ? 'nullable' : 'nullable') . '|string|max:100',
        ];

        // Validate pthe request
        $validatedData = $request->validate($rules);

        $identityPayload = [
            'firstname' => $validatedData['first_name'] ?? $request->first_name,
            'lastname' => $validatedData['last_name'] ?? $request->last_name,
            'middlename' => $validatedData['middle_name'] ?? $request->middle_name,
            'dob' => $validatedData['dob'] ?? $request->dob,
            'phone' => $validatedData['phone'] ?? $request->phone,
            'email' => $validatedData['email'] ?? $request->email,
            'gender' => $validatedData['gender'] ?? $request->gender,
        ];

        $companyId = auth()->user()?->company_id;

        // BVN and NIN verification removed - now done manually via verify buttons

        if ($request->customer_status === 'Yes') {
            $validatedData['loan_amount'] = $request->loan_amount_topup;
            $validatedData['pay_off'] = is_numeric($request->pay_off) ? $request->pay_off : 0;
            $validatedData['withdrawal'] = is_numeric($request->withdrawal) ? $request->withdrawal : 0;
        } else {
            $validatedData['loan_amount'] = $request->loan_amount_new;
            $validatedData['pay_off'] = 0;
            $validatedData['withdrawal'] = 0;
        }

        $feedback = '';
        //flag duplication entries from two different officers using bvn
        $exist = LoanApplication::where('bvn', trim($request->bvn))->first();
        if (!$isEditing && $exist && $exist->officer_email != auth()->user()->email) {
            //return redirect('/borrowers/view_applications')->with('success', "A loan application with this BVN already exist. Submitted by $exist->officer_name");
            $validatedData['customer_details'] = "Similar Loan Already Exist with bvn: $exist->bvn and id: $exist->id";
        } elseif (!$isEditing && $exist && $exist->officer_email == auth()->user()->email) {
            // $feedback = "Topup application from $exist->officer_name";
            $url = "/loan-topup/" . base64_encode($exist->id);
            //return redirect($url)->with('success', "A loan application with this BVN already exist. Use the top up form!");
            $validatedData['customer_details'] = "Similar Loan Already Exist with bvn: $exist->bvn and id: $exist->id";
        }

        //find the staff with Sales Department Manager role and send the email to him
        $role = Role::where('role_name', 'Sales Department Manager')->first();
        if ($role) {
            $staff = Staff::where('role_id', $role->id)->first();
            if ($staff) {
                $email = $staff->email;
            } else {
                return redirect('/borrowers/view_applications')->with('success', 'No sales manager found!');
            }
        }

        if ((auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name != 'Sales Department')  && (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name != 'Credit Department') && (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name != 'Credit Manager')) {
            return redirect('/borrowers/view_applications')->withError('Only Account officers can start a Loan application!');
        }


        // Get website from the request's host or URL
        $website = $request->getHost();
        // dd($website);
        // Fetch company_id and branch_id using the website
        $company = Company::where('website', $website)->first();
        $branch = Branch::where('website', $website)->first();

        $validatedData['company_id'] = auth()->user()->company_id;
        $validatedData['branch_id'] = auth()->user()->branch_id;
        $validatedData['onboardingId'] = uniqid('onboarding-');
        //default password for all loan applicants
        $validatedData['password'] = substr(uniqid(), 0, 4);

        if (!$isEditing) {
            $validatedData['account_officer_code'] = auth()->user()->staff->id; //staff id
            $validatedData['officer_name'] = auth()->user()->staff->getNameAttribute();
            $validatedData['officer_email'] = auth()->user()->staff->email;
        }

        // Handle file uploads
        $uploads = app(FileUploadService::class);

        if ($request->hasFile('photo')) {
            $validatedData['photo'] = $uploads->store($request->file('photo'), 'loan_applications/photos');
        } else {
            unset($validatedData['photo']);
        }

        if ($request->hasFile('id_card')) {
            $validatedData['id_card'] = $uploads->store($request->file('id_card'), 'loan_applications/id_cards');
        } else {
            unset($validatedData['id_card']);
        }

        if ($request->hasFile('payslip')) {
            $validatedData['payslip'] = $uploads->store($request->file('payslip'), 'loan_applications/payslips');
        } else {
            unset($validatedData['payslip']);
        }

        if ($request->hasFile('loan_form')) {
            $validatedData['loan_form'] = $uploads->store($request->file('loan_form'), 'loan_applications/loan_forms');
        } else {
            unset($validatedData['loan_form']);
        }

        if ($request->hasFile('other_files')) {
            $files = $request->file('other_files');

            if (!is_array($files)) {
                $files = [$files];
            }

            $newFilePaths = [];
            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $uploads->store($file, 'loan_applications/other_files');
                }
                if (!empty($path)) { // Ensure path is valid before adding
                    $newFilePaths[] = $path;
                }
            }

            // Retrieve existing file paths safely
            $existingFiles = ($exist && !empty($exist->other_files)) ? json_decode($exist->other_files, true) : [];

            // Ensure existingFiles is an array
            if (!is_array($existingFiles)) {
                $existingFiles = [];
            }

            // Merge valid new files with existing ones
            $mergedFiles = array_merge($existingFiles, $newFilePaths);

            // Only update if there are valid files
            if (!empty($mergedFiles)) {
                $validatedData['other_files'] = json_encode($mergedFiles);
            }
        } else {
            unset($validatedData['other_files']);
        }


        if ($request->hasFile('bank_statement')) {
            $validatedData['bank_statement'] = $uploads->store($request->file('bank_statement'), 'loan_applications/bank_statements');
        } else {
            unset($validatedData['bank_statement']);
        }


        $validatedData['agreement'] =  true;


        // dd($validatedData);


        if ($id) {
            //editing existing application
            unset($validatedData['in_charge']);
            unset($validatedData['in_charge_time']);
            $staffName = auth()->user()->first_name . ' ' . auth()->user()->last_name;
            $status = 'in_progress';
            $newFeedback = "Staff: {$staffName} <br>Remark: Loan application edited by staff. {$request->feedback}<br>Status: {$status}<br><br>";
            $newFeedback .= "\n" . $feedback; //this is to auto flag top loan application when encountered

            // Editing existing record
            $application = LoanApplication::find($id);
            if (!$application) {
                return redirect()->back()->with('success', 'Application not found!!');
            }

            $validatedData['feedback'] = $application->feedback . "\n" . $newFeedback;
            $application->update($validatedData);

            return redirect('/borrowers/view_applications')->with('success', 'Loan application updated successfully.');
        } else {

            $validatedData['in_charge'] = $email;
            $validatedData['in_charge_time']  = Carbon::now();
            $staffName = auth()->user()->first_name . ' ' . auth()->user()->last_name;
            $status = 'Pending';
            $newFeedback = "Staff: {$staffName} <br>Remark: {$request->feedback}<br>Status: {$status}<br><br>";
            $newFeedback .= "\n" . $feedback; //this is to auto flag top loan application when encountered

            // Creating new record
            $validatedData['feedback'] = $newFeedback;
            $application = LoanApplication::create($validatedData);
            $m = 'Application submitted successfully!';

            //inform the credit team
            $msg = "<p>Dear $staff->first_name,</p>
            <p>I am pleased to inform you that a new loan application has been submitted and is ready for your review. Below are the details of the application:</p>

            <p><b>Applicant Details:</b></p>

            <p>Name:  " . $validatedData['first_name'] . " " . $validatedData['last_name'] . " </p>
            <p> Loan Amount Requested: ₦" . number_format($validatedData['loan_amount'], 2, '.', ',') . "</p>
            <p>Tenor of Loan: " . $validatedData['tenor'] . "</p>
            <p>Submission Date: " . now() . "</p>
            <p>Please proceed with the necessary evaluation and approval process. If you require any additional information or documentation, kindly let me know.</p>

            <p>Thank you for your prompt attention to this matter.</p>

            <p>Best regards,</p>

            ";
            $view = view("emails.generic", ['msg' => $msg]);


            tribearcSendMail(config('app.name') . " - New Loan Application Submitted", $view, $email);

            return redirect('/borrowers/view_applications')->with('success', 'Loan application submitted successfully.');
        }
    }


    /**
     * Public, API-key-authenticated loan application submission (no Laravel session/JWT auth).
     * Tenant is resolved from the API key (via CheckApiSecret) rather than a logged-in staff user.
     */
    public function public_loan_applications(Request $request)
    {
        $request->merge([
            'net_pay' => str_replace(',', '', $request->net_pay),
            'loan_amount_new' => str_replace(',', '', $request->loan_amount_new),
            'loan_amount_topup' => str_replace(',', '', $request->loan_amount_topup),
            'pay_off' => str_replace(',', '', $request->pay_off),
            'withdrawal' => str_replace(',', '', $request->withdrawal),
            'first_name' => strtoupper($request->first_name),
            'last_name' => strtoupper($request->last_name),
            'middle_name' => $request->middle_name ? strtoupper($request->middle_name) : null,
        ]);

        $rules = [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'gender' => 'required|string|max:255',
            'dob' => 'required|date',
            'phone' => 'required|string|max:15',
            'other_phone' => 'nullable',
            'bvn' => 'required|string|max:11',
            'customer_status' => 'required|in:Yes,No',
            'nin' => 'nullable|string|max:11',
            'email' => 'nullable|email|max:255',
            'address' => 'required|string|max:500',
            'state' => 'nullable|string|max:255',
            'employment_type' => 'nullable|string|max:255',
            'employer' => 'nullable|string|max:255',
            'ippis' => 'nullable|string|max:50',
            'employment_date' => 'nullable|date',
            'grade_level' => 'nullable|string|max:50',
            'net_pay' => 'nullable|numeric|max:99999999',
            'pay_off' => 'nullable|numeric|max:99999999',
            'withdrawal' => 'required_if:customer_status,Yes|nullable|numeric|min:0',
            'purpose' => 'nullable|string|max:255',
            'tenor' => 'required|integer|max:24',
            'photo' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'id_card' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'payslip' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'bank_statement' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'loan_product' => 'nullable|max:255',
            'loan_type' => 'nullable|string|max:255',
            'feedback' => 'nullable|string|max:500',
            'next_of_kin_name' => 'required|string|max:255',
            'next_of_kin_phone' => 'required|string|max:15',
            'next_of_kin_relationship' => 'required|string|max:50',
            'bank_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:16',
            'account_name' => 'required|string|max:60',
            'genda' => 'nullable|string|max:100',
            'command' => 'nullable|string|max:100',
        ];

        $validatedData = $request->validate($rules);

        if ($request->customer_status === 'Yes') {
            $validatedData['loan_amount'] = $request->loan_amount_topup;
            $validatedData['pay_off'] = is_numeric($request->pay_off) ? $request->pay_off : 0;
            $validatedData['withdrawal'] = is_numeric($request->withdrawal) ? $request->withdrawal : 0;
        } else {
            $validatedData['loan_amount'] = $request->loan_amount_new;
            $validatedData['pay_off'] = 0;
            $validatedData['withdrawal'] = 0;
        }

        // Flag (but don't block) duplicate submissions against the same BVN
        $exist = LoanApplication::where('bvn', trim($request->bvn))->first();
        if ($exist) {
            $validatedData['customer_details'] = "Similar Loan Already Exist with bvn: $exist->bvn and id: $exist->id";
        }

        // Tenant comes from the API key (set by CheckApiSecret), not a logged-in staff user
        $companyId = $request->attributes->get('company_id');
        $branchId = $request->attributes->get('branch_id');

        if (!$companyId) {
            $website = $request->getHost();
            $company = Company::where('website', $website)->first();
            $branch = Branch::where('website', $website)->first();
            $companyId = $company->id ?? null;
            $branchId = $branch->id ?? null;
        }

        $validatedData['company_id'] = $companyId;
        $validatedData['branch_id'] = $branchId;
        $validatedData['onboardingId'] = uniqid('onboarding-');
        $validatedData['password'] = substr(uniqid(), 0, 4);

        // Handle file uploads
        $uploads = app(FileUploadService::class);

        if ($request->hasFile('photo')) {
            $validatedData['photo'] = $uploads->store($request->file('photo'), 'loan_applications/photos');
        }

        if ($request->hasFile('id_card')) {
            $validatedData['id_card'] = $uploads->store($request->file('id_card'), 'loan_applications/id_cards');
        }

        if ($request->hasFile('payslip')) {
            $validatedData['payslip'] = $uploads->store($request->file('payslip'), 'loan_applications/payslips');
        }

        if ($request->hasFile('bank_statement')) {
            $validatedData['bank_statement'] = $uploads->store($request->file('bank_statement'), 'loan_applications/bank_statements');
        }

        if ($request->hasFile('other_files')) {
            $files = $request->file('other_files');
            if (!is_array($files)) {
                $files = [$files];
            }

            $newFilePaths = [];
            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $uploads->store($file, 'loan_applications/other_files');
                    if (!empty($path)) {
                        $newFilePaths[] = $path;
                    }
                }
            }

            if (!empty($newFilePaths)) {
                $validatedData['other_files'] = json_encode($newFilePaths);
            }
        }

        $validatedData['agreement'] = true;

        // Route the application to the Sales Department Manager, same as staff-submitted applications
        $role = Role::where('role_name', 'Sales Department Manager')->first();
        $staff = $role ? Staff::where('role_id', $role->id)->first() : null;

        $validatedData['in_charge'] = $staff->email ?? null;
        $validatedData['in_charge_time'] = Carbon::now();
        $validatedData['feedback'] = "Channel: API<br>Remark: {$request->feedback}<br>Status: Pending<br><br>";

        $application = LoanApplication::create($validatedData);

        if ($staff) {
            $msg = "<p>Dear $staff->first_name,</p>
            <p>I am pleased to inform you that a new loan application has been submitted via the API and is ready for your review. Below are the details of the application:</p>

            <p><b>Applicant Details:</b></p>

            <p>Name:  " . $validatedData['first_name'] . " " . $validatedData['last_name'] . " </p>
            <p> Loan Amount Requested: ₦" . number_format($validatedData['loan_amount'], 2, '.', ',') . "</p>
            <p>Tenor of Loan: " . $validatedData['tenor'] . "</p>
            <p>Submission Date: " . now() . "</p>
            <p>Please proceed with the necessary evaluation and approval process. If you require any additional information or documentation, kindly let me know.</p>

            <p>Thank you for your prompt attention to this matter.</p>

            <p>Best regards,</p>
            ";
            $view = view("emails.generic", ['msg' => $msg]);
            tribearcSendMail(config('app.name') . " - New Loan Application Submitted", $view, $staff->email);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Loan application submitted successfully.',
            'data' => ['id' => $application->id],
        ], 201);
    }


    /**
     * Public, API-key-authenticated loan application update (no Laravel session/JWT auth).
     * The lookup is explicitly scoped to the API key's company because CompanyScope
     * only filters when auth()->check() is true — there's no logged-in user here.
     */
    public function public_update_loan_application(Request $request, $id)
    {
        $request->merge([
            'net_pay' => str_replace(',', '', $request->net_pay),
            'loan_amount_new' => str_replace(',', '', $request->loan_amount_new),
            'loan_amount_topup' => str_replace(',', '', $request->loan_amount_topup),
            'pay_off' => str_replace(',', '', $request->pay_off),
            'withdrawal' => str_replace(',', '', $request->withdrawal),
            'first_name' => $request->first_name ? strtoupper($request->first_name) : null,
            'last_name' => $request->last_name ? strtoupper($request->last_name) : null,
            'middle_name' => $request->middle_name ? strtoupper($request->middle_name) : null,
        ]);

        $rules = [
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'gender' => 'nullable|string|max:255',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:15',
            'other_phone' => 'nullable',
            'bvn' => 'nullable|string|max:11',
            'customer_status' => 'required|in:Yes,No',
            'nin' => 'nullable|string|max:11',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'state' => 'nullable|string|max:255',
            'employment_type' => 'nullable|string|max:255',
            'employer' => 'nullable|string|max:255',
            'ippis' => 'nullable|string|max:50',
            'employment_date' => 'nullable|date',
            'grade_level' => 'nullable|string|max:50',
            'net_pay' => 'nullable|numeric|max:99999999',
            'pay_off' => 'nullable|numeric|max:99999999',
            'withdrawal' => 'required_if:customer_status,Yes|nullable|numeric|min:0',
            'purpose' => 'nullable|string|max:255',
            'tenor' => 'nullable|integer|max:24',
            'photo' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'id_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'payslip' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'bank_statement' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5048',
            'loan_product' => 'nullable|max:255',
            'loan_type' => 'nullable|string|max:255',
            'feedback' => 'nullable|string|max:500',
            'next_of_kin_name' => 'nullable|string|max:255',
            'next_of_kin_phone' => 'nullable|string|max:15',
            'next_of_kin_relationship' => 'nullable|string|max:50',
            'bank_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:16',
            'account_name' => 'nullable|string|max:60',
            'genda' => 'nullable|string|max:100',
            'command' => 'nullable|string|max:100',
        ];

        $validatedData = $request->validate($rules);

        if ($request->customer_status === 'Yes') {
            $validatedData['loan_amount'] = $request->loan_amount_topup;
            $validatedData['pay_off'] = is_numeric($request->pay_off) ? $request->pay_off : 0;
            $validatedData['withdrawal'] = is_numeric($request->withdrawal) ? $request->withdrawal : 0;
        } elseif ($request->filled('loan_amount_new')) {
            $validatedData['loan_amount'] = $request->loan_amount_new;
            $validatedData['pay_off'] = 0;
            $validatedData['withdrawal'] = 0;
        }

        // Tenant comes from the API key (set by CheckApiSecret) — CompanyScope doesn't
        // apply here since there's no authenticated user, so scope the lookup manually.
        $companyId = $request->attributes->get('company_id');

        $application = LoanApplication::when($companyId, function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->find($id);

        if (!$application) {
            return response()->json([
                'status' => 'error',
                'message' => 'Loan application not found.',
            ], 404);
        }

        // Handle file uploads — only touch fields that were actually sent
        $uploads = app(FileUploadService::class);

        if ($request->hasFile('photo')) {
            $validatedData['photo'] = $uploads->store($request->file('photo'), 'loan_applications/photos');
        } else {
            unset($validatedData['photo']);
        }

        if ($request->hasFile('id_card')) {
            $validatedData['id_card'] = $uploads->store($request->file('id_card'), 'loan_applications/id_cards');
        } else {
            unset($validatedData['id_card']);
        }

        if ($request->hasFile('payslip')) {
            $validatedData['payslip'] = $uploads->store($request->file('payslip'), 'loan_applications/payslips');
        } else {
            unset($validatedData['payslip']);
        }

        if ($request->hasFile('bank_statement')) {
            $validatedData['bank_statement'] = $uploads->store($request->file('bank_statement'), 'loan_applications/bank_statements');
        } else {
            unset($validatedData['bank_statement']);
        }

        if ($request->hasFile('other_files')) {
            $files = $request->file('other_files');
            if (!is_array($files)) {
                $files = [$files];
            }

            $newFilePaths = [];
            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $uploads->store($file, 'loan_applications/other_files');
                    if (!empty($path)) {
                        $newFilePaths[] = $path;
                    }
                }
            }

            if (!empty($newFilePaths)) {
                $existingFiles = !empty($application->other_files) ? json_decode($application->other_files, true) : [];
                if (!is_array($existingFiles)) {
                    $existingFiles = [];
                }
                $validatedData['other_files'] = json_encode(array_merge($existingFiles, $newFilePaths));
            }
        } else {
            unset($validatedData['other_files']);
        }

        $status = 'in_progress';
        $newFeedback = "Channel: API<br>Remark: Loan application updated via API. {$request->feedback}<br>Status: {$status}<br><br>";
        $validatedData['feedback'] = ($application->feedback ?? '') . "\n" . $newFeedback;

        $application->update($validatedData);

        return response()->json([
            'status' => 'success',
            'message' => 'Loan application updated successfully.',
            'data' => ['id' => $application->id],
        ]);
    }


    public function merchant_onboard() {}


    public function credit_loan_applications(Request $request)
    {

        if (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Credit Manager' && $request->approval == 'approved') {
            $validatedData = $request->validate([
                'approved_tenor' => 'required|numeric',
                'approved_amount' => 'required|numeric',
                'borrower_id' => 'required|numeric',
                'feedback' => 'required|string',
                'email' => 'required',
                'savings_product_id' => 'required|numeric',
            ]);
        }



        if ($request->approval == 'approved' || $request->approval == 'update_required') {
            $validatedData = $request->validate([
                'borrower_id' => 'required|numeric',
                'feedback' => 'required|string',
                'email' => 'required',
                'first_repayment_date' => 'nullable|date',
            ]);
        } else {
            $validatedData = $request->validate([
                'rejection_reason' => 'nullable',
                'borrower_id' => 'required|numeric',
                'feedback' => 'required|string',
                'email' => 'nullable',
                'first_repayment_date' => 'nullable|date',
            ]);
        }

        // dd($request->all());

        $website = $request->getHost();
        $company = Company::where('website', $website)->first();
        $branch = Branch::where('website', $website)->first();

        $validatedData['company_id'] = $company ? $company->id : null;
        $validatedData['branch_id'] = $branch ? $branch->id : null;
        $validatedData['savings_account_no'] = $request->savings_account_no;

        $app = LoanApplication::find($request->borrower_id);
        if (!$app) {
            return redirect('/loan-applications')->with('error', 'Loan application not found!');
        }


        if ($request->hasFile('payslip')) {
            $app->payslip = app(FileUploadService::class)->store($request->file('payslip'), 'payslips');
        }

        // Prepare feedback message
        $staffName = auth()->user()->first_name . ' ' . auth()->user()->last_name;
        $status = $request->approval;
        $feedbackChanges = '';

        // dd($request->all(), $app, $app->approved_tenor, $request->approved_tenor, $app->approved_amount, $request->approved_amount);

        // Check for changes in approved_tenor
        if (trim($app->approved_tenor) != null && (trim($app->approved_tenor) != trim($request->approved_tenor))) {
            $where = $app->approved_tenor > 0 ? $app->approved_tenor :  $app->tenor;
            $feedbackChanges .= "Tenor was changed from $where to $request->approved_tenor months.<br>";
        }

        // Check for changes in approved_amount
        if (trim($app->approved_amount) != null && (trim($app->approved_amount) != trim($request->approved_amount))) {
            $where = $app->approved_amount > 0 ?  number_format($app->approved_amount) : $app->loan_amount;
            $feedbackChanges .= "Amount was changed from $where to " . number_format($request->approved_amount) . ".<br>";
        }

        // dd($feedbackChanges);

        // Combine feedback messages
        $newFeedback = "<b>Staff: $staffName</b>
                        <br>Remark: $request->feedback
                        <br>Status: $status | " . date('F d, Y h:i:s a', strtotime(now())) . "
                        <br>$feedbackChanges<hr>
                        ";

        $app->feedback = ($app->feedback ?? '') . $newFeedback;

        // dd($request->all(), $newFeedback, $app->feedback);

        // Save updates
        // An empty string (rather than an absent field) on any of these decimal:2-cast
        // columns makes Eloquent's decimal cast throw "Unable to cast value to a decimal"
        // on save (e.g. the Audit/Branch Manager stages don't send approved_amount, but a
        // hidden input still posts "" for it) — normalise blank to null, which the cast
        // handles fine.
        $toNullableDecimal = fn ($value) => $value === '' || $value === null ? null : $value;

        $app->approved_tenor = $request->approved_tenor;
        $app->approved_amount = $toNullableDecimal($request->approved_amount);
        $app->savings_account_no = $request->savings_account_no;
        $app->first_repayment_date = $request->first_repayment_date
            ? Carbon::parse($request->first_repayment_date)->toDateString()
            : null;
        $app->pay_off = $toNullableDecimal($request->pay_off);
        $app->withdrawal = $toNullableDecimal($request->withdrawal);

        //check if its not email
        // No "minute to" recipient was chosen (e.g. a plain rejection) — nothing to notify.

        if ($request->filled('email') && !filter_var($request->email, FILTER_VALIDATE_EMAIL)) {
            // a deparmtnet is in charge
            $msg = "<p>Dear {$request->email},</p>
                <p>A new remark has been added to the loan application:</p>
                <p><strong>Staff:</strong> {$staffName}<br>
                <strong>Remark:</strong> {$request->feedback}<br>
                <p>{$feedbackChanges}</p>
                <strong>Status:</strong> " . ucwords($status) . "</p>
                <p>Best regards,<br>RexBank Team</p>";

            $view = view("emails.generic", ['msg' => $msg]);

            $app->in_charge = $request->email;
            $app->in_charge_time  = Carbon::now(); //assign to department

        } elseif ($request->filled('email')) {
            // a staff is the owner in charge
            $user = User::where('email', $request->email)->first();  //remark sent to this user
            $app->in_charge = $user->email;
            $app->in_charge_time  = Carbon::now();

            $msg = "<p>Dear {$user->first_name},</p>
                <p>A new remark has been added to the loan application:</p>
                <p><strong>Staff:</strong> {$staffName}<br>
                <strong>Remark:</strong> {$request->feedback}<br>
                <p>{$feedbackChanges}</p>
                <strong>Status:</strong> " . ucwords($status) . "</p>
                <p>Best regards,<br>RexBank Team</p>";

            $view = view("emails.generic", ['msg' => $msg]);
        } else {
            // No recipient chosen (e.g. a plain rejection): "in charge" falls back to
            // whoever just acted on it — `approvals.in_charge` is NOT NULL.
            $app->in_charge = auth()->user()->email;
            $app->in_charge_time = Carbon::now();
        }


        //log it on the approval table
        $approval = new Approval();
        $approval->loan_application_id = $app->id; // Set the relevant staff ID
        $approval->user_id = auth()->user()->id; // Assuming the logged-in user
        $approval->staff_name = $staffName; // Set the relevant staff ID
        $approval->remark = $request->feedback; // Custom remark
        $approval->datetime = Carbon::now(); // Current timestamp
        $approval->in_charge =  $app->in_charge; // Example of person in charge
        $approval->tenor =  $app->approved_tenor ?? $app->tenor; // Fall back to requested tenor if approved_tenor not set
        $approval->amount =  $app->approved_amount ?? $app->loan_amount; // Fall back to requested amount if approved_amount not set
        $approval->status = $status; // Default status
        $approval->save();



        $company = Company::find(auth()->user()?->company_id);
        $website = ucwords($company?->company_name ?? '') ?? '';


        //check if $app->status == 'update_required', if yes, save the incoming data and user is sales deparment
        if ($app->status == 'update_required' && $request->approval == 'approved') {
            // Append new feedback to existing feedback before updating
            // $newFeedback = "<b>Staff: $staffName</b> <br>Remark: $request->feedback <br>Status: $status<br>$feedbackChanges<hr>";
            // $request->merge([
            //     'feedback' => ($app->feedback ?? '') . $newFeedback
            // ]);

            // // Now update all fields including the modified feedback
            // $app->update($request->all());
        }


        if ($request->approval == 'update_required') {
            $app->status = 'update_required';
        } elseif ($request->approval == 'rejected') {
            $app->rejection_reason = $request->rejection_reason;
            $app->status = 'rejected';
        } else {
            if ((auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Credit Manager' || auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Credit Department')  && $request->approval == 'approved' && $app->status != 'rejected') {
                $app->status = 'in_progress';
            } elseif ((auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Credit Manager' || auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Credit Department')  && $request->approval == 'approved' && $app->status == 'rejected') {
                $app->status = $request->approval;
            }
        }


        //if the role is Credit Manager and request->approval is approved, then make call and open the account on Mifos
        if (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Credit Manager' && $request->approval == 'approved') {
            //only credit manager can update the approve amount and tenor
            $app->update([
                'approved_tenor' => $request->approved_tenor,
                'approved_amount' => $request->approved_amount,
                'credit_approval' => 'approved',
                'savings_product_id' => $request->savings_product_id,
            ]);


            //check if customer already exist on Mifos
            $payload =  ([
                "email" => "",
                "mobileNo" => $app->phone,
                "bvn" => $app->bvn,
                "externalCustId" => ""
            ]);
            $url = '/webonboarding/fetch-customer-detail';
            // $response = $this->makeCurlRequest($url, $payload);
            $response['responseCode'] = "nothing";  //not going to mifos v1 until v2 is ready

            if ($response['responseCode'] == '000') {
                //customer already exist on Mifos
                // dd($response);
                //update the customer details
                $app->update([
                    'account_number' => $response['accountNo'],
                    'account_name' => $response['customerName'],
                    'customer_details' => json_encode($response),
                ]);
            } else {

                try {

                $data = [
                    'loan' => $app,
                    'approved_tenor' => $request->approved_tenor,
                    'approved_amount' => $request->approved_amount,
                    'borrower_id' => $request->borrower_id,
                    'feedback' => $request->feedback,
                    'email' => $request->email,
                ];


                $payload = [
                    "customerType" => "INDIVIDUAL",
                    "personalDetailDto" => [
                        "firstname" => $data["loan"]->first_name,
                        "lastname" => $data["loan"]->last_name,
                        "middleName" => $data["loan"]->middle_name,
                        "mobileNo" => $data["loan"]->phone,
                        "email" => $data["loan"]->email,
                        "dateOfBirth" => $data["loan"]->dob,
                        "gender" => $data["loan"]->gender,
                        "photoLink" => $data["loan"]->photo,
                        "employmentStatus" => $data["loan"]->employment_type,
                        "occupation" => $data["loan"]->employer,
                        "bvn" => $data["loan"]->bvn,
                    ],
                    "businessDetailDto" => [
                        "businessType" => "",
                        "registrationNo" => "",
                        "businessRegistered" => "",
                        "businessRegistrationLink" => "",
                        "businessEmail" => "",
                        "taxNo" => "",
                        "businessAddress" => "",
                        "businessState" => "",
                        "businessLga" => "",
                        "mobileNo" => "",
                        "businessName" => "",
                        "noOfYearsInBusiness" => "",
                        "startMonth" => "",
                        "startYear" => "",
                        "businessSector" => "",
                        "businessLogo" => "",
                        "directorInfoList" => [
                            [
                                "entityCode" => "string",
                                "customerId" => "string",
                                "firstname" => "string",
                                "lastname" => "string",
                                "middleName" => "string",
                                "email" => "string",
                                "mobileNo" => "string",
                                "sharePercent" => "string",
                                "businessCode" => "string",
                                "bvn" => "string",
                                "address" => "string",
                                "dateOfBirth" => "string",
                                "gender" => "string",
                                "photoLink" => "string"
                            ]
                        ]
                    ],
                    "onboardingId" => uniqid('onboarding-'),
                    "password" => substr(uniqid(), 0, 4),
                    "bvn" => $data["loan"]->bvn,
                    "language" => "EN",
                    "referralCode" => "string",
                    "username" => $data["loan"]->email,
                    "accept_t_and_c" => true,
                    "country_code" => "NG",
                    "meta" => [
                        "entityCode" => "string",
                        "actionCode" => "string",
                        "username" => "string",
                        "os" => "string",
                        "ip" => "string",
                        "platform" => "string",
                        "deviceId" => "string",
                        "terminalId" => "string",
                        "geolocation" => "string",
                        "locationName" => "string"
                    ],
                    "employmentCategory" => 'PUBLIC_SECTOR',
                    "annualIncomeRange" => $data["loan"]->net_pay,
                    "gender" => $data["loan"]->gender,
                    "addressDto" => [
                        "houseNo" => $data["loan"]->address,
                        "street" => $data["loan"]->address,
                        "area" => $data["loan"]->address,
                        "state" => $data["loan"]->state,
                        "country" => $data["loan"]->country,
                        "longitude" => "",
                        "latitude" => "",
                    ]
                ];


                $url = '/webonboarding/register';
                // $response = $this->makeCurlRequest($url, $payload);
                $response = [];

                // if($response['responseCode'] == '000'){
                if (true) {
                    //create the borrower on the database to the borrowers table
                    // `unique_number` is not a consistent key across the app — portal
                    // registration stores the phone there, this flow historically stored
                    // the BVN — so match on whichever already-registered borrower this
                    // phone/BVN/email actually belongs to before falling back to BVN,
                    // instead of risking a duplicate (company_id, phone) insert.
                    $existingBorrower = Borrower::withoutGlobalScopes()
                        ->where('company_id', $app->company_id)
                        ->where(function ($q) use ($app) {
                            $q->where('unique_number', $app->bvn)
                                ->orWhere('phone', $app->phone)
                                ->when($app->bvn, fn ($q2) => $q2->orWhere('bvn', $app->bvn))
                                ->when($app->email, fn ($q2) => $q2->orWhere('email', $app->email));
                        })
                        ->first();

                    $attributes = [
                        'first_name' => $app->first_name,
                        'last_name' => $app->last_name,
                        'middle_name' => $app->middle_name,
                        'dob' => $app->dob,
                        'phone' => $app->phone,  // Remove duplicate
                        'customer_status' => $app->customer_status,
                        'email' => $app->email,
                        'address' => $app->address,
                        'state' => $app->state,
                        'photo' => $app->photo,
                        'loan_officer_id' => $app->account_officer_code,
                        'company_id' => $app->company_id,
                        'branch_id' => $app->branch_id,
                        'unique_number' => $app->bvn,
                    ];

                    // $app->bvn (often a placeholder like "22222222222" in test data) can already
                    // belong to a DIFFERENT borrower in this company — matched here by phone/email,
                    // not bvn — in which case writing it onto $existingBorrower trips the
                    // (company_id, unique_number) unique constraint. Drop it from the update rather
                    // than crash the whole approval; the matched borrower keeps whatever
                    // unique_number it already has.
                    if ($app->bvn && (!$existingBorrower || $existingBorrower->unique_number !== $app->bvn)) {
                        $bvnTakenByAnother = Borrower::withoutGlobalScopes()
                            ->where('company_id', $app->company_id)
                            ->where('unique_number', $app->bvn)
                            ->when($existingBorrower, fn ($q) => $q->where('id', '!=', $existingBorrower->id))
                            ->exists();
                        if ($bvnTakenByAnother) {
                            unset($attributes['unique_number']);
                        }
                    }

                    $borrower = Borrower::updateOrCreate(
                        $existingBorrower ? ['id' => $existingBorrower->id] : ['unique_number' => $app->bvn],
                        $attributes
                    );




                    if ($borrower) {
                        $savings = Savings::where('borrower_id', $borrower->id)->first();
                        if (!$savings) {
                            $createResult = app(SavingsAccountService::class)->createSavingsAccount([
                                'borrower_id' => $borrower->id,
                                'company_id' => $app->company_id,
                                'branch_id' => $app->branch_id,
                                'first_name' => $app->first_name,
                                'last_name' => $app->last_name,
                                'account_name' => $app->first_name . ' ' . $app->last_name,
                                'savings_product_id' => $app->savings_product_id,
                                'account_number' => generateCustomerAccountNumber(),
                                'account_type' => 'individual',
                            ], false);

                            if (empty($createResult['ok'])) {
                                return redirect()->back()->with('error', $createResult['message'] ?? 'Unable to create savings account.');
                            }

                            $savingsId = $createResult['data']['id'] ?? null;
                            $savings = $savingsId ? Savings::find($savingsId) : null;
                            if (!$savings) {
                                return redirect()->back()->with('error', 'Savings account creation failed.');
                            }
                        }

                        $app->update([
                            'account_number' => $savings->account_number,
                            'account_name' => $app->first_name . ' ' . $app->last_name,
                            'customer_details' => json_encode($savings),
                            'audit_approval' => 'approved',
                            'borrower_id' => $borrower->id,
                            'savings_id' => $savings->id,
                        ]);

                        //save the app details piled up so far
                        $app->save();
                    }
                } elseif ($response['responseCode'] == 'E15') {
                    $msg = "Something went wrong - " . $response['responseMessage'];
                    //   return redirect()->back()->with('success', $response['responseMessage']);
                }



                // return redirect()->back()->with('error', $msg);
                } catch (\Throwable $e) {
                    report($e);

                    return redirect()->back()->with('error', 'Could not complete approval: ' . $e->getMessage());
                }
            }
        }

        //if the role is Credit Manager and request->approval is approved, then make call and open the account on Mifos
        if (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Audit Department' && $request->approval == 'approved' && $app->credit_approval == 'approved') {

            // A later stage (e.g. Branch Manager) acting on the same application must not
            // disburse it a second time.
            if (\App\Models\Loan::where('application_id', $app->id)->exists()) {
                return redirect('/borrowers/view_applications')->with('error', 'This application has already been disbursed.');
            }

            if ($request->approved_tenor <= 0 || $request->approved_amount <= 0) {
                return redirect()->back()->with('error', 'Approved amount and tenor must be greater than 0');
            }


            //if the loan amount requested is less than 1m, then Credit manager can approve for disbursement and book on Mifos

            $app->audit_approval = 'approved'; //audit manager has approved
            $app->date_approved = now()->toDateString();



            if ($app->approved_amount < 1000000) {

                $app->status = 'approved';

                $data = [
                    'loan' => $app,
                    'approved_tenor' => $request->approved_tenor,
                    'approved_amount' => $request->approved_amount,
                    'borrower_id' => $request->borrower_id,
                    'feedback' => $request->feedback,
                    'email' => $request->email,
                ];

                $payload = [
                    "productCode" => $app->loan_product, //stores loan productCode
                    "loanTitle" => ucwords($app->first_name . ' ' . $app->last_name) . ' ' . 'Loan',
                    "amountApplied" => $request->approved_amount,
                    "tenor" =>   $request->approved_tenor,
                    "purpose" => $app->purpose,
                    "reason" => "",
                    "accountNo" => $app->account_number,
                    "loanOfficerId" => $app->account_officer_code
                ];

                $url = '/webloan/applyloan';

                // dd($payload);

                // $response = $this->makeCurlRequest($url, $payload);

                // if($response && isset($response['responseCode']) && $response['responseCode'] == '000'){
                if (true) { //no more mifos

                    //create a loan account for the borrower on loans table
                    //find with loan_product or loan_type
                    $loan_product = LoanProduct::where('company_id', '=', $app->company_id)->where(function ($query) use ($app) {
                        $query->where('id', $app->loan_product)->orWhere('loan_product_name', $app->loan_type);
                    })->first();
                    if (!$loan_product) {
                        //use a default loan product
                        $loan_product = LoanProduct::where('company_id', '=', 9)->first();
                        if (!$loan_product) {
                            return redirect()->back()->with('error', 'Loan product not configured!');
                        }
                    }

                    $savings_product = SavingsProduct::find($app->savings_product_id);
                    if (!$savings_product) {
                        return redirect()->back()->with('error', 'Savings product not configured!');
                    }
                    // Disburse to the customer's default account. With no active one, take any existing
                    // account so create_loan() reports it instead of a second account being opened.
                    $savings = app(SavingsAccountResolver::class)->defaultFor((int) $app->borrower_id)
                        ?? Savings::where('borrower_id', $app->borrower_id)->first();
                    if (!$savings) {
                        $savings = Savings::create([
                            'borrower_id' => $app->borrower_id,
                            'savings_product_id' => $app->savings_product_id,
                            'account_number' => generateCustomerAccountNumber(),
                            'available_balance' => 0,
                            'ledger_balance' => 0,
                            'company_id' => $app->company_id,
                            'branch_id' => $app->branch_id,
                            'staff_id' => auth()->user()->id,
                            'savings_description' => $savings_product->savings_description ?? null,
                            'minimum_balance_for_interest' => $savings_product->minimum_balance_for_interest_rate ?? $savings_product->minimum_balance_for_interest ?? null,
                            'interest_rate_per_annum' => $savings_product->interest_rate_per_annum ?? null,
                            'minimum_balance_for_withdrawal' => $savings_product->minimum_balance_for_withdrawal ?? null,
                            'interest_posting_frequency' => $savings_product->interest_posting_frequency ?? null,
                            'status' => 'active',
                        ]);
                        if (!$savings) {
                            return redirect()->back()->with('error', 'Failed to create savings account!');
                        }
                    }

                    // dd($loan_product);

                    $loanTerms = $this->normalizeLoanProductTerms($loan_product, (int) $app->approved_tenor);

                    $request->merge([
                        'borrower_id' =>  $app->borrower_id ?? 0,
                        'loan_product_id' => $app->loan_product ?? $loan_product->id,
                        'loan_application_id' => "$app->id",
                        'loan_disbursed_by_id' => "auth()->user()->id",
                        'loan_principal_amount' => $app->approved_amount,
                        'loan_released_date' => $app->first_repayment_date ?? date('Y-m-d'),
                        'loan_interest_method' => $loanTerms['interest_method'],
                        'loan_interest_type' => $loanTerms['interest_type'],
                        'loan_interest' => $loan_product->default_loan_interest,
                        'loan_interest_period' => $loanTerms['interest_period'],
                        'loan_duration' => $app->approved_tenor,
                        'loan_duration_period' => $loan_product->loan_duration_period,
                        'loan_account_number' =>  generateCustomerAccountNumber(),
                        'application_id' => $app->id,
                        'branch_id' => $app->branch_id,
                        'company_id' => $app->company_id,
                        'status' => 'active',
                        'loan_payment_scheme_id' => $loan_product->repayment_cycle,
                        'loan_num_of_repayments' => $loanTerms['num_of_repayments'],
                        // Disbursed into the customer's savings: the debit leg is the loan
                        // product's control GL (LoanService's default), so no cash/bank GL
                        // is passed — this used to pass the savings id, which posted the
                        // debit to whichever GL shared that id.
                        // An approved, disbursed loan is Open — not the product's
                        // configured status, which can be an id loan_status doesn't have.
                        'loan_status_id' => $this->openLoanStatusId(),
                        'loan_status_name' => 'Open',
                        'loan_title' => $app->first_name . ' ' . $app->last_name,
                        // Name the account so create_loan() doesn't fail when the borrower has several.
                        'account_number' => $savings->account_number,
                    ]);

                    $deferred = $this->disburseViaBaasOrDefer($request, $app, $savings);
                    if ($deferred) {
                        return $deferred;
                    }

                    $done = $this->create_loan($request, $app->borrower_id);
                    // create_loan() returns a redirect on failure: don't save the application as approved.
                    if ($done instanceof \Illuminate\Http\RedirectResponse) {
                        return $done;
                    }

                    //save the app details piled up so far
                    $app->save();

                    return redirect('/borrowers/view_applications')->with('success', 'Loan Approved and Disbursed!');
                } elseif ($response && isset($response['responseCode']) && $response['responseCode'] == 'E15') {

                    // return redirect()->back()->with('error', $response['responseMessage']);

                } else {
                    $msg = $response && isset($response['responseMessage']) ? "Something went wrong - " .  $response['responseMessage'] : 'Something went wrong - Please contact support!';

                    // return redirect()->back()->with('error', $msg);
                }
            }
        } elseif (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Audit Department' && $request->approval == 'approved' && $app->credit_approval != 'approved') {
            return redirect()->back()->with('error', 'Credit officer must approve before Audit manager can approve!');
        }


        //if the role is Branch Manager and request->approval is approved, then make call using curl to mifos
        // dd(auth()->user()->staff->role->role_name);
        if (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Branch Manager' && $request->approval == 'approved' &&  $app->credit_approval == 'approved'  &&  $app->audit_approval == 'approved') {

            // The Audit Department stage already disburses amounts under ₦1,000,000 — don't
            // disburse again just because a Branch Manager also acts on the same application.
            if (\App\Models\Loan::where('application_id', $app->id)->exists()) {
                return redirect('/borrowers/view_applications')->with('error', 'This application has already been disbursed.');
            }

            $app->manager_approval = 'approved';
            $app->status = 'approved';


            $data = [
                'loan' => $app,
                'approved_tenor' => $request->approved_tenor,
                'approved_amount' => $request->approved_amount,
                'borrower_id' => $request->borrower_id,
                'feedback' => $request->feedback,
                'email' => $request->email,
            ];

            $payload = [
                "productCode" => $app->loan_product, //stores loan productCode
                "loanTitle" => ucwords($app->first_name . ' ' . $app->last_name) . ' ' . 'Loan',
                "amountApplied" => $request->approved_amount,
                "tenor" =>   $request->approved_tenor,
                "purpose" => $app->purpose,
                "reason" => "",
                "accountNo" => $app->account_number,
                "loanOfficerId" => $app->account_officer_code
            ];

            $url = '/webloan/applyloan';

            // dd($payload);

            // $response = $this->makeCurlRequest($url, $payload);
            $response['responseCode'] = 'nothing'; //no mifos yet

            // if($response && isset($response['responseCode']) && $response['responseCode'] == '000'){
            if (true) { //no more mifos

                //create a loan account for the borrower on loans table
                $loan_product = LoanProduct::find($app->loan_product);
                if (!$loan_product) {
                    return redirect()->back()->with('error', 'Loan product not configured!');
                }

                //check the GL Mapping for this $loan_product
                $gl_mapping = AccountGlMapping::where('product_type', 'loan')->where('product_id', $loan_product->id)->first();
                if (!$gl_mapping) {
                    return redirect()->back()->with('error', 'GL mapping not configured for this loan product!');
                }


                $savings_product = SavingsProduct::find($app->savings_product_id);
                if (!$savings_product) {
                    return redirect()->back()->with('error', 'Savings product not configured!');
                }

                //check gl mapping for this savings product
                $savings_gl_mapping = AccountGlMapping::where('product_type', 'savings')->where('product_id', $app->savings_product_id)->first();
                if (!$savings_gl_mapping) {
                    return redirect()->back()->with('error', 'GL mapping not configured for this savings product!');
                }

                // Disburse to the customer's default account. With no active one, take any existing
                // account so create_loan() reports it instead of a second account being opened.
                $savings = app(SavingsAccountResolver::class)->defaultFor((int) $app->borrower_id)
                    ?? Savings::where('borrower_id', $app->borrower_id)->first();
                if (!$savings) {
                    $savings = Savings::create([
                        'borrower_id' => $app->borrower_id,
                        'savings_product_id' => $app->savings_product_id,
                        'account_number' => generateCustomerAccountNumber(),
                        'available_balance' => 0,
                        'ledger_balance' => 0,
                        'company_id' => $app->company_id,
                        'branch_id' => $app->branch_id,
                        'staff_id' => auth()->user()->id,
                        'savings_description' => $savings_product->savings_description ?? null,
                        'minimum_balance_for_interest' => $savings_product->minimum_balance_for_interest_rate ?? $savings_product->minimum_balance_for_interest ?? null,
                        'interest_rate_per_annum' => $savings_product->interest_rate_per_annum ?? null,
                        'minimum_balance_for_withdrawal' => $savings_product->minimum_balance_for_withdrawal ?? null,
                        'interest_posting_frequency' => $savings_product->interest_posting_frequency ?? null,
                        'status' => 'active',
                    ]);
                    if (!$savings) {
                        return redirect()->back()->with('error', 'Failed to create savings account!');
                    }
                }

                $loanTerms = $this->normalizeLoanProductTerms($loan_product, (int) $app->approved_tenor);

                $request->merge([
                    'borrower_id' =>  $app->borrower_id ?? 0,
                    'loan_product_id' => $app->loan_product ?? $loan_product->id,
                    'loan_application_id' => "$app->id",
                    'loan_disbursed_by_id' => "auth()->user()->id",
                    'loan_principal_amount' => $app->approved_amount,
                    'loan_released_date' => $app->first_repayment_date ?? date('Y-m-d'),
                    'loan_interest_method' => $loanTerms['interest_method'],
                    'loan_interest_type' => $loanTerms['interest_type'],
                    'loan_interest' => $loan_product->default_loan_interest,
                    'loan_interest_period' => $loanTerms['interest_period'],
                    'loan_duration' => $app->approved_tenor,
                    'loan_duration_period' => $loan_product->loan_duration_period,
                    'loan_account_number' =>  generateCustomerAccountNumber(),
                    'application_id' => $app->id,
                    'branch_id' => $app->branch_id,
                    'company_id' => $app->company_id,
                    'status' => 'active',
                    'loan_payment_scheme_id' => $loan_product->repayment_cycle,
                    'loan_num_of_repayments' => $loanTerms['num_of_repayments'],
                    // See the Credit Manager branch above: control GL debit, Open status.
                    'loan_status_id' => $this->openLoanStatusId(),
                    'loan_status_name' => 'Open',
                    'loan_title' => $app->first_name . ' ' . $app->last_name,
                    // Name the account so create_loan() doesn't fail when the borrower has several.
                    'account_number' => $savings->account_number,
                ]);

                $deferred = $this->disburseViaBaasOrDefer($request, $app, $savings);
                if ($deferred) {
                    return $deferred;
                }

                $done = $this->create_loan($request, $app->borrower_id);
                // create_loan() returns a redirect on failure: don't save the application as approved.
                if ($done instanceof \Illuminate\Http\RedirectResponse) {
                    return $done;
                }

                $app->date_approved = now()->toDateString();
                //save the app details piled up so far
                $app->save();
            } elseif ($response && isset($response['responseCode']) && $response['responseCode'] == 'E15') {

                // return redirect()->back()->with('error', $response['responseMessage']);
            } else {
                $msg = $response && isset($response['responseMessage']) ? "Something went wrong - " . $response['responseMessage'] : 'Something went wrong - Please contact support!';

                // return redirect()->back()->with('error', $msg);
            }
        } elseif (auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Branch Manager' && $request->approval == 'approved' &&  ($app->credit_approval != 'approved' || $app->audit_approval != 'approved')) {
            return redirect()->back()->with('error', 'Credit and Audit Manager must approve before branch manager can approve!');
        }


        // dd($request->all());

        $app->save();


        if ($request->filled('email') && !filter_var($request->email, FILTER_VALIDATE_EMAIL)) {
            $role = Role::where('role_name', $request->email)->first();
            if (!$role) {
                return redirect()->back()->with('error', 'Department not found!');
            }

            $playerIds = User::whereIn('id', Staff::where('role_id', $role->id)->pluck('user_id'))
                ->whereNotNull('onesignal_id')
                ->pluck('onesignal_id')
                ->toArray();

            \App\Services\Notifications\NotificationService::oneSignal(
                $playerIds,
                $request->feedback,
                "https://web.rexmfbank.com/borrowers/loan_application?application_id={$app->id}",
            );
        } else {
            if (isset($user)) {
                if ($user->staff && $user->staff->role_name == 'Sales Department') {
                    tribearcSendMail($website . " - Loan Application Update", $view, $request->email, $website);
                }

                if ($user->onesignal_id != '') {
                    \App\Services\Notifications\NotificationService::oneSignal(
                        [$user->onesignal_id],
                        $request->feedback,
                        "https://web.rexmfbank.com/borrowers/loan_application?application_id={$app->id}",
                    );
                }
            }
        }


        return redirect('/borrowers/view_applications')->with('success', 'Loan application status and feedback updated successfully!');
    }


    /** The loan_status id named Open (LoanService::isLoanOpen() treats 21 / "Open" as disbursed). */
    private function openLoanStatusId(): int
    {
        return (int) (\App\Models\LoanStatus::where('name', 'Open')->value('id') ?: 21);
    }

    /**
     * Whenever a loan is approved (Auditor, Audit Manager or Branch Manager), the money has
     * to actually come from somewhere: debit Rex's own parent/BaaS account first, and only
     * once that is confirmed credit the customer. Called right before create_loan().
     *
     *   - BaaS clearly refuses the debit: no loan, no customer credit, the approver sees
     *     BaaS's own error message.
     *   - BaaS clearly confirms it: credit the customer immediately and let the caller
     *     proceed to create_loan(), exactly as before this feature existed.
     *   - BaaS gives no clear answer: the approval is saved, but the loan isn't booked yet.
     *     A webhook delivery or the scheduled BaaS reconciler (LoanCashMovements::
     *     completeDisbursement()) finishes the job automatically once BaaS's status clears,
     *     with no manual retry needed.
     *
     * Returns null to let the caller continue into create_loan() as normal, or a
     * RedirectResponse to return immediately.
     */
    private function disburseViaBaasOrDefer(Request $request, LoanApplication $app, Savings $savings): ?\Illuminate\Http\RedirectResponse
    {
        $cash = app(LoanCashMovements::class);
        if (! $cash->enabled()) {
            return null;
        }

        $loanAccountNumber = (string) $request->input('loan_account_number');
        $amount = (string) $request->input('loan_principal_amount');

        $outcome = $cash->disburseViaParent($loanAccountNumber, $amount, $app->company_id, $request->all(), auth()->id());

        if ($outcome['status'] === 'failed') {
            return redirect()->back()->with('error', 'Loan was not disbursed: BaaS refused the transfer (' . ($outcome['message'] ?? 'unknown error') . ').');
        }

        if ($outcome['status'] === 'pending') {
            $app->save();

            return redirect('/borrowers/view_applications')->with('success', 'Loan approved. Disbursement is pending confirmation from BaaS and will complete automatically once confirmed.');
        }

        // Parent debit confirmed: credit the customer now, same as the manual Add Loan form does.
        try {
            app(LoanService::class)->fundDisbursement($request->all(), auth()->user(), $savings);
        } catch (BaasRejectedException $e) {
            return redirect()->back()->with('error', 'Loan was not disbursed: BaaS refused to fund the customer (' . $e->getMessage() . ').');
        } catch (BaasException) {
            // No clear answer on the customer-credit leg either: the parent debit is already
            // confirmed, so this will complete the same way as a "pending" parent debit would.
            $app->save();

            return redirect('/borrowers/view_applications')->with('success', 'Loan approved. Disbursement is pending confirmation from BaaS and will complete automatically once confirmed.');
        }

        return null;
    }

    /**
     * LoanProduct stores its terms in a vocabulary ("flat", "months") that the schedule
     * generator (getRepaymentSchedule()) and LoanService::createSingleLoan() don't
     * recognise ("flat_rate", "month"/"Day"/"Week"/"Year") — silently skipping interest
     * and collapsing the schedule to a single lump-sum row instead of one per period.
     * Translate the product's terms into what those expect, and fall back to one
     * repayment per tenor month when the product has no repayment count configured.
     */
    private function normalizeLoanProductTerms($loanProduct, int $tenorMonths): array
    {
        // Several business loan products (working_capital/invoice_discounting/contract_financing,
        // across many companies) were provisioned with interest_method/interest_type/
        // loan_interest_period left unset — create_loan()'s 'required' validation on the merged
        // request then fails with "The loan interest method field is required." the moment Audit
        // or Branch Manager acts on (approves, or minutes) an application using one of them. Fall
        // back to the same flat-rate/percentage/month terms SetupPortal::defaults() provisions
        // new products with, rather than letting a missing config value surface as a validation
        // error on an unrelated screen.
        $interestMethod = match (strtolower((string) $loanProduct->interest_method)) {
            'flat' => 'flat_rate',
            'reducing', 'reducing_balance' => 'reducing_rate_equal_installments',
            '' => 'flat_rate',
            default => $loanProduct->interest_method,
        };

        // getRepaymentSchedule() only reads the rate as a percentage when interest_type is
        // exactly "percentage" — anything else (our products store "simple") is treated as a
        // flat naira amount per period, making ₦100,000 at "5" produce ₦10 total interest
        // instead of ₦10,000.
        $interestType = match (strtolower((string) $loanProduct->interest_type)) {
            'simple', 'percent', 'percentage' => 'percentage',
            '' => 'percentage',
            default => $loanProduct->interest_type,
        };

        $interestPeriod = match (strtolower((string) $loanProduct->loan_interest_period)) {
            'month', 'months' => 'month',
            'day', 'days' => 'day',
            'week', 'weeks' => 'week',
            'year', 'years' => 'year',
            '' => 'month',
            default => $loanProduct->loan_interest_period,
        };

        $numOfRepayments = (int) ($loanProduct->default_number_of_repayments ?: $tenorMonths ?: 1);

        return [
            'interest_method' => $interestMethod,
            'interest_type' => $interestType,
            'interest_period' => $interestPeriod,
            'num_of_repayments' => $numOfRepayments,
        ];
    }

    function create_loan($request, $borrower_id,)
    {


        if ($request && $borrower_id) {
            $validatedData = $request->validate([
                'borrower_id' => 'required|integer',
                'loan_product_id' => 'required|integer',
                'loan_application_id' => 'nullable|string',
                'loan_disbursed_by_id' => 'required|string',
                'loan_principal_amount' => 'required',
                'loan_released_date' => 'required|date',
                'loan_interest_method' => 'required|string',
                'loan_interest_type' => 'required|string',
                'loan_interest' => 'required',
                'loan_interest_period' => 'required|string',
                'loan_duration' => 'required|integer',
                'loan_duration_period' => 'required|string',
                'loan_account_number' => 'required|digits:10|unique:loans,loan_account_number',
            ]);

            $borrower = Borrower::find($request->borrower_id);
            if (!$borrower) {
                return redirect()->back()->with('error', 'Borrower not found.');
            }

            try {
                $savings = app(SavingsAccountResolver::class)->resolve(
                    (int) $borrower->id,
                    $request->input('account_number')
                );
            } catch (NoSavingsAccountException) {
                return redirect()->back()->with('error', 'Borrower does not have a savings account. Please create savings account for this customer.');
            } catch (MultipleSavingsAccountsException) {
                return redirect()->back()->with('error', 'Borrower has multiple savings accounts. Specify account_number to select which to link to this loan.');
            } catch (SavingsAccountNotFoundException) {
                return redirect()->back()->with('error', 'The specified savings account was not found for this borrower.');
            }

            $find = Loan::where('borrower_id', $request->borrower_id)->where('loan_status', 'open')->first();
            if ($find && $request->customer_status == 'No') {
                return redirect()->back()->with('error', 'A running Loan already exist for this customer!!!');
            }

            $request->merge([
                'application_id' => $request->application_id,
                'loan_description' => 'Performing',
            ]);

            // One transaction, so a failed disbursement leaves no half-created loan behind.
            try {
                $loan = DB::transaction(fn () => app(LoanService::class)->createSingleLoan($request->all(), auth()->user(), $savings));
            } catch (\RuntimeException $e) {
                if ($e instanceof \PDOException) {
                    throw $e;
                }
                report($e);
                $product = SavingsProduct::find($savings->savings_product_id)?->product_name ?? 'none';

                return redirect()->back()->with('error', "{$e->getMessage()} Disbursement account {$savings->account_number}, savings product: {$product} (ID {$savings->savings_product_id}).");
            }

            return $loan;
        }
    }

    function sendGetRequest($url, $headers = [])
    {
        $curl = curl_init();


        $base_url = 'https://baascore-dev.globalaccelerex.com/baas/api/v1';
        $url = $base_url . $url;

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => [
                'x-client-id: X0sJL7tQpQ95fHD2yMz4EuNdxYwVbKChlBgWmRvskOAj6ITmUdS38PnczYaiFB1XRqGRN2ZTy',
                'x-client-secret: 5fHD2yMz4EuNdxYwVbKChlBgWmRvskOAj6ITmUdS38PnczYaiFB1XRqGRN2ZTyX0sJL7tQpQ9',
                'x-source-code: APPBAWEB',
                'lang: en',
                'appversion: 1.0',
                'Content-Type: application/json'
            ],
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);

        curl_close($curl);

        if ($error) {
            return "cURL Error: " . $error;
        }

        // Log the details into the log_trails table
        $logTrail = LogTrail::create([
            'user_id' => auth()->user()->id,
            'payload' => '',
            'url' => $url,
            'response' => ($response),
            'type' => 'GET',
            'status' => 1, // You can set status as the HTTP status code or custom status
        ]);

        return $response;
    }



    function makeCurlRequest($url, $data)
    {
        // Prepare the payload


        // dd($payload);

        // Initialize cURL
        $curl = curl_init();


        $base_url = 'https://baascore-dev.globalaccelerex.com/baas/api/v1';
        $url = $base_url . $url;

        // Set cURL options
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($data), // Encode payload as JSON
            CURLOPT_HTTPHEADER => [
                'x-client-id: X0sJL7tQpQ95fHD2yMz4EuNdxYwVbKChlBgWmRvskOAj6ITmUdS38PnczYaiFB1XRqGRN2ZTy',
                'x-client-secret: 5fHD2yMz4EuNdxYwVbKChlBgWmRvskOAj6ITmUdS38PnczYaiFB1XRqGRN2ZTyX0sJL7tQpQ9',
                'x-source-code: APPBAWEB',
                'lang: en',
                'appversion: 1.0',
                'Content-Type: application/json'
            ],
        ]);

        // Execute cURL request
        $response = curl_exec($curl);

        // Check for cURL errors
        if (curl_errno($curl)) {
            $error = curl_error($curl);
            curl_close($curl);
            return ["error" => "cURL Error: " . $error];
        }

        // Close cURL
        curl_close($curl);

        // Decode the JSON response
        $decodedResponse = json_decode($response, true);

        // Log the details into the log_trails table
        $logTrail = LogTrail::create([
            'user_id' => auth()->user()->id,
            'payload' => json_encode($data),
            'url' => $url,
            'response' => ($response),
            'type' => 'POST',
            'status' => 1, // You can set status as the HTTP status code or custom status
        ]);

        // dd($decodedResponse
        // Return the response
        return $decodedResponse;
    }


    public function opening_balances(Request $request)
    {

        if ($request->isMethod('post')) {
            DB::beginTransaction();

            try {
                $coaIds = $request->input('coa_id_balances', []);
                $debits = $request->input('opening_balance_debit', []);
                $credits = $request->input('opening_balance_credit', []);
                $openingDate = $request->input('opening_date');

                $errors = [];
                $totalDebit = 0;
                $totalCredit = 0;

                foreach ($coaIds as $index => $coaId) {
                    $debit = isset($debits[$index]) ? floatval(str_replace(',', '', $debits[$index])) : 0;
                    $credit = isset($credits[$index]) ? floatval(str_replace(',', '', $credits[$index])) : 0;

                    //  Validation: cannot have both or none
                    if (($debit > 0 && $credit > 0) || ($debit == 0 && $credit == 0)) {
                        $coa = ChartOfAccount::find($coaId);
                        $errors[] = "Invalid entry for account '{$coa->name}' — fill either debit or credit, not both or none.";
                        continue;
                    }

                    $totalDebit += $debit;
                    $totalCredit += $credit;
                }

                //  Stop and show errors if any invalid row
                if (!empty($errors)) {
                    DB::rollBack();
                    return view('partials.validation_result', [
                        'title' => 'Opening Balances Validation Result',
                        'errors' => $errors
                    ]);
                }

                //  Validate total debit equals total credit
                if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
                    DB::rollBack();
                    return view('partials.validation_result', [
                        'title' => 'Opening Balances Validation Result',
                        'errors' => [
                            "Total Debit ($totalDebit) must equal Total Credit ($totalCredit)."
                        ]
                    ]);
                }

                //  Save only after passing validations
                foreach ($coaIds as $index => $coaId) {
                    $debit = isset($debits[$index]) ? floatval(str_replace(',', '', $debits[$index])) : 0;
                    $credit = isset($credits[$index]) ? floatval(str_replace(',', '', $credits[$index])) : 0;

                    ChartOfAccount::where('id', $coaId)->update([
                        'debit_balance' => $debit,
                        'credit_balance' => $credit,
                    ]);
                }

                //  Update branch opening date
                $branch = activeBranch();
                $formattedDate = Carbon::createFromFormat('d/m/Y', $openingDate)->format('Y-m-d');
                $branch->branch_open_date = $formattedDate;
                $branch->save();

                DB::commit();

                return view('partials.validation_result', [
                    'title' => 'Opening Balances Validation Result',
                    'success' => ["Opening balances saved successfully!"],
                    'totals' => [
                        'total_debit' => $totalDebit,
                        'total_credit' => $totalCredit
                    ]
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                return view('partials.validation_result', [
                    'title' => 'Opening Balances Validation Result',
                    'errors' => ['Something went wrong: ' . $e->getMessage()]
                ]);
            }
        }

        //  GET request
        $branch = activeBranch();
        $chartOfAccounts = ChartOfAccount::orderBy('code')->get();

        $totalDebit = $chartOfAccounts->sum('debit_balance');
        $totalCredit = $chartOfAccounts->sum('credit_balance');
        $isBalanced = bccomp($totalDebit, $totalCredit, 2) === 0;

        return view('accounting.opening_balances', compact(
            'chartOfAccounts',
            'branch',
            'totalDebit',
            'totalCredit',
            'isBalanced'
        ));
    }
}

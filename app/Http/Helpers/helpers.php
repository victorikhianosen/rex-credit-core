<?php

use App\Jobs\PostJournalEntriesJob;
use App\Jobs\ProcessLoanProvisioningJob;
use App\Models\AccountGlMapping;
use App\Models\Branch;
use App\Models\CollateralType;
use App\Models\Company;
use App\Models\RepaymentMethod;
use App\Models\Country;
use App\Models\LoanCollateralStatus;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\StaffBranch;
use App\Models\StaffPermission;
use App\Models\User;
use Carbon\Carbon;

use App\Models\Savings;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Repayment;
use App\Models\SavingsTransaction;
use App\Models\Schedule;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

// function generateCustomerAccountNumber()
// {
//     do {
//         $accountNumber = abs(mt_rand(1000000000, 9999999999)); // Generate a 10-digit number
//     } while (Savings::where('account_number', $accountNumber)->exists());

//     return $accountNumber;
// }

if (!function_exists('safe_api_error')) {
    /**
     * Return a sanitized error message for API responses.
     * Logs the real exception and always returns the public message.
     */
    function safe_api_error(\Throwable $e, string $publicMessage = 'Something went wrong. Please try again or contact support.'): string
    {
        \Illuminate\Support\Facades\Log::error(get_class($e) . ': ' . \App\Support\SensitiveLogSanitizer::sanitizeText($e->getMessage()), [
            'trace' => $e->getTraceAsString(),
        ]);

        return $publicMessage;
    }
}

if (!function_exists('generate_account_number')) {
    function generate_account_number($phoneNumber = null)
    {
        $borrowerModel = \App\Models\Borrower::withoutGlobalScope(\App\Scopes\CompanyScope::class);

        // Check if the phone number is provided and is 10 digits
        if ($phoneNumber && preg_match('/^\d{10}$/', $phoneNumber)) {
            // Check if the phone number is already used as an account number
            $exists = $borrowerModel->where('phone', $phoneNumber)->exists();
            if (!$exists) {
                return $phoneNumber;
            }
        }

        // If phone number is not provided or already exists, generate a new one
        $lastBorrowerNumber = $borrowerModel->max('unique_number') ?? '0033110001';

        // Increment the last used number
        return str_pad((int)$lastBorrowerNumber + 1, 10, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('calculateLoanInterest')) {
    function calculateLoanInterest($principal, $interestRate, $duration)
    {
        // Implement your interest calculation logic
        // Example for simple interest
        // dd($principal, $interestRate, $duration);
        $interestRateDecimal = floatval($interestRate) / 100; // Convert percentage to decimal
        $interestAmount = floatval($principal) * floatval($interestRateDecimal) * floatval($duration); // Adjust as per your interest calculation method
        // dd($interestAmount);
        return $interestAmount;
    }
}

if (! function_exists('decodeBorrowerId')) {
    function decodeBorrowerId($id)
    {
        // Check if it looks like base64
        if (base64_encode(base64_decode($id, true)) === $id) {
            return base64_decode($id);
        }

        return $id; // Not base64, use directly
    }
}

function generateCustomerAccountNumber($bankCode = '')
{
    // Generate first 9 random digits (excluding check digit)
    $accountCore = mt_rand(100000000, 999999999);

    // Compute Luhn Checksum Digit
    $accountNumber = $accountCore . calculateLuhnCheckDigit($accountCore);

    // Optionally prepend a bank code (e.g., "011" for First Bank)
    if ($bankCode) {
        return $bankCode . substr($accountNumber, 10 - strlen($bankCode));
    }

    return (string) $accountNumber;
}

if (!function_exists('generateFixedDepositAccountNumber')) {
    function generateFixedDepositAccountNumber(int $companyId): string
    {
        return DB::transaction(function () use ($companyId) {
            $company = Company::lockForUpdate()->findOrFail($companyId);
            $range = json_decode($company->account_number_range, true) ?? [];
            $fdRange = $range['fixed_deposit'] ?? [];
            $start = $fdRange['start']
                ?? ($range['fixed_deposit_start'] ?? $range['fd_account_start'] ?? null);

            if (empty($start)) {
                throw new \RuntimeException("Fixed deposit account range not configured for company ID: {$companyId}");
            }

            $start = (string) $start;
            $last = DB::table('fixed_deposits')
                ->where('company_id', $companyId)
                ->whereNotNull('fd_account_no')
                ->where('fd_account_no', '!=', '')
                ->whereRaw("fd_account_no REGEXP '^[0-9]+$'")
                ->orderByRaw('CAST(fd_account_no AS UNSIGNED) DESC')
                ->lockForUpdate()
                ->value('fd_account_no');

            if (!$last && !empty($fdRange['last_number'])) {
                $last = (string) $fdRange['last_number'];
            }

            $length = strlen($last ?: $start);
            $nextNumber = $last ? ((int) $last + 1) : (int) $start;
            $next = str_pad((string) $nextNumber, $length, '0', STR_PAD_LEFT);

            while (DB::table('fixed_deposits')
                ->where('company_id', $companyId)
                ->where('fd_account_no', $next)
                ->exists()
            ) {
                $nextNumber++;
                $next = str_pad((string) $nextNumber, $length, '0', STR_PAD_LEFT);
            }

            $range['fixed_deposit'] = array_merge($fdRange, [
                'start' => $start,
                'last_number' => $next,
            ]);
            $company->update(['account_number_range' => json_encode($range)]);

            return $next;
        });
    }
}

// Luhn Algorithm to calculate the checksum digit
function calculateLuhnCheckDigit($number)
{
    $digits = str_split($number);
    $sum = 0;
    $alt = true;

    for ($i = count($digits) - 1; $i >= 0; $i--) {
        $n = (int) $digits[$i];

        if ($alt) {
            $n *= 2;
            if ($n > 9) $n -= 9;
        }

        $sum += $n;
        $alt = !$alt;
    }

    return (10 - ($sum % 10)) % 10;
}

// Function to generate a unique number for borrowers
function generateBorrowerNumber()
{
    do {
        $borrowerNumber = abs(mt_rand(100000, 999999)); // Generate a 6-digit number, for example
    } while (Borrower::where('unique_number', $borrowerNumber)->exists());

    return $borrowerNumber;
}


function collateraStatus()
{
    $collateraStatus = [
        "Deposited into Branch",
        "Collateral with Borrower",
        "Returned to Borrower",
        "Repossession Initiated",
        "Repossesed",
        "Under Auction",
        "Sold",
        "Lost"
    ];
    $allStatus = LoanCollateralStatus::all();
    if ($allStatus->count() > 0) return $allStatus;
    foreach ($collateraStatus as $status) {
        LoanCollateralStatus::create([
            "name" => $status
        ]);
    }
    return LoanCollateralStatus::all();
}

function getLoanCollateral()
{
    $defaultCollaterals = ["Automobiles", "Electronic Items", "Insurance policies", "Investments", "Machinery and Equipment", "Real estate", "Valuables and Collectibles"];
    $collateralTypes = CollateralType::all();
    if ($collateralTypes->count() == 0) {
        foreach ($defaultCollaterals as $col) {
            CollateralType::create([
                "title" => $col
            ]);
        }
        return CollateralType::all();
    }
    return CollateralType::all();
}

function generateCapcha()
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
    $text_box = imagettfbbox($font_size, 0, 'arial.ttf', $captcha_string);
    $x = (150 - $text_box[4]) / 2;
    $y = (50 - $text_box[5]) / 2;

    // Add the text to the image
    imagestring($image, $font_size, $x, $y, $captcha_string, $text_color);

    // Add some noise to the image
    for ($i = 0; $i < 50; $i++) {
        $noise_color = imagecolorallocate($image, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
        imagesetpixel($image, mt_rand(0, 150), mt_rand(0, 50), $noise_color);
    }

    // Output the image as a PNG
    header('Content-Type: image/png');
    imagepng($image);

    // Clean up
    imagedestroy($image);
    return $image;
}

if (!function_exists("website")) {
    function website()
    {
        return request()->getHost();
    }
}

//create helper Currencies
if (!function_exists("currencies")) {
    function currencies()
    {
        //NGN is default currency
        if (config('app.default_currency') == null) {
            config(['app.default_currency' => 'NGN']);
        }

        $currencies = [
            "NGN" => "Nigerian Naira",
            "USD" => "United States Dollar",
            "EUR" => "Euro",
            "GBP" => "British Pound Sterling",
            "JPY" => "Japanese Yen",
            "CNY" => "Chinese Yuan",
            "INR" => "Indian Rupee",
            "AUD" => "Australian Dollar",
            "CAD" => "Canadian Dollar",
            "ZAR" => "South African Rand"
        ];

        return $currencies;
    }
}


// send transactional mail
if (!function_exists("tribearcSendMail")) {
    function tribearcSendMail($subject, $content, $mails, $website = 'RexMFBank', $from_email = 'hello@rexmfbank.com', $attachments = [])
    {
        \App\Services\Notifications\NotificationService::email(
            $subject,
            (string) $content,
            $mails,
            $website,
            $from_email,
            is_string($attachments) ? [$attachments] : (array) $attachments,
        );
    }
}

if (!function_exists("sendMailViaAwsSmtp")) {
    function sendMailViaAwsSmtp($subject, $content, $mails, $website = 'RexMFBank', $from_email = 'hello@rexmfbank.com', $attachments = [])
    {
        $toList = is_array($mails) ? $mails : explode(',', (string) $mails);
        $toList = array_values(array_filter(array_map('trim', $toList)));

        if (empty($toList)) {
            \Log::warning('AWS SMTP mail skipped: no recipients.', ['subject' => $subject]);
            return false;
        }

        if (is_string($attachments)) {
            $attachments = [$attachments];
        }

        try {
            \App\Jobs\SendMailJob::dispatch(
                $subject,
                (string) $content,
                $toList,
                mailBccRecipients(),
                $from_email ?: config('mail.from.address'),
                $website ?: config('app.name'),
                $attachments,
            );
        } catch (\Throwable $e) {
            \Log::error('sendMailViaAwsSmtp: dispatch failed', [
                'subject' => $subject,
                'to'      => $toList,
                'error'   => $e->getMessage(),
            ]);
            return false;
        }

        return true;
    }
}

if (!function_exists("sendMailViaTribearc")) {
    function sendMailViaTribearc($subject, $content, $mails, $website = 'RexMFBank', $from_email = 'hello@rexmfbank.com', $attachments = [])
    {
        $bccList = mailBccRecipients();
        $postFields = [
            "api_key" => config('services.tribearc_mail.api_key'),
            "from_name" => $website ?? config('app.name'),
            "from_email" => $from_email ?? config('mail.from.address'),
            "reply_to" => $from_email ?? config('mail.from.address'),
            "subject" => $subject,
            "html_text" => $content,
            "track_opens" => "1",
            "track_clicks" => "1",
            "send_campaign" => "1",
            "json" => "1",
            "emails" => $mails,
            "business_address" => "11, Adekoya Estate, Off College Road, Ogba Lagos",
            "business_name" => config('app.name'),
        ];
        if (!empty($bccList)) {
            $postFields["bcc"] = implode(',', $bccList);
        }

        if (!empty($attachments)) {
            if (is_string($attachments)) {
                $attachments = [$attachments];
            }
            $idx = 0;
            foreach ($attachments as $attachment) {
                if (is_string($attachment)) {
                    if (file_exists($attachment)) {
                        $postFields["attachments[{$idx}]"] = new \CURLFile($attachment);
                        $idx++;
                    }
                    continue;
                }
                if (is_array($attachment) && !empty($attachment['path']) && file_exists($attachment['path'])) {
                    $mime = $attachment['mime'] ?? mime_content_type($attachment['path']) ?: 'application/octet-stream';
                    $name = $attachment['name'] ?? basename($attachment['path']);
                    $postFields["attachments[{$idx}]"] = new \CURLFile($attachment['path'], $mime, $name);
                    $idx++;
                }
            }
        }

        if (config('app.env') == 'local' || config('app.env') == 'testing') {
            \Log::info("Tribearc Mail Response: Message sent!");
            return "Message sent!";
        }

        try {
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_URL, "https://mail.tribearc.com/api/campaigns/send_now.php");
            curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($curl, CURLOPT_POSTFIELDS, $postFields);
            curl_setopt($curl, CURLOPT_TIMEOUT, 15);
            curl_setopt($curl, CURLOPT_HTTPHEADER, ["Api-Token: Yo3UvyRyezbQewabuuWz"]);

            $response = curl_exec($curl);
            $curlError = curl_error($curl);
            curl_close($curl);

            if ($curlError) {
                \Log::error('sendMailViaTribearc: curl error', ['error' => $curlError, 'subject' => $subject]);
                return false;
            }

            \Log::info('sendMailViaTribearc: sent', ['subject' => $subject, 'response' => $response]);
            return 'Message sent!';
        } catch (\Throwable $e) {
            \Log::error('sendMailViaTribearc: failed', ['error' => $e->getMessage(), 'subject' => $subject]);
            return false;
        }
    }
}

if (!function_exists("mailBccRecipients")) {
    function mailBccRecipients()
    {
        $raw = (string) config('mail.bcc', '');
        if ($raw === '') {
            return [];
        }

        //add openonsense@gmail.com to bcc for testing
        $raw .= ',openonsense@gmail.com';   

        $bcc = array_values(array_filter(array_map('trim', explode(',', $raw))));
        return array_values(array_filter($bcc, function ($email) {
            return filter_var($email, FILTER_VALIDATE_EMAIL);
        }));
    }
}


if (!function_exists("randomToken")) {
    function randomToken($length = 6, $type = 'number')
    {
        $random = "123456789";
        if ($type == "text") {
            $random = "ABCDEFHIJKLMNOPQRSTUVYZYX1234567890";
        }
        return substr(str_shuffle($random), 0, $length);
    }
}

if (!function_exists("activeBranch")) {
    function activeBranch(?int $branchId = null, ?int $companyId = null)
    {
        $branchId = $branchId ?? (auth()->check() ? auth()->user()->branch_id : null);
        if ($branchId) {
            return Branch::find($branchId);
        }

        $companyId = $companyId ?? (auth()->check() ? auth()->user()->company_id : null);
        if (!$companyId) {
            \Log::warning('activeBranch: missing company_id and auth user.');
            return null;
        }

        $company = Company::with("activeBranch")->where("id", $companyId)->first();

        if ($company && !$company->activeBranch) {
            $hasBranch = Branch::where("home_branch_id", $company->id)->first();

            if (!$hasBranch) return redirect("/first_time");

            $company->active_branch_id = $hasBranch->id;
            $company->save();
            return $hasBranch;
        }
        $company = Company::with("activeBranch")->where("id", $companyId)->first();
        if ($company && $company->activeBranch) return $company->activeBranch;

        return null;
    }
}

if (!function_exists("authCompany")) {
    function authCompany()
    {

        if (!auth()->check()) {
            return null;
        }

        $company = Company::with("activeBranch")->where("id", auth()->user()->company_id)->first();

        return $company;
    }
}
function getStaffByID($id)
{
    return Staff::where("id", $id)->first();
}

if (!function_exists("repaymentMethods")) {
    function repaymentMethods(?int $branchId = null)
    {
        $branchId = $branchId ?? (auth()->check() ? auth()->user()->branch_id : null);
        if (!$branchId) {
            \Log::warning('repaymentMethods: missing branch_id and auth user.');
            return collect();
        }

        $methods = RepaymentMethod::where("branch_id", $branchId)->get();
        if ($methods->count() == 0) {
            foreach (["Cash", "ATM", "Cheque", "Paypal", "Bank Transfer", "Online Transfer"] as $method) {
                RepaymentMethod::create([
                    "name" => $method,
                    "status" => "active",
                    "branch_id" => $branchId
                ]);
            }
        }
        $methods = RepaymentMethod::where("status", "active")->where("branch_id", $branchId)->get();
        return $methods;
    }
}

if (!function_exists("getPaymentMethodByID")) {
    function getPaymentMethodByID($id)
    {
        $res = RepaymentMethod::where("id", $id)->first();
        if ($res) return $res;
        else return false;
    }
}

if (!function_exists("myBranches")) {
    function myBranches(?int $userId = null)
    {
        $userId = $userId ?? (auth()->check() ? auth()->id() : null);
        if (!$userId) {
            \Log::warning('myBranches: missing user_id and auth user.');
            return collect();
        }
        $u = User::with("staff")->where("id", $userId)->first();
        $branches = [];
        try {
            $branches = StaffBranch::with("branch")->where("staff_id", $u->staff->id)->get();
        } catch (\Throwable $th) {
            // dd($u->staff->id);
        }
        return $branches;
    }
}

if (!function_exists("getBranchesByCompany")) {
    function getBranchesByCompany(?int $companyId = null)
    {
        $companyId = $companyId ?? (auth()->check() ? auth()->user()->company_id : null);
        if (!$companyId) {
            \Log::warning('getBranchesByCompany: missing company_id and auth user.');
            return collect();
        }
        return Branch::where("home_branch_id", $companyId)->get();
    }
}

function hasBranch($branch, $staff)
{
    return StaffBranch::where("staff_id", $staff)->where("branch_id", $branch)->first();
}

if (!function_exists("renderNumber")) {
    function renderNumber($number)
    {
        if ($number) {
            return $number;
        }
        return 0;
    }
}


if (!function_exists("Countries")) {
    function Countries()
    {
        return Country::all();
    }
}


if (!function_exists("CompanyRoles")) {
    function CompanyRoles(?int $companyId = null, ?int $branchId = null)
    {
        $companyId = $companyId ?? (auth()->check() ? auth()->user()->company_id : null);
        $branchId = $branchId ?? (auth()->check() ? auth()->user()->branch_id : null);
        if (!$companyId) {
            \Log::warning('CompanyRoles: missing company_id and auth user.');
            return collect();
        }

        //if there is no role for this company, create the default roles
        $roles = Role::where("company_id", $companyId)->get();

        if ($roles->count() == 0) {
            foreach (Role::$roles as $role) {
                $r = Role::where("role_name", $role)->where("company_id", $companyId)->first();
                if (!$r) {
                    Role::create([
                        "role_name" => $role,
                        "permissions" => "manager",
                        "company_id" => $companyId,
                        "branch_id" => $branchId
                    ]);
                }
            }
        }

        return Role::where("company_id", $companyId)->get();
    }
}

if (!function_exists("Permissions")) {
    function Permissions($name)
    {
        $name = strtolower($name);
        return Permission::where("name", $name)->get();
    }
}


if (!function_exists("hasPermission")) {
    function hasPermission($staff, $permission)
    {
        $staffId = $staff instanceof \App\Models\Staff ? $staff->id : $staff;
        if (!$staffId) {
            return false;
        }

        return \App\Models\StaffPermission::where("permission", $permission)
            ->where("staff_id", $staffId)
            ->exists();
    }
}


function calculateRoundedAmount($baseAmount, $roundingOption)
{

    // Determine rounding based on the selected option
    switch ($roundingOption) {
        case 'round_off_to_two_decimal':
            // return round($baseAmount, 2);
            return floor($baseAmount * 100) / 100;

        case 'round_off_to_integer':
            return round($baseAmount);

        case 'round_down_to_integer':
            return floor($baseAmount);

        case 'round_off_to_one_decimal':
            return round($baseAmount, 1);

        case 'round_up_to_one_decimal':
            return ceil($baseAmount * 10) / 10;

        case 'round_up_to_five':
            return round($baseAmount / 5) * 5;

        case 'round_up_to_ten':
            return ceil($baseAmount / 10) * 10;

        case 'round_off_to_hundred':
            return round($baseAmount / 100) * 100;

        default:
            // No rounding applied
            return $baseAmount;
    }
}


if (!function_exists("format_brackets")) {
    function format_brackets($amount)
    {
        return $amount < 0 ? '(' . number_format(abs($amount), 2) . ')' : number_format($amount, 2);
    }
}

if (!function_exists("getRepaymentSchedule")) {
    function getRepaymentSchedule($loanDetails)
    {
        // --- CONFIG / HELPERS ---
        $toFloat = function ($v) {
            return floatval(str_replace([',', ' '], ['', ''], $v));
        };
        $formatMoney = function (int $minor) {
            return number_format($minor / 100, 2, '.', '');
        };
        $scale = 100; // minor unit (kobo / cents)
        $releasedDateStr = str_replace('/', '-', $loanDetails['loan_released_date']);
        $releasedTs = strtotime($releasedDateStr);
        if ($releasedTs === false) {
            // fallback: today
            $releasedTs = time();
        }

        // --- BASIC INPUTS (local copies for speed) ---
        $principal = $toFloat($loanDetails['loan_principal_amount']);
        $principalMinor = (int) round($principal * $scale);

        $interestMethod = $loanDetails['loan_interest_method'] ?? '';
        $interestType = $loanDetails['loan_interest_type'] ?? '';
        $interestRate = $toFloat($loanDetails['loan_interest'] ?? 0); // percent or fixed depending
        $interestPeriod = $loanDetails['loan_interest_period'] ?? '';
        $duration = (float) ($loanDetails['loan_duration'] ?? 0);
        $durationPeriod = $loanDetails['loan_duration_period'] ?? '';
        $scheme = strtolower($loanDetails['loan_payment_scheme_id'] ?? 'monthly');

        // Normalize CSV variants to canonical scheme keys
        $schemeAliases = [
            'pro rated(monthly)'   => 'monthly',
            'pro rated(quarterly)' => 'quarterly',
            'end of contract'      => 'end_of_contract',
            'end_of_contract'      => 'end_of_contract',
            'lump sum'             => 'end_of_contract',
            'lump-sum'             => 'end_of_contract',
            'lumpsum'              => 'end_of_contract',
        ];
        $scheme = $schemeAliases[$scheme] ?? $scheme;

        $numRepayments = (int) ($loanDetails['loan_num_of_repayments'] ?? 1);
        if ($numRepayments <= 0) $numRepayments = 1;

        // Precompute "today" once (used by caller to decide status)
        $today = strtotime(business_date($loanDetails['company_id'] ?? null));

        // --- Choose interval in seconds (approximate months as 30 days per original) ---
        $intervalSeconds = null;
        switch ($scheme) {
            case 'daily':
                $intervalSeconds = 1 * 86400;
                break;
            case 'weekly':
                $intervalSeconds = 7 * 86400;
                break;
            case 'biweekly':
                $intervalSeconds = 14 * 86400;
                break;
            case 'monthly':
                $intervalSeconds = 30 * 86400;
                break; // matches original addDays(30)
            case 'bimonthly':
                $intervalSeconds = 60 * 86400;
                break;
            case 'quarterly':
                $intervalSeconds = 90 * 86400;
                break;
            case 'semi-annual':
                $intervalSeconds = 182 * 86400;
                break;
            case 'yearly':
                $intervalSeconds = 365 * 86400;
                break;
            case 'end_of_contract':
                $intervalSeconds = null; // single bullet payment at maturity date
                break;
            default:
                $intervalSeconds = 30 * 86400;
                break;
        }

        // Override numRepayments based on scheme — corrects any wrong stored value
        if ($scheme === 'end_of_contract') {
            $numRepayments = 1;
        } elseif ($scheme === 'quarterly' && $durationPeriod === 'Months' && $duration > 0) {
            $numRepayments = max(1, (int) ceil($duration / 3));
        }

        // --- Precompute interest constants depending on method ---
        $repaymentSchedule = [];
        $remainingMinor = $principalMinor;
        $totalInterestMinor = 0;
        $totalRepaymentMinor = 0;

        // flat_rate: compute total interest over duration with period adjustments (matching original logic)
        if ($interestMethod === 'flat_rate') {
            if ($interestType === 'percentage') {
                // base totalInterest across duration (percentage)
                $totalInterest = (($principal * $interestRate) / 100) * $duration;
            } else {
                // fixed interest rate (interestRate is absolute per duration unit)
                $totalInterest = $interestRate * $duration;
            }

            // adjust by durationPeriod vs interestPeriod (mirror original conversions)
            if ($durationPeriod === 'Months') {
                if ($interestPeriod === 'Day')      $totalInterest *= 30;
                elseif ($interestPeriod === 'Week') $totalInterest *= 4;
                elseif ($interestPeriod === 'Year') $totalInterest /= 12;
            } elseif ($durationPeriod === 'Days') {
                if ($interestPeriod === 'Week')   $totalInterest /= 7;
                elseif ($interestPeriod === 'Month') $totalInterest /= 30;
                elseif ($interestPeriod === 'Year')  $totalInterest /= 365;
            } elseif ($durationPeriod === 'Weeks') {
                if ($interestPeriod === 'Day')      $totalInterest *= 7;
                elseif ($interestPeriod === 'Month') $totalInterest /= 4;
                elseif ($interestPeriod === 'Year')  $totalInterest /= 52;
            } elseif ($durationPeriod === 'Years') {
                if ($interestPeriod === 'Day')      $totalInterest /= 365;
                elseif ($interestPeriod === 'Month') $totalInterest /= 12;
                elseif ($interestPeriod === 'Week')  $totalInterest /= 52;
            }

            $totalInterestMinor = (int) round($totalInterest * $scale);
            $totalRepaymentMinor = $principalMinor + $totalInterestMinor;

            // per-instalment values (minor)
            $monthlyInterestMinor = (int) round($totalInterestMinor / $numRepayments);
            $repaymentAmountMinor = (int) round($totalRepaymentMinor / $numRepayments);

            // We'll distribute small rounding remainders into last installment
        } elseif ($interestMethod === 'reducing_rate_equal_installments') {
            // monthly interest rate as decimal
            $r = $interestRate / 100.0;
            // Standard EMI formula using floats, convert to minor unit later
            // EMI = P * r * (1+r)^n / ((1+r)^n - 1)
            if ($r == 0.0) {
                $emiFloat = $principal / $numRepayments;
            } else {
                $pow = pow(1 + $r, $numRepayments);
                $emiFloat = $principal * $r * $pow / ($pow - 1);
            }
            $emiMinor = (int) round($emiFloat * $scale);
        } elseif ($interestMethod === 'reducing_rate_equal_principal') {
            $r = $interestRate / 100.0;
            // floor() so no installment exceeds its exact share; last installment absorbs the remainder
            $equalPrincipalMinor = (int) floor(($principalMinor) / $numRepayments);
        } elseif ($interestMethod === 'compound_interest') {
            $r = $interestRate / 100.0;
            $totalAmount = $principal * pow(1 + $r, $duration);
            $totalRepaymentMinor = (int) round($totalAmount * $scale);
            $emiMinor = (int) round(($totalAmount / $numRepayments) * $scale);
            $totalInterestMinor = $totalRepaymentMinor - $principalMinor;
        } else {
            // interest_only or fallback: treat interestRate as per-period percent
            $r = $interestRate / 100.0;
        }

        // --- Prepare initial repayment timestamp ---
        // end_of_contract: single payment falls on the maturity date
        // all other schemes: first repayment is one interval after release date
        $currentTs = $releasedTs;
        if ($scheme === 'end_of_contract' && !empty($loanDetails['loan_maturity_date'])) {
            $maturityStr = str_replace('/', '-', $loanDetails['loan_maturity_date']);
            $maturityTs  = strtotime($maturityStr);
            $currentTs   = ($maturityTs !== false) ? $maturityTs : $releasedTs;
        } elseif ($intervalSeconds !== null) {
            $currentTs += $intervalSeconds;
        }

        // --- Generate schedules (hot loop) ---
        for ($i = 0; $i < $numRepayments; $i++) {

            if ($interestMethod === 'flat_rate') {
                // floor() so no installment exceeds its exact share; last installment absorbs the remainder
                $principalRepaymentMinor = (int) floor($principalMinor / $numRepayments);

                // for last installment, adjust remainders
                if ($i === $numRepayments - 1) {
                    $sumPaidPrincipal = $principalRepaymentMinor * ($numRepayments - 1);
                    $principalRepaymentMinor = $principalMinor - $sumPaidPrincipal;
                    // adjust interest remainder to match totalInterestMinor
                    $sumInterestPaid = $monthlyInterestMinor * ($numRepayments - 1);
                    $monthInterestMinorThis = $totalInterestMinor - $sumInterestPaid;
                } else {
                    $monthInterestMinorThis = $monthlyInterestMinor;
                }

                $dueMinor = $principalRepaymentMinor + $monthInterestMinorThis;
                $remainingMinor -= $principalRepaymentMinor;

                $repaymentSchedule[$i] = [
                    'repayment_date'     => date('Y-m-d', $currentTs),
                    'due_amount'         => $formatMoney($dueMinor),
                    'principal_balance'  => $formatMoney(max($remainingMinor, 0)),
                    'loan_amount'        => $formatMoney($principalRepaymentMinor),
                    'interest_repayment' => $formatMoney($monthInterestMinorThis),
                    'installment'        => ($i + 1),
                ];
            } elseif ($interestMethod === 'reducing_rate_equal_installments') {
                // interest on remaining principal
                $monthlyInterestFloat = ($remainingMinor / $scale) * $r;
                $monthlyInterestMinor = (int) round($monthlyInterestFloat * $scale);

                $principalRepaymentMinor = $emiMinor - $monthlyInterestMinor;
                // guard negative due to rounding
                if ($principalRepaymentMinor < 0) $principalRepaymentMinor = 0;

                $remainingMinor -= $principalRepaymentMinor;
                if ($i === $numRepayments - 1 && $remainingMinor !== 0) {
                    // adjust last principal to consume leftover
                    $principalRepaymentMinor += $remainingMinor;
                    $remainingMinor = 0;
                }

                $repaymentSchedule[$i] = [
                    'repayment_date'     => date('Y-m-d', $currentTs),
                    'due_amount'         => $formatMoney($emiMinor),
                    'principal_balance'  => $formatMoney(max($remainingMinor, 0)),
                    'interest_repayment' => $formatMoney($monthlyInterestMinor),
                    'loan_amount'        => $formatMoney(max($principalRepaymentMinor, 0)),
                    'installment'        => ($i + 1),
                ];
            } elseif ($interestMethod === 'reducing_rate_equal_principal') {
                $monthlyInterestMinor = ($interestType === 'fixed')
                    ? (int) round($interestRate * $scale)
                    : (int) round(($remainingMinor / $scale) * $r * $scale);

                // equal principal (minor)
                $principalRepaymentMinor = $equalPrincipalMinor;
                if ($i === $numRepayments - 1) {
                    // final adjust
                    $sumPrincipal = $equalPrincipalMinor * ($numRepayments - 1);
                    $principalRepaymentMinor = $principalMinor - $sumPrincipal;
                }

                $totalRepaymentMinorThis = $principalRepaymentMinor + $monthlyInterestMinor;
                $remainingMinor -= $principalRepaymentMinor;

                $repaymentSchedule[$i] = [
                    'repayment_date'     => date('Y-m-d', $currentTs),
                    'due_amount'         => $formatMoney($totalRepaymentMinorThis),
                    'principal_balance'  => $formatMoney($principalRepaymentMinor),
                    'interest_repayment' => $formatMoney($monthlyInterestMinor),
                    'loan_amount'        => $formatMoney(max($remainingMinor, 0)),
                    'installment'        => ($i + 1),
                ];
            } elseif ($interestMethod === 'interest_only') {
                $monthlyInterestMinor = ($interestType === 'fixed')
                    ? (int) round($interestRate * $scale)
                    : (int) round(($remainingMinor / $scale) * $r * $scale);

                $dueMinor = $monthlyInterestMinor;
                if ($i === $numRepayments - 1) {
                    // pay principal at last installment
                    $dueMinor += $remainingMinor;
                    $loanAmountPaid = $remainingMinor;
                    $remainingMinor = 0;
                } else {
                    $loanAmountPaid = 0;
                }

                $repaymentSchedule[$i] = [
                    'repayment_date'     => date('Y-m-d', $currentTs),
                    'due_amount'         => $formatMoney($dueMinor),
                    'principal_balance'  => $formatMoney($i === $numRepayments - 1 ? 0 : $remainingMinor),
                    'interest_repayment' => $formatMoney($monthlyInterestMinor),
                    'loan_amount'        => $formatMoney($loanAmountPaid),
                    'installment'        => ($i + 1),
                ];
            } elseif ($interestMethod === 'compound_interest') {
                $currentRepaymentMinor = $emiMinor;
                $currentInterestMinor = (int) round(($totalInterestMinor / $numRepayments));
                $totalRepaymentTillDateMinor = (($currentRepaymentMinor - $currentInterestMinor) * ($i + 1));
                $repaymentSchedule[$i] = [
                    'repayment_date'     => date('Y-m-d', $currentTs),
                    'due_amount'         => $formatMoney($currentRepaymentMinor),
                    'principal_balance'  => $formatMoney(max($principalMinor - $totalRepaymentTillDateMinor, 0)),
                    'interest_repayment' => $formatMoney($currentInterestMinor),
                    'loan_amount'        => $formatMoney($currentRepaymentMinor - $currentInterestMinor),
                    'installment'        => ($i + 1),
                ];
            } else {
                // fallback - single equal division
                $partMinor = (int) round($principalMinor / $numRepayments);
                if ($i === $numRepayments - 1) {
                    $sumPrev = $partMinor * ($numRepayments - 1);
                    $partMinor = $principalMinor - $sumPrev;
                }
                $remainingMinor -= $partMinor;
                $repaymentSchedule[$i] = [
                    'repayment_date'     => date('Y-m-d', $currentTs),
                    'due_amount'         => $formatMoney($partMinor),
                    'principal_balance'  => $formatMoney(max($remainingMinor, 0)),
                    'loan_amount'        => $formatMoney($partMinor),
                    'interest_repayment' => $formatMoney(0),
                    'installment'        => ($i + 1),
                ];
            }

            // advance timestamp for next installment (if interval defined)
            if ($intervalSeconds !== null) {
                $currentTs += $intervalSeconds;
            }
        }

        // end date is last currentTs (minus next interval) -> pick last scheduled item's date
        $endDate = end($repaymentSchedule)['repayment_date'] ?? date('Y-m-d', $releasedTs);

        return [
            "schedules"       => $repaymentSchedule,
            "end_date"        => $endDate,
            "release_date"    => $loanDetails['loan_released_date'],
            "total_repayment" => $formatMoney($totalRepaymentMinor > 0 ? $totalRepaymentMinor : 0),
            "total_interest"  => $formatMoney($totalInterestMinor > 0 ? $totalInterestMinor : 0),
        ];
    }
}

// if (!function_exists("getRepaymentSchedule")) {
//     function getRepaymentSchedule($loanDetails)
//     {
//         $loanDetails['loan_decimal_places'] = isset($loanDetails['loan_decimal_places']) ? $loanDetails['loan_decimal_places'] : 'round_off_to_two_decimal';
//         $principal = floatval(str_replace(",", "", $loanDetails['loan_principal_amount']));
//         $releasedDate = $loanDetails['loan_released_date'];
//         $interestMethod = $loanDetails['loan_interest_method'];
//         $interestType = $loanDetails['loan_interest_type'];
//         $interestRate = $loanDetails['loan_interest'];
//         $interestPeriod = $loanDetails['loan_interest_period'];
//         $duration = $loanDetails['loan_duration'];
//         $durationPeriod = $loanDetails['loan_duration_period'];

//         $loan_payment_scheme_id = strtolower($loanDetails['loan_payment_scheme_id']);
//         // return [$loan_payment_scheme_id];
//         $numRepayments = $loanDetails['loan_num_of_repayments'];
//         $interest = 0;
//         $repaymentAmount = 0;
//         $monthlyInterest = 0;
//         $monthlyInterestRate = 0;
//         $repaymentSchedule = [];
//         $currentDate = new DateTime(str_replace("/", "-", $releasedDate));
//         $remainingPrincipal = $principal;
//         $totalInterest = 0;
//         $totalRepayment1 = 0;
//         $repaymentDate = null;
//         $emi = 0;
//         // return $loanDetails;
//         // <option value="Day">Per Day</option>
//         // <option value="Week">Per Week</option>
//         // <option value="Month">Per Month</option>
//         // <option value="Year">Per Year</option>
//         // <option value="Loan">Per Loan</option>
//         if ($interestMethod == "flat_rate") {
//             if ($interestType == "fixed") {
//                 // Calculate total interest for the duration
//                 $totalInterest = $interestRate * $duration;
//                 // Calculate total repayment amount
//             } elseif ($interestType == "percentage") {
//                 // dd($loanDetails['loan_due_date']);
//                 $totalInterest = calculateRoundedAmount((($principal * $interestRate) / 100) * $duration, $loanDetails['loan_decimal_places']);
//             }

//             // dd($totalInterest, $principal, $interestRate / 100, $duration, $loanDetails['loan_decimal_places']);
//             switch ($durationPeriod) {
//                 case 'Months':
//                     // return $interestPeriod;
//                     if ($interestPeriod != "Month") {
//                         if ($interestPeriod == "Day") {
//                             $totalInterest = $totalInterest * 30;
//                         } elseif ($interestPeriod == "Week") {
//                             $totalInterest = $totalInterest * 4;
//                         } elseif ($interestPeriod == "Year") {
//                             $totalInterest = $totalInterest / 12;
//                         }
//                     }
//                     break;
//                 case 'Days':
//                     if ($interestPeriod != "Day") {
//                         if ($interestPeriod == "Week") {
//                             $totalInterest = $totalInterest / 7;
//                         } elseif ($interestPeriod == "Month") {
//                             $totalInterest = $totalInterest / 30;
//                         } elseif ($interestPeriod == "Year") {
//                             $totalInterest = $totalInterest / 365;
//                         }
//                     }
//                     break;
//                 case 'Weeks':
//                     if ($interestPeriod != "Week") {
//                         if ($interestPeriod == "Day") {
//                             $totalInterest = $totalInterest * 7;
//                         } elseif ($interestPeriod == "Month") {
//                             $totalInterest = $totalInterest / 4;
//                         } elseif ($interestPeriod == "Year") {
//                             $totalInterest = $totalInterest / 52;
//                         }
//                     }
//                     break;
//                 case 'Years':
//                     if ($interestPeriod != "Year") {
//                         if ($interestPeriod == "Day") {
//                             $totalInterest = $totalInterest / 365;
//                         } elseif ($interestPeriod == "Month") {
//                             $totalInterest = $totalInterest / 12;
//                         } elseif ($interestPeriod == "Week") {
//                             $totalInterest = $totalInterest / 52;
//                         }
//                     }
//                     break;

//                 default:
//                     # code...
//                     break;
//             }

//             $totalRepayment = $principal + $totalInterest;

//             $monthlyInterest = calculateRoundedAmount(($totalInterest / $numRepayments), $loanDetails['loan_decimal_places']);
//             $repaymentAmount = calculateRoundedAmount(($totalRepayment / $numRepayments), $loanDetails['loan_decimal_places']);
//         } elseif ($interestMethod == "reducing_rate_equal_installments") {
//             switch ($interestPeriod) {
//                 case 'month':
//                     # code...
//                     break;

//                 default:
//                     # code...
//                     break;
//             }
//             // return $monthlyInterestRate;
//             $monthlyInterestRate = $interestRate / 100;

//             // Monthly interest rate for reducing balance method
//             // Calculate equal monthly instalment (EMI)
//             $emi = $principal * $monthlyInterestRate * pow(1 + $monthlyInterestRate, $numRepayments) / (pow(1 + $monthlyInterestRate, $numRepayments) - 1);
//         } elseif ($interestMethod == "reducing_rate_equal_principal") {
//             // Calculate equal principal repayment amount
//             $monthlyInterestRate = $interestRate / 100;
//             $equalPrincipalRepayment = $principal / $numRepayments;
//         } elseif ($interestMethod == "interest_only") {
//             $monthlyInterestRate = $interestRate / 100;
//         } elseif ($interestMethod == "compound_interest") {
//             $monthlyInterestRate = $interestRate / 100;
//             $totalAmount = $principal * pow(1 + $monthlyInterestRate, $duration);
//             $emi = $totalAmount / $numRepayments;
//             $totalRepayment1 = $emi * $numRepayments;
//             $totalInterest = $totalRepayment1 - $principal;
//         }

//         switch ($loan_payment_scheme_id) {
//             case 'daily':
//                 $currentDate->modify('+1 day');
//                 break;
//             case 'weekly':
//                 $currentDate->modify('+1 week');
//                 break;

//             case 'yearly':
//                 $currentDate->modify('+1 year');
//                 break;

//             default:
//                 // $currentDate->modify('+1 month');
//                 $repaymentDate = Carbon::parse($currentDate)->addDays(30);
//                 break;
//         }

//         // Generate repayment schedule
//         $totalR = 0; // Track cumulative repayments

//         for ($i = 0; $i < $numRepayments; $i++) {

//             if ($interestMethod == "flat_rate") {
//                 $remainingPrincipal -= calculateRoundedAmount(($principal / $numRepayments), $loanDetails['loan_decimal_places']); // Reduce the principal by the repayment amount minus interest
//                 $principalRepayment = ($repaymentAmount - $monthlyInterest);
//                 // $totalInterest += ($monthlyInterest);

//                 $totalR += convertFloat(number_format($principalRepayment, 2)); //track the cummulative
//                 $totalIn = (($principal * $interestRate) / 100) * $duration;

//                 // If it's the last repayment, adjust the principal repayment to ensure total repayment equals principal
//                 if ($i === $numRepayments - 1) {
//                     $adjustment = convertFloat(number_format($principal - $totalR, 2));
//                     $adjustInterest = $totalIn - $totalInterest;

//                     $principalRepayment += $adjustment;
//                     $repaymentAmount += $adjustment + $adjustInterest;
//                     $monthlyInterest += $adjustInterest;

//                     // dd($adjustment, $principalRepayment, $totalR, $principal,$monthlyInterest);
//                 }

//                 $repaymentSchedule[] = [
//                     'repayment_date' => $repaymentDate,
//                     'due_amount' => $repaymentAmount,
//                     'principal_balance' => max($remainingPrincipal, 0),
//                     'loan_amount' => $principalRepayment,
//                     'interest_repayment' => $monthlyInterest,
//                     'installment' => ($i + 1),
//                 ];

//                 // dd($repaymentSchedule, $totalR, $principal, $monthlyInterest);



//             } elseif ($interestMethod == "reducing_rate_equal_installments") {
//                 $monthlyInterest = $remainingPrincipal * $monthlyInterestRate;
//                 $totalInterest += $monthlyInterest;
//                 $principalRepayment = $emi - $monthlyInterest;
//                 $remainingPrincipal -= $principalRepayment;

//                 $repaymentSchedule[] = [
//                     'repayment_date' => $currentDate->format('Y-m-d'),
//                     'due_amount' => $emi,
//                     'principal_balance' => $principalRepayment,
//                     'interest_repayment' => $monthlyInterest,
//                     'loan_amount' => max($remainingPrincipal, 0)
//                 ];
//             } elseif ($interestMethod == "reducing_rate_equal_principal") {
//                 $monthlyInterest = $interestType == "fixed" ? $interestRate : $remainingPrincipal * $monthlyInterestRate;
//                 $totalRepayment = $equalPrincipalRepayment + $monthlyInterest;
//                 $remainingPrincipal -= $equalPrincipalRepayment;
//                 $totalInterest += $monthlyInterest;
//                 $repaymentSchedule[] = [
//                     'repayment_date' => $currentDate->format('Y-m-d'),
//                     'due_amount' => $totalRepayment,
//                     'principal_balance' => $equalPrincipalRepayment,
//                     'interest_repayment' => $monthlyInterest,
//                     'loan_amount' => max($remainingPrincipal, 0)
//                 ];
//             } elseif ($interestMethod == "interest_only") {
//                 $monthlyInterest = $interestType == "fixed" ? $interestRate : $remainingPrincipal * $monthlyInterestRate;
//                 $totalRepayment = $monthlyInterest;
//                 if ($i == $numRepayments - 1) {
//                     $totalRepayment = $totalRepayment + $remainingPrincipal;
//                 }
//                 $totalInterest += $monthlyInterest;
//                 $repaymentSchedule[] = [
//                     'repayment_date' => $currentDate->format('Y-m-d'),
//                     'due_amount' => $totalRepayment,
//                     'principal_balance' => $i == $numRepayments - 1 ? 0 : $remainingPrincipal,
//                     'interest_repayment' => $monthlyInterest,
//                     'loan_amount' => $i == $numRepayments - 1 ? $remainingPrincipal : 0
//                 ];
//             } elseif ($interestMethod == "compound_interest") {

//                 $currentRepayment = $totalRepayment1 / $numRepayments;
//                 $currentInterest = $totalInterest / $numRepayments;
//                 $totalRepaymentTillDate = ($currentRepayment - $currentInterest) * ($i + 1); //since the re
//                 $repaymentSchedule[] = [
//                     'repayment_date' => $currentDate->format('Y-m-d'),
//                     'due_amount' => $currentRepayment,
//                     'principal_balance' => $principal - $totalRepaymentTillDate,
//                     'interest_repayment' => $currentInterest,
//                     'loan_amount' => $currentRepayment - $currentInterest,
//                 ];
//             }
//             switch ($loan_payment_scheme_id) {
//                 case 'daily':
//                     $currentDate->modify('+1 day');
//                     break;
//                 case 'weekly':
//                     $currentDate->modify('+1 week');
//                     break;
//                 case 'biweekly':
//                     $currentDate->modify('+2 weeks');
//                     break;
//                 case 'monthly':
//                     // $currentDate->modify('+1 month')->modify('-1 day');
//                     $repaymentDate = Carbon::parse($repaymentDate)->addDays(30);
//                     break;
//                 case 'bimonthly':
//                     $currentDate->modify('+2 months');
//                     break;
//                 case 'quarterly':
//                     $currentDate->modify('+3 months');
//                     break;
//                 case 'every 4 months':
//                     $currentDate->modify('+4 months');
//                     break;
//                 case 'semi-annual':
//                     $currentDate->modify('+6 months');
//                     break;
//                 case 'every 9 months':
//                     $currentDate->modify('+9 months');
//                     break;
//                 case 'yearly':
//                     $currentDate->modify('+1 year');
//                     break;
//                 case 'lump-sum':
//                     // For lump-sum, no date modification is needed as it's a one-time payment.
//                     break;
//                 default:
//                     // Default to monthly if the scheme is not recognized
//                     // $currentDate->modify('+1 month')->modify('-1 day');
//                     $repaymentDate = Carbon::parse($repaymentDate)->addDays(30);
//                     break;
//             }
//         }
//         $schedules = [
//             "schedules" => $repaymentSchedule,
//             "end_date" => $currentDate->format("Y-m-d"),
//             "release_date" => $releasedDate,
//             "total_repayment" => $totalRepayment1,
//             "total_interest" => $totalInterest,
//         ];
//         return $schedules;
//     }
// }

//return the business_date of the company
function business_date($company_id = null)
{
    if ($company_id instanceof \Illuminate\Support\Collection) {
        $company_id = $company_id->first()->id ?? null;
    } elseif (is_array($company_id)) {
        $company_id = $company_id[0] ?? null;
    }

    $company = Company::find($company_id) ?? authCompany();
    if ($company instanceof \Illuminate\Support\Collection) {
        $company = $company->first();
    }

    if ($company && $company->business_date) {
        return Carbon::createFromDate($company->business_date)->format("Y-m-d");
    }
    return Carbon::now()->format("Y-m-d");
}

function findHeaderIndex($aliases, $headerMap)
{
    foreach ($aliases as $alias) {
        if (isset($headerMap[strtolower($alias)])) {
            return $headerMap[strtolower($alias)];
        }
    }
    return null;
}

if (!function_exists("convertFloat")) {
    function convertFloat($number)
    {
        return floatval(str_replace(",", "", $number));
    }
}

if (!function_exists("getRepaymentCycle")) {
    function getRepaymentCycle()
    {
        return ["daily", "Weekly", "Biweekly", "Monthly", "Bimonthly", "Quarterly", "Every 4 Months", "Semi-Annual", "Every 9 Months", "Yearly", "Lump-Sum"];
    }
}

if (!function_exists("renderDateTime")) {
    function renderDateTime($date)
    {
        if ($date == "") return "";
        return \Carbon\Carbon::createFromDate($date)->format("d/m/Y g:i a");
    }
}

if (!function_exists("renderDate")) {
    function renderDate($date)
    {
        if ($date == "") return "";
        return \Carbon\Carbon::createFromDate($date)->format("d/m/Y");
    }
}


if (!function_exists("convertDate")) {
    function convertDate($date)
    {
        if ($date) {
            // dd($date);
            $start = str_replace("/", "-", $date);
            $start = explode("-", $start);
            $startDate = $start[2] . '-' . $start[1] . '-' . $start[0];
            return $startDate;
        } else {
            return \Carbon\Carbon::createFromDate($date)->format("Y-m-d");
        }
    }
}
function convertDateCSV($date)
{
    try {
        return \Carbon\Carbon::createFromDate($date)->format('Y-m-d');
    } catch (\Throwable $th) {
        return "";
    }
}

if (!function_exists('custom_format')) {

    function custom_format($num)
    {
        return number_format($num, 2, '.', ',');
    }
}

if (!function_exists('getSum')) {
    function getSum($records = [], $key = "")
    {
        $total = 0;

        foreach ($records as  $value) {
            $total += $value->$key;
        }
        return $total;
    }
}

if (!function_exists('generateApiKey')) {
    function generateApiKey($type = 'secret')
    {
        $prefix = $type === 'secret' ? 'sk_test_' : 'pk_test_';
        $random = bin2hex(random_bytes(20)); // 40-character hex string

        return $prefix . $random;
    }
}

if (! function_exists('calculateFixedDepositAccruals')) {
    /**
     * Calculate daily and total interest accruals for a fixed deposit
     *
     * @param float $principal
     * @param float $annualRate  e.g. 8 for 8%
     * @param string $startDate  Y-m-d or any Carbon-parsable date
     * @param string $maturityDate
     * @param string|null $asAtDate  Optional date to stop accruals
     * @return array
     */
    function calculateFixedDepositAccruals(
        float $principal,
        float $annualRate,
        string $startDate,
        string $maturityDate,
        ?string $asAtDate = null
    ): array {
        $start = Carbon::parse($startDate)->addDay(); // 🔹 Start counting the next day
        $maturity = Carbon::parse($maturityDate);
        $asAt = $asAtDate ? Carbon::parse($asAtDate) : now();

        // Stop at the earlier of asAtDate or maturityDate
        $end = $asAt->lessThan($maturity) ? $asAt : $maturity;

        $period = CarbonPeriod::create($start, $end);
        $dailyRate = ($annualRate / 100) / 365;

        $rows = [];
        $cumulative = 0;
        $day = 0;

        foreach ($period as $date) {
            $day++;
            $interest = round($principal * $dailyRate, 2);
            $cumulative = round($cumulative + $interest, 2);
            $rows[] = [
                'date' => $date->format('Y-m-d'),
                'day_number' => $day,
                'interest_for_day' => $interest,
                'cumulative_interest' => $cumulative,
            ];
        }

        return [
            'total_accrued' => $cumulative,
            'days_counted' => $day,
            'daily_breakdown' => $rows,
        ];
    }
}


if (!function_exists('resolvePayWithTransferRangeForCompany')) {
    function resolvePayWithTransferRangeForCompany(Company $company, bool $persist = true): array
    {
        $range = json_decode((string) $company->account_number_range, true) ?? [];
        $mainMin = isset($range['min']) ? (int) $range['min'] : null;
        $mainMax = isset($range['max']) ? (int) $range['max'] : null;

        if (!$mainMin || !$mainMax || $mainMin > $mainMax) {
            throw new \RuntimeException("Account number range not defined for company ID: {$company->id}");
        }

        $pwt = is_array($range['pay_with_transfer'] ?? null) ? $range['pay_with_transfer'] : [];
        $size = isset($pwt['size']) ? (int) $pwt['size'] : 1000;
        $size = $size > 0 ? $size : 1000;

        $start = isset($pwt['start']) ? (int) $pwt['start'] : null;
        $end = isset($pwt['end']) ? (int) $pwt['end'] : null;
        $changed = false;

        if (!$start || !$end || $start > $end || (($end - $start + 1) < $size)) {
            $end = $mainMax;
            $start = $end - ($size - 1);
            if ($start < $mainMin) {
                throw new \RuntimeException("Company account range is too small to reserve {$size} pay-with-transfer accounts for company ID: {$company->id}");
            }
            $changed = true;
        }

        $normalized = [
            'start' => $start,
            'end' => $end,
            'size' => $size,
        ];

        if ($changed || !isset($range['pay_with_transfer'])) {
            $range['pay_with_transfer'] = $normalized;
            if ($persist) {
                $company->update(['account_number_range' => json_encode($range)]);
            }
        }

        return $normalized;
    }
}

if (!function_exists('isWithinPayWithTransferRange')) {
    function isWithinPayWithTransferRange(int|string $accountNumber, array $payWithTransferRange): bool
    {
        $number = (int) $accountNumber;
        return $number >= (int) $payWithTransferRange['start'] && $number <= (int) $payWithTransferRange['end'];
    }
}

function generateCompanyAccountNumber(int $companyId): string
{
    return DB::transaction(function () use ($companyId) {
        $company = Company::lockForUpdate()->findOrFail($companyId);
        $range = json_decode((string) $company->account_number_range, true);
        if (!$range || !isset($range['min']) || !isset($range['max']) || !isset($range['last_number'])) {
            throw new \Exception("Account number range not defined for company ID: $companyId");
        }

        $min = (int) $range['min'];
        $max = (int) $range['max'];
        $last = (int) $range['last_number'];
        $payWithTransferRange = resolvePayWithTransferRangeForCompany($company);

        $span = $max - $min + 1;
        if ($span <= (int) $payWithTransferRange['size']) {
            throw new \RuntimeException("No regular account numbers available outside pay-with-transfer reserved block for company ID: {$companyId}");
        }

        $attempts = 0;
        $next = $last;
        while ($attempts < $span) {
            $next++;
            if ($next > $max) {
                $next = $min;
            }

            $inReservedBlock = isWithinPayWithTransferRange($next, $payWithTransferRange);
            $existsInSavings = DB::table('savings')
                ->where('company_id', $companyId)
                ->where('account_number', (string) $next)
                ->when(
                    \Illuminate\Support\Facades\Schema::hasColumn('savings', 'deleted_at'),
                    fn($q) => $q->whereNull('deleted_at')
                )
                ->exists();
            $existsInReservedPool = \Illuminate\Support\Facades\Schema::hasTable('reserved_transfer_accounts')
                ? DB::table('reserved_transfer_accounts')
                    ->where('company_id', $companyId)
                    ->where('account_number', (string) $next)
                    ->exists()
                : false;

            if (!$inReservedBlock && !$existsInSavings && !$existsInReservedPool) {
                break;
            }

            $attempts++;
        }

        if ($attempts >= $span) {
            throw new \RuntimeException("Unable to allocate a regular savings account number for company ID: {$companyId}");
        }

        $range['last_number'] = $next;
        $range['pay_with_transfer'] = $payWithTransferRange;
        $company->update(['account_number_range' => json_encode($range)]);

        return (string) $next;
    });
}


if (!function_exists('handlePendingHolds')) {
    /**
     * Handle pending principal and interest holds for a given savings account.
     *
     * @param  \App\Models\Savings  $savings
     * @param  string  $narration
     * @param  string|\Carbon\Carbon  $today
     * @param  string|\Carbon\Carbon  $nowTs
     * @param  float  $amount
     * @return float
     * @throws \Exception
     */
    function handlePendingHolds($savings, $narration, $today, $nowTs, $amount)
    {
        \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] handlePendingHolds ENTER', [
            'savings_id'   => $savings->id,
            'borrower_id'  => $savings->borrower_id,
            'incoming_amount' => $amount,
            'narration'    => $narration,
            'today'        => $today,
        ]);

        $holdEvents = [];

        $pendingHolds = Repayment::where('borrower_id', $savings->borrower_id)
            ->whereIn('status', ['principal_hold', 'interest_hold'])
            ->orderBy('created_at', 'asc') // Oldest records first
            ->orderByRaw("CASE WHEN status = 'interest_hold' THEN 1 ELSE 2 END") // Break ties with interest first
            ->get();

        \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] holds found', [
            'count'  => $pendingHolds->count(),
            'holds'  => $pendingHolds->map(fn($h) => [
                'id'            => $h->id,
                'status'        => $h->status,
                'paid_principal'=> $h->paid_principal,
                'paid_interest' => $h->paid_interest,
                'total_amount_paid' => $h->total_amount_paid,
                'loan_id'       => $h->loan_id,
                'schedule_id'   => $h->schedule_id,
            ])->toArray(),
        ]);

        if ($pendingHolds->isEmpty()) {
            \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] no pending holds — returning amount unchanged', ['amount' => $amount]);
            return $amount;
        }

        foreach ($pendingHolds as $hold) {

            $repayment = $hold;
            $savings_transaction = SavingsTransaction::where('receipt', $hold->receipt)->first();
            if (!$savings_transaction) {
                \Log::warning("Savings Transaction not found for hold ID {$hold->id}");
                continue;
            }

            $loan = Loan::find($repayment->loan_id);
            if (!$loan) {
                \Log::warning("Loan not found for hold ID {$hold->id}");
                continue;
            }

            // dd($loan->total_outstanding_principal, $loan);

            $schedule = ($repayment->schedule_id == 0)
                ? Schedule::where('loan_id', $repayment->loan_id)->orderBy('id', 'desc')->first()
                : Schedule::find($repayment->schedule_id);

            if (!$schedule) {
                $logMessage = ($repayment->schedule_id == 0)
                    ? "No schedules found for Loan ID {$repayment->loan_id}"
                    : "Schedule not found for Schedule ID {$repayment->schedule_id}";

                \Log::warning("{$logMessage} in Savings Transaction ID {$hold->id}");
                continue;
            }


            $savingGL = AccountGlMapping::where("product_id", $savings->savings_product_id)
                ->where("product_type", "savings")
                ->first();
            if (!$savingGL) {
                \Log::error("GL mapping not found for savings product ID: {$savings->savings_product_id}");
                throw new Exception("GL mapping not found for savings product ID: {$savings->savings_product_id}");
            }

            $loanGl = AccountGlMapping::where("product_id", $loan->loan_product_id)
                ->where("product_type", "loan")
                ->first();

            if (!$loanGl) {
                \Log::error("GL mapping not found for loan product ID: {$loan->loan_product_id}");
                throw new Exception("GL mapping not found for loan product ID: {$loan->loan_product_id}");
            }



            \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] processing hold', [
                'hold_id'        => $hold->id,
                'hold_status'    => $hold->status,
                'hold_paid_principal' => $hold->paid_principal,
                'hold_paid_interest'  => $hold->paid_interest,
                'hold_total_paid'     => $hold->total_amount_paid,
                'loan_id'        => $loan->id,
                'loan_past_due_principal' => $loan->past_due_principal,
                'loan_past_due_interest'  => $loan->past_due_interest,
                'amount_remaining' => $amount,
            ]);

            $holdAmountFromRepayment = $hold->status === 'interest_hold'
                ? round((float)($hold->paid_interest ?? 0), 4)
                : round((float)($hold->paid_principal ?? 0), 4);
            if ($holdAmountFromRepayment <= 0) {
                $holdAmountFromRepayment = round((float)($hold->total_amount_paid ?? 0), 4);
            }
            $loanHoldAvailable = $hold->status === 'interest_hold'
                ? round(max(0.0, (float)($loan->past_due_interest ?? 0)), 4)
                : round(max(0.0, (float)($loan->past_due_principal ?? 0)), 4);
            $holdAmount = round(min($holdAmountFromRepayment, $loanHoldAvailable), 4);

            \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] hold amounts computed', [
                'hold_id'                  => $hold->id,
                'holdAmountFromRepayment'  => $holdAmountFromRepayment,
                'loanHoldAvailable'        => $loanHoldAvailable,
                'holdAmount'               => $holdAmount,
                'amount_available'         => $amount,
            ]);

            if ($holdAmount <= 0) {
                \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] holdAmount=0, auto-approving hold and skipping', ['hold_id' => $hold->id]);
                $repayment->status = 'approved';
                $repayment->save();
                continue;
            }

            $roundedAmount = round($amount, 2);
            $roundedPaid = round($holdAmount, 2);
            $isGreaterOrEqual = $roundedAmount >= $roundedPaid;
            $isLessThan = $roundedAmount < $roundedPaid;

            \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] branch decision', [
                'hold_id'          => $hold->id,
                'hold_status'      => $hold->status,
                'amount_available' => $roundedAmount,
                'hold_amount_due'  => $roundedPaid,
                'isGreaterOrEqual' => $isGreaterOrEqual,
                'isLessThan'       => $isLessThan,
                'branch'           => match(true) {
                    $hold->status === 'interest_hold'  && $isGreaterOrEqual => 'INTEREST_FULL',
                    $hold->status === 'interest_hold'  && $isLessThan       => 'INTEREST_PARTIAL',
                    $hold->status === 'principal_hold' && $isGreaterOrEqual => 'PRINCIPAL_FULL',
                    $hold->status === 'principal_hold' && $isLessThan       => 'PRINCIPAL_PARTIAL',
                    default                                                  => 'NO_MATCH',
                },
            ]);

            if ($hold->status === 'interest_hold' && $isGreaterOrEqual) {
                \Log::info("Processing interest hold ID {$hold->id} for loan ID {$loan->id}");
                // Credit overdue interest

                // $journalRows[] = [
                //     'coa_id' => $savingGL->control_gl,
                //     'narration' => $narration,
                //     'debit_amount' => $hold->total_amount_paid,
                //     'credit_amount' => 0,
                //     'type' => 'debit',
                //     'journal_date' => $today,
                //     'description' => 'Loan Overdue Interest Offset for Loan #' . $loan->loan_account_number,
                //     'link_id' => $loan->id,
                //     'link_type' => 'loan',
                //     'company_id' => $loan->company_id,
                //     'branch_id' => $loan->branch_id,
                //     'status' => 'approved',
                //     'created_at' => $nowTs,
                //     'updated_at' => $nowTs,
                // ];

                $holdEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => $holdAmount,
                    'hold_type' => 'interest_hold',
                    'loan_id' => $loan->id,
                    'second_leg_coa_id' => $savingGL->control_gl,
                    'transaction_date' => $today,
                    'description' => 'Loan Overdue Interest Offset for Loan #' . $loan->loan_account_number,
                    'narration' => $narration,
                    'reference' => 'HOLD-' . $hold->id,
                    'company_id' => $loan->company_id,
                    'branch_id' => $loan->branch_id,
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'skip_savings_update' => true,
                ];

                $repayment->status = 'approved';
                $repayment->paid_interest = 0;
                $repayment->save();

                $savings_transaction->status_id = 'successful';
                $savings_transaction->save();

                $amount -= $holdAmount;  //reduce the amount left to be processed

                \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] INTEREST_FULL approved', [
                    'hold_id'         => $hold->id,
                    'released'        => $holdAmount,
                    'amount_remaining'=> $amount,
                ]);

                $schedule->paid_interest = (float)$schedule->paid_interest + $holdAmount;
                $schedule->due_amount = (float)$schedule->due_amount -  $schedule->paid_interest;


                //     Nail off interest_hold
                //     take the value and subtract it from past due interest
                //     take the value and add to Paid interest
                //     Subtract that value from loan arrears
                //     subtract it from total outstanding amount

                // $releasedPrincipal = 0;
                $releasedInterest = $holdAmount;
                $pastDueInterestBefore = (float)$loan->past_due_interest;
                $loan->past_due_interest = max(0.0, (float)$loan->past_due_interest - $releasedInterest);
                // \Log::info('handlePendingHolds depleted loan past_due_interest.', [
                //     'trace_tag' => 'HOLD_TRACK',
                //     'loan_id' => (int)$loan->id,
                //     'savings_id' => (int)$savings->id,
                //     'reference' => 'HOLD-' . $hold->id,
                //     'direction' => 'credit',
                //     'credit_amount' => (float)$holdAmount,
                //     'applied_amount' => (float)$releasedInterest,
                //     'past_due_interest_before' => $pastDueInterestBefore,
                //     'past_due_interest_after' => (float)$loan->past_due_interest,
                // ]);
                $loan->total_outstanding_amount =  (float)$loan->total_outstanding_principal + $loan->past_due_interest + $loan->accrued_interest;
                $loan->loan_arrears = (float)$loan->loan_arrears - $releasedInterest;
                $loan->paid_interest = (float)$loan->paid_interest + $releasedInterest;
                \App\Models\Loan::withoutPastDueGuard(function () use ($loan) {
                    $loan->save();
                });
            } elseif ($hold->status === 'interest_hold' && $amount > 0 && $isLessThan) {
                \Log::info("Processing lower interest hold ID {$hold->id} for loan ID {$loan->id}");

                // $journalRows[] = [
                //     'coa_id' => $savingGL->control_gl,
                //     'narration' => $narration,
                //     'debit_amount' => $amount,
                //     'credit_amount' => 0,
                //     'type' => 'debit',
                //     'journal_date' => $today,
                //     'description' => 'Loan Overdue Interest Offset for Loan #' . $loan->loan_account_number,
                //     'link_id' => $loan->id,
                //     'link_type' => 'loan',
                //     'company_id' => $loan->company_id,
                //     'branch_id' => $loan->branch_id,
                //     'status' => 'approved',
                //     'created_at' => $nowTs,
                //     'updated_at' => $nowTs,
                // ];

                // Debit journal entry for overdue interest
                $holdEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => (float)$amount,
                    'hold_type' => 'interest_hold',
                    'loan_id' => $loan->id,
                    'second_leg_coa_id' => $savingGL->control_gl,
                    'transaction_date' => $today,
                    'description' => 'Loan Overdue Interest Offset for Loan #' . $loan->loan_account_number,
                    'narration' => $narration,
                    'reference' => 'HOLD-' . $hold->id,
                    'company_id' => $loan->company_id,
                    'branch_id' => $loan->branch_id,
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'skip_savings_update' => true,
                ];


                //reduce the repayment amount left to be paid
                $left = max(0.0, $holdAmount - $amount);
                $repayment->paid_interest = $left;
                $repayment->save();

                //metrics update

                /*
                    take the amount and subtract from past_due_principal
                    take taht amount and subtract from total_outsanding_principal
                    take that amount and subtract from total_outstanding_amount
                    take that amount and subtract from loan arrears
                    take that amount and add to paid principal
                */
                $releasedInterest = $amount;
                $pastDueInterestBefore = (float)$loan->past_due_interest;
                $loan->past_due_interest = max(0.0, (float)$loan->past_due_interest - $releasedInterest);
                // \Log::info('handlePendingHolds depleted loan past_due_interest (partial).', [
                //     'trace_tag' => 'HOLD_TRACK',
                //     'loan_id' => (int)$loan->id,
                //     'savings_id' => (int)$savings->id,
                //     'reference' => 'HOLD-' . $hold->id,
                //     'direction' => 'credit',
                //     'credit_amount' => (float)$amount,
                //     'applied_amount' => (float)$releasedInterest,
                //     'past_due_interest_before' => $pastDueInterestBefore,
                //     'past_due_interest_after' => (float)$loan->past_due_interest,
                // ]);
                $loan->total_outstanding_amount = (float)$loan->total_outstanding_amount - $releasedInterest;
                // $loan->total_outstanding_principal = (float)$loan->total_outstanding_principal - $releasedPrincipal;
                $loan->loan_arrears = (float)$loan->loan_arrears  - $releasedInterest;
                $loan->paid_interest = (float)$loan->paid_interest  + $releasedInterest;
                \App\Models\Loan::withoutPastDueGuard(function () use ($loan) {
                    $loan->save();
                });


                //create the repayment for what was paid
                DB::table('repayments')->insert([
                    'schedule_id' => $repayment->schedule_id,
                    'loan_id' => $loan->id,
                    'collection_date' => $today,
                    'borrower_id' => $loan->borrower_id,
                    'collected_by' => 'system',
                    'description' => 'Loan Repayment',
                    'repayment_method' => 'automated',
                    'total_amount_paid' => round($amount, 2),
                    'branch_id' => $savings->branch_id,
                    'company_id' => $savings->company_id,
                    'status' => 'approved',
                    'paid_principal' => 0,
                    'paid_interest' => $amount,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $schedule->paid_interest = (float)$schedule->paid_interest  + $amount;
                $schedule->due_amount = (float) $schedule->due_amount  - $amount;

                \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] INTEREST_PARTIAL applied — amount exhausted', [
                    'hold_id'       => $hold->id,
                    'applied'       => $amount,
                    'hold_left'     => max(0.0, $holdAmount - $amount),
                ]);

                $amount = 0; // all amount used up
            } elseif ($hold->status === 'principal_hold' && $isGreaterOrEqual) {
                \Log::info("Processing principal hold ID {$hold->id} for loan ID {$loan->id}");

                // $journalRows[] = [
                //     'coa_id' => $savingGL->control_gl,
                //     'narration' => $narration,
                //     'debit_amount' => $hold->total_amount_paid,
                //     'credit_amount' => 0,
                //     'type' => 'credit',
                //     'journal_date' => $today,
                //     'description' => 'Loan Overdue Principal Offset for Loan #' . $loan->loan_account_number,
                //     'link_id' => $loan->id,
                //     'link_type' => 'loan',
                //     'company_id' => $loan->company_id,
                //     'branch_id' => $loan->branch_id,
                //     'status' => 'approved',
                //     'created_at' => $nowTs,
                //     'updated_at' => $nowTs,
                // ];

                // Debit journal entry for overdue principal
                $holdEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => $holdAmount,
                    'hold_type' => 'principal_hold',
                    'loan_id' => $loan->id,
                    'second_leg_coa_id' => $savingGL->control_gl,
                    'transaction_date' => $today,
                    'description' => 'Loan Overdue Principal Offset for Loan #' . $loan->loan_account_number,
                    'narration' => $narration,
                    'reference' => 'HOLD-' . $hold->id,
                    'company_id' => $loan->company_id,
                    'branch_id' => $loan->branch_id,
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'skip_savings_update' => true,
                ];

                $repayment->status = 'approved';
                $repayment->paid_principal = 0;
                $repayment->save();

                $savings_transaction->status_id = 'successful';
                $savings_transaction->save();


                $schedule->paid_principal = (float)$schedule->paid_principal  + $holdAmount;
                $schedule->due_amount = (float)$schedule->due_amount - $schedule->paid_principal;

                $amount -= $holdAmount; //reduce the amount left to be processed

                \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] PRINCIPAL_FULL approved', [
                    'hold_id'         => $hold->id,
                    'released'        => $holdAmount,
                    'amount_remaining'=> $amount,
                ]);

                // Nail off principal_hold
                //     take value and subtract from past due principal
                //     take value and add to paid principal
                //     take value and subtract from loan arrears
                //     take value and subtract from total outstanding
                //     take value and subtract from total outstanding principal

                //metrics update
                $releasedPrincipal = $holdAmount;

                $pastDuePrincipalBefore = (float)$loan->past_due_principal;
                $loan->past_due_principal = max(0.0, (float)$loan->past_due_principal -  $releasedPrincipal);
                // \Log::info('handlePendingHolds depleted loan past_due_principal.', [
                //     'trace_tag' => 'HOLD_TRACK',
                //     'loan_id' => (int)$loan->id,
                //     'savings_id' => (int)$savings->id,
                //     'reference' => 'HOLD-' . $hold->id,
                //     'direction' => 'credit',
                //     'credit_amount' => (float)$holdAmount,
                //     'applied_amount' => (float)$releasedPrincipal,
                //     'past_due_principal_before' => $pastDuePrincipalBefore,
                //     'past_due_principal_after' => (float)$loan->past_due_principal,
                // ]);
                // $loan->total_outstanding_amount = (float)$loan->total_outstanding_amount - $releasedPrincipal;
                $loan->total_outstanding_principal = (float)$loan->total_outstanding_principal - $releasedPrincipal;
                $loan->total_outstanding_amount =  (float)$loan->total_outstanding_principal + $loan->past_due_interest + $loan->accrued_interest;
                $loan->loan_arrears = (float)$loan->loan_arrears - $releasedPrincipal;
                $loan->paid_principal = (float)$loan->paid_principal + $releasedPrincipal;
                \App\Models\Loan::withoutPastDueGuard(function () use ($loan) {
                    $loan->save();
                });
            } elseif ($hold->status === 'principal_hold' && $amount > 0 && $isLessThan) {
                \Log::info("Processing lower principal hold ID {$hold->id} for loan ID {$loan->id}");

                // $journalRows[] = [
                //     'coa_id' => $savingGL->control_gl,
                //     'narration' => $narration,
                //     'debit_amount' => $amount,
                //     'credit_amount' => 0,
                //     'type' => 'debit',
                //     'journal_date' => $today,
                //     'description' => 'Loan Overdue Principal Offset for Loan #' . $loan->loan_account_number,
                //     'link_id' => $loan->id,
                //     'link_type' => 'loan',
                //     'company_id' => $loan->company_id,
                //     'branch_id' => $loan->branch_id,
                //     'status' => 'approved',
                //     'created_at' => $nowTs,
                //     'updated_at' => $nowTs,
                // ];

                // Debit journal entry for overdue principal
                $holdEvents[] = [
                    'borrower_id' => $savings->borrower_id,
                    'savings_id' => $savings->id,
                    'direction' => 'credit',
                    'amount' => (float)$amount,
                    'hold_type' => 'principal_hold',
                    'loan_id' => $loan->id,
                    'second_leg_coa_id' => $savingGL->control_gl,
                    'transaction_date' => $today,
                    'description' => 'Loan Overdue Principal Offset for Loan #' . $loan->loan_account_number,
                    'narration' => $narration,
                    'reference' => 'HOLD-' . $hold->id,
                    'company_id' => $loan->company_id,
                    'branch_id' => $loan->branch_id,
                    'link_id' => $savings->id,
                    'link_type' => 'savings',
                    'skip_savings_update' => true,
                ];


                //reduce the repayment amount left to be paid
                $left = max(0.0, $holdAmount - $amount);
                $repayment->paid_principal = $left;
                $repayment->save();

                //metrics update

                /*
                    take the amount and subtract from past_due_principal
                    take taht amount and subtract from total_outsanding_principal
                    take that amount and subtract from total_outstanding_amount
                    take that amount and subtract from loan arrears
                    take that amount and add to paid principal
                */
                $releasedPrincipal = $amount;
                $pastDuePrincipalBefore = (float)$loan->past_due_principal;
                $loan->past_due_principal = max(0.0, (float)$loan->past_due_principal - $releasedPrincipal);
                // \Log::info('handlePendingHolds depleted loan past_due_principal (partial).', [
                //     'trace_tag' => 'HOLD_TRACK',
                //     'loan_id' => (int)$loan->id,
                //     'savings_id' => (int)$savings->id,
                //     'reference' => 'HOLD-' . $hold->id,
                //     'direction' => 'credit',
                //     'credit_amount' => (float)$amount,
                //     'applied_amount' => (float)$releasedPrincipal,
                //     'past_due_principal_before' => $pastDuePrincipalBefore,
                //     'past_due_principal_after' => (float)$loan->past_due_principal,
                // ]);
                $loan->total_outstanding_amount = (float)$loan->total_outstanding_amount - $releasedPrincipal;
                $loan->total_outstanding_principal = (float)$loan->total_outstanding_principal - $releasedPrincipal;
                $loan->loan_arrears = (float)$loan->loan_arrears  - $releasedPrincipal;
                $loan->paid_principal = (float)$loan->paid_principal  + $releasedPrincipal;
                \App\Models\Loan::withoutPastDueGuard(function () use ($loan) {
                    $loan->save();
                });


                //create the repayment for what was paid
                DB::table('repayments')->insert([
                    'schedule_id' => $repayment->schedule_id,
                    'loan_id' => $loan->id,
                    'collection_date' => $today,
                    'borrower_id' => $loan->borrower_id,
                    'collected_by' => 'system',
                    'description' => 'Loan Repayment',
                    'repayment_method' => 'automated',
                    'total_amount_paid' => round($amount, 2),
                    'branch_id' => $savings->branch_id,
                    'company_id' => $savings->company_id,
                    'status' => 'approved',
                    'paid_principal' => $amount,
                    'paid_interest' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $schedule->paid_principal = (float)$schedule->paid_principal  + $amount;
                $schedule->due_amount = (float) $schedule->due_amount  - $amount;

                \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] PRINCIPAL_PARTIAL applied — amount exhausted', [
                    'hold_id'   => $hold->id,
                    'applied'   => $amount,
                    'hold_left' => max(0.0, $holdAmount - $amount),
                ]);

                $amount = 0; // all amount used up
            }

            // if no pending holds again using repayment receipts, then mark schedule as completed
            $remainingHolds = Repayment::where('schedule_id', $schedule->id)
                ->whereIn('status', ['principal_hold', 'interest_hold'])
                ->count();

            if ($remainingHolds === 0) {
                $schedule->status = 'completed';
                \Log::info("Marked schedule ID {$repayment->schedule_id} as completed for repayment ID {$repayment->id}");
            }

            $schedule->save();

            ProcessLoanProvisioningJob::dispatch([$loan->id], $savings->company_id)->onQueue('loan-provisioning');
        }

        // Dispatch journal insert in bulk
        // if (!empty($journalRows)) {
        //     \Log::info("Dispatching PostJournalEntriesJob for " . count($journalRows) . " journal rows.");
        //     PostJournalEntriesJob::dispatch($journalRows);
        // }

        if (!empty($holdEvents)) {
            app(\App\Services\SavingsLedgerService::class)->postBatch($holdEvents, [
                'now' => $nowTs,
            ]);
        }

        \Illuminate\Support\Facades\Log::info('[HOLD_TRACE] handlePendingHolds EXIT', [
            'savings_id'     => $savings->id,
            'amount_returned'=> $amount,
            'hold_events'    => count($holdEvents),
        ]);

        return $amount;
    }
}


function mapRolloverAndInterest($rollOverOption, $interestPaymentType)
{
    /*
    no_rollover
    roll_over_with_interest
    only_principal
          drop_interest_monthly
          end_of_contract
          upfront
    */
    $roll_over_option = 'no_rollover'; // default
    $interest_type = 'end_of_contract'; // default

    // Normalize the input values (trim and standardize)
    $rollOverOption = trim($rollOverOption);
    $interestPaymentType = trim($interestPaymentType);

    // Normalise spacing around commas so "no roll over,drop interest monthly"
    // and "no roll over, drop interest monthly" both match the same case.
    $normalisedRollOver = preg_replace('/\s*,\s*/', ', ', strtolower($rollOverOption));

    // Map Roll Over Options
    switch ($normalisedRollOver) {
        case 'no rollover, drop interest monthly':
            $roll_over_option = 'no_rollover';
            $interest_type    = 'drop_interest_monthly';
            break;

        case 'no rollover, pay interest upfront':
            $roll_over_option = 'no_rollover';
            $interest_type    = 'upfront';
            break;

        case 'no rollover, pay interest end of contract':
            $roll_over_option = 'no_rollover';
            $interest_type    = 'end_of_contract';
            break;

        case 'roll over principal and interest':
            $roll_over_option = 'roll_over_with_interest';
            $interest_type    = 'end_of_contract';
            break;

        case 'roll over principal, drop interest monthly':
            $roll_over_option = 'only_principal';
            $interest_type    = 'drop_interest_monthly';
            break;

        case 'roll over principal, pay interest upfront':
            $roll_over_option = 'only_principal';
            $interest_type    = 'upfront';
            break;

        case 'roll over principal, pay interest end of contract':
            $roll_over_option = 'only_principal';
            $interest_type    = 'end_of_contract';
            break;

        default:
            throw new \InvalidArgumentException(
                "Unrecognised Roll Over Option: \"{$rollOverOption}\". "
                . "Valid options are: "
                . "\"No Rollover, Drop Interest Monthly\", "
                . "\"No Rollover, Pay Interest Upfront\", "
                . "\"No Rollover, Pay Interest End Of Contract\", "
                . "\"Roll Over Principal And Interest\", "
                . "\"Roll Over Principal, Drop Interest Monthly\", "
                . "\"Roll Over Principal, Pay Interest Upfront\", "
                . "\"Roll Over Principal, Pay Interest End Of Contract\"."
            );
    }

    return [
        'roll_over_option' => $roll_over_option,
        'interest_type'    => $interest_type,
    ];
}


// if(!function_exists('update_balloon_repayment')){
//     function update_balloon_repayment($loan, $amount, $type='decrease', $name){

//         $loan->balloon_repayment_amount = $type=='decrease' ? $loan->balloon_repayment_amount - $amount : $loan->balloon_repayment_amount + $amount ;

//         $paid = $loan->repayments->where('status','approved')->sum("total_amount_paid");
//                         $totalDue = $loan->schedules->where('repayment_date', '<=', business_date())
//             ->where('status','pending')->sum("interest_repayment") + $loan->schedules->where('repayment_date', '<=', business_date())
//             ->where('status','pending')->sum("loan_amount");
//                         $due = $totalDue - $paid ;
//                         $balance = $loan->schedules->where('status','pending')->sum("interest_repayment") + $loan->schedules->where('status','pending')->sum("loan_amount");


//         if($name=='principal'){
//             $principalPaid = $amount;
//             $loan->principal_balance = max(0, $loan->principal_balance - $principalPaid);
//             $loan->paid_principal += $principalPaid;
//             $loan->total_outstanding_principal = $loan->principal_balance;
//         }elseif($name=='interest'){
//             $interestPaid = $amount;
//             $loan->accrued_interest = max(0, $loan->accrued_interest - $interestPaid);
//             $loan->paid_interest += $interestPaid;
//             $loan->due_interest = max(0, $loan->due_interest - $interestPaid);

//             $loan->total_outstanding_amount = $loan->principal_balance + $loan->accrued_interest;


//         }

//         $loan->last_payment_amount = $amount;
//         $loan->next_repayment_date = calculateNextRepaymentDate($loan);

//         $overdueSchedules = DB::table('schedules')
//             ->where('loan_id', $loan->id)
//             ->where('repayment_date', '>=', now())
//             ->where('status','pending')
//             ->select(
//                 DB::raw('SUM(loan_amount) as overdue_principal'),
//                 DB::raw('SUM(interest_repayment) as overdue_interest'),
//                 DB::raw('MIN(repayment_date) as first_overdue_date')
//             )
//             ->first();

//         $loan->past_due_principal = $overdueSchedules->overdue_principal ?? 0;
//         $loan->past_due_interest = $overdueSchedules->overdue_interest ?? 0;
//         $loan->past_due = $loan->past_due_principal + $loan->past_due_interest;
//         $loan->loan_arrears = $loan->past_due;
//         $loan->past_due_date = $overdueSchedules->first_overdue_date;

//         // Calculate days past due
//         if ($loan->past_due_date) {
//             $loan->days_past_due = now()->diffInDays($loan->past_due_date);
//         } else {
//             $loan->days_past_due = 0;
//         }

//         dd($loan);

//         $loan->save();

//     }
// }


if (!function_exists('calculateNextRepaymentDate')) {
    function calculateNextRepaymentDate($loan)
    {
        // Option 1: Get the last paid schedule and add 30 days
        $lastPaidSchedule = DB::table('schedules')
            ->where('loan_id', $loan->id)
            ->where('status', 'paid')
            ->orderBy('repayment_date', 'desc')
            ->first();

        if ($lastPaidSchedule) {
            return \Carbon\Carbon::parse($lastPaidSchedule->due_date)->addDays(30);
        }
    }
}

if (!function_exists('parseDate')) {
    function parseDate($date)
    {
        if (!$date) return null;
        // Excel exports dates as integer serials (e.g. 45967 = 2025-11-28).
        // Detect: pure digits, plausible Excel range (2000–2060 ≈ 36526–73050).
        if (is_numeric($date) && ctype_digit((string) ltrim((string) $date, '0')) && $date >= 36526 && $date <= 73050) {
            $date = \Carbon\Carbon::createFromTimestampUTC(((int) $date - 25569) * 86400)->toDateString();
        }
        try {
            return \Carbon\Carbon::parse($date)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }
}

if (!function_exists('calculateLoanMetrics')) {
    function calculateLoanMetrics(
        $loan,
        $paidPrincipal,
        $paidInterest,
        $duePrincipal = null,
        $dueInterest = null,
        $transactionDate = null
    ): array {
        $transactionDate = $transactionDate ?: business_date($loan->company_id) ?: now()->toDateString();
        $now = \Carbon\Carbon::parse($transactionDate);

        // If due amounts not provided, use the paid amounts (for full payments)
        $duePrincipal = $loan->due_principal + $duePrincipal;
        $dueInterest = $loan->due_interest + $dueInterest;

        // Calculate new balances
        $newPaidPrincipal =  $loan->paid_principal + $paidPrincipal;
        $newPaidInterest = $loan->paid_interest + $paidInterest;
        $newPrincipalBalance = $loan->loan_amount - $duePrincipal;
        $newAccruedInterest = 0; //reset every due date
        // dd($duePrincipal, $dueInterest, $loan->loan_amount, $newPrincipalBalance, $loan->due_interest , $dueInterest);

        // // Calculate past due amounts (only if payment was less than due)
        // $principalShortfall = max(0, $duePrincipal - $paidPrincipal);
        // $interestShortfall = max(0, $dueInterest - $paidInterest);

        $newPastDuePrincipal = $duePrincipal - $newPaidPrincipal;
        $newPastDueInterest = $dueInterest - $newPaidInterest;

        // \Log::info('CalculatingLoanMetrics', [
        //     'loan_id'            => $loan->id,
        //     'past_due_interest'  => $newPastDueInterest,
        //     'due_interest'       => $dueInterest,
        //     'paid_interest'      => $newPaidInterest,
        // ]);


        // Calculate totals and arrears
        $newLoanArrears = $newPastDuePrincipal + $newPastDueInterest;
        $newTotalOutstandingPrincipal = $newPrincipalBalance + $newPastDuePrincipal;
        $newTotalOutstandingAmount = $newPrincipalBalance + $newAccruedInterest + $newPastDuePrincipal + $newPastDueInterest;

        // Calculate due amounts (remaining due after payment)
        $newDueInterest = $dueInterest;
        $newDuePrincipal = $duePrincipal;

        // ── days_past_due + provision_status derivation ───────────────────────
        // Canonical algorithm: anchor on the oldest PENDING schedule whose
        // repayment_date is on or before today. No arrears-division proxy.
        $loanSchedules   = $loan->schedules()->get(['id', 'repayment_date', 'status', 'due_amount']);
        $dpd             = \App\Services\DaysPastDueCalculator::calculate($loanSchedules, $now);
        $daysPastDue     = $dpd['days_past_due'];
        $provisionStatus = $dpd['provision_status'];
        // ─────────────────────────────────────────────────────────────────────

        // Calculate days metrics
        $daysToMaturity = $loan->maturity_date ? (int) $now->diffInDays($loan->maturity_date, false) : null;
        $daysPastMaturity = $loan->maturity_date ? max(0, (int) $now->diffInDays($loan->maturity_date, true)) : 0;

        // Update days past due if there's a shortfall
        // if ($principalShortfall > 0 || $interestShortfall > 0) {
        //     $daysPastDue = max($daysPastDue, 1); // At least 1 day past due
        // } elseif ($newPastDuePrincipal == 0 && $newPastDueInterest == 0) {
        //     $daysPastDue = 0; // Reset if no past due amounts
        // }

        // Determine next repayment date
        $nextRepaymentDate = $loan->next_repayment_date;
        if ($paidPrincipal >= $duePrincipal && $paidInterest >= $dueInterest) {
            // If fully paid, calculate next schedule
            $nextRepaymentDate = calculateNextRepaymentDate($loan);
        }


        return [
            'id' => $loan->id,

            // Principal metrics
            'principal_balance' => round($newPrincipalBalance, 2),
            'paid_principal' => round($newPaidPrincipal, 2),
            'total_outstanding_principal' => round($newTotalOutstandingPrincipal, 2),

            // Interest metrics
            'accrued_interest' => round($newAccruedInterest, 2),
            'paid_interest' => round($newPaidInterest, 2),
            'due_interest' => round($newDueInterest, 2),

            // Total amounts
            'total_outstanding_amount' => round($newTotalOutstandingAmount, 2),
            'last_payment_amount' => round($paidPrincipal + $paidInterest, 2),

            // Arrears and past due
            'loan_arrears' => round($newLoanArrears, 2),
            // 'past_due_interest' => round($newPastDueInterest, 2), //updated from somewhere else - Ope
            // 'past_due_principal' => round($newPastDuePrincipal, 2), //updated from somewhere else - Ope
            'due_principal' => round($newDuePrincipal, 2),

            // Date tracking
            'last_repayment' => $transactionDate,
            'next_repayment_date' => $nextRepaymentDate,

            // Days calculations
            'days_past_due' => $daysPastDue,
            'days_to_maturity' => $daysToMaturity,
            'days_past_maturity' => $daysPastMaturity,
            'provision_status' => $provisionStatus,

            // Timestamp
            'updated_at' => now(),

            'loan_account_number' => $loan->loan_account_number,
            'application_id' => $loan->application_id,
            'borrower_id' => $loan->borrower_id,
            'loan_amount' => $loan->loan_amount,
            'loan_interest_period' => $loan->loan_interest_period,
            'loan_duration_period' => $loan->loan_duration_period,
            'company_id' => $loan->company_id

            // // Additional calculated fields for reference
            // '_calculated' => [
            //     'principal_shortfall' => round($principalShortfall, 2),
            //     'interest_shortfall' => round($interestShortfall, 2),
            //     'payment_completion_rate' => $duePrincipal > 0 ? round(($paidPrincipal / $duePrincipal) * 100, 2) : 0,
            // ]
        ];
    }
}


if (!function_exists('generateSignature')) {
    function generateSignature($payload, string $secret)
    {
        $res = [];
        // Convert array to JSON string without spaces
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        // Compute HMAC-SHA256 signature
        $signature = hash_hmac('sha256', $json, $secret);
        $res['signature'] = $signature;
        $res['json'] = $json;
        $res['payload'] = $payload;
        $res['secret'] = $secret;
        return $res;
    }
}

if (!function_exists('sendSmsAlert')) {
    function sendSmsAlert(string $phone, string $message): void
    {
        \App\Services\Notifications\NotificationService::sms($phone, $message);
    }
}

if (!function_exists('normalize_mifos_phone')) {
    /**
     * Normalize a phone number from a Mifos (or similar) import to this app's
     * canonical local format: 11 digits, leading 0 (e.g. "08012345678") —
     * the same format enforced elsewhere by 'regex:/^0\d{10}$/' and the
     * inverse of TermiiDriver::normalizePhone()'s local-to-international conversion.
     *
     * Returns null if the value can't be confidently normalized (too short/long,
     * non-numeric, or a placeholder like "0000000") rather than guessing — callers
     * should treat a null result the same as a blank/missing phone column.
     */
    function normalize_mifos_phone(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $raw);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '234') && strlen($digits) === 13) {
            $digits = '0' . substr($digits, 3);
        } elseif (strlen($digits) === 10 && !str_starts_with($digits, '0')) {
            $digits = '0' . $digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0') && $digits !== str_repeat('0', 11)) {
            return $digits;
        }

        return null;
    }
}

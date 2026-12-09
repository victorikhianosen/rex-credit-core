<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\PortalException;
use App\Scopes\CompanyScope;
use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Services\Portal\RegistrationService;
use App\Services\PublicLoan\ContactVerifier;
use App\Services\Sms\SmsService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Sign in, register and forgot-password for the customer portal. Existing borrowers use the same
 * credentials and lockout rules as the mobile app (email or phone, four wrong attempts restrict the account).
 */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 4;

    public function showLogin(): View|RedirectResponse
    {
        return Auth::guard('portal')->check() ? redirect()->route('portal.dashboard') : view('portal.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => 'required|string|max:150',
            'password' => 'required|string|max:100',
        ]);

        $identifier = strtolower(trim($data['identifier']));
        $isEmail = str_contains($identifier, '@');
        $column = $isEmail ? 'email' : 'phone';
        $value = $isEmail ? $identifier : Phone::local($identifier);
        $companyId = (int) config('rexcredit.company_id');

        $candidate = Borrower::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->where($column, $value)
            ->first();

        $fail = fn (string $message) => back()->withInput($request->only('identifier'))->withErrors(['identifier' => $message]);

        // Imported customers have no password yet; "forgot password" sets one.
        if ($candidate && blank($candidate->password)) {
            return $fail('You have not set a password yet. Use "Forgot password" to set one.');
        }

        $key = $candidate ? 'login_attempts_' . $candidate->id : null;
        if ($key && (int) cache($key) >= self::MAX_ATTEMPTS) {
            if (DB::table('borrowers')->where('id', $candidate->id)->value('status') === 'pnd') {
                return $fail('Your account is restricted. Please contact support.');
            }
            cache()->forget($key); // an admin lifted the restriction; the stale counter must not keep blocking
        }

        $ok = $candidate && Hash::check($data['password'], (string) $candidate->password);

        if (! $ok) {
            if ($key) {
                $attempts = (int) cache($key) + 1;
                cache([$key => $attempts]);

                if ($attempts >= self::MAX_ATTEMPTS) {
                    DB::table('borrowers')->where('id', $candidate->id)->update(['status' => 'pnd']);

                    return $fail('Too many wrong attempts. Your account is restricted; please contact support.');
                }

                $left = self::MAX_ATTEMPTS - $attempts;

                return $fail("Wrong details. {$left} " . ($left === 1 ? 'attempt' : 'attempts') . ' left before your account is restricted.');
            }

            return $fail('Wrong details. Check them and try again.');
        }

        if (in_array($candidate->status, ['inactive', 'pnd', 'blocked'], true)) {
            return $fail('Your account is restricted. Please contact support.');
        }

        // A password emailed by a loan form works for a few days; after that the customer asks for a code.
        if ($candidate->password_reset_required && $candidate->temp_password_expires_at && \Illuminate\Support\Carbon::parse($candidate->temp_password_expires_at)->isPast()) {
            return $fail('Your temporary password has expired. Use "Forgot password" to set a new one.');
        }

        if ($key) {
            cache()->forget($key);
        }

        Auth::guard('portal')->login($candidate);
        $request->session()->regenerate();

        return redirect()->intended(route('portal.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('portal')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    // ── helpers ───────────────────────────────────────────────────────────────

    /** True when the authenticated user has already completed the full registration flow. */
    private function registrationDone(): bool
    {
        $user = Auth::guard('portal')->user();
        return $user && $user->pin_created;
    }

    // ── registration ─────────────────────────────────────────────────────────

    public function showRegister(): View|RedirectResponse
    {
        return Auth::guard('portal')->check() ? redirect()->route('portal.dashboard') : view('portal.auth.register');
    }

    public function register(Request $request, ContactVerifier $verifier): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'regex:/^(?:\+?234|0)\d{10}$/'],
            'email' => 'required|email|max:150',
        ], ['phone.regex' => 'Enter an 11-digit Nigerian phone number starting with 0.']);

        $email = strtolower(trim($data['email']));
        $phone = Phone::local($data['phone']);
        $companyId = (int) config('rexcredit.company_id');

        $taken = Borrower::withoutGlobalScope(\App\Scopes\CompanyScope::class)->withTrashed()
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->where('email', $email)->orWhere('phone', $phone))
            ->first(['email', 'phone']);

        if ($taken) {
            $field = strtolower((string) $taken->email) === $email ? 'email' : 'phone';
            return back()->withInput()->withErrors([$field => 'An account with this ' . ($field === 'email' ? 'email address' : 'phone number') . ' already exists. Log in instead.']);
        }

        $request->session()->put('portal_register', ['phone' => $phone, 'email' => $email]);
        $verifier->send($email);

        return redirect()->route('portal.register.verify');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        if ($this->registrationDone()) return redirect()->route('portal.dashboard');
        $pending = $request->session()->get('portal_register');
        return $pending ? view('portal.auth.verify', ['email' => $pending['email']]) : redirect()->route('portal.register');
    }

    public function resend(Request $request, ContactVerifier $verifier): RedirectResponse
    {
        if ($pending = $request->session()->get('portal_register')) {
            $verifier->send($pending['email']);
        }
        return back()->with('status', 'A new code is on its way.');
    }

    public function verify(Request $request, ContactVerifier $verifier): RedirectResponse
    {
        $pending = $request->session()->get('portal_register');
        if (! $pending) {
            return redirect()->route('portal.register');
        }

        $code = $request->validate(['code' => 'required|string|max:10'])['code'];
        if (! $verifier->check($pending['email'], $code)) {
            return back()->withErrors(['code' => 'That code is wrong or has expired.']);
        }

        $pending['otp_verified'] = true;
        $request->session()->put('portal_register', $pending);

        return redirect()->route('portal.register.details');
    }

    public function showDetails(Request $request): View|RedirectResponse
    {
        if ($this->registrationDone()) return redirect()->route('portal.dashboard');
        $pending = $request->session()->get('portal_register');
        return ($pending && ($pending['otp_verified'] ?? false))
            ? view('portal.auth.details')
            : redirect()->route('portal.register');
    }

    public function saveDetails(Request $request, RegistrationService $registration): RedirectResponse
    {
        $pending = $request->session()->get('portal_register');
        if (! $pending || ! ($pending['otp_verified'] ?? false)) {
            return redirect()->route('portal.register');
        }

        $data = $request->validate([
            'first_name'   => 'required|string|max:100',
            'last_name'    => 'required|string|max:100',
            'id_type'      => 'required|in:bvn,nin',
            'id_number'    => 'required|digits:11',
            'passcode'     => [
                'required', 'confirmed', 'digits:6',
                function ($attr, $value, $fail) {
                    if (preg_match('/^(\d)\1{5}$/', $value)) {
                        $fail('Passcode cannot be all the same digit.');
                    }
                    if (preg_match('/^(?:0(?=1)|1(?=2)|2(?=3)|3(?=4)|4(?=5)|5(?=6)|6(?=7)|7(?=8)|8(?=9)){5}\d$/', $value)) {
                        $fail('Passcode cannot be a sequential pattern like 123456.');
                    }
                },
            ],
            'referral_code' => 'nullable|string|max:30',
            'terms'         => 'accepted',
        ], [
            'id_type.required'    => 'Please select a means of identification.',
            'id_type.in'          => 'Please select BVN or NIN.',
            'id_number.required'  => 'Please enter your ID number.',
            'id_number.digits'    => 'ID number must be exactly 11 digits.',
            'passcode.digits'     => 'Passcode must be exactly 6 digits.',
            'passcode.confirmed'  => 'Passcode confirmation does not match.',
            'terms.accepted'      => 'You must accept the terms to continue.',
        ]);

        $registrationData = [
            'first_name'    => trim($data['first_name']),
            'last_name'     => trim($data['last_name']),
            'phone'         => $pending['phone'],
            'email'         => $pending['email'],
            'id_type'       => $data['id_type'],
            'id_number'     => $data['id_number'],
            'bvn'           => $data['id_type'] === 'bvn' ? $data['id_number'] : null,
            'password_hash' => Hash::make($data['passcode']),
        ];

        try {
            $result = $registration->register((int) config('rexcredit.company_id'), $registrationData);
        } catch (PortalException $e) {
            return back()->withInput($request->except('passcode', 'passcode_confirmation'))->withErrors([$e->field => $e->getMessage()]);
        }

        $request->session()->forget('portal_register');
        Auth::guard('portal')->login($result['borrower']);
        $request->session()->regenerate();

        return redirect()->route('portal.register.face');
    }

    public function showFace(): View|RedirectResponse
    {
        if ($this->registrationDone()) return redirect()->route('portal.dashboard');
        return view('portal.auth.face');
    }

    public function saveFace(Request $request): RedirectResponse
    {
        // Selfie stored server-side as a KYC photo if provided
        if ($request->filled('photo_data')) {
            try {
                $base64 = preg_replace('/^data:image\/\w+;base64,/', '', $request->input('photo_data'));
                $binary = base64_decode($base64);
                $path   = 'kyc/' . auth()->id() . '/selfie_' . time() . '.jpg';
                \Illuminate\Support\Facades\Storage::put($path, $binary);
                \App\Models\KycDocument::updateOrCreate(
                    ['borrower_id' => auth()->id(), 'document_type' => 'photo', 'business_id' => null],
                    ['file_path' => $path, 'status' => 'pending', 'remarks' => null, 'verified_at' => null],
                );
            } catch (\Throwable) {
                // non-blocking: continue even if storing fails
            }
        }
        return redirect()->route('portal.register.pin');
    }

    public function showPin(): View|RedirectResponse
    {
        if ($this->registrationDone()) return redirect()->route('portal.dashboard');
        return view('portal.auth.register-pin');
    }

    public function savePin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pin'              => 'required|digits:4',
            'pin_confirmation' => 'required|same:pin',
        ], ['pin_confirmation.same' => 'PIN confirmation does not match.']);

        $borrower = auth()->user();

        $borrower->forceFill([
            'pin'         => Hash::make($data['pin']),
            'pin_created' => true,
        ])->save();

        $savings = \App\Models\Savings::where('borrower_id', $borrower->id)
            ->whereNull('business_id')
            ->whereNotNull('account_number')
            ->first();

        return redirect()->route('portal.dashboard')->with('account_created', [
            'name'           => trim($borrower->first_name . ' ' . $borrower->last_name),
            'account_number' => $savings?->account_number,
        ]);
    }

    // ── forgot password / first-time access ──────────────────────────────────

    public function showForgot(): View
    {
        return view('portal.auth.forgot');
    }

    public function sendReset(Request $request, ContactVerifier $verifier): RedirectResponse
    {
        $identifier = strtolower(trim($request->validate(['identifier' => 'required|string|max:150'])['identifier']));
        $isEmail = str_contains($identifier, '@');

        $borrower = Borrower::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', (int) config('rexcredit.company_id'))
            ->where($isEmail ? 'email' : 'phone', $isEmail ? $identifier : Phone::local($identifier))
            ->first();

        // The same answer whether or not the account exists, so this cannot be used to look people up. The code goes
        // to a contact we already hold for this customer, never to one typed here: an email on a loan form proves
        // nothing about who owns the account. An account with no email on file gets an SMS to its phone instead.
        $request->session()->forget('portal_reset');
        if ($borrower && ! in_array($borrower->status, ['inactive', 'blocked'], true)) {
            if (filled($borrower->email)) {
                $key = strtolower($borrower->email);
                $verifier->send($borrower->email);
            } elseif (filled($borrower->phone)) {
                $key = 'phone:' . Phone::local($borrower->phone);
                $code = $verifier->issue($key);
                SmsService::send(Phone::local($borrower->phone), "Your Rex Credit code is {$code}. It expires in " . ContactVerifier::CODE_TTL_MINUTES . ' minutes. If you did not ask for it, ignore this message.');
            }

            if (isset($key)) {
                $request->session()->put('portal_reset', ['borrower_id' => $borrower->id, 'email' => $key]);
            }
        }

        $request->session()->flash('status', 'If an account matches, we sent a 6-digit code to the email address or phone number we hold for it.');

        return redirect()->route('portal.password.reset')->with('status', 'If an account matches, we sent a 6-digit code to its email address.');
    }

    public function showReset(): View
    {
        return view('portal.auth.reset');
    }

    public function reset(Request $request, ContactVerifier $verifier): RedirectResponse
    {
        $data = $request->validate([
            'code'     => 'required|string|max:10',
            'password' => ['required', 'confirmed', 'digits:6'],
        ], [
            'password.required'  => 'The passcode field is required.',
            'password.confirmed' => 'The passcode confirmation does not match.',
            'password.digits'    => 'The passcode must be exactly 6 digits.',
        ]);

        $pending = $request->session()->get('portal_reset');
        if (! $pending || ! $verifier->check($pending['email'], $data['code'])) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Check it, or ask for a new one.']);
        }

        $borrower = Borrower::withoutGlobalScope(CompanyScope::class)->find($pending['borrower_id']);
        if (! $borrower) {
            return redirect()->route('portal.password.forgot');
        }

        $borrower->forceFill([
            'password' => Hash::make($data['password']),
            'password_reset_required' => 0,
            'temp_password_expires_at' => null,
            'email_verified_at' => $borrower->email_verified_at ?: now(),
        ])->save();
        cache()->forget('login_attempts_' . $borrower->id);
        $request->session()->forget('portal_reset');

        return redirect()->route('portal.login')->with('status', 'Your passcode is set. You can log in now.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Exceptions\ApplicantRejected;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Services\PublicLoan\ApplicationReceipt;
use App\Services\PublicLoan\ContactVerifier;
use App\Services\PublicLoan\LoanApplicationFiler;
use App\Services\FileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicLoanController extends Controller
{
    public function publicSector(Request $request): View|RedirectResponse
    {
        if (! app(ContactVerifier::class)->verifiedEmail($request)) {
            return redirect()->route('loans.verify', ['next' => 'public-sector']);
        }

        return view('loans.public-sector');
    }

    public function submitPublicSector(Request $request): RedirectResponse
    {
        if ($blocked = $this->guardSubmission($request, 'public-sector')) {
            return $blocked;
        }

        $request->validate([
            'first_name'          => 'required|string|max:100',
            'middle_name'         => 'nullable|string|max:100',
            'last_name'           => 'required|string|max:100',
            'dob'                 => 'nullable|date',
            'address'             => 'nullable|string|max:255',
            'bvn'                 => 'nullable|string|max:11',
            'nin'                 => 'nullable|string|max:11',
            'phone'               => 'required|string|max:15',
            'email'               => 'required|email|max:255',
            'next_of_kin_name'    => 'nullable|string|max:200',
            'next_of_kin_phone'   => 'nullable|string|max:15',
            'next_of_kin_address' => 'nullable|string|max:255',
            'next_of_kin_email'   => 'nullable|email|max:255',
            'employment_date'     => 'nullable|date',
            'employment_type'     => 'required|string|max:100',
            'employer'            => 'required|string|max:255',
            'ippis'               => 'required|string|max:50',
            'net_pay'             => 'required|numeric|min:0',
            'loan_amount'         => 'required|numeric|min:1000',
            'tenor'               => 'required|integer|min:1|max:60',
            'purpose'             => 'nullable|string|max:255',
            'customer_status'     => 'nullable|string|in:Yes,No',
            'account_number'      => 'required|string|max:10',
            'bank_name'           => 'required|string|max:100',
            'officer_email'       => 'nullable|email|max:255',
            'photo'               => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'id_card'             => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'bank_statement'      => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'payslip'             => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'loan_form'           => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'other_files.*'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        try {
            $app = app(LoanApplicationFiler::class)->filePublicSector($request);
        } catch (ApplicantRejected $rejection) {
            return back()->withInput()->withErrors([$rejection->field => $rejection->getMessage()]);
        }

        return redirect()->route('loans.success', ['type' => 'public-sector'])->with('loan_reference', $app->reference)->with('new_customer', (bool) $app->applicant?->wasRecentlyCreated);
    }

    public function corporate(Request $request): View|RedirectResponse
    {
        if (! app(ContactVerifier::class)->verifiedEmail($request)) {
            return redirect()->route('loans.verify', ['next' => 'corporate']);
        }

        return view('loans.corporate');
    }

    public function submitCorporate(Request $request): RedirectResponse
    {
        if ($blocked = $this->guardSubmission($request, 'corporate')) {
            return $blocked;
        }

        $request->validate([
            'company_name'        => 'required|string|max:255',
            'phone'               => 'required|string|max:15',
            'other_phone'         => 'nullable|string|max:15',
            'email'               => 'required|email|max:255',
            'address'             => 'nullable|string|max:255',
            'state'               => 'nullable|string|max:100',
            'city'                => 'nullable|string|max:100',
            'lga'                 => 'nullable|string|max:100',
            'first_name'          => 'required|string|max:100',
            'last_name'           => 'required|string|max:100',
            'bvn'                 => 'nullable|string|max:11',
            'dob'                 => 'nullable|date',
            'gender'              => 'nullable|string|in:male,female',
            'net_pay'             => 'nullable|numeric|min:0',
            'loan_amount'         => 'required|numeric|min:1000',
            'tenor'               => 'required|integer|min:1|max:60',
            'purpose'             => 'nullable|string|max:255',
            'customer_status'     => 'nullable|string|max:50',
            'bank_name'           => 'required|string|max:100',
            'account_name'        => 'required|string|max:200',
            'account_number'      => 'required|string|max:10',
            'other_files.*'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        try {
            $app = app(LoanApplicationFiler::class)->fileCorporate($request);
        } catch (ApplicantRejected $rejection) {
            return back()->withInput()->withErrors([$rejection->field => $rejection->getMessage()]);
        }

        return redirect()->route('loans.success', ['type' => 'corporate'])->with('loan_reference', $app->reference)->with('new_customer', (bool) $app->applicant?->wasRecentlyCreated);
    }

    public function personal(Request $request): View|RedirectResponse
    {
        if (! app(ContactVerifier::class)->verifiedEmail($request)) {
            return redirect()->route('loans.verify', ['next' => 'personal']);
        }

        return view('loans.personal');
    }

    public function submitPersonal(Request $request): RedirectResponse
    {
        if ($blocked = $this->guardSubmission($request, 'personal')) {
            return $blocked;
        }

        $request->validate([
            'first_name'          => 'required|string|max:100',
            'middle_name'         => 'nullable|string|max:100',
            'last_name'           => 'required|string|max:100',
            'bvn'                 => 'nullable|string|max:11',
            'nin'                 => 'nullable|string|max:11',
            'dob'                 => 'nullable|date',
            'gender'              => 'nullable|string|in:male,female',
            'phone'               => 'required|string|max:15',
            'other_phone'         => 'nullable|string|max:15',
            'email'               => 'required|email|max:255',
            'address'             => 'nullable|string|max:255',
            'state'               => 'nullable|string|max:100',
            'city'                => 'nullable|string|max:100',
            'lga'                 => 'nullable|string|max:100',
            'next_of_kin_name'    => 'nullable|string|max:200',
            'next_of_kin_address' => 'nullable|string|max:255',
            'next_of_kin_phone'   => 'nullable|string|max:15',
            'next_of_kin_relationship' => 'nullable|string|max:50',
            'employment_type'     => 'required|string|max:100',
            'employer'            => 'required|string|max:255',
            'employment_date'     => 'nullable|date',
            'net_pay'             => 'required|numeric|min:0',
            'bank_name'           => 'required|string|max:100',
            'account_name'        => 'nullable|string|max:200',
            'account_number'      => 'required|string|max:10',
            'loan_amount'         => 'required|numeric|min:1000',
            'tenor'               => 'required|integer|min:1|max:60',
            'purpose'             => 'nullable|string|max:255',
            'photo'               => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'payslip'             => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'other_files.*'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        try {
            $app = app(LoanApplicationFiler::class)->filePersonal($request);
        } catch (ApplicantRejected $rejection) {
            return back()->withInput()->withErrors([$rejection->field => $rejection->getMessage()]);
        }

        return redirect()->route('loans.success', ['type' => 'personal'])->with('loan_reference', $app->reference)->with('new_customer', (bool) $app->applicant?->wasRecentlyCreated);
    }

    public function topUp(Request $request): View|RedirectResponse
    {
        if (! app(ContactVerifier::class)->verifiedEmail($request)) {
            return redirect()->route('loans.verify', ['next' => 'top-up']);
        }

        return view('loans.top-up');
    }

    public function submitTopUp(Request $request): RedirectResponse
    {
        if ($blocked = $this->guardSubmission($request, 'top-up')) {
            return $blocked;
        }

        $request->validate([
            'last_name'   => 'required|string|max:100',
            'first_name'  => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'bvn'         => 'nullable|string|max:11',
            'nin'         => 'nullable|string|max:11',
            'client_id'   => 'nullable|string|max:100',
            'loan_type'   => 'required|string|in:Top-up,Renewal',
            'loan_amount' => 'required|numeric|min:1000',
            'tenor'       => 'required|integer|min:1|max:60',
            'email'       => 'required|email|max:255',
            'other_files.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        $eligibility = $this->topUpEligibility((string) $request->email, (string) $request->loan_type);
        if (is_string($eligibility)) {
            return redirect()->back()->withInput()->withErrors(['loan_type' => $eligibility]);
        }

        $uploads = app(FileUploadService::class);

        $app = new LoanApplication();
        $app->loan_type       = $request->loan_type;
        $app->status          = 'pending';
        $app->company_id      = config('rexcredit.company_id');
        $app->customer_status = 'Yes';
        $app->last_name       = $request->last_name;
        $app->first_name      = $request->first_name;
        $app->middle_name     = $request->middle_name;
        $app->bvn             = $request->bvn;
        $app->nin             = $request->nin;
        $app->client_id       = $request->client_id;
        $app->loan_amount     = $request->loan_amount;
        $app->tenor           = $request->tenor;
        $app->email           = $request->email;
        $app->borrower_id     = $eligibility['borrower_id'];
        $app->data            = json_encode(['existing_loan' => $eligibility['loan']]);

        if ($request->hasFile('other_files')) $app->other_files = $this->storeMultiple($request->file('other_files'), $uploads);

        $app->reference = LoanApplication::newReference();
        $app->save();
        app(ApplicationReceipt::class)->send($app);

        return redirect()->route('loans.success', ['type' => 'top-up'])->with('loan_reference', $app->reference);
    }


    // ── contact verification, tracking, and submission guards ────────────────

    public function verifyForm(Request $request): View
    {
        return view('loans.verify', [
            'next' => $this->safeNext($request->query('next')),
            'email' => $request->query('email'),
            'sent' => $request->boolean('sent'),
        ]);
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'next' => 'nullable|string']);

        app(ContactVerifier::class)->send($data['email']);

        return redirect()->route('loans.verify', ['next' => $this->safeNext($data['next'] ?? null), 'email' => $data['email'], 'sent' => 1]);
    }

    public function confirmOtp(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'code' => 'required|string|max:10', 'next' => 'nullable|string']);
        $verifier = app(ContactVerifier::class);

        if (! $verifier->check($data['email'], $data['code'])) {
            return redirect()->route('loans.verify', ['next' => $this->safeNext($data['next'] ?? null), 'email' => $data['email'], 'sent' => 1])
                ->withErrors(['code' => 'That code is wrong or has expired. Check it, or ask for a new one.']);
        }

        $verifier->remember($request, $data['email']);

        return redirect($this->nextPath($this->safeNext($data['next'] ?? null)));
    }

    /**
     * Would these details be refused? Asked as the applicant fills in the form, so they are not sent to log in after
     * writing forty fields. Needs the verified email, answers only ok or the message, and records nothing.
     */
    public function checkContact(Request $request): \Illuminate\Http\JsonResponse
    {
        $email = app(ContactVerifier::class)->verifiedEmail($request);
        if (! $email) {
            return response()->json(['ok' => false, 'message' => 'Please verify your email address first.'], 403);
        }

        $data = $request->validate(['phone' => 'nullable|string|max:20', 'bvn' => 'nullable|string|max:11', 'nin' => 'nullable|string|max:11']);

        try {
            app(\App\Services\PublicLoan\ApplicantResolver::class)->resolve($email, $data['phone'] ?? null, $data['bvn'] ?? null, $data['nin'] ?? null);
        } catch (ApplicantRejected $rejection) {
            return response()->json(['ok' => false, 'field' => $rejection->field, 'message' => $rejection->getMessage(), 'login_url' => route('portal.login')]);
        }

        return response()->json(['ok' => true]);
    }

    public function track(): View
    {
        return view('loans.track', ['application' => null]);
    }

    public function trackLookup(Request $request): View
    {
        $data = $request->validate(['reference' => 'required|string|max:32', 'email' => 'required|email|max:255']);

        $application = LoanApplication::withoutGlobalScopes()
            ->where('reference', strtoupper(trim($data['reference'])))
            ->where('email', strtolower(trim($data['email'])))
            ->first();

        return view('loans.track', [
            'application' => $application,
            'status' => $application ? $this->publicStatus($application->status) : null,
            'notFound' => ! $application,
        ]);
    }

    /** Honeypot, time trap and verified contact. Returns a redirect when the submission must not proceed. */
    private function guardSubmission(Request $request, string $type): ?RedirectResponse
    {
        // Bots fill every field and post instantly; people do neither.
        $loadedAt = (int) $request->input('_loaded_at');
        $tooFast = $loadedAt > 0 && (now()->timestamp - $loadedAt) < 3;
        if (filled($request->input('website')) || $tooFast) {
            return redirect()->route('loans.success', ['type' => $type]); // look successful, file nothing
        }

        $email = app(ContactVerifier::class)->verifiedEmail($request);
        if (! $email) {
            return redirect()->route('loans.verify', ['next' => $type])->withErrors(['email' => 'Please verify your email address first.']);
        }

        // The application is filed under the email that was verified, whatever was typed.
        $request->merge(['email' => $email]);

        return null;
    }

    private function safeNext(?string $next): string
    {
        $allowed = ['public-sector', 'personal', 'corporate', 'top-up', ...array_values(RexcreditFormController::PAGES)];

        return in_array($next, $allowed, true) ? $next : 'personal';
    }

    /** Where a verified applicant goes next: a /loans form, or one of the website's /rexcredit forms. */
    private function nextPath(string $next): string
    {
        $website = array_search($next, RexcreditFormController::PAGES, true);

        return match ($website) {
            // Not '/rexcredit/personal-loan' / '/public-loan' — those routes
            // (RexcreditFormController::showPersonal()/showPublic()) are a "start fresh" entry
            // gate that unconditionally clears loan_verified and bounces back here, which just
            // set it: landing there right after verifying looped forever. The step wizard
            // (showPersonalStep()/showPublicStep()) is what actually checks verifiedEmail().
            'personal' => '/rexcredit/personal-loan/step-one',
            'public-sector' => '/rexcredit/public-loan/step-one',
            'corporate' => '/rexcredit/corporate-loan',
            default => '/loans/' . $next,
        };
    }

    private function publicStatus(?string $status): string
    {
        return match ($status) {
            'approved' => 'Approved. Our team will contact you about disbursement.',
            'rejected' => 'Not approved. Our team will contact you with the reason.',
            'update_required' => 'We need more information from you. Our team will be in touch.',
            'in_progress' => 'Under review by our credit team.',
            default => 'Received. Waiting for review.',
        };
    }

    /**
     * Who may top up or renew. Limits come from config('rexcredit.topup'):
     *  - Top-up: has an open loan, nothing overdue, and has repaid at least the configured share of it.
     *  - Renewal: has no open loan and has had one that is fully paid.
     *
     * @return array{borrower_id:int, loan:array}|string the customer's facts, or the reason they are not eligible
     */
    private function topUpEligibility(string $email, string $kind): array|string
    {
        $borrower = Borrower::withoutGlobalScopes()
            ->where('company_id', config('rexcredit.company_id'))
            ->where('email', $email)
            ->first();
        if (! $borrower) {
            return 'We could not find a Rex Credit customer with this email address. Use the email on your account, or apply for a new loan.';
        }

        $loans = Loan::withoutGlobalScopes()->where('borrower_id', $borrower->id);
        $open = (clone $loans)->where('loan_status_name', 'Open')->orderByDesc('id')->first();

        if ($kind === 'Renewal') {
            if ($open) {
                return 'You still have an open loan. Apply for a top-up, or renew once it is fully paid.';
            }
            $closed = (clone $loans)->where('loan_status_name', 'Fully Paid')->orderByDesc('id')->first();

            return $closed
                ? ['borrower_id' => $borrower->id, 'loan' => ['loan_account_number' => $closed->loan_account_number, 'amount' => (float) $closed->loan_amount, 'status' => 'Fully Paid']]
                : 'We found no completed loan to renew.';
        }

        if (! $open) {
            return 'You have no open loan to top up. Apply for a new loan or a renewal.';
        }

        $arrears = (float) $open->past_due_principal + (float) $open->past_due_interest + (float) $open->loan_arrears;
        if ($arrears > 0 || (int) $open->days_past_due > 0) {
            return 'Your loan has an overdue amount. Please clear it before asking for a top-up.';
        }

        $repaid = $open->loan_amount > 0 ? ((float) $open->paid_principal / (float) $open->loan_amount) * 100 : 0;
        $required = (float) config('rexcredit.topup.min_repaid_percent');
        if ($repaid + 0.0001 < $required) {
            return 'A top-up opens once you have repaid ' . rtrim(rtrim(number_format($required, 1), '0'), '.') . '% of your current loan.';
        }

        return [
            'borrower_id' => $borrower->id,
            'loan' => [
                'loan_account_number' => $open->loan_account_number,
                'amount' => (float) $open->loan_amount,
                'principal_balance' => (float) $open->principal_balance,
                'repaid_percent' => round($repaid, 1),
                'status' => 'Open',
            ],
        ];
    }

    public function success(Request $request): View
    {
        return view('loans.success', ['type' => $request->query('type', 'loan')]);
    }

    private function storeMultiple(array $files, FileUploadService $uploads): string
    {
        return app(LoanApplicationFiler::class)->storeMultiple($files, $uploads);
    }
}

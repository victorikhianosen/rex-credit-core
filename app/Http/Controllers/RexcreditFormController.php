<?php

namespace App\Http\Controllers;

use App\Exceptions\ApplicantRejected;
use App\Services\PublicLoan\ContactVerifier;
use App\Services\PublicLoan\LoanApplicationFiler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The website's quick loan forms (/rexcredit/personal-loan, /public-loan, /corporate-loan).
 *
 * The pages submit by AJAX and read a JSON reply, so these actions keep that contract: the website's own
 * field names and validation in, `{success, application:{reference, loan_type, submission_date}}` out.
 * The fields are then renamed to the names the /loans/* forms use and filed by the same service, so there
 * is one way a public application reaches loan_applications.
 */
class RexcreditFormController extends Controller
{
    private const LABELS = [
        'personal' => 'RexCredit Personal Loan',
        'public-sector' => 'RexCredit Public Sector Loan',
        'corporate' => 'RexCredit Corporate Loan',
    ];

    /** The canonical field a refusal names => what each website form calls it. */
    private const FIELD_NAMES = [
        'personal' => ['phone' => 'mobile'],
        'public-sector' => ['phone' => 'mobile_number'],
        'corporate' => ['phone' => 'official_phone_1', 'bvn' => 'rep_bvn'],
    ];

    /** website page name => the slug the email-verification step sends the applicant back to */
    public const PAGES = [
        'personal' => 'rexcredit-personal-loan',
        'public-sector' => 'rexcredit-public-loan',
        'corporate' => 'rexcredit-corporate-loan',
    ];

    public function showPersonal(Request $request)
    {
        $request->session()->forget(['loan_verified', 'personal_loan_draft']);
        return redirect()->route('loans.verify', ['next' => self::PAGES['personal']]);
    }

    private const STEP_SLUGS = ['step-one', 'step-two', 'step-three', 'step-four', 'step-five', 'step-six'];

    private function stepNumber(string $slug): int
    {
        return (int) array_search($slug, self::STEP_SLUGS) + 1;
    }

    private function nextSlug(string $slug): string
    {
        $n = $this->stepNumber($slug);
        return self::STEP_SLUGS[$n] ?? 'step-six';
    }

    public function showPersonalStep(Request $request, string $step): View|\Illuminate\Http\RedirectResponse
    {
        if (! app(ContactVerifier::class)->verifiedEmail($request)) {
            return redirect()->route('loans.verify', ['next' => self::PAGES['personal']]);
        }
        $n = $this->stepNumber($step);
        if ($n > 1 && ! session()->has('personal_loan_draft')) {
            return redirect()->route('personal-loan.step', 'step-one');
        }

        return view("site.loans.personal.step-{$n}", [
            'step'          => $n,
            'draft'         => session('personal_loan_draft', []),
            'verifiedEmail' => app(ContactVerifier::class)->verifiedEmail($request),
        ]);
    }

    public function savePersonalStep(Request $request, string $step): \Illuminate\Http\RedirectResponse
    {
        if (! app(ContactVerifier::class)->verifiedEmail($request)) {
            return redirect()->route('loans.verify', ['next' => self::PAGES['personal']]);
        }
        $n = $this->stepNumber($step);

        $request->validate($this->personalStepRules($n), $this->personalMessages());

        session(['personal_loan_draft' => array_merge(
            session('personal_loan_draft', []),
            $request->except('_token'),
        )]);

        return redirect()->route('personal-loan.step', $this->nextSlug($step));
    }

    private function personalStepRules(int $step): array
    {
        $all = $this->personalRules();
        $keys = [
            1 => ['title', 'first_name', 'middle_name', 'last_name', 'bvn', 'nin', 'date_of_birth', 'gender', 'mobile', 'other_number', 'social_media', 'email', 'home_address', 'state', 'city', 'lga', 'landmark', 'residential_status', 'living_since', 'living_with', 'means_of_id', 'id_number'],
            2 => ['marital_status', 'number_of_children', 'number_of_dependants'],
            3 => ['kin_full_name', 'kin_phone', 'kin_address', 'kin_relationship'],
            4 => ['educational_status', 'employment_status', 'company_name', 'industry', 'employment_month_year', 'monthly_net_salary', 'monthly_net_expenses', 'salary_pay_dates', 'work_address', 'work_email', 'company_phone', 'colleague_name', 'colleague_phone'],
            5 => ['loan_amount', 'loan_tenure', 'loan_purpose', 'bank_name', 'account_name', 'account_number'],
        ];

        return array_intersect_key($all, array_flip($keys[$step] ?? []));
    }

    private const PUBLIC_STEP_SLUGS = ['step-one', 'step-two', 'step-three', 'step-four', 'step-five'];

    private function publicStepNumber(string $slug): int
    {
        return (int) array_search($slug, self::PUBLIC_STEP_SLUGS) + 1;
    }

    private function publicNextSlug(string $slug): string
    {
        $n = $this->publicStepNumber($slug);
        return self::PUBLIC_STEP_SLUGS[$n] ?? 'step-five';
    }

    public function showPublic(Request $request)
    {
        $request->session()->forget(['loan_verified', 'public_loan_draft']);
        return redirect()->route('loans.verify', ['next' => self::PAGES['public-sector']]);
    }

    public function showPublicStep(Request $request, string $step): \Illuminate\View\View|\Illuminate\Http\RedirectResponse
    {
        if (! app(ContactVerifier::class)->verifiedEmail($request)) {
            return redirect()->route('loans.verify', ['next' => self::PAGES['public-sector']]);
        }
        $n = $this->publicStepNumber($step);
        if ($n > 1 && ! session()->has('public_loan_draft')) {
            return redirect()->route('public-loan.step', 'step-one');
        }

        return view("site.loans.public.step-{$n}", [
            'step'          => $n,
            'draft'         => session('public_loan_draft', []),
            'verifiedEmail' => app(ContactVerifier::class)->verifiedEmail($request),
        ]);
    }

    public function savePublicStep(Request $request, string $step): \Illuminate\Http\RedirectResponse
    {
        if (! app(ContactVerifier::class)->verifiedEmail($request)) {
            return redirect()->route('loans.verify', ['next' => self::PAGES['public-sector']]);
        }
        $n = $this->publicStepNumber($step);

        $request->validate($this->publicStepRules($n));

        session(['public_loan_draft' => array_merge(
            session('public_loan_draft', []),
            $request->except('_token'),
        )]);

        return redirect()->route('public-loan.step', $this->publicNextSlug($step));
    }

    private function publicStepRules(int $step): array
    {
        $all = $this->publicRules();
        $keys = [
            1 => ['title', 'first_name', 'middle_name', 'last_name', 'bvn', 'nin', 'date_of_birth', 'mobile_number', 'email', 'home_address', 'state', 'lga'],
            2 => ['kin_first_name', 'kin_last_name', 'kin_mobile_number', 'kin_email', 'kin_home_address'],
            3 => ['date_of_employment', 'employee_type', 'employer', 'command_unit', 'ippis_number', 'grade_level', 'last_month_net_pay'],
            4 => ['loan_amount_requested', 'loan_tenure_months', 'purpose_of_loan', 'salary_account_number', 'salary_bank'],
        ];

        return array_intersect_key($all, array_flip($keys[$step] ?? []));
    }

    public function showCorporate(Request $request)
    {
        return redirect()->route('portal.login');
    }

    public function storePersonal(Request $request, LoanApplicationFiler $filer): \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse|JsonResponse
    {
        $response = $this->submit($request, 'personal', $this->personalRules(), $this->personalMessages(), $this->personalAfter($request),
            fn (array $v) => $this->personalPayload($v),
            fn (Request $r) => ['photo' => $r->file('passport_photo'), 'payslip' => $r->file('payslip'), 'other_files' => $r->file('additional_documents', [])],
            fn (Request $canonical) => $filer->filePersonal($canonical));

        if (! $request->wantsJson() && $response->getData(true)['success'] ?? false) {
            $app = $response->getData(true)['application'];
            session()->forget('personal_loan_draft');
            return redirect()->route('personal-loan.success')->with('application', $app);
        }

        return $response;
    }

    public function storePublic(Request $request, LoanApplicationFiler $filer): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $response = $this->submit($request, 'public-sector', $this->publicRules(), [], null,
            fn (array $v) => $this->publicPayload($v),
            fn (Request $r) => [
                'photo' => $r->file('passport_photograph'), 'id_card' => $r->file('work_id_card'), 'bank_statement' => $r->file('bank_statement'),
                'payslip' => $r->file('last_payslip'), 'loan_form' => $r->file('signature'), 'other_files' => $r->file('additional_documents', []),
            ],
            fn (Request $canonical) => $filer->filePublicSector($canonical));

        if (! $request->wantsJson() && ($response->getData(true)['success'] ?? false)) {
            $app = $response->getData(true)['application'];
            session()->forget('public_loan_draft');
            return redirect()->route('public-loan.success')->with('application', $app);
        }

        return $response;
    }

    public function storeCorporate(Request $request, LoanApplicationFiler $filer): JsonResponse
    {
        return $this->submit($request, 'corporate', $this->corporateRules(), $this->corporateMessages(), $this->corporateAfter($request),
            fn (array $v) => $this->corporatePayload($v),
            fn (Request $r) => ['other_files' => array_merge([$r->file('cac_documents'), $r->file('representative_id_card')], $r->file('additional_documents', []))],
            fn (Request $canonical) => $filer->fileCorporate($canonical));
    }

    private function show(Request $request, string $type, string $view): View|\Illuminate\Http\RedirectResponse
    {
        if (! app(ContactVerifier::class)->verifiedEmail($request)) {
            return redirect()->route('loans.verify', ['next' => self::PAGES[$type]]);
        }

        return view($view, ['verifiedEmail' => app(ContactVerifier::class)->verifiedEmail($request)]);
    }

    private function submit(Request $request, string $type, array $rules, array $messages, ?callable $after, callable $payload, callable $files, callable $file): JsonResponse
    {
        $email = app(ContactVerifier::class)->verifiedEmail($request);
        if (! $email) {
            return response()->json([
                'success' => false,
                'message' => 'Please verify your email address first.',
                'verify_url' => route('loans.verify', ['next' => self::PAGES[$type]]),
            ], 403);
        }

        $validator = Validator::make($request->all(), $rules, $messages);
        if ($after) {
            $validator->after($after);
        }
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please correct the highlighted fields.',
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        // Blank optional inputs are null, as the framework's middleware makes them on a real request.
        $fields = array_map(fn ($v) => $v === '' ? null : $v, $payload($validator->validated()));
        // The application is filed under the email that was verified, whatever was typed.
        $fields['email'] = $email;

        $uploads = array_filter($files($request), fn ($f) => $f instanceof UploadedFile || (is_array($f) && $f !== []));
        $uploads = array_map(fn ($f) => is_array($f) ? array_values(array_filter($f)) : $f, $uploads);

        try {
            $app = $file(Request::create('/', 'POST', $fields, [], $uploads));
        } catch (ApplicantRejected $rejection) {
            // Named in this form's own field names, so the page jumps to the right step.
            $field = self::FIELD_NAMES[$type][$rejection->field] ?? $rejection->field;

            return response()->json([
                'success' => false,
                'message' => $rejection->getMessage(),
                'errors' => [$field => [$rejection->getMessage()]],
                'login_url' => $rejection->shouldLogIn() ? route('portal.login') : null,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Your application has been received.',
            'new_customer' => (bool) $app->applicant?->wasRecentlyCreated,
            'application' => [
                'reference' => $app->reference,
                'loan_type' => self::LABELS[$type],
                'submission_date' => $app->created_at->format('F j, Y'),
                'status' => 'Pending review',
            ],
        ]);
    }

    private function personalRules(): array
    {
        return [
            // Personal Details
            'title'              => ['nullable', 'string', 'max:20'],
            'first_name'         => ['required', 'regex:/^[a-zA-Z\s\-]+$/', 'max:100'],
            'middle_name'        => ['nullable', 'regex:/^[a-zA-Z\s\-]+$/', 'max:100'],
            'last_name'          => ['required', 'regex:/^[a-zA-Z\s\-]+$/', 'max:100'],
            'bvn'                 => ['required', 'digits:11'],
            'nin'                 => ['required', 'digits:11'],
            'date_of_birth'       => ['required', 'date', 'before:-18 years'],
            'gender'              => ['required', Rule::in(['Male', 'Female'])],
            'mobile'              => ['required', 'digits:11'],
            'other_number'        => ['nullable', 'digits:11'],
            'social_media'        => ['nullable', 'string', 'max:50'],
            'email'               => ['required', 'email', 'max:255'],
            'home_address'        => ['required', 'string', 'max:255'],
            'state'               => ['required', 'string', 'max:100'],
            'city'                => ['required', 'string', 'max:100'],
            'lga'                 => ['required', 'string', 'max:100'],
            'landmark'            => ['nullable', 'string', 'max:150'],
            'residential_status'  => ['required', 'string', 'max:50'],
            'living_since'        => ['nullable', 'date', 'before_or_equal:today'],
            'living_with'         => ['nullable', 'string', 'max:50'],
            'means_of_id'         => ['required', 'string', 'max:100'],
            'id_number'           => ['required', 'string', 'max:50'],

            // Marital Status & Dependants
            'marital_status'         => ['required', Rule::in(['Single', 'Married', 'Divorced', 'Widowed'])],
            'number_of_children'      => ['nullable', 'integer', 'min:0', 'max:30'],
            'number_of_dependants'    => ['nullable', 'integer', 'min:0', 'max:30'],

            // Next of Kin
            'kin_full_name'      => ['required', 'regex:/^[a-zA-Z\s\-]+$/', 'max:150'],
            'kin_phone'           => ['required', 'digits:11'],
            'kin_address'         => ['nullable', 'string', 'max:255'],
            'kin_relationship'    => ['required', 'string', 'max:50'],

            // Educational Status & Employment Details
            'educational_status'  => ['required', 'string', 'max:100'],
            'employment_status'   => ['required', Rule::in(['Salaried', 'Self-Employed', 'Business Owner'])],
            'company_name'        => ['required', 'string', 'max:150'],
            'industry'            => ['required', 'string', 'max:100'],
            'employment_month_year' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'monthly_net_salary'    => ['required', 'numeric', 'min:0'],
            'monthly_net_expenses'  => ['nullable', 'numeric', 'min:0'],
            'salary_pay_dates'      => ['nullable', 'string', 'max:100'],
            'work_address'          => ['nullable', 'string', 'max:255'],
            'work_email'            => ['nullable', 'email', 'max:255'],
            'company_phone'         => ['nullable', 'digits:11'],
            'colleague_name'        => ['nullable', 'regex:/^[a-zA-Z\s\-]+$/', 'max:150'],
            'colleague_phone'       => ['nullable', 'digits:11'],

            // Loan Details
            'loan_amount' => ['required', 'numeric', 'min:10000'],
            'loan_tenure' => ['required', 'integer', 'min:1', 'max:120'],
            'loan_purpose' => ['nullable', 'string', 'max:150'],

            // Disbursement Details
            'bank_name'      => ['required', 'string', 'max:100'],
            'account_name'   => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'digits:10'],

            // Documents
            'passport_photo'         => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'payslip'                 => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'additional_documents'   => ['nullable', 'array'],
            'additional_documents.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],

            'how_did_you_know' => ['nullable', 'string', 'max:50'],
            'confirmed'          => ['accepted'],
        ];
    }

    private function personalPayload(array $validated): array
    {
        return [
                'title'                    => $validated['title'] ?? '',
                'first_name'               => $validated['first_name'],
                'middle_name'              => $validated['middle_name'] ?? '',
                'last_name'                => $validated['last_name'],
                'bvn'                      => $validated['bvn'],
                'nin'                      => $validated['nin'],
                'dob'                      => $validated['date_of_birth'],
                'gender'                   => strtolower($validated['gender']),
                'phone'                    => $validated['mobile'],
                'other_phone'              => $validated['other_number'] ?? '',
                'social_media'             => $validated['social_media'] ?? '',
                'email'                    => $validated['email'],
                'address'                  => $validated['home_address'],
                'state'                    => $validated['state'],
                'city'                     => $validated['city'],
                'lga'                      => $validated['lga'],
                'landmark'                 => $validated['landmark'] ?? '',
                'residential_status'       => $validated['residential_status'],
                'when_moved_in'            => $validated['living_since'] ?? '',
                'living_with'              => $validated['living_with'] ?? '',
                'means_of_id'              => $validated['means_of_id'],
                'id_number'                => $validated['id_number'],
                'marital_status'           => $validated['marital_status'],
                'num_children'             => (string) ($validated['number_of_children'] ?? 0),
                'num_dependants'           => (string) ($validated['number_of_dependants'] ?? 0),

                'next_of_kin_name'         => $validated['kin_full_name'],
                'next_of_kin_address'      => $validated['kin_address'] ?? '',
                'next_of_kin_phone'        => $validated['kin_phone'],
                'next_of_kin_relationship' => $validated['kin_relationship'],

                'education'                => $validated['educational_status'],
                'industry'                 => $validated['industry'],
                'employment_type'          => $validated['employment_status'],
                'employer'                 => $validated['company_name'],
                'employment_date'          => filled($validated['employment_month_year'] ?? null)
                    ? $validated['employment_month_year'] . '-01'
                    : '',
                'net_pay'                  => (string) $validated['monthly_net_salary'],
                'monthly_expenses'         => isset($validated['monthly_net_expenses']) ? (string) $validated['monthly_net_expenses'] : '',
                'salary_pay_dates'         => $validated['salary_pay_dates'] ?? '',
                'work_address'             => $validated['work_address'] ?? '',
                'official_work_email'      => $validated['work_email'] ?? '',
                'company_phone'            => $validated['company_phone'] ?? '',
                'colleague_name'           => $validated['colleague_name'] ?? '',
                'colleague_phone'          => $validated['colleague_phone'] ?? '',

                'loan_amount'              => (string) $validated['loan_amount'],
                'tenor'                    => (string) $validated['loan_tenure'],
                'purpose'                  => $validated['loan_purpose'] ?? '',

                'bank_name'                => $validated['bank_name'],
                'account_name'             => $validated['account_name'],
                'account_number'           => $validated['account_number'],

                'referral_source'          => $validated['how_did_you_know'] ?? '',
        ];
    }

    private function publicRules(): array
    {
        return [
            // Personal Details
            'title'          => ['nullable', 'string', 'max:20'],
            'first_name'     => ['required', 'regex:/^[a-zA-Z\s\-]+$/', 'max:100'],
            'middle_name'    => ['nullable', 'regex:/^[a-zA-Z\s\-]+$/', 'max:100'],
            'last_name'      => ['required', 'regex:/^[a-zA-Z\s\-]+$/', 'max:100'],
            'bvn'            => ['required', 'digits:11'],
            'nin'            => ['required', 'digits:11'],
            'date_of_birth'  => ['required', 'date', 'before:-18 years'],
            'mobile_number'  => ['required', 'digits:11'],
            'email'          => ['required', 'email', 'max:255'],
            'home_address'   => ['required', 'string', 'max:255'],
            'state'          => ['required', 'string', 'max:100'],
            'lga'            => ['required', 'string', 'max:100'],

            // Next of Kin
            'kin_first_name'    => ['required', 'regex:/^[a-zA-Z\s\-]+$/', 'max:100'],
            'kin_last_name'     => ['required', 'regex:/^[a-zA-Z\s\-]+$/', 'max:100'],
            'kin_mobile_number' => ['required', 'digits:11'],
            'kin_email'         => ['required', 'email', 'max:255'],
            'kin_home_address'  => ['required', 'string', 'max:255'],

            // Employment Details
            'date_of_employment' => ['required', 'date', 'before_or_equal:today'],
            'employee_type'      => ['required', 'string', 'max:100'],
            'employer'           => ['required', 'string', 'max:150'],
            'command_unit'       => ['nullable', 'string', 'max:150'],
            'ippis_number'       => ['required', 'string', 'max:50'],
            'grade_level'        => ['required', 'string', 'max:20'],
            'last_month_net_pay' => ['required', 'numeric', 'min:1'],

            // Loan Application Details
            'loan_amount_requested' => ['required', 'numeric', 'min:10000'],
            'loan_tenure_months'    => ['required', 'integer', 'min:1', 'max:120'],
            'purpose_of_loan'       => ['nullable', 'string', 'max:150'],

            // Fund Transfer - Salary Account
            'salary_account_number' => ['required', 'digits:10'],
            'salary_bank'           => ['required', 'string', 'max:100'],

            // Documents
            'passport_photograph' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'work_id_card'         => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'bank_statement'       => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'last_payslip'         => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'signature'            => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'additional_documents'   => ['nullable', 'array'],
            'additional_documents.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],

                'terms_accepted' => ['accepted'],
        ];
    }

    private function publicPayload(array $validated): array
    {
        return [
                'title'               => $validated['title'] ?? '',
                'first_name'          => $validated['first_name'],
                'middle_name'         => $validated['middle_name'] ?? '',
                'last_name'           => $validated['last_name'],
                'dob'                 => $validated['date_of_birth'],
                'address'             => $validated['home_address'],
                'bvn'                 => $validated['bvn'],
                'nin'                 => $validated['nin'],
                'phone'               => $validated['mobile_number'],
                'email'               => $validated['email'],
                'next_of_kin_name'    => trim($validated['kin_first_name'] . ' ' . $validated['kin_last_name']),
                'next_of_kin_phone'   => $validated['kin_mobile_number'],
                'next_of_kin_address' => $validated['kin_home_address'],
                'next_of_kin_email'   => $validated['kin_email'],
                'employment_date'     => $validated['date_of_employment'],
                'employment_type'     => $validated['employee_type'],
                'employer'            => $validated['employer'],
                'ippis'               => $validated['ippis_number'],
                'net_pay'             => (string) $validated['last_month_net_pay'],
                'loan_amount'         => (string) $validated['loan_amount_requested'],
                'tenor'               => (string) $validated['loan_tenure_months'],
                'purpose'             => $validated['purpose_of_loan'] ?? '',
                'customer_status'     => 'No',
                'account_number'      => $validated['salary_account_number'],
                'bank_name'           => $validated['salary_bank'],
                'officer_email'       => (string) config('rexcredit.public_sector_officer_email'),
                'grade_level'         => $validated['grade_level'],
        ];
    }

    private function corporateRules(): array
    {
        return [
            // Company Details
            'company_name'      => ['required', 'string', 'max:150'],
            'company_type'      => ['required', 'string', 'max:100'],
            'rc_number'          => ['required', 'string', 'max:30'],
            'official_phone_1'   => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'official_phone_2'   => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'official_email'     => ['required', 'email', 'max:255'],
            'official_address'   => ['required', 'string', 'max:255'],
            'state'              => ['required', 'string', 'max:100'],
            'city'               => ['required', 'string', 'max:100'],
            'lga'                => ['required', 'string', 'max:100'],
            'address_status'     => ['required', 'string', 'max:50'],
            'years_at_location'  => ['required', 'integer', 'min:0', 'max:200'],
            'industry'           => ['required', 'string', 'max:100'],

            // Representative Details
            'rep_first_name'  => ['required', 'string', 'max:100'],
            'rep_last_name'   => ['required', 'string', 'max:100'],
            'rep_is_director' => ['required', Rule::in(['Yes', 'No'])],
            'rep_bvn'          => ['required', 'digits:11'],
            'rep_date_of_birth' => ['required', 'date', 'before:-18 years'],
            'rep_gender'        => ['required', Rule::in(['Male', 'Female'])],
            'rep_mobile_1'      => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'rep_mobile_2'      => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'rep_state'         => ['required', 'string', 'max:100'],
            'rep_city'          => ['required', 'string', 'max:100'],
            'rep_lga'           => ['required', 'string', 'max:100'],
            'rep_home_address'  => ['required', 'string', 'max:255'],

            // Directors Details
            'director1_name'          => ['required', 'string', 'max:150'],
            'director1_date_of_birth' => ['required', 'date', 'before:-18 years'],
            'director1_phone'          => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'director1_email'          => ['required', 'email', 'max:255'],
            'director1_bvn'            => ['required', 'digits:11'],
            'director1_shares'         => ['required', 'numeric', 'min:0', 'max:100'],

            'director2_name'          => ['nullable', 'string', 'max:150'],
            'director2_date_of_birth' => ['nullable', 'date', 'before:-18 years'],
            'director2_phone'          => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'director2_email'          => ['nullable', 'email', 'max:255'],
            'director2_bvn'            => ['nullable', 'digits:11'],
            'director2_shares'         => ['nullable', 'numeric', 'min:0', 'max:100'],

            'board_resolution_submitted' => ['required', Rule::in(['Yes', 'No'])],

            // Cashflow Breakdown
            'avg_monthly_turnover'  => ['required', 'numeric', 'min:0'],
            'avg_monthly_expenses'  => ['required', 'numeric', 'min:0'],
            'avg_monthly_income'    => ['required', 'numeric', 'min:0'],

            // Loan Details
            'loan_type'               => ['required', 'string', 'max:100'],
            'loan_amount_requested'   => ['required', 'numeric', 'min:10000'],
            'loan_tenure_months'      => ['required', 'integer', 'min:1', 'max:120'],
            'purpose_of_loan'          => ['nullable', 'string', 'max:150'],

            // Disbursement Details
            'bank_name'      => ['required', 'string', 'max:100'],
            'account_name'   => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'digits:10'],

            // Documents
            'cac_documents'          => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'representative_id_card' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'additional_documents'   => ['nullable', 'array'],
            'additional_documents.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],

            'how_did_you_know' => ['nullable', 'string', 'max:50'],
            'terms_accepted'    => ['accepted'],
        ];
    }

    private function corporatePayload(array $validated): array
    {
        return [
                // Company
                'company_name'      => $validated['company_name'],
                'phone'             => $validated['official_phone_1'],
                'other_phone'       => $validated['official_phone_2'] ?? '',
                'email'             => $validated['official_email'],
                'address'           => $validated['official_address'],
                'state'             => $validated['state'],
                'city'              => $validated['city'],
                'lga'               => $validated['lga'],
                'company_type'      => $validated['company_type'],
                'rc_number'         => $validated['rc_number'],
                'address_status'    => $validated['address_status'],
                'years_at_location' => (string) $validated['years_at_location'],
                'industry'          => $validated['industry'],

                // Representative
                'first_name'        => $validated['rep_first_name'],
                'last_name'         => $validated['rep_last_name'],
                'bvn'               => $validated['rep_bvn'],
                'dob'               => $validated['rep_date_of_birth'],
                'gender'            => strtolower($validated['rep_gender']),
                'is_director'       => $validated['rep_is_director'],
                'rep_home_address'  => $validated['rep_home_address'],
                'rep_state'         => $validated['rep_state'],
                'rep_city'          => $validated['rep_city'],
                'rep_lga'           => $validated['rep_lga'],

                // Loan
                'net_pay'           => (string) $validated['avg_monthly_income'],
                'loan_amount'       => (string) $validated['loan_amount_requested'],
                'tenor'             => (string) $validated['loan_tenure_months'],
                'purpose'           => $validated['purpose_of_loan'] ?? '',
                'customer_status'   => 'New',

                // Disbursement
                'bank_name'         => $validated['bank_name'],
                'account_name'      => $validated['account_name'],
                'account_number'    => $validated['account_number'],

                // Cashflow / misc
                'board_resolution'  => $validated['board_resolution_submitted'] === 'Yes' ? 'Attached' : 'Not Attached',
                'monthly_turnover'  => (string) $validated['avg_monthly_turnover'],
                'monthly_expenses'  => (string) $validated['avg_monthly_expenses'],
                'referral_source'   => $validated['how_did_you_know'] ?? '',

                // Directors
                'dir1_name'   => $validated['director1_name'],
                'dir1_dob'    => $validated['director1_date_of_birth'],
                'dir1_phone'  => $validated['director1_phone'],
                'dir1_email'  => $validated['director1_email'],
                'dir1_bvn'    => $validated['director1_bvn'],
                'dir1_shares' => (string) $validated['director1_shares'],
                'dir2_name'   => $validated['director2_name'] ?? '',
                'dir2_dob'    => $validated['director2_date_of_birth'] ?? '',
                'dir2_phone'  => $validated['director2_phone'] ?? '',
                'dir2_email'  => $validated['director2_email'] ?? '',
                'dir2_bvn'    => $validated['director2_bvn'] ?? '',
                'dir2_shares' => isset($validated['director2_shares']) ? (string) $validated['director2_shares'] : '',
        ];
    }

    private function personalMessages(): array
    {
        return ['date_of_birth.before' => 'You must be at least 18 years old.'];
    }

    private function personalAfter(Request $request): callable
    {
        return function ($validator) use ($request) {
            $workVerificationFields = ['work_email', 'company_phone', 'colleague_name', 'colleague_phone'];
            if (! collect($workVerificationFields)->contains(fn ($field) => filled($request->input($field)))) {
                $validator->errors()->add('work_email', 'Please fill at least one work verification field.');
            }
        };
    }

    private function corporateMessages(): array
    {
        return [
            'rep_date_of_birth.before' => 'The representative must be at least 18 years old.',
            'director1_date_of_birth.before' => 'Director I must be at least 18 years old.',
            'director2_date_of_birth.before' => 'Director II must be at least 18 years old.',
        ];
    }

    private function corporateAfter(Request $request): callable
    {
        return function ($validator) use ($request) {
            $totalShares = (float) $request->input('director1_shares', 0) + (float) $request->input('director2_shares', 0);
            if ($totalShares < 70) {
                $validator->errors()->add('director1_shares', 'Total director shares must be at least 70%.');
            }
        };
    }
}

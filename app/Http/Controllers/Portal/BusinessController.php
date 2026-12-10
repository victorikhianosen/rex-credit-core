<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\PortalException;
use App\Http\Controllers\Controller;
use App\Models\BusinessApplication;
use App\Models\Director;
use App\Models\KycDocument;
use App\Services\FileUploadService;
use App\Services\Portal\BusinessProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The customer's businesses: add one, send its documents and directors, open its account. */
class BusinessController extends Controller
{
    /**
     * Business types whose onboarding spec collects every required document
     * on the single create page (store()) instead of the usual separate
     * upload step on the show page. Keyed by type, valued by the document
     * types (BusinessProfileService::DOCUMENTS keys) sent as files there.
     */
    private const ONE_PAGE_DOCUMENTS = [
        'Not Registered' => ['utility_bill', 'valid_id'],
        'Business Name' => ['cac_certificate', 'business_name_application', 'utility_bill'],
        'Cooperative' => ['cac_certificate', 'utility_bill', 'board_resolution'],
        'Limited Liability' => ['cac_certificate', 'form_c02', 'form_c07', 'utility_bill', 'board_resolution'],
    ];

    private const ONBOARDING_DRAFT = 'portal.business_onboarding.';
    private const DIRECTORS_DRAFT = 'portal.business_onboarding_directors.';

    /** Business types with the two-page onboarding (details, then documents), keyed by URL slug. */
    private const ONBOARDING = [
        'not-registered' => [
            'type' => 'Not Registered',
            'title' => 'Not Registered Business',
            'requirements' => [
                ['Business Name', 'Provide your business trading name.'],
                ['Valid ID of Business Owner', "Voter ID, Passport, National ID or Driver's License."],
                ['Utility Bill', 'Must not be more than 3 months old.'],
            ],
            'phone_pattern' => '0\d{10}',
            'phone_title' => 'Enter an 11-digit phone number starting with 0',
            'step_two_title' => 'Not Registered Requirements',
            'step_two_subtitle' => 'Provide the documents required for your business type.',
            'registration' => false,
            'documents' => [
                'utility_bill' => ['Upload Utility Bill', true],
                'valid_id' => ['Upload Valid ID', true],
            ],
        ],
        'business-name' => [
            'type' => 'Business Name',
            'title' => 'Registered Business — Documents',
            'requirements' => [
                ['Business Name', 'Registered trading name of your business.'],
                ['CAC Certificate', 'Certificate of registration from CAC.'],
                ['Business Name Application', 'Your business name application from the CAC portal.'],
                ['Utility Bill', 'Must not be more than 3 months old.'],
            ],
            'phone_pattern' => '0\d{10}',
            'phone_title' => 'Enter an 11-digit phone number starting with 0',
            'step_two_title' => 'Business Name Registration Details',
            'step_two_subtitle' => 'Provide your business registration and contact information.',
            'registration' => true,
            'documents' => [
                'cac_certificate' => ['Upload CAC Certificate', true],
                'business_name_application' => ['Upload Business Name Application', true],
                'utility_bill' => ['Upload Utility Bill', true],
            ],
        ],
        'cooperative' => [
            'type' => 'Cooperative',
            'title' => 'Cooperative — Documents',
            'requirements' => [
                ['CAC Certificate of Registration', 'Cooperative registration certificate from CAC.'],
                ['Utility Bill', 'Must not be more than 3 months old.'],
                ['Board Resolution', 'Resolution authorising the account opening.'],
            ],
            'phone_pattern' => '0\d{10}',
            'phone_title' => 'Enter an 11-digit phone number starting with 0',
            'step_two_title' => 'Business Details & Documents',
            'step_two_subtitle' => 'Upload and manage your official company documents to unlock full access to Rex Business Banking.',
            'registration' => true,
            'sample_resolution' => true,
            'documents' => [
                'cac_certificate' => ['Upload CAC Certificate', true],
                'utility_bill' => ['Upload Utility Bill', false],
                'board_resolution' => ['Upload Board Resolution', true],
            ],
        ],
        'limited-liability' => [
            'type' => 'Limited Liability',
            'title' => 'Limited Liability — Documents',
            'steps' => 4,
            'requirements' => [
                ['CAC Certificate', 'Certificate of Incorporation from CAC.'],
                ['Form CO2 or Status Report', 'Allotment of shares, or your current Application Status Report.'],
                ['Form CO7 or MEMART', 'Particulars of directors, or Memorandum & Articles of Association.'],
                ['Utility Bill', 'Must not be more than 3 months old.'],
                ['Board Resolution', 'Resolution authorising the account opening.'],
                ["Directors' Information & Valid ID", 'Valid ID for each director (at least two directors).'],
            ],
            'phone_pattern' => '0\d{10}',
            'phone_title' => 'Enter an 11-digit phone number starting with 0',
            'step_two_title' => 'Business Documents',
            'step_two_subtitle' => 'Upload your official company documents to unlock full access to Rex Business Banking.',
            'registration' => true,
            'sample_resolution' => true,
            'documents' => [
                'cac_certificate' => ['CAC Certificate', true],
                'form_c02' => ['Form CO2 or Status Report', true],
                'form_c07' => ['Form CO7 or Memart', true],
                'utility_bill' => ['Utility Bill', true],
                'board_resolution' => ['Board Resolution', true],
            ],
        ],
    ];

    public function __construct(private BusinessProfileService $businesses) {}

    public function index(): View
    {
        $all = BusinessApplication::where('borrower_id', auth()->id())->latest('id')->get();
        $businesses = $all->where('status', '!=', 'draft')->values();
        $drafts = $all->where('status', 'draft')->values();

        $companyId = auth()->user()->company_id;

        return view('portal.businesses.index', [
            'businesses' => $businesses,
            'drafts' => $drafts,
            'draftSlugs' => $drafts->mapWithKeys(fn ($b) => [$b->id => Str::slug($b->business_type)]),
            'wallets' => $businesses->mapWithKeys(fn ($b) => [$b->id => $this->businesses->wallet($b)]),
            'canAdd' => true,
            'types' => BusinessProfileService::TYPES,
            'requirementsByType' => collect(BusinessProfileService::TYPES)
                ->mapWithKeys(fn ($type) => [$type => $this->businesses->requirementLabelsFor($type, $companyId)]),
        ]);
    }

    public function create(Request $request, ?string $type = null): View|RedirectResponse
    {
        $companyId = auth()->user()->company_id;
        // /businesses/create/{type} uses a URL slug (e.g. "not-registered");
        // /businesses/new?type=... (still used by the picker cards' fallback)
        // passes the exact type string.
        $type = $type ? $this->typeFromSlug($type) : $request->query('type');
        $business = new BusinessApplication();
        if (in_array($type, BusinessProfileService::TYPES, true)) {
            $business->business_type = $type;
        }

        if ($type && isset(self::ONBOARDING[Str::slug($type)])) {
            return redirect()->route('portal.businesses.onboarding.step-one', Str::slug($type));
        }

        return view('portal.businesses.form', [
            'business' => $business,
            'types' => BusinessProfileService::TYPES,
            'requirementsByType' => collect(BusinessProfileService::TYPES)
                ->mapWithKeys(fn ($t) => [$t => $this->businesses->requirementLabelsFor($t, $companyId)]),
        ]);
    }

    /** Onboarding step 1 of 2: the business details, kept in the session until the documents arrive. */
    public function onboardingStepOne(string $slug): View
    {
        $flow = self::ONBOARDING[$slug];
        $this->resumeDraftIntoSession($slug, $flow);

        return view('portal.businesses.onboarding', [
            'slug' => $slug,
            'flow' => $flow,
            'step' => 1,
            'saved' => session(self::ONBOARDING_DRAFT . $slug, []),
        ]);
    }

    /**
     * "Continue setup" from the businesses list lands here — not on step one. A customer who
     * skipped at the documents step already finished every step before that one, so sending
     * them back to business details just makes them click through pages they already filled in.
     * Instead: repopulate the session from the draft (same as onboardingStepOne() does), then
     * jump straight to whichever step the draft's onboarding_step says was last reached.
     */
    public function continueSetup(string $slug): RedirectResponse
    {
        $flow = self::ONBOARDING[$slug];
        $draft = $this->resumeDraftIntoSession($slug, $flow);
        $multi = ($flow['steps'] ?? 2) > 2;

        // A draft saved before 'city' was persisted (or any other step-one field that's
        // missing) can never get past step two's required-field validation, since step two
        // has no way to re-collect step-one fields — send it back to step one instead of
        // trapping the customer in an unrecoverable "field is required" loop.
        $saved = session(self::ONBOARDING_DRAFT . $slug, []);
        $missingStepOne = empty($saved['city']) || empty($saved['business_address']) || empty($saved['state']) || empty($saved['lga']);

        $route = $missingStepOne ? 'portal.businesses.onboarding.step-one' : match ($draft?->onboarding_step) {
            'registration' => 'portal.businesses.onboarding.step-two',
            'directors' => 'portal.businesses.onboarding.directors',
            'documents' => $multi ? 'portal.businesses.onboarding.documents' : 'portal.businesses.onboarding.step-two',
            default => 'portal.businesses.onboarding.step-one',
        };

        return redirect()->route($route, $slug);
    }

    /**
     * Repopulates the session from an existing draft (business details, registration fields,
     * directors) so every onboarding step behaves exactly as if the customer never left.
     * Returns the draft, if one exists, so callers can also read its onboarding_step.
     */
    private function resumeDraftIntoSession(string $slug, array $flow): ?BusinessApplication
    {
        $draft = $this->businesses->findDraft(auth()->user(), $flow['type']);
        if (! $draft) {
            return null;
        }

        if (! session(self::ONBOARDING_DRAFT . $slug)) {
            session([self::ONBOARDING_DRAFT . $slug => $draft->only([
                'business_name', 'nature_of_business', 'industry', 'business_address', 'website',
                'tax_id', 'years_in_business', 'business_phone', 'city', 'state', 'lga',
                'years_at_office_location', 'cac_regno', 'date_of_incorporation',
            ])]);
        }

        if (! session(self::DIRECTORS_DRAFT . $slug)) {
            $directors = $draft->directors()->get()->map(fn ($d) => [
                'first_name' => $d->first_name, 'last_name' => $d->last_name, 'email' => $d->email,
                'phone' => $d->phone, 'bvn' => $d->bvn, 'nin' => $d->nin, 'shares_held' => $d->shares_held,
                'dob' => $d->dob, 'gender' => $d->gender, 'nationality' => $d->nationality, 'address' => $d->address,
                'valid_id_type' => $d->valid_id_type, 'valid_id_file' => $d->valid_id_file,
                '_file_name' => $d->valid_id_file ? basename($d->valid_id_file) : null,
            ])->values()->all();
            if (! empty($directors)) {
                session([self::DIRECTORS_DRAFT . $slug => $directors]);
            }
        }

        return $draft;
    }

    public function saveOnboardingStepOne(Request $request, string $slug): RedirectResponse
    {
        $flow = self::ONBOARDING[$slug];
        $data = $request->validate([
            'business_name' => 'required|string|max:255',
            'nature_of_business' => 'required|string|max:255',
            'industry' => ['required', Rule::in(BusinessProfileService::INDUSTRIES)],
            'business_address' => 'required|string|max:255',
            'website' => 'nullable|url|max:255',
            'tax_id' => ['nullable', 'alpha_num', 'max:13'],
            'years_in_business' => 'required|integer|min:0|max:100',
            'business_phone' => ['required', 'regex:/^' . $flow['phone_pattern'] . '$/'],
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'lga' => 'required|string|max:100',
            'years_at_office_location' => 'nullable|integer|min:0|max:100',
        ], ['business_phone.regex' => $flow['phone_title'] . '.']);

        // Merge, don't replace — a prior visit to the documents screen (filling cac_regno/
        // date_of_incorporation, or uploading a file) may have already added fields to this
        // draft that aren't part of step one's own form; overwriting the whole session blob
        // here would silently throw those away every time step one is saved again.
        $existing = session(self::ONBOARDING_DRAFT . $slug, []);
        session([self::ONBOARDING_DRAFT . $slug => array_merge($existing, $data)]);

        return redirect()->route('portal.businesses.onboarding.step-two', $slug);
    }

    /** Step 2 of 2: the documents. Posts to store() together with the step 1 details. */
    public function onboardingStepTwo(string $slug): View|RedirectResponse
    {
        $flow = self::ONBOARDING[$slug];
        $saved = session(self::ONBOARDING_DRAFT . $slug);
        if (! $saved) {
            return redirect()->route('portal.businesses.onboarding.step-one', $slug);
        }

        $draft = $this->businesses->findDraft(auth()->user(), $flow['type']);

        return view('portal.businesses.onboarding', [
            'slug' => $slug,
            'flow' => $flow,
            'step' => 2,
            'screen' => ($flow['steps'] ?? 2) > 2 ? 'registration' : 'documents',
            'saved' => $saved,
            'existingDocs' => $draft ? $draft->kycDocuments()->pluck('id', 'document_type')->toArray() : [],
        ]);
    }

    /** Four-step onboarding (Limited Liability), step 2: the registration details. */
    public function saveOnboardingRegistration(Request $request, string $slug): RedirectResponse
    {
        $saved = session(self::ONBOARDING_DRAFT . $slug);
        if (! $saved) {
            return redirect()->route('portal.businesses.onboarding.step-one', $slug);
        }

        $data = $request->validate([
            'cac_regno' => 'required|digits:8',
            'date_of_incorporation' => 'required|date|before_or_equal:today',
            'tax_id' => ['nullable', 'alpha_num', 'max:13'],
        ]);

        session([self::ONBOARDING_DRAFT . $slug => array_merge($saved, $data)]);

        return redirect()->route('portal.businesses.onboarding.directors', $slug);
    }

    /** Step 3: the directors, kept in the session (their IDs already uploaded) until the business is created. */
    public function onboardingDirectors(string $slug): View|RedirectResponse
    {
        $saved = session(self::ONBOARDING_DRAFT . $slug);
        if (empty($saved['cac_regno'])) {
            return redirect()->route('portal.businesses.onboarding.step-' . ($saved ? 'two' : 'one'), $slug);
        }

        return view('portal.businesses.onboarding', [
            'slug' => $slug,
            'flow' => self::ONBOARDING[$slug],
            'step' => 3,
            'screen' => 'directors',
            'saved' => $saved,
            'directors' => session(self::DIRECTORS_DRAFT . $slug, []),
        ]);
    }

    public function saveOnboardingDirector(Request $request, string $slug, FileUploadService $uploads): RedirectResponse
    {
        $directors = session(self::DIRECTORS_DRAFT . $slug, []);
        $index = $request->input('index');
        $index = is_numeric($index) && isset($directors[(int) $index]) ? (int) $index : null;

        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'phone' => ['required', 'regex:/^0\d{10}$/'],
            'bvn' => 'required|digits:11',
            'nin' => 'required|digits:11',
            'shares_held' => 'required|numeric|min:1|max:100',
            'dob' => 'required|date|before:-18 years',
            'gender' => 'required|in:male,female',
            'nationality' => 'required|string|max:100',
            'address' => 'required|string|max:150',
            'valid_id_type' => 'nullable|in:national_id,international_passport,drivers_license,voters_card',
            'valid_id_file' => [$index === null ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'nin.digits' => 'NIN must be exactly 11 digits.',
            'bvn.digits' => 'BVN must be exactly 11 digits.',
            'phone.regex' => 'Enter an 11-digit phone number starting with 0.',
            'dob.before' => 'A director must be at least 18 years old.',
            'valid_id_file.required' => 'Upload an ID for this director.',
        ]);

        foreach ($directors as $i => $other) {
            if ($i !== $index && strcasecmp($other['email'], $data['email']) === 0) {
                return back()->withInput($request->except('valid_id_file'))->withErrors(['email' => 'Another director already uses this email address.']);
            }
        }

        if ($request->hasFile('valid_id_file')) {
            $data['valid_id_file'] = $uploads->store($request->file('valid_id_file'), 'directors/pending/' . auth()->id());
            $data['_file_name'] = $request->file('valid_id_file')->getClientOriginalName();
        } else {
            $data['valid_id_file'] = $directors[$index]['valid_id_file'];
            $data['_file_name'] = $directors[$index]['_file_name'] ?? null;
        }

        if ($index === null) {
            $directors[] = $data;
        } else {
            $directors[$index] = $data;
        }
        session([self::DIRECTORS_DRAFT . $slug => array_values($directors)]);

        return redirect()->route('portal.businesses.onboarding.directors', $slug)->with('director_saved', true);
    }

    public function removeOnboardingDirector(string $slug, int $index): RedirectResponse
    {
        $directors = session(self::DIRECTORS_DRAFT . $slug, []);
        unset($directors[$index]);
        session([self::DIRECTORS_DRAFT . $slug => array_values($directors)]);

        return redirect()->route('portal.businesses.onboarding.directors', $slug);
    }

    public function proceedOnboardingDirectors(string $slug): RedirectResponse
    {
        if (count(session(self::DIRECTORS_DRAFT . $slug, [])) < 2) {
            return back()->withErrors(['directors' => 'Please add at least two directors before you proceed.']);
        }

        return redirect()->route('portal.businesses.onboarding.documents', $slug);
    }

    /** Step 4: the company documents. */
    public function onboardingDocuments(string $slug): View|RedirectResponse
    {
        if (count(session(self::DIRECTORS_DRAFT . $slug, [])) < 2) {
            return redirect()->route('portal.businesses.onboarding.directors', $slug);
        }

        $flow = self::ONBOARDING[$slug];
        $draft = $this->businesses->findDraft(auth()->user(), $flow['type']);

        return view('portal.businesses.onboarding', [
            'slug' => $slug,
            'flow' => $flow,
            'step' => 4,
            'screen' => 'documents',
            'saved' => session(self::ONBOARDING_DRAFT . $slug, []),
            'existingDocs' => $draft ? $draft->kycDocuments()->pluck('id', 'document_type')->toArray() : [],
        ]);
    }

    /** Creates the business from the saved steps, sends its documents and directors, and opens the account. */
    public function finishOnboarding(Request $request, string $slug, FileUploadService $uploads): RedirectResponse
    {
        $flow = self::ONBOARDING[$slug];
        $saved = session(self::ONBOARDING_DRAFT . $slug);
        $directors = session(self::DIRECTORS_DRAFT . $slug, []);
        if (empty($saved['cac_regno']) || count($directors) < 2) {
            return redirect()->route('portal.businesses.onboarding.directors', $slug);
        }

        $rules = [];
        foreach ($flow['documents'] as $field => [, $required]) {
            $rules[$field] = [$required ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];
        }
        $request->validate($rules);

        try {
            $business = $this->businesses->create(auth()->user(), $saved + ['business_type' => $flow['type']]);
        } catch (PortalException $e) {
            return back()->withErrors([$e->field => $e->getMessage()]);
        }

        foreach (array_keys($flow['documents']) as $field) {
            if ($request->hasFile($field)) {
                $path = $uploads->store($request->file($field), "kyc/{$business->borrower_id}/business_{$business->id}");
                $this->businesses->uploadDocument($business, $field, $path);
            }
        }
        foreach ($directors as $director) {
            unset($director['_file_name']);
            $this->businesses->addDirector($business, $director);
        }
        session()->forget([self::ONBOARDING_DRAFT . $slug, self::DIRECTORS_DRAFT . $slug]);

        $result = $this->businesses->openAccount(auth()->user(), $business);
        $accountNumber = $result['ok'] ? $result['savings']?->account_number : null;

        return redirect()->route('portal.businesses.show', $business->id)
            ->with('status', $result['ok'] ? 'Business added. Your account is open: ' . $accountNumber : 'Business added. ' . $result['message'])
            ->with('account_opened', $accountNumber);
    }

    /**
     * Persists whatever has been entered on the documents screen so far — registration fields,
     * any document actually chosen, and any directors already added — against a draft
     * BusinessApplication (creating it if needed), WITHOUT creating the account. Shared by
     * "Skip" and "← Back to business details": both need the same save, they just differ in
     * where they send the customer afterward and whether the session draft is cleared.
     */
    private function persistStepTwoProgress(Request $request, string $slug, FileUploadService $uploads): ?BusinessApplication
    {
        $flow = self::ONBOARDING[$slug];
        $saved = session(self::ONBOARDING_DRAFT . $slug, []);
        if (empty($saved)) {
            return null;
        }

        $extra = $request->only(['cac_regno', 'date_of_incorporation']);
        $extra = array_filter($extra, fn ($v) => $v !== null && $v !== '');

        $business = $this->businesses->saveDraft(auth()->user(), $flow['type'], array_merge($saved, $extra), 'documents');

        foreach (array_keys($flow['documents']) as $field) {
            if ($request->hasFile($field)) {
                $path = $uploads->store($request->file($field), "kyc/{$business->borrower_id}/business_{$business->id}");
                $this->businesses->uploadDocument($business, $field, $path);
            }
        }

        $directors = session(self::DIRECTORS_DRAFT . $slug, []);
        foreach ($directors as $director) {
            unset($director['_file_name']);
            $this->businesses->addDirector($business, $director);
        }

        // Keep cac_regno/date_of_incorporation in session too — not just on the draft row — so
        // this same screen still shows them immediately on return within this session, without
        // needing a DB round trip via findDraft().
        session([self::ONBOARDING_DRAFT . $slug => array_merge($saved, $extra)]);

        return $business;
    }

    /**
     * "← Back to business details" on the documents screen, for the single-page types (not
     * registration=true && multi, which has its own dedicated save step). A plain link here
     * would lose whatever was just typed on this page — including any files already chosen,
     * which a plain GET can never carry — so this submits the same form first and saves
     * everything exactly like Skip does, just without clearing the session or leaving the flow.
     */
    public function saveStepTwoBack(Request $request, string $slug, FileUploadService $uploads): RedirectResponse
    {
        $this->persistStepTwoProgress($request, $slug, $uploads);

        return redirect()->route('portal.businesses.onboarding.step-one', $slug);
    }

    /** "Don't have access to documents now? Skip" — on the documents screen, for every business type. */
    public function skipDocuments(Request $request, string $slug, FileUploadService $uploads): RedirectResponse
    {
        $business = $this->persistStepTwoProgress($request, $slug, $uploads);
        if (! $business) {
            return redirect()->route('portal.businesses.onboarding.step-one', $slug);
        }

        session()->forget([self::ONBOARDING_DRAFT . $slug, self::DIRECTORS_DRAFT . $slug]);

        return redirect()->route('portal.businesses.index')
            ->with('status', "Progress saved. You can finish setting up \"{$business->business_name}\" anytime — look for \"Continue setup\".");
    }

    public function store(Request $request, FileUploadService $uploads): RedirectResponse
    {
        $data = $this->validated($request);
        $documentTypes = self::ONE_PAGE_DOCUMENTS[$data['business_type']] ?? [];
        $directorsData = $data['directors'] ?? [];
        foreach ($documentTypes as $documentType) {
            unset($data[$documentType]);
        }
        unset($data['directors']);

        try {
            $business = $this->businesses->create(auth()->user(), $data);
        } catch (PortalException $e) {
            return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
        }

        session()->forget(self::ONBOARDING_DRAFT . Str::slug($business->business_type));

        // These types collect every required document on this same page
        // instead of a separate upload step; other types still send
        // documents from the show page.
        foreach ($documentTypes as $documentType) {
            if ($request->hasFile($documentType)) {
                $path = $uploads->store($request->file($documentType), "kyc/{$business->borrower_id}/business_{$business->id}");
                $this->businesses->uploadDocument($business, $documentType, $path);
            }
        }

        // Limited Liability collects its directors on this same page too.
        foreach ($directorsData as $index => $directorData) {
            $file = $request->file("directors.{$index}.valid_id_file");
            if ($file) {
                $directorData['valid_id_file'] = $uploads->store($file, "directors/{$business->id}");
            }
            $this->businesses->addDirector($business, $directorData);
        }

        $status = 'Business added.';
        $accountNumber = null;
        // Every required document (and director, where applicable) was just
        // sent above, so the checklist is already complete — open the
        // account immediately instead of making the customer click
        // "Open business account" too.
        if (array_key_exists($business->business_type, self::ONE_PAGE_DOCUMENTS)) {
            $result = $this->businesses->openAccount(auth()->user(), $business);
            if ($result['ok']) {
                $accountNumber = $result['savings']?->account_number;
                $status = 'Business added. Your account is open: ' . $accountNumber;
            } else {
                $status = 'Business added. ' . $result['message'];
            }
        }

        return redirect()->route('portal.businesses.show', $business->id)
            ->with('status', $status)
            ->with('account_opened', $accountNumber);
    }

    public function edit(int $id): View|RedirectResponse
    {
        try {
            $business = $this->businesses->mine(auth()->user(), $id);
        } catch (PortalException $e) {
            return redirect()->route('portal.businesses.index')->withErrors([$e->field => $e->getMessage()]);
        }

        if (! $this->businesses->editable($business)) {
            return redirect()->route('portal.businesses.show', $id)->withErrors(['business' => 'This business can no longer be edited because it has an account.']);
        }

        return view('portal.businesses.form', ['business' => $business, 'types' => BusinessProfileService::TYPES]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        try {
            $business = $this->businesses->mine(auth()->user(), $id);
            $data = $this->validated($request, $business);
            unset($data['utility_bill'], $data['valid_id']);
            $this->businesses->update($business, $data);
        } catch (PortalException $e) {
            return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
        }

        return redirect()->route('portal.businesses.show', $id)->with('status', 'Business details saved.');
    }

    public function show(int $id, FileUploadService $uploads): View|RedirectResponse
    {
        try {
            $business = $this->businesses->mine(auth()->user(), $id);
        } catch (PortalException $e) {
            return redirect()->route('portal.businesses.index')->withErrors([$e->field => $e->getMessage()]);
        }

        return view('portal.businesses.show', [
            'business' => $business,
            'wallet' => $this->businesses->wallet($business),
            'requirements' => $this->businesses->requirements($business),
            'documents' => KycDocument::where('business_id', $business->id)->get()->keyBy('document_type'),
            'documentTypes' => BusinessProfileService::DOCUMENTS,
            'directors' => Director::where('business_application_id', $business->id)->get(),
            'editable' => $this->businesses->editable($business),
        ]);
    }

    /** Show the person who registered/owns the business in the profile settings flow. */
    public function representative(int $id): View|RedirectResponse
    {
        try {
            $business = $this->businesses->mine(auth()->user(), $id);
        } catch (PortalException $e) {
            return redirect()->route('portal.businesses.index')->withErrors([$e->field => $e->getMessage()]);
        }

        return view('portal.businesses.representative', [
            'business' => $business,
            'representative' => $business->borrower,
            'directors' => Director::where('business_application_id', $business->id)->get(),
        ]);
    }

    public function uploadDocument(Request $request, int $id, FileUploadService $uploads): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'document_type' => ['required', Rule::in(array_keys(BusinessProfileService::DOCUMENTS))],
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        try {
            $business = $this->businesses->mine(auth()->user(), $id);
        } catch (PortalException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : redirect()->route('portal.businesses.index')->withErrors([$e->field => $e->getMessage()]);
        }

        $existing = KycDocument::where('business_id', $business->id)->where('document_type', $data['document_type'])->first();
        if ($existing?->isVerified()) {
            $message = 'This document is already verified and can no longer be replaced.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['file' => $message]);
        }

        $path = $uploads->store($request->file('file'), "kyc/{$business->borrower_id}/business_{$business->id}");
        $this->businesses->uploadDocument($business, $data['document_type'], $path);

        if ($request->expectsJson()) {
            $doc = KycDocument::where('business_id', $business->id)->where('document_type', $data['document_type'])->first();

            return response()->json([
                'message' => 'Document received.',
                'status' => $doc?->status,
                'view_url' => $doc ? $uploads->displayUrl($doc->file_path) : null,
                'all_done' => collect($this->businesses->requirements($business))->every(fn ($r) => $r['done']),
            ]);
        }

        return back()->with('status', 'Document received.');
    }

    public function addDirector(Request $request, int $id, FileUploadService $uploads): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'phone' => ['required', 'regex:/^(?:\+?234|0)\d{10}$/'],
            'bvn' => 'required|digits:11',
            'nin' => 'required|digits:11',
            'shares_held' => 'required|numeric|min:1|max:100',
            // Spec marks ID card type optional (no required indicator); the actual
            // file upload is still required for a new director, enforced below.
            'valid_id_type' => 'nullable|in:national_id,international_passport,drivers_license,voters_card',
            'valid_id_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'dob' => 'required|date|before:-18 years',
            'gender' => 'required|in:male,female',
            'address' => 'required|string|max:100',
            'nationality' => 'required|string|max:100',
        ], [
            'phone.regex' => 'Enter an 11-digit Nigerian phone number starting with 0.',
            'nin.digits' => 'Enter an 11-digit NIN.',
        ]);

        try {
            $business = $this->businesses->mine(auth()->user(), $id);
            $isNew = ! Director::where('business_application_id', $business->id)->where('email', $data['email'])->exists();
            if ($request->hasFile('valid_id_file')) {
                $data['valid_id_file'] = $uploads->store($request->file('valid_id_file'), "directors/{$business->id}");
            } elseif ($isNew) {
                return back()->withErrors(['valid_id_file' => 'The ID file is required.'])->withInput();
            } else {
                unset($data['valid_id_file']);
            }
            $this->businesses->addDirector($business, $data);
        } catch (PortalException $e) {
            return back()->withErrors([$e->field => $e->getMessage()]);
        }

        return back()->with('status', 'Director saved.');
    }

    public function openAccount(int $id): RedirectResponse
    {
        try {
            $business = $this->businesses->mine(auth()->user(), $id);
        } catch (PortalException $e) {
            return redirect()->route('portal.businesses.index')->withErrors([$e->field => $e->getMessage()]);
        }

        $result = $this->businesses->openAccount(auth()->user(), $business);

        return $result['ok']
            ? back()->with('status', 'Your business account is open: ' . $result['savings']?->account_number)
            : back()->withErrors(['account' => $result['message']]);
    }

    private function typeFromSlug(string $slug): ?string
    {
        foreach (BusinessProfileService::TYPES as $type) {
            if (\Illuminate\Support\Str::slug($type) === $slug) {
                return $type;
            }
        }

        return null;
    }

    private function validated(Request $request, ?BusinessApplication $business = null): array
    {
        // "Not Registered", "Business Name", "Cooperative" and "Limited
        // Liability" each have their own required set (see their onboarding
        // specs); every other business type keeps its existing nullable
        // fields, enforced instead per-type via BusinessProfileService::requirements().
        $type = $request->input('business_type');
        $notRegistered = $type === 'Not Registered';
        $businessName = $type === 'Business Name';
        $cooperative = $type === 'Cooperative';
        $limitedLiability = $type === 'Limited Liability';
        $onePage = $notRegistered || $businessName || $cooperative || $limitedLiability;
        $registeredType = $businessName || $cooperative || $limitedLiability;
        // All these specs share the same required Step 1 fields.
        $req = fn (string $nullableRule) => $onePage ? str_replace('nullable', 'required', $nullableRule) : $nullableRule;
        $onCreate = fn (string $rule) => ! $business ? $rule : 'nullable';

        $rules = [
            'business_name' => 'required|string|max:255',
            'business_type' => ['required', Rule::in(BusinessProfileService::TYPES)],
            'industry' => $onePage ? ['required', Rule::in(BusinessProfileService::INDUSTRIES)] : 'nullable|string|max:150',
            'nature_of_business' => $req('nullable|string|max:255'),
            'business_address' => $req('nullable|string|max:255'),
            'city' => $req('nullable|string|max:100'),
            'state' => $req('nullable|string|max:100'),
            'lga' => $req('nullable|string|max:100'),
            // Business Name's, Cooperative's and Limited Liability's specs
            // require the stricter "must start with 0" form; other types keep
            // accepting the +234 prefix they already allowed.
            'business_phone' => [$onePage ? 'required' : 'nullable', $registeredType ? 'regex:/^0\d{10}$/' : 'regex:/^(?:\+?234|0)\d{10}$/'],
            'cac_regno' => [$registeredType ? 'required' : 'nullable', 'digits:8'],
            'date_of_incorporation' => [$registeredType ? 'required' : 'nullable', 'date', 'before_or_equal:today'],
            'years_in_business' => $req('nullable|integer|min:0|max:100'),
            'years_at_office_location' => 'nullable|integer|min:0|max:100',
            'tax_id' => ['nullable', 'alpha_num', 'max:13'],
            'website' => 'nullable|url|max:255',
            // Only required when creating (not $business) — on edit the files
            // were already sent, possibly already verified, from the show page.
            // Cooperative's utility bill is optional per its spec, unlike the other two.
            'utility_bill' => [$onCreate(($notRegistered || $businessName || $limitedLiability) ? 'required' : 'nullable'), 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'valid_id' => [$onCreate($notRegistered ? 'required' : 'nullable'), 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'cac_certificate' => [$onCreate(($businessName || $cooperative || $limitedLiability) ? 'required' : 'nullable'), 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'business_name_application' => [$onCreate($businessName ? 'required' : 'nullable'), 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'board_resolution' => [$onCreate(($cooperative || $limitedLiability) ? 'required' : 'nullable'), 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'form_c02' => [$onCreate($limitedLiability ? 'required' : 'nullable'), 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'form_c07' => [$onCreate($limitedLiability ? 'required' : 'nullable'), 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];

        if ($limitedLiability && ! $business) {
            $rules['directors'] = 'required|array|min:2';
            $rules['directors.*.first_name'] = 'required|string|max:100';
            $rules['directors.*.last_name'] = 'required|string|max:100';
            $rules['directors.*.email'] = 'required|email|max:100';
            $rules['directors.*.phone'] = ['required', 'regex:/^(?:\+?234|0)\d{10}$/'];
            $rules['directors.*.bvn'] = 'required|digits:11';
            $rules['directors.*.nin'] = 'required|digits:11';
            $rules['directors.*.shares_held'] = 'required|numeric|min:1|max:100';
            $rules['directors.*.dob'] = 'required|date|before:-18 years';
            $rules['directors.*.gender'] = 'required|in:male,female';
            $rules['directors.*.nationality'] = 'required|string|max:100';
            $rules['directors.*.address'] = 'required|string|max:150';
            $rules['directors.*.valid_id_type'] = 'nullable|in:national_id,international_passport,drivers_license,voters_card';
            $rules['directors.*.valid_id_file'] = 'required|file|mimes:jpg,jpeg,png,pdf|max:2048';
        }

        return $request->validate($rules, [
            'business_phone.regex' => 'Enter an 11-digit Nigerian phone number starting with 0.',
            'tax_id.alpha_num' => 'Tax ID must contain only letters and numbers.', 'tax_id.max' => 'Tax ID must be at most 13 characters.',
            'directors.required' => 'At least two directors must be added.',
            'directors.min' => 'At least two directors must be added.',
            'directors.*.nin.digits' => 'Each director needs an 11-digit NIN.',
            'directors.*.bvn.digits' => 'Each director needs an 11-digit BVN.',
            'directors.*.phone.regex' => 'Enter an 11-digit Nigerian phone number starting with 0.',
            'directors.*.valid_id_file.required' => 'Each director needs an uploaded ID.',
        ]);
    }
}

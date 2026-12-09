<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\PortalException;
use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanFile;
use App\Services\Baas\BaasGateway;
use App\Services\FileUploadService;
use App\Services\Portal\BusinessLoanService;
use App\Services\Portal\PortalAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/** Business loan applications: start one, answer it section by section, send it, follow it. */
class ApplicationController extends Controller
{
    public function __construct(private BusinessLoanService $loans) {}

    /** Session key tracking which draft (if any) "Previous"/section navigation should resume for this loan type. */
    private function draftSessionKey(string $type): string
    {
        return "portal.applications.current_draft.$type";
    }

    public function index(): View
    {
        $applications = LoanApplication::where('borrower_id', auth()->id())
            ->whereIn('loan_type', array_keys(BusinessLoanService::TYPES))
            ->latest('id')
            ->get();

        $continueUrls = $applications->mapWithKeys(function ($app) {
            if ($app->status !== 'draft') {
                return [$app->id => null];
            }
            try {
                $form = $this->loans->form($app->loan_type);
                $sections = $this->loans->sections($form);
                $progress = $this->loans->progress($app);
                $sectionKeys = array_keys($sections);
                $firstIncomplete = collect($progress)->search(fn ($s) => ! $s['complete']);
                if ($firstIncomplete === false) {
                    $step = count($sectionKeys) + 1;
                } else {
                    $step = array_search($firstIncomplete, $sectionKeys, true);
                    $step = ($step !== false ? $step : 0) + 2;
                }
            } catch (\Throwable) {
                $step = 2;
            }
            return [$app->id => route('portal.applications.section', [$app->loan_type, $this->stepToWord($step)], ['resume' => $app->id])];
        });

        return view('portal.applications.index', [
            'applications' => $applications,
            'types' => BusinessLoanService::TYPES,
            'continueUrls' => $continueUrls,
        ]);
    }

    public function choose(): RedirectResponse
    {
        return redirect()->route('portal.applications.index');
    }

    /**
     * Debug page for "This loan is not open for applications yet": shows, for the logged-in
     * borrower, their company_id and whether each loan type has an active form schema and a
     * matching LoanProduct — the two things BusinessLoanService::form()/product() require.
     * Deliberately plain-text so it's safe to screenshot and send over.
     */
    public function diagnose(): \Illuminate\Http\Response
    {
        $borrower = auth()->user();
        $lines = ["borrower_id: {$borrower->id}", "company_id: {$borrower->company_id}", ''];

        foreach (BusinessLoanService::TYPES as $type => $label) {
            $formOk = false;
            $formError = null;
            try {
                $this->loans->form($type);
                $formOk = true;
            } catch (\Throwable $e) {
                $formError = $e->getMessage();
            }

            $product = $this->loans->product($borrower, $type);

            $lines[] = "{$type} ({$label}):";
            $lines[] = '  form_schema: ' . ($formOk ? 'OK' : "MISSING ({$formError})");
            $lines[] = '  loan_product: ' . ($product ? "OK (#{$product->id}, \"{$product->loan_product_name}\", company_id={$product->company_id})" : 'MISSING — no LoanProduct for company_id ' . $borrower->company_id . ' slugs to "' . $type . '"');
            $lines[] = '';
        }

        return response(implode("\n", $lines))->header('Content-Type', 'text/plain');
    }

    public function nameEnquiry(Request $request, BaasGateway $baas): JsonResponse
    {
        $data = $request->validate([
            'account_number' => 'required|digits:10',
            'bank_code'      => 'required|string|max:20',
        ]);

        try {
            $result = $baas->nameEnquiry($data['account_number'], $data['bank_code']);
            if (empty($result['account_name'])) {
                return response()->json(['message' => 'Account not found. Check the number and try again.'], 422);
            }
            return response()->json(['account_name' => $result['account_name']]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Could not verify account. Please try again.'], 422);
        }
    }

    private const STEP_WORDS = ['one','two','three','four','five','six','seven','eight','nine','ten'];

    private function stepToWord(int $n): string
    {
        return self::STEP_WORDS[$n - 1] ?? (string) $n;
    }

    private function wordToStep(string $word): int
    {
        $i = array_search($word, self::STEP_WORDS, true);
        return $i !== false ? $i + 1 : 1;
    }

    /** @deprecated handled by stepShow */
    public function create(string $type): RedirectResponse
    {
        return redirect()->route('portal.applications.section', [$type, $this->stepToWord(1)]);
    }

    public function quote(Request $request): JsonResponse
    {
        $data = Validator::make($request->query(), [
            'loan_type' => 'required|string',
            'loan_amount' => 'required|numeric|min:1000',
            'tenor' => 'required|string|max:30',
        ])->validate();

        try {
            $quote = $this->loans->quote(auth()->user(), $data['loan_type'], (float) $data['loan_amount'], $this->loans->tenorMonths($data['tenor']));
        } catch (PortalException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($quote);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $data = $request->validate([
            'loan_amount' => 'required|numeric|min:1000|max:999999999',
            'tenor' => 'required|string|max:30',
            'purpose' => 'required|string|max:255',
            'savings_id' => 'required|integer',
        ]);
        $data['loan_type'] = $type;

        try {
            $application = $this->loans->start(auth()->user(), $data);
        } catch (PortalException $e) {
            return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
        }

        return redirect()->route('portal.applications.section', [$type, $this->stepToWord(2)])
            ->with('status', 'Application started. Complete each section.');
    }

    public function show(int $id): View|RedirectResponse
    {
        try {
            $application = $this->loans->mine(auth()->user(), $id);
        } catch (PortalException $e) {
            return redirect()->route('portal.applications.index')->withErrors([$e->field => $e->getMessage()]);
        }

        try {
            $form = $this->loans->form($application->loan_type);
            $sections = $this->loans->sections($form);
        } catch (\Throwable) {
            $sections = [];
            $form = null;
        }

        return view('portal.applications.show', [
            'application' => $application,
            'label' => BusinessLoanService::TYPES[$application->loan_type] ?? ucwords(str_replace('_', ' ', $application->loan_type)),
            'progress' => $this->loans->progress($application),
            'editable' => in_array($application->status, ['draft', 'update_required'], true),
            'files' => LoanFile::where('loan_id', $application->id)->get()->keyBy('field_key'),
            'timeline' => $this->timeline($application),
            'sections' => $sections,
            'fileKey' => fn (string $section, string $name) => $form ? $this->loans->fileKey($form, $section, $name) : $name,
        ]);
    }

    public function stepShow(string $type, string $step, FileUploadService $uploads, Request $request): View|RedirectResponse
    {
        $borrower = auth()->user();
        $step = $this->wordToStep($step);

        // Landing on step 1 is always a blank application UNLESS the link explicitly says which
        // draft to resume (?resume=id, e.g. the "Previous" link from step 2, or the applications
        // table's "Continue" link). A bare/direct visit to step 1 (no resume param) must never
        // silently reuse whatever draft id happens to still be sitting in the session from an
        // earlier, unrelated visit — that was the cause of "it prefills with old data" even after
        // ?new=1 was added to every button, because a dangling session pointer survives beyond the
        // single click that set it.
        if ($step === 1 && ! $request->filled('resume')) {
            session()->forget($this->draftSessionKey($type));
        }

        // Explicit "Continue"/"Previous" on a specific draft must point the session at THAT draft,
        // not leave whatever stale id was already there from an earlier visit.
        if ($request->filled('resume')) {
            $resumeId = (int) $request->input('resume');
            $owned = LoanApplication::where('id', $resumeId)
                ->where('borrower_id', $borrower->id)
                ->where('loan_type', $type)
                ->whereIn('status', ['draft', 'update_required'])
                ->exists();
            if ($owned) {
                session([$this->draftSessionKey($type) => $resumeId]);
            }
        }

        // Step 1: show the loan basics form
        if ($step === 1) {
            try {
                $form = $this->loans->form($type);
                $product = $this->loans->product($borrower, $type);
                if (! $product) {
                    throw new PortalException('This loan is not open for applications yet.', 'loan_type');
                }
            } catch (PortalException $e) {
                return redirect()->route('portal.applications.index')->withErrors([$e->field => $e->getMessage()]);
            }

            $wallets = $this->loans->wallets($borrower);
            if ($wallets->isEmpty()) {
                return redirect()->route('portal.profile.show')->withErrors(['wallet' => 'Open your wallet first: verify your BVN on this page.']);
            }

            $createView = 'portal.applications.' . $type . '.step-one';
            $createView = view()->exists($createView) ? $createView : 'portal.applications.create';

            // Only populated when this request explicitly resumed a draft via ?resume=id above
            // (which also set the session pointer) — a bare visit to step 1 cleared it instead,
            // so $existing is null and the form is blank.
            $existing = null;
            if ($draftId = session($this->draftSessionKey($type))) {
                $existing = LoanApplication::where('id', $draftId)
                    ->where('borrower_id', $borrower->id)
                    ->where('loan_type', $type)
                    ->whereIn('status', ['draft', 'update_required'])
                    ->first();
            }

            return view($createView, [
                'type' => $type,
                'label' => BusinessLoanService::TYPES[$type] ?? ucwords(str_replace('_', ' ', $type)),
                'tenors' => $this->loans->tenorChoices($form),
                'wallets' => $wallets,
                'minimum' => (float) config('loans.min_start_balance', 5000),
                'product' => $product,
                'sectionLabels' => collect($this->loans->sections($form))->map(fn ($s) => $s['label'])->values()->toArray(),
                'existing' => $existing,
            ]);
        }

        // Steps 2+: section forms. Prefer the session-tracked draft (set when step 1 was
        // submitted) over "latest draft row", since a borrower can now have more than one draft
        // of the same type — falling back to latest only covers a direct link with no session.
        $application = null;
        if ($draftId = session($this->draftSessionKey($type))) {
            $application = LoanApplication::where('id', $draftId)
                ->where('borrower_id', $borrower->id)
                ->where('loan_type', $type)
                ->whereIn('status', ['draft', 'update_required'])
                ->first();
        }
        $application ??= LoanApplication::where('borrower_id', $borrower->id)
            ->where('loan_type', $type)
            ->whereIn('status', ['draft', 'update_required'])
            ->latest('id')
            ->first();

        if (! $application) {
            return redirect()->route('portal.applications.section', [$type, $this->stepToWord(1)]);
        }

        try {
            $form = $this->loans->form($type);
            $sections = $this->loans->sections($form);
        } catch (PortalException $e) {
            return redirect()->route('portal.applications.index')->withErrors([$e->field => $e->getMessage()]);
        }

        $sectionKeys = array_keys($sections);
        $sectionIndex = $step - 2;
        abort_unless(isset($sectionKeys[$sectionIndex]), 404);
        $section = $sectionKeys[$sectionIndex];

        $stepWords = ['one','two','three','four','five','six','seven','eight','nine','ten'];
        $stepWord = $stepWords[$step - 1] ?? (string) $step;
        $sectionView = 'portal.applications.' . $type . '.step-' . $stepWord;
        $sectionView = view()->exists($sectionView) ? $sectionView : 'portal.applications.section';

        $viewData = [
            'application' => $application,
            'section' => $sections[$section],
            'answers' => (array) (($application->data ?: [])[$section] ?? []),
            'files' => LoanFile::where('loan_id', $application->id)->get()->keyBy('field_key'),
            'fileKey' => fn (string $name) => $this->loans->fileKey($form, $section, $name),
            'fileUrl' => fn (?string $path) => $path ? $uploads->displayUrl($path) : null,
            'fileExists' => function (string $name) use ($application, $form, $section) {
                $paths = LoanFile::where('loan_id', $application->id)->pluck('file', 'field_key');

                return $this->loans->resolveExistingFileKey($paths, $section, $name, $this->loans->fileKey($form, $section, $name)) !== null;
            },
            'label' => BusinessLoanService::TYPES[$type] ?? ucwords(str_replace('_', ' ', $type)),
            'progress' => $this->loans->progress($application),
            'currentStep' => $step,
            'loanType' => $type,
        ];

        // Pass bank list to views that need name enquiry (financial_info / mbs section)
        if (isset($sections[$section]['grouped'])) {
            try {
                $baas = app(BaasGateway::class);
                $viewData['bankList'] = collect($baas->banks())->sortBy('name')->values()->all();
            } catch (\Throwable) {
                $viewData['bankList'] = [];
            }
        }

        return view($sectionView, $viewData);
    }

    public function stepSave(Request $request, string $type, string $step): RedirectResponse
    {
        $borrower = auth()->user();
        $step = $this->wordToStep($step);

        // Step 1: create the application
        if ($step === 1) {
            $data = $request->validate([
                'loan_amount' => 'required|numeric|min:1000|max:999999999',
                'tenor' => 'required|string|max:30',
                'purpose' => 'required|string|max:255',
                'savings_id' => 'required|integer',
            ]);
            $data['loan_type'] = $type;
            $data['application_id'] = session($this->draftSessionKey($type));

            try {
                $application = $this->loans->start($borrower, $data);
            } catch (PortalException $e) {
                return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
            }

            session([$this->draftSessionKey($type) => $application->id]);

            return redirect()->route('portal.applications.section', [$type, $this->stepToWord(2)])
                ->with('status', 'Application started. Complete each section.');
        }

        // Steps 2+: save section. Same session-tracked-draft preference as stepShow().
        $application = null;
        if ($draftId = session($this->draftSessionKey($type))) {
            $application = LoanApplication::where('id', $draftId)
                ->where('borrower_id', $borrower->id)
                ->where('loan_type', $type)
                ->whereIn('status', ['draft', 'update_required'])
                ->first();
        }
        $application ??= LoanApplication::where('borrower_id', $borrower->id)
            ->where('loan_type', $type)
            ->whereIn('status', ['draft', 'update_required'])
            ->latest('id')
            ->first();

        if (! $application) {
            return redirect()->route('portal.applications.section', [$type, $this->stepToWord(1)]);
        }

        try {
            $form = $this->loans->form($type);
            $sections = $this->loans->sections($form);
        } catch (PortalException $e) {
            return back()->withErrors([$e->field => $e->getMessage()]);
        }

        $sectionKeys = array_keys($sections);
        $sectionIndex = $step - 2;
        abort_unless(isset($sectionKeys[$sectionIndex]), 404);
        $section = $sectionKeys[$sectionIndex];

        try {
            $this->loans->saveSection($application, $section, $request->except(['_token']), array_filter($request->allFiles(), fn ($f) => $f !== null && ! is_array($f)));
        } catch (PortalException $e) {
            return back()->withInput($request->except('mbs_pin', 'mbs_token'))->withErrors([$e->field => $e->getMessage()]);
        }

        $application->refresh();

        // Advance to the next section in sequence; fall through to submit only when on the last section.
        $nextSectionIndex = $sectionIndex + 1;
        if (isset($sectionKeys[$nextSectionIndex])) {
            $nextStep = $nextSectionIndex + 2;
            return redirect()->route('portal.applications.section', [$type, $this->stepToWord($nextStep)])
                ->with('status', 'Section saved.');
        }

        // All sections complete — auto-submit
        try {
            $this->loans->submit($application);
        } catch (PortalException $e) {
            return redirect()->route('portal.applications.show', $application->id)
                ->withErrors([$e->field => $e->getMessage()]);
        }

        // Submitted — this draft is done, so it must never be silently resumed by a later
        // "Apply" that forgot to pass ?new=1 (direct link, bookmark, back button, etc).
        if (session($this->draftSessionKey($type)) == $application->id) {
            session()->forget($this->draftSessionKey($type));
        }

        return redirect()->route('portal.applications.show', $application->id)
            ->with('application_submitted', true)
            ->with('status', 'Your application has been sent. Our credit team will review it and you will see updates here.');
    }

    public function submit(int $id): RedirectResponse
    {
        try {
            $this->loans->submit($this->loans->editable(auth()->user(), $id));
        } catch (PortalException $e) {
            return back()->withErrors([$e->field => $e->getMessage()]);
        }

        return redirect()->route('portal.applications.show', $id)
            ->with('application_submitted', true)
            ->with('status', 'Your application has been sent. Our credit team will review it and you will see updates here.');
    }

    public function cancel(int $id): RedirectResponse
    {
        try {
            $this->loans->cancel($this->loans->mine(auth()->user(), $id));
        } catch (PortalException $e) {
            return back()->withErrors([$e->field => $e->getMessage()]);
        }

        return redirect()->route('portal.applications.show', $id)->with('status', 'Application cancelled.');
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            $this->loans->discard($this->loans->mine(auth()->user(), $id));
        } catch (PortalException $e) {
            return back()->withErrors([$e->field => $e->getMessage()]);
        }

        return redirect()->route('portal.applications.index')->with('status', 'Application removed.');
    }

    /** A document the customer sent, served only to them. */
    public function file(int $id, string $fieldKey, FileUploadService $uploads): RedirectResponse
    {
        $application = $this->loans->mine(auth()->user(), $id);
        $file = LoanFile::where('loan_id', $application->id)->where('field_key', $fieldKey)->firstOrFail();

        $url = $uploads->displayUrl($file->file);
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    /** Printable offer letter for an approved application — "Download & Sign Your Offer Letter". */
    public function offerLetter(int $id): View
    {
        $application = $this->loans->mine(auth()->user(), $id);
        abort_unless($application->status === 'approved', 404);

        return view('portal.applications.offer-letter', [
            'application' => $application,
            'borrower' => auth()->user(),
            'label' => BusinessLoanService::TYPES[$application->loan_type] ?? ucwords(str_replace('_', ' ', $application->loan_type)),
        ]);
    }

    /** Printable letter telling the applicant's counterparty Rex is financing the deal. */
    public function letterOfIntroduction(int $id): View
    {
        $application = $this->loans->mine(auth()->user(), $id);
        abort_unless($application->status === 'approved', 404);

        return view('portal.applications.letter-of-introduction', [
            'application' => $application,
            'borrower' => auth()->user(),
            'label' => BusinessLoanService::TYPES[$application->loan_type] ?? ucwords(str_replace('_', ' ', $application->loan_type)),
        ]);
    }

    /** The customer uploads back the signed offer letter / letter of introduction. */
    public function uploadApprovalDocument(Request $request, int $id, string $type, FileUploadService $uploads): RedirectResponse
    {
        $application = $this->loans->mine(auth()->user(), $id);
        abort_unless($application->status === 'approved', 404);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $uploads->store($data['file'], "loan_docs/{$application->id}");

        LoanFile::updateOrCreate(
            ['loan_id' => $application->id, 'field_key' => 'signed_' . $type],
            ['file' => $path, 'company_id' => $application->company_id, 'branch_id' => $application->branch_id],
        );

        return back()->with('status', 'Document uploaded.')->with('open_next_steps', true);
    }

    /** @return array<int, array{label:string,detail:?string,at:?\Illuminate\Support\Carbon}> */
    private function timeline(LoanApplication $application): array
    {
        $rows = [['label' => 'Started', 'detail' => null, 'at' => $application->created_at]];

        if ($application->reference) {
            $rows[] = ['label' => 'Sent for review', 'detail' => 'Reference ' . $application->reference, 'at' => null];
        }
        if ($application->status === 'update_required' && $application->feedback) {
            $rows[] = ['label' => 'We need more from you', 'detail' => $application->feedback, 'at' => $application->updated_at];
        }
        if ($application->status === 'rejected' && $application->rejection_reason) {
            $rows[] = ['label' => 'Not approved', 'detail' => $application->rejection_reason, 'at' => $application->updated_at];
        }
        if ($application->loan_id) {
            $rows[] = ['label' => 'Approved and disbursed', 'detail' => null, 'at' => $application->date_approved];
        }

        return $rows;
    }
}

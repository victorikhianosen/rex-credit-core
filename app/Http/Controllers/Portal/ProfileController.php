<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\PortalException;
use App\Http\Controllers\Controller;
use App\Models\KycDocument;
use App\Models\NextOfKin;
use App\Services\FileUploadService;
use App\Services\Identity\IdentityClaimGuard;
use App\Services\Portal\IdentityVerifier;
use App\Services\Portal\PortalAccountService;
use App\Services\Portal\TierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The customer's KYC: complete the profile for Tier 2, send documents and ask for Tier 3. */
class ProfileController extends Controller
{
    /** Documents the portal accepts, by the checklist field they satisfy. */
    private const DOCUMENTS = ['photo', 'utility_bill', 'proof_of_income', 'employment_letter'];

    public function __construct(private TierService $tiers, private PortalAccountService $accounts) {}

    public function show(): View
    {
        $borrower = auth()->user();
        $routeName = request()->route()->getName();
        $section = match (true) {
            str_ends_with($routeName, '.kin') => 'kin',
            str_ends_with($routeName, '.documents-page') => 'documents',
            str_ends_with($routeName, '.tier3-page') => 'tier3',
            str_ends_with($routeName, '.personal') => 'personal',
            default => 'personal',
        };

        return view('portal.profile', [
            'borrower' => $borrower,
            'savings' => $this->accounts->savingsFor($borrower),
            'tier' => $this->tiers->currentTier($borrower),
            'status' => $this->tiers->status($borrower),
            'nextOfKin' => $borrower->nextOfKin,
            'documents' => KycDocument::where('borrower_id', $borrower->id)->whereNull('business_id')->get()->keyBy('document_type'),
            'pending' => $this->tiers->pendingRequest($borrower),
            'decision' => $this->tiers->lastDecision($borrower),
            'section' => $section,
        ]);
    }

    public function showDocuments(): View
    {
        return $this->show();
    }

    public function updateDetails(Request $request): RedirectResponse
    {
        $borrower = auth()->user();
        if ($borrower->dob && $borrower->address) {
            return back()->withErrors(['dob' => 'Personal details are locked once saved and cannot be changed.']);
        }

        $data = $request->validate([
            'dob' => 'required|date|before:-18 years',
            'gender' => 'required|in:male,female',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'id_type' => 'required|in:nin,drivers_license,international_passport,voters_card,national_id',
            'id_value' => 'required|string|max:50',
        ], ['dob.before' => 'You must be at least 18 years old.']);

        $borrower->fill($data)->save();

        return $this->saved($borrower, 'Your details are saved.');
    }

    public function updateNextOfKin(Request $request): RedirectResponse
    {
        $borrower = auth()->user();
        if ($borrower->nextOfKin) {
            return back()->withErrors(['first_name' => 'Next of kin details are locked once saved and cannot be changed.']);
        }

        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'relationship' => 'required|string|max:50',
            'phone' => ['required', 'regex:/^(?:\+?234|0)\d{10}$/'],
            'address' => 'nullable|string|max:255',
        ], ['phone.regex' => 'Enter an 11-digit Nigerian phone number starting with 0.']);

        NextOfKin::updateOrCreate(
            ['borrower_id' => $borrower->id],
            $data + ['company_id' => $borrower->company_id, 'branch_id' => $borrower->branch_id],
        );

        return $this->saved($borrower, 'Your next of kin is saved.');
    }

    public function uploadDocument(Request $request, FileUploadService $uploads): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'document_type' => ['required', Rule::in(self::DOCUMENTS)],
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $borrower = auth()->user();
        if ($this->tiers->currentTier($borrower) >= 3) {
            $message = 'Your documents are locked now that you have reached Tier 3.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['file' => $message]);
        }

        $existing = KycDocument::where('borrower_id', $borrower->id)->whereNull('business_id')
            ->where('document_type', $data['document_type'])->first();
        if ($existing?->isVerified()) {
            $message = 'This document is already verified and can no longer be replaced.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['file' => $message]);
        }

        $path = $uploads->store($request->file('file'), "kyc/{$borrower->id}");

        // A document already sent is replaced and goes back to pending, as in the mobile app.
        KycDocument::updateOrCreate(
            ['borrower_id' => $borrower->id, 'document_type' => $data['document_type'], 'business_id' => null],
            ['file_path' => $path, 'status' => 'pending', 'remarks' => null, 'verified_at' => null],
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Document received.']);
        }

        return $this->saved($borrower, 'Document received.');
    }

    public function requestTier3(): RedirectResponse
    {
        try {
            $this->tiers->requestTier3(auth()->user());
        } catch (PortalException $e) {
            return back()->withErrors([$e->field => $e->getMessage()]);
        }

        return back()->with('status', 'Your Tier 3 request is with our team. We will update you here once it is reviewed.');
    }

    /** For customers who came in through a loan form: confirm the BVN against their name to open the wallet. */
    public function verifyBvn(Request $request, IdentityVerifier $identity, IdentityClaimGuard $claims): RedirectResponse
    {
        $bvn = $request->validate(['bvn' => 'required|digits:11'])['bvn'];
        $borrower = auth()->user();

        if ($claims->isClaimed((int) $borrower->company_id, 'bvn', $bvn, $borrower->id)) {
            return back()->withErrors(['bvn' => 'This BVN belongs to another account. Please contact support.']);
        }

        $check = $identity->verifyBvn(['firstname' => $borrower->first_name, 'lastname' => $borrower->last_name], $bvn, (int) $borrower->company_id);
        if (! $check['ok']) {
            return back()->withErrors(['bvn' => $check['message'] ?: 'We could not verify this BVN against your name.']);
        }

        $borrower->forceFill(['bvn' => $bvn, 'id_type' => $borrower->id_type ?: 'bvn', 'id_value' => $borrower->id_value ?: $bvn])->save();

        $account = $this->accounts->ensureAccount($borrower);

        return $account['ok']
            ? $this->saved($borrower, 'BVN verified. Your wallet is open at Tier 1.')
            : back()->withErrors(['bvn' => $account['message']]);
    }

    private function saved($borrower, string $message): RedirectResponse
    {
        $borrower->refresh();
        $before = $this->tiers->currentTier($borrower);
        $after = $this->tiers->evaluate($borrower);

        return back()->with('status', $after > $before ? "{$message} You are now at Tier {$after}." : $message);
    }
}

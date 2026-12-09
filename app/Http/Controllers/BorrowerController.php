<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Borrower;
use App\Models\BorrowersGroup;
use App\Models\User;
use App\Models\Branch;
use App\Models\BorrowersGroupMembers;
use App\Models\BusinessApplication;
use App\Models\CustomFieldValue;
use App\Models\LoanApplication;
use App\Models\LoanFile;
use App\Models\KycDocument;
use App\Models\NextOfKin;
use App\Models\BorrowerWorkInfo;
use App\Models\SecurityQuestion;
use App\Models\BorrowerSecurityQuestion;
use App\Models\IdentityVerification;
use App\Models\DeviceChangeOtp;
use App\Models\PasswordResetToken;
use App\Models\LoanOfficer;
use App\Models\LoanProduct;
use App\Models\SavingsProduct;
use App\Models\Role;
use App\Models\Savings;
use App\Models\SavingsSubAccount;
use App\Models\Staff;
use App\Models\Terminal;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\QoreIdVerificationService;
use App\Services\BaasCore\BaasKycProfileService;
use App\Services\CreditAssessmentService;
use App\Services\CreditAi\MemoPipeline;
use App\Services\MyBankStatementService;
use App\Services\BankStatementExtractionService;
use App\Services\FileUploadService;
use App\Services\Notifications\KycNotificationService;

class BorrowerController extends Controller
{
    /** Lowest manually-granted high-value KYC tier — see update_tier(). Keep in sync with rexmobileapp fraud.high_value_tier_exemption.tiers. */
    private const HIGH_VALUE_TIER_MIN = 4;

    function add_borrower(Request $request)
    {

        //wrap everything in a DB transaction
        DB::beginTransaction();

        $borrowerId = $request->query('borrower_id');
        $myuser = auth()->user();

        // The route accepts borrowers_create|borrowers_edit; enforce the specific
        // one for what this request is actually doing — a staffer with only
        // borrowers_edit must not be able to create, and vice versa.
        $staff = $myuser?->staff;
        if (!($staff && $staff->hasPermission($borrowerId ? 'borrowers_edit' : 'borrowers_create'))) {
            DB::rollBack();
            abort(403);
        }

        // borrower_id in the URL means this is strictly an edit — it must never
        // fall through to creating a new record (a stale link, a deleted
        // borrower, a bad id — all a 404, never a silent create).
        $borrower = null;
        if ($borrowerId) {
            $borrower = Borrower::with('customValues')->find($borrowerId);
            if (!$borrower) {
                DB::rollBack();

                return redirect('/borrowers/view_borrowers_branch')->with('error', 'Borrower not found.');
            }
            $url = "/borrowers/add_borrower?borrower_id=$borrowerId";
        } else {
            $url = '/borrowers/add_borrower';
        }


        if ($request->isMethod('post')) {
            $validator = Validator::make($request->all(), [
                'borrower_firstname'  => 'required|string|max:255',
                'borrower_lastname'   => 'required|string|max:255',
                'borrower_address'    => 'required|string|max:500',
                'borrower_mobile'     => 'nullable|digits:11',
                'borrower_dob'        => 'nullable|date',
                'borrower_email'      => 'nullable|email|max:255',
                'nok_email'           => 'nullable|email|max:255',
                'work_annual_income'  => 'nullable|numeric|min:0',
                'utility_bill_date'   => 'nullable|date',
                'permit_issue_date'   => 'nullable|date',
                'permit_expiry_date'  => 'nullable|date',
                'date_id_issued'      => 'nullable|date',
                'id_expiry_date'      => 'nullable|date',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            // Duplicate-existence guard — creation only. Editing an existing
            // borrower ($borrower already resolved above) is never a
            // duplicate-creation event and must never be blocked here, even if
            // some other borrower happens to share a value with this one.
            if (!$borrower) {
                // Match on genuinely unique identifiers only (phone/email/unique_number) —
                // matching on first_name+last_name alone false-positives on any two
                // borrowers who share a common name.
                $uniqueNumber = trim((string) $request->borrower_unique_number);
                $borrowerPhone = trim((string) $request->borrower_mobile);
                $existingBorrower = Borrower::where(function ($query) use ($request, $uniqueNumber, $borrowerPhone) {
                    $query->where(function ($sub) {
                        // Always-false base clause so the chained orWhere()s below are the
                        // only real conditions — keeps the "if non-empty" guards uniform.
                        $sub->whereRaw('1 = 0');
                    });
                    if ($request->borrower_email) {
                        $query->orWhere('email', $request->borrower_email);
                    }
                    if ($borrowerPhone !== '') {
                        $query->orWhere('phone', $borrowerPhone);
                    }
                    if ($uniqueNumber !== '') {
                        $query->orWhere('unique_number', $uniqueNumber);
                    }
                })
                    ->first();

                if ($existingBorrower) {
                    return redirect()->back()->with('error', 'A borrower with the same phone, email, or unique number already exists.')->withInput();
                }
            }

            $post = $borrower ?? new Borrower();

            // --- General Information ---
            $post->first_name    = $request->borrower_firstname ?? '';
            $post->last_name     = $request->borrower_lastname ?? '';
            $post->middle_name   = $request->borrower_middlename ?? '';
            $post->business_name = $request->borrower_business_name ?? '';
            // Assigned once at creation, then frozen — an edit never reassigns it,
            // regardless of what the form posts (a re-enabled/tampered field
            // included, not just the readonly attribute set below in the view).
            if (!$borrower) {
                $post->unique_number = $request->borrower_unique_number;
            }
            $post->title         = $request->borrower_title ?? '';
            $post->gender        = $request->borrower_gender ?? null;
            $post->marital_status = $request->marital_status ?? null;
            // Blank phone must be stored as null, not '' — a unique index on phone would
            // otherwise collide the moment two borrowers both have no phone number.
            $post->phone         = $request->borrower_mobile ?: null;
            // Same reasoning for the auto-generated fallback email: two borrowers sharing a
            // name would otherwise generate the exact same fallback address and collide under
            // a unique index on email — the random suffix keeps the fallback unique per-borrower.
            $post->email         = $request->borrower_email
                ?: (strtolower(($request->borrower_firstname ?? '') . ($request->borrower_lastname ?? '')) . '+' . \Illuminate\Support\Str::random(6) . '@rexafrica.com');
            $post->nin           = $request->borrower_nin ?? '';
            $post->bvn           = $request->borrower_bvn ?? '';
            $post->icad_user_id  = $request->icad_user_id ?? null;
            $post->address       = $request->borrower_address ?? '';
            $post->description   = $request->borrower_landmark ?? '';
            $post->referral_code = $request->borrower_referral_code ?: null;
            $post->district      = $request->borrower_district ?? null;
            $post->state         = $request->borrower_state ?? '';
            $post->lga           = $request->borrower_lga ?? null;

            // --- Personal Information ---
            $post->dob                = $request->borrower_dob ?? '';
            $post->place_of_birth     = $request->place_of_birth ?? null;
            $post->home_town          = $request->home_town ?? null;
            $post->nationality        = $request->nationality ?? null;
            $post->mothers_maiden_name = $request->mothers_maiden_name ?? null;
            $post->mothers_name       = $request->mothers_name ?? null;
            $post->id_type            = $request->id_type ?? null;
            $post->id_value           = $request->id_value ?? null;
            $post->date_id_issued     = $request->date_id_issued ?: null;
            $post->place_id_issued    = $request->place_id_issued ?? null;
            $post->id_expiry_date     = $request->id_expiry_date ?: null;
            $post->id_issuing_authority = $request->id_issuing_authority ?? null;

            // --- Documents ---
            if ($request->passport_photo) {
                $post->passport_photo = $request->passport_photo;
            }
            if ($request->borrower_sign) {
                $post->sign = $request->borrower_sign;
            }

            // --- Foreign National ---
            $post->resident_permit_number = $request->resident_permit_number ?? null;
            $post->permit_issue_date      = $request->permit_issue_date ?: null;
            $post->permit_expiry_date     = $request->permit_expiry_date ?: null;
            $post->is_politically_exposed = $request->boolean('is_politically_exposed', false);

            // --- Account setup ---
            $post->loan_officer_id = $request->loan_officer ?? null;
            $post->customer_type   = 'individual';
            $post->branch_id       = auth()->user()->branch_id;
            $post->company_id      = auth()->user()->company_id;

            if (!$borrower) {
                $post->password = Hash::make($post->phone);
            }

            $post->save();

            // --- Security question ---
            if ($request->security_question_id && $request->security_answer) {
                BorrowerSecurityQuestion::updateOrCreate(
                    ['borrower_id' => $post->id],
                    [
                        'question_id' => $request->security_question_id,
                        'answer_hash' => Hash::make($request->security_answer),
                    ]
                );
            }

            // --- Next of kin ---
            if ($request->nok_first_name || $request->nok_last_name || $request->nok_phone) {
                NextOfKin::updateOrCreate(
                    ['borrower_id' => $post->id],
                    [
                        'company_id'         => auth()->user()->company_id,
                        'branch_id'          => auth()->user()->branch_id,
                        'first_name'         => $request->nok_first_name ?? '',
                        'middle_name'        => $request->nok_middle_name ?? '',
                        'last_name'          => $request->nok_last_name ?? '',
                        'relationship'       => $request->nok_relationship ?? '',
                        'address'            => $request->nok_address ?? '',
                        'phone'              => $request->nok_phone ?? '',
                        'email'              => $request->nok_email ?? '',
                        'spouse_first_name'  => $request->spouse_first_name ?? null,
                        'spouse_middle_name' => $request->spouse_middle_name ?? null,
                        'spouse_surname'     => $request->spouse_surname ?? null,
                    ]
                );
            }

            // --- Work information ---
            BorrowerWorkInfo::updateOrCreate(
                ['borrower_id' => $post->id],
                [
                    'company_id'            => auth()->user()->company_id,
                    'branch_id'             => auth()->user()->branch_id,
                    'occupation'            => $request->work_occupation ?? null,
                    'employer_name'         => $request->work_employer_name ?? null,
                    'employer_address'      => $request->work_employer_address ?? null,
                    'employer_district'     => $request->work_employer_district ?? null,
                    'religion'              => $request->work_religion ?? null,
                    'employer_state'        => $request->work_employer_state ?? null,
                    'employer_lga'          => $request->work_employer_lga ?? null,
                    'business_sector'       => $request->work_business_sector ?? null,
                    'employer_country'      => $request->work_employer_country ?? null,
                    'employer_phone'        => $request->work_employer_phone ?? null,
                    'annual_income'         => $request->work_annual_income ?: null,
                    'bank_name'             => $request->work_bank_name ?? null,
                    'bank_sort_code'        => $request->work_bank_sort_code ?? null,
                    'bank_account_number'   => $request->work_bank_account_number ?? null,
                    'tin'                   => $request->work_tin ?? null,
                ]
            );

            // --- Utility bill KYC document ---
            if ($request->utility_bill_file) {
                $description = json_encode([
                    'name'    => $request->utility_bill_name ?? '',
                    'address' => $request->utility_bill_address ?? '',
                    'date'    => $request->utility_bill_date ?? '',
                ]);
                KycDocument::updateOrCreate(
                    ['borrower_id' => $post->id, 'document_type' => 'utility_bill'],
                    [
                        'file_path'   => $request->utility_bill_file,
                        'filename'    => $request->utility_bill_filename ?? basename($request->utility_bill_file),
                        'description' => $description,
                        'status'      => 'pending',
                    ]
                );
            }

            // --- Link BVN verification record if one was created during this session ---
            if ($request->bvn_verification_id) {
                IdentityVerification::where('id', $request->bvn_verification_id)
                    ->whereNull('borrower_id')
                    ->update(['borrower_id' => $post->id]);
            }

            // --- Custom fields ---
            if ($request->has('custom_fields')) {
                foreach ($request->custom_fields as $fieldId => $value) {
                    CustomFieldValue::updateOrInsert(
                        ['borrower_id' => $post->id, 'custom_fields_id' => $fieldId],
                        ['value' => $value ?? '']
                    );
                }
            }

            DB::commit();

            $msg = $borrower ? __('Borrower updated.') : __('Borrower created.');
            return redirect('/borrowers/view_borrowers_branch')->with('success', $msg);
        }

        $loan_officers = Staff::where('branch_id', auth()->user()->branch_id)->get();
        $savingsProducts = SavingsProduct::get();
        $securityQuestions = SecurityQuestion::where('is_active', true)->get();
        $customFields = DB::table('custom_fields')
            ->where('company_id', auth()->user()->company_id)
            ->where('branch_id', auth()->user()->branch_id)
            ->where('table_name', 'borrowers')
            ->get();

        $existingNok     = $borrower?->nextOfKin;
        $existingWorkInfo = $borrower?->workInfo;
        $existingUtilityBill = $borrower
            ? KycDocument::where('borrower_id', $borrower->id)->where('document_type', 'utility_bill')->first()
            : null;
        $existingSecurityQuestion = $borrower
            ? BorrowerSecurityQuestion::where('borrower_id', $borrower->id)->first()
            : null;

        // "Business" tab data — only needed once the borrower exists.
        $businesses = null;
        $borrowerBusiness = null;
        $unlinkedTerminals = null;
        if ($borrower) {
            $businesses = BusinessApplication::where('company_id', $borrower->company_id)
                ->orderBy('business_name')
                ->get(['id', 'business_name', 'borrower_id']);
            $borrowerBusiness = $borrower->businessApplication;
            $unlinkedTerminals = Terminal::where('company_id', $borrower->company_id)
                ->where('borrower_id', $borrower->id)
                ->whereNull('business_id')
                ->orderBy('serial_no')
                ->get(['id', 'serial_no', 'terminal_id']);
        }

        $active = 'borrowers';
        return view('borrowers.add_borrower', compact([
            'borrower',
            'url',
            'active',
            'loan_officers',
            'savingsProducts',
            'customFields',
            'securityQuestions',
            'existingNok',
            'existingWorkInfo',
            'existingUtilityBill',
            'existingSecurityQuestion',
            'businesses',
            'borrowerBusiness',
            'unlinkedTerminals',
        ]));
    }

    /**
     * "Business" tab — link this borrower to a business (owner link only; if
     * the business already belongs to a different borrower this refuses
     * rather than reassigning ownership) and propagate business_id onto the
     * borrower's own unlinked terminals + any savings sub-accounts whose
     * parent savings row is the business account. kyc_documents is
     * deliberately left untouched — its business_id marks a document as
     * belonging to the business's own upload bucket, a different set of rows
     * from the borrower's personal KYC docs. See
     * docs/business-savings-account-linking-plan.md for the sibling
     * savings-account flow this builds on (Business > Savings page).
     */
    public function linkBusiness(Request $request, $id)
    {
        $companyId = auth()->user()->company_id;
        $borrower = Borrower::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'business_id'     => 'required|integer|exists:business_applications,id',
            'terminal_ids'    => 'nullable|array',
            'terminal_ids.*'  => 'integer|exists:terminals,id',
        ]);

        try {
            $result = DB::transaction(function () use ($borrower, $validated, $companyId, $request) {
                $business = BusinessApplication::where('company_id', $companyId)
                    ->where('id', $validated['business_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$business) {
                    throw new \RuntimeException('Business not found.');
                }

                if ($business->borrower_id && (int) $business->borrower_id !== (int) $borrower->id) {
                    throw new \RuntimeException(
                        "This business already belongs to a different borrower (#{$business->borrower_id}). Ownership can't be reassigned from here."
                    );
                }

                // A borrower owns at most one business (Borrower::businessApplication()
                // is a hasOne) — don't silently let them end up owning two.
                $existingOwned = BusinessApplication::where('company_id', $companyId)
                    ->where('borrower_id', $borrower->id)
                    ->where('id', '!=', $business->id)
                    ->first();
                if ($existingOwned) {
                    throw new \RuntimeException(
                        "This borrower already owns a different business (#{$existingOwned->id} — {$existingOwned->business_name})."
                    );
                }

                $wasAlreadyLinked = (int) $business->borrower_id === (int) $borrower->id;
                if (!$wasAlreadyLinked) {
                    $prev = ['borrower_id' => $business->borrower_id];
                    $business->borrower_id = $borrower->id;
                    $business->save();

                    app(AuditLogService::class)->log([
                        'action'       => 'business_borrower_linked',
                        'category'     => 'borrowers',
                        'severity'     => 'high',
                        'message'      => "Linked borrower #{$borrower->id} to business #{$business->id} ({$business->business_name})",
                        'subject_type' => BusinessApplication::class,
                        'subject_id'   => $business->id,
                        'meta'         => ['borrower_id' => $borrower->id, 'previous' => $prev],
                    ], $request);
                }

                // Attach any of the borrower's own terminals the admin selected —
                // only ones not already claimed by a different business.
                $attachedTerminals = [];
                if (!empty($validated['terminal_ids'])) {
                    $terminals = Terminal::where('company_id', $companyId)
                        ->where('borrower_id', $borrower->id)
                        ->whereIn('id', $validated['terminal_ids'])
                        ->get();

                    foreach ($terminals as $terminal) {
                        if ($terminal->business_id && (int) $terminal->business_id !== (int) $business->id) {
                            continue;
                        }
                        if ((int) $terminal->business_id !== (int) $business->id) {
                            $terminal->business_id = $business->id;
                            $terminal->save();
                            $attachedTerminals[] = $terminal->id;
                        }
                    }

                    if (!empty($attachedTerminals)) {
                        app(AuditLogService::class)->log([
                            'action'       => 'business_terminal_attached',
                            'category'     => 'borrowers',
                            'severity'     => 'high',
                            'message'      => "Attached terminal(s) to business #{$business->id} via borrower #{$borrower->id}",
                            'subject_type' => BusinessApplication::class,
                            'subject_id'   => $business->id,
                            'meta'         => ['borrower_id' => $borrower->id, 'terminal_ids' => $attachedTerminals],
                        ], $request);
                    }
                }

                // Repair sweep: a savings sub-account's business_id is derived from
                // its parent savings row, never independently admin-set — fix any
                // that drifted now that this business's savings account is known.
                $fixedSubAccountIds = SavingsSubAccount::whereHas('parentSavings', function ($q) use ($business) {
                    $q->where('business_id', $business->id);
                })
                    ->where(function ($q) use ($business) {
                        $q->whereNull('business_id')->orWhere('business_id', '!=', $business->id);
                    })
                    ->pluck('id');

                if ($fixedSubAccountIds->isNotEmpty()) {
                    SavingsSubAccount::whereIn('id', $fixedSubAccountIds)->update(['business_id' => $business->id]);

                    app(AuditLogService::class)->log([
                        'action'       => 'business_sub_account_business_id_repaired',
                        'category'     => 'savings',
                        'severity'     => 'medium',
                        'message'      => "Backfilled business_id on savings sub-account(s) for business #{$business->id}",
                        'subject_type' => BusinessApplication::class,
                        'subject_id'   => $business->id,
                        'meta'         => ['borrower_id' => $borrower->id, 'sub_account_ids' => $fixedSubAccountIds->all()],
                    ], $request);
                }

                return [
                    'business' => $business,
                    'was_already_linked' => $wasAlreadyLinked,
                    'attached_terminals' => $attachedTerminals,
                    'fixed_sub_accounts' => $fixedSubAccountIds->all(),
                ];
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['business_id' => $e->getMessage()]);
        }

        $parts = [];
        $parts[] = $result['was_already_linked']
            ? "Borrower is already linked to business #{$result['business']->id} ({$result['business']->business_name})."
            : "Borrower linked to business #{$result['business']->id} ({$result['business']->business_name}).";
        if (!empty($result['attached_terminals'])) {
            $parts[] = count($result['attached_terminals']) . ' terminal(s) attached.';
        }
        if (!empty($result['fixed_sub_accounts'])) {
            $parts[] = count($result['fixed_sub_accounts']) . ' savings sub-account(s) backfilled.';
        }

        return redirect("/borrowers/add_borrower?borrower_id={$borrower->id}")->with('success', implode(' ', $parts));
    }

    /**
     * Undo the owner link only (business_applications.borrower_id). Does not
     * cascade-unlink terminals or the business's savings account — those
     * already have their own dedicated unlink flows (Business > Savings /
     * Business > Terminals) and doing it silently here risks surprising an
     * admin who only meant to correct a wrong business selection.
     */
    public function unlinkBusiness(Request $request, $id)
    {
        $companyId = auth()->user()->company_id;
        $borrower = Borrower::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'business_id' => 'required|integer|exists:business_applications,id',
        ]);

        $business = BusinessApplication::where('company_id', $companyId)
            ->where('id', $validated['business_id'])
            ->first();

        if (!$business) {
            return back()->withErrors(['business_id' => 'Business not found.']);
        }

        if ((int) $business->borrower_id !== (int) $borrower->id) {
            return back()->withErrors(['business_id' => 'This borrower is not the linked owner of that business.']);
        }

        $prev = ['borrower_id' => $business->borrower_id];
        $business->borrower_id = null;
        $business->save();

        app(AuditLogService::class)->log([
            'action'       => 'business_borrower_unlinked',
            'category'     => 'borrowers',
            'severity'     => 'high',
            'message'      => "Unlinked borrower #{$borrower->id} from business #{$business->id} ({$business->business_name})",
            'subject_type' => BusinessApplication::class,
            'subject_id'   => $business->id,
            'meta'         => ['borrower_id' => $borrower->id, 'previous' => $prev],
        ], $request);

        return redirect("/borrowers/add_borrower?borrower_id={$borrower->id}")
            ->with('success', "Borrower unlinked from business #{$business->id}. Its savings account / terminal links (if any) were left as-is.");
    }

    function loan_application(Request $request)
    {
        //borrower is loan application here, left on purpose
        $borrowerId = $request->query('application_id');
        $myuser = auth()->user();

        // Check if editing an existing borrower
        $borrower = null;
        if ($borrowerId) {
            $borrower = LoanApplication::with(['bvnVerification', 'ninVerification'])->find($borrowerId);
            $url = "/borrowers/loan_application?application_id=$borrowerId";
        } else {
            $url = '/borrowers/loan_application';
        }


        if ($request->isMethod('post')) {
            // Validate the request
            $validator = Validator::make($request->all(), [
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'middle_name' => 'nullable|string|max:255',
                'dob' => 'required|date',
                'phone' => 'required|string|max:15',
                'other_phone' => 'nullable',
                'bvn' => 'nullable|string|max:11',
                'nin' => 'nullable|string|max:11',
                'email' => 'nullable|email|max:255',
                'address' => 'required|string|max:500',
                'state' => 'nullable|string|max:255',
                'employment_type' => 'required|string|max:255',
                'employer' => 'required|string|max:255',
                'ippis' => 'required|string|max:50',
                'employment_date' => 'required|date',
                'grade_level' => 'required|string|max:50',
                'net_pay' => 'required|numeric',
                'tenor' => 'required|integer|max:24',
                'loan_amount' => 'required|numeric',
                'purpose' => 'nullable|string|max:255',
                'customer_status' => 'required|string|max:3',
                'photo' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
                'id_card' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
                'payslip' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'bank_statement' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'account_officer_code' => 'nullable|string|max:50',
                'officer_email' => 'nullable|email|max:255',
                'feedback' => 'nullable|string|max:500',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            // dd($request->all());

            if ($borrowerId) {
                //editing
            } else {
                // Check if borrower with same details already exists
                $existingBorrower = LoanApplication::where('ippis', $request->ippis)
                    ->orWhere(function ($query) use ($request) {
                        $query->where('first_name', $request->first_name)
                            ->where('last_name', $request->last_name);
                    })
                    ->orWhere('email', $request->email)
                    ->first();

                if ($existingBorrower) {
                    return redirect()->back()->with('error', 'An application with the same details already exists.')->withInput();
                }
            }

            // If editing, update the existing borrower. Otherwise, create a new instance.
            if ($borrower) {
                $loanApplication = $borrower;
            } else {
                // Create a new Borrower instance and save the data
                $loanApplication = new LoanApplication();
            }

            if ($request->approve == 'approve') {
                $loanApplication->status = 'in_progress';
            }
            if ($request->reject == 'reject') {
                $loanApplication->status = 'rejected';
            }

            $loanApplication->first_name = $request->input('first_name');
            $loanApplication->last_name = $request->input('last_name');
            $loanApplication->middle_name = $request->input('middle_name');
            $loanApplication->dob = $request->input('dob');
            $loanApplication->phone = $request->input('phone');
            $loanApplication->other_phone = $request->input('other_phone');
            $loanApplication->bvn = $request->input('bvn');
            $loanApplication->nin = $request->input('nin');
            $loanApplication->email = $request->input('email');
            $loanApplication->address = $request->input('address');
            $loanApplication->state = $request->input('state');
            $loanApplication->employment_type = $request->input('employment_type');
            $loanApplication->employer = $request->input('employer');
            $loanApplication->ippis = $request->input('ippis');
            $loanApplication->employment_date = $request->input('employment_date');
            $loanApplication->grade_level = $request->input('grade_level');
            $loanApplication->net_pay = $request->input('net_pay');
            $loanApplication->tenor = $request->input('tenor');
            $loanApplication->loan_amount = $request->input('loan_amount');
            $loanApplication->purpose = $request->input('purpose');
            $loanApplication->customer_status = $request->input('customer_status');
            $loanApplication->account_officer_code = $request->input('account_officer_code');
            $loanApplication->officer_email = auth()->user()->email; //loan officer filling the form
            $loanApplication->feedback = $request->input('feedback');

            // Handle file uploads
            $uploads = app(FileUploadService::class);

            if ($request->hasFile('photo')) {
                $loanApplication->photo = $uploads->store($request->file('photo'), 'photos');
            }

            if ($request->hasFile('id_card')) {
                $loanApplication->id_card = $uploads->store($request->file('id_card'), 'id_cards');
            }

            if ($request->hasFile('payslip')) {
                $loanApplication->payslip = $uploads->store($request->file('payslip'), 'payslips');
            }

            if ($request->hasFile('bank_statement')) {
                $bankStatementFile = $request->file('bank_statement');
                $loanApplication->bank_statement = $uploads->store($bankStatementFile, 'bank_statements');

                $parsableExtensions = ['pdf', 'csv', 'xlsx'];
                $extension = strtolower($bankStatementFile->getClientOriginalExtension());
                if (in_array($extension, $parsableExtensions)) {
                    try {
                        $extracted = app(BankStatementExtractionService::class)->extract($bankStatementFile);

                        $transactions = collect($extracted['transactions'] ?? [])->map(fn($t) => [
                            'Date'      => $t['date'] ?? null,
                            'Narration' => $t['narration'] ?? '',
                            'Credit'    => (float) ($t['credit'] ?? 0),
                            'Debit'     => (float) ($t['debit'] ?? 0),
                            'Balance'   => isset($t['balance']) ? (float) $t['balance'] : null,
                        ])->values()->all();

                        $loanApplication->bank_statement_summary = [
                            'source'      => 'upload',
                            'file_type'   => $extracted['file_type'] ?? $extension,
                            'metadata'    => $extracted['metadata'] ?? [],
                            'diagnostics' => $extracted['diagnostics'] ?? [],
                        ];
                        $loanApplication->data = array_merge($loanApplication->data ?? [], [
                            'bank_statement_transactions' => $transactions,
                        ]);
                    } catch (\Throwable $e) {
                        Log::warning('Bank statement auto-parse failed on form upload', [
                            'error' => $e->getMessage(),
                            'file'  => $bankStatementFile->getClientOriginalName(),
                        ]);
                    }
                }
            }


            DB::transaction(function () use ($loanApplication, $request) {
                $loanApplication->save();

                if ($request->approve == 'approve') {

                    $borrower = new Borrower();
                    $borrower->first_name = $loanApplication->first_name;
                    $borrower->middle_name = $loanApplication->middle_name;
                    $borrower->last_name = $loanApplication->last_name;
                    $borrower->business_name = null; // Assuming no business name is provided in LoanApplication
                    $borrower->unique_number = $loanApplication->bvn; // Generate a unique number for the borrower
                    $borrower->gender = null; // Assuming no gender data is provided in LoanApplication
                    $borrower->title = null; // Assuming no title data is provided in LoanApplication
                    $borrower->phone = $loanApplication->phone;
                    $borrower->email = $loanApplication->email;
                    $borrower->dob = $loanApplication->dob;
                    $borrower->address = $loanApplication->address;
                    $borrower->city = null; // Assuming no city data is provided in LoanApplication
                    $borrower->state = $loanApplication->state;
                    $borrower->zipcode = null; // Assuming no zipcode data is provided in LoanApplication
                    $borrower->landline = null; // Assuming no landline data is provided in LoanApplication
                    $borrower->country = 'Nigeria'; // Assuming the country is Nigeria
                    $borrower->working_status = $loanApplication->employment_type;
                    $borrower->credit_score = null; // Assuming no credit score is provided
                    $borrower->photo = $loanApplication->photo; // Use the photo path from LoanApplication
                    $borrower->description = $loanApplication->id; // Assuming no description is provided

                    $borrower->branch_id = auth()->user()->branch_id;
                    $borrower->company_id = auth()->user()->company_id;

                    // Save the Borrower
                    $borrower->save();
                }
            });



            if ($borrower) {
                return redirect('/borrowers/view_applications')->with('success', __('Borrower updated.'));
            } else {

                // Redirect or return success response
                return redirect('/borrowers/view_applications')->with('success', 'Loan application submitted successfully!');
            }
        }


        $staff = Staff::where('branch_id', auth()->user()->branch_id)->get();

        $departments = Role::all();
        $savings_product = SavingsProduct::all();
        // dd($savings_product);


        //flag duplication entries from two different officers using bvn
        $flag = $exist = false;
        if ($borrower && $borrower->bvn) {
            // $exist = LoanApplication::where('bvn', $borrower->bvn)->get();
            $exist = DB::select("SELECT * FROM loan_applications WHERE phone = ?", [$borrower->phone]);
            // dd($exist);
            if (count($exist) > 1) {
                $flag = true;
            }
        }

        //if status is approved and credit_approval is not, then revert status to in_progress
        if ($borrower && $borrower->status == 'approved' && $borrower->credit_approval != 'approved') {
            $borrower->status = 'in_progress';
            $borrower->save();
        }

        // $borrower is the loan application here. A new applicant has no accounts yet.
        // The same rule the approval uses, so the page shows where the money will go.
        $disbursement_account = ($borrower && $borrower->borrower_id)
            ? app(\App\Services\SavingsAccountResolver::class)->defaultFor((int) $borrower->borrower_id)
            : null;

        $active = 'borrowers';
        return view('borrowers.loan_application', compact(['borrower', 'url', 'active', 'staff', 'departments', 'savings_product', 'flag', 'exist', 'disbursement_account']));
    }

    public function storeLoanFile(Request $request, $applicationId)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            'label' => 'nullable|string|max:255',
            'bank_statement_password' => 'nullable|string|max:100',
        ]);

        $loanApplication = LoanApplication::findOrFail($applicationId);

        $uploadedFile = $request->file('file');
        $path = app(FileUploadService::class)->store($uploadedFile, 'loan_files');
        $label = $request->input('label') ?: $uploadedFile->getClientOriginalName();

        LoanFile::create([
            'loan_id'    => $loanApplication->id,
            'field_key'  => $label,
            'file'       => $path,
            'company_id' => auth()->user()->company_id,
            'branch_id'  => auth()->user()->branch_id,
        ]);

        // Auto-parse if the label indicates a bank statement and the file is parseable
        $isBankStatement = str_contains(strtolower($label), 'bank') || str_contains(strtolower($label), 'statement');
        $extension = strtolower($uploadedFile->getClientOriginalExtension());
        if ($isBankStatement && in_array($extension, ['pdf', 'csv', 'xlsx'])) {
            try {
                $password = $request->input('bank_statement_password') ?: null;
                $extracted = app(BankStatementExtractionService::class)->extract($uploadedFile, array_filter(['password' => $password]));

                $transactions = collect($extracted['transactions'] ?? [])->map(fn($t) => [
                    'Date'      => $t['date'] ?? null,
                    'Narration' => $t['narration'] ?? '',
                    'Credit'    => (float) ($t['credit'] ?? 0),
                    'Debit'     => (float) ($t['debit'] ?? 0),
                    'Balance'   => isset($t['balance']) ? (float) $t['balance'] : null,
                ])->values()->all();

                $loanApplication->bank_statement_summary = [
                    'source'      => 'upload',
                    'file_type'   => $extracted['file_type'] ?? $extension,
                    'metadata'    => $extracted['metadata'] ?? [],
                    'diagnostics' => $extracted['diagnostics'] ?? [],
                ];
                $loanApplication->data = array_merge($loanApplication->data ?? [], [
                    'bank_statement_transactions' => $transactions,
                ]);
                $loanApplication->save();

                return redirect()->back()->with('success', 'File uploaded and bank statement parsed successfully (' . count($transactions) . ' transactions).');
            } catch (\Throwable $e) {
                Log::warning('Bank statement auto-parse failed on loan file upload', [
                    'loan_id' => $loanApplication->id,
                    'label'   => $label,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        return redirect()->back()->with('success', 'File uploaded successfully.');
    }

    public function deleteLoanFile(Request $request, $fileId)
    {
        $loanFile = LoanFile::findOrFail($fileId);

        app(FileUploadService::class)->delete($loanFile->file);
        $loanFile->delete();

        return redirect()->back()->with('success', 'File deleted successfully.');
    }

    public function verify_bvn(Request $request)
    {
        $validated = $request->validate([
            'application_id' => 'required|integer',
            'bvn' => 'nullable|string|max:11',
        ]);

        $application = LoanApplication::findOrFail($validated['application_id']);
        $bvn = $validated['bvn'] ?: (string) $application->bvn;

        if ($bvn === '') {
            return response()->json([
                'ok' => false,
                'message' => 'BVN is required to run verification.',
                'response' => null,
            ], 422);
        }

        $identityPayload = [
            'firstname' => $application->first_name,
            'lastname' => $application->last_name,
            'middlename' => $application->middle_name,
            'dob' => $application->dob,
            'phone' => $application->phone,
            'email' => $application->email,
        ];

        $companyId = auth()->user()?->company_id;
        $result = QoreIdVerificationService::verifyBvnBasic($identityPayload, $bvn, $companyId);

        if (!empty($result['verification_id'])) {
            $application->bvn_verification_id = $result['verification_id'];
            $application->save();
        }

        return response()->json($result);
    }

    public function getLgas(string $state): \Illuminate\Http\JsonResponse
    {
        $data = json_decode(file_get_contents(public_path('states.json')), true) ?? [];
        $normalised = strtolower(trim($state));
        // "FCT" is the common short form shown in state dropdowns; states.json lists it
        // under its full name with alias "abuja", so neither matched it directly.
        if ($normalised === 'fct') {
            $normalised = 'federal capital territory';
        }
        foreach ($data as $item) {
            if (strtolower($item['state']) === $normalised || strtolower($item['alias'] ?? '') === $normalised) {
                return response()->json($item['lgas']);
            }
        }
        return response()->json([]);
    }

    public function verify_bvn_for_borrower(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'bvn'       => 'required|string|digits:11',
            'firstname' => 'nullable|string|max:100',
            'lastname'  => 'nullable|string|max:100',
            'middlename' => 'nullable|string|max:100',
            'dob'       => 'nullable|date',
            'phone'     => 'nullable|string|max:20',
        ]);

        $payload = [
            'firstname'  => $validated['firstname'] ?? '',
            'lastname'   => $validated['lastname'] ?? '',
            'middlename' => $validated['middlename'] ?? '',
            'dob'        => $validated['dob'] ?? '',
            'phone'      => $validated['phone'] ?? '',
        ];

        $companyId = auth()->user()?->company_id;
        $result = QoreIdVerificationService::verifyBvnBasic($payload, $validated['bvn'], $companyId);

        return response()->json($result);
    }

    /**
     * "Pull from BaaScore" button on the borrower add/edit page — fetches the
     * customer's onboarding/KYC profile from BaaScore by email and returns it
     * normalised to the form field names. Read-only: the admin reviews it in the
     * form and the normal Save persists it (same idea as the QoreID pull above).
     */
    public function pull_baas_kyc_profile(Request $request, BaasKycProfileService $baas): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'borrower_id' => 'nullable|integer',
            'email'       => 'required_without:borrower_id|nullable|email',
        ]);

        $email = $validated['email'] ?? null;
        if (!$email && !empty($validated['borrower_id'])) {
            $email = optional(Borrower::find($validated['borrower_id']))->email;
        }

        if (!$email) {
            return response()->json([
                'ok'      => false,
                'message' => 'No email address on file for this borrower — enter one first.',
            ], 422);
        }

        return response()->json($baas->fetchByEmail($email));
    }

    public function verify_nin(Request $request)
    {
        $validated = $request->validate([
            'application_id' => 'required|integer',
            'nin' => 'nullable|string|max:11',
        ]);

        $application = LoanApplication::findOrFail($validated['application_id']);
        $nin = $validated['nin'] ?: (string) $application->nin;

        if ($nin === '') {
            return response()->json([
                'ok' => false,
                'message' => 'NIN is required to run verification.',
                'response' => null,
            ], 422);
        }

        $identityPayload = [
            'firstname' => $application->first_name,
            'lastname' => $application->last_name,
            'middlename' => $application->middle_name,
            'dob' => $application->dob,
            'phone' => $application->phone,
            'email' => $application->email,
        ];

        $companyId = auth()->user()?->company_id;
        $result = QoreIdVerificationService::verifyNinWithNin($identityPayload, $nin, $companyId);

        if (!empty($result['verification_id'])) {
            $application->nin_verification_id = $result['verification_id'];
            $application->save();
        }

        return response()->json($result);
    }

    public function identity_verification(Request $request, int $verificationId)
    {
        $verification = IdentityVerification::findOrFail($verificationId);
        $applicationId = $request->query('application_id');

        return view('borrowers.identity_verification', compact('verification', 'applicationId'));
    }

    public function get_verification_details(Request $request, int $verificationId)
    {
        $verification = IdentityVerification::findOrFail($verificationId);

        return response()->json([
            'ok' => true,
            'verification' => [
                'id' => $verification->id,
                'type' => $verification->type,
                'id_number' => $verification->id_number,
                'verified' => $verification->verified,
                'status' => $verification->status,
                'message' => $verification->message,
                'verified_at' => $verification->verified_at?->format('Y-m-d H:i:s'),
                'created_at' => $verification->created_at?->format('Y-m-d H:i:s'),
            ],
            'response' => $verification->response_payload,
        ]);
    }

    /**
     * JSON feed for the KYC-review location-history map: every point recorded in
     * borrower_locations (login / transfer / bill payment), oldest first so the
     * map can number them in the order the borrower moved.
     */
    public function location_history(Request $request)
    {
        // Borrower is company-scoped, so another tenant's borrower resolves to 404.
        $borrower = Borrower::findOrFail($request->query('borrower_id'));

        $sourceLabels = ['login' => 'Login', 'transfer' => 'Transfer', 'bill_payment' => 'Bill payment'];

        $points = \App\Models\BorrowerLocation::where('borrower_id', $borrower->id)
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->limit(1000)
            ->get()
            ->map(fn($l) => [
                'lat'       => (float) $l->latitude,
                'lon'       => (float) $l->longitude,
                'source'    => $sourceLabels[$l->source] ?? $l->source,
                'at'        => $l->recorded_at?->format('d M Y, h:i A'),
                'device_id' => $l->device_id,
                'ip'        => $l->ip_address,
                'flagged'   => (bool) $l->is_flagged,
                'reference' => $l->reference,
            ])
            ->values();

        return response()->json(['points' => $points]);
    }

    public function kyc_review(Request $request)
    {
        $borrower = Borrower::with('nextOfKin')->find($request->query('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }

        $bvn       = $borrower->bvn;
        $nin       = $borrower->nin;
        $idNumbers = array_filter([$bvn, $nin]);

        // Sort ids only: response_payload carries base64 photos, so `select * ... order by`
        // overflows MySQL's sort buffer (HY001 1038) for borrowers with many matching rows.
        $identityIds = IdentityVerification::withoutGlobalScope(\App\Scopes\CompanyScope::class)
            ->where(function ($q) use ($borrower, $idNumbers) {
                $q->where('borrower_id', $borrower->id);
                if (!empty($idNumbers)) {
                    $q->orWhereIn('id_number', $idNumbers);
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(20) // newest 20 is plenty for review; each row's payload can hold a base64 photo
            ->pluck('id');

        $identityVerifications = IdentityVerification::withoutGlobalScope(\App\Scopes\CompanyScope::class)
            ->whereIn('id', $identityIds)
            ->get()
            ->sortBy(fn($iv) => $identityIds->search($iv->id))
            ->values();

        // face_verifications has borrower_id — correct table for selfie + face match
        $faceVerification = DB::table('face_verifications')
            ->where('borrower_id', $borrower->id)
            ->latest()
            ->first();

        // KYC documents (individual only — exclude business-owned documents so a business's
        // utility bill etc. can't shadow the borrower's own document of the same type)
        $kycDocuments = KycDocument::where('borrower_id', $borrower->id)
            ->whereNull('business_id')
            ->get()
            ->keyBy('document_type');

        // Most recent device-change OTP issued to this borrower (OTP value itself is hashed, not retrievable)
        $lastDeviceOtp = DeviceChangeOtp::where('borrower_id', $borrower->id)->latest()->first();

        // Build QoreID vs borrower comparison using the identity record (bvn or nin type, NOT _face)
        $qoreidRecord = $identityVerifications->first(fn($iv) => in_array($iv->type, ['bvn', 'nin'], true));
        $qoreidFields = [];
        if ($qoreidRecord) {
            $payload = $qoreidRecord->response_payload ?? [];
            $idSection = $payload[$qoreidRecord->type] ?? $payload['applicant'] ?? $payload;
            $normalize = fn($v) => strtolower(trim((string) $v));
            $qoreidFields = [
                'firstname'   => [
                    'label'    => 'First Name',
                    'qoreid'   => $idSection['firstname']   ?? $idSection['firstName']   ?? null,
                    'provided' => $borrower->first_name,
                    'match'    => $normalize($idSection['firstname']   ?? $idSection['firstName']   ?? '') === $normalize($borrower->first_name),
                ],
                'lastname'    => [
                    'label'    => 'Last Name',
                    'qoreid'   => $idSection['lastname']    ?? $idSection['lastName']    ?? null,
                    'provided' => $borrower->last_name,
                    'match'    => $normalize($idSection['lastname']    ?? $idSection['lastName']    ?? '') === $normalize($borrower->last_name),
                ],
                'middlename'  => [
                    'label'    => 'Middle Name',
                    'qoreid'   => $idSection['middlename']  ?? $idSection['middleName']  ?? null,
                    'provided' => $borrower->middle_name,
                    'match'    => null, // optional — no strict check
                ],
                'dateOfBirth' => [
                    'label'    => 'Date of Birth',
                    'qoreid'   => $idSection['dateOfBirth'] ?? $idSection['birthdate']   ?? null,
                    'provided' => $borrower->dob,
                    'match'    => $normalize($idSection['dateOfBirth'] ?? $idSection['birthdate'] ?? '') !== ''
                        && $normalize($idSection['dateOfBirth'] ?? $idSection['birthdate'] ?? '') === $normalize($borrower->dob),
                ],
                'phone'       => [
                    'label'    => 'Phone',
                    'qoreid'   => $idSection['phone']       ?? $idSection['phoneNumber'] ?? null,
                    'provided' => $borrower->phone,
                    'match'    => null, // phones may differ in format; advisory only
                ],
                'gender'      => [
                    'label'    => 'Gender',
                    'qoreid'   => $idSection['gender']      ?? null,
                    'provided' => $borrower->gender,
                    'match'    => $normalize($idSection['gender'] ?? '') !== ''
                        && $normalize($idSection['gender'] ?? '') === $normalize($borrower->gender),
                ],
            ];
        }

        // Checklist: field => label
        $personalChecklist = [
            'first_name'   => 'First Name',
            'last_name'    => 'Last Name',
            'dob'          => 'Date of Birth',
            'gender'       => 'Gender',
            'phone'        => 'Phone Number',
            'email'        => 'Email Address',
            'address'      => 'Residential Address',
            'state'        => 'State',
        ];
        $identityChecklist = [
            'bvn'          => 'BVN',
            'nin'          => 'NIN',
        ];
        $photoChecklist = [
            'photo'          => 'Profile Photo',
            'passport_photo' => 'Passport Photo',
        ];

        $active = 'borrowers';
        return view('borrowers.kyc_review', compact(
            'borrower',
            'identityVerifications',
            'faceVerification',
            'kycDocuments',
            'personalChecklist',
            'identityChecklist',
            'photoChecklist',
            'qoreidFields',
            'active',
            'lastDeviceOtp'
        ));
    }

    /**
     * Unbind the borrower's device so their next mobile login goes through a fresh
     * device-change OTP (rexmobileapp DeviceBindingService::check treats a null device_id
     * as "no device bound"). session_version is deliberately left alone — verifying the
     * OTP bumps it, which is what revokes the old tokens.
     */
    public function resetDevice(Request $request)
    {
        if (!auth()->user()?->staff?->hasPermission('borrowers_reset_device')) {
            return back()->with('error', 'You do not have permission to reset a borrower\'s device.');
        }

        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }

        $previous = [
            'device_id'       => $borrower->device_id,
            'device_platform' => $borrower->device_platform,
        ];

        if ($previous['device_id'] === null) {
            return redirect("/borrowers/kyc-review?borrower_id={$borrower->id}")
                ->with('error', 'No device is bound to this borrower.');
        }

        $borrower->device_id = null;
        $borrower->device_verified_at = null;
        $borrower->save();

        app(AuditLogService::class)->log([
            'action'       => 'borrower_device_reset',
            'category'     => 'borrowers',
            'severity'     => 'high',
            'subject_type' => 'borrower',
            'subject_id'   => $borrower->id,
            'message'      => "Device binding reset for borrower {$borrower->id}",
            'meta'         => [
                'previous_device_id'       => $previous['device_id'],
                'previous_device_platform' => $previous['device_platform'],
            ],
        ]);

        return redirect("/borrowers/kyc-review?borrower_id={$borrower->id}")
            ->with('message', 'Device reset. The borrower will be asked for a device OTP on their next login.');
    }

    public function sendPasswordResetLink(Request $request)
    {
        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }

        if (empty($borrower->email)) {
            return back()->with('error', 'Borrower email is missing.');
        }

        $recentReset = PasswordResetToken::where('email', $borrower->email)
            ->where('created_at', '>=', now()->subMinute())
            ->exists();
        if ($recentReset) {
            return back()->with('error', 'Reset link was sent recently. Please wait at least 1 minute before sending again.');
        }

        $token = randomToken();
        PasswordResetToken::where('email', $borrower->email)->delete();
        PasswordResetToken::create([
            'email' => $borrower->email,
            'token' => $token,
        ]);

        $company = $borrower->company;
        $websiteHost = ($company ? \App\Support\WebsiteHost::resolve($company->website) : null)
            ?: \App\Support\WebsiteHost::resolve((string) config('app.url'))
            ?: 'rexmfbank.com';
        $website = $company?->company_name ?: config('app.name');
        $fromEmail = $company && !empty($websiteHost)
            ? 'hello@' . $websiteHost
            : config('mail.from.address', 'hello@rexmfbank.com');

        $view = view('emails.forgotPassword', [
            'user' => trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? '')) ?: 'Customer',
            'token' => $token,
            'company' => $company ?: (object) [
                'company_name' => config('app.name'),
                'website' => $websiteHost,
            ],
        ]);

        tribearcSendMail(config('app.name') . ' - Forgot Password', $view, $borrower->email, $website, $fromEmail);

        return redirect("/borrowers/kyc-review?borrower_id={$borrower->id}")
            ->with('message', 'Password reset link sent to borrower email successfully.');
    }

    /**
     * Returns the full decrypted BVN/NIN for the eye-icon reveal on the KYC
     * review page. Never embedded in the page itself — fetched on demand and
     * audit-logged, since these are sensitive PII fields (SafeEncrypted at rest).
     */
    public function reveal_identity_number(Request $request)
    {
        $request->validate([
            'borrower_id' => 'required|integer',
            'field' => 'required|in:bvn,nin',
        ]);

        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return response()->json(['error' => 'Borrower not found'], 404);
        }

        $field = $request->input('field');
        $value = $borrower->{$field};

        app(\App\Services\AuditLogService::class)->log([
            'category' => 'borrowers',
            'action' => 'reveal_identity_number',
            'severity' => 'high',
            'subject_type' => Borrower::class,
            'subject_id' => $borrower->id,
            'message' => 'Revealed ' . strtoupper($field) . " for borrower #{$borrower->id}",
            'meta' => ['field' => $field],
        ]);

        return response()->json(['value' => $value ?: null]);
    }

    /**
     * Latest recoverable OTPs sent to a borrower (onboarding / email / WhatsApp), so support can read
     * one out to a customer who never received it. Click-to-reveal, permission-gated and audit-logged.
     */
    public function latest_otps(Request $request)
    {
        $request->validate(['borrower_id' => 'required|integer']);

        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return response()->json(['error' => 'Borrower not found'], 404);
        }

        $otps = app(\App\Services\BorrowerOtpLookupService::class)->latestFor($borrower);

        app(\App\Services\AuditLogService::class)->log([
            'category' => 'borrowers',
            'action' => 'reveal_otp',
            'severity' => 'high',
            'subject_type' => Borrower::class,
            'subject_id' => $borrower->id,
            'message' => "Revealed latest OTPs for borrower #{$borrower->id}",
            'meta' => ['sources' => array_column($otps, 'source')],
        ]);

        return response()->json(['otps' => $otps]);
    }

    public function update_kyc_status(Request $request)
    {
        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }

        $request->validate([
            'kyc_status' => 'required|in:pending,verified,rejected',
            'rejection_reasons' => 'required_if:kyc_status,rejected|nullable|string|max:1000',
        ], [
            'rejection_reasons.required_if' => __('A rejection reason is required when rejecting a KYC verification.'),
        ]);

        $previousStatus = $borrower->kyc_status;
        $previousReason = $borrower->rejection_reasons;

        $borrower->kyc_status = $request->input('kyc_status');

        // The reason only belongs on a rejection — clear it once the customer is
        // approved or sent back to pending so stale text isn't held against them.
        $borrower->rejection_reasons = $borrower->kyc_status === 'rejected'
            ? $request->input('rejection_reasons')
            : null;

        $borrower->save();

        $label = ucfirst($request->input('kyc_status'));
        $message = "KYC status updated to {$label}.";

        // Tell the customer the outcome: on a fresh approval, on a fresh rejection, or
        // when the reason for an existing rejection is revised.
        $isNewApproval = $borrower->kyc_status === 'verified' && $previousStatus !== 'verified';
        $isNewRejection = $borrower->kyc_status === 'rejected'
            && ($previousStatus !== 'rejected' || $previousReason !== $borrower->rejection_reasons);

        if ($isNewApproval || $isNewRejection) {
            $message .= app(KycNotificationService::class)->notifyAccountDecision($borrower);
        }

        return redirect("/borrowers/kyc-review?borrower_id={$borrower->id}")
            ->with('message', $message);
    }

    public function update_pnd_status(Request $request)
    {
        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }

        $request->validate([
            'account_status' => 'required|in:active,pnd,review_hold',
        ]);

        $previousStatus = (string) $borrower->getRawOriginal('status');
        $borrower->status = $request->input('account_status');
        $borrower->save();

        if ($previousStatus !== $borrower->status) {
            app(\App\Services\MerchantAuditService::class)->accountStatusChanged($borrower, $previousStatus, $borrower->status, $request);
        }

        $message = match ($borrower->status) {
            'pnd' => 'Account placed on Post No Debit (PND).',
            'review_hold' => 'Account placed on Review Hold (debits blocked pending review).',
            default => 'Account restored to Active.',
        };

        return redirect("/borrowers/kyc-review?borrower_id={$borrower->id}")
            ->with('message', $message);
    }

    /**
     * Set the face-match + liveness outcome by hand. Only 'verified' lets the customer send
     * money. This changes the liveness state alone: it does not touch the account status or
     * KYC status, so lifting a review_hold is a separate (Account Status) action.
     */
    public function update_live_verification(Request $request)
    {
        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }

        $request->validate([
            'live_verification' => 'required|in:pending,verified,failed',
        ]);

        $previous = (string) $borrower->getRawOriginal('live_verification');
        $changes = ['live_verification' => $request->input('live_verification')];
        // Putting a customer back to pending is a reset: failed face checks claimed before now no
        // longer count toward the review_hold limit (the mobile API counts from this timestamp).
        if ($changes['live_verification'] === 'pending') {
            $changes['liveness_attempts_reset_at'] = now();
        }
        $borrower->forceFill($changes)->save();

        app(AuditLogService::class)->log([
            'action'       => 'borrower_live_verification_set',
            'category'     => 'borrowers',
            'severity'     => 'high',
            'message'      => "Live verification for borrower #{$borrower->id} set from '{$previous}' to '{$borrower->live_verification}'",
            'subject_type' => Borrower::class,
            'subject_id'   => $borrower->id,
            'meta'         => ['previous' => $previous, 'current' => $borrower->live_verification, 'attempts_reset' => $changes['live_verification'] === 'pending'],
        ], $request);

        return redirect("/borrowers/kyc-review?borrower_id={$borrower->id}")
            ->with('message', 'Live verification updated to ' . ucfirst($borrower->live_verification) . '.'
                . ($changes['live_verification'] === 'pending' ? ' Face-check attempts were reset.' : ''));
    }

    /**
     * Face-verification results Prembly/QoreID delivered to our webhook for this customer,
     * reduced to what staff can act on: the outcome, the three checks behind it, the BVN
     * (last four digits only) and whether the result has been processed. The raw payload
     * (device data, location, images) is deliberately not returned.
     */
    public function verification_logs(Request $request)
    {
        $borrower = Borrower::find($request->query('borrower_id'));
        if (!$borrower) {
            return response()->json(['ok' => false, 'message' => 'Borrower not found.'], 404);
        }

        // The columns come from the mobile API's migration; say so rather than error if it has not run.
        if (!Schema::hasTable('webhook_logs') || !Schema::hasColumn('webhook_logs', 'claimed_borrower_id')) {
            return response()->json(['ok' => false, 'message' => 'Verification logs are not available yet on this environment.'], 200);
        }

        $rows = $this->verificationLogQuery($borrower)->limit(15)->get();

        return response()->json([
            'ok' => true,
            'current' => [
                'live_verification' => (string) ($borrower->live_verification ?? 'pending'),
                'account_status' => (string) ($borrower->status ?? 'active'),
                'kyc_status' => (string) ($borrower->kyc_status ?? 'pending'),
            ],
            'logs' => $rows->map(fn($row) => $this->summarizeVerificationLog($row))->values(),
        ]);
    }

    /** webhook_logs rows (Prembly / QoreID) that belong to this borrower, newest first. */
    private function verificationLogQuery(Borrower $borrower)
    {
        $accounts = DB::table('savings')->where('borrower_id', $borrower->id)->pluck('account_number')->filter()->map(fn($n) => (string) $n)->all();

        return DB::table('webhook_logs')
            ->whereIn('source', ['prembly', 'qoreid'])
            ->where(function ($q) use ($borrower, $accounts) {
                $q->where('claimed_borrower_id', $borrower->id);
                if ($accounts !== []) {
                    $q->orWhere(fn($w) => $w->where('source', 'prembly')->whereIn('subject_ref', $accounts));
                }
            })
            ->orderByDesc('id');
    }

    /**
     * Photos for one verification log, loaded on demand (they are large): the selfie the provider
     * captured for that attempt, and the BVN/ID photo it was compared against.
     */
    public function verification_log_photos(Request $request, int $logId)
    {
        $borrower = Borrower::find($request->query('borrower_id'));
        if (!$borrower || !Schema::hasTable('webhook_logs') || !Schema::hasColumn('webhook_logs', 'claimed_borrower_id')) {
            return response()->json(['ok' => false, 'message' => 'Not found.'], 404);
        }

        // Same ownership rule as the list, so a log id from another customer resolves to nothing.
        $row = $this->verificationLogQuery($borrower)->where('webhook_logs.id', $logId)->first();
        if (!$row) {
            return response()->json(['ok' => false, 'message' => 'Verification log not found.'], 404);
        }

        $payload = json_decode((string) $row->payload, true);
        $payload = is_array($payload) ? $payload : [];
        $prembly = $row->source === 'prembly';

        $selfie = $prembly
            ? data_get($payload, 'data.biometric_results.images_from_frontend.0')
            : data_get($payload, 'selfie', data_get($payload, 'metadata.selfie'));

        $bvnPhoto = $prembly
            ? data_get($payload, 'data.verification_response.data.photo', data_get($payload, 'data.verification_response.data.image'))
            : data_get($payload, 'bvn.photo');

        $uploads = app(\App\Services\FileUploadService::class);
        if (!$bvnPhoto) {
            // Same sources the Photo Comparison section uses: the stored file, then a QoreID BVN/NIN response.
            $stored = DB::table('face_verifications')->where('borrower_id', $borrower->id)->latest()->first();
            $path = $stored?->bvn_image_path ?: $stored?->id_image_path;
            if ($path) {
                $bvnPhoto = $uploads->displayUrl($path, null);
            }
        }
        if (!$bvnPhoto) {
            $ivs = IdentityVerification::withoutGlobalScope(\App\Scopes\CompanyScope::class)
                ->where('borrower_id', $borrower->id)->whereIn('type', ['bvn', 'nin'])->latest()->get();
            foreach ($ivs as $iv) {
                $p = $iv->response_payload ?? [];
                $bvnPhoto = $p['bvn']['photo'] ?? ($p['nin']['photo'] ?? ($p['photo'] ?? null));
                if ($bvnPhoto) {
                    break;
                }
            }
        }

        return response()->json([
            'ok' => true,
            'selfie' => $this->imageSrc($selfie),
            'bvn_photo' => $this->imageSrc($bvnPhoto),
        ]);
    }

    /** A usable <img src>: URLs and data URIs pass through, bare base64 becomes a data URI. */
    private function imageSrc($value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $value = trim($value);
        if (preg_match('#^(https?://|data:image/)#i', $value)) {
            return $value;
        }

        // A JPEG's base64 begins "/9j/", so a leading slash alone must not be read as a site path.
        // Real paths are short; image data is long and has no spaces or dots.
        if (strlen($value) < 512 && str_starts_with($value, '/')) {
            return $value;
        }

        // Sniff the format from the base64 header so PNGs are not mislabelled as JPEG.
        $mime = match (true) {
            str_starts_with($value, 'iVBOR') => 'image/png',
            str_starts_with($value, 'R0lGOD') => 'image/gif',
            str_starts_with($value, 'UklGR') => 'image/webp',
            default => 'image/jpeg',
        };

        return 'data:' . $mime . ';base64,' . $value;
    }

    private function summarizeVerificationLog(object $row): array
    {
        $payload = json_decode((string) $row->payload, true);
        $payload = is_array($payload) ? $payload : [];
        $prembly = $row->source === 'prembly';

        if ($prembly) {
            // Prembly returns face_comparison only when the face matched; without it the other
            // checks were never evaluated, so they are shown as such rather than as failures.
            $face = data_get($payload, 'data.biometric_results.face_comparison');
            $evaluated = $face !== null;
            $matched = data_get($face, 'comparison.is_match') === true;
            $identity = strtoupper((string) data_get($payload, 'verification.status')) === 'VERIFIED' ? true : ($evaluated ? false : null);
            $score = data_get($face, 'comparison.confidence');
            $live = $evaluated
                ? (data_get($face, 'liveness.is_live') === true && data_get($face, 'comparison.liveness_result.spoof_detected') !== true)
                : null;
            $bvn = (string) data_get($payload, 'metadata.sdk_verification_details.data.payload.number', data_get($payload, 'data.verification_response.data.bvn', ''));
            $name = trim(data_get($payload, 'data.verified_first_name', '') . ' ' . data_get($payload, 'data.verified_last_name', ''));
        } else {
            $identity = strtoupper((string) data_get($payload, 'summary.bvn_check.status')) === 'EXACT_MATCH';
            $matched = data_get($payload, 'metadata.match') === true;
            $score = data_get($payload, 'metadata.percentageSimilarity');
            $live = (data_get($payload, 'summary.liveness_check.isLive', data_get($payload, 'metadata.isLive', data_get($payload, 'summary.liveness_check.live', false)))) === true;
            $bvn = (string) data_get($payload, 'bvn.bvn', '');
            $name = trim(data_get($payload, 'bvn.firstname', '') . ' ' . data_get($payload, 'bvn.lastname', ''));
        }

        $reasons = array_values(array_filter([
            $identity === false ? 'Identity (BVN) could not be verified' : null,
            $matched ? null : 'Face did not match the BVN photo',
            $live === false ? 'Liveness check failed' : null,
        ]));
        $passed = $identity === true && $matched && $live === true;

        return [
            'id' => $row->id,
            'received_at' => $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('d M Y, h:i A') : null,
            'provider' => $prembly ? 'Prembly' : 'QoreID',
            'result' => $passed ? 'Passed' : 'Failed',
            'reasons' => $reasons,
            'checks' => [
                ['label' => 'Identity (BVN) verified', 'ok' => $identity, 'detail' => $identity === null ? 'not evaluated' : null],
                ['label' => 'Face matches BVN photo', 'ok' => $matched, 'detail' => is_numeric($score) ? round((float) $score, 1) . '% match' : null],
                ['label' => 'Liveness passed', 'ok' => $live, 'detail' => $live === null ? 'not evaluated' : null],
            ],
            'bvn_last4' => strlen($bvn) >= 4 ? '••••••• ' . substr($bvn, -4) : null,
            'name_on_bvn' => $name !== '' ? $name : null,
            'processed_at' => !empty($row->claimed_at) ? \Carbon\Carbon::parse($row->claimed_at)->format('d M Y, h:i A') : null,
        ];
    }

    public function update_watchlist_status(Request $request)
    {
        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }

        $request->validate([
            'watchlist_status' => 'required|in:on,off',
            'watchlist_reason' => 'nullable|string|max:1000',
        ]);

        $isWatchlisted = $request->input('watchlist_status') === 'on';

        $borrower->is_watchlisted = $isWatchlisted;
        $borrower->watchlist_reason = $isWatchlisted ? $request->input('watchlist_reason') : null;
        $borrower->watchlisted_at = $isWatchlisted ? now() : null;
        $borrower->watchlisted_by = $isWatchlisted ? auth()->id() : null;
        $borrower->save();

        $message = $isWatchlisted
            ? 'Customer added to Watch List.'
            : 'Customer removed from Watch List.';

        return redirect("/borrowers/kyc-review?borrower_id={$borrower->id}")
            ->with('message', $message);
    }

    public function update_role(Request $request)
    {
        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }

        $request->validate([
            'role' => 'nullable|in:brm,rm,admin,bdo',
        ]);

        $borrower->role = $request->filled('role') ? $request->input('role') : null;
        $borrower->save();

        $label = $borrower->role ? ucfirst($borrower->role) : 'None';
        return redirect("/borrowers/kyc-review?borrower_id={$borrower->id}")
            ->with('message', "Role updated to {$label}.");
    }

    public function update_tier(Request $request)
    {
        $borrower = Borrower::find($request->input('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }

        $request->validate([
            'kyc_tier' => 'required|integer|between:1,7',
            'reason'   => 'nullable|string|max:500',
        ]);

        $tier = (int) $request->input('kyc_tier');

        $targetSavings = $request->filled('savings_id')
            ? Savings::where('id', $request->input('savings_id'))
            ->where('borrower_id', $borrower->id)
            ->first()
            : null;
        // Mirrors the branches below: the borrower's own kyc_tier is written unless the
        // account being edited is a business account.
        $writesKycTier = !$targetSavings || $targetSavings->account_type !== 'business';
        $previousAccountTier = $targetSavings && is_numeric($targetSavings->account_tier) ? (int) $targetSavings->account_tier : null;
        $previousKycTier = (int) $borrower->kyc_tier;

        // Tiers 4–7 are granted by hand to high-net-worth customers, and rexmobileapp's
        // fraud.high_value_tier_exemption lets them skip the amount-based fraud limits.
        // Raising either tier into or within that range is therefore gated behind its own
        // permission and needs a written reason. Lowering, and tiers 1–3, stay open.
        $raisesHighValueTier = $tier >= self::HIGH_VALUE_TIER_MIN && (
            ($targetSavings && $tier > ($previousAccountTier ?? 0))
            || ($writesKycTier && $tier > $previousKycTier)
        );

        if ($raisesHighValueTier) {
            if (!auth()->user()?->staff?->hasPermission('borrowers_kyc_tier_high_value_grant')) {
                return redirect()->back()->with('error', __('You do not have permission to grant Tier :tier. Tiers 4–7 lift fraud transaction limits and need the "Grant High-Value KYC Tier" permission.', ['tier' => $tier]));
            }

            if (trim((string) $request->input('reason')) === '') {
                return redirect()->back()->with('error', __('A reason is required to grant Tier :tier.', ['tier' => $tier]));
            }
        }

        if ($request->filled('savings_id')) {
            // Called from a specific savings account's page (the "Set KYC Level"
            // modal) — that account is the primary target, so set its own
            // account_tier directly regardless of type. This is an explicit,
            // single-account override, so — unlike the mirror below — it's allowed
            // to lower the tier too.
            $savingsToUpdate = $targetSavings;

            $appliedToAccount = false;
            if ($savingsToUpdate) {
                $savingsToUpdate->account_tier = (string) $tier;
                $savingsToUpdate->save();
                $appliedToAccount = true;
            }

            // Also update the borrower's own KYC tier — but only when the account
            // being edited is the borrower's personal one, not a business account.
            // account_type was added to `savings` well after most accounts existed
            // (see database/junk/2025_09_20_075650_add_account_type_to_table.php),
            // so older individual accounts have account_type = NULL rather than the
            // literal string 'individual'; only 'business' should be excluded here.
            if (!$savingsToUpdate || $savingsToUpdate->account_type !== 'business') {
                $borrower->kyc_tier = $tier;
                $borrower->save();
            }
        } else {
            // Called from the borrower-centric kyc-review page — the borrower's KYC
            // tier is the primary target.
            $borrower->kyc_tier = $tier;
            $borrower->save();

            // Mirror onto every individual-type savings account the borrower has —
            // not just the first row `hasOne` would resolve — so the tier used for
            // withdrawal/deposit limit lookups (savings.account_tier) stays in sync
            // with the borrower's KYC tier. A borrower can hold several savings rows
            // (individual, target_savings, fixed_deposit, business, …); only the
            // individual-type ones (account_type NULL or 'individual' — see the note
            // above) share the personal KYC tier scale, and an account already at or
            // above the new tier is left untouched (never downgrade — this branch is
            // a side effect of advancing kyc_tier, not an explicit per-account edit).
            // Stored as a numeric string ("2"), matching the format
            // rexmobileapp's KycController/TierLimitService use — not the legacy
            // "tier_1" literal.
            Savings::where('borrower_id', $borrower->id)
                ->get()
                ->each(function (Savings $savings) use ($tier) {
                    if ($savings->account_type === 'business') {
                        return;
                    }

                    $currentTier = is_numeric($savings->account_tier) ? (int) $savings->account_tier : -1;
                    if ($tier > $currentTier) {
                        $savings->account_tier = (string) $tier;
                        $savings->save();
                    }
                });
        }

        if (($targetSavings && $tier !== $previousAccountTier) || ($writesKycTier && (int) $borrower->kyc_tier !== $previousKycTier)) {
            try {
                app(AuditLogService::class)->log([
                    'action'       => $raisesHighValueTier ? 'kyc_tier_high_value_granted' : 'kyc_tier_changed',
                    'category'     => 'borrowers',
                    'severity'     => $raisesHighValueTier ? 'critical' : 'medium',
                    'subject_type' => 'borrower',
                    'subject_id'   => $borrower->id,
                    'message'      => "KYC tier set to {$tier} for borrower {$borrower->id}",
                    'meta'         => [
                        'new_tier'              => $tier,
                        'savings_id'            => $targetSavings?->id,
                        'previous_account_tier' => $previousAccountTier,
                        'previous_kyc_tier'     => $previousKycTier,
                        'kyc_tier'              => (int) $borrower->kyc_tier,
                        'reason'                => $request->input('reason'),
                    ],
                ], $request);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $redirectTo = $request->input('redirect_to');
        // Only allow same-site relative paths here to avoid an open redirect via a spoofed field.
        if (!$redirectTo || !str_starts_with($redirectTo, '/') || str_starts_with($redirectTo, '//')) {
            $redirectTo = "/borrowers/kyc-review?borrower_id={$borrower->id}";
        }

        // Report the tier that was actually applied. For a business account the
        // borrower's own kyc_tier is deliberately left alone, so echoing it back
        // would tell the user the edit did nothing.
        $message = ($appliedToAccount ?? false)
            ? "Account tier updated to Tier {$tier}."
            : "KYC tier updated to Tier {$borrower->kyc_tier}.";

        return redirect($redirectTo)->with('message', $message);
    }

    /** Staff approve or reject a customer's self-service Tier 3 request (app/Services/Portal/TierService). */
    public function decide_tier_request(Request $request, int $id)
    {
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'note' => 'required_if:decision,reject|nullable|string|max:500',
        ]);

        $tierRequest = \App\Models\KycTierRequest::withoutGlobalScope(\App\Scopes\CompanyScope::class)->findOrFail($id);
        $borrowerId = $tierRequest->borrower_id;

        if ($tierRequest->status !== 'pending') {
            return redirect()->back()->with('error', __('This request has already been decided.'));
        }

        $tierService = app(\App\Services\Portal\TierService::class);
        $staffId = auth()->id();

        if ($data['decision'] === 'approve') {
            $tierService->approve($tierRequest, $staffId, $data['note'] ?? null);
            $message = 'Tier 3 request approved.';
        } else {
            $tierService->reject($tierRequest, $staffId, $data['note']);
            $message = 'Tier 3 request rejected.';
        }

        return redirect("/borrowers/kyc-review?borrower_id={$borrowerId}")->with('message', $message);
    }

    function view_savings_borrower(Request $request)
    {
        // dd(($request->query));
        // Convert query parameters to string format
        $queryParams = $request->query->all();
        $queryString = http_build_query($queryParams);

        $borrower = Borrower::find($request->query('borrower_id'));
        if (!$borrower) {
            return redirect()->back()->with('error', __('Borrower not found!'));
        }
        if (!$borrower->photo) {
            $borrower->photo = '/images/face_image_placeholder.png';
        }

        $savings = Savings::where('borrower_id', $request->query('borrower_id'))->first();

        // Append the query string to the URL
        $params = !empty($queryString) ? '&' . $queryString : '';
        $page = '?page_current=view_savings_borrower';
        $url = ' /savings/process_savings_accounts' . $page . $params;
        $active = 'savings';
        return view('savings.view_savings_borrower', compact('url', 'active', 'borrower', 'savings'));
    }

    function view_applications(Request $request)
    {
        // dd(auth()->user());
        // Convert query parameters to string format
        $queryParams = $request->query->all();
        $queryString = http_build_query($queryParams);

        // Append the query string to the URL
        $params = !empty($queryString) ? '&' . $queryString : '';
        $page = '?page_current=view_applications';
        $url = '/borrowers/process_applications' . $page . $params;
        $active = 'borrowers';
        $type = $request->has('type') ? $request->query('type') : '';
        $loanProducts = LoanProduct::select('id', 'loan_product_name')
            ->orderBy('loan_product_name')
            ->get();
        $accountOfficers = Staff::with('role')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
        return view('borrowers.view_applications', compact('url', 'active', 'type', 'loanProducts', 'accountOfficers'));
    }

    function view_borrowers_branch(Request $request)
    {
        // dd(($request->query));
        // Convert query parameters to string format
        $queryParams = $request->query->all();
        $queryString = http_build_query($queryParams);

        // Append the query string to the URL
        $params = !empty($queryString) ? '&' . $queryString : '';
        $page = '?page_current=view_borrowers_branch';
        $url = '/borrowers/process_borrowers_branch' . $page . $params;
        $active = 'borrowers';
        return view('borrowers.view_borrowers_branch', compact('url', 'active'));
    }

    function view_borrowers_groups_branch(Request $request)
    {
        $queryParams = $request->query->all();
        $queryString = http_build_query($queryParams);


        if ($request->query('delete_group') == 'delete') {
            $groupId = $request->query('group_id');

            // Start a database transaction
            DB::transaction(function () use ($groupId) {
                // First, delete all members of the group by group_id in BorrowersGroupMembers
                BorrowersGroupMembers::where('group_id', $groupId)->delete();

                // Then, delete the group itself by id in BorrowersGroup
                BorrowersGroup::where('id', $groupId)->delete();
            });

            return redirect()->back()->with('success', __('Borrower Group removed.'));
        }

        // Append the query string to the URL
        $params = !empty($queryString) ? '&' . $queryString : '';
        $page = '?page_current=view_borrowers_groups_branch';
        $url = '/borrowers/groups/process_borrowers_groups_branch' . $page . $params;
        $active = 'borrowers';
        return view('borrowers.view_borrowers_groups_branch', compact('url', 'active'));
    }


    function add_borrowers_group(Request $request)
    {

        $groupId = $request->query('group_id');
        $group = null;
        $url = '/borrowers/groups/add_borrowers_group';

        if ($request->isMethod('post')) {
            // Validate request
            $validated = $request->validate([
                'group_name' => 'required|string|unique:borrowers_groups,group_name,',
                'group_leader_borrower_id' => 'nullable|integer',
                'group_loan_officer_id' => 'nullable|integer',
                'group_collector_name' => 'nullable|string',
                'group_meeting_schedule' => 'nullable|string',
                'group_description' => 'nullable|string',
                'group_borrower_ids' => 'required|array',
                [
                    'group_borrower_ids.required' => 'The group members field is required.',
                    'group_borrower_ids.array' => 'The group borrower IDs must be an array.',
                ],
                'group_borrower_ids.*' => 'integer'
            ]);

            // Check if editing an existing group
            if ($groupId) {
                $group = BorrowersGroup::find($groupId);
                $url .= "?group_id=$groupId";
            }

            //check if group name already exist
            // $exist = BorrowersGroup::where('group_name', $validated['group_name'])->first();
            // if($exist) return redirect()->back()->with('error', __('Group name already exist!'));

            //check if group leader already exist
            $exist = BorrowersGroup::where('group_leader', $validated['group_leader_borrower_id'])->first();
            if ($exist) return redirect()->back()->with('error', __('User can only be Group Leader in one group! This user is already a group leader in another group.'));

            if ($group) {
                // Update existing group
                $group->update([
                    'group_name' => $validated['group_name'],
                    'group_leader' => $validated['group_leader_borrower_id'],
                    'loan_officer' => $validated['group_loan_officer_id'],
                    'collector_name' => $validated['group_collector_name'],
                    'meeting_schedule' => $validated['group_meeting_schedule'],
                    'description' => $validated['group_description']
                ]);

                // Remove old group members
                BorrowersGroupMembers::where('group_id', $group->id)->delete();
            } else {

                $myuser = auth()->user();

                // Create new group
                $group = BorrowersGroup::create([
                    'group_name' => $validated['group_name'],
                    'group_leader' => $validated['group_leader_borrower_id'],
                    'loan_officer' => $validated['group_loan_officer_id'],
                    'collector_name' => $validated['group_collector_name'],
                    'meeting_schedule' => $validated['group_meeting_schedule'],
                    'description' => $validated['group_description'],
                    "company_id" =>  auth()->user()->company_id,
                    "branch_id" => auth()->user()->branch_id,
                ]);
            }

            // Prepare group members data
            $groupMembers = [];
            foreach ($validated['group_borrower_ids'] as $borrowerId) {
                //check if borrower is already a member of another group
                $exist = BorrowersGroupMembers::where('group_id', $group->id)->where('borrower_id', $borrowerId)->first();
                if ($exist) return redirect()->back()->with('error', __('This user is a member of an existing group. User can only belong to one group!'));

                $borrower = DB::table('borrowers')
                    ->select('first_name', 'last_name')
                    ->where('id', $borrowerId)
                    ->first();

                if ($borrower) {
                    $borrowerName = "{$borrower->first_name} {$borrower->last_name}";
                    $groupMembers[] = [
                        'branch_id' => 1, // Adjust as needed
                        'group_id' => $group->id,
                        'group_name' => $validated['group_name'],
                        'borrower_id' => $borrowerId,
                        'borrower_name' => $borrowerName
                    ];
                }
            }

            // Insert group members
            BorrowersGroupMembers::insert($groupMembers);

            if ($group) {
                return redirect('/borrowers/groups/view_borrowers_groups_branch')->with('success', __('Group updated.'));
            } else {
                return redirect('/borrowers/groups/view_borrowers_groups_branch')->with('success', __('Borrowers group created successfully'));
            }
        }

        // Check if editing an existing group
        $groupBorrowerIds = [];
        if ($groupId) {
            $group = BorrowersGroup::find($groupId);
            $url .= "?group_id=$groupId";
            $groupBorrowerIds = BorrowersGroupMembers::where('group_id', $groupId)->pluck('borrower_id')->toArray();
        }

        $borrowers = DB::table('borrowers')->get();
        $loanOfficers = DB::table('loan_officers')->get();

        $active = 'borrowers';
        return view('borrowers.add_borrowers_group', compact('borrowers', 'url', 'loanOfficers', 'group', 'groupBorrowerIds', 'active'));
    }


    public function update_status(Request $request)
    {
        if ($request->has('borrower_id') && $request->query('borrower_id')) {
            $loan_id =  $request->query('borrower_id');
            $loan = LoanApplication::find($loan_id);
            if ($loan && $loan->status == 'pending') {
                $loan->status = 'in_progress';
            } else {
                $loan->status = 'pending';
            }
            $loan->in_charge = auth()->user()->email;
            $loan->save();
            return redirect()->back()->with('success', 'Status updated successfully!');
        }
    }


    public function process_applications(Request $request)
    {

        if ((auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Sales Department') || (auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Loan Officer')) {
            $query = LoanApplication::with(['bvnVerification', 'ninVerification'])->where('officer_email', auth()->user()->email);
        } else {
            $query = LoanApplication::with(['bvnVerification', 'ninVerification']);
        }


        $searchSummary = [];
        if ($request->has('search_borrowers')) {

            if ($request->filled('borrower_name')) {
                $searchSummary[] = "Name contains '" . $request->input('borrower_name') . "'";
                $query->where('first_name', 'like', '%' . $request->input('borrower_name') . '%')
                    ->orWhere('last_name', 'like', '%' . $request->input('borrower_name') . '%');
            }
            if ($request->filled('borrower_unique_number')) {
                $searchSummary[] = "IPPIS contains '" . $request->input('borrower_unique_number') . "'";
                $query->where('ippis', 'like', '%' . $request->input('borrower_unique_number') . '%');
            }
            if ($request->filled('borrower_email')) {
                $searchSummary[] = "Email contains '" . $request->input('borrower_email') . "'";
                $query->where('email', 'like', '%' . $request->input('borrower_email') . '%');
            }
            if ($request->filled('borrower_mobile')) {
                $searchSummary[] = "Phone contains '" . $request->input('borrower_mobile') . "'";
                $query->where('phone', 'like', '%' . $request->input('borrower_mobile') . '%');
            }
            if ($request->filled('application_date')) {
                $searchSummary[] = "Application date is '" . $request->input('application_date') . "'";
                $date = $request->input('application_date');
                // $query->whereDate('created_at', $date);
                $query->where('created_at', 'like', '%' . $date . '%');
            }

            if ($request->filled('application_date_from') || $request->filled('application_date_to')) {
                $parseDate = function ($value) {
                    if (!$value) {
                        return null;
                    }
                    $value = trim($value);
                    foreach (['d/m/Y', 'Y-m-d'] as $format) {
                        try {
                            return Carbon::createFromFormat($format, $value);
                        } catch (\Exception $e) {
                        }
                    }

                    try {
                        return Carbon::parse($value);
                    } catch (\Exception $e) {
                        return null;
                    }
                };

                $fromDate = $parseDate($request->input('application_date_from'));
                $toDate = $parseDate($request->input('application_date_to'));

                if ($fromDate) {
                    $fromDate = $fromDate->startOfDay();
                }
                if ($toDate) {
                    $toDate = $toDate->endOfDay();
                }

                if ($fromDate && $toDate) {
                    $searchSummary[] = "Application date between '" . $fromDate->toDateString() . "' and '" . $toDate->toDateString() . "'";
                    $query->whereBetween('created_at', [$fromDate, $toDate]);
                } elseif ($fromDate) {
                    $searchSummary[] = "Application date from '" . $fromDate->toDateString() . "'";
                    $query->where('created_at', '>=', $fromDate);
                } elseif ($toDate) {
                    $searchSummary[] = "Application date to '" . $toDate->toDateString() . "'";
                    $query->where('created_at', '<=', $toDate);
                }
            }

            if ($request->filled('borrower_province')) {
                $query->where('state', 'like', '%' . $request->input('borrower_province') . '%');
            }
            if ($request->filled('employer')) {
                $searchSummary[] = "Employer contains '" . $request->input('employer') . "'";
                $query->where('employer', 'like', '%' . $request->input('employer') . '%');
            }
            if ($request->filled('loan_product')) {
                $searchSummary[] = "Loan product is '" . $request->input('loan_product') . "'";
                $query->where('loan_product', $request->input('loan_product'));
            }
            if ($request->filled('account_officer_code')) {
                $searchSummary[] = "Account officer is '" . $request->input('account_officer_code') . "'";
                $query->where('account_officer_code', $request->input('account_officer_code'));
            }
            if ($request->filled('application_status')) {
                $status = $request->input('application_status');
                $userRole = auth()->user()->staff->role->role_name ?? '';
                $isCreditRole = in_array($userRole, ['Credit Manager', 'Credit Department']);

                // Only Credit Manager/Department can filter by update_required
                if ($status == 'update_required' && !$isCreditRole) {
                    $status = null;
                }

                if ($status) {
                    $searchSummary[] = "Status is '" . $status . "'";
                    $query->where('status', $status);
                }
            }
            if ($request->filled('working_status_name_search')) {
                $query->whereIn('working_status', $request->input('working_status_name_search'));
            }
        }

        //when user types in the small search box above the Borrowers table
        if ($request->search['value'] != '') {
            $search = $request->search['value'];

            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', '%' . $search . '%')
                    ->orWhere('last_name', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('employer', 'like', '%' . $search . '%');
            });
        }

        // Apply status filter
        $hasStatusFilter = $request->filled('application_status');

        if ($request->has('type')) {
            $type = $request->query('type');

            if ($type == 'processing') {
                if (auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name) {
                    $query->where(function ($q) {
                        $user = auth()->user();
                        $role = $user->staff->role->role_name;

                        $isManager = str_contains(strtolower($role), 'manager');
                        $department = $isManager ? str_replace('Manager', 'Department', $role) : $role;

                        $q->where('in_charge', $user->email)
                            ->orWhere('in_charge', $role)
                            ->orWhere('in_charge', $department);
                    });
                }
            } elseif ($type == 'rejected') {
                $query->where('status', 'rejected');
            } elseif ($type == 'disbursed') {
                $query->where('status', 'approved');
            }
        } else {
            // Group this block too to avoid unwanted ORs
            if (!$hasStatusFilter) {
                $query->where(function ($q) {
                    $q->where('status', 'pending')
                        ->orWhere('status', 'in_progress')
                        ->orWhere('status', 'update_required');
                });
            }
        }

        //view borrowers of a branch
        // dd($myuser->HQ());
        //if current branch is the home_branch or HQ, show all borrowers, otherwise show branch borrowers
        // if(auth()->user()->branch_id == $myuser->HQ()->id){
        //     //view all borrowers in the company
        //     $borrowers = $query->where('company_id', auth()->user()->company_id)->orderBy('id', 'desc')->get();
        // }else{

        // }


        $start = $request->get('start', 0); // Offset
        $length = $request->get('length', 20); // Number of records per page
        $draw = $request->get('draw'); // Draw number for DataTables consistency

        // Apply sorting and pagination
        $userRole = auth()->user()->staff->role->role_name ?? '';
        $isCreditDept = in_array($userRole, ['Credit Manager', 'Credit Department']);

        if ($isCreditDept) {
            $query->orderByRaw("CASE WHEN LOWER(feedback) LIKE '%credit%' THEN 0 ELSE 1 END, id DESC");
        } else {
            $query->orderBy('id', 'desc');
        }

        $borrowers = $query
            ->paginate($length, ['*'], 'page', ($start / $length) + 1);

        // dd($borrowers);
        // var_dump($start, $length, $borrowers);

        $data = [];

        // dd($query->toSql());



        foreach ($borrowers as $borrower) {
            $topup = isset($borrower->customer_status) && $borrower->customer_status == 'Yes' ? 'Topup' : 'New';

            // Build verification status
            $verificationBadges = '';
            if ($borrower->bvnVerification && $borrower->bvnVerification->verified) {
                $verificationBadges .= '<span class="badge badge-success" style="margin-right:5px; font-size: 11px; padding: 3px 6px;">
                    <i class="fa fa-check"></i> BVN
                </span>';
            }
            if ($borrower->ninVerification && $borrower->ninVerification->verified) {
                $verificationBadges .= '<span class="badge badge-success" style="margin-right:5px; font-size: 11px; padding: 3px 6px;">
                    <i class="fa fa-check"></i> NIN
                </span>';
            }
            if ($borrower->bvnVerification && !$borrower->bvnVerification->verified) {
                $verificationBadges .= '<span class="badge badge-warning" style="margin-right:5px; font-size: 11px; padding: 3px 6px;">
                    <i class="fa fa-exclamation-triangle"></i> BVN
                </span>';
            }
            if ($borrower->ninVerification && !$borrower->ninVerification->verified) {
                $verificationBadges .= '<span class="badge badge-warning" style="margin-right:5px; font-size: 11px; padding: 3px 6px;">
                    <i class="fa fa-exclamation-triangle"></i> NIN
                </span>';
            }

            $html = "
        <div class=\"btn-group-horizontal {$topup}\" >
            {$verificationBadges}
            <br>
            <a type=\"button\" class=\"btn-xs bg-olive margin-right\" href=\"/borrowers/loan_application?application_id={$borrower->id}\">
                View
            </a>";

            if (auth()->user()->staff && auth()->user()->staff->role && (
                in_array(auth()->user()->staff->role->role_name, ['Credit Department', 'Credit Manager']) ||
                ($borrower->status == 'update_required' && auth()->user()->staff->role->role_name == 'Sales Department')
            )) {
                $html .= "<a type=\"button\" class=\"btn-xs bg-danger margin-right\" href=\"/loan-applications?application_id={$borrower->id}\">
                    Edit
                </a>";
            }

            // Add Credit Assessment Memo button for credit department
            if (auth()->user()->staff && auth()->user()->staff->role && (auth()->user()->staff->role->role_name == 'Credit Department' || auth()->user()->staff->role->role_name == 'Credit Manager')) {
                $html .= "<a type=\"button\" class=\"btn-xs bg-info margin-right\" href=\"/credit-assessment-memo/{$borrower->id}\" target=\"_blank\" title=\"View Credit Assessment Memo\">
                    <i class=\"fa fa-file-text\"></i> Memo
                </a>";
            }

            if (isset($borrower->customer_status) && $borrower->customer_status == 'Yes') {
                $html .= "<br><a type=\"button\" class=\"btn-xs bg-purple margin-right\" href=\"#\">
                    Top Up
                </a>";
            } else {
                $html .= "<br><a type=\"button\" class=\"btn-xs bg-olive margin-right\" href=\"#\">
                    New Loan
                </a>";
            }

            $html .= "</div>";

            $borrowerInfo = "
        <b>
             {$borrower->first_name} {$borrower->last_name}
        </b>";

            $businessName = $borrower->ippis ?? '';
            $uniqueNumber = number_format($borrower->loan_amount, 2) ?? '';
            $phone = $borrower->phone ?? '';
            $email = "
        <a onClick=\"javascript:window.open('mailto:{$borrower->email}', 'mail');event.preventDefault()\" href=\"mailto:{$borrower->email}\">
            {$borrower->email}
        </a>";

            if ($borrower->status == 'pending') {

                $deleteButton = "
        <a type=\"button\" class=\"btn btn-default btn-xs\" onclick=\"return confirm('Are you sure you want to update status to in-progress?')\" href=\"/borrowers/update_status?borrower_id={$borrower->id}\">
            <span class=\"fa fa-toggle-off\" aria-hidden=\"true\"></span>
        </a>";
            } else {

                $deleteButton = "
        <a type=\"button\" class=\"btn btn-default btn-xs\" onclick=\"return confirm('Are you sure?')\" href=\"#\">
            <span class=\"fa fa-toggle-on\" aria-hidden=\"true\"></span>
        </a>";
            }

            $ago = $borrower->in_charge_time != '' ? \Carbon\Carbon::parse($borrower->in_charge_time)->diffForHumans() : '';


            $borrowerData = [
                $html,
                $borrowerInfo,
                $businessName,
                $uniqueNumber,
                $phone,
                $email,
                $borrower->employer, // Total Paid
                $borrower->employment_date,
                ucwords(str_replace('_', ' ', $borrower->status)) . '<span style="font-size:9px;"><br> In Charge:<br>' . $borrower->in_charge . ' <br>' . $ago . '</span>', // Assuming this is the status
                $deleteButton
            ];

            $data[] = $borrowerData;
        }

        return response()->json([
            "draw" => $request->draw ??  1,
            "recordsTotal" => $borrowers->total(),
            "recordsFiltered" => $borrowers->total(),
            "data" => $data,
        ]);
    }

    private function buildFilteredBorrowersQuery(Request $request)
    {
        $query = Borrower::query();

        if ($request->has('search_borrowers')) {
            $query->where(function ($q) use ($request) {
                if ($request->filled('borrower_name')) {
                    $name  = trim($request->input('borrower_name'));
                    $words = array_values(array_filter(explode(' ', $name)));
                    $q->orWhere(function ($inner) use ($name, $words) {
                        if (count($words) >= 2) {
                            // Two-word search: try both orderings of first/last name
                            $inner->where(function ($a) use ($words) {
                                $a->where('first_name', 'like', '%' . $words[0] . '%')
                                    ->where('last_name',  'like', '%' . $words[1] . '%');
                            })->orWhere(function ($b) use ($words) {
                                $b->where('first_name', 'like', '%' . $words[1] . '%')
                                    ->where('last_name',  'like', '%' . $words[0] . '%');
                            });
                        } else {
                            // Single word: match either field
                            $inner->where('first_name', 'like', '%' . $name . '%')
                                ->orWhere('last_name',  'like', '%' . $name . '%');
                        }
                    });
                }
                if ($request->filled('borrower_unique_number')) {
                    $q->orWhere('unique_number', 'like', '%' . $request->input('borrower_unique_number') . '%');
                }
                if ($request->filled('borrower_email')) {
                    $q->orWhere('email', 'like', '%' . $request->input('borrower_email') . '%');
                }
                if ($request->filled('borrower_mobile')) {
                    $q->orWhere('phone', 'like', '%' . $request->input('borrower_mobile') . '%');
                }
                if ($request->filled('borrower_city')) {
                    $q->orWhere('city', 'like', '%' . $request->input('borrower_city') . '%');
                }
                if ($request->filled('borrower_province')) {
                    $q->orWhere('state', 'like', '%' . $request->input('borrower_province') . '%');
                }
                if ($request->filled('collector_access_id')) {
                    $q->orWhereIn('collector_access_id', $request->input('collector_access_id'));
                }
                if ($request->filled('working_status_name_search')) {
                    $q->orWhereIn('working_status', $request->input('working_status_name_search'));
                }
                if ($request->filled('employer')) {
                    $employer = $request->input('employer');
                    $q->orWhereHas('workInfo', function ($inner) use ($employer) {
                        $inner->where('employer_name', 'like', '%' . $employer . '%');
                    });
                }
            });
        }

        // Status filter dropdown above the table
        if ($request->filled('status_filter')) {
            switch ($request->input('status_filter')) {
                case 'migrated':
                    $query->where('kyc_status', 'is_migrated_user');
                    break;
                case 'pending':
                    $query->where('kyc_status', 'pending');
                    break;
                case 'active':
                    $query->where('status', 'active');
                    break;
                case 'inactive':
                    $query->where('status', 'blocked');
                    break;
                case 'pnd':
                    $query->where('status', 'pnd');
                    break;
            }
        }

        return $query;
    }

    public function process_borrowers_branch(Request $request)
    {
        $query = $this->buildFilteredBorrowersQuery($request);

        //when user types in the small search box above the Borrowers table
        if (($request->search['value'] ?? '') != '') {
            $search = $request->search['value'];
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', '%' . $search . '%')
                    ->orWhere('last_name', 'like', '%' . $search . '%')
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%' . $search . '%'])
                    ->orWhere('phone', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('unique_number', 'like', '%' . $search . '%');
            });
        }


        //view borrowers of a branch
        // dd($myuser->HQ());
        //if current branch is the home_branch or HQ, show all borrowers, otherwise show branch borrowers
        // if(auth()->user()->branch_id == $myuser->HQ()->id){
        //     //view all borrowers in the company
        //     $borrowers = $query->where('company_id', auth()->user()->company_id)->orderBy('id', 'desc')->get();
        // }else{

        // }


        $start = $request->get('start', 0); // Offset
        $length = $request->get('length', 20); // Number of records per page
        $draw = $request->get('draw'); // Draw number for DataTables consistency

        // Apply sorting and pagination
        $borrowers = $query->orderBy('id', 'desc')
            ->paginate($length, ['*'], 'page', ($start / $length) + 1);

        // var_dump($start, $length, $borrowers);

        $data = [];




        foreach ($borrowers as $borrower) {
            $html = "
        <div class=\"btn-group-horizontal\">
            <a type=\"button\" class=\"btn-xs bg-olive margin-right\" href=\"/loans/view_loans_borrower?borrower_id={$borrower->id}\">
                Loans
            </a>
            <a type=\"button\" class=\"btn-xs bg-blue\" href=\"/savings/view_savings_borrower?borrower_id={$borrower->id}\">
                Savings
            </a>
        </div>";

            $borrowerInfo = "
        <a href=\"/borrowers/kyc-review?borrower_id={$borrower->id}\" title=\"View KYC\">
            <b>{$borrower->title} {$borrower->first_name} {$borrower->last_name}</b>
        </a>";

            $createdAt = $borrower->created_at ? $borrower->created_at->format('d M Y, h:i A') : '—';
            // The mobile API stamps this on every login that sends a location; there is no
            // dedicated last-login column, so a login without a location is not reflected.
            $lastLogin = $borrower->last_location_logged_at ? $borrower->last_location_logged_at->format('d M Y, h:i A') : '—';
            $phone = $borrower->phone ?? '';
            $email = "
        <a onClick=\"javascript:window.open('mailto:{$borrower->email}', 'mail');event.preventDefault()\" href=\"mailto:{$borrower->email}\">
            {$borrower->email}
        </a>";

            $editButton = "
        <a type=\"button\" class=\"btn btn-default btn-xs\" href=\"/borrowers/add_borrower?borrower_id={$borrower->id}\">
            <span class=\"fa fa-pencil\" aria-hidden=\"true\"></span>
        </a>";

            // Borrower delete is hidden for everyone (kept for reference):
            // $deleteButton = "
            // <a type=\"button\" actionconfirm=\"delete borrower\" class=\"btn btn-default btn-xs confirm_action\" onclick=\"return confirm('Are you sure?')\" href=\"/borrowers/delete_borrower?borrower_id={$borrower->id}\">
            // <span class=\"fa fa-trash\" aria-hidden=\"true\"></span>
            // </a>";
            $deleteButton = '';

            $borrowerData = [
                $html,
                $borrowerInfo,
                $createdAt,
                $lastLogin,
                $phone,
                $email,
                $borrower->status ? ucwords(str_replace('_', ' ', $borrower->status)) : '—',
                $editButton . $deleteButton
            ];

            $data[] = $borrowerData;
        }

        return response()->json([
            "draw" => $request->draw ??  1,
            "recordsTotal" => $borrowers->total(),
            "recordsFiltered" => $borrowers->total(),
            "data" => $data
        ]);
    }

    public function exportBorrowersBranch(Request $request)
    {
        $query = $this->buildFilteredBorrowersQuery($request)
            ->select('borrowers.*')
            ->withSum('OpenLoans', 'loan_amount')
            ->addSelect([
                'savings_account_numbers' => Savings::selectRaw("GROUP_CONCAT(account_number SEPARATOR ', ')")
                    ->whereColumn('savings.borrower_id', 'borrowers.id'),
            ])
            ->orderByDesc('id');

        $filename = 'borrowers-export_' . now()->format('Y-m-d_His') . '.csv';

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\BorrowersExport($query), $filename, \Maatwebsite\Excel\Excel::CSV);
    }

    /**
     * Borrowers who transacted (savings_transactions) within a given start/end
     * window, with identity/profile detail for audit review — name, accounts,
     * contact/address, BVN/NIN, QoreID verification status, and how many
     * transactions they made in that window.
     */
    public function exportTransactionActivity(Request $request)
    {
        $request->validate([
            'start_datetime' => 'required|date',
            'end_datetime' => 'required|date|after_or_equal:start_datetime',
        ]);

        $start = Carbon::parse($request->input('start_datetime'));
        $end = Carbon::parse($request->input('end_datetime'));
        $companyId = auth()->user()->company_id;

        $query = Borrower::where('company_id', $companyId)
            ->whereHas('transactions', function ($q) use ($start, $end) {
                $q->whereBetween('created_at', [$start, $end]);
            })
            ->select('borrowers.*')
            ->withCount(['transactions as transaction_count' => function ($q) use ($start, $end) {
                $q->whereBetween('created_at', [$start, $end]);
            }])
            ->addSelect([
                'savings_account_numbers' => Savings::selectRaw("GROUP_CONCAT(account_number SEPARATOR ', ')")
                    ->whereColumn('savings.borrower_id', 'borrowers.id'),
                'qoreid_summary' => IdentityVerification::withoutGlobalScopes()
                    ->selectRaw("GROUP_CONCAT(CONCAT(UPPER(type), ': ', IF(verified, 'Verified', 'Not Verified')) SEPARATOR ' | ')")
                    ->whereColumn('identity_verifications.borrower_id', 'borrowers.id'),
                // Most recent known position as of the end of the reporting window —
                // not just "latest ever", since a ping from long after this activity
                // isn't where they actually were during it.
                'geo_latitude' => DB::table('borrower_locations')
                    ->select('latitude')
                    ->whereColumn('borrower_locations.borrower_id', 'borrowers.id')
                    ->where('recorded_at', '<=', $end)
                    ->orderByDesc('recorded_at')
                    ->limit(1),
                'geo_longitude' => DB::table('borrower_locations')
                    ->select('longitude')
                    ->whereColumn('borrower_locations.borrower_id', 'borrowers.id')
                    ->where('recorded_at', '<=', $end)
                    ->orderByDesc('recorded_at')
                    ->limit(1),
            ])
            ->orderByDesc('id');

        $filename = 'borrower-transaction-activity_'
            . $start->format('Y-m-d_Hi') . '_to_' . $end->format('Y-m-d_Hi')
            . '_' . now()->format('His') . '.csv';

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\BorrowerTransactionActivityExport($query), $filename, \Maatwebsite\Excel\Excel::CSV);
    }

    public function process_borrowers_groups_branch(Request $request)
    {

        // Retrieve search parameters from the request
        $searchGroups = $request->query('search_groups', null);
        $groupName = $request->query('group_name', '');
        $loanOfficerIds = $request->query('loan_officer_ids', []);


        // Start query on BorrowersGroup model
        $query = DB::table('borrowers_group');

        // Apply search filters
        if ($searchGroups) {

            if (!empty($groupName)) {
                $query->where('borrowers_group.group_name', 'LIKE', '%' . $groupName . '%');
            }

            if (!empty($loanOfficerIds)) {
                // Join with the borrowers_groups_members table to filter by loan officers
                $query->join('borrowers_group_members', 'borrowers_group.id', '=', 'borrowers_group_members.group_id')
                    ->whereIn('borrowers_group.loan_officer', $loanOfficerIds)
                    ->select('borrowers_group.*'); // Ensure only the borrowers_group fields are selected
            }
        }

        // Execute query
        $groups = $query->get();

        // Prepare data for response
        $data = [];

        foreach ($groups as $group) {
            $groupMembers = DB::table('borrowers_group_members')
                ->join('borrowers', 'borrowers_group_members.borrower_id', '=', 'borrowers.id')
                ->where('borrowers_group_members.group_id', $group->id)
                ->select('borrowers.first_name', 'borrowers.last_name')
                ->get();

            // Prepare the group members names
            $memberNames = $groupMembers->map(function ($member) {
                return "{$member->first_name} {$member->last_name}";
            })->implode(', ');

            $groupLeader = Borrower::find($group->group_leader);
            $fname = null !== $groupLeader ? $groupLeader->first_name : '';
            $lname =  null !== $groupLeader ? $groupLeader->last_name : '';
            $groupLeaderName = $fname . ' ' . $lname;


            // Prepare the HTML fragments for each group
            $html = "
                <div class=\"btn-group-horizontal\">
                    <a type=\"button\" class=\"btn-xs bg-olive margin-right\" href=\"/borrowers/groups/view_group_details?group_id={$group->id}\">
                        View
                    </a>
                </div>";

            $editButton = "
                    <a type=\"button\" class=\"btn btn-default btn-xs\" href=\"/borrowers/groups/add_borrowers_group?edit_group=1&group_id={$group->id}\">
                        <span class=\"fa fa-pencil\" aria-hidden=\"true\"></span>
                    </a>";

            // Group delete is hidden for everyone (kept for reference):
            // $deleteButton = "
            // <a type=\"button\" onclick=\"return confirm('Are you sure? This account cannot be reversed')\" actionconfirm=\"delete group\" class=\"btn btn-default btn-xs confirm_action\" href=\"/borrowers/groups/view_borrowers_groups_branch?delete_group=delete&group_id={$group->id}\">
            // <span class=\"fa fa-trash\" aria-hidden=\"true\"></span>
            // </a>";
            $deleteButton = '';

            $groupData = [
                $html,
                $group->group_name,
                $memberNames,
                $groupLeaderName,
                $group->collector_name,
                $group->meeting_schedule,
                $editButton . $deleteButton
            ];

            $data[] = $groupData;
        }

        // Return the JSON response
        return response()->json([
            "draw" => 1,
            "recordsTotal" => count($data),
            "recordsFiltered" => count($data),
            "data" => $data
        ]);
    }

    public function deleteApplication(Request $request)
    {
        // Get the borrower ID from the query string
        $application_id = $request->query('borrower_id');

        // Find the borrower by ID
        $application = LoanApplication::find($application_id);

        // Check if the borrower exists
        if ($application) {

            // Delete the borrower
            $application->delete(); //soft delete here

            // Redirect back with success message
            return redirect()->back()->with('success', 'Loan Application and related data deleted successfully!');
            // return redirect()->route('borrowers.index')->with('message', 'Borrower deleted successfully!');
        } else {
            // Redirect back with error message
            return redirect()->back()->with('error', 'Loan Application not found!');
        }
    }


    public function view_group_details(Request $request)
    {


        $queryParams = $request->query->all();
        $queryString = http_build_query($queryParams);

        // Append the query string to the URL
        $params = !empty($queryString) ? '&' . $queryString : '';
        $page = '?page_current=view_borrowers_groups_branch';
        $url = '/borrowers/groups/process_borrowers_groups_branch' . $page . $params;
        $active = 'borrowers';
        return view('borrowers.view_group_details', compact('url', 'active'));
    }

    /**
     * Generate or view credit assessment memo for a loan application
     */
    public function fetchMbsStatement($loanApplicationId)
    {
        $loanApplication = LoanApplication::findOrFail($loanApplicationId);

        // Find mbs_token and mbs_pin stored in any section of application->data
        $mbsToken = null;
        $mbsPin   = null;
        foreach ($loanApplication->data ?? [] as $value) {
            if (is_array($value)) {
                if (!empty($value['mbs_token'])) $mbsToken = $value['mbs_token'];
                if (!empty($value['mbs_pin']))   $mbsPin   = $value['mbs_pin'];
            }
        }

        if (!$mbsToken || !$mbsPin) {
            return redirect()->back()->with('error', 'No bank statement credentials found for this application.');
        }

        // Check that the statement is ready before fetching
        $feedbackResult = app(MyBankStatementService::class)->getFeedbackByTicketNo($mbsToken);

        if (!$feedbackResult['ok']) {
            return redirect()->back()->with('error', 'Could not verify bank statement status: ' . ($feedbackResult['message'] ?? 'Please try again shortly.'));
        }

        $statementStatus = $feedbackResult['data']['result']['status'] ?? '';
        $feedbackMsg     = $feedbackResult['data']['result']['feedback'] ?? '';

        $readyStatuses = ['completed', 'sent'];
        if (!in_array(strtolower($statementStatus), $readyStatuses)) {
            $detail = $feedbackMsg ? " — {$feedbackMsg}" : '';
            return redirect()->back()->with('error', "Bank statement is not ready yet (status: {$statementStatus}{$detail}). Please try again shortly.");
        }

        $result = app(MyBankStatementService::class)->getStatementJSONObject($mbsToken, $mbsPin);

        if ($result['ok']) {
            // ── JSON path ──────────────────────────────────────────────────────
            $statementJson = $result['data']['result'] ?? null;

            // Save raw JSON to storage before any parsing
            $jsonStoredPath = 'loan_docs/' . $loanApplication->id . '/mbs_bank_statement.json';
            $jsonStoredPath = app(FileUploadService::class)->put($jsonStoredPath, $statementJson ?? '');

            $existingJson = \App\Models\LoanFile::where('loan_id', $loanApplication->id)
                ->where('field_key', 'bank_statement')
                ->first();

            if ($existingJson) {
                $existingJson->file = $jsonStoredPath;
                $existingJson->save();
            } else {
                \App\Models\LoanFile::create([
                    'loan_id'   => $loanApplication->id,
                    'field_key' => 'bank_statement',
                    'file'      => $jsonStoredPath,
                ]);
            }

            $statement = $statementJson ? json_decode($statementJson, true) : null;

            if (!is_array($statement)) {
                return redirect()->back()->with('error', 'Bank statement returned an invalid format.');
            }

            $transactions = collect($statement['Details'] ?? [])->map(function ($row) {
                try {
                    $date = Carbon::createFromFormat('n/j/Y', $row['PTransactionDate'])->format('Y-m-d');
                } catch (\Exception $e) {
                    $date = $row['PTransactionDate'] ?? null;
                }
                return [
                    'Date'      => $date,
                    'Narration' => $row['PNarration'] ?? '',
                    'Credit'    => (float) ($row['PCredit'] ?? 0),
                    'Debit'     => (float) ($row['PDebit'] ?? 0),
                    'Balance'   => (float) ($row['PBalance'] ?? 0),
                ];
            })->values()->all();

            $loanApplication->bank_statement_summary = $statement;
            $loanApplication->data = array_merge($loanApplication->data ?? [], [
                'bank_statement_transactions' => $transactions,
            ]);
            $loanApplication->save();
        } else {
            // ── PDF fallback (bank doesn't support JSON, e.g. Stanbic IBTC) ───
            $pdfResult = app(MyBankStatementService::class)->getPDFStatement($mbsToken);

            if (!$pdfResult['ok']) {
                return redirect()->back()->with('error', 'Bank statement not available yet: ' . ($pdfResult['message'] ?? 'Please try again shortly.'));
            }

            $pdfContent = base64_decode($pdfResult['data']['result'] ?? '');
            if (!$pdfContent) {
                return redirect()->back()->with('error', 'Bank statement PDF returned empty content.');
            }

            // Save PDF to permanent storage before parsing
            $storedPath = 'loan_docs/' . $loanApplication->id . '/mbs_bank_statement.pdf';
            $storedPath = app(FileUploadService::class)->put($storedPath, $pdfContent);

            $existing = \App\Models\LoanFile::where('loan_id', $loanApplication->id)
                ->where('field_key', 'bank_statement')
                ->first();

            if ($existing) {
                $existing->file = $storedPath;
                $existing->save();
            } else {
                \App\Models\LoanFile::create([
                    'loan_id'   => $loanApplication->id,
                    'field_key' => 'bank_statement',
                    'file'      => $storedPath,
                ]);
            }

            $tmpPath = tempnam(sys_get_temp_dir(), 'mbs_stmt_') . '.pdf';
            file_put_contents($tmpPath, $pdfContent);

            try {
                $uploadedFile = new \Illuminate\Http\UploadedFile(
                    $tmpPath,
                    'mbs_statement.pdf',
                    'application/pdf',
                    null,
                    true
                );

                $extracted = app(\App\Services\BankStatementExtractionService::class)->extract($uploadedFile, ['password' => $mbsPin]);
            } catch (\Throwable $e) {
                @unlink($tmpPath);
                return redirect()->back()->with('error', 'Could not parse bank statement PDF: ' . $e->getMessage());
            }

            @unlink($tmpPath);

            $transactions = collect($extracted['transactions'] ?? [])->map(fn($t) => [
                'Date'      => $t['date']      ?? null,
                'Narration' => $t['narration'] ?? '',
                'Credit'    => (float) ($t['credit']  ?? 0),
                'Debit'     => (float) ($t['debit']   ?? 0),
                'Balance'   => isset($t['balance']) ? (float) $t['balance'] : null,
            ])->values()->all();

            if (empty($transactions)) {
                return redirect()->back()->with('error', 'No transactions found in bank statement PDF.');
            }

            $loanApplication->bank_statement_summary = [
                'source'      => 'mbs_pdf',
                'file_type'   => $extracted['file_type'] ?? 'pdf',
                'metadata'    => $extracted['metadata']  ?? [],
                'diagnostics' => $extracted['diagnostics'] ?? [],
            ];
            $loanApplication->data = array_merge($loanApplication->data ?? [], [
                'bank_statement_transactions' => $transactions,
            ]);
            $loanApplication->save();
        }

        return redirect()->back()->with('success', 'Bank statement fetched successfully (' . count($transactions) . ' transactions).');
    }

    public function generateMemo($loanApplicationId)
    {
        $processUrl = route('memo.process', ['loanApplicationId' => $loanApplicationId, 'type' => 'generate']);
        return view('memo_loading', ['processUrl' => $processUrl]);
    }

    /**
     * Force-regenerate credit assessment memo for a loan application
     */
    public function regenerateMemo($loanApplicationId)
    {
        $processUrl = route('memo.process', ['loanApplicationId' => $loanApplicationId, 'type' => 'regenerate']);
        return view('memo_loading', ['processUrl' => $processUrl]);
    }

    /**
     * Process memo generation/regeneration and return JSON (called by the loading page via fetch).
     * Runs the full credit assessment (MemoPipeline) and stores it as a new version.
     */
    public function processMemo($loanApplicationId)
    {
        $type = request('type', 'generate');

        try {
            $loanApplication = LoanApplication::findOrFail($loanApplicationId);

            $needsGeneration = $type === 'regenerate'
                || (new CreditAssessmentService())->isMemoInvalid($loanApplication->data['credit_assessment_memo'] ?? null);

            if ($needsGeneration) {
                $result = app(MemoPipeline::class)->run($loanApplication, auth()->id());
                Log::info('Credit Assessment Memo generated for Loan Application', [
                    'loan_application_id' => $loanApplication->id,
                    'assessment_id' => $result['assessment_id'],
                    'model' => $result['model_used'],
                    'cost_usd' => $result['cost_usd'],
                ]);
            }

            return response()->json(['redirect' => "/credit-assessment-memo/{$loanApplicationId}"]);
        } catch (\Exception $e) {
            Log::error('Failed to process credit assessment memo', [
                'loan_application_id' => $loanApplicationId,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Failed to generate credit assessment memo. Please try again.'], 500);
        }
    }

    /**
     * Update a specific editable section of the credit assessment memo's raw markdown.
     */
    public function updateMemoSection(Request $request, $loanApplicationId)
    {
        $request->validate([
            'section'   => 'required|in:description_of_obligor,risk_row,conditions_precedent',
            'content'   => 'required|string|max:20000',
            'risk_name' => 'required_if:section,risk_row|string|max:200',
        ]);

        $loanApplication = LoanApplication::findOrFail($loanApplicationId);
        $data = $loanApplication->data ?? [];
        $memo = $data['credit_assessment_memo'] ?? [];

        if (empty($memo['raw_memo'])) {
            return response()->json(['error' => 'No memo content found to update.'], 422);
        }

        $rawMemo = $memo['raw_memo'];
        $section = $request->input('section');
        $content = trim($request->input('content'));

        switch ($section) {
            case 'description_of_obligor':
                $rawMemo = preg_replace_callback(
                    '/(#{1,6}[^\n]*?description of obligor[^\n]*\n)(.*?)(?=\n#{1,6}|\z)/si',
                    function ($matches) use ($content) {
                        return $matches[1] . "\n" . $content . "\n\n";
                    },
                    $rawMemo
                );
                break;

            case 'risk_row':
                $riskName    = trim($request->input('risk_name', ''));
                $escapedName = preg_quote($riskName, '/');
                $rawMemo = preg_replace_callback(
                    "/(\|\\s*{$escapedName}\\s*\|)([^|\n]*)(\|)/i",
                    function ($matches) use ($content) {
                        return $matches[1] . ' ' . $content . ' ' . $matches[3];
                    },
                    $rawMemo
                );
                break;

            case 'conditions_precedent':
                $rawMemo = preg_replace_callback(
                    '/(\*{0,2}Conditions Precedent[^\n]*\*{0,2}\s*\n)(.*?)(?=\n#{1,6}|\z)/si',
                    function ($matches) use ($content) {
                        return $matches[1] . $content . "\n\n";
                    },
                    $rawMemo
                );
                break;
        }

        // Every officer edit is a new version: the AI draft is kept, and the
        // difference between the two is feedback the memo learns from.
        DB::transaction(function () use ($loanApplication, $rawMemo, $section) {
            $parent = DB::table('credit_assessments')->where('loan_application_id', $loanApplication->id)->orderByDesc('version')->first();
            app(MemoPipeline::class)->storeVersion($loanApplication, [
                'kind' => 'officer_edit',
                'parent_id' => $parent->id ?? null,
                'feature_set_id' => $parent->feature_set_id ?? null,
                'prompt_version' => $parent->prompt_version ?? null,
                'model_used' => $parent->model_used ?? null,
                'raw_memo' => $rawMemo,
                'structured' => $parent->structured ?? null,
                'risk' => $parent->risk ?? null,
                'comparables' => $parent->comparables ?? null,
                'knowledge_ids' => $parent->knowledge_ids ?? null,
                'edited_section' => $section,
                'created_by' => auth()->id(),
            ]);
        });

        return response()->json(['success' => true, 'message' => 'Section updated successfully.']);
    }

    /**
     * An officer's rating of one memo section (1–5) — the signal used to judge
     * prompt and model changes.
     */
    public function memoFeedback(Request $request, $loanApplicationId)
    {
        $validated = $request->validate([
            'assessment_id' => 'required|integer',
            'section' => 'required|string|max:60',
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $loanApplication = LoanApplication::findOrFail($loanApplicationId);
        $assessment = DB::table('credit_assessments')
            ->where('id', $validated['assessment_id'])
            ->where('loan_application_id', $loanApplication->id)
            ->first(['id']);
        if (! $assessment) {
            return response()->json(['error' => 'Assessment not found for this application.'], 404);
        }

        DB::table('credit_feedback')->insert([
            'company_id' => $loanApplication->company_id,
            'assessment_id' => $assessment->id,
            'loan_application_id' => $loanApplication->id,
            'section' => $validated['section'],
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'user_id' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Officer-verified facts. Recomputes figures, policy and risk in code (no
     * LLM call), stores them as a new version, and adds the application to the
     * evaluation set with these facts as ground truth.
     */
    public function memoFacts(Request $request, $loanApplicationId)
    {
        $request->validate(['facts' => 'required|array']);
        $loanApplication = LoanApplication::findOrFail($loanApplicationId);

        $result = app(\App\Services\CreditAi\FactCorrection::class)->apply($loanApplication, (array) $request->input('facts'), auth()->id());

        return redirect("/credit-assessment-memo/{$loanApplication->id}")
            ->with('success', "Facts verified. Risk grade {$result['risk']['grade']}, recommendation: {$result['risk']['recommendation']}.");
    }

    public function crcCheck(Request $request)
    {
        $validated = $request->validate([
            'application_id' => 'required|integer',
            'bvn' => 'nullable|string|max:11',
        ]);

        $application = LoanApplication::findOrFail($validated['application_id']);
        $bvn = $validated['bvn'] ?: (string) $application->bvn;

        if ($bvn === '') {
            return response()->json([
                'ok' => false,
                'message' => 'BVN is required to run CRC check.',
            ], 422);
        }



        if (!$application->loan_amount) {
            return response()->json([
                'ok' => false,
                'message' => 'Loan amount is required to run CRC check.',
            ], 422);
        }
        $crcService = new \App\Services\CRCService();
        $result = $crcService->searchByBvn($bvn, (float) ($application->loan_amount ?? 0));

        if (!$result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'] ?? 'CRC check failed.',
            ]);
        }

        $searchResults = [];
        $referenceNo = null;
        $responseData = $result['data'] ?? [];

        if (isset($responseData['ConsumerSearchResultResponse'])) {
            $response = $responseData['ConsumerSearchResultResponse'];
            $referenceNo = $response['REFERENCENO'] ?? null;
            $searchResults = $response['BODY']['SEARCHRESULTLIST'] ?? [];
        }

        return response()->json([
            'ok' => true,
            'reference_no' => $referenceNo,
            'results' => $searchResults,
        ]);
    }

    public function crcMergeReport(Request $request)
    {
        $validated = $request->validate([
            'application_id' => 'required|integer',
            'reference_no' => 'required|string',
            'primary_bureau_id' => 'required|string',
            'bureau_ids' => 'required|array|min:1',
            'bureau_ids.*' => 'required|string',
        ]);

        $application = LoanApplication::findOrFail($validated['application_id']);

        $crcService = new \App\Services\CRCService();
        $result = $crcService->getMergedReport(
            $validated['reference_no'],
            $validated['primary_bureau_id'],
            $validated['bureau_ids']
        );

        if (!$result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'] ?? 'CRC merge report failed.',
            ]);
        }

        return response()->json([
            'ok' => true,
            'data' => $result['data'],
        ]);
    }

    public function creditRegistrySearch(Request $request)
    {
        $validated = $request->validate([
            'application_id' => 'required|integer',
            'bvn' => 'nullable|string|max:11',
        ]);

        $application = LoanApplication::findOrFail($validated['application_id']);
        $bvn = $validated['bvn'] ?: (string) $application->bvn;

        if ($bvn === '') {
            return response()->json([
                'ok' => false,
                'message' => 'BVN is required to run Credit Registry search.',
            ], 422);
        }

        $service = new \App\Services\CreditRegistryService();

        $loginResult = $service->login();
        if (!$loginResult['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $loginResult['message'] ?? 'Credit Registry login failed.',
            ]);
        }

        $sessionCode = $loginResult['data']['SessionCode'] ?? null;
        if (!$sessionCode) {
            return response()->json([
                'ok' => false,
                'message' => 'No session code returned from Credit Registry.',
            ]);
        }

        $searchResult = $service->findSummary($sessionCode, $bvn);
        if (!$searchResult['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $searchResult['message'] ?? 'Credit Registry search failed.',
            ]);
        }

        return response()->json([
            'ok' => true,
            'session_code' => $sessionCode,
            'data' => $searchResult['data'],
        ]);
    }

    public function creditRegistryReport(Request $request)
    {
        $validated = $request->validate([
            'application_id' => 'required|integer',
            'session_code' => 'required|string',
            'customer_registry_id' => 'required|string',
            'enquiry_reason' => 'nullable|string',
        ]);

        LoanApplication::findOrFail($validated['application_id']);

        $service = new \App\Services\CreditRegistryService();
        $result = $service->getReport204(
            $validated['session_code'],
            $validated['customer_registry_id'],
            $validated['enquiry_reason'] ?? 'KYCCheck'
        );

        if (!$result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'] ?? 'Credit Registry report failed.',
            ]);
        }

        return response()->json([
            'ok' => true,
            'data' => $result['data'],
        ]);
    }
}

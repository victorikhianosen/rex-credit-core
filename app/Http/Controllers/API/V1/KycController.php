<?php


namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\KycDocument;
use App\Models\Savings;
use App\Scopes\CompanyScope;
use Illuminate\Http\Request;
use App\Services\TierChecklistService;
use App\Services\QoreIdVerificationService;
use App\Services\FileUploadService;

use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KycController extends Controller
{
    use ApiResponse;

    protected function formatChecklistItem(string $key): array
    {
        return [
            'key' => $key,
            'label' => ucwords(str_replace(['_', '-'], ' ', $key)),
        ];
    }

    protected function buildChecklist(Borrower $borrower, ?BusinessApplication $businessApplication = null)
    {
        // Fetch the checklist based on the borrower's tier
        return TierChecklistService::getChecklist($borrower, $businessApplication);
    }

    public function profileAll(Request $request)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $uploads = app(FileUploadService::class);
        $accountNumber = $request->query('account_number');

        if ($accountNumber) {
            $savings = Savings::withoutGlobalScope(CompanyScope::class)
                ->where('account_number', $accountNumber)
                ->where('borrower_id', $borrower->id)
                ->where('company_id', $borrower->company_id)
                ->first();

            if (!$savings) {
                return $this->error('Savings account not found.', 404);
            }

            return $this->success(
                $this->buildAccountProfile($savings, $uploads),
                'Profile retrieved successfully'
            );
        }

        $accounts = Savings::withoutGlobalScope(CompanyScope::class)
            ->where('borrower_id', $borrower->id)
            ->where('company_id', $borrower->company_id)
            ->get();

        $profiles = $accounts->map(fn($s) => $this->buildAccountProfile($s, $uploads))->values()->all();

        return $this->success(['profiles' => $profiles], 'Profiles retrieved successfully');
    }

    public function profileCompletion(Request $request)
    {
        $request->validate([
            'account_number' => 'required|string',
        ]);

        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $accountNumber = $request->query('account_number');
        $savings = Savings::withoutGlobalScope(CompanyScope::class)
            ->where('account_number', $accountNumber)
            ->where('borrower_id', $borrower->id)
            ->where('company_id', $borrower->company_id)
            ->first();

        if (!$savings) {
            return $this->error('Savings account not found for this account number.', 404);
        }

        $profile = $this->buildAccountProfile($savings, app(FileUploadService::class));
        $completion = $profile['completion'];

        if ($completion === null) {
            return $this->error('Checklist configuration not found.', 404);
        }

        return $this->success([
            'account_number'             => $accountNumber,
            'account_type'               => $profile['account_type'],
            'percentage'                 => $completion['percentage'],
            'total_items'                => $completion['total_items'],
            'completed_count'            => $completion['completed_count'],
            'completed_items'            => $completion['completed_items'],
            'pending_items'              => $completion['pending_items'],
            'pending_uploaded_documents' => $completion['pending_uploaded_documents'],
            'has_rejected_documents'     => $completion['has_rejected_documents'] ?? false,
        ], 'Profile completion retrieved successfully');
    }

    public function buildAccountProfile(Savings $savings, FileUploadService $uploads): array
    {
        $borrower = $savings->borrower;
        $accountType = strtolower((string) ($savings->account_type ?? $borrower->customer_type ?? 'individual'));
        $borrower->customer_type = $accountType;

        $business = null;
        if ($accountType === 'business') {
            $business = $savings->business_id
                ? BusinessApplication::withoutGlobalScope(CompanyScope::class)->find($savings->business_id)
                : BusinessApplication::withoutGlobalScope(CompanyScope::class)->where('borrower_id', $borrower->id)->latest()->first();

            if ($business && !empty($business->business_type)) {
                $borrower->business_type = $business->business_type;
            }
        }

        $checklist = $this->buildChecklist($borrower, $business);
        $rejectedDocuments = $this->getRejectedDocumentsMap($borrower, $business);
        $completion = (isset($checklist['status']) && $checklist['status'] === 'error')
            ? ['percentage' => 0, 'total_items' => 0, 'completed_count' => 0, 'completed_items' => [], 'pending_items' => [], 'pending_uploaded_documents' => [], 'has_rejected_documents' => false]
            : $this->walkChecklist($checklist, $rejectedDocuments);

        $borrowerData = [
            'borrower_id'   => base64_encode($borrower->id),
            'first_name'    => $borrower->first_name,
            'middle_name'   => $borrower->middle_name,
            'last_name'     => $borrower->last_name,
            'gender' => $borrower->gender,
            'email'         => $borrower->email,
            'phone'         => $borrower->phone,
            'city'          => $borrower->city,
            'state'         => $borrower->state,
            'lga'           => $borrower->lga,
            'address'       => $borrower->address,
            'credit_score'   => $borrower->credit_score,
            'customer_type' => $accountType,
            'kyc_status'    => $borrower->kyc_status,
            'kyc_tier'      => $borrower->kyc_tier,
            'status'        => $borrower->status,
            'photo'         => $uploads->displayUrl($borrower->photo),
            'photo_url'     => $uploads->displayUrl($borrower->photo),
            'photo_path'    => $borrower->photo,
        ];

        $businessData = null;
        if ($business) {
            $nextOfKin = $borrower->nextOfKin;
            $logoPath = $business->logo ?: KycDocument::where('borrower_id', $business->borrower_id)
                ->where('document_type', 'business_logo')
                ->latest()
                ->value('file_path');

            $businessData = [
                'business_id'              => base64_encode($business->id),
                'business_name'            => $business->business_name,
                'business_type'            => $business->business_type,
                'industry'                 => $business->industry,
                'business_address'         => $business->business_address,
                'status'                   => $business->status,
                'cac_regno'                => $business->cac_regno,
                'date_of_incorporation'    => $business->date_of_incorporation,
                'website'                  => $business->website,
                'city'                     => $business->city,
                'state'                    => $business->state,
                'lga'                      => $business->lga,
                'tax_id'                   => $business->tax_id,
                'logo'                     => $uploads->displayUrl($logoPath),
                'years_at_office_location' => $business->years_at_office_location,
                'next_of_kin_name'         => $nextOfKin ? trim("{$nextOfKin->first_name} {$nextOfKin->last_name}") : null,
                'next_of_kin_phone'        => $nextOfKin?->phone,
                'next_of_kin_relationship' => $nextOfKin?->relationship,
            ];
        }

        return [
            'account_number'    => $savings->account_number,
            'account_type'      => $accountType,
            'account_name'      => $savings->account_name,
            'available_balance' => $savings->available_balance,
            'borrower'          => $borrowerData,
            'business'          => $businessData,
            'completion'        => $completion,
        ];
    }

    /**
     * Rejected KycDocument rows for this borrower/business keyed by document_type,
     * so a rejected upload can be distinguished from one that was never made.
     */
    private function getRejectedDocumentsMap(Borrower $borrower, ?BusinessApplication $business): array
    {
        $query = KycDocument::where('borrower_id', $borrower->id)->where('status', 'rejected');

        if ($business) {
            $query->where(function ($q) use ($business) {
                $q->where('business_id', $business->id)->orWhereNull('business_id');
            });
        }

        return $query->get()->keyBy('document_type')->map(fn ($doc) => [
            'reason'      => $doc->remarks,
            'rejected_at' => optional($doc->verified_at)->toDateTimeString(),
        ])->all();
    }

    private function walkChecklist(array $checklist, array $rejectedDocuments = []): array
    {
        $uploadDocumentFields = [
            'form_c02', 'form_c07', 'cac_certificate', 'utility_bill', 'memart',
            'board_resolution', 'employment_letter', 'proof_of_income',
            'photo', 'valid_id', 'business_name_application',
        ];

        $completed = [];
        $pending = [];
        $pendingDocuments = [];
        $total = 0;
        $completedCount = 0;
        $hasRejectedDocuments = false;

        $walk = function ($node) use (&$walk, &$completed, &$pending, &$pendingDocuments, &$total, &$completedCount, &$hasRejectedDocuments, $uploadDocumentFields, $rejectedDocuments) {
            foreach ($node as $key => $value) {
                if (is_array($value)) {
                    $walk($value);
                    continue;
                }
                if (!is_string($key)) {
                    continue;
                }
                $total++;
                if ($value === true) {
                    $completedCount++;
                    $completed[] = $key;
                } elseif (in_array($key, $uploadDocumentFields, true)) {
                    $item = $this->formatChecklistItem($key);
                    if (isset($rejectedDocuments[$key])) {
                        $hasRejectedDocuments = true;
                        $item['status'] = 'rejected';
                        $item['reupload_required'] = true;
                        $item['rejection_reason'] = $rejectedDocuments[$key]['reason'];
                        $item['rejected_at'] = $rejectedDocuments[$key]['rejected_at'];
                    } else {
                        $item['status'] = 'not_uploaded';
                        $item['reupload_required'] = false;
                    }
                    $pendingDocuments[] = $item;
                } else {
                    $pending[] = $this->formatChecklistItem($key);
                }
            }
        };

        $walk($checklist);

        return [
            'percentage'                 => $total > 0 ? round(($completedCount / $total) * 100, 2) : 0,
            'total_items'                => $total,
            'completed_count'            => $completedCount,
            'completed_items'            => $completed,
            'pending_items'              => $pending,
            'pending_uploaded_documents' => $pendingDocuments,
            'has_rejected_documents'     => $hasRejectedDocuments,
        ];
    }


    // 1. Fetch Checklist
    public function checklist($borrowerId)
    {
        $borrower = Borrower::findOrFail($borrowerId);
        $checklist = $this->buildChecklist($borrower);

        return response()->json([
            'status' => 'success',
            'data' => [
                'borrower_id' => $borrowerId,
                'checklist' => $checklist
            ]
        ]);
    }

    // 2. Upload Document
    public function upload(Request $request)
    {
        //include valid_id and photo in document_type in validation rule --- IGNORE ---
        $request->validate([
            'borrower_id' => 'required',
            'document_type' => 'required|string|in:national_id,international_passport,drivers_license,voters_card,business_logo,cac_certificate,utility_bill,board_resolution,form_c2,form_c02,form_c7,form_c07,mermart,memart,proof_of_income,employment_letter,nin_slip,business_name_application,signature,audited_account,bank_statement,valid_id,photo',
            'application_doc',
            'passport_photograph',
            'file' => 'required|file|max:5048'
        ], [
            'document_type.in' => 'The document type must be one of: national_id, international_passport, drivers_license, voters_card, business_logo, cac_certificate, utility_bill, board_resolution, form_c02, form_c07, memart, proof_of_income, employment_letter, nin_slip, business_name_application, signature, audited_account, bank_statement, valid_id, photo.'
        ]);

        // Older mobile app builds submit these under legacy names; normalize to the
        // canonical form so every downstream lookup only ever sees one spelling.
        $documentTypeAliases = ['form_c2' => 'form_c02', 'form_c7' => 'form_c07', 'mermart' => 'memart'];
        $request->merge(['document_type' => $documentTypeAliases[$request->document_type] ?? $request->document_type]);

        //
        $borrowerId = (int) decodeBorrowerId($request->borrower_id);
        $business_id = $request->business_id ? (int) decodeBorrowerId($request->business_id) : null;

        if ($borrowerId <= 0) {
            return $this->error('Invalid borrower ID.', 422);
        }

        $path = app(FileUploadService::class)->store($request->file('file'), "kyc/{$borrowerId}");

        if ($request->business_id) {
            //update or create on borrower_id and document_type
            $existingDoc = KycDocument::where('borrower_id', $borrowerId)
                ->where('document_type', $request->document_type)
                ->where('business_id', $business_id)
                ->first();
        } else {
            //update or create on borrower_id and document_type
            $existingDoc = KycDocument::where('borrower_id', $borrowerId)
                ->where('document_type', $request->document_type)
                ->first();
        }

        if ($existingDoc) {
            $existingDoc->file_path = $path;
            $existingDoc->status = 'pending';
            $existingDoc->remarks = null;
            $existingDoc->verified_at = null;
            $existingDoc->save();
            return $this->success(
                [
                    'borrower_id' => base64_encode($existingDoc->borrower_id),
                    'business_id' => base64_encode($existingDoc->business_id),
                    'document_type' => $existingDoc->document_type,
                    'file_path' => $existingDoc->file_path,
                    'file_url' => app(FileUploadService::class)->displayUrl($existingDoc->file_path),
                    'status' => $existingDoc->status,
                ],
                'Document updated successfully',
                200
            );
        }

        $doc = KycDocument::create([
            'borrower_id' => $borrowerId,
            'business_id' => $business_id,
            'document_type' => $request->document_type,
            'file_path' => $path,
            'status' => 'pending',
        ]);

        return $this->success([
            'borrower_id' => base64_encode($doc->borrower_id),
            'business_id' => base64_encode($doc->business_id),
            'document_type' => $doc->document_type,
            'file_path' => $doc->file_path,
            'file_url' => app(FileUploadService::class)->displayUrl($doc->file_path),
            'status' => $doc->status,
        ], 'Document uploaded successfully', 200);
    }

    // 3. Verify Document
    public function verify(Request $request)
    {
        $request->validate([
            'document_id' => 'required|exists:kyc_documents,id',
            'status' => 'required|in:verified,rejected',
            'remarks' => 'required_if:status,rejected|nullable|string|max:1000'
        ], [
            'remarks.required_if' => __('A rejection reason is required when rejecting a KYC document.'),
        ]);

        $doc = KycDocument::findOrFail($request->document_id);
        $doc->status = $request->status;
        $doc->verified_at = now();
        $doc->remarks = $request->remarks;
        $doc->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Document verification updated',
            'data' => $doc
        ]);
    }

    // 4. Fetch Documents
    public function documents($borrowerId)
    {
        $docs = KycDocument::where('borrower_id', $borrowerId)->get();

        return response()->json([
            'status' => 'success',
            'data' => $docs
        ]);
    }


    public function validateBvn(Request $request)
    {
        $request->validate([
            'bvn'        => 'required|digits:11',
            'first_name' => 'required|string|max:100',
            'last_name'  => 'required|string|max:100',
            'dob'        => 'nullable|date',
            'phone'      => 'nullable|string|max:20',
        ]);

        $borrower = auth('borrower')->user();
        $companyId = $borrower?->company_id;

        $payload = [
            'firstname' => $request->input('first_name'),
            'lastname'  => $request->input('last_name'),
            'dob'       => $request->input('dob'),
            'phone'     => $request->input('phone'),
        ];

        // Test BVN — bypasses QoreID in all environments
        if ($request->input('bvn') === '22222222222' || app()->environment('local')) {
            \App\Models\IdentityVerification::withoutGlobalScope(\App\Scopes\CompanyScope::class)
                ->updateOrCreate(
                    ['company_id' => $companyId, 'type' => 'bvn', 'id_number' => $request->input('bvn')],
                    [
                        'request_payload'  => $payload,
                        'response_payload' => ['status' => ['status' => 'verified']],
                        'status'           => 'EXACT_MATCH',
                        'verified'         => true,
                        'message'          => 'Verification successful.',
                        'source'           => 'test',
                        'verified_at'      => now(),
                    ]
                );

            return $this->success([
                'verified'        => true,
                'verification_id' => null,
                'cached'          => false,
                'status'          => ['status' => 'verified'],
            ], 'Verification successful.');
        }

        $result = QoreIdVerificationService::verifyBvnBasic($payload, $request->input('bvn'), $companyId);

        if (!$result['ok']) {
            return $this->error($result['message'], 422);
        }

        return $this->success(
            [
                'verified'        => true,
                'verification_id' => $result['verification_id'] ?? null,
                'cached'          => $result['cached'] ?? false,
                'status'          => is_array(data_get($result, 'response.status')) ? data_get($result, 'response.status') : null,
            ],
            $result['message']
        );
    }

    public function validateNin(Request $request)
    {
        $request->validate([
            'nin'        => 'required|digits:11',
            'first_name' => 'required|string|max:100',
            'last_name'  => 'required|string|max:100',
            'dob'        => 'nullable|date',
            'phone'      => 'nullable|string|max:20',
            'email'      => 'nullable|email',
        ]);

        $borrower = auth('borrower')->user();
        $companyId = $borrower?->company_id;

        $payload = [
            'firstname' => $request->input('first_name'),
            'lastname'  => $request->input('last_name'),
            'dob'       => $request->input('dob'),
            'phone'     => $request->input('phone'),
            'email'     => $request->input('email'),
        ];

        $result = QoreIdVerificationService::verifyNinWithNin($payload, $request->input('nin'), $companyId);

        if (!$result['ok']) {
            return $this->error($result['message'], 422);
        }

        return $this->success(
            [
                'verified'        => true,
                'verification_id' => $result['verification_id'] ?? null,
                'cached'          => $result['cached'] ?? false,
                'status'          => is_array(data_get($result, 'response.status')) ? data_get($result, 'response.status') : null,
            ],
            $result['message']
        );
    }

    public function validateBvnFace(Request $request)
    {
        $request->validate([
            'bvn' => 'required|digits:11',
            'selfie_image' => 'required|file|mimes:jpg,jpeg,png|max:5120',
        ]);

        $borrower = auth('borrower')->user();
        $companyId = $borrower?->company_id;

        $file = $request->file('selfie_image');
        $path = app(FileUploadService::class)->store($file, 'kyc/face_matches');
        $base64 = base64_encode(file_get_contents($file->getRealPath()));

        $bvn = (string) $request->input('bvn');

        $result = QoreIdVerificationService::verifyBvnFaceMatch(
            $bvn,
            $base64,
            [
                'photo_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
            ],
            $companyId
        );

        if (!$result['ok']) {
            return $this->error($result['message'], 422);
        }

        $this->saveFaceVerification($borrower, 'bvn', $bvn, $path, $result);

        return $this->success([
            'verified'           => true,
            'match'              => $result['match'] ?? null,
            'match_score'        => $result['match_score'] ?? null,
            'matching_threshold' => $result['matching_threshold'] ?? null,
            'selfie_url'         => app(FileUploadService::class)->displayUrl($path),
        ], $result['message']);
    }

    public function validateNinFace(Request $request)
    {
        $request->validate([
            'nin' => 'required|digits:11',
            'selfie_image' => 'required|file|mimes:jpg,jpeg,png|max:5120',
        ]);

        $borrower = auth('borrower')->user();
        $companyId = $borrower?->company_id;

        $file = $request->file('selfie_image');
        $path = app(FileUploadService::class)->store($file, 'kyc/face_matches');
        $base64 = base64_encode(file_get_contents($file->getRealPath()));

        $nin = (string) $request->input('nin');

        $result = QoreIdVerificationService::verifyNinFaceMatch(
            $nin,
            $base64,
            [
                'photo_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
            ],
            $companyId
        );

        if (!$result['ok']) {
            return $this->error($result['message'], 422);
        }

        $this->saveFaceVerification($borrower, 'nin', $nin, $path, $result);

        return $this->success([
            'verified'           => true,
            'match'              => $result['match'] ?? null,
            'match_score'        => $result['match_score'] ?? null,
            'matching_threshold' => $result['matching_threshold'] ?? null,
            'selfie_url'         => app(FileUploadService::class)->displayUrl($path),
        ], $result['message']);
    }

    private function saveFaceVerification(
        ?Borrower $borrower,
        string    $idType,
        string    $idValue,
        string    $selfiePath,
        array     $result,
    ): void {
        if (! $borrower) {
            return;
        }

        $similarity = (float) ($result['match_score'] ?? 0);
        $isMatch    = (bool)  ($result['match']       ?? false);

        $payload = [
            'id_type'           => $idType,
            'bvn'               => $idType === 'bvn' ? $idValue : null,
            'nin'               => $idType === 'nin' ? $idValue : null,
            'selfie_image_path' => $selfiePath,
            'similarity_score'  => $similarity,
            'is_match'          => $isMatch,
            'status'            => $isMatch ? 'verified' : 'review',
            'rekognition_raw'   => json_encode($result['response']['rekognition_raw'] ?? []),
            'updated_at'        => now(),
        ];

        $exists = DB::table('face_verifications')->where('borrower_id', $borrower->id)->exists();
        if ($exists) {
            DB::table('face_verifications')->where('borrower_id', $borrower->id)->update($payload);
        } else {
            DB::table('face_verifications')->insert(array_merge($payload, [
                'borrower_id' => $borrower->id,
                'created_at'  => now(),
            ]));
        }
    }
}

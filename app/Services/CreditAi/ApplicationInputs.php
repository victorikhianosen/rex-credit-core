<?php

namespace App\Services\CreditAi;

use App\Models\BusinessApplication;
use App\Models\KycDocument;
use App\Models\LoanApplication;
use App\Services\CreditAssessmentService;
use Illuminate\Support\Facades\Log;

/**
 * Everything the credit assessment reads about an application: the prepared
 * application data with its documents, and the credit bureau report. Moved
 * unchanged from BorrowerController so the memo pipeline, evaluation runs and
 * backfills share one definition.
 */
class ApplicationInputs
{
    /**
     * Fetch a credit bureau report before memo generation.
     * Tries Credit Registry first; falls back to CRC if Credit Registry login fails.
     * Returns ['source' => 'credit_registry'|'crc', 'data' => ...], or null if both fail.
     */
    public function bureauReport(LoanApplication $loanApplication): ?array
    {
        $bvn = (string) ($loanApplication->bvn ?? '');
        if ($bvn === '') {
            Log::info('Credit bureau check skipped — no BVN on loan application', [
                'loan_application_id' => $loanApplication->id,
            ]);
            return null;
        }

        $crService = new \App\Services\CreditRegistryService();

        // Step 1: Login to Credit Registry
        $loginResult = $crService->login();
        if (!$loginResult['ok']) {
            Log::warning('Credit Registry login failed — falling back to CRC', [
                'loan_application_id' => $loanApplication->id,
                'message' => $loginResult['message'] ?? '',
            ]);
            return $this->fetchCrcReport($loanApplication, $bvn);
        }

        $sessionCode = $loginResult['data']['SessionCode'] ?? null;
        if (!$sessionCode) {
            Log::warning('Credit Registry returned no session code — falling back to CRC', [
                'loan_application_id' => $loanApplication->id,
            ]);
            return $this->fetchCrcReport($loanApplication, $bvn);
        }

        // Step 2: Find customer by BVN
        $searchResult = $crService->findSummary($sessionCode, $bvn);
        if (!$searchResult['ok']) {
            Log::warning('Credit Registry findSummary failed during memo generation', [
                'loan_application_id' => $loanApplication->id,
                'message' => $searchResult['message'] ?? '',
            ]);
            return null;
        }

        $searchData = $searchResult['data'] ?? [];

        // Extract the first CustomerRegistryID from the response
        $customers = $searchData['CustomerList'] ?? $searchData['Results'] ?? [];
        if (!is_array($customers) || empty($customers)) {
            if (!empty($searchData['CustomerRegistryIDList'])) {
                $customers = array_map(
                    fn($id) => ['CustomerRegistryID' => $id],
                    $searchData['CustomerRegistryIDList']
                );
            } elseif (!empty($searchData['CustomerRegistryID'])) {
                $customers = [['CustomerRegistryID' => $searchData['CustomerRegistryID']]];
            } else {
                $customers = [$searchData];
            }
        }

        $customerRegistryId = null;
        foreach ($customers as $customer) {
            $id = $customer['CustomerRegistryID'] ?? $customer['RegistryID'] ?? $customer['Registry_ID'] ?? null;
            if ($id) {
                $customerRegistryId = (string) $id;
                break;
            }
        }

        if (!$customerRegistryId) {
            Log::info('Credit Registry — no CustomerRegistryID found for BVN during memo generation', [
                'loan_application_id' => $loanApplication->id,
            ]);
            return null;
        }

        // Step 3: Fetch full credit report
        $reportResult = $crService->getReport204($sessionCode, $customerRegistryId);
        if (!$reportResult['ok']) {
            Log::warning('Credit Registry getReport204 failed during memo generation', [
                'loan_application_id' => $loanApplication->id,
                'message' => $reportResult['message'] ?? '',
            ]);
            return null;
        }

        Log::info('Credit Registry report fetched successfully for memo generation', [
            'loan_application_id' => $loanApplication->id,
        ]);

        return [
            'source' => 'credit_registry',
            'data'   => $reportResult['data'] ?? null,
        ];
    }

    /**
     * Fallback credit check via CRC (searchByBvn → getMergedReport).
     */
    private function fetchCrcReport(LoanApplication $loanApplication, string $bvn): ?array
    {
        $crcService = new \App\Services\CRCService();

        $searchResult = $crcService->searchByBvn($bvn, (float) ($loanApplication->loan_amount ?? 0));
        if (!$searchResult['ok']) {
            Log::warning('CRC fallback search failed during memo generation', [
                'loan_application_id' => $loanApplication->id,
                'message' => $searchResult['message'] ?? '',
            ]);
            return null;
        }

        $responseData = $searchResult['data'] ?? [];
        $consumerResponse = $responseData['ConsumerSearchResultResponse'] ?? [];
        $referenceNo = $consumerResponse['REFERENCENO'] ?? null;
        $results = $consumerResponse['BODY']['SEARCHRESULTLIST'] ?? [];

        if (!$referenceNo || empty($results)) {
            Log::info('CRC fallback — no results found for BVN during memo generation', [
                'loan_application_id' => $loanApplication->id,
            ]);
            // Return a no-hit indicator so the memo correctly states "no credit history found"
            // rather than "credit bureau report not provided" (which implies it was never checked).
            return [
                'source' => 'crc',
                'no_hit' => true,
                'summary' => 'BVN searched on CRC credit bureau. No credit history found for this BVN (NoHit response). The subject has no previous credit facilities on record with CRC.',
            ];
        }

        // Filter to exact BVN matches (score=100) to avoid merging other people's records.
        // Fall back to the highest-confidence group if no perfect match exists.
        $maxScore = max(array_map(fn($r) => (int) ($r['CONFIDENCESCORE'] ?? 0), $results));
        $threshold = $maxScore === 100 ? 100 : $maxScore;
        $matched = array_values(array_filter($results, fn($r) => (int) ($r['CONFIDENCESCORE'] ?? 0) >= $threshold));

        $primaryBureauId = (string) ($matched[0]['BUREAUID'] ?? '');
        // Use only the primary bureau ID to avoid merging records from other individuals.
        $bureauIds = $primaryBureauId ? [$primaryBureauId] : [];

        if (!$primaryBureauId || empty($bureauIds)) {
            return null;
        }

        $mergeResult = $crcService->getMergedReport($referenceNo, $primaryBureauId, array_values($bureauIds));
        if (!$mergeResult['ok']) {
            Log::warning('CRC fallback getMergedReport failed during memo generation', [
                'loan_application_id' => $loanApplication->id,
                'message' => $mergeResult['message'] ?? '',
            ]);
            return null;
        }

        Log::info('CRC fallback report fetched successfully for memo generation', [
            'loan_application_id' => $loanApplication->id,
        ]);

        return [
            'source' => 'crc',
            'data'   => $mergeResult['data'] ?? null,
        ];
    }

    /**
     * Prepare loan application data for memo generation
     */
    public function prepare(LoanApplication $loanApplication): array
    {
        $filePaths = [
            'photo'          => $loanApplication->photo,
            'id_card'        => $loanApplication->id_card,
            'payslip'        => $loanApplication->payslip,
            'bank_statement' => $loanApplication->bank_statement,
            'loan_form'      => $loanApplication->loan_form,
        ];

        // Filter out null values
        $filePaths = array_filter($filePaths);

        // Collect extra documents from other sources
        $otherDocuments = [];

        // 1. Files from the other_files column (JSON array of paths)
        $otherFiles = $loanApplication->other_files;
        if ($otherFiles) {
            $decoded = is_string($otherFiles) ? json_decode($otherFiles, true) : $otherFiles;
            if (is_array($decoded)) {
                foreach ($decoded as $index => $path) {
                    if (!empty($path)) {
                        $otherDocuments[] = ['name' => 'Other File ' . ($index + 1), 'path' => $path];
                    }
                }
            }
        }

        // 2. Files from the LoanFile relationship (LPO docs, extra bank statements, etc.)
        $storageBase = rtrim(asset('storage'), '/') . '/';
        foreach ($loanApplication->documents ?? [] as $loanFile) {
            if (empty($loanFile->file)) {
                continue;
            }
            // Normalize full URL back to a relative storage path if it was previously saved that way
            $path = str_starts_with($loanFile->file, $storageBase)
                ? substr($loanFile->file, strlen($storageBase))
                : $loanFile->file;
            $otherDocuments[] = ['name' => $loanFile->field_key ?? 'Document', 'path' => $path];
        }

        // 3. File paths stored inside the data JSON column
        $dataFields = $loanApplication->data ?? [];
        $fileExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
        foreach ($dataFields as $key => $value) {
            if ($key === 'credit_assessment_memo') {
                continue;
            }
            if (is_string($value) && str_contains($value, '/')) {
                $ext = strtolower(pathinfo($value, PATHINFO_EXTENSION));
                if (in_array($ext, $fileExtensions)) {
                    $label = ucwords(str_replace(['_', '-'], ' ', $key));
                    $otherDocuments[] = ['name' => $label, 'path' => $value];
                }
            }
        }

        // 4. Memart from borrower KYC documents
        $mermartDoc = KycDocument::where('borrower_id', $loanApplication->borrower_id)
            ->whereIn('document_type', ['memart', 'mermart'])
            ->latest()
            ->first();
        if ($mermartDoc && !empty($mermartDoc->file_path)) {
            $otherDocuments[] = ['name' => 'Memart', 'path' => $mermartDoc->file_path];
        }

        // Use the shared service for document processing
        $service = new CreditAssessmentService();
        [$documentSummaries, $documentImages] = $service->prepareDocumentInputs($filePaths, $otherDocuments);


        $business_application = BusinessApplication::where('borrower_id', $loanApplication->borrower_id)->first();

        $loan_files = $loanApplication->documents ?? collect();


        return [
            'applicant' => [
                'first_name' => $loanApplication->first_name,
                'middle_name' => $loanApplication->middle_name,
                'last_name' => $loanApplication->last_name,
                'phone' => $loanApplication->phone,
                'email' => $loanApplication->email,
                'dob' => $loanApplication->dob,
                'address' => $loanApplication->address,
                'state' => $loanApplication->state,
                'bvn' => $loanApplication->bvn,
                'nin' => $loanApplication->nin,
            ],

            'employment' => [
                'type' => $loanApplication->employment_type,
                'employer' => $loanApplication->employer,
                'ippis' => $loanApplication->ippis,
                'employment_date' => $loanApplication->employment_date,
                'grade_level' => $loanApplication->grade_level,
                'net_pay' => $loanApplication->net_pay,
            ],
            'loan' => [
                'loan_type' => $loanApplication->loan_type,
                'loan_amount' => $loanApplication->loan_amount,
                'tenor' => $loanApplication->tenor,
                'purpose' => $loanApplication->purpose,
                'approved_amount' => $loanApplication->approved_amount,
                'approved_tenor' => $loanApplication->approved_tenor,
            ],
            'bank_statement_transactions' => $loanApplication->data['bank_statement_transactions'] ?? null,
            'bank_statement_summary'      => $loanApplication->bank_statement_summary ?: null,

            'business_and_contract_details' => collect($loanApplication->data ?? [])
                ->except(['credit_assessment_memo', 'bank_statement_transactions'])
                ->toArray(),

            'loan_files' => $loan_files->map(function ($f) use ($storageBase) {
                $data = $f->toArray();
                $data['url'] = str_starts_with($f->file, 'http')
                    ? $f->file
                    : $storageBase . $f->file;
                return $data;
            })->toArray(),

            'business_details' => [
                'name' => $business_application->business_name ?? $loanApplication->business_name ?? null,
                'nature_of_business' => $business_application->nature_of_business ?? null,
                'industry' => $business_application->industry ?? null,
                'years_in_busienss' => $business_application->years_in_business ?? null,
                'website' => $business_application->website ?? null,
            ],
            'documents' => $documentSummaries,
            'document_images' => $documentImages,
            'credit_officials_comment' => $loanApplication->feedback ?? null,
        ];
    }
}

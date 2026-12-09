<?php

namespace App\Services;

use App\Models\AccountTierChecklist;
use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Director;
use App\Models\Savings;
use App\Models\Terminal;
use App\Services\SavingsAccountService;
use Illuminate\Support\Facades\DB;

class BusinessAccountService
{
    // Mirrors KycController's upload aliases: legacy checklist configs (seeded from an
    // older kyc_checklist.json) may still require "form_c2"/"form_c7", but uploads are
    // always stored under the canonical "form_c02"/"form_c07". Normalize here so a stale
    // config doesn't permanently block approval.
    private const DOCUMENT_TYPE_ALIASES = ['form_c2' => 'form_c02', 'form_c7' => 'form_c07', 'mermart' => 'memart', 'application_doc' => 'business_name_application'];

    // form_c07 already carries the memart/articles content, so a checklist that requires
    // "memart" as its own standalone entry (rather than grouping it with form_c07 via
    // "anyOf") should still be satisfied when form_c07 was uploaded instead.
    private const DOCUMENT_TYPE_SATISFIED_BY = ['memart' => ['form_c07']];

    private SavingsAccountService $savingsAccountService;

    public function __construct(SavingsAccountService $savingsAccountService)
    {
        $this->savingsAccountService = $savingsAccountService;
    }

    /**
     * Checks that a business application satisfies its tenant's KYC checklist
     * (directors, documents, required fields). Creates nothing.
     */
    public function validateChecklist(int $businessId): array
    {
        $business = BusinessApplication::find($businessId);
        if (!$business) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Business application not found',
            ];
        }

        $borrower = Borrower::find($business->borrower_id);
        if (!$borrower) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Borrower not found',
            ];
        }

        $checklist = AccountTierChecklist::where('company_id', $business->company_id)->first();
        $tiers     = $checklist?->tiers ?? $this->defaultTiers();

        if (empty($tiers)) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Checklist configuration not found. Please contact support.',
            ];
        }

        // The column is a lowercase enum ('limited liability'); the checklist is keyed 'Limited Liability'.
        $businessType = ucwords(strtolower(str_replace('_', ' ', (string) $business->business_type)));
        if (!isset($tiers['business_checklist'][$businessType])) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => "No checklist defined for business type: {$businessType}.",
            ];
        }

        $requiredFields = $tiers['business_checklist'][$businessType];

        if ($businessType === 'Limited Liability') {
            // Support both old format ({"bvn":"string",...}) and new format ([{"field":"bvn",...}])
            $rawDirectors = $requiredFields['directors'] ?? [];
            if (isset($rawDirectors[0]) && is_array($rawDirectors[0]) && isset($rawDirectors[0]['field'])) {
                // New format: array of field descriptor objects
                $directorsRequired = array_values(array_filter(array_map(
                    fn($item) => is_array($item) ? ($item['field'] ?? null) : (string) $item,
                    $rawDirectors
                )));
            } else {
                // Old format: first element is a {field => type} map
                $directorsRequired = array_keys($rawDirectors[0] ?? []);
            }

            $directors = Director::where('business_application_id', $businessId)->get();

            if ($directors->count() < 2) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'At least two directors must be added.',
                ];
            }

            foreach ($directors as $director) {
                foreach ($directorsRequired as $field) {
                    if (empty($director->$field)) {
                        return [
                            'ok' => false,
                            'status' => 422,
                            'message' => "Director missing required field: $field",
                        ];
                    }
                }
            }

            $documentsRequired = $requiredFields['documents'] ?? [];
            foreach ($documentsRequired as $docItem) {
                // "anyOf" group: satisfied if any one of the listed document_types was submitted.
                // Used e.g. for CO7/MEMART — mobile submits it as a single combined upload
                // (form_c07), so either form_c07 or a standalone memart document should count.
                if (is_array($docItem) && isset($docItem['anyOf']) && is_array($docItem['anyOf'])) {
                    $alternatives = array_map(fn($a) => self::DOCUMENT_TYPE_ALIASES[$a] ?? $a, $docItem['anyOf']);
                    $isRequired   = $docItem['required'] ?? true;
                    if (!$isRequired || empty($alternatives)) continue;
                    $docExists = DB::table('kyc_documents')
                        ->where('business_id', $businessId)
                        ->whereIn('document_type', $alternatives)
                        ->exists();
                    if (!$docExists) {
                        return [
                            'ok'      => false,
                            'status'  => 422,
                            'message' => 'Missing required document: ' . implode(' or ', $alternatives),
                        ];
                    }
                    continue;
                }

                $docKey     = is_array($docItem) ? ($docItem['field']    ?? null) : (string) $docItem;
                $isRequired = is_array($docItem) ? ($docItem['required'] ?? true) : true;
                if (!$docKey || !$isRequired) continue;
                $docKey = self::DOCUMENT_TYPE_ALIASES[$docKey] ?? $docKey;
                $acceptedTypes = array_merge([$docKey], self::DOCUMENT_TYPE_SATISFIED_BY[$docKey] ?? []);
                $docExists = DB::table('kyc_documents')
                    ->where('business_id', $businessId)
                    ->whereIn('document_type', $acceptedTypes)
                    ->exists();
                if (!$docExists) {
                    return [
                        'ok'      => false,
                        'status'  => 422,
                        'message' => "Missing required document: {$docKey}",
                    ];
                }
            }
        } else {
            foreach ($requiredFields as $fieldItem) {
                $fieldName  = is_array($fieldItem) ? ($fieldItem['field'] ?? null)    : (string) $fieldItem;
                $fieldType  = is_array($fieldItem) ? ($fieldItem['type']  ?? 'file')  : 'file';
                $isRequired = is_array($fieldItem) ? ($fieldItem['required'] ?? true) : true;

                if (!$fieldName || !$isRequired) {
                    continue;
                }

                if ($fieldType === 'file') {
                    // File upload — must exist in kyc_documents
                    $fieldName = self::DOCUMENT_TYPE_ALIASES[$fieldName] ?? $fieldName;
                    $acceptedTypes = array_merge([$fieldName], self::DOCUMENT_TYPE_SATISFIED_BY[$fieldName] ?? []);
                    $exists = DB::table('kyc_documents')
                        ->where('business_id', $businessId)
                        ->whereIn('document_type', $acceptedTypes)
                        ->exists();
                    if (!$exists) {
                        return [
                            'ok'      => false,
                            'status'  => 422,
                            'message' => "Missing required document: {$fieldName}",
                        ];
                    }
                } else {
                    // String / date field — must be present on the business application record
                    if (empty($business->{$fieldName})) {
                        return [
                            'ok'      => false,
                            'status'  => 422,
                            'message' => "Missing required field: {$fieldName}",
                        ];
                    }
                }
            }
        }

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Business checklist satisfied.',
        ];
    }

    public function createBusinessAccount(int $businessId): array
    {
        $check = $this->validateChecklist($businessId);
        if (!$check['ok']) {
            return $check;
        }

        $business = BusinessApplication::find($businessId);
        $borrower = Borrower::find($business->borrower_id);

        $existingAccount = Savings::where('business_id', $business->id)
            ->where('account_type', 'business')
            ->first();

        if ($existingAccount) {
            return [
                'ok' => true,
                'status' => 200,
                'message' => 'Business savings account already exists.',
                'data' => [
                    'account_name' => $existingAccount->account_name,
                    'account_number' => $existingAccount->account_number,
                    'savings_id' => base64_encode($existingAccount->id),
                    'business_id' => base64_encode($business->id),
                ],
            ];
        }

        $accountData = [
            'business_id' => $business->id,
            'account_type' => 'business',
            'borrower_id' => $borrower->id,
            'first_name' => $borrower->first_name,
            'last_name' => $borrower->last_name,
            'account_name' => ucwords(trim($business->business_name)),
            'email' => $borrower->email,
            'phone' => $borrower->phone,
            'company_id' => $borrower->company_id ?: $business->company_id,
            'branch_id' => $borrower->branch_id ?? 1,
        ];

        $res = $this->savingsAccountService->createSavingsAccount($accountData, true);
        if (!$res['ok']) {
            return [
                'ok' => false,
                'status' => $res['status'] ?? 422,
                'message' => $res['message'] ?? 'Failed to create business savings account.',
            ];
        }

        return [
            'ok' => true,
            'status' => $res['status'] ?? 201,
            'message' => $res['message'] ?? 'Business savings account created successfully.',
            'data' => [
                'account_name' => $res['data']['account_name'] ?? null,
                'account_number' => $res['data']['account_number'] ?? null,
                'savings_id' => isset($res['data']['id']) ? base64_encode($res['data']['id']) : null,
                'business_id' => base64_encode($business->id),
            ],
        ];
    }

    private function defaultTiers(): array
    {
        $path = resource_path('data/kyc_checklist.json');
        if (! file_exists($path)) {
            return [];
        }

        $decoded = json_decode(file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    public function addTerminals(int $businessId, array $terminals, ?int $savingsId = null): array
    {
        $business = BusinessApplication::find($businessId);
        if (!$business) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Business application not found',
            ];
        }

        $savings = $savingsId
            ? Savings::find($savingsId)
            : Savings::where('business_id', $business->id)->where('account_type', 'business')->first();

        if (!$savings) {
            return [
                'ok' => false,
                'status' => 404,
                'message' => 'Business savings account not found',
            ];
        }

        if (empty($terminals)) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'No terminals provided',
            ];
        }

        $created = [];
        $updated = [];

        foreach ($terminals as $terminal) {
            $serialNo = $terminal['serial_no'] ?? $terminal['terminal_serial'] ?? null;
            if (!$serialNo) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'Terminal serial number is required',
                ];
            }

            $payload = [
                'terminal_app_version' => $terminal['terminal_app_version'] ?? null,
                'base_app_version' => $terminal['base_app_version'] ?? null,
                'terminal_model' => $terminal['terminal_serial'] ?? null,
                'serial_no' => $serialNo,
                'borrower_id' => $business->borrower_id,
                'terminal_id' => $terminal['terminal_id'] ?? null,
                'company_id' => $business->company_id,
                'business_id' => $business->id,
                'status' => $terminal['status'] ?? 'active',
                'geo_location' => $terminal['geo_location'] ?? null,
                'state' => $terminal['state'] ?? null,
                'city' => $terminal['city'] ?? null,
                'savings_id' => $savings->id,
                'savings_account_number' => $savings->account_number,
            ];

            $existing = Terminal::where('serial_no', $serialNo)->first();
            if ($existing) {
                if ($existing->business_id && $existing->business_id !== $business->id) {
                    return [
                        'ok' => false,
                        'status' => 409,
                        'message' => 'Terminal already assigned to another business',
                    ];
                }
                $existing->fill($payload)->save();
                $updated[] = $existing->id;
                continue;
            }

            $terminalModel = Terminal::create($payload);
            $created[] = $terminalModel->id;
        }

        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Terminals added successfully.',
            'data' => [
                'created_terminal_ids' => $created,
                'updated_terminal_ids' => $updated,
            ],
        ];
    }
}

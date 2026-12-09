<?php

namespace App\Services;

use App\Models\AccountTierChecklist;
use App\Models\BusinessApplication;
use App\Models\Borrower;
use App\Models\KycDocument;

class TierChecklistService
{
    public static function getChecklist(Borrower $borrower, ?BusinessApplication $businessApplication = null)
    {
        $companyId = $borrower->company_id;

        $config = AccountTierChecklist::where('company_id', $companyId)->first();
        $tiers  = $config?->tiers ?? self::defaultTiers();

        if (empty($tiers)) {
            return ['status' => 'error', 'message' => 'Checklist configuration not found.'];
        }

        $status = [];

        if ($borrower->customer_type == 'individual') {
            $status = self::individualStatus($borrower, $tiers);
        } elseif (strtolower($borrower->customer_type) == 'business') {
            // Use the business tied to the account when available; fall back to latest for older callers.
            $businessApplication = $businessApplication
                ?: BusinessApplication::where('borrower_id', $borrower->id)
                    ->latest()
                    ->first();

            $rawBusinessType = $businessApplication?->business_type;
            if (empty($rawBusinessType)) {
                return ['status' => 'error', 'message' => 'Business type not found for borrower.'];
            }
            $businessType = ucwords(str_replace('_', ' ', (string) $rawBusinessType));

            $businessTiers = $tiers['business_checklist'][$businessType] ?? [];
            $status[$businessType] = self::evaluateRequirementNode($borrower, $businessTiers, $businessApplication);

            // general_requirements apply to all business types and count toward percentage
            $generalRequirements = $tiers['business_checklist']['general_requirements']
                ?? $tiers['general_business_requirements']
                ?? [];
            if (!empty($generalRequirements) && is_array($generalRequirements)) {
                $status['general'] = [];
                foreach ($generalRequirements as $requirement) {
                    $fieldName = is_array($requirement) ? ($requirement['field'] ?? null) : (string) $requirement;
                    if ($fieldName) {
                        $status['general'][$fieldName] = self::checkRequirement($borrower, $fieldName, $businessApplication);
                    }
                }
            }
        }

        return $status;
    }

    /**
     * The personal tier checklist (tier_1, tier_2, tier_3) with each requirement marked done or not,
     * for whoever's customer_type is: the customer portal shows it to every personal customer.
     *
     * @return array<string, array<string, bool>>
     */
    public static function individualStatus(Borrower $borrower, ?array $tiers = null): array
    {
        $tiers ??= AccountTierChecklist::where('company_id', $borrower->company_id)->first()?->tiers ?? self::defaultTiers();

        $status = [];
        foreach ($tiers['individual_checklist'] ?? [] as $tier => $requirements) {
            $status[$tier] = [];
            foreach ($requirements as $requirement) {
                $fieldName = is_array($requirement) ? ($requirement['field'] ?? null) : (string) $requirement;
                if ($fieldName) {
                    $status[$tier][$fieldName] = self::checkRequirement($borrower, $fieldName);
                }
            }
        }

        return $status;
    }

    private static function defaultTiers(): array
    {
        $path = resource_path('data/kyc_checklist.json');
        if (! file_exists($path)) {
            return [];
        }

        $decoded = json_decode(file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function checkRequirement(Borrower $borrower, $requirement, ?BusinessApplication $businessApplication = null)
    {
        switch ($requirement) {
            case 'first_name':
                return !empty($borrower->first_name);
            case 'last_name':
                return !empty($borrower->last_name);
            case 'middle_name':
                return !empty($borrower->middle_name);
            case 'dob':
                return !empty($borrower->dob);
            case 'gender':
                return !empty($borrower->gender);
            case 'phone':
                return !empty($borrower->phone);
            case 'email':
                return !empty($borrower->email);
            case 'address':
                return !empty($borrower->address);
            case 'bvn':
                return !empty($borrower->unique_number);
            case 'photo':
                return !empty($borrower->photo)
                    || KycDocument::where('borrower_id', $borrower->id)->where('document_type', 'photo')->whereNotNull('file_path')->where('file_path', '!=', '')->where('status', '!=', 'rejected')->exists();
            case 'valid_id':
                return KycDocument::where('borrower_id', $borrower->id)->where('document_type', 'valid_id')->whereNotNull('file_path')->where('file_path', '!=', '')->where('status', '!=', 'rejected')->exists();
            case 'next_of_kin':
                return $borrower->nextOfKin()->exists();
            case 'id_type':
                return !empty($borrower->id_type);
            case 'id_value':
                return !empty($borrower->id_value);
            case 'city':
                return !empty($borrower->city);
            case 'state':
                return !empty($borrower->state);
            case 'utility_bill':
                if ($businessApplication) {
                    return self::hasBusinessDocument($borrower, $businessApplication->id, 'utility_bill');
                }
                return !empty($borrower->utility_bill_path) || !empty($borrower->utility_bill)
                    || KycDocument::where('borrower_id', $borrower->id)->whereNull('business_id')->where('document_type', 'utility_bill')->whereNotNull('file_path')->where('file_path', '!=', '')->where('status', '!=', 'rejected')->exists();
            case 'proof_of_income':
                return !empty($borrower->proof_of_income)
                    || KycDocument::where('borrower_id', $borrower->id)->where('document_type', 'proof_of_income')->whereNotNull('file_path')->where('file_path', '!=', '')->where('status', '!=', 'rejected')->exists();
            case 'employment_letter':
                return !empty($borrower->employment_letter)
                    || KycDocument::where('borrower_id', $borrower->id)->where('document_type', 'employment_letter')->whereNotNull('file_path')->where('file_path', '!=', '')->where('status', '!=', 'rejected')->exists();
            // general_business_requirements — checked against BusinessApplication
            case 'business_name':
                return !empty($businessApplication?->business_name);
            case 'cac_regno':
                return !empty($businessApplication?->cac_regno);
            case 'date_of_incorporation':
                return !empty($businessApplication?->date_of_incorporation);
            case 'nature_of_business':
                return !empty($businessApplication?->nature_of_business);
            case 'industry':
                return !empty($businessApplication?->industry);
            case 'business_address':
                return !empty($businessApplication?->business_address);
            case 'website':
                return !empty($businessApplication?->website);
            case 'tax_id':
                return !empty($businessApplication?->tax_id);
            case 'years_in_business':
                return !empty($businessApplication?->years_in_business);
            case 'business_phone':
                return !empty($businessApplication?->business_phone);
            case 'lga':
                return !empty($businessApplication?->lga);
            case 'years_at_office_location':
                return !empty($businessApplication?->years_at_office_location);
            default:
                if ($businessApplication) {
                    // Fallback for dynamic business-document requirements.
                    return self::hasBusinessDocument($borrower, $businessApplication->id, (string) $requirement);
                }
                return false; // Unknown requirement
        }
    }

    private static function evaluateRequirementNode(Borrower $borrower, $node, ?BusinessApplication $businessApplication = null)
    {
        if (is_string($node)) {
            return self::checkRequirement($borrower, $node, $businessApplication);
        }

        if (!is_array($node)) {
            return false;
        }

        $result = [];
        foreach ($node as $key => $value) {
            if ($key === 'documents' && is_array($value) && $businessApplication) {
                foreach ($value as $docItem) {
                    // "anyOf" group: e.g. CO7/MEMART — mobile submits one combined upload
                    // (form_c07), so either form_c07 or a standalone memart document satisfies it.
                    if (is_array($docItem) && isset($docItem['anyOf']) && is_array($docItem['anyOf'])) {
                        $alternatives = $docItem['anyOf'];
                        $label = $docItem['label'] ?? implode('_or_', $alternatives);
                        $satisfied = false;
                        foreach ($alternatives as $alt) {
                            if (self::hasBusinessDocument($borrower, $businessApplication->id, $alt)) {
                                $satisfied = true;
                                break;
                            }
                        }
                        $result['documents'][$label] = $satisfied;
                        continue;
                    }

                    $docType = is_array($docItem) ? ($docItem['field'] ?? null) : (string) $docItem;
                    if ($docType) {
                        $result['documents'][$docType] = self::hasBusinessDocument(
                            $borrower,
                            $businessApplication->id,
                            $docType
                        );
                    }
                }
                continue;
            }

            if ($key === 'directors' && is_array($value) && $businessApplication) {
                foreach ($value as $item) {
                    $fieldName = is_array($item) ? ($item['field'] ?? null) : (string) $item;
                    if ($fieldName) {
                        $result['directors'][$fieldName] = self::hasDirectorField($businessApplication, $fieldName);
                    }
                }
                continue;
            }

            if (is_int($key)) {
                // Preserve the actual requirement name for simple list items.
                if (is_string($value)) {
                    $result[$value] = self::checkRequirement($borrower, $value, $businessApplication);
                    continue;
                }

                // New format: field descriptor object {"field": "...", "type": "...", ...}
                if (is_array($value) && isset($value['field'])) {
                    $fieldName = $value['field'];
                    $result[$fieldName] = self::checkRequirement($borrower, $fieldName, $businessApplication);
                    continue;
                }

                $result[$key] = self::evaluateRequirementNode($borrower, $value, $businessApplication);
                continue;
            }

            if (is_string($value)) {
                // In configs like directors[0], the value is a type hint (string/date/file).
                $result[$key] = self::checkRequirement($borrower, $key, $businessApplication);
                continue;
            }

            $result[$key] = self::evaluateRequirementNode($borrower, $value, $businessApplication);
        }

        return $result;
    }

    private static function evaluateDirectorTemplate(BusinessApplication $businessApplication, $template): array
    {
        $result = [];
        if (!is_array($template)) {
            return $result;
        }

        foreach ($template as $field => $typeHint) {
            if (!is_string($field)) {
                continue;
            }
            $result[$field] = self::hasDirectorField($businessApplication, $field);
        }

        return $result;
    }

    private static function hasDirectorField(BusinessApplication $businessApplication, string $field): bool
    {
        return $businessApplication->directors()
            ->whereNotNull($field)
            ->where($field, '!=', '')
            ->exists();
    }

    private static function hasBusinessDocument(Borrower $borrower, int $businessId, string $documentType): bool
    {
        return KycDocument::where('borrower_id', $borrower->id)
            ->where('business_id', $businessId)
            ->where('document_type', $documentType)
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->where('status', '!=', 'rejected')
            ->exists();
    }
}

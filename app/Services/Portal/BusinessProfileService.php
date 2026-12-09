<?php

namespace App\Services\Portal;

use App\Exceptions\PortalException;
use App\Models\AccountTierChecklist;
use App\Models\Borrower;
use App\Models\BusinessApplication;
use App\Models\Director;
use App\Models\KycDocument;
use App\Models\Savings;
use App\Scopes\CompanyScope;
use App\Services\BusinessAccountService;

/**
 * A customer's businesses: the details, the documents and directors each business type needs, and the
 * business wallet that opens once the checklist is complete (BusinessAccountService, which opens it at BaaS).
 */
class BusinessProfileService
{
    public const TYPES = ['Not Registered', 'Business Name', 'Limited Liability', 'Cooperative'];

    /** Same list as BorrowerAuthController::getIndustry() — kept here so the portal form and that API share one source. */
    public const INDUSTRIES = ['Agriculture', 'Manufacturing', 'Technology', 'Finance', 'Healthcare', 'Education', 'Construction', 'Retail', 'Transportation', 'Hospitality'];

    /** Document types a business may send. */
    public const DOCUMENTS = [
        'cac_certificate' => 'CAC certificate',
        'form_c02' => 'Form CO2 or status report',
        'form_c07' => 'Form CO7 or memart',
        'memart' => 'Memorandum and articles',
        'board_resolution' => 'Board resolution',
        'business_name_application' => 'Business name application',
        'utility_bill' => 'Utility bill',
        'valid_id' => 'Valid ID',
        'tax_clearance' => 'Tax clearance',
        'audited_account' => 'Audited accounts',
        'business_logo' => 'Business logo',
    ];

    private const ALIASES = ['form_c2' => 'form_c02', 'form_c7' => 'form_c07', 'mermart' => 'memart', 'application_doc' => 'business_name_application'];

    public function __construct(private BusinessAccountService $accounts) {}

    public function mine(Borrower $borrower, int $id): BusinessApplication
    {
        $business = BusinessApplication::where('id', $id)->where('borrower_id', $borrower->id)->first();
        if (! $business) {
            throw new PortalException('We could not find that business.', 'business');
        }

        return $business;
    }

    public function wallet(BusinessApplication $business): ?Savings
    {
        return Savings::withoutGlobalScope(CompanyScope::class)
            ->where('business_id', $business->id)->where('account_type', 'business')->first();
    }

    /** Details can change until the business has a wallet or has been approved. */
    public function editable(BusinessApplication $business): bool
    {
        return strtolower((string) $business->status) !== 'approved' && ! $this->wallet($business);
    }

    public function create(Borrower $borrower, array $data): BusinessApplication
    {
        $name = ucwords(trim($data['business_name']));

        // A customer who skipped documents earlier already has a 'draft' row for this
        // business type — finish it in place rather than inserting a second, duplicate
        // BusinessApplication (which would also orphan any directors/documents already
        // attached to the draft's id).
        $draft = isset($data['business_type']) ? $this->findDraft($borrower, $data['business_type']) : null;
        if ($draft) {
            $draft->fill(array_merge($data, ['business_name' => $name]))
                ->forceFill(['status' => 'pending', 'onboarding_step' => null])
                ->save();

            return $draft;
        }

        if (BusinessApplication::where('borrower_id', $borrower->id)->where('business_name', $name)->where('status', '!=', 'draft')->exists()) {
            throw new PortalException('You already added a business with this name.', 'business_name');
        }

        return BusinessApplication::create(array_merge($data, [
            'business_name' => $name,
            'borrower_id' => $borrower->id,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
        ]));
    }

    /** The customer's own in-progress, not-yet-submitted business of this type, if any. */
    public function findDraft(Borrower $borrower, string $type): ?BusinessApplication
    {
        return BusinessApplication::where('borrower_id', $borrower->id)
            ->where('business_type', $type)
            ->where('status', 'draft')
            ->latest('id')
            ->first();
    }

    /**
     * "Skip documents for now": save everything collected so far without opening an account.
     * Safe to call repeatedly — reuses the same draft row for this borrower+type rather than
     * creating a new one each time.
     */
    public function saveDraft(Borrower $borrower, string $type, array $data, string $step): BusinessApplication
    {
        $draft = $this->findDraft($borrower, $type);
        $attrs = array_merge($data, ['business_type' => $type, 'status' => 'draft', 'onboarding_step' => $step]);
        if (! empty($data['business_name'])) {
            $attrs['business_name'] = ucwords(trim($data['business_name']));
        }

        if ($draft) {
            $draft->fill($attrs)->save();

            return $draft;
        }

        return BusinessApplication::create(array_merge($attrs, [
            'borrower_id' => $borrower->id,
            'company_id' => $borrower->company_id,
            'branch_id' => $borrower->branch_id,
        ]));
    }

    public function update(BusinessApplication $business, array $data): BusinessApplication
    {
        if (! $this->editable($business)) {
            throw new PortalException('This business can no longer be edited because it has an account.', 'business');
        }

        $business->fill($data)->save();

        return $business;
    }

    public function uploadDocument(BusinessApplication $business, string $type, string $path): KycDocument
    {
        return KycDocument::updateOrCreate(
            ['borrower_id' => $business->borrower_id, 'business_id' => $business->id, 'document_type' => $type],
            ['file_path' => $path, 'status' => 'pending', 'remarks' => null, 'verified_at' => null],
        );
    }

    public function addDirector(BusinessApplication $business, array $data): Director
    {
        if (! $this->editable($business)) {
            throw new PortalException('This business can no longer be edited because it has an account.', 'business');
        }

        return Director::updateOrCreate(
            ['business_application_id' => $business->id, 'email' => $data['email']],
            $data,
        );
    }

    /** What this business type still needs, in the order the customer should do it. */
    public function requirements(BusinessApplication $business): array
    {
        $tiers = AccountTierChecklist::where('company_id', $business->company_id)->first()?->tiers
            ?: json_decode((string) file_get_contents(resource_path('data/kyc_checklist.json')), true);

        $spec = $tiers['business_checklist'][ucwords(strtolower(str_replace('_', ' ', (string) $business->business_type)))] ?? null;
        if (! $spec) {
            return [];
        }

        $documents = KycDocument::where('business_id', $business->id)->pluck('document_type')->map(fn ($t) => self::ALIASES[$t] ?? $t)->all();
        $rows = [];

        $addField = function (array $item) use (&$rows, $business, $documents) {
            $field = $item['field'] ?? null;
            if (! $field || ! ($item['required'] ?? true)) {
                return;
            }
            $field = self::ALIASES[$field] ?? $field;
            $isFile = ($item['type'] ?? 'string') === 'file';
            $done = $isFile
                ? in_array($field, $documents, true) || ($field === 'memart' && in_array('form_c07', $documents, true))
                : filled($business->{$field});
            $rows[] = ['kind' => $isFile ? 'document' : 'detail', 'field' => $field, 'label' => $item['label'] ?? ucwords(str_replace('_', ' ', $field)), 'done' => $done];
        };

        if (isset($spec['fields']) || isset($spec['documents']) || isset($spec['directors'])) {
            foreach ($spec['fields'] ?? [] as $item) {
                $addField($item);
            }
            foreach ($spec['documents'] ?? [] as $item) {
                if (is_string($item)) {
                    $item = ['field' => $item, 'type' => 'file'];
                }
                if (isset($item['anyOf'])) {
                    $rows[] = [
                        'kind' => 'document', 'field' => $item['anyOf'][0], 'label' => $item['label'] ?? implode(' or ', $item['anyOf']),
                        'done' => (bool) array_intersect(array_map(fn ($a) => self::ALIASES[$a] ?? $a, $item['anyOf']), $documents),
                    ];
                } else {
                    $addField($item);
                }
            }
            if (isset($spec['directors'])) {
                $rows[] = ['kind' => 'director', 'field' => 'directors', 'label' => 'At least two directors', 'done' => Director::where('business_application_id', $business->id)->count() >= 2];
            }
        } else {
            foreach ($spec as $item) {
                $addField(is_string($item) ? ['field' => $item, 'type' => 'file'] : $item);
            }
        }

        return $rows;
    }

    /** Required item labels for a business type, before any BusinessApplication exists — used by the "pick a type" step. */
    public function requirementLabelsFor(string $type, ?int $companyId): array
    {
        $tiers = ($companyId ? AccountTierChecklist::where('company_id', $companyId)->first()?->tiers : null)
            ?: json_decode((string) file_get_contents(resource_path('data/kyc_checklist.json')), true);

        $spec = $tiers['business_checklist'][ucwords(strtolower(str_replace('_', ' ', $type)))] ?? null;
        if (! $spec) {
            return [];
        }

        $labels = [];
        $add = function (array $item) use (&$labels) {
            $field = $item['field'] ?? null;
            if (! $field || ! ($item['required'] ?? true)) {
                return;
            }
            $labels[] = $item['label'] ?? ucwords(str_replace('_', ' ', $field));
        };

        if (isset($spec['fields']) || isset($spec['documents']) || isset($spec['directors'])) {
            foreach ($spec['fields'] ?? [] as $item) {
                $add($item);
            }
            foreach ($spec['documents'] ?? [] as $item) {
                if (is_string($item)) {
                    $item = ['field' => $item, 'type' => 'file'];
                }
                if (isset($item['anyOf'])) {
                    $labels[] = $item['label'] ?? implode(' or ', $item['anyOf']);
                    continue;
                }
                $add($item);
            }
            if (isset($spec['directors'])) {
                $labels[] = 'At least one director';
            }
        } else {
            foreach ($spec as $item) {
                $add(is_string($item) ? ['field' => $item, 'type' => 'file'] : $item);
            }
        }

        return $labels;
    }

    /** @return array{ok:bool,message:string,savings:?Savings} */
    public function openAccount(Borrower $borrower, BusinessApplication $business): array
    {
        if ($existing = $this->wallet($business)) {
            return ['ok' => true, 'message' => 'This business already has an account.', 'savings' => $existing];
        }

        $missing = collect($this->requirements($business))->reject(fn ($r) => $r['done'])->pluck('label');
        if ($missing->isNotEmpty()) {
            return ['ok' => false, 'message' => 'Still needed: ' . $missing->implode(', ') . '.', 'savings' => null];
        }

        $result = $this->accounts->createBusinessAccount($business->id);

        return [
            'ok' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'We cannot open the account right now.',
            'savings' => $this->wallet($business),
        ];
    }
}

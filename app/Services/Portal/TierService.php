<?php

namespace App\Services\Portal;

use App\Exceptions\PortalException;
use App\Scopes\CompanyScope;
use App\Models\AccountTierChecklist;
use App\Models\Borrower;
use App\Models\KycTierRequest;
use App\Models\Savings;
use App\Services\AuditLogService;
use App\Services\TierChecklistService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * KYC tiers for a personal customer.
 *
 *   Tier 1  registration: name, phone, email, BVN verified. The wallet opens here.
 *   Tier 2  the profile is complete (personal details, ID, next of kin, photo). Granted automatically.
 *   Tier 3  Tier 2 plus the Tier 3 documents (utility bill, optional income proof). A person reviews the
 *           request and approves or rejects it; nothing here raises a customer to Tier 3 on its own.
 *
 * What each tier asks for is the company's checklist (account_tier_checklists) or, if it has none,
 * resources/data/kyc_checklist.json. Higher tiers (4-7) are granted by staff by hand and are not touched.
 */
class TierService
{
    public const MAX_SELF_SERVICE = 3;

    /** @return array<string, array<int, array{field:string,label:string,type:string,required:bool}>> */
    public function definition(Borrower $borrower): array
    {
        $tiers = AccountTierChecklist::where('company_id', $borrower->company_id)->first()?->tiers;
        if (empty($tiers['individual_checklist'])) {
            $tiers = json_decode((string) file_get_contents(resource_path('data/kyc_checklist.json')), true);
        }

        $definition = [];
        foreach ($tiers['individual_checklist'] ?? [] as $tier => $items) {
            foreach ($items as $item) {
                $field = is_array($item) ? ($item['field'] ?? null) : (string) $item;
                if (! $field) {
                    continue;
                }
                $definition[$tier][] = [
                    'field' => $field,
                    'label' => is_array($item) ? ($item['label'] ?? ucwords(str_replace('_', ' ', $field))) : ucwords(str_replace('_', ' ', $field)),
                    'type' => is_array($item) ? ($item['type'] ?? 'string') : 'string',
                    'required' => is_array($item) ? (bool) ($item['required'] ?? true) : true,
                ];
            }
        }

        return $definition;
    }

    /**
     * Each tier's requirements, marked done or not.
     *
     * @return array<int, array{tier:int, items:array, complete:bool, done:int, total:int}>
     */
    public function status(Borrower $borrower): array
    {
        $done = TierChecklistService::individualStatus($borrower);
        $out = [];

        foreach ($this->definition($borrower) as $key => $items) {
            $tier = (int) preg_replace('/\D/', '', $key);
            $rows = array_map(fn ($i) => $i + ['done' => (bool) ($done[$key][$i['field']] ?? false)], $items);
            $required = array_filter($rows, fn ($r) => $r['required']);

            $out[$tier] = [
                'tier' => $tier,
                'items' => $rows,
                'complete' => count($required) === count(array_filter($required, fn ($r) => $r['done'])),
                'done' => count(array_filter($rows, fn ($r) => $r['done'])),
                'total' => count($rows),
            ];
        }
        ksort($out);

        return $out;
    }

    public function currentTier(Borrower $borrower): int
    {
        return max(1, (int) $borrower->kyc_tier);
    }

    public function pendingRequest(Borrower $borrower): ?KycTierRequest
    {
        return KycTierRequest::withoutGlobalScope(CompanyScope::class)
            ->where('borrower_id', $borrower->id)->where('status', 'pending')->latest('id')->first();
    }

    public function lastDecision(Borrower $borrower): ?KycTierRequest
    {
        return KycTierRequest::withoutGlobalScope(CompanyScope::class)
            ->where('borrower_id', $borrower->id)->whereIn('status', ['approved', 'rejected'])->latest('id')->first();
    }

    /** Raises a customer to Tier 2 once Tier 1 and Tier 2 are both complete. Returns their tier afterwards. */
    public function evaluate(Borrower $borrower): int
    {
        $current = $this->currentTier($borrower);
        if ($current >= 2) {
            return $current;
        }

        $status = $this->status($borrower);
        if (($status[1]['complete'] ?? false) && ($status[2]['complete'] ?? false)) {
            $this->apply($borrower, 2, 'Profile complete', null);

            return 2;
        }

        return $current;
    }

    /** Asks for Tier 3. One request is open at a time. */
    public function requestTier3(Borrower $borrower): KycTierRequest
    {
        if ($this->currentTier($borrower) >= 3) {
            throw new PortalException('Your account is already at Tier 3 or above.', 'tier');
        }
        if ($this->currentTier($borrower) < 2) {
            throw new PortalException('Complete your profile to reach Tier 2 first.', 'tier');
        }
        if ($this->pendingRequest($borrower)) {
            throw new PortalException('Your Tier 3 request is already with our team.', 'tier');
        }

        $status = $this->status($borrower);
        if (! ($status[3]['complete'] ?? false)) {
            throw new PortalException('Upload the required Tier 3 documents first.', 'tier');
        }

        $request = KycTierRequest::withoutGlobalScope(CompanyScope::class)->create([
            'company_id' => $borrower->company_id,
            'borrower_id' => $borrower->id,
            'from_tier' => $this->currentTier($borrower),
            'to_tier' => 3,
            'status' => 'pending',
        ]);

        $this->audit('kyc_tier_requested', $borrower, "Tier 3 requested by borrower {$borrower->id}", ['request_id' => $request->id], 'low');

        return $request;
    }

    public function approve(KycTierRequest $request, ?int $staffUserId, ?string $note = null): void
    {
        $borrower = Borrower::withoutGlobalScope(CompanyScope::class)->findOrFail($request->borrower_id);

        DB::transaction(function () use ($request, $borrower, $staffUserId, $note) {
            $request->forceFill(['status' => 'approved', 'decided_by' => $staffUserId, 'decided_at' => now(), 'decision_note' => $note])->save();
            $this->apply($borrower, (int) $request->to_tier, $note ?: 'Tier request approved', $staffUserId);
        });
    }

    public function reject(KycTierRequest $request, ?int $staffUserId, string $note): void
    {
        $request->forceFill(['status' => 'rejected', 'decided_by' => $staffUserId, 'decided_at' => now(), 'decision_note' => $note])->save();

        $this->audit('kyc_tier_request_rejected', Borrower::withoutGlobalScope(CompanyScope::class)->find($request->borrower_id), "Tier {$request->to_tier} request {$request->id} rejected", ['reason' => $note], 'low');
    }

    /** Moves the customer, and their personal wallet, up to $tier. Never lowers a tier. */
    public function apply(Borrower $borrower, int $tier, string $reason, ?int $by): void
    {
        $previous = $this->currentTier($borrower);
        if ($tier <= $previous) {
            return;
        }

        $borrower->forceFill(['kyc_tier' => $tier])->save();

        Savings::withoutGlobalScope(CompanyScope::class)
            ->where('borrower_id', $borrower->id)
            ->where(fn ($q) => $q->whereNull('account_type')->orWhere('account_type', 'individual'))
            ->get()
            ->each(function (Savings $savings) use ($tier) {
                $current = is_numeric($savings->account_tier) ? (int) $savings->account_tier : -1;
                if ($tier > $current) {
                    $savings->account_tier = (string) $tier;
                    $savings->save();
                }
            });

        $this->audit('kyc_tier_changed', $borrower, "KYC tier set to {$tier} for borrower {$borrower->id}", [
            'previous_kyc_tier' => $previous, 'kyc_tier' => $tier, 'reason' => $reason, 'staff_user_id' => $by,
        ], 'medium');
    }

    private function audit(string $action, ?Borrower $borrower, string $message, array $meta, string $severity): void
    {
        try {
            app(AuditLogService::class)->log([
                'action' => $action,
                'category' => 'borrowers',
                'severity' => $severity,
                'subject_type' => 'borrower',
                'subject_id' => $borrower?->id,
                'company_id' => $borrower?->company_id,
                'message' => $message,
                'meta' => $meta,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Tier audit log failed', ['error' => $e->getMessage()]);
        }
    }
}

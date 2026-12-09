<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\BusinessApplication;
use Illuminate\Http\Request;

/**
 * Writes merchant (business application) lifecycle events to the audit trail:
 * approval, rejection, deletion, edits and account status (PND / review hold).
 *
 * Every entry records who performed it in meta.performed_by, alongside the
 * user_id the audit trail already resolves, so the actor survives even when the
 * staff record is later renamed or removed.
 */
class MerchantAuditService
{
    public const CATEGORY = 'merchants';

    /** Values never written to the audit log — only the fact that they changed. */
    private const MASKED_FIELDS = ['bvn', 'nin', 'dob', 'unique_number', 'id_value', 'nok_dob'];

    /** Bookkeeping or secret columns that are never diffed. */
    private const IGNORED_FIELDS = ['created_at', 'updated_at', 'deleted_at', 'password', 'temp_password', 'remember_token', 'totp_secret'];

    /** Application statuses that mean onboarding is still in progress (edits are low noise). */
    private const IN_PROGRESS_STATUSES = ['', 'pending'];

    /**
     * @param  array{reason: string, checklist_ok: bool, checklist_message: string}|null  $override
     *         Set when approved with the document / KYC completeness check skipped.
     */
    public function approved(BusinessApplication $application, ?Request $request = null, ?array $override = null): void
    {
        if ($override !== null) {
            $this->log($application, 'merchant_approved', 'critical', 'Merchant '.$this->label($application).' approved WITH OVERRIDE (document / KYC check skipped): '.$override['reason'], [
                'override' => true,
                'override_reason' => $override['reason'],
                'checklist_ok' => $override['checklist_ok'],
                'checklist_message' => $override['checklist_message'],
            ], $request);

            return;
        }

        $this->log($application, 'merchant_approved', 'high', 'Merchant '.$this->label($application).' approved', [], $request);
    }

    public function rejected(BusinessApplication $application, string $reason, ?Request $request = null): void
    {
        $this->log($application, 'merchant_rejected', 'high', 'Merchant '.$this->label($application).' rejected: '.$reason, [
            'reason' => $reason,
        ], $request);
    }

    /** Call before deleting, so the snapshot holds the record as it was. */
    public function deleted(BusinessApplication $application, ?Borrower $borrower, ?Request $request = null, bool $borrowerRetained = false): void
    {
        $this->log($application, 'merchant_deleted', 'critical', 'Merchant '.$this->label($application).' deleted'.($borrowerRetained ? ' (borrower kept: still has linked businesses, loans, savings or terminals)' : ''), [
            'borrower_retained' => $borrowerRetained,
            'deleted_data' => [
                'business_application' => $this->mask($application->attributesToArray()),
                'borrower' => $borrower ? $this->mask($borrower->attributesToArray()) : null,
            ],
        ], $request);
    }

    /**
     * Record an edit made through the onboarding wizard. $changes comes from diff().
     * Edits to a merchant that has already been submitted or decided are 'high'; saves
     * during first-time onboarding are 'medium' so they do not crowd the default view.
     */
    public function updated(BusinessApplication $application, string $section, array $changes, string $previousStatus, array $extra = [], ?Request $request = null): void
    {
        if (empty($changes) && empty($extra)) {
            return;
        }

        $inProgress = in_array(strtolower(trim($previousStatus)), self::IN_PROGRESS_STATUSES, true);
        $fields = implode(', ', array_keys($changes));

        $this->log(
            $application,
            'merchant_updated',
            $inProgress ? 'medium' : 'high',
            'Merchant '.$this->label($application)." edited ({$section})".($fields !== '' ? ": {$fields}" : ''),
            array_merge(['section' => $section, 'previous_status' => $previousStatus, 'changes' => $changes], $extra),
            $request
        );
    }

    /** PND / review hold / reactivation of a merchant's (or any customer's) account. */
    public function accountStatusChanged(Borrower $borrower, string $from, string $to, ?Request $request = null): void
    {
        $action = match ($to) {
            'pnd' => 'pnd_placed',
            'review_hold' => 'review_hold_placed',
            default => $from === 'pnd' ? 'pnd_removed' : 'account_reactivated',
        };

        $label = match ($to) {
            'pnd' => 'placed on Post No Debit (PND)',
            'review_hold' => 'placed on Review Hold',
            default => "restored to Active (was {$from})",
        };

        $application = BusinessApplication::where('borrower_id', $borrower->id)->latest('id')->first();
        $name = trim($borrower->first_name.' '.$borrower->last_name) ?: "#{$borrower->id}";

        app(AuditLogService::class)->log([
            'action' => $action,
            'category' => $application ? self::CATEGORY : 'borrowers',
            'severity' => 'critical',
            'message' => ($application ? 'Merchant ' : 'Customer ')."{$name} {$label}",
            'subject_type' => Borrower::class,
            'subject_id' => $borrower->id,
            'company_id' => $borrower->company_id ?? null,
            'meta' => [
                'from' => $from,
                'to' => $to,
                'business_application_id' => $application?->id,
                'performed_by' => $this->performer($request),
            ],
        ], $request);
    }

    /**
     * Field-level differences between two attribute snapshots, as
     * [field => ['from' => ..., 'to' => ...]]. Sensitive values are masked.
     */
    public function diff(array $before, array $after, string $prefix = ''): array
    {
        $changes = [];
        foreach ($after as $field => $new) {
            if (in_array($field, self::IGNORED_FIELDS, true) || is_array($new) || is_object($new)) {
                continue;
            }
            $old = $before[$field] ?? null;
            if ((string) $old === (string) $new) {
                continue;
            }
            $masked = in_array($field, self::MASKED_FIELDS, true);
            $changes[$prefix.$field] = [
                'from' => $masked ? '[changed]' : $old,
                'to' => $masked ? '[changed]' : $new,
            ];
        }

        return $changes;
    }

    /** Who performed the current request: staff user, logged-in borrower, or the public onboarding form. */
    public function performer(?Request $request = null): array
    {
        $user = ($request ?: request())?->user();
        if ($user) {
            return [
                'type' => 'staff',
                'id' => $user->id,
                'name' => trim($user->first_name.' '.$user->last_name) ?: $user->email,
                'email' => $user->email,
            ];
        }

        if (auth('borrower')->check()) {
            $borrower = auth('borrower')->user();

            return [
                'type' => 'borrower',
                'id' => $borrower->id,
                'name' => trim($borrower->first_name.' '.$borrower->last_name) ?: $borrower->phone,
            ];
        }

        return ['type' => 'public', 'id' => null, 'name' => 'Applicant (onboarding form)'];
    }

    private function log(BusinessApplication $application, string $action, string $severity, string $message, array $meta, ?Request $request): void
    {
        app(AuditLogService::class)->log([
            'action' => $action,
            'category' => self::CATEGORY,
            'severity' => $severity,
            'message' => $message,
            'subject_type' => BusinessApplication::class,
            'subject_id' => $application->id,
            'company_id' => $application->company_id ?? $request?->user()?->company_id,
            'meta' => array_merge([
                'business_application_id' => $application->id,
                'business_name' => $application->business_name,
                'borrower_id' => $application->borrower_id,
                'performed_by' => $this->performer($request),
            ], $meta),
        ], $request);
    }

    private function label(BusinessApplication $application): string
    {
        return ($application->business_name ?: 'business')." (#{$application->id})";
    }

    private function mask(array $attributes): array
    {
        foreach ($attributes as $field => $value) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                unset($attributes[$field]);
            } elseif (in_array($field, self::MASKED_FIELDS, true) && $value !== null && $value !== '') {
                $attributes[$field] = '[redacted]';
            }
        }

        return $attributes;
    }
}

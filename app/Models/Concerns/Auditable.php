<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes an audit_logs row, with old and new values, whenever the model is
 * created, updated, deleted or restored — whoever or whatever did it (staff
 * request, borrower, queue job, artisan command).
 *
 * Add `use Auditable;` to a model and, where useful, override:
 *   $auditExclude — columns whose churn is not worth a row (running balances
 *                   already covered by the ledger, last-seen timestamps, ...)
 *   $auditLabel   — human name used in the message (defaults to the class name)
 *
 * Changes made through query-builder updates (Model::where()->update(...),
 * DB::table(...)) never fire model events and so are NOT captured here.
 */
trait Auditable
{
    /** Never recorded, on any model. */
    private static array $auditAlwaysExclude = [
        'created_at', 'updated_at', 'deleted_at', 'remember_token',
    ];

    /** Recorded as changed, but the values are replaced with [redacted]. */
    private static array $auditSensitiveWords = [
        'password', 'pin', 'otp', 'token', 'secret', 'bvn', 'nin', 'dob', 'card', 'cvv',
    ];

    public static function bootAuditable(): void
    {
        static::created(fn ($model) => $model->writeAudit('created'));
        static::updated(fn ($model) => $model->writeAudit('updated'));
        static::deleted(fn ($model) => $model->writeAudit('deleted'));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($model) => $model->writeAudit('restored'));
        }
    }

    protected function writeAudit(string $event): void
    {
        try {
            $changes = $this->auditChanges($event);

            // An update that only touched excluded columns is not worth a row.
            if ($event === 'updated' && $changes === []) {
                return;
            }

            $label = $this->auditLabel ?? class_basename($this);
            $name = $this->auditSubjectName();
            $user = auth()->user();
            $request = app()->runningInConsole() ? null : request();

            AuditLog::create([
                'user_id' => $user?->id,
                'user_type' => $user ? 'staff' : 'system',
                'company_id' => $user?->company_id ?? $this->getAttribute('company_id'),
                'branch_id' => $user?->branch_id ?? $this->getAttribute('branch_id'),
                'category' => method_exists($this, 'auditCategory') ? $this->auditCategory() : Str::snake(Str::plural(class_basename($this))),
                'action' => match ($event) {
                    'created' => 'add',
                    'updated' => 'update',
                    'deleted' => 'delete',
                    default => $event,
                },
                'severity' => $event === 'deleted' ? 'critical' : 'medium',
                'message' => Str::limit(ucfirst($event).' '.$label.' #'.$this->getKey().($name ? " ({$name})" : '').($event === 'updated' ? ': '.implode(', ', array_keys($changes)) : ''), 1000),
                'subject_type' => static::class,
                'subject_id' => $this->getKey(),
                'method' => $request?->method(),
                'url' => $request?->fullUrl(),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'meta' => [
                    'source' => app()->runningInConsole() ? 'console_or_job' : 'web',
                    'changes' => $changes,
                ],
            ]);
        } catch (Throwable $e) {
            // Auditing must never break the business action it describes.
            report($e);
        }
    }

    /** @return array<string, array{old: mixed, new: mixed}> */
    protected function auditChanges(string $event): array
    {
        $exclude = array_merge(self::$auditAlwaysExclude, $this->auditExclude ?? []);

        $new = match ($event) {
            'updated' => $this->getChanges(),
            'created' => $this->getAttributes(),
            default => [],
        };

        $changes = [];
        foreach ($new as $column => $value) {
            if (in_array($column, $exclude, true)) {
                continue;
            }

            $old = $event === 'updated' ? $this->getOriginal($column) : null;
            if ($event === 'updated' && $old == $value) {
                continue;
            }

            $changes[$column] = $this->auditIsSensitive($column)
                ? ['old' => '[redacted]', 'new' => '[redacted]']
                : ['old' => $this->auditValue($old), 'new' => $this->auditValue($value)];
        }

        return $changes;
    }

    protected function auditIsSensitive(string $column): bool
    {
        return (bool) array_intersect(preg_split('/[^a-z0-9]+/', Str::snake($column)), self::$auditSensitiveWords);
    }

    protected function auditValue(mixed $value): mixed
    {
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value);
        }

        return is_string($value) ? Str::limit($value, 500) : $value;
    }

    protected function auditSubjectName(): ?string
    {
        foreach (['name', 'account_name', 'business_name', 'serial_no', 'account_number', 'loan_account_number', 'email'] as $field) {
            $value = $this->getAttribute($field);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        $full = trim(($this->getAttribute('first_name') ?? '').' '.($this->getAttribute('last_name') ?? ''));

        return $full !== '' ? $full : null;
    }
}

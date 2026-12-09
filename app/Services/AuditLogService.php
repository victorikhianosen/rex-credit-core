<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogService
{
    // Methods that change state — every one of these is logged
    private const MUTATING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    // Many legacy admin actions are plain GET links (e.g. /loans/delete_loan/{id}),
    // so a GET whose path names one of these actions is logged too
    private const GET_ACTION_KEYWORDS = [
        'delete',
        'destroy',
        'remove',
        'approve',
        'reject',
        'reverse',
        'activate',
        'toggle',
        'disburse',
        'restore',
        'cancel',
        'update_status',
        'close',
        'change_branch',
        'move_borrower',
        'freeze',
        'block',
        'suspend',
        'reset_device',
    ];

    // Input keys whose values never go into the trail
    private const SENSITIVE_INPUT_KEYWORDS = [
        'password',
        'pin',
        'otp',
        'token',
        'secret',
        'bvn',
        'nin',
        'dob',
        'card',
        'cvv',
    ];

    private const LOGGED_ATTRIBUTE = 'audit_logged';

    // Paths to always skip
    private const ALWAYS_SKIP_PREFIXES = [
        '/admin/audit_management',
        '/admin/log-viewer',
    ];

    // Paths that are noisy POST/AJAX endpoints — never worth logging
    private const NOISE_KEYWORDS = [
        'process_',
        'datatable',
        'process_audit',
        'process_savings',
        'process_loan',
        'process_repayment',
        'chart',
        'notification',
        'analytics',
        'view_collection_sheet_template',
    ];

    public function log(array $data, ?Request $request = null): AuditLog
    {
        $request = $request ?: request();

        $payload = array_merge([
            'user_id'      => $data['user_id']      ?? $this->resolveUserId($request),
            'user_type'    => $data['user_type']     ?? $this->resolveUserType($request),
            'company_id'   => $data['company_id']    ?? $this->resolveCompanyId($request),
            'branch_id'    => $data['branch_id']     ?? $this->resolveBranchId($request),
            'category'     => $data['category']      ?? $this->inferCategory($request),
            'action'       => $data['action']        ?? $this->inferAction($request),
            'severity'     => $data['severity']      ?? $this->inferSeverity($data, $request),
            'message'      => $data['message']       ?? null,
            'subject_type' => $data['subject_type']  ?? null,
            'subject_id'   => $data['subject_id']    ?? null,
            'method'       => $data['method']        ?? $request?->method(),
            'url'          => $data['url']           ?? $request?->fullUrl(),
            'ip_address'   => $data['ip_address']    ?? $request?->ip(),
            'user_agent'   => $data['user_agent']    ?? $request?->userAgent(),
            'status_code'  => $data['status_code']   ?? null,
            'meta'         => $data['meta']          ?? null,
        ], $data);

        // Lets AuditTrail skip its generic row when the controller already logged the action
        // (a page visit says nothing about the action, so it doesn't count)
        if ($payload['action'] !== 'page_visit') {
            $request?->attributes->set(self::LOGGED_ATTRIBUTE, true);
        }

        return AuditLog::create($payload);
    }

    public function wasLogged(Request $request): bool
    {
        return (bool) $request->attributes->get(self::LOGGED_ATTRIBUTE, false);
    }

    /**
     * Legacy admin actions answer with a redirect and a flashed message, so the
     * status code alone (302) says nothing about whether the action worked.
     *
     * @return array{outcome: string, feedback: ?string}
     */
    public function describeOutcome(Request $request, int $statusCode): array
    {
        $flashed = [];
        if ($request->hasSession()) {
            $session = $request->session();
            // Only messages flashed by this request, not ones left over from the previous page
            foreach ((array) $session->get('_flash.new', []) as $key) {
                $flashed[$key] = $session->get($key);
            }
        }

        if (isset($flashed['errors'])) {
            $errors = $flashed['errors'];
            $first = is_object($errors) && method_exists($errors, 'first') ? $errors->first() : null;

            return ['outcome' => 'failed', 'feedback' => $first ?: 'Validation failed'];
        }

        foreach (['error', 'danger', 'warning'] as $key) {
            if (!empty($flashed[$key]) && is_string($flashed[$key])) {
                return ['outcome' => 'failed', 'feedback' => $flashed[$key]];
            }
        }

        if ($statusCode >= 400) {
            return ['outcome' => 'failed', 'feedback' => null];
        }

        foreach (['success', 'message', 'status'] as $key) {
            if (!empty($flashed[$key]) && is_string($flashed[$key])) {
                return ['outcome' => 'success', 'feedback' => $flashed[$key]];
            }
        }

        return ['outcome' => 'success', 'feedback' => null];
    }

    /**
     * Request input worth keeping in the trail (e.g. ?borrower_id=12), minus secrets and uploads.
     */
    public function sanitizedInput(Request $request): array
    {
        $input = [];
        foreach ($request->except('_token', '_method') as $key => $value) {
            // Match whole words of the key, so 'opening_balance' isn't caught by 'nin'
            $words = preg_split('/[^a-z0-9]+/', Str::snake((string) $key));
            if (array_intersect($words, self::SENSITIVE_INPUT_KEYWORDS)) {
                $input[$key] = '[redacted]';
            } elseif (is_scalar($value) || $value === null) {
                $input[$key] = is_string($value) ? Str::limit($value, 200) : $value;
            } elseif (is_array($value)) {
                $input[$key] = '[' . count($value) . ' items]';
            }
        }

        return $input;
    }

    public function shouldSkip(Request $request): bool
    {
        $path = '/' . ltrim($request->path(), '/');

        foreach (self::ALWAYS_SKIP_PREFIXES as $prefix) {
            if (Str::startsWith($path, $prefix)) {
                return true;
            }
        }

        // Skip AJAX/DataTable noise even if POST
        if ($request->ajax() || $request->expectsJson()) {
            $lowerPath = strtolower($path);
            foreach (self::NOISE_KEYWORDS as $noise) {
                if (Str::contains($lowerPath, $noise)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function isAuditableAction(Request $request): bool
    {
        if (in_array(strtoupper($request->method()), self::MUTATING_METHODS, true)) {
            return true;
        }

        return $request->isMethod('GET')
            && Str::contains(strtolower($request->path()), self::GET_ACTION_KEYWORDS);
    }

    public function inferCategory(Request $request): ?string
    {
        $segments = array_values(array_filter(explode('/', trim($request->path(), '/'))));
        if (empty($segments)) {
            return 'system';
        }

        $first = $segments[0];
        if (in_array($first, ['admin', 'staff'], true)) {
            return strtolower($segments[1] ?? $first);
        }

        return strtolower($first);
    }

    public function inferAction(Request $request): string
    {
        $path   = strtolower($request->path());
        $method = strtoupper($request->method());

        if (Str::contains($path, ['delete', 'destroy', 'remove'])) {
            return 'delete';
        }
        if (Str::contains($path, ['update', 'edit', 'close', 'change_branch', 'move_borrower', 'freeze', 'block', 'suspend', 'reset_device'])) {
            return 'update';
        }
        if (Str::contains($path, ['create', 'add', 'store'])) {
            return 'add';
        }

        return match ($method) {
            'POST'           => 'add',
            'PUT', 'PATCH'   => 'update',
            'DELETE'         => 'delete',
            default          => strtolower($method),
        };
    }

    public function inferSeverity(array $data, ?Request $request = null): string
    {
        $action   = strtolower($data['action']   ?? $this->inferAction($request ?? request()));
        $category = strtolower($data['category'] ?? '');

        // Critical: auth events, money, deletes, 2FA actions
        $criticalActions = [
            'login',
            'logout',
            'login_failed',
            'login_credentials_accepted',
            '2fa_setup',
            '2fa_reset',
            'delete',
            'transaction',
            'transfer',
            'bills_vend',
            'page_visit'
        ]; // page_visit is low but listed for override below

        if ($action === 'page_visit') {
            return 'low';
        }

        if (in_array($action, [
            'login',
            'logout',
            'login_failed',
            'login_credentials_accepted',
            '2fa_setup',
            '2fa_reset',
            'delete',
            'transaction',
            'transfer',
            'bills_vend'
        ], true)) {
            return 'critical';
        }

        if ($category === 'money' || Str::contains($category, ['transfer', 'repayment', 'savings'])) {
            return 'critical';
        }

        // High: CRUD on core entities
        if (
            in_array($action, ['add', 'update'], true)
            && Str::contains($category, ['loan', 'borrower', 'staff', 'savings', 'repayment', 'schedule'])
        ) {
            return 'high';
        }

        // Medium: settings, roles, permissions, general CRUD
        if (in_array($action, ['add', 'update', 'delete'], true)) {
            return 'medium';
        }

        return 'medium';
    }

    private function resolveUserId(Request $request): ?int
    {
        if ($request->user()) {
            return $request->user()->id;
        }
        if (auth('borrower')->check()) {
            return auth('borrower')->id();
        }
        return null;
    }

    private function resolveUserType(Request $request): string
    {
        if ($request->user()) {
            return 'staff';
        }
        if (auth('borrower')->check()) {
            return 'borrower';
        }
        return 'system';
    }

    private function resolveCompanyId(Request $request): ?int
    {
        if ($request->user()) {
            return $request->user()->company_id;
        }
        if (auth('borrower')->check()) {
            return auth('borrower')->user()->company_id ?? null;
        }
        return null;
    }

    private function resolveBranchId(Request $request): ?int
    {
        if ($request->user()) {
            return $request->user()->branch_id;
        }
        if (auth('borrower')->check()) {
            return auth('borrower')->user()->branch_id ?? null;
        }
        return null;
    }
}

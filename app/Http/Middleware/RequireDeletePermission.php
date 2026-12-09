<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks every delete action unless the staff member holds `records_delete`
 * (Super Admin always does). Applied to the whole web group so new delete
 * routes are covered without remembering to gate them. A delete is:
 *  - a route whose URI, name or controller method says delete/destroy, or
 *  - a query/body flag such as `?loan_fee_action=delete` or `?delete_group=1`
 *    (those are handled inside list-page controllers, not on their own route).
 */
class RequireDeletePermission
{
    public const PERMISSION = 'records_delete';

    /** Query/body keys that look like "delete" but only reset a UI preference. */
    private const NOT_RECORD_DELETES = ['delete_show_columns'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $this->isDeleteRequest($request) || $user->staff?->hasPermission(self::PERMISSION)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => 'error', 'message' => 'Permission denied.'], 403);
        }

        return redirect()->back()->with('error', 'Permission denied.');
    }

    public static function isDeleteRequest(Request $request): bool
    {
        $route = $request->route();

        if ($route) {
            // "deleted" (e.g. get_deleted_record) is a viewer, not a delete.
            $haystack = $route->uri().' '.$route->getName().' '.$route->getActionMethod();
            if (preg_match('/delete(?!d)|destroy/i', $haystack)) {
                return true;
            }
        }

        foreach ($request->all() as $key => $value) {
            if (in_array($key, self::NOT_RECORD_DELETES, true)) {
                continue;
            }
            if (preg_match('/^delete/i', (string) $key)) {
                return true;
            }
            if (is_string($value) && strcasecmp($value, 'delete') === 0 && preg_match('/(^|_)action$/i', (string) $key)) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Http\Middleware;

use App\Services\Approvals\ApprovalGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maker–checker capture layer for a privileged route.
 *
 *   ->middleware('dual.control:gl.manual_journal.post')
 *
 * When dual control applies, the request is captured as a pending_action and
 * the maker is bounced back with a "submitted for approval" flash instead of
 * the write running. When it does not apply (feature off, action not
 * enrolled, no enabled policy, below threshold) the request continues
 * untouched. See docs/maker-checker-plan.md §4.2.
 */
class DualControl
{
    public function __construct(private readonly ApprovalGate $gate) {}

    public function handle(Request $request, Closure $next, string $actionKey): Response
    {
        $payload = [
            'route' => optional($request->route())->getName(),
            'method' => $request->method(),
            'params' => optional($request->route())->parameters() ?: [],
            'input' => $request->except(['_token', '_method', 'password', 'password_confirmation', 'pin']),
        ];

        $result = $this->gate->guard($actionKey, $payload);

        if ($result->proceed) {
            return $next($request);
        }

        $action = $result->pendingAction;

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'pending_approval',
                'message' => 'Submitted for approval.',
                'pending_action_id' => $action->id,
            ], Response::HTTP_ACCEPTED);
        }

        return redirect()->back()->with(
            'approval_submitted',
            'Submitted for approval — a second authoriser must approve this before it takes effect. Reference #'.$action->id.'.'
        );
    }
}

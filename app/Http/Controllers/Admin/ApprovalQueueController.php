<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PendingAction;
use App\Services\Approvals\ApprovalGate;
use App\Services\Approvals\ApprovalPolicyCatalog;
use App\Services\Approvals\Exceptions\ApprovalException;
use Illuminate\Http\Request;

/**
 * Maker–checker approval queue. See docs/maker-checker-plan.md §4.7.
 */
class ApprovalQueueController extends Controller
{
    public function __construct(private readonly ApprovalGate $gate) {}

    /** Checker view — everything awaiting a decision in this company. */
    public function index(Request $request, ApprovalPolicyCatalog $catalog)
    {
        // Keep approval_policies in step with config defaults (add-only).
        $catalog->sync();

        $status = $request->query('status', 'open');

        $query = PendingAction::with(['maker', 'approvals'])->latest();

        match ($status) {
            'open' => $query->open(),
            'awaiting' => $query->awaiting(),
            'all' => null,
            default => $query->where('status', $status),
        };

        if ($actionKey = $request->query('action_key')) {
            $query->where('action_key', $actionKey);
        }

        $pendingActions = $query->paginate(25)->withQueryString();

        $counts = [
            'pending' => PendingAction::where('status', PendingAction::STATUS_PENDING)->count(),
            'approved' => PendingAction::where('status', PendingAction::STATUS_APPROVED)->count(),
            'failed' => PendingAction::where('status', PendingAction::STATUS_FAILED)->count(),
        ];

        return view('admin.approvals.index', compact('pendingActions', 'counts', 'status'));
    }

    /** Maker view — my own submissions. */
    public function mine(Request $request)
    {
        $pendingActions = PendingAction::with('approvals')
            ->where('maker_id', auth()->id())
            ->latest()
            ->paginate(25);

        return view('admin.approvals.mine', compact('pendingActions'));
    }

    public function show(PendingAction $pendingAction)
    {
        $pendingAction->load(['maker', 'approvals.checker', 'events', 'subject']);

        return view('admin.approvals.show', compact('pendingAction'));
    }

    public function approve(Request $request, PendingAction $pendingAction)
    {
        $data = $request->validate(['comment' => 'required|string|max:1000']);

        try {
            $this->gate->approve($pendingAction, $request->user(), $data['comment']);
        } catch (ApprovalException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.approvals.show', $pendingAction->id)
            ->with('success', 'Decision recorded.');
    }

    public function reject(Request $request, PendingAction $pendingAction)
    {
        $data = $request->validate(['comment' => 'required|string|max:1000']);

        try {
            $this->gate->reject($pendingAction, $request->user(), $data['comment']);
        } catch (ApprovalException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.approvals.show', $pendingAction->id)
            ->with('success', 'Action rejected.');
    }
}

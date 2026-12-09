<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\TransactionReversalRefused;
use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Models\FraudReview;
use App\Models\FraudRuleException;
use App\Models\RiskDecision;
use App\Models\SavingsTransaction;
use App\Services\Approvals\Executors\ReverseTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Fraud Review Screen — docs/fraud-review-screen-plan.md (rexmobileapp). Reads and
 * writes risk_decisions / fraud_reviews / fraud_rule_exceptions directly against the
 * shared database (same pattern as BorrowerController::update_pnd_status() and
 * WatchlistController) — no cross-app API call needed, both apps already point at the
 * same physical DB.
 *
 * Distinct from Admin\WatchlistController on purpose: that screen is about manually
 * watchlisted customers (borrowers.is_watchlisted), unrelated to RiskEngineService's
 * automated rule engine. This screen is the review surface for THAT engine's own
 * decisions (risk_decisions) and freezes (borrower.status = review_hold/pnd via
 * auto_frozen).
 */
class FraudReviewController extends Controller
{
    /** Kept in sync with rexmobileapp's config('fraud.auto_freeze.status') default. */
    private const DEFAULT_LOCK_STATUS = 'review_hold';

    // ── Activity log (hard-rule decisions + notify-only flags, all borrowers) ──────

    public function activity(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $rule = $request->input('rule');
        $verdict = $request->input('verdict');
        $search = $request->input('search');
        $from = $request->input('from');
        $to = $request->input('to');

        $decisions = DB::table('risk_decisions as d')
            ->join('borrowers as b', 'b.id', '=', 'd.borrower_id')
            ->where('b.company_id', $companyId)
            ->select([
                DB::raw("'rule' as source"),
                'd.id',
                'd.borrower_id',
                DB::raw("TRIM(CONCAT(COALESCE(b.first_name,''),' ',COALESCE(b.last_name,''))) as borrower_name"),
                'b.phone as borrower_phone',
                'd.event_type',
                'd.recipient_key',
                'd.amount',
                'd.reference',
                'd.verdict',
                'd.rule',
                'd.auto_frozen',
                'd.created_at',
            ]);

        $flags = DB::table('audit_logs as a')
            ->join('borrowers as b', 'b.id', '=', 'a.subject_id')
            ->where('a.category', 'fraud')
            ->where('a.subject_type', 'borrower')
            ->where('b.company_id', $companyId)
            ->select([
                DB::raw("'notify' as source"),
                'a.id',
                'a.subject_id as borrower_id',
                DB::raw("TRIM(CONCAT(COALESCE(b.first_name,''),' ',COALESCE(b.last_name,''))) as borrower_name"),
                'b.phone as borrower_phone',
                DB::raw('NULL as event_type'),
                DB::raw('NULL as recipient_key'),
                DB::raw('NULL as amount'),
                DB::raw('NULL as reference'),
                DB::raw("'notify' as verdict"),
                // action is "velocity_flag_<rule>" or "risk_engine_auto_freeze" — bare rule name.
                DB::raw("TRIM(LEADING 'velocity_flag_' FROM a.action) as rule"),
                DB::raw('0 as auto_frozen'),
                'a.created_at',
            ]);

        $union = $decisions->unionAll($flags);

        $base = DB::query()->fromSub($union, 'activity');

        if ($rule) {
            $base->where('activity.rule', $rule);
        }
        if ($verdict) {
            $base->where('activity.verdict', $verdict);
        }
        if ($from) {
            $base->whereDate('activity.created_at', '>=', $from);
        }
        if ($to) {
            $base->whereDate('activity.created_at', '<=', $to);
        }
        if ($search) {
            $base->where(function ($q) use ($search) {
                $q->where('activity.borrower_name', 'like', "%{$search}%")
                    ->orWhere('activity.borrower_phone', 'like', "%{$search}%")
                    ->orWhere('activity.reference', 'like', "%{$search}%");
            });
        }

        $activity = $base->orderByDesc('activity.created_at')->paginate(25)->withQueryString();

        return view('admin.fraud-review.activity', [
            'activity' => $activity,
            'rule'     => $rule,
            'verdict'  => $verdict,
            'search'   => $search,
            'from'     => $from,
            'to'       => $to,
        ]);
    }

    // ── Held accounts (auto-frozen only — never a manually-set PND) ───────────────

    public function held(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $held = Borrower::where('company_id', $companyId)
            ->whereIn('status', [self::DEFAULT_LOCK_STATUS, 'pnd'])
            ->whereIn('id', function ($q) {
                // Only accounts a fraud rule actually auto-froze — a manually-set PND
                // (via the generic Account Status toggle) is out of this screen's scope.
                $q->select('borrower_id')->from('risk_decisions')->where('auto_frozen', true);
            })
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        // Latest auto-freezing decision per borrower on this page, for the "triggering rule" column.
        $borrowerIds = collect($held->items())->pluck('id')->all();
        $latestDecisions = RiskDecision::whereIn('borrower_id', $borrowerIds)
            ->where('auto_frozen', true)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('borrower_id')
            ->map(fn ($rows) => $rows->first());

        return view('admin.fraud-review.held', [
            'held'            => $held,
            'latestDecisions' => $latestDecisions,
        ]);
    }

    // ── Release a freeze (+ optional exception) ────────────────────────────────────

    public function release(Request $request)
    {
        $validated = $request->validate([
            'borrower_id'          => 'required|integer',
            'risk_decision_id'     => 'nullable|integer',
            'note'                 => 'required|string|max:1000',
            'create_exception'     => 'nullable|boolean',
            'exception_rule'       => 'nullable|string|max:60',
            'exception_mode'       => 'nullable|in:suppress,raise_threshold',
            'exception_floor'      => 'nullable|numeric|min:0',
            'exception_months'     => 'nullable|integer|min:1|max:36',
        ]);

        $companyId = auth()->user()->company_id;
        $borrower = Borrower::where('company_id', $companyId)->findOrFail($validated['borrower_id']);

        if (!in_array($borrower->status, [self::DEFAULT_LOCK_STATUS, 'pnd'], true)) {
            return redirect()->back()->with('error', 'This account is not currently held.');
        }

        $latestAutoFreeze = RiskDecision::where('borrower_id', $borrower->id)
            ->where('auto_frozen', true)
            ->orderByDesc('created_at')
            ->first();

        if (!$latestAutoFreeze) {
            return redirect()->back()->with('error', 'This account was not auto-frozen by a fraud rule — use the Account Status action on the borrower profile instead.');
        }

        DB::transaction(function () use ($validated, $borrower, $latestAutoFreeze) {
            $borrower->status = 'active';
            $borrower->save();

            FraudReview::create([
                'borrower_id'      => $borrower->id,
                'risk_decision_id' => $validated['risk_decision_id'] ?? $latestAutoFreeze->id,
                'action'           => 'release',
                'reviewed_by_name' => trim(auth()->user()->first_name . ' ' . auth()->user()->last_name),
                'reviewed_by_email'=> auth()->user()->email,
                'note'             => $validated['note'],
            ]);

            if ($validated['create_exception'] ?? false) {
                $mode = $validated['exception_mode'] ?? FraudRuleException::MODE_SUPPRESS;
                $threshold = null;
                if ($mode === FraudRuleException::MODE_RAISE_THRESHOLD && !empty($validated['exception_floor'])) {
                    $threshold = ['floor_amount' => (float) $validated['exception_floor']];
                }

                FraudRuleException::create([
                    'borrower_id'        => $borrower->id,
                    'rule'               => $validated['exception_rule'] ?: $latestAutoFreeze->rule,
                    'mode'               => $mode,
                    'threshold_override' => $threshold,
                    'risk_decision_id'   => $latestAutoFreeze->id,
                    'reason'             => $validated['note'],
                    'created_by_name'    => trim(auth()->user()->first_name . ' ' . auth()->user()->last_name),
                    'created_by_email'   => auth()->user()->email,
                    'expires_at'         => now()->addMonths((int) ($validated['exception_months'] ?? 12)),
                ]);
            }
        });

        return redirect()->back()->with('success', "Account restored to Active for {$borrower->first_name} {$borrower->last_name}.");
    }

    // ── Reverse a completed, notify-only-flagged INTERNAL transfer only ───────────

    public function reverseTransaction(Request $request)
    {
        $validated = $request->validate([
            'reference' => 'required|string|max:100',
            'note'      => 'required|string|max:1000',
        ]);

        $companyId = auth()->user()->company_id;
        $reference = $validated['reference'];

        // The triggering decision (if any) tells us whether this was internal or
        // outward money movement — an outward/interbank transfer already settled
        // externally and can't be reversed as a local ledger operation. Reject
        // outright rather than let a reviewer accidentally credit a customer for
        // money that's still sitting at another bank.
        $decision = RiskDecision::where('reference', $reference)->first();
        if ($decision && $decision->event_type !== 'transfer_internal') {
            return redirect()->back()->with('error', 'Only internal (Rex-to-Rex) transfers can be reversed from this screen — an outward/interbank transfer needs a bank recall/dispute, not a local reversal.');
        }

        // Both legs share the reference; the sender's debit row is the request's subject.
        $transaction = SavingsTransaction::where('reference', $reference)
            ->whereHas('borrower', fn ($q) => $q->where('company_id', $companyId))
            ->orderByDesc('debit')
            ->orderBy('id')
            ->first();

        if (!$transaction) {
            return redirect()->back()->with('error', "Transaction with reference {$reference} not found.");
        }

        $borrower = Borrower::find($transaction->borrower_id);

        // Shared with the Transaction Monitor: reverses both legs and the GL, under
        // maker–checker. The FraudReview audit row is written when the reversal runs.
        try {
            $outcome = app(ReverseTransaction::class)->submit([
                'mode'             => 'completed',
                'tx_id'            => (int) $transaction->id,
                'reference'        => $transaction->reference,
                'reason'           => $validated['note'],
                'origin'           => 'fraud_review',
                'risk_decision_id' => $decision?->id,
                'amount'           => (float) $transaction->transaction_amount,
                'customer'         => $borrower ? trim($borrower->first_name . ' ' . $borrower->last_name) : null,
                'account'          => optional($transaction->savings)->account_number,
                'category'         => $transaction->category,
            ]);
        } catch (TransactionReversalRefused $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Reversal failed: ' . $e->getMessage());
        }

        if ($outcome['status'] === 'pending_approval') {
            return redirect()->back()->with('success', "Reversal of {$reference} submitted for approval (request #{$outcome['pending_action']->id}). It takes effect once a second authoriser approves it.");
        }

        return redirect()->back()->with('success', "Transaction {$reference} reversed.");
    }

    // ── Active exceptions (view + revoke) ───────────────────────────────────────────

    public function exceptions(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $exceptions = FraudRuleException::whereIn('borrower_id', function ($q) use ($companyId) {
                $q->select('id')->from('borrowers')->where('company_id', $companyId);
            })
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $borrowerNames = Borrower::whereIn('id', collect($exceptions->items())->pluck('borrower_id')->unique())
            ->get()
            ->keyBy('id');

        return view('admin.fraud-review.exceptions', [
            'exceptions'    => $exceptions,
            'borrowerNames' => $borrowerNames,
        ]);
    }

    public function revokeException(Request $request)
    {
        $validated = $request->validate(['id' => 'required|integer']);

        $companyId = auth()->user()->company_id;

        $exception = FraudRuleException::whereIn('borrower_id', function ($q) use ($companyId) {
                $q->select('id')->from('borrowers')->where('company_id', $companyId);
            })
            ->findOrFail($validated['id']);

        $exception->revoked_at = now();
        $exception->save();

        return redirect()->back()->with('success', 'Exception revoked — the rule will apply to this customer again.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\RewardProgram;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReferralController extends Controller
{
    /**
     * Signup/referral reward program settings. The program is global (one budget and
     * one set of amounts across tenants); payouts are made by rexmobileapp.
     */
    public function settings()
    {
        $program = RewardProgram::current();
        abort_unless($program, 404, 'Reward program is not set up — run the rexmobileapp migrations.');

        $glFields = collect(self::GL_FIELDS)->map(fn ($meta) => $meta + [
            'options' => $this->glOptions($meta['group']),
        ])->all();

        return view('admin.referrals.settings', [
            'program' => $program,
            'glFields' => $glFields,
        ]);
    }

    /**
     * Finance's reward GLs (accrual): provision Dr Expense / Cr Payable at signup,
     * payment Dr Payable / Cr customer, unpaid at period end Dr Payable / Cr Expense.
     * group = account_type_mains id (7 Expense, 9 Liability).
     */
    private const GL_FIELDS = [
        'signup_expense_gl_code' => ['label' => 'App Download / Onboarding Incentive Expense', 'group' => 7, 'suggested' => '50050074'],
        'signup_payable_gl_code' => ['label' => 'App Download / Onboarding Incentive Payable', 'group' => 9, 'suggested' => '20070034'],
        'referral_expense_gl_code' => ['label' => 'Customer Referral Bonus Expense', 'group' => 7, 'suggested' => '50050073'],
        'referral_payable_gl_code' => ['label' => 'Customer Referral Bonus Payable', 'group' => 9, 'suggested' => '20070033'],
    ];

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'enabled' => 'nullable|boolean',
            'starts_at' => 'required_if:enabled,1|nullable|date',
            'signup_amount' => 'required|numeric|min:1',
            'referral_amount' => 'required|numeric|min:1',
            'min_funding_amount' => 'required|numeric|min:1',
            'budget_total' => 'required|numeric|min:0',
            'ends_at' => ['nullable', 'date', 'after:starts_at', function ($attribute, $value, $fail) {
                // Re-saving an end date that has already passed is fine; picking a new one in the past isn't.
                $current = optional(RewardProgram::current())->ends_at;
                $endsAt = Carbon::parse($value);
                if ($endsAt->isPast() && ! ($current && $current->equalTo($endsAt->startOfMinute()))) {
                    $fail('The bonus period end cannot be in the past.');
                }
            }],
        ] + collect(self::GL_FIELDS)->map(fn () => 'required|string|max:32')->all());

        $glCodes = [];
        $glErrors = [];
        foreach (self::GL_FIELDS as $field => $meta) {
            $code = trim((string) $validated[$field]);
            $glCodes[$field] = $code;

            if (! ChartOfAccount::withoutGlobalScopes()->where('code', $code)->where('group', $meta['group'])->exists()) {
                $kind = $meta['group'] === 7 ? 'expense' : 'liability';
                $glErrors[$field] = "{$meta['label']}: no {$kind} account has GL code {$code}.";
            }
        }
        if ($glErrors !== []) {
            return back()->withInput()->withErrors($glErrors);
        }

        $error = DB::transaction(function () use ($validated, $glCodes) {
            // Same row lock rexmobileapp takes before reserving budget.
            $program = RewardProgram::current(lock: true);

            if ((float) $validated['budget_total'] + 0.0001 < (float) $program->budget_committed) {
                return 'The budget cannot be lower than the ₦'.number_format((float) $program->budget_committed, 2).' already committed to rewards.';
            }

            $wasRunning = $program->enabled && $program->status === RewardProgram::STATUS_OPEN;

            $program->fill([
                'enabled' => (bool) ($validated['enabled'] ?? false),
                'starts_at' => $validated['starts_at'] ?? null,
                'signup_amount' => $validated['signup_amount'],
                'referral_amount' => $validated['referral_amount'],
                'min_funding_amount' => $validated['min_funding_amount'],
                'budget_total' => $validated['budget_total'],
                'ends_at' => $validated['ends_at'] ?? null,
            ] + $glCodes);

            $hasRoom = $program->remaining() + 0.0001 >= $program->smallestReward();

            if (! $hasRoom) {
                if ($program->status !== RewardProgram::STATUS_CLOSED) {
                    $program->status = RewardProgram::STATUS_CLOSED;
                    $program->closed_at = now();
                }
            } elseif ($program->enabled && ! $wasRunning) {
                // (Re)opening starts a fresh window: only funding from now on counts,
                // so users who funded while the program was closed or off are not paid.
                $program->status = RewardProgram::STATUS_OPEN;
                $program->closed_at = null;
                $program->opened_at = now();
            }

            $program->save();

            return null;
        });

        if ($error) {
            return back()->withInput()->withErrors(['budget_total' => $error]);
        }

        return redirect()->route('admin.referrals.settings')
            ->with('success', 'Reward program settings updated successfully.');
    }

    /**
     * savings_transactions categories that count as funding toward the reward
     * threshold. Mirrors rexmobileapp's config('rewards.funding_categories').
     */
    private const FUNDING_CATEGORIES = ['inward_transfer', 'internal_transfer'];

    /**
     * Every referred customer with their referrer, funding so far toward the reward
     * threshold, and the status of both rewards (the customer's and the referrer's).
     * status: a bucket from rewardBucket() — the signup reward's status, or for
     * customers without one: pending (below the threshold, or qualified and awaiting
     * processing) or not_eligible.
     */
    public function referred(Request $request)
    {
        if ($legacy = $this->legacyStatusRedirect($request, 'admin.referrals.referred')) {
            return $legacy;
        }

        $status = $request->input('status');
        $search = trim((string) $request->input('search'));
        $program = RewardProgram::current();

        $base = DB::table('borrowers as b')
            ->join('borrowers as r', 'r.id', '=', 'b.referred_by_borrower_id')
            ->leftJoin('reward_payouts as rs', fn ($j) => $j->on('rs.qualifying_borrower_id', '=', 'b.id')->where('rs.type', 'signup'))
            ->leftJoin('reward_payouts as rr', fn ($j) => $j->on('rr.qualifying_borrower_id', '=', 'b.id')->where('rr.type', 'referral'))
            ->leftJoinSub($this->fundingTotals($program, fn ($q) => $q->whereNotNull('fb.referred_by_borrower_id')), 'f', 'f.borrower_id', '=', 'b.id')
            ->whereNotNull('b.referred_by_borrower_id')
            ->whereNull('b.deleted_at');

        [$bucketSql, $bucketBindings] = $this->rewardBucket($program);

        $counts = (clone $base)
            ->selectRaw("{$bucketSql} as bucket, COUNT(*) as total", $bucketBindings)
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        if ($status) {
            $base->whereRaw("{$bucketSql} = ?", [...$bucketBindings, $status]);
        }

        if ($search !== '') {
            $base->where(function ($q) use ($search) {
                foreach (['b', 'r'] as $alias) {
                    $q->orWhere("{$alias}.first_name", 'like', "%{$search}%")
                        ->orWhere("{$alias}.last_name", 'like', "%{$search}%")
                        ->orWhere("{$alias}.phone", 'like', "%{$search}%")
                        ->orWhere("{$alias}.email", 'like', "%{$search}%");
                }
                $q->orWhere('b.referred_by_code', 'like', "%{$search}%");
            });
        }

        $referred = (clone $base)
            ->select([
                'b.id', 'b.phone', 'b.status', 'b.created_at', 'b.referred_at', 'b.referred_by_code',
                DB::raw("TRIM(CONCAT(COALESCE(b.first_name, ''), ' ', COALESCE(b.last_name, ''))) as name"),
                'r.id as referrer_id', 'r.phone as referrer_phone',
                DB::raw("TRIM(CONCAT(COALESCE(r.first_name, ''), ' ', COALESCE(r.last_name, ''))) as referrer_name"),
                'rs.status as signup_status', 'rs.amount as signup_amount', 'rs.paid_at as signup_paid_at', 'rs.last_error as signup_error',
                'rr.status as referral_status', 'rr.amount as referral_amount', 'rr.paid_at as referral_paid_at', 'rr.last_error as referral_error',
                'f.total as funded', 'f.before_window as funded_before_window', 'f.before_end as funded_before_end',
            ])
            ->selectRaw("{$bucketSql} as bucket", $bucketBindings)
            ->orderByDesc('b.id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn ($row) => $this->withOutcome($row, $program));

        return view('admin.referrals.referred', [
            'program' => $program,
            'referred' => $referred,
            'counts' => $counts,
            'status' => $status,
            'search' => $search,
        ]);
    }

    /**
     * Customers who signed up without a referral once the program started (so are
     * eligible for the signup bonus), with funding so far toward the threshold and their
     * signup bonus status. Referred customers are on referred() instead.
     * status: a bucket from rewardBucket().
     */
    public function signups(Request $request)
    {
        if ($legacy = $this->legacyStatusRedirect($request, 'admin.referrals.signups')) {
            return $legacy;
        }

        $status = $request->input('status');
        $search = trim((string) $request->input('search'));
        $program = RewardProgram::current();

        $base = DB::table('borrowers as b')
            ->leftJoin('reward_payouts as rs', fn ($j) => $j->on('rs.qualifying_borrower_id', '=', 'b.id')->where('rs.type', 'signup'))
            ->whereNull('b.referred_by_borrower_id')
            ->whereNull('b.deleted_at');

        // No launch date yet means nobody is eligible.
        if ($program && $program->starts_at) {
            $base->where('b.created_at', '>=', $program->starts_at)
                ->leftJoinSub($this->fundingTotals($program, fn ($q) => $q->whereNull('fb.referred_by_borrower_id')
                    ->where('fb.created_at', '>=', $program->starts_at)), 'f', 'f.borrower_id', '=', 'b.id');
        } else {
            $base->whereRaw('1 = 0')
                ->leftJoinSub($this->fundingTotals($program, fn ($q) => $q->whereRaw('1 = 0')), 'f', 'f.borrower_id', '=', 'b.id');
        }

        [$bucketSql, $bucketBindings] = $this->rewardBucket($program);

        $counts = (clone $base)
            ->selectRaw("{$bucketSql} as bucket, COUNT(*) as total", $bucketBindings)
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        if ($status) {
            $base->whereRaw("{$bucketSql} = ?", [...$bucketBindings, $status]);
        }

        if ($search !== '') {
            $base->where(function ($q) use ($search) {
                $q->orWhere('b.first_name', 'like', "%{$search}%")
                    ->orWhere('b.last_name', 'like', "%{$search}%")
                    ->orWhere('b.phone', 'like', "%{$search}%")
                    ->orWhere('b.email', 'like', "%{$search}%")
                    ->orWhere('rs.ledger_reference', 'like', "%{$search}%");
            });
        }

        $signups = $base
            ->select([
                'b.id', 'b.phone', 'b.status', 'b.created_at',
                DB::raw("TRIM(CONCAT(COALESCE(b.first_name, ''), ' ', COALESCE(b.last_name, ''))) as name"),
                'rs.status as signup_status', 'rs.amount as signup_amount', 'rs.paid_at as signup_paid_at',
                'rs.last_error as signup_error', 'rs.attempts as signup_attempts',
                'f.total as funded', 'f.before_window as funded_before_window', 'f.before_end as funded_before_end',
            ])
            ->selectRaw("{$bucketSql} as bucket", $bucketBindings)
            ->orderByDesc('b.id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn ($row) => $this->withOutcome($row, $program));

        return view('admin.referrals.signups', [
            'program' => $program,
            'signups' => $signups,
            'counts' => $counts,
            'status' => $status,
            'search' => $search,
        ]);
    }

    /**
     * Funding per borrower: successful allow-listed credits that are neither reversals
     * nor reversed (the same rule rexmobileapp qualifies on). Besides the total, the
     * funding that landed before the bonus window opened and before the period ended:
     * the running total crossed the threshold before a point exactly when the funding
     * before it already reaches the threshold. $population narrows borrowers (alias fb).
     */
    private function fundingTotals(?RewardProgram $program, \Closure $population)
    {
        $windowStart = $program ? $this->windowStart($program) : null;
        $endsAt = optional($program)->ends_at;

        return DB::table('savings_transactions as st')
            ->join('borrowers as fb', 'fb.id', '=', 'st.borrower_id')
            ->where($population)
            ->whereIn('st.category', self::FUNDING_CATEGORIES)
            ->where('st.status_id', 'successful')
            ->where('st.credit', '>', 0)
            ->whereNull('st.deleted_at')
            ->whereNull('st.reverses_transaction_id')
            ->whereNotExists(fn ($q) => $q->from('savings_transactions as rev')->whereColumn('rev.reverses_transaction_id', 'st.id'))
            ->groupBy('st.borrower_id')
            ->select('st.borrower_id')
            ->selectRaw('SUM(st.credit) as total')
            ->selectRaw('SUM(CASE WHEN st.created_at < ? THEN st.credit ELSE 0 END) as before_window', [$windowStart ?? '1970-01-01'])
            ->selectRaw('SUM(CASE WHEN st.created_at < ? THEN st.credit ELSE 0 END) as before_end', [$endsAt ?? '9999-12-31']);
    }

    /**
     * Where a customer's signup reward stands, as SQL over b, rs and f (fundingTotals):
     * the reward's status when there is one; otherwise pending (below the threshold,
     * or qualified and rexmobileapp will pay it) or not_eligible (rexmobileapp's
     * evaluate() will never pay it — see withOutcome() for why).
     *
     * @return array{0: string, 1: array}
     */
    private function rewardBucket(?RewardProgram $program): array
    {
        if (! $program || ! $program->starts_at) {
            return ["COALESCE(rs.status, 'not_eligible')", []];
        }

        $threshold = (float) $program->min_funding_amount;
        $accepting = $program->enabled && $program->status === RewardProgram::STATUS_OPEN;

        $sql = "CASE
            WHEN rs.id IS NOT NULL THEN rs.status
            WHEN b.created_at < ? THEN 'not_eligible'
            WHEN COALESCE(f.total, 0) + 0.0001 < ? THEN 'pending'
            WHEN COALESCE(f.before_window, 0) + 0.0001 >= ? THEN 'not_eligible'
            WHEN COALESCE(f.before_end, 0) + 0.0001 < ? THEN 'not_eligible'
            WHEN LOWER(b.status) <> 'active' THEN 'not_eligible'
            WHEN ".($accepting ? '0 = 1' : '1 = 1')." THEN 'not_eligible'
            ELSE 'pending'
        END";

        return [$sql, [$program->starts_at, $threshold, $threshold, $threshold]];
    }

    /**
     * For a row without a reward, the label and the one reason that applies, in the
     * order rexmobileapp's RewardService::evaluate() checks them.
     */
    private function withOutcome(object $row, ?RewardProgram $program): object
    {
        $row->funded = (float) ($row->funded ?? 0);
        if ($row->signup_status) {
            return $row;
        }

        $threshold = $program ? (float) $program->min_funding_amount : 0;
        $money = '₦'.number_format($threshold, 0);
        $date = fn ($at) => Carbon::parse($at)->format('d M Y H:i');

        [$label, $cls, $reason] = match (true) {
            ! $program || ! $program->starts_at => ['not eligible', 'warning', 'The program has no launch date'],
            Carbon::parse($row->created_at)->lt($program->starts_at) => ['not eligible', 'warning', 'Joined before the program started'],
            $row->funded + 0.0001 < $threshold => ['pending', 'info',
                '₦'.number_format($threshold - $row->funded, 2).' more to qualify'],
            (float) $row->funded_before_window + 0.0001 >= $threshold => ['not eligible', 'warning',
                "Reached {$money} before the bonus window opened on {$date($this->windowStart($program))}"
                .($program->opened_at && $program->opened_at->gt($program->starts_at) ? ' (program reopened)' : '')],
            (float) $row->funded_before_end + 0.0001 < $threshold => ['not eligible', 'warning',
                "Reached {$money} after the bonus period ended on {$date($program->ends_at)}"],
            strtolower((string) $row->status) !== 'active' => ['not eligible', 'warning',
                'Account is '.str_replace('_', ' ', (string) $row->status ?: 'not active')],
            ! $program->enabled => ['not eligible', 'warning', 'Program is switched off'],
            $program->status !== RewardProgram::STATUS_OPEN => ['not eligible', 'warning',
                'Program closed'.($program->closed_at ? " on {$date($program->closed_at)}" : '').' — not enough budget left to pay it'],
            default => ['pending', 'info', 'Qualified — awaiting processing'],
        };

        $row->outcome = compact('label', 'cls', 'reason');

        return $row;
    }

    /** Old tab links: not_qualified is now part of pending, not_rewarded is not_eligible. */
    private function legacyStatusRedirect(Request $request, string $route)
    {
        $renamed = ['not_qualified' => 'pending', 'not_rewarded' => 'not_eligible'];
        $status = $request->input('status');

        if (! isset($renamed[$status])) {
            return null;
        }

        return redirect()->route($route, ['status' => $renamed[$status]] + $request->except('status'));
    }

    /** Mirrors rexmobileapp's RewardService::windowStart(): funding before this never qualifies. */
    private function windowStart(RewardProgram $program): Carbon
    {
        $start = Carbon::parse($program->starts_at);

        return $program->opened_at && $program->opened_at->gt($start) ? Carbon::parse($program->opened_at) : $start;
    }

    /**
     * Expense GL codes across all companies for the searchable picker, labelled with
     * the most common account name and how many companies have the code.
     */
    /** GL codes of one account group (7 Expense, 9 Liability) across all companies. */
    private function glOptions(int $group): array
    {
        return ChartOfAccount::withoutGlobalScopes()
            ->where('group', $group)
            ->whereNotNull('code')
            ->where('code', '!=', '')
            ->selectRaw('code, MIN(name) as name, COUNT(DISTINCT company_id) as companies')
            ->groupBy('code')
            ->orderBy('code')
            ->get()
            ->map(fn ($row) => [
                'code' => $row->code,
                'name' => $row->name,
                'companies' => (int) $row->companies,
            ])
            ->all();
    }
}

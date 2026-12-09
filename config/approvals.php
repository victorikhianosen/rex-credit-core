<?php

/*
|--------------------------------------------------------------------------
| Maker–Checker (dual control)
|--------------------------------------------------------------------------
|
| Framework for capturing privileged actions and holding them for a second
| person's approval before execution. See docs/maker-checker-plan.md.
|
| Phase 0: the framework ships here with NO actions enrolled. Turning the
| master switch on has no visible effect until an action_key is registered
| (config 'executors' below) AND its approval_policies row is enabled.
|
*/

return [

    // Master switch. When false, ApprovalGate::guard() always returns "proceed"
    // and the dual.control middleware is a straight pass-through.
    'enabled' => (bool) env('MAKER_CHECKER_ENABLED', false),

    // Default TTL (hours) before an un-actioned pending_action auto-expires,
    // by risk tier. A policy row's own ttl_hours overrides this.
    'ttl_hours' => [
        'tier0' => 24,
        'tier1' => 72,
        'tier2' => 72,
        'tier3' => 72,
    ],

    'execution' => [
        // Seconds a pending_action may sit in the transient "executing" state
        // before another worker/checker is allowed to retry it.
        'lock_seconds' => 120,
    ],

    // Registered executors: action_key => ApprovalExecutor implementation.
    // Empty in Phase 0 — populated as actions are enrolled (Phase 1+).
    'executors' => [
        // 'gl.manual_journal.post' => \App\Services\Approvals\Executors\PostManualJournal::class,
        'transaction.reverse' => \App\Services\Approvals\Executors\ReverseTransaction::class,
    ],

    // Seed source for approval_policies (global default rows, company_id = null).
    // ApprovalPolicyCatalog upserts anything missing here; it never overwrites a
    // row an operator has since tuned. Keys not present as a registered executor
    // are ignored. All ship disabled — enrolling an action is a deliberate act.
    'defaults' => [
        // 'gl.manual_journal.post' => [
        //     'tier' => 'tier1',
        //     'enabled' => false,
        //     'min_amount' => 0,
        //     'approvals_required' => 1,
        //     'approver_permission' => 'gl_manual_journal_approve',
        //     'ttl_hours' => 72,
        // ],
        // Staff reversal of a pending/manual-review transfer or bill (Transaction
        // Monitor) or a completed internal transfer (Fraud Review). Enabled from
        // the start; the row is also seeded by migration 2026_10_06_000001 so it
        // exists before anyone opens the approval queue.
        'transaction.reverse' => [
            'tier' => 'tier1',
            'enabled' => true,
            'min_amount' => 0,
            'approvals_required' => 1,
            'approver_permission' => 'transaction_reversal_approve',
            'ttl_hours' => 24,
        ],
    ],
];

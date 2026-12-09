# Maker–Checker (Dual Control) — Design Plan for RexCore

**Status:** proposal / not implemented
**Scope:** RexCore web-admin only (RexCore no longer serves an API — see `chore/remove-rexcore-mobile-api`). Mobile/partner controls live in `rexmobileapp` and are out of scope here.
**Author's note:** this is a plan. No code is included. Section 9 lists the decisions the team must make before implementation.

---

## 1. Why

RexCore is a multi-tenant core-banking admin. Today, every privileged action is gated by a **single** RBAC permission (`permission:xxx` middleware). One staff account with the right permission — or one compromised session, or one insider — can move money, rewrite the ledger, raise a customer's limits, or wipe data with no second pair of eyes.

The pre-VAPT review flagged this directly (insider abuse / privilege escalation / workflow manipulation). Regulators (CBN and most banking supervisors) also require dual control (a.k.a. "four-eyes", "maker–checker") on financial and configuration-changing operations.

**Maker–checker** = a privileged action is split into two steps performed by two different people:
- **Maker** submits the *intent* (captured, not executed).
- **Checker** reviews the exact intent and **approves** or **rejects**.
- Only on approval does the system **execute** the action.

---

## 2. Current state

### 2.1 What already exists (ad-hoc, inconsistent)

| Mechanism | Where | Gaps |
|---|---|---|
| Loan approval chain | `Approval` model (per `LoanApplication`), `LoanController@approve_loans_branch` | Loan-application-specific; not reusable |
| Batch GL posting approve/reject | `AccountController@approve` / `@reject`, routes `/posting/{batchRef}/approve|reject` | Only *batch* postings; single manual journals bypass it |
| Repayment approval | `RepaymentController@approve` / `approveBulk` / `deleteBulk`, `/repayments/approve_repayments_branch*` | Delete-bulk has no counter-approval |
| Savings txn approval | `SavingsController@approve_savings_transactions_branch` | Partial; bulk-delete of savings txns is unguarded |
| Business onboarding | `BusinessController@approve_business` / `@reject_business` | — |
| FD / target-savings exit review | `OperationsReviewController@approve` / `@reject`, `FixedDepositExitRequest` (`status`, `reviewed_by`, `reviewed_at`) | **No separation-of-duty check** — `reviewed_by = auth()->id()` with no assertion it differs from the requester |
| Debit-card request review | `DebitCardController@approve` / `@reject`, `DebitCardRequest` | — |
| Fraud review / reversal | `FraudReviewController@reverseTransaction`, `FraudReview` model | The reversal itself is a single-actor action |
| Watchlist / duplicate-phone / commission-payout reviews | `WatchlistTransactionReview`, `BorrowerDuplicatePhoneReview`, `CommissionPayoutRequest` | Feature-siloed |
| Audit substrate | `AuditTrail` middleware — logs every POST/PUT/PATCH/DELETE with route, action, params, user | Good foundation; not linked to approvals |

### 2.2 The core problems

1. **No separation of duty is enforced anywhere.** Every "approve" endpoint found can be called by the same person who created the item, as long as they hold the permission.
2. **No generic framework.** Each feature reinvents a `status` column + an `approve()` method. New privileged features ship with no approval at all.
3. **High-risk operations have zero dual control** (full list in §3).
4. **No amount thresholds.** A ₦500 journal and a ₦50,000,000 journal take the same single click.
5. **No approval queue / notifications.** Pending items are invisible unless you know the feature-specific screen.

---

## 3. Operations that MUST be brought under maker–checker

Grouped by risk. Route references are `routes/web.php` on the current branch.

### Tier 0 — Catastrophic (always dual control, senior approver, no threshold)

| Operation | Entry point |
|---|---|
| Factory reset | `SystemController@factoryReset`, `POST /factory-reset` |
| Business-day rollback (run) | `SystemController@runRollbackToBusinessDay`, `POST /admin/rollback-business` |
| Delete / bulk-delete rollback backups | `SystemController@deleteRollbackBackup` / `@bulkDeleteRollbackBackups` |
| Close / open business day | `SystemController@closeBusinessDay` / `@openBusinessDay` |
| Recompute savings balances (all) | `HomeController@recomputeSavingsBalances`, `POST /admin/recompute_savings_balances` |
| Recompute trial balance | `AccountController@recomputeBalance` |
| Staff role → permission assignment | route at `web.php:1271` (`staff_roles_assign_permissions`) |
| Create / edit / delete staff, staff password reset | `staff_create` / `staff_edit` / `staff_delete` / `staff_reset_password` |

### Tier 1 — Direct money movement / ledger integrity (dual control, threshold-aware)

| Operation | Entry point |
|---|---|
| Manual journal post | `AccountController@addJournal`, `POST /accounting/post-journal` |
| Delete journal entry | `AccountController@deleteJournal`, `/accounting/delete_journal_entry/{id}` |
| GL-to-GL posting | `AccountController@gl_to_gl_posting`, `/posting/gl_posting` |
| Batch customer posting (incl. backdated) | `AccountController@batch_customer_posting` |
| Batch upload posting | `AccountController@batch_upload_posting` — *keep* existing approve/reject, add SoD + threshold |
| Inter-bank transfer initiate | `AccountController@inter_bank_transfers_post`, `permission:inter_bank_transfers_initiate` |
| Transaction reversal | `FraudReviewController@reverseTransaction`, `POST .../reverse` |
| Bulk delete savings transactions | `SavingsController@bulk_delete_savings_txn_post` |
| Delete single repayment / bulk delete repayments | `RepaymentController@deleteRepayment` / `@deleteBulk` |
| Manual repayment entry (add / bulk / CSV) | `RepaymentController@add_repayment_post`, `add_bulk_repayments*`, `add_loan_repayments_csv` |
| FD / placement / target-savings / T-bill early liquidation | `FixedDepositController@liquidateFixedDeposit`, `PlacementController@liquidate`, `TargetSavingsController@liquidate`, `TreasuryBillController@liquidate` / `@redeem` |
| Commission payout | `CommissionPayoutRequest` flow — add SoD |

### Tier 2 — Customer-state / limits / fraud levers (dual control, no threshold)

| Operation | Entry point |
|---|---|
| **KYC tier override** | `BorrowerController` (~L1136–1206), `kyc_tier` 1–7 set directly — raises transaction/withdrawal limits |
| PND (post-no-debit) set / clear | `BorrowerController@update_pnd_status`, `POST /borrowers/kyc-review/update-pnd-status` |
| Borrower approve / reject | `permission:borrowers_approve|borrowers_reject` |
| Loan write-off | `permission:loans_write_off_loans` |
| Loan delete | `LoanController@destroy`, `/loans/delete_loan/{id}` (note: currently a GET) |
| Loan disbursement | `LoanController` (disbursement path ~L120–360) — confirm current approval depth |
| Loan schedule edit / bulk schedule merge | `permission:loans_manage_schedules`, `BulkScheduleMergeController` |
| Savings account close / delete | `SavingsController@deleteSavingsAccount`, `/savings/delete_savings` |
| Delete borrower / delete application / delete guarantor | `SavingsController@deleteBorrower`, `BorrowerController@deleteApplication`, `GuarantorController@deleteGuarantor` |

### Tier 3 — Configuration that changes financial behaviour (dual control, no threshold)

| Operation | Entry point |
|---|---|
| System configuration create / edit / delete | `SystemConfigurationController` (`system_configuration_manage`) |
| Pricing plans manage / delete | `PricingPlanController` |
| Loan product create / configure | `permission:loan_products_configure` / `loan_products_create` |
| Savings product create / edit / delete; product fee add / delete | `SavingsController@deleteSavingsProduct`, `@delete_product_fee`, `savings_products_*` |
| GL mappings create; chart-of-accounts create / edit / delete / reconcile | `gl_mappings_create`, `chart_of_accounts_*` |
| Account-number sequence manage | `AccountNumberSequenceController` |
| Company info / branch edit | `account_settings_edit_company_info` / `account_settings_edit_branches` |
| Referral config; debit-card config | `referrals_manage`, `debit_cards_manage` |

### Explicitly OUT of scope (keep single-actor — dual control here is pure friction)

Read/report/export endpoints; file uploads; calendar events; comments; searches; individual loan-application data entry (already has the `Approval` chain at decision time); notification/FAQ/content edits; anything already covered by the loan `Approval` workflow at the point of decision.

---

## 4. How it works — mechanism

### 4.1 Model: capture-then-execute (deferred execution)

Preferred pattern for RexCore:

1. **Maker** performs the action in the UI as normal.
2. A guard intercepts *before* the write. Instead of executing, it **serialises the intended operation** into a `pending_action` row: the target operation, a structured payload, the maker, a human-readable summary, an amount (if any), and a content hash.
3. Maker sees "Submitted for approval". Nothing has changed in the ledger / customer record.
4. **Checker** opens the approval queue, sees the *rendered* intent (not raw JSON), and Approves or Rejects with a mandatory comment.
5. On **Approve**: the system **replays the captured operation** through the same service path the maker would have hit, inside a DB transaction, and records the result on the `pending_action` row (`executed` / `failed` + output/error).
6. On **Reject**: row closed, maker notified, nothing executed.

Why capture-then-execute rather than "let the maker write a draft row and the checker flip a flag":
- The checker approves the **exact** bytes that will run (hash-verified). No "edit after approval".
- Works uniformly for operations that don't have a natural draft state (factory reset, recompute, config changes).
- The maker never touches production state, so a rejected action leaves zero residue.

For operations that *do* have a natural pending state and already work that way (batch posting, FD exit, debit-card request), keep the existing row but route the approve step through the **same central approval service** so SoD, thresholds, audit, and notifications are enforced consistently.

### 4.2 Interception point

Two complementary layers:

- **Route middleware `dual.control:<action_key>[,<amount_field>]`** on the sensitive routes in §3. It captures `request()->all()` + route params + the acting user, writes the `pending_action`, and short-circuits with a "submitted for approval" response. This is the low-effort blanket layer.
- **Service-layer guard** (a small `RequiresApproval` trait / `ApprovalGate` service) for operations invoked outside a single HTTP route (jobs, console commands, multi-step wizards) or where the payload needs shaping before capture. The controller/service calls `ApprovalGate::guard($actionKey, $payload, $summary, $amount)` which either returns "pending" (throw a catchable `PendingApprovalException` the controller turns into a flash message) or, when called by the executor during replay, returns "proceed".

A single **registry** maps `action_key => [executor, summary renderer, amount extractor, approver policy]`. Adding a new guarded action = one registry entry + the middleware/trait call.

### 4.3 State machine (`pending_action.status`)

```
draft ─▶ pending ─┬─▶ approved ─▶ executing ─┬─▶ executed
                  │                            └─▶ failed ─▶ (retry | cancelled)
                  ├─▶ rejected
                  └─▶ expired            (TTL elapsed, e.g. 72h, configurable per tier)
```

- `draft` is optional (used only if we let makers assemble multi-part actions before submitting).
- `executing` is a short-lived lock to make replay idempotent under double-click / concurrent checkers.
- `failed` keeps the approval valid; an authorised operator may retry or cancel. It never silently re-queues.

### 4.4 Separation-of-duty rules (enforced centrally, non-negotiable)

1. `checker_id != maker_id`. Always.
2. Checker must hold the action's **checker permission** (a new `*_approve` permission per action family, distinct from the maker permission).
3. Checker must be in the **same company** (tenant) as the record; branch scoping per policy.
4. A maker cannot approve *any* step of their own submitted action, including in an N-of-M chain.
5. Optional per-action: checker role rank ≥ maker role rank (block a junior approving a senior's Tier-0 action).
6. Break-glass: none by default. If a single-operator emergency path is ever needed it is itself a Tier-0 dual-control action to enable, time-boxed, and loudly audited.

### 4.5 Thresholds & N-of-M

Per `action_key`, config-driven:
- `min_amount_for_approval` — below this, single-actor is allowed (e.g. journals under ₦X). `0` = always require approval.
- `approvals_required` — 1 (default) or 2 for the largest bands (e.g. journals ≥ ₦Y need two distinct checkers).
- `approver_roles` — which roles may check.
- `ttl_hours` — auto-expire.

Thresholds are evaluated on the **captured** amount, re-checked at execution time (amount can't have drifted because the payload is hash-locked).

### 4.6 Idempotency, integrity, audit

- **Payload hash** (`sha256` of canonicalised payload) stored at capture; verified before execution. Any mismatch = hard fail.
- **Idempotency key** per `pending_action` so replay is exactly-once even if the checker double-submits or two checkers race.
- Every transition (`created`, `approved`, `rejected`, `executed`, `failed`, `expired`) writes an **immutable audit event** linked to the `pending_action` and to the existing `AuditTrail` log. Include before/after where feasible.
- Execution runs inside `DB::transaction`; on any exception the row goes `failed` with the captured error and **nothing is committed**.
- Approvals and rejections are append-only; no hard deletes of `pending_action` rows (soft-close only).

### 4.7 UI / workflow surface

- **Approval queue** screen: filter by action family, tier, amount, age, maker, branch. Each row renders the *human summary* + a "view details" diff.
- **Checker view**: rendered intent, maker, submitted-at, amount, the diff (current value → proposed value) for config/state changes, and a mandatory decision comment.
- **Maker view**: "My submissions" with live status; notification on approve/reject/expire.
- **Notifications**: on submit → notify eligible checkers (respecting SoD, so the maker is excluded); on decision → notify the maker. Reuse existing notification infra.
- **Dashboards / SLAs**: count and age of pending items; optional escalation when an item passes an age threshold.

### 4.8 Interaction with existing feature approvals

Migrate the existing ad-hoc flows to call the central `ApprovalGate` for the *decision* step (so SoD + audit + notifications become uniform), but leave their domain-specific request tables (`FixedDepositExitRequest`, `DebitCardRequest`, …) in place, linked to the `pending_action` by polymorphic reference. This avoids a risky big-bang rewrite.

---

## 5. Data model (conceptual — no migrations here)

### `pending_actions`
| Field | Purpose |
|---|---|
| `id`, `company_id`, `branch_id` | tenant/branch scope |
| `action_key` | registry key, e.g. `gl.manual_journal.post` |
| `title` / `summary` | human-readable, rendered at capture |
| `payload` (json) | canonicalised captured intent (route params + validated input) |
| `payload_hash` | integrity lock |
| `amount`, `currency` | nullable; drives thresholds |
| `status` | state machine (§4.3) |
| `maker_id`, `made_at` | who submitted |
| `approvals_required` | 1 or 2 |
| `ttl_expires_at` | auto-expire |
| `idempotency_key` | exactly-once execution |
| `executed_at`, `execution_result` (json), `execution_error` | replay outcome |
| `subject_type` / `subject_id` | polymorphic link to the affected record (loan, savings, borrower, config row…) |
| `origin` | `web` / `job` / `console` |
| timestamps, soft-close marker |

### `pending_action_approvals`
| Field | Purpose |
|---|---|
| `id`, `pending_action_id` | |
| `checker_id`, `decided_at` | |
| `decision` | `approved` / `rejected` |
| `comment` | mandatory |
| `checker_role_snapshot` | role at decision time |
| unique (`pending_action_id`, `checker_id`) | one vote per checker |

### `pending_action_events` (or reuse the audit log with a FK)
Append-only transition log: `pending_action_id`, `event`, `actor_id`, `context` (json), `created_at`.

### Config
- `approval_policies` table **or** a config file: per `action_key` → `{min_amount, approvals_required, approver_roles, ttl_hours, enabled}`. A table lets ops tune it per tenant without a deploy; a config file is simpler and versioned. (Decision — §9.)

### Permissions
- New `*_approve` permission per action family (e.g. `gl_manual_journal_approve`, `kyc_tier_override_approve`, `staff_roles_assign_permissions_approve`, …), seeded and assignable via the existing RBAC screens.

---

## 6. Rollout plan (phased, low-risk)

**Phase 0 — Foundations (no behaviour change)**
- Build `pending_actions` + `pending_action_approvals` + events, the `ApprovalGate` service, the action registry, the SoD engine, the approval-queue UI, notifications.
- Add the `dual.control` middleware but register **zero** actions. Ship dark.

**Phase 1 — Tier 0 (catastrophic)**
- Enrol factory reset, business-day rollback/close/open, backup deletion, global recomputes, staff & role-permission management.
- Small blast radius, rarely used, highest damage. Validates the framework end-to-end.

**Phase 2 — Tier 2 fraud levers (no threshold)**
- KYC tier override, PND set/clear, loan write-off, loan/savings/borrower deletes, disbursement (confirm current depth first).

**Phase 3 — Tier 1 money/ledger (with thresholds)**
- Manual journals, GL-to-GL, batch postings (fold in existing approve/reject), inter-bank transfer initiate, reversals, manual/bulk repayments, liquidations, commission payouts.
- Introduce amount thresholds and N-of-M for the top bands.

**Phase 4 — Tier 3 config**
- System configuration, pricing plans, product & fee config, GL mappings, chart of accounts, account-number sequences, company/branch edits.

**Phase 5 — Consolidation**
- Migrate the legacy feature-specific approvals (`FixedDepositExitRequest`, `DebitCardRequest`, batch posting, business onboarding) to route their decision step through `ApprovalGate`. Enforce `checker_id != maker_id` on `OperationsReviewController` (currently missing).
- Retire duplicated `status` columns where safe.

Each phase: enable behind a per-action `enabled` flag, pilot on one tenant/branch, then general.

---

## 7. Edge cases & risks

| Risk | Mitigation |
|---|---|
| Captured payload references data that changed before approval (e.g. account balance) | Re-validate business preconditions at execution; fail loudly to `failed`, never partial-commit |
| Checker approves, execution fails halfway | Whole execution in one DB transaction; `failed` state; explicit retry/cancel, no auto-retry |
| Two checkers approve simultaneously | `executing` lock + idempotency key |
| Multi-step wizards (loan setup, batch upload) | Capture at the final commit step only, not per wizard page |
| Jobs / console commands doing privileged writes | Service-layer `ApprovalGate` guard, not just route middleware |
| Approval fatigue → rubber-stamping | Thresholds so low-value stays single-actor; good diff rendering; SLA dashboards; periodic review of approval-to-reject ratios |
| Emergency change blocked | No silent bypass. A time-boxed "expedited" policy (fewer approvers, senior only) is itself dual-control to switch on |
| Someone edits the executor code so replay ≠ what the checker saw | Executor must be the *same* service path the maker uses; summary renderer shows the effective operation; code review + tests assert capture/replay parity |
| Tenants that don't want it | `enabled` per action per tenant; default-on for Tier 0/2, configurable for Tier 1/3 |
| Payload contains secrets/PII | Store canonicalised business fields only; never raw headers; encrypt payload column at rest if it can hold PII |

---

## 8. Effort / shape (rough)

- Phase 0: the bulk — new tables, `ApprovalGate`, registry, SoD engine, queue UI, notifications, capture/replay harness + parity tests.
- Phases 1–4: mostly registry entries + middleware annotations + a summary renderer and (for replay) confirming each executor is cleanly callable. Larger where a controller currently does validation + write inline and needs the write path extracted into a callable service.
- Phase 5: careful migration, one legacy flow at a time.

---

## 9. Decisions the team must make

1. **Capture-then-execute vs. draft-row-then-flip** as the default. (Recommendation: capture-then-execute; §4.1.)
2. **Policy config in a DB table (per-tenant tunable, no deploy) vs. a versioned config file.** (Recommendation: table, seeded from a file of defaults.)
3. **Amount thresholds and N-of-M bands** for Tier 1 — actual naira figures per action.
4. **Approver role model** — dedicated "Checker" roles, or any holder of the `*_approve` permission, or role-rank rule (§4.4.5).
5. **TTL** per tier (suggested: Tier 0 = 24h, Tier 1–3 = 72h).
6. **Default-on scope** — Tier 0 and Tier 2 forced on for all tenants? Tier 1/3 opt-in per tenant?
7. **Disbursement** — does the existing loan `Approval` chain already satisfy dual control at disbursement, or is a separate checker needed at the money-out step?
8. **Expedited/break-glass** path — needed at all? If yes, its own controls.
9. Whether to **block the legacy single-actor `OperationsReviewController@approve`** immediately with a `checker_id != maker_id` assertion (cheap, high value) ahead of the full framework.

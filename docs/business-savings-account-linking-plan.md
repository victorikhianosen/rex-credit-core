# Linking an Existing Savings Account as a Business's Provisioning Account — Plan

**Status:** proposal / not implemented
**Trigger:** `/businesses/{id}/savings` shows the business's savings account (`0000454027`, MERCY SOLUTIONS, RexBiz, active) but "Create Savings Sub-Account" fails with *"Business does not have its own savings account provisioned yet."* — because the account is linked to the borrower but not marked as **the business's account**.
**Author's note:** plan only, no code. §7 has the open decisions.

---

## 1. What "provisioned" actually means

The sub-account feature identifies a business's master/parent savings account by **two fields on the `savings` row**:

```
savings.business_id  = <BusinessApplication.id>
savings.account_type = 'business'
```

Every parent lookup uses exactly this predicate:

| Call site | Purpose |
|---|---|
| `BusinessController@subAccountsStore` (BusinessController.php:933) | "Create Savings Sub-Account" — the failing action |
| `TerminalController@subAccountStore` (:274) | Mint + assign a sub-account to a terminal |
| `TerminalController` :241, :368 | Terminal savings resolution / listing |
| `RegistrationController` :1417, :1470 | Mobile business-account resolution |
| bulk terminal-sub-account migration CSV | "the business's own savings account, matched by `account_no`, must already exist" |

The **happy path** sets both fields:
- `BusinessController@savingsStore` (the "Create Savings Account" form) — `['business_id' => $business->id, 'account_type' => 'business', ...]`
- `RegistrationController::createBusinessAccount` — same.

But `savingsIndex()` **lists** accounts by `borrower_id` only:

```php
$savings = Savings::where('borrower_id', $business->borrower_id)->get();
```

So the page shows `0000454027` even though it was never linked. That account was created by an **import / migration** (`/savings/add_bulk_savings_csv` or an older opening-balance migration) that set `borrower_id` but **not** `business_id` + `account_type='business'`.

### Blast radius

Not just this one business. Every business whose savings account came in via bulk import / migration is in the same state:
- can't create sub-accounts,
- can't have terminals assigned a mirroring sub-account,
- the bulk terminal-sub-account migration CSV errors every row for them.

---

## 2. Goal

1. A **safe, auditable admin action** to bind an existing `savings` row as a given business's provisioning account.
2. A **backfill** for the already-migrated fleet, with a dry run and manual-resolution path for ambiguous cases.
3. **Display fixes** so the savings page tells the truth about which account is (or isn't) the business account.
4. No behaviour change to the mirroring path itself — once a valid parent exists, `SavingsSubAccountAdminService` already does the right thing (copies `company_id`/`business_id`/`borrower_id` from the parent; inbound credits on the sub-account NUBAN mirror onto `parent_savings_id`).

---

## 3. Design

### 3.1 The link contract

**"Business account" = the single `savings` row where `business_id = BusinessApplication.id` AND `account_type = 'business'`.**

Rules to enforce (nothing enforces them today — the lookups just `->first()`):
- **At most one** business account per `BusinessApplication`. Linking a second must first unlink the first (explicit, confirmed).
- The candidate row's `borrower_id` **must equal** the business's `borrower_id`.
- The candidate must not already carry a different `business_id` (i.e. be another business's account).
- The candidate should be `status = 'active'` (warn, don't hard-block, for `dormant`/`inactive` migrated rows).
- Tenant: candidate `company_id` must match the business's `company_id`.
- If the candidate currently has `account_type` other than `'business'`/`NULL`/`''`/`'individual'` (e.g. `'placement'`), block — that's a deliberate other classification.

### 3.2 Admin UI — "Set as business account"

On `resources/views/businesses/savings.blade.php`, in the **Savings Accounts** table:

- Show a **"Business account" badge** on the row that is currently linked (`business_id` + `account_type='business'`), if any.
- On every other eligible row, a **"Set as business account"** button → `POST /businesses/{id}/savings/link` with `savings_id`.
- The handler (`BusinessController@linkBusinessSavings`, new):
  1. resolve `$business` and `$savings` (scoped to company);
  2. run the §3.1 rules; on failure `back()->withErrors(...)` with the specific reason;
  3. if another account is already linked → require an `&confirm_replace=1` (a small confirm modal) and, on confirm, demote the old one (`account_type` back to `'individual'`, `business_id` = null) **only if it has no sub-accounts** — otherwise block with "detach its sub-accounts first";
  4. set `savings.business_id = $business->id`, `savings.account_type = 'business'`;
  5. **audit log** (`business_savings_linked`, subject = the savings row, meta = `{business_id, previous_account_type, previous_business_id}`);
  6. `back()->with('success', "Account {$savings->account_number} is now this business's account. You can create sub-accounts.")`.
- Route lives beside the existing `businesses/{id}/savings*` routes, gated by the same permission (`account_settings_edit_company_info` or whichever `businesses.savings.store` uses).
- Mirror the same control on the **Reassign Savings** page header, since that's where terminal assignment happens.

### 3.3 The "Create Savings Account" panel copy

Right now the red banner "Business does not have its own savings account provisioned yet" appears whenever the `business_id`+`account_type` match is empty — even when a perfectly good account is sitting in the list below. After 3.2 it should read:

> This business has no linked business account yet. **Link one of the accounts below**, or create a new one.

and only show the create form as the fallback.

### 3.4 Backfill — `businesses:link-savings`

An artisan command + a guarded data migration wrapper:

```
php artisan businesses:link-savings --dry-run          # report only
php artisan businesses:link-savings --apply            # do it
php artisan businesses:link-savings --company=9 --apply
```

For each `BusinessApplication` that has **no** currently-linked business account:
- gather candidate `savings` rows where `borrower_id = business.borrower_id` and `company_id = business.company_id` and (`business_id` IS NULL OR `business_id = business.id`);
- **exactly one candidate** → link it (set `business_id`, `account_type='business'`), audit `origin='console'`;
- **one candidate that is a business product** (RexBiz / product flagged business) among several → link that one;
- **zero, or >1 ambiguous** → log to a `link_savings_unresolved` report (business id, borrower, candidate account numbers) for an operator to resolve via the 3.2 UI. Never guess.
- Idempotent: re-running skips anything already linked.

Ship it behind a migration that just invokes the command in `--apply` mode with `hasTable` / `hasColumn('savings','business_id')` guards, so a fresh deploy self-heals — but keep the standalone command for re-runs and per-tenant control.

### 3.5 Nothing else changes downstream

- `SavingsSubAccountAdminService::createUnassignedSubAccount($parent, …)` already derives `company_id` / `business_id` / `parent_savings_id` / `borrower_id` from `$parent` and sets `terminal_id = null`. Works the moment `$parent` resolves.
- `assignToTerminal()` already guards `account.business_id === terminal.business_id`. Works once both sides carry the same `business_id`.
- Mirroring (inbound credit on the sub-account NUBAN → `parent_savings_id`) is in the ledger gateway — unaffected.
- The bulk terminal-sub-account migration CSV: optionally tighten its resolver so that when it matches a parent by `account_no` that isn't yet linked, it **links it** (same rules as 3.1) instead of erroring — or at minimum emit a clearer error pointing at the new UI action.

---

## 4. Data model

No new columns — `savings.business_id` and `savings.account_type` already exist (legacy columns; `Savings` model has `belongsTo(BusinessApplication::class, 'business_id')`).

Consider adding (decision §7):
- a **partial unique index** `savings (business_id)` where `account_type='business'` — MySQL can't do partial uniques, so instead a unique on `(business_id, account_type)` won't work either (multiple `individual` rows per business are fine)… so enforce "one business account per business" **in application code** (the §3.1 rule) plus a nightly integrity check that flags any business with >1.

---

## 5. Edge cases & risks

| Case | Handling |
|---|---|
| Borrower has both an individual and a business savings row | UI: operator explicitly picks. Backfill: only auto-links when exactly one candidate, or one clearly-business product; else unresolved. |
| Flipping `account_type` from `individual`/`NULL` → `business` | `account_type` is also read by the KYC-tier-override mirror (`BorrowerController.php:1162,1187`) and `!== 'placement'` checks. Confirm the tier-mirror still behaves for a now-`business` account (it special-cases business already). Record `previous_account_type` in the audit so it's reversible. |
| Account already linked to a **different** business | Block outright ("belongs to business X"). Only an unlink on the other business (with no sub-accounts) frees it. |
| Demoting the current business account when sub-accounts exist | Block: "detach its N sub-accounts / terminals first". |
| Dormant/inactive migrated account | Allow linking with a warning; sub-account creation may still need the parent active — surface that at sub-account time, not link time. |
| Two admins link different accounts concurrently | Wrap the link handler in a row lock on the business + a re-check that no business account exists (or `confirm_replace`). |
| Wrong `borrower_id` on the migrated savings row | Rule blocks the link; flag as a data-quality issue for separate correction. |
| Multi-tenant | Every query scoped by `company_id`; the action is itself audited with actor + tenant. |
| Re-running backfill after partial manual fixes | Idempotent — skips linked businesses. |

---

## 6. Rollout

1. **UI action (3.2 + 3.3)** — unblocks MERCY SOLUTIONS and every other affected business immediately, operator-controlled, audited. Smallest, safest first step.
2. **Backfill command (3.4) in `--dry-run`** — produces the unresolved report; operations works the ambiguous list through the UI.
3. **Backfill `--apply`** (+ self-healing migration) once the dry run looks clean per tenant.
4. **Integrity check** — nightly job flags businesses with 0 or >1 linked business accounts.
5. **Bulk-CSV resolver tightening (3.5)** — optional, last.

---

## 7. Open decisions

1. **Auto-link heuristic for the backfill** — exactly-one-candidate only, or also "one RexBiz/business-product candidate among several"? (Recommendation: both, everything else → unresolved.)
2. **Permission** for the link action — reuse `account_settings_edit_company_info` / whatever gates `businesses.savings.store`, or a dedicated `businesses_link_savings`?
3. **Self-healing migration** that runs the backfill on deploy — yes (guarded, `--apply`, per the account_number_sequences precedent) or keep it command-only?
4. **`account_type` overwrite** — is `'individual'` the correct value to restore on unlink, or should we snapshot and restore the exact previous value?
5. **Enforce single business account** — app-rule + nightly check only, or also a `businesses.default_savings_id` pointer column on `business_applications` as the source of truth (bigger change, removes the `->first()` ambiguity everywhere)?
6. Should linking a **dormant** account auto-reactivate it, or leave that to the operator?

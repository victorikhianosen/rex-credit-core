# Plan — rexcore terminal transactions on the single-ledger model

**Status:** plan only, no implementation.
**Depends on:** rexmobileapp single-ledger refactor (merged to `staging`) + its
`2026_09_10_000002_add_terminal_columns_to_savings_transactions` migration +
`php artisan pos:backfill-savings-transaction-serial-no`.

## 0. What changed upstream (rexmobileapp)

- `savings_sub_accounts` is now a **NUBAN registry only**
  (`account_number ↔ terminal_id ↔ parent_savings_id ↔ status`).
- `savings_sub_accounts_transactions` is **no longer written** (table left in
  place for now; dropped in a later migration).
- Every POS credit is **one `savings_transactions` row** on the parent business
  account, tagged with `terminal_id`, `serial_no`, `sub_account_number` (any one
  filters a terminal).
- Totals are derived: `total_received = SUM(credit)`,
  `net_received = SUM(credit) − SUM(debit)` (fees/reversals),
  `today_total_received = SUM(credit) today`.
- `savings_sub_accounts.total_received` column stays but is always `0`.

## 1. What breaks in rexcore

| Surface | Current source | Break |
|---|---|---|
| `TerminalController::transactions` → `terminals/transactions.blade.php` | `SavingsSubAccountTransaction` mirror, joined via `SavingsSubAccount.terminal_id` → `sub_account_id` | Only historical rows; nothing new; fully dead once the table is dropped |
| `terminals/transactions.blade.php` per-row **Running total** column | `total_received_after` | Column gone on new rows |
| `businesses/savings.blade.php:209` — sub-account "received" | `$account->total_received` | Always `0` |
| `terminals/sub-accounts.blade.php:48` — "received to date" | `$terminal->subAccount->total_received` | Always `0` |
| `app/Models/SavingsSubAccountTransaction.php` + `SavingsSubAccount::transactions()` | mirror of dead table | Dead code |

**Unaffected (verify only):** `BrmFeeController` / commission views read
`commission_entries.terminal_id`, still populated by `CommissionService` (now from
`savings_transactions.terminal_id`). Terminal CRUD + sub-account
create/assign/detach (`SavingsSubAccountAdminService`) — registry only.

## 2. Design decision

Keep rexcore's **direct-DB-with-mirror-models** approach (same as
`FraudReviewController`): DB is shared, the query is a simple filter, no
rexmobileapp API needed. Change = repoint mirror models + queries.

## 3. Changes

### 3.1 `app/Models/SavingsTransaction.php` (mirror)
Add `serial_no`, `terminal_id`, `sub_account_number` to `$fillable` and `$casts`
(`terminal_id => integer`, others `string`). Read-only from rexcore.

### 3.2 New `App\Services\SavingsSubAccounts\TerminalLedgerReader`
Mirrors rexmobileapp's `LiveSavingsSubAccountLedgerGateway` read logic:

- `transactionsQuery(?Terminal $terminal, Collection $companyTerminals): Builder`
  — `SavingsTransaction` filtered to:
  ```
  company_id = <auth company>
  status_id != 'pending'
  AND (
      terminal_id       IN (<terminal id(s)>)
   OR serial_no          IN (<serial(s)>)
   OR sub_account_number IN (<sub NUBAN(s)>)
  )
  ```
  `<terminal id(s)>` = the one selected terminal, or every company terminal when
  none is selected. **No `data->serialNo` JSON clause** — imprecise and
  leak-prone; rely on the real columns + the backfill.
- `terminalTotals(Terminal $terminal): array` → `total_received` (`SUM(credit)`),
  `net_received` (`SUM(credit) − SUM(debit)`), `today_total_received` — same
  filter, one terminal.
- `subAccountTotal(SavingsSubAccount $account): float` →
  `SUM(credit) WHERE sub_account_number = $account->account_number AND status_id != 'pending'`
  — for the two `total_received` display sites (3.5).

### 3.3 `TerminalController::transactions`
- Replace the `SavingsSubAccountTransaction` query with
  `TerminalLedgerReader::transactionsQuery(...)`.
- Search fields: `reference`, `transaction_description`, `serial_no`,
  `sub_account_number` (drop `narration`, drop the `subAccount` `whereHas`).
- When one terminal is selected, pass `TerminalLedgerReader::terminalTotals()` to
  the view for a header summary (replaces the per-row running total).
- Keep pagination 20, `orderBy('id','desc')`, `withQueryString()`.

### 3.4 `terminals/transactions.blade.php` — column re-map

| Column (label unchanged) | Old | New |
|---|---|---|
| Date | `created_at` | `transaction_date` (fallback `created_at`) |
| Reference | `reference` | `reference` |
| Sub-Account | `subAccount->account_number` | `sub_account_number` (fallback `serial_no`) |
| Type | `transaction_type` | `category` ?: `transaction_description` |
| Direction | `direction` | `credit > 0 ? 'credit' : 'debit'` |
| Amount | `amount` | `credit ?: debit` |
| ~~Running total~~ | `total_received_after` | **remove**; show `total_received` / `net_received` / today in a header strip (from `terminalTotals`, only when one terminal selected) |
| Status | `status` | `status_id` |

Note: **fee debit rows (`FEE-…`) now appear** here (they carry the terminal tag),
matching rexmobileapp's `/pos/transactions`. Show them (Type = `transaction_fee`);
optional follow-up: a "hide fees" toggle.

### 3.5 `businesses/savings.blade.php` + `terminals/sub-accounts.blade.php`
Replace `$account->total_received` / `$terminal->subAccount->total_received` with
`TerminalLedgerReader::subAccountTotal($account)` computed in the controller and
passed to the view.

### 3.6 Dead code
- Delete `app/Models/SavingsSubAccountTransaction.php`.
- Remove `SavingsSubAccount::transactions()` relation.
- Remove the now-unused imports in `TerminalController`.

## 4. Sequencing (cross-repo)

1. rexmobileapp: deploy refactor + `migrate` + `pos:backfill-savings-transaction-serial-no`.
   After backfill, every terminal row (historical + new) is in
   `savings_transactions` with the tags.
2. Then ship this rexcore change.
3. Only after both are stable in prod: drop `savings_sub_accounts_transactions`
   (rexmobileapp migration) — no rexcore change needed then (mirror model already gone).

## 5. Testing (rexcore, `banker2` pattern)

- `TerminalController::transactions` feature test: seed a `savings_transactions`
  credit + a `FEE-` debit tagged with `terminal_id`; assert the view's
  `transactions` contains both, company-scoped, `pending` excluded, and
  `terminalTotals` returns `total_received` = credit,
  `net_received` = credit − fee.
- "All terminals" mode returns rows for every company terminal; a foreign
  company's terminal rows are excluded.
- `businesses/savings` + `terminals/sub-accounts` render the derived total, not `0`.

## 6. Out of scope / verify-only

- BRM commission views (`commission_entries.terminal_id`) — confirm still
  populated after the upstream `CommissionService::resolveTerminalId` change.
- Sub-account create/assign/detach — registry only.
- `get-identity` / name-inquiry — rexmobileapp-only, already shipped.

## 7. Files touched

| File | Change |
|---|---|
| `app/Models/SavingsTransaction.php` | + tag columns in fillable/casts |
| `app/Services/SavingsSubAccounts/TerminalLedgerReader.php` | **new** |
| `app/Http/Controllers/TerminalController.php` | `transactions()` repointed; totals passed |
| `app/Http/Controllers/BusinessController.php` | pass derived sub-account totals to `businesses/savings` |
| `resources/views/terminals/transactions.blade.php` | column re-map + header totals |
| `resources/views/businesses/savings.blade.php`, `resources/views/terminals/sub-accounts.blade.php` | derived total |
| `app/Models/SavingsSubAccountTransaction.php`, `app/Models/SavingsSubAccount.php` | delete model + relation |
| `tests/Feature/TerminalTransactionsTest.php` | **new** |

## 8. Rollback

Pure rexcore revert restores the old reads — safe as long as
`savings_sub_accounts_transactions` still exists upstream. Keep that table until
this change is verified in prod.

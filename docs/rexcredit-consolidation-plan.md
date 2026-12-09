# RexCredit consolidation plan (rev 3)

One Laravel project that is the whole of Rex Credit Limited: public website, quick-loan forms, internet banking / business-loan portal, the loan-staff back office with credit memo and Credit AI, **and RexCredit's own core banking** (savings, loans, journals, GL, EOD). The one thing that changes from rexcore is where real money moves: RexCredit no longer moves it internally. It asks rexbank's Banking-as-a-Service API to do it, and books the journals itself.

Status: plan only. No code written.

## 0. Decisions already made

| # | Decision |
|---|---|
| 1 | RexCredit is **its own repository**, cut from this worktree. |
| 2 | RexCredit is **a single BaaS partner**; its customers are virtual accounts under it. |
| 3 | Repayments are collected by **debiting the customer's virtual account** (BaaS `post-transaction` DEBIT), or by **Remita direct debit**. |
| 4 | Cards, fixed deposit, target savings, offers/IPO, terminals, international transfer and cash deposit are **out of v1**. |
| 5 | **Upgrade Laravel 10 → 12 first**, alone, before any other change. |
| 7 | Customer-to-customer transfers inside RexCredit are **mirrored on BaaS** (`internal-transfer`), so each virtual-account balance always equals the books. |
| 8 | **Remita collections settle into a RexCredit-owned BaaS account**, so they arrive as webhooks like any inbound credit. |
| 9 | **Legacy account numbers are kept** as aliases in `savings.old_account_number`; the BaaS-issued number becomes the primary number. |
| 10 | **Provisioning stays as already built** (`LoanProvisioningReportService`, provisioning and PAR reports); no re-basing of rules. |
| 11 | **RexCredit funds its own master/FBO account at rexbank**, including the opening balances at cutover. |
| 6 | **The core banking ledger stays.** `SavingsLedgerService`, `JournalService`, GL, chart of accounts, trial balance, P&L, loan ledger and EOD are kept. `savings` remains the account table and `savings_transactions` the transaction table. Only the *fulfilment* of external money movement changes, to `BaasGateway`. |

---

## 1. Where things are today

| Piece | Location | What it is |
|---|---|---|
| Marketing + quick loan forms | `htdocs/rex-africa-landing` (Laravel 12) | Quick-loan forms validate locally then POST multipart to rexcore with a static bearer token and hard-coded `company_id = 7`. No loan data stored locally. Documented in `public-loan-application-api.md`. |
| Internet banking + business loans | `htdocs/rexcredit` (Laravel 12) | Thin frontend with no domain models. About 110 calls to a rexcore-style API via `ApiClientService` (JWT in session). Views and flows are what's reusable. |
| Core banking, back office, memo, AI | `htdocs/rexcore-credit` (this worktree, Laravel 10, MySQL 5.7 prod) | Everything: `LoanApplication`, memo and `CreditAi/*`, approvals, plus the full ledger (`SavingsLedgerService`, `JournalService`, GL, EOD, `LoanRepaymentService`, `OutwardTransferService`) and a pluggable `VirtualAccounts` layer (`VirtualAccountProviderInterface` with Paystack, RexApp and **RexBank adapters**). `RexBankAdapter` currently just mints a fake account number. |
| BaaS | `htdocs/rexmobileapp`, `routes/baas.php` | Partner API-key auth (`sk_live_*` / `sk_sandbox_*`), `services/virtual-account/*` (create, info, wallet-balance, transactions, `transactions/status`, name-enquiry, bank-list, internal-transfer, interbank-transfer, **post-transaction CREDIT/DEBIT with a unique reference**), `merchant-account/*`, `bills-payment/*`, partner webhooks, idempotency and rate-limit middleware. |

What this means: the repo already is a core banking system. The job is **re-pointing its external boundary**, not rebuilding or deleting it.

---

## 2. Target architecture

```
 Public visitor ─┐
 Customer ───────┼──►  rexcredit (one Laravel 12 app, one DB)
 Loan staff ─────┘      │
                        │   Site · Portal · Back office
                        │          │
                        │   Loan domain · Credit AI · Memo
                        │          │
                        │   CORE BANKING (kept)
                        │   savings · savings_transactions · journals · GL/COA
                        │   loan ledger · EOD · reports (TB, P&L, BS)
                        │          │
                        │   BaasGateway  (only door to real money)
                        ▼          │ HTTPS · API key · unique reference
              ┌─────────────────────▼────────────────────┐
              │ rexbank BaaS: partner master/FBO account,  │
              │ customer virtual accounts, rails, webhooks │
              └───────────────────────────────────────────┘
        + Remita (direct-debit mandates and collections)
```

### 2.1 The two-book model

RexCredit keeps **its own books**; rexbank holds the **real money**. Both must agree at all times:

| RexCredit books (this app) | rexbank BaaS |
|---|---|
| `savings` row per customer account (`ledger_balance`) | Virtual account under the RexCredit partner, same account number |
| Control GL "Customer deposits" | Sum of RexCredit's virtual accounts |
| GL asset "Cash at rexbank (settlement)" | Partner master/FBO account balance |
| `savings_transactions` row, reference `R` | BaaS transaction with the same reference `R` |
| Loans, interest, fees, provisions, accruals | Not known to BaaS; internal only |

Invariants the system must enforce and report daily (and gate EOD on, in the same way the GL-integrity checks gate it today):

1. Per account: `savings` ledger balance == BaaS virtual-account balance.
2. Control GL for deposits == sum of BaaS virtual-account balances.
3. GL "Cash at rexbank" == BaaS master/FBO balance.
4. Every externally-moving `savings_transactions` row has exactly one BaaS transaction, and the reverse (orphans either way are exceptions).
5. All existing ledger invariants (balanced batches, trial balance, control GL parity, statement reconciliation, audit).

### 2.2 What stays local and what crosses the boundary

| Event | Journal (internal) | BaaS call |
|---|---|---|
| Account opening | Savings account created, no journal | `virtual-account/create`; BaaS-issued account number becomes the savings account number |
| Customer pays in from outside | DR Cash at rexbank, CR Customer deposits | None; **inbound webhook** triggers the posting |
| Customer pays out to another bank | DR Customer deposits, CR Cash at rexbank | `interbank-transfer` |
| Transfer between two RexCredit customers | DR/CR customer deposits (two savings legs) | `internal-transfer`, so VA balances stay equal to books (decision 3 below) |
| Loan disbursement | DR Loan portfolio, CR Customer deposits (net of fees: CR Fee income) | `post-transaction` CREDIT on the customer VA (funded from master) |
| Loan repayment by VA debit | DR Customer deposits, CR Loan portfolio / Interest receivable / Fee income | `post-transaction` DEBIT on the customer VA |
| Repayment by Remita direct debit | DR Cash at rexbank (or Remita clearing), CR Loan portfolio / Interest / Fees | None, if the Remita collection account is a BaaS account (credit webhook); otherwise statement import |
| Bills payment | DR Customer deposits, CR Cash at rexbank, plus fee entries | `bills-payment/*` |
| Fees and charges taken from a customer account | DR Customer deposits, CR Fee income | `post-transaction` DEBIT |
| Interest paid on savings | DR Interest expense, CR Customer deposits | `post-transaction` CREDIT |
| Interest accrual, provisioning, amortisation, expenses, payroll, fixed assets, EOD | Full journals | **None** (no cash moves) |

### 2.3 Ordering and failure rules (the important part)

"Real money first, books immediately after, both under one reference" for anything that moves cash. This is the existing reserve → transfer → finalize pattern in `OutwardTransferService`, generalised to every BaaS-touching posting. Never collapse the phases; the external call is never inside a DB transaction.

1. **Reserve.** Create a `baas_transactions` row (reference, idempotency key, type, amount, account, status `pending`) and, for debits that risk overspend, place an internal hold on the `savings` row. **No journal yet.**
2. **Call BaaS** with that reference. Unique-reference rejection (`DUPLICATE_REFERENCE`) is treated as a lookup, not an error.
3. **Finalize.** On success, in a single DB transaction: write `savings_transactions`, `JournalService` batch, update balances, mark `baas_transactions` `succeeded`, release hold. On definite failure: mark `failed`, release hold, no journal. On timeout / unknown: mark `unknown`, leave the hold, and let the **reconciler** resolve it via `transactions/status` using the same reference. Never retry with a new reference.
4. **Inbound webhooks** are idempotent by BaaS reference: verify signature, insert-or-ignore, then post the journal. A poll job catches missed webhooks.
5. **Reversals.** BaaS has no "undo" endpoint; a reversal is a **compensating transaction with a new reference** linked to the original, plus the reversal journals from the existing reversal feature. The reversal service must create the BaaS compensation first, then the internal reversal.
6. **Journals are never written for something BaaS rejected**, and never skipped for something BaaS accepted. If finalize fails after BaaS success, the `baas_transactions` row stays `succeeded_unposted`, an alert fires, and a retry job posts the journal. That is the one place the two books can legitimately lag, and it is visible.

This keeps the existing rule intact: "Journals are not auto-posted; all ledger entries go through `JournalService` or `SavingsLedgerService`." The BaaS call becomes a precondition inside those services at the places that move cash, not a bypass.

### 2.4 Where it plugs in (small seams, not a rewrite)

- `VirtualAccountProviderInterface` already exists. Add a real **`BaasPartnerAdapter`** replacing the fake `RexBankAdapter`. Account creation then returns real account numbers (keep string binds and emulated prepares for account numbers, per the 32-bit bind bug).
- `OutwardTransferService`'s provider call is swapped for `BaasGateway::interbankTransfer`.
- `SavingsLedgerService`: add a narrow `ExternalMovement` step around the credit/debit methods that touch external rails; everything else untouched.
- Loan disbursement and repayment code in `LoanController` / `LoanRepaymentService` call the same ledger methods; the gateway call sits in the disbursement and collection services.
- `BaasGateway` interface + `HttpBaasGateway` + `FakeBaasGateway`. The fake **keeps its own in-memory ledger**, so tests can assert the parity invariants in §2.1.

### 2.5 Repayment collection

Order of attempts at each due date (configurable per product):

1. **VA debit:** `post-transaction` DEBIT for the due amount. `INSUFFICIENT_BALANCE` → partial collection if the product allows it, else mark attempt failed.
2. **Remita direct debit:** where the customer has an active mandate, issue a collection request. Settlement lands in RexCredit's collection account.
3. Retry schedule (T+0, T+1, T+3...), then arrears/DPD handling, penalties, collections queue.

Remita is a **new integration** (nothing for it exists in the repo today): mandate set-up and activation (customer authorises at their bank), mandate status tracking, collection requests, status callbacks/polling, cancellation, and a reconciliation file. It needs its own `DirectDebitProvider` interface (so a second provider could slot in), `direct_debit_mandates` and `direct_debit_attempts` tables, and its own journal mapping. **DECIDE:** the Remita settlement account should be a RexCredit-owned BaaS account (the credit arrives as a webhook like any other inbound), otherwise it needs a bank-statement import path.

---

## 3. What is kept, changed, and cut

**Kept (core banking and lending):** savings accounts and transactions, `SavingsLedgerService`, `JournalService`, chart of accounts, GL mappings (`ActionGlMappingController`), trial balance, P&L, balance sheet, EOD and its integrity checks, loans (products, schedules, fees, accruals, provisioning, closure, collateral, guarantors), maker-checker and approvals, reversal feature, staff, roles, branches, expenses, payroll, fixed assets, audit logs, credit registry/CRC, bank statement extraction, QoreID KYC, notifications.

**Changed:**
- Account numbers come from BaaS, not the local sequence generator.
- Every cash-moving posting follows §2.3.
- `OutcomeLabeller` and loan servicing keep reading the **local** ledger (no change; this is simpler than the previous plan).
- Auth: customer portal guard replaces the mobile JWT flow.
- Configuration: a **RexCredit chart of accounts** seeded (see §7).

**Cut for v1 (decision 4, plus what no longer has a purpose):** NFC cards, POS and terminal, debit cards, fixed deposit, target savings, offers/IPO, international transfer, cash deposit, WhatsApp bot, in-app bot, mobile payload encryption, the old mobile API surface, Mifos mirror webhooks, referral programme (confirm). Remove them in a staged pass behind the suite, tables last.

**Tenancy:** keep `CompanyScope` and `X-Company-ID` machinery in place as a single-tenant installation. Removing it is risky and gains nothing in v1.

---

## 4. Repository and upgrade

1. **New repo `rexcredit`** from this worktree, keeping history of the Credit AI work. Own CI, own secrets, own deploy, own branch protection.
2. **Laravel 10 → 12, first, on its own.** Two major hops (10→11→12), PHP ≥ 8.2, each hop with the suite green on MySQL 5.7 (`rexcore_test` and the isolated suite), `tests/baseline-failures.txt` rebased and only ever shrinking. Packages with majors to watch: JWT (to be removed with the mobile API), Sanctum, spatie permission, dompdf, Pint, PHPUnit 11. No feature work lands in the upgrade branches.
3. Frontend stack: **Blade + Tailwind/Vite** (same as landing and rexcredit). Three layouts: site, portal, back office.

---

## 5. Domain model: one `loan_applications` table, three intake paths

### 5.1 Segments
- `channel`: `web_quick` | `portal` | `staff_assisted`
- `product_code`: `personal`, `public_sector`, `top_up`, `corporate_quick`, `working_capital`, `invoice_discounting`, `lpo_finance`
- `intake_mode`: `quick` | `full`

### 5.2 Quick-loan forms (website)
- `/loans/public-sector`, `/personal`, `/top-up`, `/corporate` become local routes. The form service writes `LoanApplication` directly, moving `PublicLoanApplicationService` validation verbatim so field contracts in `public-loan-application-api.md` don't change. No more HTTP hop, static bearer token or hard-coded company.
- Rate limit (10/min/IP), honeypot + CAPTCHA, upload limits and virus scan, email/phone OTP before creation, tracking reference + status page.
- `/loans/top-up` is new: existing-customer lookup, outstanding balance from the **local loan ledger**, `parent_loan_id`, `top_up_amount`; rules for eligibility and settlement of the old loan need a short business spec.
- Keep the public JSON API only if something still consumes it.

### 5.3 Full business applications (portal)
`loan_applications` is the header row. Detail:
- `loan_application_sections` (key, status, payload JSON) driven by `LoanFormSchema`, so forms are data. Save per section, resume.
- Child tables where relational: `loan_application_invoices`, `loan_application_lpos`, plus existing directors / guarantors / collateral models.
- `LoanFile` with per-product document checklist (required / received / verified / waived), private storage.
- Status machine on `LoanStatus` / `LoanStatusHistory`: `draft → submitted → in_review → info_requested → credit_analysis → memo_ready → approval → approved|declined → offer_issued → offer_accepted → disbursement_pending → disbursed → active → closed`; customer-visible and internal statuses kept separate.

### 5.4 Product specifics
- **Working capital:** statement-driven cashflow analysis, DSCR, tenor limits.
- **Invoice discounting:** advance rate against verified debtor invoices, debtor KYC and concentration, receivable assignment. Repayment comes from the debtor, so use a debtor-facing virtual account per facility or invoice so receipts are attributable. Consider a credit facility with multiple draws.
- **LPO finance:** supplier is paid, not the customer (name-enquiry on the supplier account first), repayment from the LPO issuer, issuer verification and payment-routing control.

### 5.5 Facilities and draws
`credit_facilities` above `loan_applications` for ID and revolving WC. **DECIDE:** v1 or one application = one loan.

---

## 6. Back office

- Queue, assignment, SLA timers, rule-based allocation (`LoanOfficer`).
- Workspace tabs: profile, documents/checklist, financials, bureau, statements, AI, remarks, history.
- Typed remarks: `internal`, `query_to_customer` (surfaces in portal, moves status to `info_requested`), `decision_note`; immutable, with versions on edit.
- Checks: BVN/NIN (QoreID), CRC and credit registry (existing), statement fetch/extract, debtor/issuer verification.
- Credit memo: existing pipeline plus product templates; PDF with letterhead; signed-off version locked.
- Approvals: existing `Approval` / `ApprovalPolicy` limits by product and amount; records AI agreement and overrides.
- Offer letter and customer acceptance (e-sign + OTP) before disbursement.
- **Disbursement:** request → second approval → existing loan disbursement code path, with the BaaS CREDIT as the cash-moving step (§2.3). Failure keeps the loan at `disbursement_pending`, retry reuses the same reference.
- Permissions on top of spatie roles: `loan_review`, `loan_assign`, `memo_generate`, `memo_approve`, `disburse_request`, `disburse_approve`, `ai_manage`; staff 2FA mandatory.
- Accounting screens (COA, journals, TB, P&L, BS, GL mapping, EOD) remain, and gain a **BaaS Reconciliation** screen: parity status per §2.1, `unknown` and `succeeded_unposted` queues, orphan transactions, webhook dead letters.

---

## 7. Chart of accounts, products and regulatory setup

- A **RexCredit COA** seeded from scratch (not rexcore's microfinance-bank COA): loan portfolio per product, interest receivable, fees receivable, interest and fee income per product, customer deposits (control), Cash at rexbank (settlement), Remita clearing / collection, suspense, provisions, bad debt expense, equity, operating expenses.
- GL action mappings for the new products and for each BaaS-touching action (inbound credit, outbound transfer, VA debit repayment, Remita collection, fees).
- **DECIDE:** regulatory classification (finance company vs other) and the provisioning rule set (CBN prudential vs IFRS 9). It drives the provisioning report that already exists.
- Finance sign-off on the COA before any data migration.

---

## 8. Credit AI

Already built on this branch: facts → features → code-computed calculations → policy → risk model (PD/grade) → comparables → knowledge base → LLM memo; outcome labelling, training, evaluation, routing, monitoring, PII masking.

Changes:
1. Inputs read structured section/invoice/LPO data, not only extracted-from-PDF facts.
2. Outcomes come from the **local loan ledger** (repayment truth is the posted journals, reconciled to BaaS); no rework of `OutcomeLabeller`.
3. Product-specific models and monitoring (quick retail vs facility lending are different populations).
4. Quick loans: score + flags only; full memo only for `full` intake or on officer request (cost control).
5. Risk defaults must be signed off by head of credit before recommendations are shown to approvers (feature flag until then). AI is advisory; the decision is always human.
6. Public submissions only queue assessments; per-IP/day cap on AI jobs.
7. Historical applications and outcomes migrate with the company-7 data (§9), giving the model history from day one.

---

## 9. Data migration and cutover

Because the ledger stays, the migration is a **tenant extraction**, not a re-model.

- **Extract company 7 from rexcore**: loans, applications, borrowers, savings, savings_transactions, journals, GL/COA, schedules, files, approvals, audit, credit AI tables, preserving IDs. Prove it by **trial-balance equality before and after** and customer-balance equality.
- Re-encrypt PII (BVN, NIN, DOB via `SafeEncrypted`) through the model under the new app key; never copy ciphertext.
- **Account mapping:** every existing customer account gets a BaaS virtual account under the RexCredit partner; the BaaS account number is stored beside the legacy number (`baas_account_no`) and an alias kept so customers' existing numbers still resolve. **DECIDE:** keep legacy numbers or move to the new ones.
- **Money cutover:** opening balances must be funded on the BaaS side so that parity holds on day one: rexbank funds the partner master/FBO account and credits each VA by its balance (by reference `OPEN-<account>`), signed off by finance. This is a rexbank-side operation, so it needs a written runbook and a freeze window.
- Everything additive-only and guarded (`hasTable` / `hasColumn`), never overwriting on a match; dry runs on a copy with reconciliation reports.
- After cutover, rexcore's company-7 tenant goes read-only, then is archived.

---

## 10. Security and compliance
- BaaS API keys per environment, never exposed to browsers; rotation runbook; IP allow-list at rexbank if supported.
- Webhooks: signature verification, replay protection, idempotent handler, dead-letter table.
- Remita credentials and mandate data stored encrypted; NDPR consent captured with timestamp and IP; retention and erasure policy for rejected applicants.
- Private uploads, signed URLs, malware scan; audit of every staff action, memo version and money call; rate limits and CAPTCHA on public routes.

---

## 11. Phased delivery

**Phase 0: Contracts and decisions.** Written BaaS contract with rexbank: partner master/FBO account, sandbox keys, webhook event list and signing, confirm `post-transaction` DEBIT/CREDIT semantics (limits, insufficient-balance behaviour, duplicate-reference behaviour), transaction-status endpoint, reconciliation/statement extract, opening-balance funding at cutover. Remita merchant onboarding and sandbox. Regulatory classification. Close §13.

**Phase 1: Repo and Laravel 12.** Create the `rexcredit` repo; upgrade 10 → 11 → 12, nothing else; baseline rebased; CI green on MySQL 5.7.

**Phase 2: BaasGateway and the two-book seam.** `BaasGateway`, `HttpBaasGateway`, `FakeBaasGateway` with its own ledger, `baas_transactions` + outbox, webhook receiver, `BaasPartnerAdapter`, ledger seams (§2.4), reconciliation job and report, parity checks added to EOD (report mode first, then gate). Everything exercised against BaaS sandbox. Exit: a full cycle (open account → fund → transfer out → disburse → repay) posts balanced journals and parity holds.

**Phase 3: Strip v1 cut list.** Remove modules behind the suite; tables last.

**Phase 4: COA, products, fees.** RexCredit COA, GL mappings, loan products and fee schedules, finance sign-off; EOD dry run on sandbox data.

**Phase 5: Quick loans on the new site.** Four pages, tracking page, OTP/CAPTCHA, staff queue; DNS cutover for landing's loan routes. Marketing pages follow (blog, waitlist, email marketing: **DECIDE** which come across).

**Phase 6: Portal.** Auth, onboarding, KYC, business profile, BaaS account creation, dashboard (balances and statements from local ledger), transfers and bills, receipts.

**Phase 7: Full business applications.** Working capital, then invoice discounting, then LPO finance; checklists, queries, offers, approvals, disbursement.

**Phase 8: Repayments.** Scheduled VA-debit collection, retries, Remita mandates and collections, arrears/DPD, penalties, collections queue, settlement/top-up, reconciliation in EOD.

**Phase 9: Credit AI integration.** Structured inputs, product models, monitoring, sign-off, enable to approvers.

**Phase 10: Migration and cutover.** Dry runs, parity sign-off, freeze window, switch, rollback plan, decommission old landing loan code and old `rexcredit`.

---

## 12. Testing
- Keep the whole current foundation: safe `_test` DB, schema baseline, `RefreshesTestDatabase`, `Tenant` fixtures, `AssertsLedgerInvariants`, baseline-diff CI.
- New invariants: **BaaS parity** (VA balance == savings balance, master == Cash-at-rexbank GL, 1:1 references), no double disbursement under retry or concurrency, unknown-outcome resolution without a second BaaS transaction, duplicate and out-of-order webhooks, `succeeded_unposted` recovery.
- Contract tests for `HttpBaasGateway` from recorded sandbox responses; `Http::preventStrayRequests()` stays on.
- Remita: mandate lifecycle and collection outcomes with `Http::fake()`.
- Form tests per product using the field tables as oracle; one browser end-to-end for a quick loan and one for a business loan.
- AI: deterministic parts fully tested, LLM faked, verified-facts evaluation set as a regression gate.

---

## 13. Risks

| Risk | Mitigation |
|---|---|
| Books and BaaS drift apart | §2.3 ordering, `baas_transactions` audit, daily parity report, EOD gate once stable. |
| Timeout after BaaS accepted | Unique reference, `unknown` state, resolve by status lookup, never a new reference. |
| Webhook lost or replayed | Idempotent insert, polling fallback, dead-letter queue. |
| Master/FBO account runs dry, so credits and disbursements fail | Treasury alert thresholds, pre-disbursement balance check. |
| Insufficient VA balance at due date | Retry schedule, Remita fallback, arrears automation. |
| Laravel 12 upgrade hides regressions | Upgrade alone first, suite green at each hop. |
| Cutover opening balances mismatch | Dry runs, per-account parity report, finance sign-off, freeze window. |
| Cut modules still referenced | Staged removal with loud failures; tables last. |
| AI shown before sign-off | Feature flag. |

---

## 14. Loan Disk replacement readiness

Goal: RexCredit stops using Loan Disk and runs the business on this system. Assessment from reading the code (not from running it, and not from knowing which Loan Disk features RexCredit staff use day to day; that list is the first thing to get).

**Already present in this codebase**

| Loan Disk area | Here |
|---|---|
| Borrowers, groups, guarantors, collateral register | Yes (borrowers, groups, guarantors, `LoanCollateral`, collateral register) |
| Loan products, schedules, flat-rate / compound / interest-only | Yes (schedule trait, product config, daily interest accrual command) |
| Repayments: single, bulk, bulk CSV | Yes (`add_bulk_repayments`, CSV import) |
| Due, missed, arrears, past-maturity loans; daily collection sheet (print, CSV, Excel) | Yes |
| Top-up | Yes (`/loan-topup`) |
| Penalties | Yes (penalty settings, `Loan` model) |
| PAR report, provisioning report, loan charts | Yes |
| Accounting: chart of accounts, manual journals, trial balance, P&L by branch, balance sheet, EOD | Yes, deeper than Loan Disk; EOD (`/run-eod`) and EOD report |
| Expenses, payroll, fixed assets | Yes |
| Staff, roles, branches, loan officers, audit log | Yes (spatie permissions, maker-checker, audit) |
| SMS / email / push | Yes (`Sms` service with drivers, notifications) |
| Bank statements | Yes |
| Borrower self-service | Becomes the customer portal (new, Phase 6), better than Loan Disk's |

**Things RexCredit gains that Loan Disk does not give them:** real virtual accounts per customer, automated collection (VA debit and Remita), credit memo and Credit AI, application workflow with offers and approvals, a public site feeding the queue.

**Things to verify or build before switching off Loan Disk**

1. **Feature inventory from RexCredit staff:** an hour with ops, finance and credit to list the Loan Disk screens, reports and exports they actually use. Anything missing goes on a gap list. This is the real acceptance test.
2. **Loan write-off and loan rescheduling / restructuring:** I found references but did not confirm complete flows (write-off is in routes, reschedule only appears in `CollectionController` and reporting). Needs checking against how RexCredit handles bad loans.
3. **Declining-balance / reducing-balance interest method:** only flat-rate, compound and interest-only turned up in a quick search. If RexCredit's products use reducing balance, that must be supported and verified against Loan Disk schedules to the kobo.
4. **Loan Disk data import:** nothing in the repo reads Loan Disk exports (the Mifos importers are a separate path). The loans, schedules, repayment history and balances in Loan Disk must be migrated, and this is a different migration from the rexcore company-7 extraction, because it is unclear which of the two systems is the source of truth for RexCredit's live book today. **That needs a clear answer before Phase 10.**
5. **Reports parity:** Loan Disk's reports used by management and the board (portfolio, collections, income, loan officer performance) re-created or mapped to existing reports; numbers must tie to Loan Disk for at least one closed month.
6. **Regulatory / auditor outputs:** whatever RexCredit reports to its regulator or auditor today must come out of the new system.

**Switch-over plan (no big-bang)**

1. Staff training and UAT on a copy of production data.
2. Migrate the live book into a staging database; reconcile every loan balance, arrears amount and trial balance to Loan Disk; fix differences.
3. **Parallel run for one full month-end:** both systems record the same transactions; compare portfolio, PAR, income and cash. Sign-off by finance and head of credit.
4. Freeze Loan Disk to read-only on cutover day; export a full archive for audit and keep it for the retention period.
5. Rollback criterion: if parity fails after cutover, Loan Disk stays the book of record until fixed. Only decommission after one clean month-end on the new system.

---

## 15. Open decisions (still needed)

1. **Facilities with draws** in v1, or one application = one loan?
2. **Top-up rules:** eligibility and how the old loan is settled.
3. Keep the **public JSON loan API**, or drop it?
4. Which **landing features** come across (blog, waitlist, email marketing, Dangote IPO, BNPL) and which stay on the old landing project?
5. Who **signs off the Credit AI risk defaults**?
6. Confirm the **referral programme** and other modules on the cut list that are still wanted.
7. **Regulatory classification** (provisioning rules are kept as built; this only confirms they match RexCredit's licence).
8. **What is the live book's source of truth today** (Loan Disk, rexcore, or both), which determines the migration in §9 and §14.

---

## 16. Phase 2 progress and asks of rexbank

**Built (branch `feat/baas-gateway`)**
- `BaasGateway` contract with `HttpBaasGateway` and `FakeBaasGateway` (own in-memory ledger, failure injection).
- `baas_transactions` audit table. Statuses: `pending → succeeded | failed | unknown`, then `succeeded → posted` once the journal is written (this replaces the `succeeded_unposted` name used in §2.3).
- `BaasMovements`: runs a movement, resolves `unknown` rows by asking BaaS for the reference before any resend.
- `BaasPartnerAdapter` behind `VirtualAccountProviderInterface` (`VIRTUAL_ACCOUNT_PROVIDER=baas`): account creation, name enquiry, outward and internal transfers.
- `OutwardTransferService`: sends the source account, never compensates an unknown outcome (new `TransferInProgressException`), resumes a held transfer on retry with the same reference.

**Also built:** `POST /webhooks/baas` (HMAC-signed, replay-guarded, idempotent per event+reference, fails closed without a secret) booking inbound credits; `baas:reconcile` (`--movements` every 5 min finishes or releases what the request path left unsettled; `--parity` daily compares each in-scope account and the master balance). Runs are stored in `baas_reconciliation_runs`.

**Still to build in Phase 2:** parity as an EOD report/gate, a staff screen for webhook failures and reconciliation runs, orphan detection (BaaS transactions RexCredit has no row for; needs a list endpoint), and gateway hooks for loan disbursement, repayment debit and fees (the reconciler flags those types as `needs_attention` until their posting handlers exist).

**What rexbank needs to confirm or add**
1. **Master balance for API keys.** `masterBalance()` only exists behind the partner dashboard login (`client/onboarding/balance`). The parity check "Cash at rexbank GL == master balance" needs a `services/...` endpoint reachable with `sk_*`.
2. **Response shapes.** The gateway is written against `{status, message, data}` / `{status:'error', error_code}`, `post-transaction` returning the posted row (`balance_after`), and `transactions/status` returning a row with `status`. Verify against the sandbox before go-live.
3. **Webhook payloads.** The receiver expects `inbound-credit` as `{reference, account_number, amount, originator_name, originator_account, originator_bank}` and `internal_transfer` as `{reference, source_account_number, beneficiary_account_number, amount, narration}`; confirm live inbound credits (not only the simulated route) emit the same shape. (Original note follows.) **Webhook events.** `inbound-credit`, `post-transaction`, `internal_transfer`, `interbank_transfer` are emitted today, signed `X-Baas-Signature: sha256=<hmac of raw body>`; the payload carries `timestamp`, which the receiver will use as the replay guard.
4. **Reversals.** No reversal endpoint exists; a reversal is a compensating transaction under a new reference (as planned).
5. **Duplicate email/phone per partner.** BaaS refuses a second virtual account with the same email or phone. The adapter retries without the colliding field so one customer can hold several accounts; confirm that is acceptable.
6. **Interbank "pending".** An accepted-but-not-final interbank transfer is treated as unknown (balance held) rather than success.
7. **Account-creation outcome.** There is no reference on account creation, so a lost answer can leave an account at BaaS that RexCredit never heard about. Needs an idempotency key or a list-by-email lookup.

---

## 17. Loan lifecycle and BaaS wiring (built)

**Decisions recorded:** everything runs inside this app; BaaS is the only external call. RexCredit's company is `config('rexcredit.company_id')` (default 1).

**Verified by tests (`tests/Feature/Lifecycle`):** a public form files a pending application; a loan is created from it with its schedule; disbursement credits the customer and journals, trial balance, control GL and statement agree; end of day accrues interest and collects the installment that falls due, once; a loan runs to Fully Paid and the portfolio GL returns to zero.

**Correction to section 14:** approving an application can create the loan automatically. `UserController::credit_loan_applications` runs the credit/audit approval chain (amount thresholds, role gates) and on the final approval calls `create_loan`, which creates the loan. That controller path, with its role chain, is **not** covered by tests yet. It also creates a missing savings account with a locally generated number (`generateCustomerAccountNumber()`); for RexCredit that account must be created through `SavingsAccountService` so the number comes from BaaS.

**Disbursement (cash first):** `LoanService::fundDisbursement` credits the customer's wallet with the principal less upfront fees under reference `LD-<loan account number>`, outside any database transaction, before the loan is booked. `createSingleLoan` refuses to book a loan whose funds are not at BaaS. Resubmitting the same form after a lost answer cannot fund twice. Funds at BaaS with no loan booked are flagged by the reconciler.

**Collection (books first, deliberate exception to section 2.3):** end-of-day posts repayments inside per-loan database transactions, where a BaaS call must not go. `SweepLoanCollectionsJob` (first step of the end-of-day tail) debits each customer's wallet for what was just booked, using the booking's own reference. A wallet BaaS cannot debit is recorded as `failed`, logged critical, retried by the next sweep, and shows up as drift in the parity check.

**Switch:** `BAAS_LOANS_ENABLED` (default off) so migration imports and local work never call BaaS. Turn it on in the RexCredit environment together with `VIRTUAL_ACCOUNT_PROVIDER=baas`.

**Known defects and gaps**
1. Staff "record a repayment by hand" (`/repayments/add_repayment/{loan}`) returns 500: it writes savings balances directly, which the ledger guard blocks. Needs a rewrite on `SavingsLedgerService` plus BaaS debit-first. Skipped test documents it. Proposed rules: interest first, oldest installment first, part-payments allowed, excess stays in savings.
2. `LoanRepaymentService::processRepayment` has the same flaw but is only called from the removed mobile API.
3. The end-of-day schedule update array defines `due_amount` twice, so paid installments keep their original `due_amount`; the fix for completion relies on `paid_principal + paid_interest` instead.
4. Loan provisioning (month-end job and reports) and the full `EndOfDayJob` chain are not yet covered by tests. End of day is started manually ("close business"); the scheduler does not run it.
5. Bulk loan and bulk repayment importers post without BaaS (correct for migrations; wrong if used for live money).
6. Public forms still lack OTP/CAPTCHA, a tracking reference, and a top-up eligibility check.

---

## 18. Repayment rule, approval chain, provisioning, public forms (built)

**Repayment rule (as specified):** end of day charges the customer's wallet the installment; if it is short, the shortfall goes on hold. Available balance goes negative, the ledger does not. Money arriving later settles the holds (interest first) and recovers the negative. This was already how the ledger worked; the BaaS side now follows it: cash moves only for what actually moved the ledger, and each settled hold is collected once under `HS-REP-<repayment id>` (nothing settled before `BAAS_LOANS_ENABLED_SINCE`). A part-settled hold leaves the wallet temporarily ahead of the books (parity shows `in_flight`) until it clears. A hold now counts as settled when the loan has nothing left overdue of that kind.

**Staff "record a repayment by hand":** collects the next installment now, in full, by running the end-of-day collection for that installment (same holds, GL postings, completion and BaaS sweep). Refused when the installment is already waiting for funds or the amount is not the amount due.

**Approval chain:** Credit Manager then Audit Department (under 1,000,000) creates the borrower, opens the savings account (a BaaS virtual account when `BAAS_LOANS_ENABLED`), creates and funds the loan. Fixed: missing `borrowers.customer_status`; a >255-character `customer_details`; callers ignoring `create_loan`'s error (application left approved after a funding refusal); and the disbursement's other leg being posted to the GL whose id equalled the savings id.

**Provisioning and end of day:** month-end provisioning posts at the existing rates (1% performing up to 100% lost) to the GLs in `config('eod.provisioning.*')`, replaces rather than doubles on re-run, and agrees with the report. `EOD_BACKUP_BEFORE_RUN` (default on) lets tests run the chain; the real month-end chain (depreciation, savings interest, COT reconnect the database) needs a run on a real database.

**Public forms:** email one-time code before a form is shown or accepted (the application is filed under the verified email), honeypot and instant-post trap, rate limits, a tracking reference and `/loans/track`. Top-up needs an open loan, nothing overdue and `REXCREDIT_TOPUP_MIN_REPAID` (default 50%) repaid; renewal needs a fully paid loan and no open one.

**Still open:** end of day is started only by staff ("close business"); `loan_arrears` is not reduced when a hold settles; the end-of-day schedule update defines `due_amount` twice; no CAPTCHA (needs an external provider).

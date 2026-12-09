# Website and customer portal port into rexcore-rexcredit

Status: **implemented** (see "What was built" at the end). The plan below is kept as written, with the deviations listed there.

Scope is deliberately narrower than `rexcredit-consolidation-plan.md`: no new repository, no BaaS contract work, no ledger changes. Two pieces of front-end are brought into this app, and they read and write the `rexcore_credit` database directly.

1. **Website.** `/`, `/credit` and the whole `rexcredit` route group (`/rexcredit/business`, `/personal`, `/personal-loan`, `/public-loan`, `/corporate-loan`, GET and POST) copied from `htdocs/rex-africa-landing`. `/credit` points at the loan forms. The POSTs write straight into `loan_applications` through the code that already exists here.

Decisions made (rev 2): loan logic follows `rexmobileapp` as the source of truth; the staff dashboard moves to `/home`; the landing's built Tailwind/Vite output is copied as-is; "LPO" is the `contract_financing` flow; registration creates a new borrower and savings account through `BaasGateway`; existing borrowers log in normally.
2. **Customer portal.** `htdocs/rexcredit` ported for **working capital, LPO (contract financing) and invoice discounting** loans. It plugs into the same `loan_applications` table. Money movement goes through the `BaasGateway` already built here.

---

## End state: one app, three front doors

```
                     rexcore-rexcredit  (one app, one DB: rexcore_credit)

 Visitor ─►  /                     Website: home, /credit, /rexcredit/*
              ├─ Quick loan forms   /rexcredit/personal-loan, /public-loan, /corporate-loan,
              │                     /loans/top-up, /loans/track  ──►  loan_applications
              └─ Customer portal    /portal/register  (new borrower + BaaS savings account)
                                    /portal/login     (existing borrowers)
                                      └─ working capital · LPO · invoice discounting
                                         · my loans · repayments   ──►  loan_applications

 Staff   ─►  /login ─► /home        Admin: review applications, credit memo, approvals,
                                    disbursement, collections, accounting
```

All three entry points read and write the same tables, so an application from a quick form or the portal appears in the same staff queue. Money moves only through `BaasGateway`.

---

## 1. What I found (verified, not assumed)

| Fact | Consequence |
|---|---|
| `/` here is the staff dashboard behind `auth` ([routes/web.php:236](../routes/web.php#L236)); `/login` is the staff login. | The website needs the `/` route and the staff home needs a new URL. |
| `rex-africa-landing` is Laravel 12 with **Tailwind 4 + Vite**; built assets sit in `public/build` (with `manifest.json` and `fonts-manifest.json`). This repo has no Vite or Tailwind in `package.json`. | Decided: copy the built output; no Vite toolchain added here (D2). |
| The `rexcredit` route group you pasted is the landing site's (`rex-africa-landing/routes/web.php`), not the portal app's. Its POST handlers (`PersonalLoanApplicationController`, `PublicLoanApplicationController`, `CorporateLoanApplicationController`) relay to rexcore over HTTP with a static token. | The URLs are ported as given. The handlers are not copied; the POSTs are served locally (A4). |
| `rexcredit` (the portal) is a **thin front-end with no domain models**. About 110 calls go through `ApiClientService` (HTTP, JWT in session, `X-Company-ID`) to a rexcore-style API. Its `.env` points at SQLite. | "Plug into the DB directly" means replacing every one of those HTTP calls with local code. This is the bulk of the work. |
| The API those calls hit is `rexmobileapp`. `routes/api.php` here is intentionally empty and 404s everything. | The endpoints (`start-loan-application`, `update-loan/{type}/{section}`, `calculate-repayment`, `make-repayment`, `loan-form/{type}`, `upload-loanfiles`, `name-inquiry`) are not routed in this repo. |
| This repo holds an older copy of that logic in `app/Http/Controllers/API/V1/BorrowerAuthController.php` (`startLoanApplication` L808, `updateLoanDetails` L930, `makeRepayment` L1426). The `rexmobileapp` version is much larger (2519 lines; `updateLoanDetails` at L1644). | The two have diverged. **`rexmobileapp` is the source of truth.** Port its behaviour into shared services here and make the local copy delegate to them. |
| `BaasGateway` already has `createAccount()` and `nameEnquiry()` ([app/Services/Baas/BaasGateway.php](../app/Services/Baas/BaasGateway.php)), plus `VirtualAccountService` and `BaasPartnerAdapter`. | Registration's savings account and the supplier name enquiry need no new gateway work. |
| `rexcore_credit` today: **23,555 borrowers, 388 business_applications, 25 loan_products, 0 loan_applications, 0 `loan_form_schemas`, 0 `borrower_users`.** | The form schemas that drive the three loan flows are empty and must be seeded. The portal has no existing portal users. |
| Portal loan flows are driven by `LoanFormSchema` (`loan_type` = `working_capital`, `invoice_discounting`, `contract_financing`; sections such as `financial_info`, `contract_details`, `guarantees_personal`, `guarantee_corporate`, `collateral`, `domiciliation_letter`, `board_resolution_letter`). | Forms are data. Seeding the three schemas reproduces the flows. "LPO" appears in the portal code as `contract_financing` (assumption A1). |
| `CompanyScope` filters on `auth()->user()->company_id`. `config/auth.php` already defines a `borrower` guard. | A borrower session has no `company_id`, so scoped queries would silently return nothing. Portal requests need the tenant set from config, as the public loan forms already do (commit 36383db8). |
| **Quick-form borrowers.** You say quick forms already create a borrower so the customer can log in later to track loans. I could not find that in the code: `PublicLoanController` only *looks up* a borrower (top-up eligibility, L512) and sets `borrower_id` on top-ups; the `Borrower::updateOrCreate` calls I found are in `UserController` (L789, L1856, L3042), not in the form submit path. | Verify when the code is read in phase 0 (where and when the borrower is created, with what credentials, and whether a savings account is made). The portal design below assumes the borrower exists after a quick-form submit, as you described. If it does not, the quick-form filing service gets that step (A4). |
| `PublicLoanController` already files Personal, Public Sector, Corporate and Top-up applications into `loan_applications` (email-verified, throttled). | `/credit` links go to these routes. No new form backend is needed for Part A. |
| `CLAUDE.md` says Laravel 10; `composer.json` requires `laravel/framework ^12.0`. | Docs are stale. Nothing in this plan depends on it, but `CLAUDE.md` should be corrected. |

---

## 2. Part A: Website (`/`, `/credit`, `/rexcredit/personal-loan`)

### A1. Routing
- `/` renders the website home for **everyone**, logged in or not. The staff dashboard (`HomeController@home_branch`) moves to **`/home`**. Update every place that redirects to `/` after login, logout or 2FA (login controller, middleware, tests, hard-coded links in the admin layout).
- `/credit` and the `rexcredit` group are public routes outside the `auth` group, at the same URLs as the landing:

| URL | Method | Served by |
|---|---|---|
| `/rexcredit/business` | GET | static view (`site/rexcredit/business`) |
| `/rexcredit/personal` | GET | static view (`site/rexcredit/personal`) |
| `/rexcredit/personal-loan` | GET, POST | personal-loan page; POST files a **Personal** application |
| `/rexcredit/public-loan` | GET, POST | public-sector page; POST files a **Public Sector** application |
| `/rexcredit/corporate-loan` | GET, POST | corporate page; POST files a **Corporate** application |

- Route names (`personal-loan.show`, `personal-loan.store`, `public-loan.*`, `corporate-loan.*`) are kept so the copied views keep working. Check they do not clash with existing names here (existing loan routes are `loans.*`).
- `/login` stays the staff login. The website nav links "Staff login" to it and "Customer portal" to `/portal/login` (Part B).

### A2. Views and assets
- Copy the views these routes need plus what they include: `layouts/app`, `components/navbar`, `components/footer`, `components/app-buttons`, `components/svgs/*`, `partials/phone-hero`, `partials/phone-protected`, `new/rexcredit/business`, `new/rexcredit/personal`, `new/personal_loan`, and the public/corporate loan views. Put them under `resources/views/site/` so they cannot collide with the admin `layouts/` and `home/` folders.
- **Assets: copy the built output** (`public/build`, `manifest.json`, `fonts-manifest.json`) plus the images and JS these pages reference, under a `public/site/` prefix. No Vite or Tailwind is added to this repo. Because the views use `@vite` in the landing, replace those tags with plain `<link>`/`<script>` tags that point at the hashed built files. If the landing is rebuilt later, the copy is refreshed by re-copying `public/build`.
- Navbar and footer link to pages we are not porting (`/blog`, `/individual/*`, `/business/pos`, `/bnpl`, `/for-business`, `/faq`, `/contact`, `/dangote-ipo`). Each link is removed or pointed at the live marketing domain. No dead links ship.
- Strip anything that posts to landing-only backends (waitlist, contact, BNPL proxy, blog queries).

### A3. `/credit` points at the loan forms
- After a quick-form submit, the success page tells the customer they can track their application and later loans in the portal (`/portal/login`, first-time access with the same email/phone) as well as on the public tracking page.
- Each product card or CTA on `/credit` links to the matching form: `/rexcredit/personal-loan`, `/rexcredit/public-loan`, `/rexcredit/corporate-loan`, and `loans.top-up` and `loans.track` for top-ups and "track my application".
- A "Business loans" section (working capital, LPO, invoice discounting) links to `/portal/register`.

### A4. The POST handlers: served locally, one backend
- The landing's three store controllers are **not** copied. Their routes point at thin controllers here that call the same code `PublicLoanController` already uses to file Personal, Public Sector and Corporate applications into `loan_applications`. No HTTP hop, no static token, no hard-coded company id.
- **Borrower creation (A4a).** Quick-form submits create or reuse a borrower so the customer can log in to the portal later. Reuse means: match on the verified email/phone within the configured company, never create a second borrower, and never overwrite an existing borrower's fields without a match on a verified contact. Whatever the existing code does is moved into the shared filing service so `/loans/*` and `/rexcredit/*` behave identically. Applications carry `borrower_id` from the moment they are filed.
- To avoid two different backends for one product, the shared filing logic is extracted from `PublicLoanController` into a service that both `/loans/*` and `/rexcredit/*` call. The existing email OTP step, throttles (10/min), honeypot and upload limits apply to both.
- **Verify field by field** that the landing forms' names match the field contract `PublicLoanController` validates (documented in the landing's `public-loan-application-api.md`): amount, tenor, BVN, bank details, employer, next of kin, uploads. Remap in the view, not in the service, where they differ.
- Where the landing form calls the email verification, send the user to the existing `loans.verify` step and return them to the originating `/rexcredit/*` page.

### A5. Tests
Quick-form submit creates one borrower for a new email/phone and reuses it for a second submit (no duplicate); the portal first-time access path works for that borrower and for a borrower who already has a credential (normal login). Guest `GET /`, `/credit` and every GET under `/rexcredit` return 200; each POST under `/rexcredit` creates a `loan_applications` row of the right `loan_type` (and rejects unverified, throttled or invalid input); both `/loans/*` and `/rexcredit/*` use the same filing service; no page contains links to unported routes; every CTA on `/credit` resolves to a registered route; staff login now lands on `/home`; `/` is still 200 for a logged-in staff user.

---

## 3. Part B: Customer portal (working capital, LPO, invoice discounting)

### B1. Shape of the port
```
Browser ── /portal/* (session, guard "borrower")
              │
        Portal controllers (ported from rexcredit, same Blade views)
              │   replace ApiClientService HTTP calls
        Loan application services (shared, extracted)
              │
   loan_applications · loan_files · loan_form_schemas · borrowers
   business_applications · business_directors · loans · repayment schedule
              │
   existing BaasGateway for disbursement / repayment / name-enquiry
```
- All portal routes sit under `/portal`, named `portal.*`, in a route file or group of their own. Channel is tagged `web` by the route group (`SetChannelMiddleware`), never by request body.
- `ApiClientService` is **deleted from the port**, not wrapped. If a call has no local equivalent, it is listed in B6 instead of being proxied over HTTP.
- Application logic lives in services (`LoanApplicationService`, `LoanFormService`, `LoanFileService`, `RepaymentQuoteService`), not in the portal controllers. The old `API/V1/BorrowerAuthController` methods are not routed, but anything extracted should leave them delegating to the same services so there is one implementation here.

### B2. Authentication and tenancy
- Session-based login on the existing `borrower` guard (provider `borrowers`). No JWT; this is a web portal.
- Port from rexcredit: register (BVN validation, email OTP, set password/PIN), login, forgot/reset password, 2FA setup/verify/recovery, pre-auth OTP. Honour `borrower_second_factor_enabled`. Device binding is mobile-specific and is **not** applied to the web portal.
- **Quick-form customers have a borrower but may have no credential.** A borrower made by a quick form never chose a password. Portal login needs a **first-time access** path for any borrower with no credential set: enter the email/phone used on the form, confirm by OTP, set a password, then land on "track my loans". It uses the existing OTP verification and the borrower row it finds; it never creates a second borrower. This is the same step older imported borrowers need if they have no credential, so build it once. If the quick-form borrower already comes with credentials (check in phase 0), this step reduces to a normal login.
- **Existing borrowers (23,555) log in normally** with the credential they already have on `borrowers`. Reuse the mobile login's verification rules (confirm in `rexmobileapp` whether it is password or PIN, lockout and failed-attempt handling) rather than inventing new ones. No claim-account step.
- **Registration always creates a new borrower and a new savings account**, in this order, following the reserve/call/finalize rule (the external call is never inside a DB transaction):
  1. Validate BVN (QoreID), check the phone/email/BVN are not already a borrower (BVN is encrypted: look up by phone/email, then compare decrypted BVN). A match, including a borrower a quick form already created, is sent to log in / first-time access / reset password, never silently merged or duplicated.
  2. Verify email/phone by OTP.
  3. Create the `borrowers` row with a reference.
  4. Open the savings account through the same service the app uses elsewhere (`VirtualAccountService` / `BaasPartnerAdapter` -> `BaasGateway::createAccount`). The BaaS-issued account number becomes the `savings` account number, with the unique reference as the idempotency key.
  5. On BaaS timeout or failure, the borrower exists but has no account; the portal shows "account being set up" and a retry job re-runs step 4 with the same reference. Loan disbursement is blocked until an account exists.
  Confirm in `rexmobileapp` which savings product, tier and KYC level new borrowers get, and copy that.
- Tenant: a portal middleware sets the company from config (as the public forms do) before any scoped query. A test must prove that a borrower session reads and writes only that company's rows.
- Staff `auth` and borrower `auth:borrower` must not be interchangeable. Add tests that a borrower session gets 302/403 on admin routes and the reverse.

### B3. Business profile (prerequisite for all three loans)
- Port: business list/create/update, directors, business representative, KYC document upload, profile completion gate.
- Data lives in `business_applications`, `business_directors`, `business_members`, `kyc_documents`. Check how those 388 businesses relate to borrowers before building the "my businesses" list.
- Profile-completion rules gate "Apply" exactly as they do today; read the rules from the code, do not invent new ones.

### B4. The three loan flows
Common to all three (ported from the six `step-*` views each):
1. **Start application** creates a `loan_applications` row (`status` draft, `borrower_id`, `company_id`, `loan_type`, `loan_amount`, `tenor`, `purpose`) and returns the application id. Ids shown in URLs are encoded as the portal does today.
2. **Section save**, one per step, validated against the `LoanFormSchema` for that `loan_type`. Data goes where the mobile logic stores it today (the `data` JSON column and `loan_files`); confirm by reading the `rexmobileapp` version. **No new tables in v1.**
3. **File upload** per field key through `FileUploadService` to private storage; bank statements are also parsed by the existing `BankStatementExtractionService` like the mobile path.
4. **Repayment calculator** (`calculate-repayment`) uses the local loan product and schedule code (the same code the back office uses), not a re-implementation.
5. **Submit** moves the application to the status the back office queue already expects, so it appears in the existing loan-application screens, credit memo, Credit AI and approval chain with no staff-side change.

Per product:

| Product | `loan_type` key | Specific sections | Extra rules |
|---|---|---|---|
| Working capital | `working_capital` | financial_info, guarantees (personal and corporate), board_resolution_letter | Statement-driven analysis already handled by bank statement extraction |
| LPO finance | `contract_financing` (A1) | contract_details, financial_info, guarantees, collateral | Supplier/beneficiary account verified by name enquiry before submit |
| Invoice discounting | `invoice_discounting` | contract_details, financial_info, guarantees, domiciliation_letter | Debtor/invoice details captured; repayment comes from the debtor, so v1 captures and verifies but does not auto-collect from the debtor |

**Seed data:** the three `loan_form_schemas` rows (and any `loan_products` rows they map to) via a data-only migration or a seeder, copied from a database that has them. Tests already replay `*_seed_*` migrations, so a seed migration is the right shape. Schemas are the source of truth for field names; do not hand-write validation rules beside them.

### B5. After submission (reuse, do not rebuild)
- **My loans / loan detail / schedule / PDF / export**: ported views, reading `loans`, repayment schedule and `loan_account_transactions` directly.
- **Staff side**: confirm the existing application list, detail page, memo, Credit AI and approvals render the three new `loan_type` values and their `data` sections. Expect small display changes only.
- **Offer, approval, disbursement**: unchanged back-office flow. Disbursement uses the BaaS path from commit 28014194. The portal only shows status and the offer.
- **Repayment** (`make-repayment`): the portal shows the amount due and triggers the repayment that the loan-lifecycle work already supports (VA debit through BaaS, or manual collection). It must call the existing repayment service, never write balance changes itself (GL posting rule).
- **Name enquiry** (`name-inquiry`): thin wrapper over the existing BaaS name-enquiry. `BaasGateway::nameEnquiry()` already exists.

### B6. Explicitly out of scope for this port
Cards, fixed deposit, target savings, bills payment, offers/IPO, terminals, international transfer, cash deposit, investments (guest), general transfers, invoice generation tool. Their routes, views and controllers are not copied. Anything in the ported views that links to them is removed from the navigation.

### B7. Running it locally
- One `.env` profile for local: `DB_DATABASE=rexcore_credit`, `APP_URL` matching how you serve it, mail on `log`, queue `sync`, a fake or sandbox SMS/OTP sender, QoreID in sandbox or faked, `BaasGateway` bound to the fake gateway.
- A local-only seeder (guarded by `app()->environment('local')`) creating one test borrower with a verified business, so the whole apply flow can be walked without real BVN or KYC calls.
- Document the exact URLs: website `/`, staff `/login`, portal `/portal/login`.
- Uploads use the local private disk locally; confirm what `FileUploadService` uses in production before choosing defaults.

---

## 4. Phases

| Phase | Deliverable | Done when |
|---|---|---|
| 0. Prepare | Diff of `rexmobileapp` vs local `BorrowerAuthController` (list what to port); confirm `rexmobileapp` login and registration rules; check route-name clashes | Port checklist written into this file |
| 1. Website | Part A | A5 tests pass; pages render locally |
| 2. Portal foundation | `/portal` group, tenant middleware, borrower login (existing borrowers), registration with BaaS account creation, layout, nav | Existing borrower can log in; new borrower registers and gets a BaaS-backed savings account; isolation tests pass |
| 3. Business profile | B3 | Profile completion gates "Apply" |
| 4. Schemas and one product end to end | Seed schemas; working capital full flow | An application appears in the staff queue with all sections and files |
| 5. LPO and invoice discounting | Remaining two flows, name enquiry | Same acceptance as phase 4 for each |
| 6. Loans area | List, detail, schedule, repayment | Repayment via the existing service passes `AssertsLedgerInvariants` |
| 7. Hardening | Throttles, CAPTCHA/honeypot on registration, upload limits, audit trail, copy cleanup | Security checklist in section 6 is green |

Phases 1 and 2 are independent and can run in parallel.

---

## 5. Test plan (follows CLAUDE.md conventions)
- `RefreshesTestDatabase`, data built with `Tests\Support\Tenant`, `Http::fake()` for QoreID/SMS/BaaS (stray requests are blocked in tests).
- Feature tests: each section save (valid and invalid), file uploads, submit, resume a draft, ownership (a borrower cannot read or edit another borrower's application, business or file).
- Staff-side regression: new `loan_type` values render in the existing application detail and queue.
- Money: disbursement and portal-triggered repayment run through `AssertsLedgerInvariants` (balanced batches, trial balance, control GL parity, statement reconciliation).
- New tests that fail on this branch today must not be added to `tests/baseline-failures.txt`.

---

## 6. Security checklist
- Throttle register/login/OTP; honeypot or CAPTCHA on registration.
- IDs in URLs are never trusted: every load is scoped to the logged-in borrower.
- Uploads: type and size allow-list, private disk, signed or authorised download only.
- BVN/NIN/DOB never logged or echoed; looked up by phone/email first (encrypted columns).
- Borrower and staff sessions cannot cross (tested both ways).
- No `X-Company-ID` header from the browser decides the tenant; config does.

---

## 7. Decisions and assumptions

Resolved:

| # | Decision |
|---|---|
| D1 | Landing nav links to unported pages: removed or pointed at the live marketing domain (still to choose per link when the views are copied). |
| D2 | Copy the landing's built Tailwind/Vite output. No Vite or Tailwind toolchain here. |
| D3 | `rexmobileapp` is the source of truth for loan logic. |
| D4 | The `/rexcredit/*` URLs are ported as given; their POSTs are served locally by the shared filing service (A4). |
| D5 | Staff dashboard moves to `/home`. |
| D7 | Quick forms create a borrower automatically; portal login (first-time access) lets those customers track loans later. Needs verifying in the code (see section 1). |
| D6 | Registration creates a new borrower and savings account through `BaasGateway`; existing borrowers log in normally. |
| A1 | LPO is the `contract_financing` flow. |

Still open (small, can be settled during phase 0):
- Which savings product, tier and KYC level new borrowers get on registration (copy from `rexmobileapp`).
- Whether `/rexcredit/business` and `/rexcredit/personal` stay as static marketing pages or are folded into `/credit`.
- A3: the three flows write only to existing tables in v1.

## 8. Risks
- **Divergent copies of the loan logic** (this repo vs `rexmobileapp`) are the biggest correctness risk. Mitigate with the phase-0 diff and a single set of services.
- **Tenant scoping on a borrower session** silently returns empty results rather than failing. Mitigate with the middleware plus isolation tests before any feature work.
- **Empty `loan_form_schemas`**: nothing renders until seeded; seed in phase 4 first.
- **Moving `/`** breaks any bookmark, redirect or test that assumed it was the staff dashboard.
- **Duplicate people**: 23,555 existing borrowers mean registration must detect an existing phone/email/BVN and refuse, not create.
- **Quick-form borrower without a way in**: a borrower exists but cannot log in until first-time access is built. Mitigate with the first-time access path (B2) and a test for it.
- **Half-registered users**: BaaS account creation can fail after the borrower row exists. The retry job and the disbursement block (B2) cover it; test the failure path with the fake gateway.
- **Stale landing build**: copying built assets means they only change when re-copied.


---

## What was built

- **Website**: `/`, `/credit`, `/rexcredit/{business,personal,personal-loan,public-loan,corporate-loan}`. Staff dashboard moved to `/home`. Nav links to staff login and the portal. The AJAX forms keep their JSON contract; POSTs go through `RexcreditFormController` into the shared `LoanApplicationFiler`.
- **Borrower creation on quick forms**: the code did not do this; it now does (match by verified email, phone or BVN hash; never overwrite).
- **Portal** (`/portal`): login (email or phone), registration with emailed code, BVN check and a Rex Channels wallet at Tier 1, forgot password / first-time access, dashboard, profile with Tier 2 (automatic) and Tier 3 (staff-approved request), business profiles with documents and directors and a business wallet, the three business loan applications, loan list/detail/schedule and "pay now".
- **Deviations from the plan**: field remapping for the `/rexcredit` forms is done in the controller, not the views; `email:rfc,dns` was relaxed to `email` (the email is verified by code anyway); first-time access does not open a wallet (BVN verification does); portal views are new Tailwind pages, not copies of the old portal's views.
- **Fixed on the way**: `CompanyScope` recursion on session restore; `BusinessAccountService` case mismatch between the lowercase `business_type` enum and the Title Case checklist keys; the test schema lacked `bvn_hash`/`nin_hash` (guarded migration added).
- **Added afterwards**: card payment and bank auto-debit as ways to fund the repayment wallet (see CLAUDE.md). The live Remita client is still to write.
- **Left for later**: invoice-discounting debtor accounts, business members, e-signed offer letters, a CAPTCHA on registration.
- **Review before going live**: interest (5% a month) and limits on the three new loan products, and their GL mapping.

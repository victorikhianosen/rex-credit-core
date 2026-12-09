# Product Requirements Document (PRD)
## System: Loan/Savings/Banking Platform (RexBank)

Audience: Engineering
Scope: Entire system, inferred from sidebar navigation, controllers, and jobs.
Format: User stories, workflows, acceptance criteria only (no UI specs, no non-functional requirements).

---

## 1) Authentication & Access Control
### Scope (Current Pages)
- `/login`, `/logout`, `/first_time`, `/home/change_password`
- Auth-protected app routes under `auth` + `profile` middleware
- Role-driven sidebar/menu visibility from `resources/views/partials/aside.blade.php`

### Current Features
- Staff and company users authenticate through the web login flow.
- First-time profile completion is enforced before full app access.
- Sidebar menus are rendered conditionally by staff role/role name patterns.
- Password change enforces complexity (length, uppercase, lowercase, digit, special character).

### Workflows
- User logs in -> middleware validates session/profile state -> permitted pages load.
- User attempts restricted action -> route/controller permission checks block unauthorized access.
- User changes password -> current password validated -> new password persisted.

### Acceptance Criteria
- Unauthenticated users are redirected to `/login`.
- Role-restricted pages/actions are hidden in menu and blocked server-side when accessed directly.
- Password update fails on invalid current password or weak new password.

---

## 2) Dashboard (Home)
### Scope (Current Pages)
- `/home/home_branch`, `/charts/getLoanData`

### Current Features
- Dashboard shows core company metrics: loan applications (total/approved/in-progress), disbursed loan count, and total disbursed amount.
- Metrics are cached per company for 10 minutes.
- Loan chart endpoint returns 12-month trend series for released, collected, due, and outstanding values.

### Workflows
- User opens dashboard -> cached aggregates load -> cards/charts render.
- Chart widgets call `/charts/getLoanData` to fetch month-by-month values.

### Acceptance Criteria
- Dashboard numbers are scoped to the authenticated user company.
- Cached values refresh automatically after cache TTL.
- Chart endpoint returns empty arrays safely when company context is missing.

---

## 3) Loan Applications
### Scope (Current Pages)
- `/borrowers/view_applications`, `/loan-applications`, `/loan-topup`, `/borrowers/loan_application`
- `/credit-assessment-memo/{loanApplicationId}`, `/admin/credit-rules/{loanApplicationId}`

### Current Features
- Application listing supports status-focused views: default pipeline, processing, rejected, disbursed.
- Sales/loan officers can start applications and top-up requests.
- Processing queue behavior uses `in_charge` and role/department-based filtering.
- Credit assessment and memo pages are available per application.

### Workflows
- Start application/top-up -> submit borrower/employment/loan details -> record enters processing flow.
- Review queue -> open application -> update status/assignment -> progress to approval/rejection.
- Approved applications can proceed into booked loans.

### Acceptance Criteria
- Status filters map to real application states (`pending`, `in_progress`, `update_required`, `approved`, `rejected`).
- Sales/loan officer users only see their scoped records where configured.
- Application list supports search by name, phone, email, employer, and date.

---

## 4) Customers & Borrowers
### Scope (Current Pages)
- `/borrowers/view_borrowers_branch`, `/borrowers/add_borrower`
- `/borrowers/groups/view_borrowers_groups_branch`, `/borrowers/groups/add_borrowers_group`, `/borrowers/groups/view_group_details`
- `/savings/view_savings_borrower`

### Current Features
- Customer records support individual and business context.
- Borrower list supports server-side search/filter/pagination.
- Group management supports create/edit, leader assignment, member assignment, and group deletion.
- Borrower profile flows link to savings and loan views.

### Workflows
- Create borrower -> submit KYC/contact/identity fields -> borrower appears in list.
- Create group -> define metadata + members -> group and members saved.
- Open borrower -> view linked savings and related activity.

### Acceptance Criteria
- Group creation enforces required group name/member list.
- Duplicate/invalid member assignment is blocked with validation error.
- Borrower list APIs return paginated DataTables-compatible payloads.

---

## 5) Savings Accounts
### Scope (Current Pages)
- `/savings/view_savings_branch`, `/savings/add_savings_account_branch`, `/savings/view_savings_account`
- `/savings/search_savings`, `/savings/close_savings`, `/savings/delete_savings`
- `/savings/view_savings_product`, `/savings/add_savings_product`
- `/savings_transactions/view_savings_transactions_branch`, `/savings_transactions/add_transaction`
- `/savings/generate_savings_statement`, `/savings/download_savings_statement`

### Current Features
- Savings account creation supports both individual and business-linked accounts.
- Savings product configuration supports interest/minimum balance settings.
- Transaction history, single transaction posting, approvals, and account-level views are available.
- Statement generation supports PDF/CSV/print modes with date/type/staff filters.
- Receipt PDF and transaction-to-journal-entry trace view are available.

### Workflows
- Create savings account -> validate borrower/business + product -> account saved.
- Post transaction -> journal/ledger entries generated via savings ledger flow.
- Generate statement -> select account/date filters -> export PDF/CSV.

### Acceptance Criteria
- Required fields (`account_type`, borrower/business, product, account number) are validated.
- Savings account list and account details are scoped by company/branch.
- Statement output reflects selected date and filter criteria.

---

## 6) Loans
### Scope (Current Pages)
- `/loans/view_loans_branch`, `/loans/add_loan`, `/loans/view_loan_details`, `/loans/statement`
- `/loans/due_loans`, `/loans/missed_repayments`, `/loans/arrears_loans`, `/loans/view_loans_past_maturity_date_branch`
- `/loans/loan_calculator`, `/loans/close`, `/loans/{loan}/close`
- Loan detail tabs: schedules, repayments, terms, comments, files, pending dues, collateral, penalty settings
- `/guarantors/view_guarantors_branch`

### Current Features
- Loan booking supports new, edit (with safeguards), and copy-like flows.
- Loan products and fees are applied during booking; schedules are generated and persisted.
- Loan files/comments/collateral are managed from loan detail tabs.
- Due/missed/arrears/past-maturity views are available.
- Bulk loan close supports selected records and CSV-driven closure job.

### Workflows
- Add loan -> validate borrower/product/terms -> generate schedule -> post disbursement and related entries.
- Open loan details -> inspect tabs -> upload files/add comments/manage collateral.
- Close loan(s) -> submit fees/default interest -> background closure processing.

### Acceptance Criteria
- Loan cannot be newly booked without a linked savings account for the borrower.
- Editing is blocked when approved repayments already exist.
- Closure updates balances/status and surfaces success/failure feedback.

---

## 7) Repayments
### Scope (Current Pages)
- `/repayments/view_repayments_branch`, `/repayments/add_repayment/{loan}`
- `/repayments/approve_repayments_branch`, bulk approve/delete endpoints
- `/repayments/add_bulk_repayments_csv`, `/repayments/add_loan_repayments_csv`
- `/repayments/{loan}/paystack-link`, `/webhooks/paystack`

### Current Features
- Manual repayment posting supports partial and full repayment paths.
- Repayment approval queue supports single and bulk approval/deletion.
- Bulk CSV repayment import supports async processing jobs.
- Deposit CSV flow supports file hash deduplication and processed-report generation.
- Paystack payment link + webhook flow is implemented for repayment collection.

### Workflows
- Manual repayment -> validate schedule/savings/GL mapping -> post savings + loan + journal entries -> update schedule/loan state.
- Bulk upload -> validate file -> process rows -> create repayments or deposit credits.
- Approve pending repayments -> status moves to approved.

### Acceptance Criteria
- Repayment amounts must satisfy rule checks (for example interest-first constraints in manual flow).
- Invalid CSV input returns clear validation/error messaging.
- Processed deposits can produce downloadable success/error report files.

---

## 8) Collection Sheets
### Scope (Current Pages)
- `/collection_sheets/manage_daily_collection_sheet`
- `/view_collection_sheet_template`
- `/collection_sheets/edit_collection_sheet/{loanId}`
- `loan-collection-sheet` export/print endpoints

### Current Features
- Daily, missed-repayment, and past-maturity collection views are supported.
- Collection templates support dynamic column selection and output to print/PDF/CSV/Excel.
- Sheet data supports filters by date range, collector, group, and product.
- Schedule-level sheet editing updates repayment dates/amount fields.

### Workflows
- Choose sheet type -> apply filters -> render collection rows.
- Export/print selected view.
- Edit sheet entries -> save schedule updates.

### Acceptance Criteria
- Empty result sets are handled with a user-facing "No records found" validation message.
- Exported rows reflect selected columns and current filter scope.
- Schedule edit validates row arrays and date formats.

---

## 9) Calendar
### Scope (Current Pages)
- `/calendar/view_calendar`, `/events`, `/calendar/add_event`

### Current Features
- Calendar page displays event data feed.
- Event creation form supports GET/POST submission flow.
- Calendar module includes email-account configuration page for related operations.

### Workflows
- Open calendar -> fetch events -> render by date.
- Add event -> submit form -> event becomes visible in feed.

### Acceptance Criteria
- Event endpoint returns data consumable by calendar UI.
- Event creation validates required payload before persistence.

---

## 10) Expenses
### Scope (Current Pages)
- `/expenses/view_expenses_branch`, `/expenses/add_expense`, `/expenses/add_bulk_expenses_csv`
- `/admin/view_expense_types`, `/admin/add_expense_type`

### Current Features
- Expense entries can be created and listed by branch/company.
- Expense types can be created, updated, and deleted.
- Bulk expense CSV upload page exists for migration/import workflows.

### Workflows
- Maintain expense types -> add/update/delete.
- Add expense -> assign type/amount/context -> save.
- Bulk import -> upload file -> process results.

### Acceptance Criteria
- Expense pages enforce authenticated company context.
- Expense type CRUD validates required fields.

---

## 11) Treasury Bills
### Scope (Current Pages)
- Resource routes for `/treasury_bills`, including create/store/index/show/edit/update/destroy
- `/treasury_bills/{id}/redeem`

### Current Features
- Treasury bill records are managed through standard CRUD pages.
- Redemption endpoint allows maturity/early redemption action capture.

### Workflows
- Create T-bill -> save instrument details.
- View portfolio -> open record -> redeem when required.

### Acceptance Criteria
- T-bill records persist with rate/amount/date fields required by the form.
- Redeem action targets an existing bill record and updates status/state accordingly.

---

## 12) Target Savings
### Scope (Current Pages)
- `/target-savings`, `/target-savings/add`, `/target-savings/{id}`
- Delete endpoint and resource routes

### Current Features
- Target savings plans support create, list, view, edit/update, and delete.
- Branch/company scoping applies to plan visibility and actions.

### Workflows
- Create target savings plan -> set amount/dates/rules -> save.
- Monitor plans in list/detail views.

### Acceptance Criteria
- Target savings form validates required plan inputs.
- List and detail pages show only records in authorized scope.

---

## 13) Fixed Deposit
### Scope (Current Pages)
- `/fixed-deposits`, `/fixed-deposits/add`, `/fixed-deposits/{id}`
- `/liquidate-fixed-deposits/{id}`
- `/fixed-deposits/bulk_upload_csv`

### Current Features
- Fixed deposit records support create/list/detail + resource actions.
- Liquidation endpoint supports premature/normal closure flow.
- Bulk upload route is available for migration/import use cases.

### Workflows
- Book deposit -> save amount/rate/tenure -> monitor in index.
- Liquidate when required -> update state and balances.

### Acceptance Criteria
- FD creation enforces required data.
- Liquidation action validates target record and returns user feedback.

---

## 14) Placement
### Scope (Current Pages)
- `/placement`, `/placement/add`, `/placement/{id}`
- Placement resource routes + bulk upload entry route

### Current Features
- Placement records support create/list/detail/edit/update/delete.
- Placement pages track principal/rate/tenure/maturity style fields.

### Workflows
- Create placement -> save -> monitor in listing.
- Open placement detail for maturity and status follow-up.

### Acceptance Criteria
- Placement records persist with complete required details.
- Listing and details remain scoped by company context.

---

## 15) Bills Payment Providers
### Scope (Current Pages)
- `/bill-providers`, `/bill-providers/create`, `/bill-providers/destroy`
- `/bills_providers/{id}/fund`

### Current Features
- Bill providers can be listed, created/edited (same create route), removed, and funded.
- Provider configuration supports operational setup for bill services.

### Workflows
- Add/edit provider -> save.
- Fund provider wallet/balance via dedicated action.

### Acceptance Criteria
- Provider create/update validates core provider fields.
- Fund action is tied to an existing provider record.

---

## 16) Asset Management
### Scope (Current Pages)
- `/fixed-assets` resource pages
- `/fixed-assets/import`, `/fixed-assets/{asset}/dispose`

### Current Features
- Fixed assets support full CRUD management.
- Import flow supports bulk onboarding.
- Disposal action supports asset lifecycle closure.

### Workflows
- Create/import asset -> track in list -> open detail -> update/dispose.

### Acceptance Criteria
- Asset records require valid acquisition/value metadata.
- Disposal updates status and keeps asset record auditable in history.

---

## 17) Accounting (Statements, COA, Ledger)
### Scope (Current Pages)
- Statements: `/accounting/view_cash_flow_branch`, `/accounting/view_profit_loss_branch`, `/accounting/balance_sheet`, `/accounting/trial_balance`
- COA: `/accounting/dea/chart_of_account/*`
- Ledger: `/accounting/dea/ledger/view_general_ledger_summary`, `/accounting/dea/ledger/account_ledger/view_ledger_for_account`
- Reconciliation and entries detail pages

### Current Features
- Financial statements are available with branch/date filtering.
- Chart of accounts supports add/edit/delete/bulk import/search.
- General ledger summary and account ledger drill-down are supported.
- Reconciliation pages provide categorized entry-level inspection.

### Workflows
- Select report/date scope -> generate statement.
- Maintain COA -> apply to posting flows.
- Investigate ledger entries -> open reconciliation details.

### Acceptance Criteria
- Trial balance and statement pages return data for selected scope without cross-company leakage.
- COA changes are reflected in posting/accounting forms.

---

## 18) Posting Management (Journals and Batch Posting)
### Scope (Current Pages)
- `/posting/gl_posting`, `/posting/batch_customer_posting`, `/posting/batch_upload_posting`
- Batch approval endpoints `/posting/{batchRef}/approve|reject`
- Manual journal pages under `/accounting/dea/journal/manual_journal/*`

### Current Features
- GL-to-GL posting form for direct transfers.
- Batch customer posting and file-based batch upload flows.
- Maker-checker style batch approval/rejection endpoints.
- Manual journal creation and journal listing/search/delete pages.

### Workflows
- Create posting/journal -> validate -> save.
- Upload batch -> review -> approve or reject.

### Acceptance Criteria
- Posting and journal routes persist balanced entries through accounting services.
- Batch actions return deterministic success/error responses.

---

## 19) Reports (Operations and Management)
### Scope (Current Pages)
- `/reports/balance_due_report`, `/reports/view_collections_report_branch`, `/reports/collector_report`
- `/reports/disbursement_report`, `/reports/fees_report`, `/reports/monthly_report`
- `/reports/outstanding_report`, `/reports/at_a_glance`, `/reports/portfolio_at_risk`, `/reports/all_entries`
- `/report/export`, `/reports/available-columns`

### Current Features
- Operational reports support borrower/loan/officer/product-focused views.
- Monthly and outstanding reports compute balances from schedules/repayments/loan values.
- Portfolio at risk report supports configurable PAR day windows.
- Generic report export supports preview, print (PDF), Excel, and CSV with dynamic columns.

### Workflows
- Select report and filters -> render report table.
- Export selected columns -> preview/print/download.

### Acceptance Criteria
- Report output follows selected date/filter scope.
- Empty report sets return controlled user feedback.
- Exported files match selected columns and report type.

---

## 20) Reports (Customer, Accounts, Regulatory)
### Scope (Current Pages)
- `/reports/individual_customers`, `/reports/corporate_customers`
- `/reports/accounts`, `/reports/fixed-deposits`, `/reports/callover`, `/reports/icad`
- `/reports/disbursed_loans_report`, `/reports/par_report`
- Associated `/data` endpoints for DataTables

### Current Features
- Individual/corporate customer reports with date-range filters.
- Accounts report supports as-of-date balances and borrower filter.
- Callover report lists journal entries with role-based scope (manager vs non-manager).
- ICAD, disbursed loans, and PAR reports are available with structured exports.

### Workflows
- Open report page -> query data endpoint with filters -> render table/export.

### Acceptance Criteria
- Data endpoints return valid DataTables payloads.
- Accounts report resolves balances using savings daily balance snapshot logic for as-of date.
- PAR/disbursed report data respects company scope and selected date filters.

---

## 21) Business and Branch Management
### Scope (Current Pages)
- `/admin/change_branch`, `/change-branch`, `/admin/view_branches`, `/admin/add_branch`, `/admin/manage_company`
- `/admin/branch_status/{branch_id}/{status}`
- `/businesses`, `/businesses/{id}`, `/businesses/{id}/savings|terminals|transactions|reassign-savings`
- `/terminals`, `/terminals/assign`, `/terminals/*/transactions`

### Current Features
- Branch switching and branch setup/maintenance are supported.
- Company settings and branch open/close status controls are available.
- Business (merchant) management includes details, remarks, savings, terminal association, and transaction views.
- Terminal management supports CRUD and assignment workflows.

### Workflows
- Manage branch/company metadata and active branch context.
- Manage businesses and assign/reassign linked accounts/terminals.

### Acceptance Criteria
- Branch/company actions are restricted to authorized users.
- Business and terminal operations validate referenced entities before save.

---

## 22) Admin Configuration and Controls
### Scope (Current Pages)
- Loan setup: `/view_loan_products`, `/add_loan_products`, `/admin/add_loan_fees`, `/admin/view_loan_fees`
- Savings setup: `/savings/view_savings_product`, `/savings/add_savings_product`
- Rules/config: `/admin/credit-rules/*`, `/admin/gl-mapping`, `/admin/apikeys`, `/admin/add_custom_field`, `/admin/view_custom_fields`
- Platform config: `/admin/payment-gateways`, `/admin/content`, `/admin/notifications`

### Current Features
- Loan product/fee setup includes GL mapping fields and repayment/interest configurations.
- Savings products can be configured and maintained.
- Credit rules and GL mapping controls support underwriting and accounting mapping.
- Custom fields are managed and reorderable.
- Admin content and broadcast notifications are managed from dedicated pages.

### Workflows
- Configure products/rules/mappings -> save -> use in new operational flows.
- Manage custom fields and content -> publish changes.

### Acceptance Criteria
- Product and mapping forms validate required fields.
- Changes apply to subsequent transactions and listings.

---

## 23) Data Import and Migration
### Scope (Current Pages)
- Borrower migration: `/admin/bulk_upload_csv`, result page `/bulk-upload/result/{filename}`
- Loan migration: `/loans/add_bulk_loans_csv`, `/loans/add_bulk_loan_schedule_csv`, `/loans/mark_loans_repayment_csv`
- Savings migration: `/savings/add_bulk_savings_csv`, `/savings/bulk_import_savings_transactions`, `/savings_transactions/add_bulk_transactions_csv`
- Fixed deposit migration: `/fixed-deposits/bulk_upload_csv`
- Accounting opening balances: `/admin/opening_balances`, `/admin/upload_opening_balances`

### Current Features
- Import pages exist for major domain entities and transaction history.
- Upload flows provide row-level validation/processing feedback and background processing where applicable.
- Bulk compare/reconciliation helper tools are present for posting files.

### Workflows
- Upload file -> validate format/headers -> process records -> show success/errors.

### Acceptance Criteria
- Invalid rows are rejected/skipped with actionable feedback.
- Valid rows are imported into company-scoped data sets.

---

## 24) Background Jobs and End-of-Day Operations
### Scope (Current Pages/Routes)
- Business day controls: `/admin/open-business`, `/admin/close-business`, `/admin/rollback-business`
- EOD and cron routes: `/cron/process-interest`, `/cron/post-interest`, `/run-eod`, `/cron/daily-db-backup`
- Admin utility: `/admin/recompute_savings_balances`

### Current Features
- Closing business day dispatches `EndOfDayJob` and marks business closed.
- Opening business day toggles business status back to open.
- Rollback flow lists backup archives and dispatches rollback job for selected backup.
- Savings balance recompute dispatches `RecomputeSavingsBalancesJob` per account (optional from-date).
- Monthly savings interest posting job (`PostSavingsInterestJob`) processes pending accruals and WHT logic.

### Workflows
- Close day -> EOD job runs.
- If needed, rollback -> choose backup -> run background rollback job.
- Recompute balances -> dispatch jobs across savings accounts.

### Acceptance Criteria
- Business open/close state updates are persisted on company record.
- Rollback only accepts valid backup file selections.
- Recompute dispatch reports total accounts queued.

---

## 25) System Utilities and Admin Operations
### Scope (Current Pages)
- `/admin/log-viewer` and clear-log endpoint
- `/admin/controller-catalog`
- `/admin/compare-posting`, saved comparison pages
- Export utilities: `/export/customers`, `/export/par_report`, `/export/export_fixed_deposit`

### Current Features
- Log viewer supports operational troubleshooting and log clearing.
- Controller catalog scans controllers, methods, and route mappings for diagnostics.
- Posting comparison tool parses two files, compares mapped postings, and allows tagged snapshot save.
- Export utility endpoints generate downloadable operational datasets.

### Workflows
- Open utility page -> execute diagnostic/export operation -> download or inspect output.

### Acceptance Criteria
- Utility pages load only for authenticated authorized users.
- Saved posting comparisons persist in app storage with metadata (tag/timestamp).

---

## 26) Placement and Fixed-Income Controls (Deep Acceptance)
### Scope (Current Pages)
- Placement: `/placement`, `/placement/add`, `/placement/{id}`
- Fixed deposits: `/fixed-deposits`, `/fixed-deposits/add`, `/fixed-deposits/{id}`, liquidation route
- Treasury bills: `/treasury_bills`, redeem route

### Current Features
- All fixed-income modules support create/list/detail and lifecycle actions (redeem/liquidate where implemented).
- Bulk upload entry points exist for placement/fixed deposit migration.

### Workflows
- Book instrument -> monitor active portfolio -> execute maturity/closure action.

### Acceptance Criteria
- Instrument lifecycle actions target valid records and enforce form validation.
- Portfolio listings remain consistent with creation and maturity updates.

---

## 27) Savings Snapshot and As-Of Reporting Rules
### Scope (Current Pages/Jobs)
- `/reports/accounts` + `/reports/accounts/data`
- Savings daily balance recompute endpoint `/admin/recompute_savings_balances`
- Savings interest posting job `PostSavingsInterestJob`

### Current Features
- Accounts report resolves as-of ledger/available balances from `savings_daily_balances` using latest `balance_date <= as_of_date`.
- If snapshot is missing for an account on/before selected date, balance defaults to `0` for as-of output.
- Default as-of date is company business date when user does not supply one.
- Recompute job supports rebuilding daily balances across accounts.

### Workflows
- User opens accounts report with end date -> data endpoint resolves per-account snapshot row -> totals computed.
- Admin runs recompute -> background jobs rebuild/repair snapshot history.

### Acceptance Criteria
- Accounts report page and export/data endpoint use the same as-of resolution rule.
- Missing snapshot rows do not fall back to current live balance for as-of mode.
- Total ledger balance returned with report metadata matches summed as-of account balances.

---
End of PRD

---

## Appendix A) Page‑Level Requirements (from sidebar routes)
Note: Each page includes standard table behaviors unless otherwise stated: pagination, search, column sorting, CSV/Excel export, and branch/company scoping.

### Dashboard
**/home/home_branch**  
User stories
- As a staff user, I want branch metrics (applications, loans, disbursements) so I can track daily performance.
Workflows
- Open dashboard → metrics load from cached aggregates.
Acceptance criteria
- Metrics are scoped to the active company/branch.
- Caching refreshes within the configured interval.

### Merchants & Terminals
**/businesses**  
Actions
- View list, filter by name/branch, open details, edit, deactivate/activate.
Acceptance criteria
- Merchant status changes are audited.

**/terminals**  
Actions
- View terminals, assign to merchant, activate/deactivate.
Acceptance criteria
- Terminal assignment validates merchant existence.

### Loan Applications
**/borrowers/view_applications** (+ ?type=processing/rejected/disbursed)  
Actions
- Filter by status, search by borrower/account, open application, update status.
Acceptance criteria
- Status filters map to application status values.

**/loan-applications**  
Actions
- Start new application, save draft, submit for processing.
Acceptance criteria
- Required fields enforced; draft does not disburse.

**/loan-topup**  
Actions
- Select existing loan, compute top‑up amount, submit top‑up request.
Acceptance criteria
- Top‑up references original loan and uses its product rules.

### Customers
**/borrowers/view_borrowers_branch**  
Actions
- View customers, filter/search, open profile, view linked loans/savings, edit details.
Acceptance criteria
- Profile shows current balances and statuses.

**/borrowers/add_borrower**  
Actions
- Create customer, attach KYC/IDs, assign branch.
Acceptance criteria
- Unique identifiers enforced (BVN/NIN where applicable).

**/borrowers/groups/view_borrowers_groups_branch**  
Actions
- View groups, open group members.
Acceptance criteria
- Group member list is consistent with customer assignments.

**/borrowers/groups/add_borrowers_group**  
Actions
- Create group, assign members, set group attributes.
Acceptance criteria
- Group creation validates required fields.

### Loans
**/loans/view_loans_branch**  
Actions
- View loans, filter by status/date, open loan, view schedule/repayments.
Acceptance criteria
- Loan list shows current principal/interest/outstanding.

**/loans/add_loan**  
Actions
- Create loan, select product, set terms, approve/disburse.
Acceptance criteria
- Product rules validate rates, tenure, repayment cycle.

**/loans/due_loans**  
Actions
- View loans due within period, filter by date/branch.
Acceptance criteria
- Due list matches schedule due dates.

**/loans/missed_repayments**  
Actions
- View missed repayments, filter by date, trigger follow‑up.
Acceptance criteria
- Missed list equals overdue schedules with no payment.

**/loans/arrears_loans**  
Actions
- View arrears, filter by aging bucket.
Acceptance criteria
- Arrears calculation consistent with business date.

**/loans/view_loans_past_maturity_date_branch**  
Actions
- View loans past maturity, export list.
Acceptance criteria
- Past maturity is computed from maturity_date < business date.

**/loans/loan_calculator**  
Actions
- Enter loan amount/rate/tenure → show repayment schedule preview.
Acceptance criteria
- Calculations match product rules.

**/loans/close**  
Actions
- Select multiple loans → close in bulk with reason.
Acceptance criteria
- Closing updates status and prevents further postings.

**/guarantors/view_guarantors_branch**  
Actions
- View guarantors, link to loans, edit details.
Acceptance criteria
- Guarantor links are validated against loan IDs.

### Repayments
**/repayments/view_repayments_branch**  
Actions
- View repayments, filter by date/branch, open details.
Acceptance criteria
- Repayment totals reconcile with ledger postings.

**/repayments/add_bulk_repayments_csv**  
Actions
- Upload CSV, validate rows, preview errors, post valid rows.
Acceptance criteria
- Invalid rows are skipped with line‑level errors.

**/repayments/add_loan_repayments_csv**  
Actions
- Upload deposit repayments, validate, post to loans.
Acceptance criteria
- Deposit repayments map to correct loan accounts.

**/repayments/approve_repayments_branch**  
Actions
- View pending repayments, approve/reject with reason.
Acceptance criteria
- Approval updates balances and schedules atomically.

### Calendar
**/calendar/view_calendar**  
Actions
- View repayment and operational events by date.
Acceptance criteria
- Events match schedules and business date.

### Collection Sheets
**/collection_sheets/manage_daily_collection_sheet?view_daily_collection=1**  
Actions
- View daily collections, record actions/notes, export.
Acceptance criteria
- Items align with today’s due schedules.

**/collection_sheets/manage_daily_collection_sheet?view_missed_repayments_sheet=1**  
Actions
- View missed repayments, assign follow‑ups.
Acceptance criteria
- Missed set equals overdue and unpaid schedules.

**/collection_sheets/manage_daily_collection_sheet?view_past_maturity_date=1**  
Actions
- View past‑maturity loans, export list.
Acceptance criteria
- Matches maturity date logic.

### Savings
**/savings/view_savings_branch**  
Actions
- View savings accounts, filter, open account, view transactions.
Acceptance criteria
- Balances match ledger and snapshots.

**/savings/add_savings_account_branch**  
Actions
- Create savings account, assign borrower/product, set opening balance (if allowed).
Acceptance criteria
- Opening balance creates corresponding ledger entries.

**/savings/savings_charts**  
Actions
- View savings trends by date/product/branch.
Acceptance criteria
- Charts match underlying transactions.

**/savings/savings_report**  
Actions
- Report on savings balances and activity; export.
Acceptance criteria
- Totals reconcile with ledger.

**/savings/savings_products_report**  
Actions
- Report by product, count accounts, totals.
Acceptance criteria
- Product totals match account list.

**/savings/savings_fee_report**  
Actions
- Report fee income by product/type.
Acceptance criteria
- Fee totals match posted fees.

**/savings/cash_source/view_cash_sources**  
Actions
- View/add/edit cash sources.
Acceptance criteria
- Cash source usage appears in transactions.

### Expenses
**/expenses/view_expenses_branch**  
Actions
- View expenses, filter, export.
Acceptance criteria
- Totals reconcile with GL.

**/expenses/add_expense**  
Actions
- Create expense with category and GL mapping.
Acceptance criteria
- Posting creates balanced journal.

**/expenses/add_bulk_expenses_csv**  
Actions
- Upload CSV, validate, post.
Acceptance criteria
- Errors are line‑specific.

### Treasury Bills
**/treasury_bills**  
Actions
- View T‑Bills, filter by maturity/status.
Acceptance criteria
- Maturity status derived from dates.

**/treasury_bills/create**  
Actions
- Create T‑Bill with rate/term/amount.
Acceptance criteria
- Interest computations follow product rules.

### Target Savings
**/target-savings**  
Actions
- View target savings plans, filter by status.
Acceptance criteria
- Progress = contributions vs target.

**/target-savings/add**  
Actions
- Create plan with target, timeline.
Acceptance criteria
- Plan start/end dates validate.

### Fixed Deposits
**/fixed-deposits**  
Actions
- View fixed deposits, filter by maturity.
Acceptance criteria
- Interest accrual visible if applicable.

**/fixed-deposits/add**  
Actions
- Create deposit with amount/term/rate.
Acceptance criteria
- Deposit posts required accounting entries.

### Placement
**/placement**  
Actions
- View placements, filter by status/maturity, export.
Acceptance criteria
- Placement status derived from business date.

**/placement/add**  
Actions
- Create placement with counterparty/amount/rate/dates.
Acceptance criteria
- Creation posts required GL entries.

### Bills Payment
**/bill-providers**  
Actions
- View providers, edit, deactivate.
Acceptance criteria
- Provider status controls availability.

**/bill-providers/create**  
Actions
- Add provider with name/service/type.
Acceptance criteria
- Provider validation prevents duplicates.

### Asset Management
**/fixed-assets**  
Actions
- View assets, filter by category, export.
Acceptance criteria
- Asset totals match GL.

**/fixed-assets/create**  
Actions
- Add asset with cost, date, depreciation.
Acceptance criteria
- Depreciation schedule generated if configured.

### Reports (Operations)
**/reports/balance_due_report?report_type=borrowers|loans|loan_officers|loan_products**  
Actions
- Filter by date/branch, export.
Acceptance criteria
- Report data matches underlying entities.

**/reports/view_collections_report_branch**  
Actions
- Collections report with filters, export.

**/reports/monthly_report**  
Actions
- Monthly metrics by selected date.

**/reports/outstanding_report**  
Actions
- As‑of outstanding per loan, export.

**/reports/portfolio_at_risk**  
Actions
- PAR computation, filter by date/branch.

**/report/export**  
Actions
- Export reports to file.

### Operations Reports
**/reports/individual_customers**  
Actions
- View individual customer report, export.

**/reports/corporate_customers**  
Actions
- View corporate customer report, export.

**/reports/accounts**  
Actions
- All accounts as‑of report; filter by borrower and as‑of date; export/download.
Acceptance criteria
- As‑of balances use latest snapshot on or before date; 0 if none.

**/reports/fixed-deposits**  
Actions
- Fixed deposit report, export.

**/reports/callover**  
Actions
- Callover report (journal‑level listing), filter by date.

**/reports/icad**  
Actions
- ICAD report with filters/export.

### Credit Reports
**/reports/disbursed_loans_report**  
Actions
- Disbursed loan report, filter by date/branch.

**/reports/par_report**  
Actions
- PAR report by aging buckets.

**/reports/credit_bureau_report**  
Actions
- Credit bureau export for borrowers.

**/reports/loan_provisioning_report**  
Actions
- Provisioning calculations by product/status.

### Accounting
**/accounting/view_profit_loss_branch**  
Actions
- P&L by period, export.

**/accounting/balance_sheet**  
Actions
- Balance sheet by period, export.

**/accounting/trial_balance**  
Actions
- Trial balance as‑of date, export.

**/accounting/dea/ledger/view_general_ledger_summary**  
Actions
- GL summary; filter by account/date.

**/accounting/dea/chart_of_account/view_chart_of_accounts**  
Actions
- View/add/edit COA, import/export.

**/accounting/dea/journal/manual_journal/view_manual_journal**  
Actions
- Create manual journal with balanced debits/credits.

**/accounting/dea/journal/manual_journal/view_journal_entries**  
Actions
- View journal entries, filter by date/status.

### Posting Management
**/posting/gl_posting**  
Actions
- Single GL‑to‑GL posting with validation.

**/posting/batch_customer_posting**  
Actions
- Batch customer posting with review.

**/posting/batch_upload_posting**  
Actions
- Upload batch posting file; validate and post.

**/posting/gl_posting/fund_transfer**  
Actions
- Post fund transfer between accounts with narration.

### Admin (from index page and admin routes)
**/admin/index**  
Actions
- Navigate admin tools, trigger recompute savings balances.

**/admin/manage_company**  
Actions
- Manage company settings.

**/admin/view_branches**, **/admin/add_branch**  
Actions
- View/add/edit branches.

**/admin/open-business**, **/admin/close-business**, **/admin/rollback-business**  
Actions
- Manage business day operations.

### Missing but Needed (page‑level gaps)
- Bulk actions on list pages (close, deactivate, export) with confirmation.
- Consistent audit trail visible on detail pages (who/when).
- Inline error reporting on CSV uploads with downloadable error report.
- Role‑based feature toggles enforced in controllers (not just menu).

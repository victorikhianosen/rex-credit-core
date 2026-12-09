# Model Cast Audit — 2026-05-15

## Summary

| Metric | Count |
|---|---|
| Models scanned | 20 |
| Fields audited | 530 |
| Already correct | 55 |
| **Missing casts** | **206** |
| Wrong casts | 0 |
| Encrypted — skipped | 6 |

> Run `php artisan model:patch-casts --dry-run` to preview fixes,
> then `php artisan model:patch-casts` to apply.

---
## Borrower (`borrowers`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `borrower_parent_id` | `int` | `integer` | `—` | **MISSING** |
| `commission_balance` | `decimal(14,2)` | `decimal:2` | `—` | **MISSING** |
| `dob` | `text` | `App\Casts\SafeEncrypted` | `App\Casts\SafeEncrypted` | SKIPPED-ENCRYPTED |
| `bvn` | `text` | `App\Casts\SafeEncrypted` | `App\Casts\SafeEncrypted` | SKIPPED-ENCRYPTED |
| `nin` | `text` | `App\Casts\SafeEncrypted` | `App\Casts\SafeEncrypted` | SKIPPED-ENCRYPTED |
| `kyc_tier` | `tinyint` | `integer` | `integer` | OK |
| `phone_verified_at` | `timestamp` | `datetime` | `datetime` | OK |
| `email_otp_expires_at` | `timestamp` | `datetime` | `datetime` | OK |
| `email_verified_at` | `timestamp` | `datetime` | `datetime` | OK |
| `otp_expires_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `facial_verification_id` | `varchar(100)` | `integer` | `—` | **MISSING** |
| `loan_officer_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `branch_id` | `int` | `integer` | `—` | **MISSING** |
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `bridge_customer_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `wallet_created` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `pin_created` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `passcode_created` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `biometrics_created` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `notification_preferences` | `json` | `array` | `array` | OK |
| `two_fa_enabled` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `two_fa_expires_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `show_account_balance` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `allow_notification` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `updates_notification` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `balance_changes_notification` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `stripe_customer_id` | `varchar(255)` | `integer` | `—` | **MISSING** |

---

## Savings (`savings`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `borrower_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `staff_id` | `bigint` | `integer` | `—` | **MISSING** |
| `savings_product_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `deposits` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `transfer_in` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `withdrawal` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `fees` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `interest` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `dividends` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `transfer_out` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `daily_withdrawal_limit` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `whatsapp_no_otp_limit` | `decimal(19,4)` | `decimal:4` | `—` | **MISSING** |
| `commissions` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `available_balance` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `ledger_balance` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `business_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `customer_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `overdraft_balance` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `overdraft_fees` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `minimum_balance_for_interest` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `interest_rate_per_annum` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `minimum_balance_for_withdrawal` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `bridge_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `destination_id` | `varchar(255)` | `integer` | `—` | **MISSING** |

---

## Loan (`loans`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `application_id` | `bigint unsigned` | `integer` | `integer` | OK |
| `borrower_id` | `int` | `integer` | `integer` | OK |
| `loan_amount` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `disbursement_date` | `date` | `date` | `—` | **MISSING** |
| `loan_release_date` | `date` | `date` | `—` | **MISSING** |
| `maturity_date` | `date` | `date` | `—` | **MISSING** |
| `interest_amount` | `decimal(10,2)` | `decimal:2` | `decimal:2` | OK |
| `daily_interest_amount` | `decimal(15,2)` | `decimal:2` | `decimal:2` | OK |
| `paid_interest` | `decimal(15,2)` | `decimal:2` | `decimal:2` | OK |
| `total_outstanding_amount` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `balloon_repayment_amount` | `decimal(10,2)` | `decimal:2` | `decimal:2` | OK |
| `fees_amount` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `accrued_interest` | `decimal(10,2)` | `decimal:2` | `decimal:2` | OK |
| `principal_balance` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `paid_principal` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `loan_account_balance` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `penalty_amount` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `loan_product_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `days_past_due` | `varchar(255)` | `(string)` | `integer` | OK |
| `days_past_maturity` | `varchar(255)` | `(string)` | `integer` | OK |
| `days_to_maturity` | `varchar(255)` | `(string)` | `integer` | OK |
| `loan_officer_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `past_due_principal` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `past_due_interest` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `due_interest` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `due_principal` | `decimal(15,2)` | `decimal:2` | `decimal:2` | OK |
| `total_outstanding_principal` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `loan_arrears` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `past_due_date` | `date` | `date` | `—` | **MISSING** |
| `last_payment_amount` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `next_repayment_date` | `date` | `date` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `company_id` | `bigint unsigned` | `integer` | `integer` | OK |
| `branch_id` | `int` | `integer` | `integer` | OK |
| `coa_id` | `bigint` | `integer` | `integer` | OK |

---

## LoanApplication (`loan_applications`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `dob` | `date` | `App\Casts\SafeEncrypted` | `App\Casts\SafeEncrypted` | SKIPPED-ENCRYPTED |
| `bvn` | `varchar(11)` | `App\Casts\SafeEncrypted` | `App\Casts\SafeEncrypted` | SKIPPED-ENCRYPTED |
| `nin` | `varchar(11)` | `App\Casts\SafeEncrypted` | `App\Casts\SafeEncrypted` | SKIPPED-ENCRYPTED |
| `bank_statement_summary` | `longtext` | `(string)` | `array` | OK |
| `bvn_verified` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `nin_verified` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `savings_product_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `employment_date` | `date` | `date` | `—` | **MISSING** |
| `net_pay` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `tenor` | `int` | `integer` | `—` | **MISSING** |
| `loan_amount` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `pay_off` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `withdrawal` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `date_approved` | `date` | `date` | `—` | **MISSING** |
| `first_repayment_date` | `date` | `date` | `—` | **MISSING** |
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `data` | `longtext` | `(string)` | `array` | OK |
| `borrower_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `savings_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `loan_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `approved_tenor` | `int` | `integer` | `—` | **MISSING** |
| `approved_amount` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `in_charge_time` | `datetime` | `datetime` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## Repayment (`repayments`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `collection_date` | `date` | `date` | `—` | **MISSING** |
| `borrower_id` | `bigint unsigned` | `integer` | `integer` | OK |
| `loan_id` | `bigint unsigned` | `integer` | `integer` | OK |
| `installment` | `int` | `integer` | `integer` | OK |
| `total_amount_paid` | `decimal(20,2)` | `decimal:2` | `decimal:2` | OK |
| `paid_principal` | `int` | `integer` | `integer` | OK |
| `paid_interest` | `int` | `integer` | `integer` | OK |
| `created_at` | `timestamp` | `datetime` | `datetime` | OK |
| `updated_at` | `timestamp` | `datetime` | `datetime` | OK |
| `schedule_id` | `bigint unsigned` | `integer` | `integer` | OK |
| `company_id` | `bigint unsigned` | `integer` | `integer` | OK |
| `branch_id` | `int` | `integer` | `integer` | OK |
| `coa_id` | `int` | `integer` | `integer` | OK |

---

## SavingsTransaction (`savings_transactions`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `borrower_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `savings_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `transaction_amount` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `balance` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `transaction_date` | `date` | `date` | `—` | **MISSING** |
| `effective_at` | `datetime` | `datetime` | `—` | **MISSING** |
| `posted_at` | `datetime` | `datetime` | `—` | **MISSING** |
| `amount_signed` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `balance_after` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `reverses_transaction_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `debit` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `credit` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `status_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `rates` | `decimal(15,6)` | `decimal:6` | `—` | **MISSING** |
| `external_tx_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `staff_id` | `varchar(255)` | `integer` | `—` | **MISSING** |

---

## SavingsProduct (`savings_products`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `developer_fee_percent` | `decimal(5,2)` | `decimal:2` | `—` | **MISSING** |
| `allow_duplicate_transactions` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `interest_rate_per_annum` | `decimal(8,2)` | `decimal:2` | `—` | **MISSING** |
| `withholding_tax_rate` | `decimal(8,2)` | `decimal:2` | `—` | **MISSING** |
| `penalty_rate` | `decimal(8,2)` | `decimal:2` | `—` | **MISSING** |
| `minimum_balance_for_interest_rate` | `decimal(10,2)` | `decimal:2` | `—` | **MISSING** |
| `allow_savings_overdrawn` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `minimum_balance_for_withdrawal` | `decimal(10,2)` | `decimal:2` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## Company (`companies`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `parent_company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `user_id` | `int` | `integer` | `—` | **MISSING** |
| `show_result_per_page` | `int` | `integer` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `setup_seeded_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `active_branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `is_business_open` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `business_date` | `date` | `date` | `—` | **MISSING** |

---

## Branch (`branches`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `home_branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `min_loan_amount` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `max_loan_amount` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `min_loan_interest_rate` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `max_loan_interest_rate` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `branch_open_date` | `date` | `date` | `—` | **MISSING** |
| `financial_year_start_day` | `tinyint unsigned` | `integer` | `—` | **MISSING** |
| `financial_year_start_month` | `tinyint unsigned` | `integer` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## AccountGlMapping (`account_gl_mappings`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `product_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `control_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `fees_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `principal_overdue_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `interest_overdue_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `interest_receivable_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `fees_in_suspense_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `interest_in_suspense_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `interest_income_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `fees_income_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `provision_expense_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `provision_loan_loss_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `interest_expense_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `interest_payable_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `overdraft_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `wht_gl` | `int` | `integer` | `—` | **MISSING** |
| `penalty_gl` | `int` | `integer` | `—` | **MISSING** |
| `upfront_interest_gl` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## ActionGlMapping (`action_gl_mappings`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `debit_gl_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `credit_gl_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## ChartOfAccount (`chart_of_accounts`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `debit_balance` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |
| `credit_balance` | `decimal(20,2)` | `decimal:2` | `—` | **MISSING** |

---

## Journal (`journals`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `posted_by_user_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `coa_id` | `bigint` | `integer` | `—` | **MISSING** |
| `journal_date` | `date` | `date` | `—` | **MISSING** |
| `borrower_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `terminal_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `tax_rate` | `decimal(8,2)` | `decimal:2` | `—` | **MISSING** |
| `debit_amount` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `credit_amount` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `balance_after` | `decimal(15,2)` | `decimal:2` | `—` | **MISSING** |
| `link_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## BillProvider (`bill_providers`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `balance` | `decimal(8,2)` | `decimal:2` | `decimal:2` | OK |
| `balance_with_provider` | `decimal(15,2)` | `decimal:2` | `decimal:2` | OK |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## Staff (`staffs`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `payroll_branch_id` | `varchar(255)` | `integer` | `—` | **MISSING** |
| `dob` | `date` | `date` | `—` | **MISSING** |
| `role_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `user_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |

---

## LoanOfficer (`loan_officers`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `attached_staff_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `restricted_access` | `tinyint(1)` | `boolean` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## InterBankTransfer (`interbank_transfers`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `from_bank_account_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `to_bank_account_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `transfer_date` | `date` | `date` | `—` | **MISSING** |
| `transfer_amount` | `decimal(10,2)` | `decimal:2` | `—` | **MISSING** |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## BotConversation (`bot_conversations`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `borrower_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `history` | `json` | `array` | `array` | OK |
| `pending_data` | `json` | `array` | `array` | OK |
| `expires_at` | `timestamp` | `datetime` | `datetime` | OK |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

---

## NameEnquiry (`name_enquiries`)

| Column | DB Type | Expected Cast | Current Cast | Status |
|---|---|---|---|---|
| `company_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `branch_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `borrower_id` | `bigint unsigned` | `integer` | `—` | **MISSING** |
| `raw_response` | `longtext` | `(string)` | `array` | OK |
| `success` | `tinyint(1)` | `boolean` | `boolean` | OK |
| `created_at` | `timestamp` | `datetime` | `—` | **MISSING** |
| `updated_at` | `timestamp` | `datetime` | `—` | **MISSING** |

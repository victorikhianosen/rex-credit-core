# Quick loan forms: who an application belongs to

Status: **implemented**. Decisions: an existing customer's verified email may use the quick forms (attach to them); a BVN that differs from the email's own account is rejected and flagged; temporary password lasts 7 days; rejections go to the audit log and to `REXCREDIT_COMPLIANCE_EMAIL`.

## The rule

The email a person proves with the emailed code is the only thing that decides whose application it is. Nothing the
person types afterwards (phone, BVN, NIN, name) is allowed to attach their application to somebody else's account.

Today `LoanApplicationFiler::attachBorrower` matches on the verified email, then the phone, then the BVN hash, and
links the application to the first borrower it finds. That is the bug: application LA-261024-EDRNHU was verified with
`opeyemi.emmanuel@yopmail.com` and attached to borrower #500416 (a different person, no email on file) because the
phone matched.

## Decision table (applies to every quick form: /loans/* and /rexcredit/*)

The applicant has already verified an email by code before the form is shown or accepted.

| # | Situation, checked in this order | Result |
|---|---|---|
| 1 | More than one borrower has this email | **Reject** (data problem). Message: contact support. Logged for staff. |
| 2 | A borrower has this email and is restricted (`pnd`, `inactive`, `blocked`) | **Reject.** Message: contact support. |
| 3 | A borrower has this email | **Attach** the application to that borrower. Their record is never changed. See rows 4 and 5 for conflicts on the other fields. |
| 4 | …and the BVN on the form belongs to a different borrower | **Reject** and flag. |
| 5 | …and the phone on the form belongs to a different borrower | **Reject** and flag. |
| 6 | …and the BVN on the form differs from the BVN on the email's borrower | **Reject** and flag (the email owner typed someone else's BVN). |
| 7 | No borrower has this email, and the phone belongs to a borrower | **Reject** and flag: "This phone number belongs to an existing customer. Log in to the customer portal to apply." |
| 8 | No borrower has this email, and the BVN or NIN belongs to a borrower | **Reject** and flag, same message. |
| 9 | No borrower has this email, and neither the phone nor the BVN/NIN is known | **New customer:** create the borrower, create the application, send the welcome email with a temporary password. |

"Reject" means: no application row, no uploaded files stored, no borrower created. Rows 4 to 8 are audit-logged as
`quick_form_rejected` with the reason, the verified email and the *id* of the conflicting borrower (never their
details), so staff can see attempts and fraud patterns.

The portal's own registration already refuses an existing email, phone or BVN, so the two entry points agree.

## What the customer sees

- **Rejected for an existing phone/BVN:** the form shows the message against the phone (or BVN) field and nothing is
  filed. The `/rexcredit/*` forms keep their JSON contract (HTTP 409, `errors.<field>`); the `/loans/*` forms redirect
  back with the error. Message: "This phone number is already registered to a customer. Log in to the customer portal
  to apply for a loan." with a link to `/portal/login`. It does not say whose, or which email.
- **Early warning:** when the phone or BVN field loses focus, the form asks a small endpoint whether the pair
  (verified email, phone/BVN) would be rejected and shows the message at once, so people do not fill 40 fields first.
  The endpoint answers only "ok" or "log in", is throttled, and the submit check is still the authority.
- **Existing customer, verified email (row 3):** application is filed; receipt email says "log in with your existing
  password" and offers "Forgot password".
- **New customer (row 9):** success page and email carry the loan reference (below).

## New customer: temporary password and tracking details

On row 9 the system creates the borrower and emails the **verified** address once:

- the loan reference (LA-…) and what was applied for, status pending;
- the login page (`/portal/login`) and the login name (their email or phone);
- a **temporary password**;
- how to track without logging in (`/loans/track`: reference plus email).

Temporary password rules:

- Random, 10 characters with letters and digits, never derived from BVN, phone or name; stored only hashed.
- Shown nowhere except that one email. Not logged, not written to the audit log, not on the success page.
- **Must be changed at first login.** A borrower flag (`password_reset_required`) makes the portal send them to a
  "Set your password" page before anything else; every other portal route redirects there until done.
- Expires after 7 days. After that, login says so and points to "Forgot password", which sends a code to the email
  now on file (which is theirs: it was verified).
- A second application with the same verified email does not issue another password (the borrower exists, row 3).

## Components to change

1. **`LoanApplicationFiler`:** replace `attachBorrower` with a resolver that implements the decision table and
   returns `{borrower, is_new, temp_password?}` or throws a typed rejection (reason code + field). It runs *before*
   anything is saved or stored, inside the same filing call for all three public forms and the website forms. Remove
   the phone and BVN-hash fallback matching. Top-up and renewal already require an existing borrower by verified
   email, so they use row 3 only.
2. **Check order in controllers:** `PublicLoanController` and `RexcreditFormController` call the resolver first, then
   store uploads and save. A rejection maps to a field error (JSON 409 or redirect with errors).
3. **Early-check endpoint:** one small route under the public forms group, behind the same verified-email gate and
   its own named throttle.
4. **`ApplicationReceipt` / `ApplicationReceived` mail:** two variants, "new customer" (with temporary password and
   login steps) and "existing customer" (no password). The password is passed to the mail, never persisted in plain
   text.
5. **Portal auth:** honour `password_reset_required` and the expiry; add the "Set your password" page and a guard in
   `PortalAuthenticate`. `AuthController::login` clears the flag only through that page.
6. **Audit:** `quick_form_rejected` and `quick_form_new_customer` entries through the existing audit log service.
7. **Copy:** the success page and the forgot-password page stop promising "use Forgot password with this email" for
   new customers (they now get a password); existing customers keep that line.

## Data

- `borrowers.password_reset_required` already exists in the working database but not in the test schema. Add a
  guarded migration (as was done for `bvn_hash`).
- One new nullable column for the expiry, `borrowers.temp_password_expires_at`, guarded the same way.
- No new tables. Rejections live in the audit log.

## Edge cases to decide while building

- **Email-matched borrower with no BVN on file** (row 3, nothing to compare): attach; do not copy the BVN onto them.
- **Two applications racing for a brand-new email:** the resolver runs inside a lock keyed on the email, and the
  database unique keys remain the backstop; the loser is treated as row 3.
- **Phone typed in another format** (+234…, 234…, 0…): compared in the local 11-digit form, as today.
- **Applicant's email later changes at the bank/mobile app:** out of scope; the borrower record is the source.
- **Rate of phone probing:** rejections reveal that a phone number is registered. Mitigations: only after a verified
  email, per-IP and per-email throttles, and the message never says whose.

## Tests

Resolver, one test per row of the table (including that nothing is saved, stored or created on a rejection); both form
families return the right error shape; a second application by the same verified email reuses the borrower and issues
no new password; the receipt email contains the temporary password only for new customers; first login forces the
password change and blocks every other portal page until done; expiry; the password is not in any log line or audit
entry; the early-check endpoint agrees with the submit check and is throttled.

## Clean-up of what is already wrong

- **LA-261024-EDRNHU** (borrower #500416) is linked to someone who is not the applicant. Staff should cancel it or
  re-file it under the right customer; nothing here changes it automatically.
- A read-only report (`loans:audit-application-links`) lists every application whose borrower's email differs from
  the application's verified email, or where the borrower has no email, so staff can review each one. It changes
  nothing. Applications created before the quick forms made borrowers are expected to show up too.

## Open questions

1. When the verified email belongs to an existing customer, should a quick-form application be allowed at all, or
   should they always be told to log in? The rule above allows it, because the email proves identity.
2. On a BVN mismatch with the email's own borrower (row 6), reject (proposed) or hold for staff review?
3. Seven days for the temporary password: right length?
4. Should rejections also email a compliance address, or is the audit log enough for now?

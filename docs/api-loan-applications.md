# Loan Applications API (public, API-key auth)

- `POST /api/loan-applications` — create
- `POST /api/loan-applications/{id}` — update

No Laravel session/JWT auth. Authenticated via API key instead.

## Auth

```
Authorization: Bearer <secret_key>
```

`secret_key` comes from the `api_keys` table (per company/branch). Middleware: `check.api.secret` ([CheckApiSecret.php](../app/Http/Middleware/CheckApiSecret.php)).

## Request payload (multipart/form-data)

| Field | Type | Required | Notes |
|---|---|---|---|
| first_name | string | yes | |
| last_name | string | yes | |
| middle_name | string | no | |
| gender | string | yes | |
| dob | date | yes | |
| phone | string | yes | max 15 |
| other_phone | string | no | |
| bvn | string | yes | max 11 |
| nin | string | yes | max 11 |
| email | string | no | valid email |
| address | string | yes | max 500 |
| state | string | no | |
| customer_status | string | yes | `Yes` (existing/topup) or `No` (new) |
| employment_type | string | yes | |
| employer | string | yes | |
| ippis | string | yes | max 50 |
| employment_date | date | yes | |
| grade_level | string | yes | max 50 |
| net_pay | numeric | yes | |
| loan_amount_new | numeric | required if customer_status=No | |
| loan_amount_topup | numeric | required if customer_status=Yes | |
| pay_off | numeric | no | |
| withdrawal | numeric | required if customer_status=Yes | |
| purpose | string | no | |
| tenor | integer | yes | max 24 (months) |
| loan_product | string | no | |
| feedback | string | no | max 500 |
| next_of_kin_name | string | yes | |
| next_of_kin_phone | string | yes | max 15 |
| next_of_kin_relationship | string | yes | max 50 |
| bank_name | string | yes | |
| account_number | string | yes | max 16 |
| account_name | string | yes | max 60 |
| command | string | no | |
| photo | file | yes | pdf/jpg/jpeg/png, max 5048KB |
| id_card | file | yes | pdf/jpg/jpeg/png, max 5048KB |
| payslip | file | no | pdf/jpg/jpeg/png, max 5048KB |
| bank_statement | file | no | pdf/jpg/jpeg/png, max 5048KB |
| other_files | file[] | no | one or more files |

## Example request

Requires `multipart/form-data` (not JSON) because of the file fields.

```bash
curl -X POST https://<host>/api/loan-applications \
  -H "Authorization: Bearer <secret_key>" \
  -F "first_name=John" \
  -F "last_name=Doe" \
  -F "middle_name=" \
  -F "gender=Male" \
  -F "dob=1990-05-12" \
  -F "phone=08012345678" \
  -F "other_phone=" \
  -F "bvn=22212345678" \
  -F "nin=12345678901" \
  -F "email=john.doe@example.com" \
  -F "address=12 Herbert Macaulay Way, Yaba, Lagos" \
  -F "state=Lagos" \
  -F "customer_status=No" \
  -F "employment_type=Salaried" \
  -F "employer=Federal Ministry of Works" \
  -F "ippis=IPPIS-4432211" \
  -F "employment_date=2015-03-01" \
  -F "grade_level=GL 10" \
  -F "net_pay=185000" \
  -F "loan_amount_new=500000" \
  -F "tenor=12" \
  -F "purpose=Home renovation" \
  -F "loan_product=Salary Loan" \
  -F "feedback=Applied via partner API" \
  -F "next_of_kin_name=Jane Doe" \
  -F "next_of_kin_phone=08087654321" \
  -F "next_of_kin_relationship=Spouse" \
  -F "bank_name=GTBank" \
  -F "account_number=0123456789" \
  -F "account_name=John Doe" \
  -F "photo=@/path/to/photo.jpg" \
  -F "id_card=@/path/to/id_card.jpg" \
  -F "payslip=@/path/to/payslip.pdf" \
  -F "bank_statement=@/path/to/bank_statement.pdf"
```

For a top-up application (`customer_status=Yes`), swap `loan_amount_new` for `loan_amount_topup` and include `withdrawal`:

```bash
  -F "customer_status=Yes" \
  -F "loan_amount_topup=300000" \
  -F "pay_off=50000" \
  -F "withdrawal=250000" \
```

Non-file fields as JSON, for reference (the actual request must still be form-data, not this):

```json
{
  "first_name": "John",
  "last_name": "Doe",
  "middle_name": null,
  "gender": "Male",
  "dob": "1990-05-12",
  "phone": "08012345678",
  "other_phone": null,
  "bvn": "22212345678",
  "nin": "12345678901",
  "email": "john.doe@example.com",
  "address": "12 Herbert Macaulay Way, Yaba, Lagos",
  "state": "Lagos",
  "customer_status": "No",
  "employment_type": "Salaried",
  "employer": "Federal Ministry of Works",
  "ippis": "IPPIS-4432211",
  "employment_date": "2015-03-01",
  "grade_level": "GL 10",
  "net_pay": 185000,
  "loan_amount_new": 500000,
  "tenor": 12,
  "purpose": "Home renovation",
  "loan_product": "Salary Loan",
  "feedback": "Applied via partner API",
  "next_of_kin_name": "Jane Doe",
  "next_of_kin_phone": "08087654321",
  "next_of_kin_relationship": "Spouse",
  "bank_name": "GTBank",
  "account_number": "0123456789",
  "account_name": "John Doe"
}
```

## Create response

`201 Created`

```json
{
  "status": "success",
  "message": "Loan application submitted successfully.",
  "data": { "id": 123 }
}
```

Validation errors return Laravel's standard `422` shape (`{"message": ..., "errors": {...}}`).

## Update

`POST /api/loan-applications/{id}`

Same auth (`Authorization: Bearer <secret_key>`), same `multipart/form-data` payload as create, but every field is optional — send only what changed. `customer_status` is still required on every call (`Yes`/`No`), and `withdrawal` is still required when `customer_status=Yes`.

```bash
curl -X POST https://<host>/api/loan-applications/123 \
  -H "Authorization: Bearer <secret_key>" \
  -F "customer_status=No" \
  -F "net_pay=195000" \
  -F "feedback=Updated net pay after payslip review" \
  -F "payslip=@/path/to/new_payslip.pdf"
```

### Update response

`200 OK`

```json
{
  "status": "success",
  "message": "Loan application updated successfully.",
  "data": { "id": 123 }
}
```

`404` if the `id` doesn't exist **or** belongs to a different company than the API key — the lookup is scoped to the key's `company_id` (see Behavior notes).

## Behavior notes

- Tenant (`company_id`/`branch_id`) is resolved from the API key, not from a logged-in user. Create falls back to a website→Company lookup if the key has no company set. Update explicitly scopes the `LoanApplication` lookup to the key's `company_id` — `CompanyScope` (the model's usual tenant filter) only applies when there's a logged-in session user, which there isn't here, so this scoping is done by hand to stop one company's key from reading/editing another company's application.
- Duplicate BVN submissions are flagged (not blocked) via `customer_details` on create only.
- On creation, the record is routed to the "Sales Department Manager" staff (`in_charge`), who is notified by email. Update does not re-notify or reassign `in_charge`.
- File fields on update (`photo`, `id_card`, `payslip`, `bank_statement`, `other_files`) only overwrite when actually sent; omitted files are left as-is.
- Implementation: [UserController::public_loan_applications / public_update_loan_application](../app/Http/Controllers/UserController.php), routes registered in [routes/api.php](../routes/api.php).

# MIFOS Mirror Webhook Integration

This document describes the webhook payloads MIFOS should send to rexcore
during the CBA mirroring/parallel-run period.

## Base URL

Replace `{BASE_URL}` with the production/staging rexcore domain.

```text
{BASE_URL}/api/webhooks/mifos
```
Staging BASE_URL  = https://staging.rexmfbank.com
Production BASE_URL = https://web.rexmfbank.com


## Authentication

Every request must include this header:

```http
X-Mifos-Webhook-Secret: <shared-secret>
Content-Type: application/json
Accept: application/json
```

The shared secret must match the value configured in rexcore as
`MIFOS_WEBHOOK_SECRET`.

If the secret is missing or invalid, rexcore returns:

```json
{
  "ok": false,
  "message": "Unauthorized"
}
```

Status code: `401`

## Endpoint 1: Account Created

MIFOS should call this endpoint whenever a savings account is opened.

If the customer/borrower already exists in rexcore, rexcore reuses that
borrower and creates only the new savings account. This supports customers with
multiple savings accounts.

```http
POST {BASE_URL}/api/webhooks/mifos/account-created
```

### Request Payload

```json
{
  "eventId": "evt_123456",
  "eventType": "savings.account.created",
  "occurredAt": "2026-05-04T10:30:00Z",
  "client": {
    "mifosClientId": "12345",
    "externalId": "CUST-000123",
    "firstName": "Ada",
    "middleName": "N",
    "lastName": "Okafor",
    "businessName": null,
    "email": "ada@example.com",
    "phone": "08012345678",
    "dateOfBirth": "1990-01-15",
    "gender": "female",
    "title": "Miss",
    "bvn": "12345678901",
    "nin": "12345678901",
    "address": "12 Example Street",
    "city": "Lagos",
    "state": "Lagos",
    "zipcode": "100001",
    "status": "active"
  },
  "savingsAccount": {
    "mifosSavingsAccountId": "98765",
    "accountNumber": "3000000001",
    "accountName": "Ada Okafor",
    "productId": "10",
    "productName": "Regular Savings",
    "status": "active",
    "currency": "NGN",
    "availableBalance": 0,
    "ledgerBalance": 0,
    "openedOn": "2026-05-04",
    "companyId": 1,
    "branchId": 1
  }
}
```

### Required Fields

```text
eventId
client.mifosClientId
client.firstName OR client.businessName
savingsAccount.accountNumber
savingsAccount.productId
savingsAccount.companyId
savingsAccount.branchId
```

`savingsAccount.companyId` and `savingsAccount.branchId` can be omitted 

### Success Response: Created

Status code: `201`

```json
{
  "ok": true,
  "borrower_id": 123,
  "savings_id": 456,
  "status": "created"
}
```

### Success Response: Account Already Exists

Status code: `200`

```json
{
  "ok": true,
  "borrower_id": 123,
  "savings_id": 456,
  "status": "already_exists"
}
```

### Error Response: Validation Error

Status code: `422`

```json
{
  "ok": false,
  "message": "savingsAccount.accountNumber is required"
}
```

## Endpoint 2: Savings Transaction

MIFOS should call this endpoint for every savings credit or debit transaction.

rexcore posts these transactions through its normal savings ledger service.
This means:

- A `savings_transactions` row is created.
- Savings balances are updated normally.
- GL journal entries are posted normally.
- The second GL leg is resolved from the local savings product mapping:
  `account_gl_mappings.bank_gl`.
- MIFOS `runningBalance` is stored for reconciliation only. It is not used to
  overwrite rexcore balances directly.

```http
POST {BASE_URL}/api/webhooks/mifos/transaction
```

### Request Payload

```json
{
  "eventId": "evt_789",
  "eventType": "savings.transaction.posted",
  "occurredAt": "2026-05-04T11:00:00Z",
  "transaction": {
    "mifosTransactionId": "txn_123456",
    "transactionRef": "MIFOS-TXN-123456",
    "accountNumber": "3000000001",
    "mifosSavingsAccountId": "98765",
    "transactionType": "credit",
    "amount": 5000,
    "currency": "NGN",
    "transactionDate": "2026-05-04",
    "transactionTime": "11:00:00",
    "effectiveAt": "2026-05-04T11:00:00Z",
    "narration": "Cash deposit",
    "runningBalance": 5000,
    "channel": "cash",
    "companyId": 1,
    "branchId": 1
  }
}
```

### Required Fields

```text
eventId
transaction.transactionRef
transaction.accountNumber OR transaction.mifosSavingsAccountId
transaction.transactionType
transaction.amount
```

Accepted `transaction.transactionType` values:

```text
credit
debit
```

The endpoint also accepts common variants like `CR`, `DR`, `deposit`, and
`withdrawal`, but `credit` and `debit` are preferred.

### Success Response: Posted

Status code: `201`

```json
{
  "ok": true,
  "transaction_id": 789,
  "transaction_ref": "MIFOS-TXN-123456",
  "status": "posted"
}
```

### Success Response: Transaction Already Processed

Status code: `200`

```json
{
  "ok": true,
  "transaction_id": 789,
  "transaction_ref": "MIFOS-TXN-123456",
  "status": "already_processed"
}
```

### Error Response: Savings Account Not Found

Status code: `404`

```json
{
  "ok": false,
  "message": "Savings account not found for MIFOS transaction"
}
```

### Error Response: GL Mapping Missing

Status code: `422`

```json
{
  "ok": false,
  "message": "Savings product bank_gl is not configured"
}
```

## Endpoint 3: Account Updated

MIFOS should call this endpoint when customer profile details or savings-account
metadata changes.

This endpoint does not update balances. Balance changes must come through the
savings transaction webhook.

```http
POST {BASE_URL}/api/webhooks/mifos/account-updated
```

### Request Payload

```json
{
  "eventId": "evt_456",
  "eventType": "savings.account.updated",
  "occurredAt": "2026-05-04T12:00:00Z",
  "client": {
    "mifosClientId": "12345",
    "externalId": "CUST-000123",
    "firstName": "Ada",
    "middleName": "N",
    "lastName": "Okafor",
    "businessName": null,
    "email": "ada@example.com",
    "phone": "08012345678",
    "dateOfBirth": "1990-01-15",
    "gender": "female",
    "title": "Miss",
    "bvn": "12345678901",
    "nin": "12345678901",
    "address": "12 Example Street",
    "city": "Lagos",
    "state": "Lagos",
    "zipcode": "100001",
    "status": "active",
    "updatedAt": "2026-05-04T12:00:00Z"
  },
  "savingsAccount": {
    "mifosSavingsAccountId": "98765",
    "accountNumber": "3000000001",
    "accountName": "Ada Okafor",
    "status": "active",
    "currency": "NGN",
    "updatedAt": "2026-05-04T12:00:00Z"
  }
}
```

### Required Fields

At least one of these identifiers must be present:

```text
client.mifosClientId
client.externalId
savingsAccount.accountNumber
savingsAccount.mifosSavingsAccountId
```

Recommended fields:

```text
eventId
occurredAt
client.updatedAt
savingsAccount.updatedAt
```

### Success Response: Updated

Status code: `200`

```json
{
  "ok": true,
  "borrower_id": 123,
  "savings_id": 456,
  "status": "updated"
}
```

### Success Response: Already Current

Status code: `200`

```json
{
  "ok": true,
  "borrower_id": 123,
  "savings_id": 456,
  "status": "already_current"
}
```

### Error Response: Record Not Found

Status code: `404`

```json
{
  "ok": false,
  "message": "Borrower or savings account not found for MIFOS update"
}
```

## General Error Responses

### Unauthorized

Status code: `401`

```json
{
  "ok": false,
  "message": "Unauthorized"
}
```

### Server Error

Status code: `500`

```json
{
  "ok": false,
  "message": "Webhook processing failed"
}
```

## Idempotency Rules

MIFOS should send stable identifiers:

- `eventId`: unique webhook event ID.
- `client.mifosClientId`: stable MIFOS client/customer ID.
- `savingsAccount.mifosSavingsAccountId`: stable MIFOS savings account ID.
- `transaction.transactionRef`: stable MIFOS transaction reference.

rexcore uses `transaction.transactionRef` to prevent duplicate transaction
posting. If MIFOS retries the same transaction webhook, rexcore returns
`already_processed`.

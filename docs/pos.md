# POS API (Inbound)

These endpoints are exposed by this application for POS terminals and third-party callers.

## Authentication
`GET /api/pos/get-identity?serialNo=1230938818837`

Required headers (validated by `ValidateApiHeaders`):
- `x-client-id`
- `x-client-secret`
- `x-source-code`

Response:
```json
{
  "responseCode": "000",
  "responseMessage": "SUCCESS",
  "entityCode": null,
  "data": "<TOKEN>"
}
```

The bearer token is tied to the company and serial number.

## Bearer-protected endpoints
All subsequent requests must include:
`Authorization: Bearer <TOKEN>`

- `POST /api/pos/pre-quick-purchase`
- `POST /api/pos/quick-purchase`
- `POST /api/pos/transactions?fromDate=YYYY-MM-DD&toDate=YYYY-MM-DD&serialNo={serialNo}`
- `GET /api/pos/requery?transUniqueRef=...`
- `POST /api/pos/dispute/save`
- `GET /api/pos/dispute/fetch?transUniqueRef=...`
- `POST /api/pos/debit`
- `POST /api/pos/offline`
- `POST /api/pos/invoice/push`

## Storage
- POS transactions are stored in `savings_transactions` (with `reference` as the RRN) and linked through the terminal's savings account.
- Terminals are stored in `terminals` and map `serial_no` to `borrower_id` and `savings_account_number`.
- Disputes are stored in `pos_disputes`.

## Terminals
Each POS terminal must exist in `terminals` with at least:
- `serial_no`
- `borrower_id`
- `business_id`
- `savings_id` or `savings_account_number`

## Debit request
`POST /api/pos/debit`

Payload:
```json
{
  "amount": 1000,
  "rrn": "461031652883",
  "savings_account_no": "1100000001",
  "pin": "1234"
}
```

## Offline request
`POST /api/pos/offline`

Payload:
```json
{
  "message": "APPROVED|1000|461031652883|00"
}
```

## Invoice push request
`POST /api/pos/invoice/push`

Payload:
```json
{
  "InvoiceID": "INV-1001",
  "TerminalSerialNo": "SERIAL-1",
  "Amount": 1234.00,
  "RRN": "461031652883"
}
```

## Socket push
The app can emit socket.io events to a local socket server (see `docs/pos_socket_server.md`).

Environment config:
- `POS_SOCKET_BRIDGE_URL` (default `http://localhost:3001`)
- `POS_SOCKET_BRIDGE_TOKEN` (optional)
- `POS_SOCKET_CHANNEL` (default `rexmfb-channel`)
- `POS_SOCKET_EVENT_INWARD` (default `inward-notification`)
- `POS_SOCKET_EVENT_INVOICE` (default `invoice-notification`)

## Configuration
- `POS_TOKEN_TTL` controls token TTL in seconds (default `600`).

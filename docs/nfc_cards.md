# NFC Cards (MIFARE Ultralight)

## Overview
MIFARE Ultralight cards are readable and clonable. Do not store secrets, balances, or account numbers on-card. Store only a random `card_id` and validate every tap server-side.

## NDEF payload
Text payload format:

`REX|v1|<card_id_hex>|<crc16>`

- `card_id_hex` is 16 random bytes encoded as 32 hex characters.
- `crc16` is CRC-16/CCITT-FALSE of `REX|v1|<card_id_hex>` (hex, uppercase).

## Service
`App\Services\Nfc\NfcCardService`

- `issueCard(int $customerId, string $pin, int $pinThreshold=2000): array`
- `rotateCard(string $cardId): array`

## CLI
Issue a card:

```bash
php artisan nfc:issue-card 123 1234
```

Outputs:
- Card ID
- NDEF payload text to write to the NFC card

## Security notes
- Card data is not secure by itself.
- Use backend anti-replay and PIN verification for transactions above `pin_threshold`.

## POS NFC debit
Endpoint:

`POST /api/pos/nfc/debit`

Payload:
```json
{
  "terminal_id": "TERM-1",
  "amount": 1500,
  "rrn": "1234567890",
  "stan": "654321",
  "datetime": "2025-01-01 10:00",
  "card_payload": "REX|v1|<card_id_hex>",
  "pin": "1234"
}
```

Response:
```json
{
  "statusCode": "00",
  "message": "Success",
  "rrn": "1234567890",
  "stan": "654321",
  "txnId": 10,
  "balance": 8500
}
```

## Curl example

```bash
curl -X POST https://your-domain/api/pos/nfc/debit \
  -H "Content-Type: application/json" \
  -d '{
    "terminal_id": "TERM-1",
    "amount": 1500,
    "rrn": "1234567890",
    "stan": "654321",
    "datetime": "2025-01-01 10:00",
    "card_payload": "REX|v1|0123456789abcdef0123456789abcdef",
    "pin": "1234"
  }'
```

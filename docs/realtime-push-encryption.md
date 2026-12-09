# Real-time, Push Notifications & Payload Encryption

> Loan-app — implemented April 2026

---

## 1. Payload Encryption (AES-256-GCM)

Transparent end-to-end encryption between Flutter and the Laravel API. Toggle via `.env` — zero controller changes needed.

### Config

```
# .env
PAYLOAD_ENCRYPTION=false                  # set true to enable
PAYLOAD_ENCRYPTION_KEY=<64-hex-chars>     # 32-byte key as hex
```

### Wire format

```
base64( IV[12 bytes] + ciphertext + GCM-tag[16 bytes] )
```

Encrypted request body:
```json
{ "enc": "<base64 string>" }
```

Encrypted response body:
```json
{ "enc": "<base64 string>" }
```

### Middleware (auto-applied to all `api` routes)

| Middleware | File |
|---|---|
| `DecryptRequestPayload` | `app/Http/Middleware/DecryptRequestPayload.php` |
| `EncryptResponsePayload` | `app/Http/Middleware/EncryptResponsePayload.php` |

### Debug endpoints (non-production only)

```
POST /api/debug/encryption/encrypt
Body: { "phone": "080...", "password": "..." }
→ { "enc": "..." }

POST /api/debug/encryption/decrypt
Body: { "enc": "..." }
→ { "phone": "080...", "password": "..." }
```

### Flutter side

`EncryptionService` + `EncryptionInterceptor` — see `/tmp/flutter_encryption/`.

```dart
final dio = Dio();
dio.interceptors.add(EncryptionInterceptor(
  EncryptionService('1e7598a5d1f36cdeee74eafbb9592161d68fe70a38c14ce9b9dac61c00573a8f'),
));
```

pubspec: `encrypt: ^5.0.3`

---

## 2. Socket Authentication (Shared Secret)

Both Laravel projects share one `SOCKET_JWT_SECRET` so the Node.js server can verify tokens from either project without knowing their individual `JWT_SECRET`s.

### Env vars

```
# Both Laravel projects + Node.js .env
SOCKET_JWT_SECRET=46c226582a19632a35f261f65aa105a995729fcc4629cce9789804daaee596aa
```

### Get a socket token (Flutter — call after login)

```
GET /api/socket-token
Authorization: Bearer <main-jwt>
→ { "data": { "socket_token": "<30-min JWT>" } }
```

Controller: `app/Http/Controllers/API/V1/SocketTokenController.php`

- Token TTL: **30 minutes**
- Payload: `{ sub: borrower_id, company_id, iat, exp }`
- Signed with `SOCKET_JWT_SECRET` using HS256

### Flutter — connect to Node.js

```dart
final socket = io(NODE_URL, OptionBuilder()
  .setTransports(['websocket'])
  .setAuth({'token': socketToken, 'company_id': companyId})
  .build());
```

### Node.js verification

`node-bot-server/index.js` — verifies with `SOCKET_JWT_SECRET` (not the Laravel `JWT_SECRET`).  
Room name: `app:{borrower_id}`

---

## 3. Real-time Wallet Balance Updates

When any savings balance changes, the balance is pushed to the connected Flutter client instantly via Socket.IO.

### Flow

```
Transaction settles
  → Savings model updated hook fires
  → WalletBalanceBroadcaster::push($borrowerId, $savings)
  → POST http://node:3001/internal/wallet  (X-Bot-Token auth)
  → Node emits 'wallet_balance' to room app:{borrower_id}
  → Flutter updates balance UI
```

### Service

```php
// app/Services/WalletBalanceBroadcaster.php
// Called automatically by Savings::updated() observer — no manual calls needed.

// Manual call if needed:
WalletBalanceBroadcaster::push($borrowerId, $savings);
```

The `Savings` model fires this automatically whenever `available_balance` or `ledger_balance` changes.

### Flutter — listen for balance updates

```dart
socket.on('wallet_balance', (data) {
  final available = data['available_balance'];
  final ledger    = data['ledger_balance'];
  final currency  = data['currency'];      // 'NGN'
  final timestamp = data['timestamp'];
  // update your balance provider/state
});
```

### Node.js internal endpoint

```
POST http://localhost:3001/internal/wallet
Header: X-Bot-Token: <BOT_SOCKET_SECRET>
Body:
{
  "session_id":        "app:123",
  "available_balance": "45000.00",
  "ledger_balance":    "45000.00",
  "currency":          "NGN",
  "timestamp":         "2026-04-25T10:45:00+01:00"
}
```

---

## 4. Firebase Push Notifications (FCM)

### Architecture

- **`FcmService`** — pure Firebase sender, static methods, logs every send to `push_notification_logs`
- **`PushNotificationService`** — existing in-app/socket service; now also calls FCM automatically
- **Admin UI** — `/admin/notifications`
- Credentials: `config/firebase_credentials.json` (service account, project: `rexbank-61a51`)

### Register device token (Flutter — call after login)

```
POST /api/fcm-token
Authorization: Bearer <jwt>
Body: { "fcm_token": "<firebase-device-token>" }
```

Stored on `borrowers.fcm_token`.

### Send from code — FcmService (direct FCM, no socket)

```php
use App\Services\FcmService;

// To one borrower
FcmService::toUser($borrowerId, [
    'title' => 'Deposit Successful 🎉',
    'body'  => '₦50,000.00 has been credited to your wallet.',
    'type'  => 'deposit',   // used by Flutter for routing/icon
    'uri'   => '/wallet',   // deep link route
], [
    // any extra data — all values will be cast to string for FCM
    'transactionId' => 'txn_abc123',
    'amount'        => '50000.00',
    'status'        => 'success',
]);

// Broadcast to entire company
FcmService::broadcast($companyId, [
    'title' => 'System Maintenance',
    'body'  => 'We will be offline from 2am–3am.',
    'type'  => 'alert',
]);

// To a list of borrower IDs
FcmService::toMany([12, 45, 78], $companyId, [
    'title' => 'Special Offer',
    'body'  => 'Get 0% interest this week!',
    'type'  => 'promo',
    'uri'   => '/loans/apply',
]);
```

### Send via PushNotificationService (also fires FCM automatically)

```php
use App\Services\PushNotificationService;

app(PushNotificationService::class)->sendToBorrower(
    $borrowerId,
    'Repayment Received',
    '₦10,000 repayment posted to your loan.',
    ['type' => 'repayment', 'uri' => '/loans']
);
```

### Notification payload structure sent to Flutter

```json
{
  "notification": {
    "title": "Deposit Successful 🎉",
    "body":  "₦50,000.00 has been credited to your wallet."
  },
  "data": {
    "type":          "deposit",
    "uri":           "/wallet",
    "transactionId": "txn_abc123",
    "amount":        "50000.00",
    "status":        "success"
  }
}
```

> All `data` values are strings (FCM requirement). Cast numerics on Flutter side.

### Notification types (use consistently)

| type | Description |
|---|---|
| `general` | Default / uncategorized |
| `deposit` | Money credited |
| `withdrawal` | Money debited |
| `transfer` | Between wallets |
| `repayment` | Loan repayment |
| `airtime` | Airtime/data purchase |
| `savings` | Target savings event |
| `loan` | Loan status change |
| `promo` | Marketing/offer |
| `alert` | System alert |

### Logs table

`push_notification_logs` — every send is recorded:

| Column | Description |
|---|---|
| `company_id` | Which company |
| `sent_by_staff_id` | NULL = system-generated |
| `title`, `body`, `type`, `uri` | Notification fields |
| `data` | JSON extra payload |
| `target_type` | `user` or `broadcast` |
| `target_borrower_id` | Set for single-user sends |
| `success_count` | FCM delivery successes |
| `failure_count` | FCM delivery failures |

### Admin UI

`/admin/notifications` — send to all users or a specific borrower, pick type, add deep link and custom JSON data, view history with delivery counts.

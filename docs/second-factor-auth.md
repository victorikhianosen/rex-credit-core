# Second-Factor Authentication — Integration Guide

**Version:** 1.0  
**Date:** 2026-05-24  
**Applies to:** Borrower-facing API (`/api/*`)

---

## Overview

Two parallel second-factor mechanisms have been added to the borrower login flow:

| Client type | Second factor | Detection |
|---|---|---|
| **Mobile app** | Device binding (single device per account) | `x-device-id` header present |
| **Web browser** | Google Authenticator (TOTP) | `x-device-id` header absent |

The server auto-detects which path to use based on whether the `x-device-id` header is sent. **Mobile and web share the same `/api/customer/login` endpoint** — no route change needed.

---

## Required Request Headers (Mobile)

Mobile must send these headers on **every request** (not just login):

| Header | Example value | Description |
|---|---|---|
| `x-device-id` | `A1B2C3D4-E5F6-...` | Unique device identifier (UUID). Use the device's hardware ID or generate once and persist. |
| `x-platform` | `iPhone 14 / iOS 17.4` | Device name + OS (stored for display, not validated) |
| `x-appversion` | `2.4.1` | App version string |

> **Note:** The `x-device-id` header is the discriminator. If it is present, the server treats the request as mobile. If absent, it treats it as web. Web clients must never send this header.

---

## Login Flow

### POST `/api/customer/login`

**Request body** (unchanged):
```json
{
  "email": "user@example.com",
  "password": "secret123"
}
```
or phone-based:
```json
{
  "phone": "08012345678",
  "password": "secret123"
}
```

The response differs based on the outcome. The server always returns HTTP 200 and you must check the `status` field (or `data.status` depending on your wrapper).

---

## Mobile Login Outcomes

### Outcome 1 — Login successful (device recognised)

First-ever login on this device, or same device as last time: device is auto-registered and a full-access JWT is returned.

```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "access_token": "<jwt>",
    "token_type": "bearer",
    "expires_in": 86400,
    "borrower_id": 123,
    "first_name": "Ada",
    "last_name": "Obi",
    "device_bound": true,
    "totp_enabled": false,
    ...
  }
}
```

Use `access_token` as the Bearer token for all subsequent requests. **No further action needed.**

---

### Outcome 2 — New device detected

A different `x-device-id` is seen for the first time. A 6-digit OTP has been emailed to the borrower's registered email. A limited **pre-auth token** is returned — it cannot access protected routes.

```json
{
  "success": true,
  "message": "Device verification required",
  "data": {
    "status": "device_change_required",
    "pre_auth_token": "<limited-jwt>",
    "token_type": "bearer",
    "message": "A new device was detected. Check your email for a 6-digit code."
  }
}
```

**Mobile must:**
1. Show the user a screen to enter the 6-digit code from their email.
2. Call `POST /api/verify-device` (see below) with the pre-auth token + code.
3. On success, receive the full access token and proceed normally.

---

## Web Login Outcomes

### Outcome 1 — TOTP setup required (first-time)

The borrower has never set up Google Authenticator. They must complete setup before they can access any other route.

```json
{
  "success": true,
  "message": "2FA setup required",
  "data": {
    "status": "totp_setup_required",
    "pre_auth_token": "<limited-jwt>",
    "token_type": "bearer",
    "message": "Two-factor authentication setup is required to access your account."
  }
}
```

**Web must:**
1. Store the `pre_auth_token`.
2. Navigate the user to the 2FA setup screen.
3. Call `GET /api/auth/2fa/setup` (with `pre_auth_token` as Bearer) to get the QR code.
4. User scans QR with Google Authenticator app.
5. User enters the first 6-digit code.
6. Call `POST /api/auth/2fa/setup/confirm` → receive full access token + recovery codes.
7. Show recovery codes once (they cannot be retrieved again).

---

### Outcome 2 — TOTP verification required

The borrower has already set up Google Authenticator. They must verify their code before accessing any other route.

```json
{
  "success": true,
  "message": "2FA verification required",
  "data": {
    "status": "totp_required",
    "pre_auth_token": "<limited-jwt>",
    "token_type": "bearer"
  }
}
```

**Web must:**
1. Store the `pre_auth_token`.
2. Show a "Enter your authenticator code" screen.
3. Call `POST /api/auth/2fa/verify` (with `pre_auth_token` as Bearer) + 6-digit code.
4. On success, receive the full access token and proceed normally.

---

## All Second-Factor Endpoints

### Device Verification (Mobile)

#### POST `/api/verify-device`
Submit the emailed OTP to approve the new device.

**Authorization:** `Bearer <pre_auth_token>`  
**Headers:** `x-device-id: <new-device-id>` (must be sent)

**Request:**
```json
{
  "otp": "482917",
  "device_id": "A1B2C3D4-E5F6-..."
}
```

**Success (200):**
```json
{
  "success": true,
  "message": "Device verified. Login successful.",
  "data": {
    "access_token": "<full-jwt>",
    "token_type": "bearer"
  }
}
```

**Error (422):** OTP is wrong or expired — prompt user to resend.

---

#### POST `/api/verify-device/resend`
Re-send the device change OTP to the borrower's email.

**Authorization:** `Bearer <pre_auth_token>`  
**Headers:** `x-device-id: <new-device-id>`

**Request:**
```json
{
  "device_id": "A1B2C3D4-E5F6-..."
}
```

**Success (200):**
```json
{
  "success": true,
  "message": "A new verification code has been sent to your email."
}
```

---

### Google Authenticator / TOTP (Web)

#### GET `/api/auth/2fa/setup`
Returns the TOTP secret and QR code SVG to display to the user.

**Authorization:** `Bearer <pre_auth_token>`  
**No request body.**

**Success (200):**
```json
{
  "success": true,
  "message": "Scan the QR code with Google Authenticator, then confirm with a code.",
  "data": {
    "secret": "JBSWY3DPEHPK3PXP",
    "qr_code": "<svg>...</svg>",
    "otpauth_url": "otpauth://totp/AppName:user@example.com?secret=...&issuer=AppName"
  }
}
```

Render the `qr_code` SVG directly in the page. The user scans it with the Google Authenticator app (or any TOTP app — Authy, 1Password, etc.).

---

#### POST `/api/auth/2fa/setup/confirm`
Confirms the first TOTP code, enables 2FA, and returns the full JWT + recovery codes.

**Authorization:** `Bearer <pre_auth_token>`

**Request:**
```json
{
  "code": "482917"
}
```

**Success (200):**
```json
{
  "success": true,
  "message": "2FA enabled successfully.",
  "data": {
    "access_token": "<full-jwt>",
    "token_type": "bearer",
    "recovery_codes": [
      "ABCD-EFGH",
      "IJKL-MNOP",
      "QRST-UVWX",
      "YZA1-B2C3",
      "D4E5-F6G7",
      "H8I9-J0K1",
      "L2M3-N4O5",
      "P6Q7-R8S9"
    ],
    "message": "Save these recovery codes somewhere safe — they will not be shown again."
  }
}
```

> **Important:** Display the 8 recovery codes to the user exactly once. They should save them somewhere safe (printed, password manager). They cannot be retrieved again — only regenerated.

---

#### POST `/api/auth/2fa/verify`
Verifies the TOTP code during login (after receiving `totp_required` status).

**Authorization:** `Bearer <pre_auth_token>`

**Request:**
```json
{
  "code": "482917"
}
```

**Success (200):**
```json
{
  "success": true,
  "message": "Login successful.",
  "data": {
    "access_token": "<full-jwt>",
    "token_type": "bearer"
  }
}
```

**Error (422):** Code is wrong or expired (TOTP codes are only valid for 30 seconds; allow a 1-code drift window).

---

#### POST `/api/auth/2fa/recover`
Allows login using a recovery code when the user has lost access to their authenticator app.  
**This disables 2FA** — the user must re-setup after logging in.

**Authorization:** `Bearer <pre_auth_token>`

**Request:**
```json
{
  "recovery_code": "ABCD-EFGH"
}
```

**Success (200):**
```json
{
  "success": true,
  "message": "Recovery successful.",
  "data": {
    "access_token": "<full-jwt>",
    "token_type": "bearer",
    "warning": "2FA has been disabled. Please re-enable it from your security settings."
  }
}
```

> Show the `warning` message to the user. They need to go through 2FA setup again on next login.

---

#### POST `/api/auth/2fa/disable`
Disables Google Authenticator for the account.

**Authorization:** `Bearer <full-access-jwt>` (requires completed 2FA)

**Request** (provide either `code` or `recovery_code`, not both):
```json
{
  "code": "482917"
}
```
or:
```json
{
  "recovery_code": "ABCD-EFGH"
}
```

**Success (200):**
```json
{
  "success": true,
  "message": "2FA disabled."
}
```

---

#### POST `/api/auth/2fa/regenerate-recovery-codes`
Generates 8 new recovery codes, invalidating all previous ones.

**Authorization:** `Bearer <full-access-jwt>` (requires completed 2FA)

**Request:**
```json
{
  "code": "482917"
}
```

**Success (200):**
```json
{
  "success": true,
  "message": "Recovery codes regenerated.",
  "data": {
    "recovery_codes": ["ABCD-EFGH", "..."],
    "message": "Save these codes somewhere safe — they will not be shown again."
  }
}
```

---

## Token Types

| Token type | What it grants | How to tell |
|---|---|---|
| **Pre-auth token** | Access to 2FA/device verification endpoints only. Accessing any other protected route returns HTTP 403. | Response contains `pre_auth_token` key (not `access_token`) |
| **Full access token** | Normal access to all protected routes | Response contains `access_token` key |

Both are standard JWT Bearer tokens. Send them the same way: `Authorization: Bearer <token>`.

---

## Error Responses

### 403 — Second factor required (full token needed)

If a pre-auth token is used to access a protected route:

```json
{
  "status": "totp_required",
  "message": "2FA verification is required."
}
```
or for mobile:
```json
{
  "status": "device_verification_required",
  "message": "Please verify your device before continuing."
}
```

**Action:** Send the user back to the verification screen.

### 401 — Unauthenticated
Token is missing, expired, or invalid. User must log in again.

### 422 — Validation / business error
Wrong OTP/TOTP code, already-used recovery code, etc. The `message` field explains the specific problem.

---

## Complete Flow Diagrams

### Mobile — First Login (new device or existing device)

```
App                          Server
 |                              |
 |  POST /customer/login        |
 |  Headers: x-device-id, x-platform
 |----------------------------->|
 |                              | Credentials OK
 |                              | Device matches (or first time) → register
 |  { access_token: "..." }     |
 |<-----------------------------|
 |  Store token, proceed        |
```

### Mobile — New Device Detected

```
App                          Server
 |                              |
 |  POST /customer/login        |
 |  Headers: x-device-id (new) |
 |----------------------------->|
 |                              | Credentials OK, device mismatch
 |                              | OTP emailed to borrower
 |  { status: "device_change_required",
 |    pre_auth_token: "..." }  |
 |<-----------------------------|
 |  Show OTP entry screen       |
 |                              |
 |  POST /verify-device         |
 |  Bearer: pre_auth_token      |
 |  { otp: "482917",            |
 |    device_id: "..." }        |
 |----------------------------->|
 |                              | OTP valid, new device registered
 |  { access_token: "..." }     |
 |<-----------------------------|
 |  Store token, proceed        |
```

### Web — First-Time 2FA Setup

```
Browser                      Server
 |                              |
 |  POST /customer/login        |
 |  (no x-device-id header)    |
 |----------------------------->|
 |                              | Credentials OK, no TOTP setup
 |  { status: "totp_setup_required",
 |    pre_auth_token: "..." }  |
 |<-----------------------------|
 |  Show setup screen           |
 |                              |
 |  GET /auth/2fa/setup         |
 |  Bearer: pre_auth_token      |
 |----------------------------->|
 |  { secret, qr_code (SVG) }  |
 |<-----------------------------|
 |  User scans QR with app      |
 |  User enters first code      |
 |                              |
 |  POST /auth/2fa/setup/confirm|
 |  Bearer: pre_auth_token      |
 |  { code: "482917" }         |
 |----------------------------->|
 |                              | TOTP verified, 2FA enabled
 |  { access_token: "...",      |
 |    recovery_codes: [...] }  |
 |<-----------------------------|
 |  Show recovery codes once    |
 |  Store access_token, proceed |
```

### Web — Subsequent Login (TOTP enabled)

```
Browser                      Server
 |                              |
 |  POST /customer/login        |
 |  (no x-device-id header)    |
 |----------------------------->|
 |                              | Credentials OK, TOTP enabled
 |  { status: "totp_required",  |
 |    pre_auth_token: "..." }  |
 |<-----------------------------|
 |  Show "Enter 2FA code" screen|
 |                              |
 |  POST /auth/2fa/verify       |
 |  Bearer: pre_auth_token      |
 |  { code: "482917" }         |
 |----------------------------->|
 |                              | TOTP code valid
 |  { access_token: "..." }    |
 |<-----------------------------|
 |  Store token, proceed        |
```

---

## Summary of Changes to Login Response

The `POST /customer/login` response **now requires a `status` check** before assuming login is complete.

| `status` field | Who gets it | What to do |
|---|---|---|
| *(absent / normal response)* | Mobile — device OK | Login complete, use `access_token` |
| `device_change_required` | Mobile — new device | Show OTP entry screen, use `pre_auth_token` |
| `totp_setup_required` | Web — no 2FA yet | Navigate to 2FA setup, use `pre_auth_token` |
| `totp_required` | Web — 2FA enabled | Show code entry screen, use `pre_auth_token` |

---

## Notes for Both Teams

- **Token storage:** Store `access_token` securely (Keychain on iOS, Keystore on Android, httpOnly cookie or secure session on web). Never store in localStorage.
- **Token expiry:** Tokens expire per the existing JWT TTL. On 401, redirect to login.
- **Existing sessions:** Active tokens issued before this update will not have the required claims and will return 403 on protected routes. Users will need to log in again once deployed.
- **TOTP app:** Google Authenticator is recommended but any TOTP-compatible app works (Authy, Microsoft Authenticator, 1Password, etc.).
- **Recovery codes:** Each code can only be used once. After use, 2FA is disabled and the user must re-setup. Advise users to store all 8 codes safely.

# App Version Enforcement — Mobile Integration Guide

**Version:** 1.0  
**Date:** 2026-05-24  
**Applies to:** Mobile app only (`x-appversion` header required)

---

## Overview

The API now checks the version of the mobile app on every request. This allows the backend to:

- **Block** outdated app versions that are no longer safe or functional (forced update)
- **Nudge** users on older-but-still-working versions to update (soft update)

Web clients are **not affected** — the check only runs when the `x-appversion` header is present.

---

## Required Header

Mobile must send this header on **every request** (not just login):

| Header | Example | Description |
|---|---|---|
| `x-appversion` | `2.4.1` | The current installed version of the app. Must follow semantic versioning: `major.minor.patch` |

---

## Behaviour Summary

| Client version | Outcome |
|---|---|
| Below `min_version` | **Blocked** — HTTP 426, must update before any API call works |
| Between `min_version` and `current_version` | **Allowed** — response includes `update_available: true` |
| Equal to or above `current_version` | **Allowed** — no change to response |

---

## Forced Update (HTTP 426)

When the app version is below the minimum required, **every API call** (including login) returns HTTP **426 Upgrade Required**. No data is returned.

**Response:**
```json
{
  "status": "error",
  "message": "Your app version is no longer supported. Please update to continue.",
  "error_code": "FORCED_UPDATE",
  "update_required": true,
  "update_available": true,
  "min_version": "2.0.0",
  "current_version": "2.4.1"
}
```

**What mobile must do:**
- Intercept all API responses and check for HTTP status `426` **or** `error_code === "FORCED_UPDATE"`
- Show a non-dismissable screen telling the user they must update
- Deep-link or redirect to the App Store / Google Play store listing
- Do not allow the user to proceed until they update

> **Tip:** Add a global HTTP interceptor (Axios interceptor, Dio interceptor, etc.) that catches 426 at the app level. This way you don't need to handle it in every individual API call.

---

## Soft Update (Update Available)

When the app version is above the minimum but below the latest released version, the request succeeds normally. However, every API response will include two extra fields injected at the top level of the JSON body:

```json
{
  "status": "success",
  "message": "...",
  "data": { ... },
  "update_available": true,
  "latest_version": "2.4.1"
}
```

**What mobile must do:**
- Check every API response for `update_available === true`
- If present, show a **dismissable** banner or dialog prompting the user to update
- The user should be able to continue using the app without updating
- Do not show the banner repeatedly on every screen — show once per session or once per day

> **Suggested UX:** A sticky banner at the top of the home screen with a "Update Now" button that links to the store. The user can dismiss it and continue.

---

## Implementation Checklist for Mobile

### Recommended: Global HTTP Interceptor

Handle both cases in a single place rather than duplicating logic in every API call.

**Example (pseudocode):**
```
onResponse(response):
    if response.status == 426 or response.body.error_code == "FORCED_UPDATE":
        showForcedUpdateScreen()
        blockNavigation()
        return

    if response.body.update_available == true:
        storeFlag(updateAvailable: true, latestVersion: response.body.latest_version)
        // Show banner on next home screen render
```

### Checklist

- [ ] Send `x-appversion` header on every API request
- [ ] Global interceptor catches HTTP 426 and shows forced update screen
- [ ] Forced update screen is non-dismissable and links to the store
- [ ] Global interceptor reads `update_available` flag from any successful response
- [ ] Soft update banner is shown on home screen when flag is set
- [ ] Soft update banner is dismissable and links to the store
- [ ] Neither forced nor soft update logic breaks existing API error handling

---

## Version Format

Versions must follow **semantic versioning**: `major.minor.patch` (e.g. `2.4.1`).

The comparison is done with standard version ordering:
```
1.0.0  <  1.0.1  <  1.1.0  <  2.0.0
```

Do **not** send formats like `v2.4.1` (with a `v` prefix), `2.4`, or `24`. Only `major.minor.patch` is supported.

---

## Server-side Configuration

The backend team manages these values in the server environment. No mobile code changes are needed when the server bumps a version — the next API call from the app will reflect the new requirement automatically.

| Env key | Example | Meaning |
|---|---|---|
| `APP_MIN_VERSION` | `2.0.0` | Below this → forced update (HTTP 426) |
| `APP_CURRENT_VERSION` | `2.4.1` | Below this (but ≥ min) → soft update nudge |
| `APP_VERSION_CHECK_ENABLED` | `true` | Set `false` to disable all version checks |

---

## Examples

### Scenario 1 — User on very old app (1.8.0), min is 2.0.0

Every API call returns 426. The user cannot log in or access anything.

```
x-appversion: 1.8.0
→ HTTP 426
→ { "error_code": "FORCED_UPDATE", "min_version": "2.0.0", ... }
```

### Scenario 2 — User on 2.2.0, current is 2.4.1, min is 2.0.0

All API calls succeed. Every response includes the update nudge.

```
x-appversion: 2.2.0
→ HTTP 200
→ { "status": "success", "data": {...}, "update_available": true, "latest_version": "2.4.1" }
```

### Scenario 3 — User on latest (2.4.1)

All API calls succeed. No extra fields added.

```
x-appversion: 2.4.1
→ HTTP 200
→ { "status": "success", "data": {...} }
```

### Scenario 4 — Web browser (no header)

Version check is skipped entirely. Normal response.

```
(no x-appversion header)
→ HTTP 200
→ { "status": "success", "data": {...} }
```

# WhatsApp Bot Session Notes

Date: 2026-04-12

## Scope

This session covered WhatsApp bot product behavior, banking flows, identity verification, scaling, and operational hardening.

## Main Changes Discussed and Implemented

### Intent and conversation handling

- Added a machine-readable WhatsApp intent catalog.
- Integrated the catalog into the intent classifier and orchestrator.
- Added rule-based intent matching with confidence scoring and ambiguity fallback.
- Improved direct matching for:
  - balance checks
  - transaction history
  - account number requests
  - structured send-money prompts
- Added first-pass Nigerian Pidgin understanding and reply styling.
- Centralized reply rendering.

### Registration and identity verification

- Confirmed QoreID exists in the codebase for BVN and NIN verification.
- Added `POST /api/kyc/validate-nin`.
- Added QoreID face match support for:
  - `POST /api/kyc/validate-bvn-face`
  - `POST /api/kyc/validate-nin-face`
- Preserved the old `/register` flow for mobile app compatibility.
- Strengthened WhatsApp registration instead:
  - now requires `dob`
  - verifies provided `NIN` or `BVN` with QoreID before registration continues

### Bills and payments

- BuyPower adapter was reviewed and patched for:
  - airtime
  - data plan retrieval and vending
  - TV bouquet retrieval
  - electricity meter validation and vending
  - customer transaction retrieval
- Added Postman-ready TV endpoints.
- Fixed payload mismatches in `BillsController`.

### Statement extraction

- Built deterministic statement extraction API:
  - `POST /api/bank-statements/extract`
- Added bank-specific parsers and resolver architecture for multiple statement layouts.
- Implemented dedicated PDF parsers for:
  - Fidelity
  - GTBank
  - Opay
  - Rex
  - Sterling
  - First Bank

### WhatsApp purchasing flows

- Patched WhatsApp airtime and data flows to use the provider control GL and provider balance checks.
- Data flow now fetches and shows real plans instead of guessing.
- Compacted WhatsApp data-plan replies into a shortlist.

### Feedback capture

- Added a WhatsApp feedback flow.
- Added persistent storage for customer feedback.
- Added admin feedback listing to `/admin/whatsapp`.

### Audio support

- Implemented WhatsApp audio input support.
- Voice notes are transcribed to text before bot handling.

### Scaling work

- Assessed current WhatsApp bot scalability and confirmed it was not ready for very large traffic in its original synchronous form.
- Implemented queue-first inbound processing:
  - inbound messages stored in `whatsapp_inbound_messages`
  - processing moved into `ProcessWhatsAppInboundMessageJob`
  - idempotency by unique WhatsApp `message_id`
- Implemented Redis-backed hot session storage in `ConversationSessionService`.
- Kept MySQL `bot_conversations` as a shadow store for admin visibility and fallback.

## Important Operational Notes

### App still works with `QUEUE_CONNECTION=sync`

- The new queued WhatsApp processing will still function if queue connection is still `sync`.
- In that mode, Laravel runs the job inline during the request.
- This preserves functionality but does not provide the intended scaling benefit.

### Required migration

The new inbound message path depends on the inbound message table existing.

Run:

```bash
php artisan migrate
```

### Redis is recommended but not mandatory immediately

For real async scaling and Redis-backed session state, production or local development should eventually use:

```env
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
WHATSAPP_SESSION_STORE=redis
```

If these are not set yet, the system should still work, but not at the intended scale profile.

## Specific Bug Fixes from the Session

- Fixed missing `Journal` import in `BillsController`.
- Fixed WhatsApp send-money flow where the bot kept re-asking for the beneficiary account number after it had already been captured.
  - Root cause: mismatch between `recipient_account` / `recipient_bank` and `account_number` / `bank_code`
  - Added alias handling and bank-name-to-bank-code resolution

## Files Added

- `app/Models/WhatsAppFeedback.php`
- `database/migrations/2026_04_11_120000_create_whatsapp_feedback_table.php`
- `app/Services/WhatsApp/Actions/FeedbackAction.php`
- `app/Services/WhatsApp/AudioTranscriptionService.php`
- `app/Models/WhatsAppInboundMessage.php`
- `database/migrations/2026_04_12_000001_create_whatsapp_inbound_messages_table.php`
- `app/Jobs/ProcessWhatsAppInboundMessageJob.php`

## Files Updated

- `app/Services/WhatsApp/OpenAIIntentService.php`
- `app/Services/WhatsApp/BotOrchestrator.php`
- `app/Services/WhatsApp/ReplyRenderer.php`
- `app/Services/WhatsApp/ConversationSessionService.php`
- `app/Services/WhatsApp/Actions/RegisterAction.php`
- `app/Services/WhatsApp/Actions/BuyAirtimeAction.php`
- `app/Services/WhatsApp/Actions/BuyDataAction.php`
- `app/Services/WhatsApp/Actions/SendMoneyAction.php`
- `app/Http/Controllers/WhatsAppWebhookController.php`
- `app/Http/Controllers/WhatsAppAdminController.php`
- `resources/views/admin/whatsapp/index.blade.php`
- `config/whatsapp_intents.php`
- `config/services.php`
- `app/Services/QoreIdVerificationService.php`
- `app/Http/Controllers/API/V1/KycController.php`
- `routes/api.php`
- `app/Http/Controllers/BillsController.php`

## Recommended Next Steps

1. Run pending migrations.
2. If ready for true async behavior, move queue connection to Redis and run workers.
3. Add worker/process monitoring for:
   - queue lag
   - failed jobs
   - WhatsApp inbound processing errors
4. Add admin controls for feedback review state:
   - new
   - reviewed
   - resolved
5. Further harden bank-name normalization for send-money prompts.

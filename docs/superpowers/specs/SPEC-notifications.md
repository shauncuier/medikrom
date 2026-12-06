# Spec: notifications — V1

Status: **implemented** (approved 2026-12-07; owner: "complete major part as soon as possible"; Claude's recommendations apply to open questions). Module id: `notifications` ([capability map](capability-map.md)). Date: 2026-12-07.
Source rules: [`BUILD-SPEC.md`](../../BUILD-SPEC.md) §2 rule 4, §17; market report (SMS ৳0.15–0.65, BTRC-authorised aggregators only, feature phones ~half of new handsets); [`UX-STRATEGY.md`](../../UX-STRATEGY.md) §6 (SMS ≤ 1 Bangla segment, no clinical text).

## Assumptions I'm making

1. We build **on Laravel's own notification system** (`Notification` classes, `Notifiable`, `database` channel for the inbox, `mail` channel for email) and add **one custom `sms` channel**. No second notification framework.
2. **SMS provider is not chosen yet** (owner decision D5). V1 ships an `SmsGateway` interface with a **log driver** (default, writes a masked line) and a **fake** for tests. A real aggregator driver is a small follow-up once a provider is picked.
3. SMS and email are **always queued** (database queue now), with retries and backoff; in-app inbox rows are written immediately.
4. **Templates live in code** (`lang/en` and `lang/bn`, same keys, parity-tested) in V1. Admin-editable overrides (spec §17) wait for `admin-console`.
5. The recipient's language is their `users.locale` (null → `bn` for SMS to patients? see Open Questions) — or, for people without an account (guest patients), the language passed by the caller.
6. Only the **plumbing** and two real events ship now: `otp.code` (needed by `identity` next) and `invitation.sent` (needed by `workspaces`). Other events (bookings, prescriptions, billing…) are added by the modules that own them, using this module.
   → Correct any of these now, or I'll proceed with them.

## Objective

Give every Medikrom module one safe way to tell a person something — by SMS, email or the in-app inbox — in their language, without ever leaking clinical details, and with a record of what was sent.

**Why it matters:** in Bangladesh the SMS is often the patient's _only_ contact with the product (feature phones, low app use), and the assistant relies on it to tell patients their serial. Logins depend on SMS codes. A wrong or leaky message is a privacy breach (health data is "sensitive" under PDPO 2025).

**Users:** other modules (they send), people receiving messages, and later admins (delivery logs, template overrides).

## Behaviour

### Sending

- Modules send with Laravel notifications: `$user->notify(new OtpCode(...))`, or for people without an account, `Notification::route('sms', '+8801…')->notify(...)`.
- Each notification class declares its **event key** (e.g. `otp.code`), its channels, and its template variables. Variables are typed and whitelisted per event; anything else is rejected in tests.
- **Channel rules:**
    - `sms`: recipient must be a normalised BD mobile `+8801[3-9]XXXXXXXX`; body built from the template in the recipient's language; must pass the **SMS content guard** (below); queued; logged in `sms_logs`.
    - `mail`: Laravel mailables with EN/BN templates; queued; logged in `email_logs` (to, event, status, message id — no body).
    - `database` (inbox): stores event key + variables (not rendered text), rendered at read time in the reader's current language.
- **Retries:** SMS/email jobs retry 3 times with backoff (30 s, 2 min, 10 min); final failure marks the log row `failed` with a provider error code (no message body).

### SMS content guard (spec rule 4)

- Templates for SMS may only use variables declared **SMS-safe** for that event: codes, serial numbers, times, chamber name, short links. Never diagnosis, medicine, test names, prescription text, or (for consent codes) the doctor's name.
- Rendered SMS length: **≤ 70 Unicode characters for Bangla / 160 for English** (one segment) by default; an event may declare up to 2 segments. Over-length fails in tests and is truncated-with-link in production (never cut mid-variable).
- OTP values are **masked in logs** (`otp.code` → `******`).

### Logs (`sms_logs`, `email_logs`)

- `sms_logs`: id, event, recipient phone **hashed + last 4 digits**, locale, segments, provider, provider message id, status (`queued`, `sent`, `failed`), error code, workspace (nullable), created_at/updated_at. **Never the message body.**
- `email_logs`: id, event, recipient email hashed + domain, locale, status, provider message id, error code, workspace (nullable), timestamps. No body.
- Tenant: rows carry a workspace when sent inside one; platform-level otherwise (like `audit_logs`; read via `Tenancy::system()` / admin later).

### Inbox

- `GET /notifications` (Inertia page): list newest first, unread first; mark one/all read. Bangla/English per viewer. Empty state.
- Header bell with unread count (shared prop, lazy).

### Audit

- `Audit::record` for sensitive sends only: `notification.otp_sent` (no code), `notification.invitation_sent`.

## Tech Stack

Laravel 13 notifications + queues (database driver now, Redis later), Mail (log mailer in dev), Pest 5, Inertia/React for the inbox. No new Composer/NPM dependencies in V1 (real SMS driver may add an HTTP client usage only — Laravel's `Http` facade).

## Commands

```
Tests:      php artisan test --compact --filter=Notification
Queue (dev): php artisan queue:work --tries=3
Full gate:  composer ci:check && npm run build && npm run e2e
```

## Project Structure

```
app/Domain/Notifications/
  Channels/SmsChannel.php            custom channel
  Sms/SmsGateway.php                  interface: send(SmsMessage): SmsResult
  Sms/LogSmsGateway.php               default driver (masked log line)
  Sms/SmsMessage.php, SmsResult.php
  SmsContentGuard.php                 variable whitelist + length rules
  Logs/SmsLog.php, Logs/EmailLog.php  models
  Notifications/OtpCode.php           event otp.code
  Notifications/InvitationSent.php    event invitation.sent
config/notifications_medikrom.php     driver, retries, segment limits
lang/{en,bn}/notifications.php        templates (parity-tested)
resources/js/pages/notifications/index.tsx  inbox
tests/Feature/Notifications/*
```

## Code Style

```php
Notification::route('sms', $phone)
    ->notify(new OtpCode(code: $code, locale: 'bn'));

final class OtpCode extends MedikromNotification
{
    public const EVENT = 'otp.code';
    /** @return list<string> */
    public function via(object $notifiable): array { return ['sms']; }
    /** @return array{code: string} */
    public function variables(): array { return ['code' => $this->code]; }
}
```

## Testing Strategy

- Pest feature tests with `Notification::fake()` for "who gets what", and with the real channel + a **fake `SmsGateway`** for rendering/guard/log behaviour.
- Template parity (EN/BN keys + placeholders) via the existing parity test.
- Guard tests: forbidden variable in an SMS template fails; Bangla body > 70 chars fails; OTP masked in log; no body in `sms_logs`/`email_logs`.
- Queue: jobs are queued, retried with the configured backoff, final failure marks the log `failed`.
- Inbox: page renders EN/BN, marks read, unread count prop; axe + 360 px in e2e.

## Boundaries

- **Always:** queue SMS/email; log without bodies; mask OTPs; every template in EN and BN; SMS through the guard.
- **Ask first:** choosing/adding the SMS provider (D5) and its credentials; adding Redis/Horizon; sending marketing/promotional SMS (BTRC rules).
- **Never:** clinical details or prescriptions in SMS/email subject/body; doctor name in consent-code SMS; raw phone numbers or message bodies in logs; real credentials in code or tests; sending to real numbers from local/testing/e2e.

## Success Criteria

1. `Notification::route('sms', '+8801712345678')->notify(new OtpCode(...))` queues a job that sends through the configured `SmsGateway`; the log driver writes a masked line; an `sms_logs` row is `sent` with hashed phone + last 4.
2. A Bangla OTP SMS renders in ≤ 70 characters; an English one in ≤ 160.
3. The SMS content guard rejects an SMS template that uses a non-whitelisted variable (test).
4. No message body or raw phone/email appears in `sms_logs`, `email_logs`, or application logs (tests).
5. Failed sends retry 3× and end `failed` with an error code.
6. `/notifications` inbox works in EN/BN with unread count, mark read, empty state; axe clean; 360 px safe.
7. `notification.otp_sent` / `notification.invitation_sent` audit rows written (no code values).
8. `composer ci:check` and `npm run e2e` green; STATUS + capability map updated.

## Out of Scope (Deferred)

- Real SMS aggregator driver → after owner picks a provider (D5).
- Admin template overrides, delivery dashboard → `admin-console`.
- Booking/prescription/billing events → their modules.
- Redis/Horizon, push notifications, WhatsApp → later.
- Appointment reminder scheduler → `front-desk`.

## Open Questions

1. **Default SMS language for patients without an account:** Bangla always, or the language the front desk chose for that patient? My recommendation: Bangla by default, overridable per patient later.
2. **Sender ID:** use a masked sender name ("Medikrom", needs BTRC approval and costs more) or a non-masked number? My recommendation: decide with the provider (D5); code supports both.

## Decisions on open questions

1. SMS to people without an account: **Bangla by default**; per-patient language later.
2. Sender ID: decided with the SMS provider (D5); the gateway interface supports masked and non-masked.

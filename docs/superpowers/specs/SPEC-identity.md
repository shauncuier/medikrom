# Spec: identity — V1

Status: **implemented** 2026-12-09 (approved by default 2026-12-07; owner asked to "complete major part as soon as possible"; Claude's recommendations apply; owner may still change anything). Deviations and choices where the spec was silent are listed under [Implementation notes](#implementation-notes). Module id: `identity` ([capability map](capability-map.md)).
Sources: [`BUILD-SPEC.md`](../../BUILD-SPEC.md) §10; [`USER-FLOWS.md`](../../USER-FLOWS.md) F1–F3; [`UX-STRATEGY.md`](../../UX-STRATEGY.md); market report (phone-first users, feature phones, SMS cost).

## Assumptions

1. Web only in V1 (Fortify, session cookies). Sanctum tokens for mobile/desktop wait for the apps (`clinic-server` era).
2. A person signs up and signs in with **a Bangladeshi mobile number or an email**. Phone is the primary path; email stays for people who prefer it.
3. Phone sign-up and phone password-reset use a **6-digit SMS code** sent through `notifications` (`OtpCode`, log driver until the SMS provider is chosen).
4. Fortify's existing 2FA (TOTP + recovery codes) and passkeys stay; we add a platform setting **require MFA for staff** (off in local/testing/e2e, on in production by default).
5. `users.email` becomes nullable; `users.phone` is added (nullable, unique, normalised `+8801…`). At least one of the two is required. The base users migration is still editable? **No** — `main` has shipped migrations; use a **new** migration (forward-only).
6. Onboarding ("I am a doctor" → create practice; "I work for a doctor" → accept invitation) belongs to `workspaces`, the next module. Identity ends at "signed in, verified".

## Objective

Let doctors, assistants and patients get into Medikrom quickly and safely with the phone they already have, in Bangla or English, and keep accounts safe from guessing, stolen sessions and lost devices.

## Behaviour

### Sign-up

- Form: name, **phone or email** (one field "Mobile number or email", auto-detected), password (8–128, ≥ 1 letter and ≥ 1 number; uncompromised check via `Password::uncompromised()` **only in production** — needs internet), language from the current locale.
- Phone → create user unverified, send OTP (6 digits, valid 10 min, 5 attempts, resend after 60 s, max 5 sends/hour per phone and per IP) → `/verify-phone` screen → verified → signed in.
- Email → Fortify's email verification link (existing).
- Duplicate phone/email → generic "That number or email is already registered. Sign in or reset your password." (no account enumeration beyond what Fortify already does).

### Sign-in

- Field "Mobile number or email" + password. Phone input accepts `01…`, `+880…`, Bangla digits.
- Unverified phone accounts are sent to `/verify-phone` after correct password.
- **Lockout:** 5 failed attempts per account → locked 15 min (message says when to retry); plus rate limit per IP (Fortify limiter, 10/min). Lockouts audited (`security.login_locked`).
- Successful sign-in audited (`auth.login`), failed attempts **not** audited individually (logs only), to avoid flooding.

### Password reset

- Email accounts: Fortify link (existing).
- Phone accounts: enter phone → OTP → new password. Same limits as sign-up OTP. Reset revokes all other sessions (`auth.password_reset` audited).
- Change password (settings) also revokes other sessions (`auth.password_changed`).

### Sessions

- Settings → **Sessions**: list this user's active sessions (device/browser from user agent, approximate time, "this device"), revoke one, revoke all others. Uses the existing `sessions` table (database driver). Audited `auth.session_revoked`.
- Logout clears `df_tenant` cookie (review leftover) and audits `auth.logout`.

### MFA for staff

- Setting `security.require_mfa_for_staff` (config/env now; admin UI later). When on, any user with a workspace membership or `DOCTOR`/`SUPER_ADMIN` platform role who hasn't confirmed 2FA is redirected to Settings → Security after sign-in until they enable it (passkey counts as MFA). Patients-only accounts are exempt.

### Language

- Guest choice carries into sign-up and sign-in (already built). OTP SMS in the account's locale, Bangla when none.

### Data

- New migration: `users.phone` (string 16, nullable, unique), `users.phone_verified_at` (nullable), `users.email` nullable, `users.locked_until` (nullable datetime), `users.failed_logins` (unsigned small int, default 0).
- `otp_codes` table: id, purpose (`signup`|`reset`), phone hash, code hash (bcrypt/argon), attempts, expires_at, consumed_at, created_at. Never store the raw code.

## Tech Stack

Fortify 1.x (existing), Laravel rate limiter, `App\Support\Phone` (from `notifications`), notifications `OtpCode`, Audit service, Inertia React pages (auth layout), Pest + Playwright.

## Project Structure

```
app/Domain/Auth/            Otp/OtpService.php, Otp/OtpCode model, Lockout.php, Sessions/…
app/Actions/Fortify/        CreateNewUser (phone|email), ResetUserPassword (existing)
app/Http/Controllers/Auth/  VerifyPhoneController, PhonePasswordResetController
app/Http/Controllers/Settings/SessionsController
resources/js/pages/auth/    verify-phone.tsx, forgot-password-phone.tsx (or a combined forgot page)
resources/js/pages/settings/sessions.tsx
tests/Feature/Auth/*, e2e/auth.spec.ts
```

## Testing Strategy

Feature tests for every flow (sign-up phone/email, verify OTP right/wrong/expired/too many, resend throttle, login phone/email, lockout and unlock, phone reset, sessions list/revoke, logout clears cookie, MFA-required redirect, patient exempt), enum-value pin tests (review leftover), audit rows written without codes/phones. E2E: phone sign-up → verify (read OTP from the log driver / test hook only in e2e env) → dashboard in Bangla; axe + 360 px on new pages.

## Boundaries

- **Always:** hash OTPs and phone lookups; rate-limit every OTP send and check; audit sensitive auth events without secrets; EN/BN strings.
- **Ask first:** Google sign-in; Sanctum/mobile tokens; changing password rules.
- **Never:** store raw OTPs or passwords; reveal whether a number/email exists beyond Fortify's defaults; send real SMS outside production; weaken existing 2FA/passkeys.

## Success Criteria

1. A new user signs up with `01712345678`, receives a 6-digit code via the SMS log driver, verifies, and lands signed in — in Bangla and English.
2. Sign-in works with phone or email; 5 wrong passwords lock the account for 15 min; the 6th attempt with the right password is refused until unlock.
3. Phone password reset works end to end and revokes other sessions.
4. Settings → Sessions lists and revokes sessions; logout clears `df_tenant`.
5. With MFA-for-staff on, a doctor without 2FA is sent to Security; a patient is not.
6. OTPs are never stored or logged raw; audit rows hold no phone or code.
7. `composer ci:check` + `npm run e2e` green; STATUS + capability map updated.

## Out of Scope (Deferred)

Sanctum tokens/refresh rotation (apps), Google sign-in, admin MFA reset UI (`admin-console`), breached-password check outside production, onboarding/invitations (`workspaces`).

## Open questions (answered by default)

1. Should patients be able to sign up themselves in V1? **Yes** (needed for online booking later); they simply have no workspace.
2. Email optional for doctors? **Yes** — phone is enough; email can be added later in settings.

## Implementation notes

Deviations and conservative choices made while building (2026-12-09):

1. **Password rule** follows this spec exactly (8–128, a letter and a number; `uncompromised()` in production only). This **relaxes** the starter kit's production default (12 characters, mixed case, symbols). Owner to confirm.
2. **Enumeration:** unknown accounts lock after 5 failures too (cache only, no audit row), so a lockout message never proves an account exists. A phone reset for an unknown number stores an unsent code, so every later answer (wrong code, too many attempts) matches a registered number. Fortify's own email reset still says when an email is unknown (Fortify default, allowed here).
3. **Login limiter** is per IP only (10/min, `SECURITY_LOGIN_ATTEMPTS_PER_MINUTE`); the old 5/min per email+IP limiter was dropped because the lockout covers per-account guessing. The Playwright server raises the limit to 120.
4. **Revoking one session also rotates the remember-me token**, so "remember me" cookies on every other device stop working too (otherwise a revoked device could sign back in). Password change and both resets do the same.
5. **Email reset (Fortify link) also revokes every session** and is audited `auth.password_reset` with `channel: mail`; the phone reset uses `channel: sms` and also marks the phone verified.
6. **Extra audit action** `auth.phone_verified` (not listed above). Audit metadata holds ids/counts only (`failures`, `minutes`, `channel`, `sessions_revoked`, `scope`, `count`, `remember`).
7. **Routes:** the phone reset lives at `/password/phone`, `/password/phone/reset`, `/password/phone/resend` (Fortify's `reset-password/{token}` would capture `reset-password/phone`). The forgot-password page is one field: an `@` goes to the email link, anything else to the SMS code.
8. **Fortify username field is `login`** ("Mobile number or email"); `Fortify::confirmPasswordsUsing` and `User::twoFactorQrCodeUrl` were overridden because phone accounts have no email.
9. **MFA for staff** is enforced by a global web middleware with an allow-list of route names (security settings, password confirmation, 2FA/passkey endpoints, verification, logout, language), so new routes are covered by default. `SECURITY_REQUIRE_MFA_FOR_STAFF` unset means on in production only.
10. **Sessions** page needs a recent password confirmation; session ids never reach the browser (an HMAC handle is used). IP addresses are not shown.
11. **OTP for local/e2e:** `SMS_DRIVER=outbox` keeps the latest SMS per number in the cache and serves it at `GET /dev/sms-outbox?phone=…`. The driver is refused outside local/testing/e2e and the route is not registered in production (both tested).
12. **Language:** the app default stays English (`SetLocale::DEFAULT`); the OTP SMS is Bangla when the account has no language, as specified. The approved mockups show Bangla as the default screen language; switching the global default was left to the owner.
13. Users cannot change their phone number yet (profile shows it read-only); an unverified phone account squatting a number is recovered by the real owner through the phone reset.

Security fix wave 1 (2026-12-09):

14. **Verified means the sign-up identifier was proven.** A phone account is verified only by its SMS code; a verified email does not verify it. Until the number is proven the account cannot add or change an email, register a passkey or enable/confirm two-factor or regenerate recovery codes (`RequireProvenPhone`, a global web middleware matching Fortify's route names, plus the profile update).
15. **Phone reset of a never-verified number** also deletes passkeys, turns off two-factor, clears any email (verified or not, since it was attached before anyone proved the number) and, as every reset, revokes all sessions and rotates the remember-me token. Audited `security.unproven_credentials_cleared` with `passkeys_deleted`, `two_factor_disabled`, `email_cleared` only.
16. **Stale unverified phone accounts:** after 24 hours without verification (and with no workspace membership, platform role or doctor profile) a new sign-up for the number replaces the account, and `users:purge-unverified-phones` deletes such accounts daily.
17. **Sign-up limit:** 5 POSTs a minute per IP (`register` limiter, `SECURITY_REGISTER_ATTEMPTS_PER_MINUTE`), applied by `ThrottleRegistration` because Fortify has no limiter option for registration.
18. **Sign-in parity:** unknown identifiers check a fixed bcrypt hash (same work as a real check), and failures on real and unknown identifiers both stop counting once the last one is 15 minutes old (`users.last_failed_at`).
19. **OTP limits** are claimed with atomic increments and include a daily cap per number (10, `SECURITY_OTP_SENDS_PER_DAY`).
20. **Lockout DoS** (anyone can lock a known account for 15 minutes) is an accepted V1 risk; see docs/STATUS.md for the suggested mitigation.
21. **Trusted proxies** come from `TRUSTED_PROXIES` via `config/trustedproxy.php` (empty = none).

Security fix wave 2 (2026-12-09):

22. **Equal hashing work on every sign-in path:** locked accounts (known or unknown) and unknown identifiers check a dummy hash made once with the configured hasher and cost and cached per hashing config.
23. **Failure counting** on real accounts is a compare-and-swap on (`failed_logins`, `last_failed_at`); a count with no `last_failed_at` has expired.
24. **Stale account deletion** (sign-up replacement and the daily purge) deletes through the scope, so an account verified between read and delete survives; each deletion is audited `user.unverified_phone_purged` (`trigger` only). Staleness counts from `created_at`.
25. **Untrusted forwarding:** production logs a critical message (at most hourly) when `X-Forwarded-For` arrives while `TRUSTED_PROXIES` is empty. Setting it is a release blocker.

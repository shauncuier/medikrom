# Medikrom status

## Phase 0+1: done (2026-12-07)

Plan: `docs/superpowers/plans/2026-12-07-phase-0-1-foundation.md`

## Phase 1.5 (brand): done (2026-12-07)

Renamed to Medikrom (মেডিক্রম): config, mail and logging fallbacks, `.env.example`, page title. Pulse logo, wordmark, favicon and apple-touch-icon (`scripts/build-icons.mjs`). Design tokens (tinted neutrals, info, destructive-text and warning-text, Bangla type scale) and `scripts/check-contrast.mjs` in `ci:check`. Welcome page in English and Bangla, `QueueStatusBadge`, `EmptyState`, and a local `/dev/components` sheet.

## Module: notifications (done 2026-12-07)

Spec: `docs/superpowers/specs/SPEC-notifications.md`. Laravel notifications with a custom `sms` channel and a logging wrapper around `mail`; `MedikromNotification` base (queued SMS/email, 3 tries, backoff 30 s / 2 min / 10 min; inbox row written at once). `SmsGateway` (log driver default, `FakeSmsGateway` for tests), `SmsContentGuard` (SMS-safe variables, 70/160-character segments), `App\Support\Phone`, `sms_logs` / `email_logs` (hashed recipient, no body), `OtpCode` and `InvitationSent` with EN/BN templates, `notification.otp_sent` / `notification.invitation_sent` audit rows, `/notifications` inbox and header bell.

## Module: files (done 2026-12-09)

Spec: `docs/superpowers/specs/SPEC-files.md`. `Files::store` checks the real file type (finfo), size and purpose rules, scans before storing (`FileScanner`: `clamav`, `fake`, `none`), re-encodes images with GD (drops EXIF/GPS and appended data, applies orientation, rejects over 40 MP or 10,000 px a side), stores privately at `{purpose}/{uuid7}` and audits `file.stored`, `file.viewed`, `security.malware_blocked`. Files are served only through short-lived signed URLs with the policy re-checked on every request (`nosniff`, `private, no-store`, CSP sandbox).

## Module: identity (done 2026-12-09)

Spec: `docs/superpowers/specs/SPEC-identity.md` (implementation notes list the deviations). One "Mobile number or email" field for sign-up, sign-in and forgot password (`01…`, `+880…` and Bangla digits accepted). Phone sign-up sends a 6-digit SMS code (`OtpService`: hashed code and number in `otp_codes`, 10 min, 5 attempts, resend after 60 s, 5 sends/hour per number and per IP, 30 checks/10 min per IP) and gates the app behind `/verify-phone`; email sign-up keeps Fortify's link. Lockout after 5 wrong passwords for 15 minutes (unknown accounts lock the same way, in the cache), per-IP login limit 10/min. Phone password reset by SMS code; every reset and password change revokes other sessions and rotates the remember-me token. Settings → Sessions lists and revokes devices. Staff (workspace members, doctors, super admins) must have 2FA or a passkey when `security.require_mfa_for_staff` is on (default: production only). Users get OTPs by SMS (`routeNotificationForSms`); the BD-number check stays in `via()`. Audited: `auth.login`, `auth.logout` (also clears `df_tenant`), `security.login_locked`, `auth.password_reset`, `auth.password_changed`, `auth.session_revoked`, `auth.phone_verified`. Local/e2e OTPs are readable through `SMS_DRIVER=outbox` and `/dev/sms-outbox` (never in production).

## Known gaps

- SMS provider not chosen: log driver only (D5).
- Notifications follow-ups:
    - A row left `queued` by a crashed or timed-out job is marked `failed` (`stale`) by `notifications:fail-stale` after 20 minutes; the scheduler must run in production.
    - Production SMS over the segment limit drops only the event link and re-appends it; any other variable that would be cut throws. No alert yet.
    - Recipient hashes use `APP_KEY`; rotating it breaks lookups by recipient (a dedicated pepper is a follow-up).
    - ~~Users have no phone number yet~~: done in `identity` (accounts with a phone get OTPs by SMS only; email-only accounts by email).
    - `sms_logs` / `email_logs` reads are not yet restricted to `Tenancy::system()` (no reader exists until `admin-console`).
    - Inbox shows all unread and the newest 50 read notifications; no pagination yet.

- Files follow-ups:
    - **Production must set `FILES_SCANNER=clamav`** plus `FILES_CLAMAV_SOCKET` or host/port; any other scanner refuses every upload outside local/testing/e2e. Production also needs the GD extension.
    - `Files::store` refuses to run inside a database transaction (so the malware audit row cannot be rolled back); callers store first, then write their own rows.
    - Super admins can read verification files only inside `Tenancy::system()`; `admin-console` needs its own audited serve route that enters system mode.
    - Signed URLs are reusable until they expire (5 minutes); authorization is re-checked on each request. The spec's "works once" wording should say this.
    - Bytes are written before the row; a caller's later rollback can orphan bytes. The retention job should sweep orphans.
    - Every inline load writes a `file.viewed` row (repeats and HEAD requests included).
    - All practice members can read signature images; consider restricting by role. Patient attachments must add tenant scoping before reusing `FileAsset` queries.

- Identity follow-ups:
    - The password rule follows the spec (8–128, letter + number, breach check in production), which is weaker than the starter kit's old production rule (12, mixed case, symbols). Owner to confirm.
    - Changing the phone number (with an SMS code to the new number) and adding/removing an email in settings are not built; the phone is read-only.
    - Unverified phone accounts are never purged; a squatted number is recovered only by the owner's phone reset. Add a cleanup job (e.g. unverified for 7 days).
    - Revoking one session signs out remember-me cookies everywhere (token rotation); a per-device remember token would be finer.
    - Sessions list needs the database session driver (`SESSION_DRIVER=database`); other drivers show an empty list.
    - `RequireStaffMfa` runs up to four small queries per signed-in request while the setting is on; cache per request if it shows up in profiles.
    - The app's default screen language is still English; the approved mockups show Bangla first.
    - Admin MFA reset and an admin UI for `security.require_mfa_for_staff` wait for `admin-console`.
    - The migration making `users.email` nullable is not reverted by `down()` (it cannot be once phone-only rows exist).
    - `otp_codes` rows are pruned daily (`model:prune`, scheduler must run); `otp_codes` and rate-limit keys use `APP_KEY` hashes, so rotating it invalidates pending codes.
- SQLite has no row locks; booking concurrency must be re-proven on PostgreSQL in Phase 4.
- Bangla copy is a first draft; native review needed before launch.
- `audit_logs`: the production runtime DB user must lack UPDATE/DELETE on `audit_logs` (Phase 10).
- Configure trusted proxies before relying on `ip_hash` behind a load balancer.
- Rotating `APP_KEY` changes future `ip_hash` values (no correlation across a rotation).
- The PostgreSQL append-only trigger, the JSON `::text` compare and the TRUNCATE trigger are written but untested until CI runs PostgreSQL.
- Tenant isolation escape hatches (explicit, review on sight): `DB::table()` on tenant tables, `->toBase()` / `->getQuery()` on a tenant builder, and `withoutGlobalScopes()` (reads only; `TenantBuilder` still confines writes outside `Tenancy::system()`). `scripts/check-raw-sql.sh` fails CI on `DB::table()`, the `DB::` write helpers, raw clauses and `toBase()` / `getQuery()` outside `app/Support/Database/` and `TenantBuilder.php`.
- Outside system mode `insertUsing`, `insertOrIgnoreUsing`, `updateOrInsert`, `updateFrom` and `truncate` on tenant models are refused; `upsert` must include the tenant column in its conflict target.
- Upsert confinement relies on `ON CONFLICT` semantics (SQLite/PostgreSQL); MySQL's `ON DUPLICATE KEY UPDATE` fires on any unique key and would not be safe.
- Tenant column names are matched case-insensitively (SQLite resolves identifiers that way); non-canonical spellings such as `ORGANIZATION_ID` are refused.
- Instance `deleteQuietly()` / `increment()` on another workspace's model is a silent no-op (confined to 0 rows), not an exception; the normal `delete()` / `save()` paths throw `TenantMismatch`.
- Tenant models that need a custom Eloquent builder must extend `TenantBuilder` (enforced by `TenancyExhaustivenessTest`).
- CI (`.github/workflows/tests.yml`) is ready but has not run on GitHub yet because there is no remote.
- Go module skeletons are deferred: Go is not installed; they are needed in Phase 5/6.
- The Inertia client sends the workspace a tab is showing as `X-Tenant` on every request (`resources/js/lib/tenant-header.ts`), so switching in another tab cannot redirect this tab's writes; the switch, locale and logout requests are sent without it. A tab whose workspace membership was revoked gets 404 until it reloads.
- The in-app browser pane cannot load the Vite dev server (127.0.0.1:5174); use the built assets or Playwright.
- The e2e server sets `APP_ENV=e2e` so Laravel ignores `public/hot` and serves built assets; run `npm run build` before `npm run e2e`. The server runs `php artisan e2e:reset`, which refuses to wipe anything but `database/e2e.sqlite` (dedicated `e2e` connection, no `DB_URL`). It also sets `SMS_DRIVER=outbox`, `QUEUE_CONNECTION=sync`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, MFA-for-staff off and 120 sign-ins/min per IP, so rate limits and OTPs start clean on every run.
- Demo accounts (`*@example.com`, password `password`, `users.is_demo`) are seeded only in local, testing and e2e, or with `SEED_DEMO=true`.
- Bangla copy on the welcome page needs native review: the headline "সুশৃঙ্খলভাবে" feels stiff (consider গোছানো/গুছিয়ে), the subhead should say "সহকারীদের" (plural), "ধীর ইন্টারনেট" should become "ধীরগতির ইন্টারনেট", and the bn ghost-button label "স্বচ্ছ" is a stretch.
- Base Input/Select/Toggle/Checkbox are below 44 px by default; call sites add `min-h-11` (decide a default in Phase 4A).
- Dark-mode axe excludes `.bg-primary` and `[data-slot="badge"]` from color-contrast because axe misreads oklch there; those pairs are covered by `scripts/check-contrast.mjs`.
- The raw-SQL check does not catch a connection held in a variable (`$c = DB::connection(); $c->table()`); review on sight.
- The `e2e` APP_ENV must never be used for deployments (it enables the dev component sheet and demo seeding).
- The running dev server must be restarted after `APP_NAME` changes (SSR title caches `VITE_APP_NAME`).
- Tests run with SSR off (`INERTIA_SSR_ENABLED=false` in `phpunit.xml`); the app default stays on.
- `/dev/components` strings live in `lang/{en,bn}/dev.php` and reach only that page (`strings` prop), never the shared `translations`.
- `<html lang>` follows in-app language switches via Inertia `success`/`navigate` events (`resources/js/app.tsx`); the blade view sets it only on full page loads.
- Text inputs are 16 px at every width (unlayered rule in `app.css` plus `text-base` on Input/Select) so iOS never zooms; the type scale still uses `text-sm` elsewhere.
- Audit follow-ups:
    - Reads are not yet restricted to system mode, and the single-writer grep blocks reads outside `app/Domain/Audit` too. When `admin-console` arrives: enforce system-mode reads and split the grep into write-only patterns.
    - `security.cross_tenant_denied` can be generated at will by a signed-in user sending random well-formed `X-Tenant` values; add rate limiting or collapse repeats later.
    - Retention needs a migration that drops and re-applies the append-only guard.
    - If Octane is adopted, revisit the `runningInConsole()` ip rule in `Audit::record`.
    - `entity_type` falls back to `class_basename`; adopt `Relation::enforceMorphMap` before domain modules pass entities to `Audit::record`.
    - `audit_logs.created_at` has second precision; `latestFirst` ties fall back to the UUID v7 id, which is not monotonic within a millisecond.

## Verification

- Visual check done 2026-12-07 with Playwright at 360 px: login EN/BN, workspace switcher, dark mode, no horizontal overflow.
- `composer ci:check` (frontend check, types, raw-SQL and hard-coded-string scripts, Pint, Larastan level 8, Pest) and `npm run e2e` (Playwright smoke and `e2e/auth.spec.ts`) are green (2026-12-09: 657 Pest tests, 31 Playwright tests).

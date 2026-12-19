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

## Module: workspaces (done 2026-12-09)

Spec: `docs/superpowers/specs/SPEC-workspaces.md` (implementation notes list the deviations). Signed-in, verified accounts with no workspace see **I am a doctor** / **I work for a doctor** on the dashboard. The doctor wizard (two steps, resumable) creates the doctor profile (name EN/BN, BMDC number, main specialty), the practice with the doctor as `PRACTICE_OWNER`, the `DOCTOR` platform role and the `df_tenant` cookie; BMDC numbers are unique however they are written (`bmdc_key`). Settings → Staff (`member:manage`) lists members (masked contacts) and open invitations, invites by mobile number or email (RECEPTIONIST, role cards explain what each role sees), resends (owner retypes the number; new token) and revokes; owners change roles and remove members. Settings → Practice renames the practice (`tenant:update`) and lets any member leave. `/invitations/{token}`: 40-character CSPRNG token stored as SHA-256, 7 days, single use, bound to the invited phone/email (verified), 20 pending and 10 sends/hour per workspace, explicit Join POST, `no-referrer`. Last owner cannot leave, be removed or be demoted. Audited: `workspace.practice_created`, `security.bmdc_duplicate`, `workspace.invitation_created/resent/revoked`, `workspace.member_joined`, `workspace.member_removed`, `workspace.role_changed`, `security.invitation_mismatch`.

## Module: doctor-profile (done 2026-12-20)

Spec: `docs/superpowers/specs/SPEC-doctor-profile.md` (implementation notes list the deviations). Settings → **Doctor profile** (the practice's own doctor only): names EN/BN, BMDC number (locked once verified; changing it after submission resets verification, audited `doctor.bmdc_changed` / `doctor.verification_reset`), up to 5 specialties from a seeded EN/BN list plus "Other specialty", qualifications (one per line), short bios EN/BN, languages, photo and signature (`doctor_photo` / `doctor_signature`, stored in the practice). Settings → **Verification**: status card (Not submitted / Under review / Verified with BMDC number / Needs changes with the admin's note) and four slots (BMDC certificate, NID front and back required; specialist degree optional) with take photo / choose file, client-side shrinking of photos over 1.5 MB, progress, retry and "Will upload when online". Submit → `verification_requests` row under review, super admins notified in-app, audited `doctor.verification_submitted`; withdraw returns it to draft. `/admin/verifications` (super admins only, 404 otherwise): queue oldest first, profile and documents through signed 5-minute links inside `Tenancy::system()`, **Approve** (doctor in-app + SMS "আপনার মেডিক্রম প্রোফাইল যাচাই হয়েছে।" or email; `doctor.verification_approved`) or **Needs changes** with a note (≥ 10 characters; in-app; `doctor.verification_rejected`). `DoctorProfile::isVerified()` is the gate for prescriptions and the public directory. Demo super admin: `superadmin@example.com`.

## Module: chambers-schedules (done 2026-12-20)

Spec: `docs/superpowers/specs/SPEC-chambers-schedules.md` (implementation notes list the deviations). Practice workspaces only (organizations get 404). Settings → **Chambers** (`chamber:read`; owners manage, receptionists read): list with type, area, district, weekly hours summary ("Sat, Mon · 5:00 PM – 9:00 PM"), fee and serial phone; add a chamber (name, type, address, one of the 64 districts, area, serial phone mobile or landline, fee and follow-up fee in whole taka up to ৳100,000). Each chamber page: **Weekly hours** (day chips Saturday first, quarter-hour times, 30 minutes at least, serials 1–300, online serials ≤ serials, live preview line; several days saved all or nothing; edit and delete), **Holidays** (today to one year ahead, one per date), details, **Archive / Restore** (archived chambers keep their hours but free them for other chambers; restoring re-checks). **Overlap guard:** a doctor's sittings may not overlap on the same weekday across their non-archived chambers (touching ends allowed), checked under a lock on the doctor profile row; the refusal names the chamber, day and time. Settings → **Leave** (`schedule:manage` to change): up to 90 days, no overlap, current leave is shortened to yesterday instead of deleted, past leave kept; "notify patients" stored for `front-desk`. `ChamberCalendar::closure()` / `schedulesOn()` give later modules archived / holiday / leave closures for a date. Serial mode only (slot refused). Audited: `chamber.created`, `chamber.updated` (changed field names only), `chamber.archived`, `chamber.restored`, `chamber.holiday_added`, `chamber.holiday_removed`, `schedule.created` (count), `schedule.updated`, `schedule.deleted`, `doctor.leave_added` (days), `doctor.leave_removed` (shortened).

## Known gaps

- SMS provider not chosen: log driver only (D5).
- Workspaces follow-ups:
    - Staff, invitations and practice settings are practice-only; organization workspaces get 404 there until `organizations`.
    - Invitation recipients are stored only as a hash, so the invitee types their number at sign-up (no prefill) and the owner retypes it to resend.
    - Invitation SMS now allows 3 Unicode segments (practice name ≤ 60 characters + 40-character link); SMS cost per invite rises accordingly.
    - Practice renames are not audited; a doctor who already works as a receptionist elsewhere cannot create an own practice yet (onboarding requires no workspace).
    - The last-owner check locks owner rows with `lockForUpdate`, a no-op on SQLite; re-prove concurrent demotion on PostgreSQL (Phase 4).
    - Doctors must still add MFA after onboarding when `security.require_mfa_for_staff` is on (production): they are sent to Settings → Security on the next request.
    - Invitation links reach any device the SMS is forwarded to; the binding to the verified number is what stops a forwarded link being used by someone else.
    - Security fix wave 1 (2026-12-09):
        - The founding doctor (`doctor_profiles.user_id` of the practice) can never be demoted, removed or leave (`FounderGuard`), on top of the last-owner rule.
        - Invitation sends are capped atomically (increment, give back on refusal): 10/hour and 20/day per workspace, and 3/day per recipient across all workspaces, resends included (`SECURITY_INVITES_PER_WORKSPACE_PER_DAY`, `SECURITY_INVITES_PER_RECIPIENT_PER_DAY`). The per-recipient refusal tells an inviter that the number was invited elsewhere today (accepted: needed to stop SMS flooding).
        - Inviting needs MFA when `security.require_mfa_for_staff` is on (checked in `InviteMember`, besides `RequireStaffMfa`).
        - Practice names and the doctor names they are built from refuse URLs, `www.`, domain-like `name.tld` (common TLD list), runs of 5+ digits (Latin or Bangla), control characters and bidi overrides (`SafeName`).
        - Concurrent invites for one recipient rotate the single open row; member emails compare lower-cased; a double-submitted wizard redirects to the dashboard; practice renames are audited `workspace.practice_renamed` (ids only); used, cancelled and expired links show no practice name or number hint.
        - The per-IP SMS code cap can be raised only in local, testing and e2e (clamped to 5 elsewhere).
        - BMDC uniqueness keys drop leading zeros (`A-012345` = `A-12345`); a forward migration recomputes stored keys and stops if two profiles collide.
    - Security fix wave 2 (2026-12-09): `SafeName` normalises to NFKC (fullwidth letters/dots, ideographic dots), refuses every format character except ZWNJ/ZWJ (Bangla), any `<letter/digit>.<2+ letters>` with no space after the dot (so "Dr.Me" is refused; "Dr. Karim" passes), and 7+ digits across separators (spaced phone numbers) besides 5+ unbroken. The inviter's account name goes into invitation email only if it passes `SafeName`; otherwise the email names the practice. A second clash while creating an invitation is refused with "Try again". The PostgreSQL concurrency test cleans up in FK order from `finally`.
    - **Release blocker — PostgreSQL last-owner race:** `tests/Feature/Workspaces/LastOwnerConcurrencyTest.php` proves two concurrent demotions cannot remove the last owner, but runs only on PostgreSQL (skipped on SQLite). It must pass in a PostgreSQL CI job before production; `.github/workflows/tests.yml` has no PostgreSQL job yet.
    - Rotating `APP_KEY` changes recipient hashes, so every open invitation stops matching its invitee (they cannot accept or be resent) and the per-recipient send counters reset; resend new invitations after a rotation.
    - Runbook — releasing a squatted BMDC number: when a real doctor reports "already registered", support confirms their BMDC certificate (doctor-profile verification), then, inside `Tenancy::system()` and audited, clears `bmdc_number` and `bmdc_key` on the squatting profile (or deletes that unverified practice) and asks the doctor to retry. The duplicate attempt is already audited `security.bmdc_duplicate` against the existing profile id. An admin UI waits for `admin-console`.
    - Runbook — founder who dies, retires or loses their account: V1 has no in-app transfer (the founder can never be demoted, removed or leave). Support verifies the request out of band (death certificate or the doctor's written request with BMDC/NID proof, or a recovered phone via the normal SMS reset first). If the account can be recovered, recover it (phone reset) and stop. Otherwise, with owner sign-off and inside `Tenancy::system()`, either (a) keep the practice read-only for its co-owners (patients' records stay under the founder's BMDC identity; do not re-point `doctor_profiles.user_id`), or (b) for a retirement with a successor doctor, have the successor onboard their own practice and export/hand over patient records per the data-retention policy. Record every step in the audit log (a dedicated `workspace.founder_transferred` action and admin UI wait for `admin-console`).
    - Pre-deploy check for the BMDC key migration (`2026_12_09_140105_recompute_bmdc_keys_without_leading_zeros`): it refuses to run if two existing profiles collapse to one key. Before deploying, list collisions on the production data with the same normalisation the app uses: `php artisan tinker --execute 'App\Domain\Doctors\Models\DoctorProfile::query()->whereNotNull("bmdc_number")->get(["id","bmdc_number"])->groupBy(fn ($p) => App\Domain\Workspaces\BmdcNumber::key(App\Domain\Workspaces\BmdcNumber::normalize($p->bmdc_number)))->filter(fn ($g) => $g->count() > 1)->map(fn ($g) => $g->pluck("id"))->dump();'` (prints profile ids only). Resolve each collision with the squatted-number runbook above, then deploy.
    - For the `offline-desk`/sync module: removing a member (or a member leaving) cuts server access at once but does not wipe data already synced to their devices; device data must be revoked or expired by the sync design.
- Doctor-profile follow-ups:
    - Prescriptions (print) and the public directory must check `DoctorProfile::isVerified()`; nothing enforces it until those modules exist.
    - The review screen is minimal and moves to `admin-console`, with its own audited serve route (`admin.verifications.document` is the pattern). Each admin page load writes a `tenancy.system` audit row.
    - Admin MFA follows `security.require_mfa_for_staff` (default on in production only), not always-on as the spec says. Owner to confirm.
    - A document upload refused after `Files::store` (a submit raced it) leaves a stored file no request points to; the retention job should sweep verification files no request references.
    - Offline upload is best effort (waits for the browser's `online` event in the open tab; a reload loses the pending file); the full queue is `offline-desk`.
    - "Needs changes" reaches the doctor in-app only (no SMS); the doctor may not see it until they open Medikrom.
    - Replaced photos and signatures are kept (old prescriptions may show the old signature); a retention rule is still to be written.
    - Specialty names in Bangla are a first draft (native review).
    - Unprefixed `throttle:N,M` middleware is keyed by user alone, so every such route shares one counter per user. The new doctor routes use their own prefixes (`throttle:20,1,doctor-documents` etc.); the older routes (`user-password.update`, sessions, verify-phone, onboarding, invitations) still share and should get prefixes too.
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
    - ~~Unverified phone accounts are never purged~~: fix wave 1. A phone account unverified for 24 hours with no workspace membership, platform role or doctor profile is replaced by a new sign-up for its number and purged daily (`users:purge-unverified-phones`; the scheduler must run). Deletes re-apply the scope, so an account verified meanwhile survives; each deletion is audited `user.unverified_phone_purged` (`trigger`: `signup` or `schedule`). Accepted: staleness counts from `created_at`, so a resent code does not extend the 24 hours.
    - Revoking one session signs out remember-me cookies everywhere (token rotation); a per-device remember token would be finer.
    - Sessions list needs the database session driver (`SESSION_DRIVER=database`); other drivers show an empty list. Production web requests log a critical message (at most once an hour) when it is not set; the app still boots, so a misconfiguration cannot take the site down (`SessionDriverCheck`).
    - `RequireStaffMfa` runs up to four small queries per signed-in request while the setting is on; `isStaff()` is now worked out once per request (`StaffMfa::isStaff`), not cached across requests.
    - The app's default screen language is still English; the approved mockups show Bangla first.
    - Admin MFA reset and an admin UI for `security.require_mfa_for_staff` wait for `admin-console`.
    - The migration making `users.email` nullable is not reverted by `down()` (it cannot be once phone-only rows exist).
    - `otp_codes` rows are pruned daily (`model:prune`, scheduler must run); `otp_codes` and rate-limit keys use `APP_KEY` hashes, so rotating it invalidates pending codes.
    - Security fix wave 1 (2026-12-09):
        - A phone account counts as verified only after its SMS code (a verified email no longer verifies it). Until then it cannot add or change an email, register a passkey or turn on two-factor (`RequireProvenPhone`, profile update).
        - A phone reset that proves a never-verified number deletes passkeys, turns off two-factor, clears any email (verified or not: it was attached before anyone proved the number), revokes every session and rotates the remember-me token; audited `security.unproven_credentials_cleared` with counts only.
        - Sign-up is limited to 5 POSTs a minute per IP (`register` limiter, `SECURITY_REGISTER_ATTEMPTS_PER_MINUTE`; Playwright raises it to 120).
        - Unknown sign-in identifiers and locked accounts (known or unknown) check a dummy hash made once with the configured hasher and cost (cached per hashing config), so every sign-in path does exactly one hash check.
        - Wrong passwords on real accounts and unknown identifiers both stop counting once the last failure is 15 minutes old (`users.last_failed_at`, cache key `:last`; a count with no `last_failed_at` has expired). Five failures less than 15 minutes apart still lock. Real-account failures are counted with a compare-and-swap, so parallel failures are not lost and only one applies the lock.
        - OTP sends claim the 60 s wait and the hourly caps with atomic increments (a refused claim gives back what it took) and add a daily cap per number (10, `SECURITY_OTP_SENDS_PER_DAY`).
        - Rotating the remember-me token (password change, revoking sessions) re-issues this device's remember-me cookie if it had one.
    - **Accepted risk: lockout as denial of service.** Anyone who knows a phone number or email can lock that account for 15 minutes with 5 wrong passwords, and keep it locked (the per-IP limit slows but does not stop a distributed attacker). Accepted for V1 because the lockout is the per-account defence against guessing and the phone reset still works while locked. Suggested mitigation when it shows up in support: lock per account+IP (or account+device cookie) instead of per account, keep a looser per-account cap, and let a signed-in device or a passkey bypass the lock; alert on many lockouts of one account.
    - **Release blocker — trusted proxies:** `TRUSTED_PROXIES` (comma-separated addresses, or `*`) feeds `config/trustedproxy.php`, which Laravel's TrustProxies middleware reads per request. Empty trusts no proxy (also on Forge/Vapor/Cloud), so `X-Forwarded-For` cannot change the IP used by the sign-in, sign-up and OTP limiters or audit `ip_hash`. Production behind a load balancer must set it, or every request appears to come from the balancer and the per-IP limits become global; production logs a critical message (at most once an hour) when a request carries `X-Forwarded-For` while it is empty (`WarnUntrustedForwarding`). Config is used instead of `$middleware->trustProxies(at: ...)` because bootstrap/app.php runs before `.env` is loaded.
- SQLite has no row locks; booking concurrency must be re-proven on PostgreSQL in Phase 4.
- Bangla copy is a first draft; native review needed before launch.
- `audit_logs`: the production runtime DB user must lack UPDATE/DELETE on `audit_logs` (Phase 10).
- Configure trusted proxies (`TRUSTED_PROXIES`) before relying on `ip_hash` or per-IP limits behind a load balancer.
- Rotating `APP_KEY` changes future `ip_hash` values (no correlation across a rotation).
- The PostgreSQL append-only trigger, the JSON `::text` compare and the TRUNCATE trigger are written but untested until CI runs PostgreSQL.
- Tenant isolation escape hatches (explicit, review on sight): `DB::table()` on tenant tables, `->toBase()` / `->getQuery()` on a tenant builder, and `withoutGlobalScopes()` (reads only; `TenantBuilder` still confines writes outside `Tenancy::system()`). `scripts/check-raw-sql.sh` fails CI on `DB::table()`, the `DB::` write helpers, raw clauses and `toBase()` / `getQuery()` outside `app/Support/Database/` and `TenantBuilder.php`.
- Outside system mode `insertUsing`, `insertOrIgnoreUsing`, `updateOrInsert`, `updateFrom` and `truncate` on tenant models are refused; `upsert` must include the tenant column in its conflict target.
- Upsert confinement relies on `ON CONFLICT` semantics (SQLite/PostgreSQL); MySQL's `ON DUPLICATE KEY UPDATE` fires on any unique key and would not be safe.
- Tenant column names are matched case-insensitively (SQLite resolves identifiers that way); non-canonical spellings such as `ORGANIZATION_ID` are refused.
- Instance `deleteQuietly()` / `increment()` on another workspace's model is a silent no-op (confined to 0 rows), not an exception; the normal `delete()` / `save()` paths throw `TenantMismatch`.
- Tenant models that need a custom Eloquent builder must extend `TenantBuilder` (enforced by `TenancyExhaustivenessTest`).
- CI (`.github/workflows/tests.yml`) runs on GitHub (`shauncuier/medikrom`, default branch `main`) since 2026-12-20; first run green. It runs on SQLite only (no PostgreSQL job yet).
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

- 2026-12-20 after doctor-profile: `composer ci:check` green (923 Pest tests, 1 skipped) and `npm run e2e` 35/35 (`e2e/verification.spec.ts` added; the known transient axe colour-contrast failure on `/dev/components` dark hit once in the full run and passed on rerun).
- Visual check done 2026-12-07 with Playwright at 360 px: login EN/BN, workspace switcher, dark mode, no horizontal overflow.
- `composer ci:check` (frontend check, types, raw-SQL and hard-coded-string scripts, Pint, Larastan level 8, Pest) and `npm run e2e` (Playwright smoke, `e2e/auth.spec.ts`, `e2e/onboarding.spec.ts`) are green (2026-12-09 after workspaces fix wave 1: 884 Pest tests (1 skipped), 34 Playwright tests; the PostgreSQL concurrency test is skipped on SQLite). One full e2e run had a transient axe colour-contrast failure on the `/dev/components` bn dark sheet (not touched by workspaces); it passed on rerun.

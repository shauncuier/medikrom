# Spec: workspaces — V1

Status: **implemented** 2026-12-09 (approved by default 2026-12-07; owner: "complete major part as soon as possible"). Deviations and choices where the spec was silent are listed under [Implementation notes](#implementation-notes). Module id: `workspaces` ([capability map](capability-map.md)). Depends on: `identity`, `notifications`, `audit-log`, `foundation` (tables, resolution, picker already exist).
Sources: [`BUILD-SPEC.md`](../../BUILD-SPEC.md) §6, §7, §10 (invitations); [`USER-FLOWS.md`](../../USER-FLOWS.md) F1 steps 4–9, F3; [`PROJECT-ANALYSIS.md`](../../PROJECT-ANALYSIS.md) §4.6 (launch = practice workspace).

## Assumptions

1. V1 creates **practice** workspaces only (one doctor + staff). Creating organizations (clinics) waits for the `organizations` module; existing org tables and resolution keep working for seeded/demo orgs.
2. "I am a doctor" onboarding creates a **minimal** doctor profile (display name EN, optional BN, BMDC number) plus the practice (`PRACTICE_OWNER`). Full profile, verification upload and chambers come in `doctor-profile` and `chambers-schedules`.
3. Invitations are sent **by SMS link** (primary) or email; the invited person signs up or signs in, then accepts. Role in V1: `RECEPTIONIST` for practices.
4. BMDC number format: letters/digits, stored as entered (upper-cased, trimmed); uniqueness per platform (one doctor profile per BMDC number). Verification against BMDC happens later (`doctor-profile`, admin).

## Objective

Get a doctor from "just signed up" to "my assistant and I are in the same practice" in under 10 minutes, on a phone, in Bangla or English — and let the owner manage who is in the practice safely.

## Behaviour

### Onboarding (signed-in, verified user with no workspace)

- Dashboard empty state gains two actions: **"I am a doctor — set up my practice"** and **"I work for a doctor — I have an invitation"**.
- Doctor wizard (one page, 2 steps, resumable): name EN (prefilled), name BN (optional), BMDC number, main specialty (free text V1) → creates `doctor_profiles` + practice membership `PRACTICE_OWNER` + platform role `DOCTOR`; sets `df_tenant` to the new practice; lands on Today/dashboard. Audited `workspace.practice_created`.
- Duplicate BMDC → "This BMDC number is already registered. Contact support." (audit `security.bmdc_duplicate`, no number in metadata — use the existing profile id).

### Invitations (`member:manage` permission)

- Settings → **Staff**: list members (name, role, phone last 4/email masked), pending invitations, invite form (phone or email, role RECEPTIONIST).
- Invite → `invitations` row: workspace, role, recipient (phone/email hashed + last-4/domain for display), token hash, expires in 7 days, invited_by, accepted_at, revoked_at. Sends `InvitationSent` (SMS: "ডা. {doctor} আপনাকে মেডিক্রম-এ যুক্ত হতে আমন্ত্রণ জানিয়েছেন: {link}" — no clinical text). Audited `workspace.invitation_created` (no phone).
- Resend (new token, old invalid), revoke. Max 20 pending per workspace; rate limit 10 invites/hour per workspace.
- Accept: `/invitations/{token}` → if signed out: sign in or sign up (phone prefilled) → back to accept → must match the invited phone/email (verified) → membership created with the role → `df_tenant` set → Today. Expired/used/revoked/mismatch → clear message + "ask the doctor to resend". Audited `workspace.member_joined`.

### Members

- Change role (owner only; practice roles OWNER/RECEPTIONIST), remove member, leave workspace. **Last-owner rule:** the last `PRACTICE_OWNER` cannot leave, be removed, or be demoted (server-side; test). Removing a member clears their access immediately (next request 404 for that workspace). Audited `workspace.member_removed`, `workspace.role_changed`.

### Settings

- Practice name (defaults to "Dr. {name}'s practice" / "ডা. {name}-এর চেম্বার"), editable by `tenant:update`.

### Data

- `invitations` (tenant-owned via `BelongsToTenant`, practice/org columns, exactly-one guard), indexes on token hash, workspace + status.
- `practices` naming: practice name stored on `doctor_profiles.practice_name` (nullable) to avoid a new table in V1.

## Project Structure

```
app/Domain/Workspaces/  Onboarding/CreatePractice.php, Invitations/{Invitation,InviteMember,AcceptInvitation}.php, Members/{ChangeRole,RemoveMember}.php, LastOwnerGuard.php
app/Http/Controllers/Workspaces/  OnboardingController, InvitationController, AcceptInvitationController, MemberController, PracticeSettingsController
resources/js/pages/onboarding/doctor.tsx, settings/staff.tsx, invitations/accept.tsx
tests/Feature/Workspaces/*, e2e/onboarding.spec.ts
```

## Testing Strategy

Feature tests: wizard creates profile+practice+role+cookie; duplicate BMDC; invite (permission, limits, SMS sent via fake with no clinical text, link works once, expiry, revoke, resend); accept flows (signed in/out, mismatch, expired); last-owner rule all three ways; removal revokes access; cross-workspace attempts 404; audit rows without phones/tokens. E2E: doctor signs up → wizard → invites assistant (read link from log driver in e2e only) → assistant signs up via link → both see the practice; Bangla; axe; 360 px.

## Boundaries

- **Always:** server-side permission + last-owner checks; tokens hashed; EN/BN copy; audit without secrets.
- **Ask first:** organization creation UI; roles beyond RECEPTIONIST for practices; invitation by WhatsApp.
- **Never:** store raw invitation tokens; let a member see other workspaces' staff; send clinical details in invites.

## Success Criteria

1. A verified doctor completes onboarding and lands in their practice with role PRACTICE_OWNER and platform role DOCTOR.
2. The doctor invites an assistant by phone; the assistant accepts via the SMS link and lands in the practice as RECEPTIONIST.
3. The last owner cannot leave, be removed or be demoted (tests).
4. Removed members lose access on their next request.
5. Invitation tokens are single-use, expire in 7 days, and are stored hashed.
6. `composer ci:check` + `npm run e2e` green; STATUS + capability map updated.

## Out of Scope (Deferred)

Organization creation/branches/departments (`organizations`), full doctor profile & verification (`doctor-profile`), chambers (`chambers-schedules`), org roles management UI.

## Implementation notes

Built 2026-12-09 on branch `workspaces`. Code: `app/Domain/Workspaces/`, `app/Http/Controllers/Workspaces/`, pages `onboarding/{doctor,assistant}`, `invitations/accept`, `settings/{staff,practice}`; tests `tests/Feature/Workspaces/*`, `e2e/onboarding.spec.ts`.

Deviations and choices where the spec was silent (conservative choice taken):

1. **Who may onboard:** only a verified account with no workspace membership and no doctor profile (others are sent to the dashboard). A receptionist who is also a doctor cannot yet create a second, own practice; ask the owner.
2. **BMDC uniqueness:** stored as typed (trimmed, upper-cased, Bangla digits → Latin, spaces collapsed) in `bmdc_number`; uniqueness is on `bmdc_key` (letters and digits only, unique index), so `A-12345`, `a 12345` and `A/12345` are one number. Format: Latin letters/digits with optional space, `-` or `/`, at least one digit, ≤ 20 characters. Bangla letters are refused. The duplicate is audited `security.bmdc_duplicate` against the existing profile with empty metadata.
3. **Wizard:** two steps on one page; step one (names) is kept in the session (`onboarding.doctor`), so a reload resumes at step two. Main specialty is required (free text). `name_bn` was added now (the `doctor-profile` spec lists it too; it can reuse the column).
4. **Practice name:** `doctor_profiles.practice_name` (≤ 60 characters), defaulted in the doctor's language at creation ("Dr. {name}'s practice" / "ডা. {name}-এর চেম্বার", Bangla name if given). The workspace switcher shows `practice_name`, falling back to `display_name` for older rows. Renaming needs `tenant:update` and is not audited. Settings → Practice is visible to every practice member (it holds **Leave practice**); only the form is gated.
5. **Invitation SMS:** uses the existing `InvitationSent` template, which names the practice, not the doctor (the inviter's name stays out of SMS). Sent to an on-demand route (never to an existing `User`), so the inviter's request behaves the same whether or not the number has an account; Bangla by default (`GUEST_LOCALE`). `maxSmsSegments` raised from 2 to **3** so a 60-character Bangla practice name plus the 40-character token link always fits.
6. **Token:** 40 characters from `Str::random` (CSPRNG, ~238 bits), stored as SHA-256 (`token_hash`, unique). Link `/invitations/{token}`; the page sends `Referrer-Policy: no-referrer`; opening is throttled to 30/min per IP, joining to 10/min. Joining is an explicit POST (link scanners cannot consume an invitation). Acceptance is a conditional update (`accepted_at IS NULL AND revoked_at IS NULL AND expires_at > now`), so it is single-use under races.
7. **Recipient binding:** the address is stored only as an HMAC (`SmsLog::hashRecipient` of `channel:address`) plus a hint (last four digits / `a•••@domain`). Acceptance needs `User::isVerified()` and the proven identifier: phone invitations match only a verified phone; email invitations only a verified email on an account without an unproven phone. Mismatches are audited `security.invitation_mismatch` (invitation id only).
8. **No phone prefill on sign-up:** the spec says "sign up (phone prefilled)", but the number is not stored in clear, so the invitation page shows "Sent to •••• 5678" and the person types it. Same reason for **resend:** the owner types the number or email again and it must match the stored hash (else "That is not the number or email this invitation was sent to").
9. **One open invitation per recipient and workspace** (partial unique index). Inviting the same number again rotates the token on the open row (audited `workspace.invitation_resent`) instead of adding a row. Expired-but-open rows can be resent or revoked and do not count towards the 20 pending. Inviting someone already in the practice is refused (they are on the staff list anyway, so this enumerates nothing new).
10. **Limits:** 20 pending per workspace; 10 sends per hour per workspace (`RateLimiter`, resends included). No seat or plan limit in V1 (the `billing` module will add it).
11. **Organizations:** staff, invitations and practice settings are practice-only in V1; an organization workspace gets 404 on those routes. The `invitations` table already carries both tenant columns with the exactly-one guard.
12. **Roles:** invitations offer RECEPTIONIST only; owners promote afterwards (change role: OWNER ↔ RECEPTIONIST, `member:manage`, which only `PRACTICE_OWNER` holds in a practice). Last-owner rule enforced in `LastOwnerGuard` inside the change's transaction with `lockForUpdate` (a no-op on SQLite; re-prove on PostgreSQL).
13. **Audit actions added (appended):** `workspace.practice_created`, `security.bmdc_duplicate`, `workspace.invitation_created`, `workspace.invitation_resent`, `workspace.invitation_revoked`, `workspace.member_joined`, `workspace.member_removed` (`reason`: `removed`/`left`), `workspace.role_changed`, `security.invitation_mismatch`. Metadata holds ids, roles and channel only.
14. **Identity interaction:** invitations never count as a membership, so an unverified account holding an invited number is still purged after 24 hours; such an account cannot accept (it must enter the SMS code first, and the invitation page sends it to `/verify-phone` with the link as `url.intended`). Membership is created only after acceptance, which requires a verified account, so the purge cannot delete a member.
15. **E2E:** the per-IP hourly SMS-code cap (5) is now `security.otp_sends_per_hour_per_ip` (`SECURITY_OTP_SENDS_PER_HOUR_PER_IP`, default 5); Playwright raises it to 120 because it signs up four phone accounts from 127.0.0.1. Links and codes are read from `/dev/sms-outbox`.
16. **Not built:** F1 steps 6–9 (chamber, schedule, onboarding invite step, done screen) belong to `chambers-schedules`; the "I work for a doctor" path is an explanation page (the invitation link is the way in). Staff list for org workspaces; WhatsApp invites.

### Fix wave 1 (security review, 2026-12-09)

17. **Founder protection:** the doctor whose profile the practice is cannot be demoted, removed or leave, whoever asks (a co-owner included). The staff page shows them as "Practice doctor" without actions.
18. **Send caps:** 10/hour and 20/day per workspace, 3/day per recipient across all workspaces (resends included), claimed atomically; inviting requires MFA when staff MFA is required.
19. **Safe names:** practice names and doctor names refuse links, domains, 5+ digit runs, control characters and bidi overrides (EN/BN message), on onboarding and rename.
20. **Smaller fixes:** concurrent invites rotate the one open row; case-insensitive member email match; double-submitted wizard → dashboard; `workspace.practice_renamed` audit; non-pending links reveal nothing; per-IP OTP cap clamped to 5 outside local/testing/e2e; BMDC keys ignore leading zeros (backfill migration stops on collisions).
21. **PostgreSQL:** the last-owner race test runs only on PostgreSQL and must pass in a PostgreSQL CI job before production.

### Fix wave 2 (re-review, 2026-12-09)

22. **Names:** NFKC first; format characters refused except ZWNJ/ZWJ; any dotted domain (`x.yy` with no space after the dot) refused, so "Dr.Me" is refused (accepted); 7+ digits across separators or 5+ unbroken refused.
23. **Inviter name in email:** used only when it passes the same check, else the practice name (simpler than changing the templates).
24. **Invite clash:** retried once; a second clash is refused cleanly.
25. **Runbooks:** founder succession (no in-app transfer in V1) and a pre-deploy BMDC key collision check are in `docs/STATUS.md`.

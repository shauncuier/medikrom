# Spec: workspaces — V1

Status: **approved by default** 2026-12-07 (owner: "complete major part as soon as possible"). Module id: `workspaces` ([capability map](capability-map.md)). Depends on: `identity`, `notifications`, `audit-log`, `foundation` (tables, resolution, picker already exist).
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

# Spec: doctor-profile — V1 (includes the doctor document upload)

Status: **implemented** 2026-12-20 (approved by default 2026-12-07). Deviations and choices where the spec was silent are listed under [Implementation notes](#implementation-notes). Module id: `doctor-profile` ([capability map](capability-map.md)). Depends on `workspaces` (minimal profile created at onboarding), `files`, `audit-log`, `notifications`.
Sources: [`BUILD-SPEC.md`](../../BUILD-SPEC.md) §11; [`USER-FLOWS.md`](../../USER-FLOWS.md) **F4** (verification upload), F14 (admin review); [`DESIGN-SYSTEM.md`](../../DESIGN-SYSTEM.md) §7.9–7.10; mockup board "Doctor verification upload".

## Assumptions

1. Admin review in V1 is a **minimal** screen for `SUPER_ADMIN` (verification queue + approve / needs changes). The full admin console comes later; this screen moves there.
2. Specialties are a fixed seeded list (EN/BN names) plus "Other" free text; qualifications free text lines.
3. Verified status gates (a) printing prescriptions and (b) public listing — enforced by those modules; this module exposes `DoctorProfile::isVerified()`.

## Objective

Let a doctor present a trustworthy professional profile and prove they are a registered doctor by uploading their BMDC certificate and NID from their phone, and let Medikrom staff approve them quickly — so patients and pharmacies can trust Medikrom prescriptions.

## Behaviour

### Profile (owner = the doctor; `tenant:update` in their practice)

- Settings → **Doctor profile**: names EN/BN, BMDC number (read-only after verification), specialties (multi), qualifications (lines), bio EN/BN (short), languages, photo (purpose `doctor_photo`), signature image (purpose `doctor_signature`, PNG/JPG, shown on prescriptions later).
- Changing BMDC number after submission resets status to "Not submitted" (audited).

### Verification upload (F4)

- Settings → **Verification** with status card: Not submitted / Under review / Verified (BMDC shown) / Needs changes (admin note).
- Slots: **BMDC registration certificate** (required), **NID front** and **NID back** (required), **specialist degree** (optional). Each: take photo (camera `capture`) or choose file; JPG/PNG/PDF ≤ 5 MB; client compresses images > 1.5 MB to ~1600 px before upload; progress bar; retry on failure; replace before submitting.
- Submit → status Under review; `verification_requests` row (doctor, files, submitted_at, status, reviewer, reviewed_at, note); admins notified (in-app); audited `doctor.verification_submitted`.
- While under review, slots are read-only; "withdraw" returns to editable.
- Offline: if the network drops, the slot shows "Will upload when online" and retries (best effort; full offline queue is `offline-desk`).

### Admin review (minimal, `SUPER_ADMIN`, MFA required)

- `/admin/verifications`: queue oldest first; detail shows profile + BMDC number + documents (signed URLs via `files`, viewed inside `Tenancy::system()`), actions **Approve** / **Needs changes** (note ≥ 10 chars, required).
- Approve → profile `verified_at`, doctor notified (in-app + SMS "আপনার মেডিক্রম প্রোফাইল যাচাই হয়েছে" — no other details); audited `doctor.verification_approved`. Needs changes → note shown on the status card, slots editable; audited `doctor.verification_rejected`.

### Data

- `doctor_profiles` gains: name_bn, specialties (pivot `doctor_specializations` with seeded `specializations`), qualifications (JSON list of strings), bio_en, bio_bn, languages (JSON), photo_file_id, signature_file_id, verification_status (enum), verified_at.
- `verification_requests`: id, doctor_profile_id, status, documents (JSON map slot → file_asset_id), submitted_at, reviewed_by, reviewed_at, note, timestamps. Platform-level (allow-listed), read via `Tenancy::system()` for admins, by the owning doctor via policy.

## Project Structure

```
app/Domain/Doctors/  Models/{DoctorProfile,Specialization,VerificationRequest}.php, VerificationStatus.php, Actions/{UpdateProfile,SubmitVerification,ReviewVerification}.php, Policies/…
app/Http/Controllers/Doctors/  ProfileController, VerificationController
app/Http/Controllers/Admin/    VerificationReviewController
resources/js/pages/settings/doctor-profile.tsx, settings/verification.tsx, admin/verifications/{index,show}.tsx
resources/js/components/document-upload-slot.tsx, verification-status-card.tsx (DESIGN-SYSTEM §7.9–7.10)
database/seeders/SpecializationSeeder.php (EN/BN list)
tests/Feature/Doctors/*, e2e/verification.spec.ts
```

## Testing Strategy

Feature: profile update permissions; upload each slot (fake scanner) incl. rejected types; submit requires required slots; status transitions (submit, withdraw, approve, needs changes) with permission checks; admin endpoints 404/403 for non-admins and outside system mode; notifications sent (fake) with no clinical text; audit rows; BMDC change resets status. E2E: doctor uploads 3 documents on a 390 px phone in Bangla, submits, admin approves, doctor sees Verified; axe; 360 px.

## Boundaries

- **Always:** files through `files` (private, scanned, signed URLs); audit every status change; EN/BN copy; status never colour-only.
- **Ask first:** automatic BMDC website lookup (captcha-protected — must not be bypassed); exposing documents to anyone but the doctor and admins.
- **Never:** put document contents, NID numbers or BMDC numbers in audit metadata or SMS; let unverified doctors appear public or print prescriptions (enforced downstream via `isVerified()`).

## Success Criteria

1. A doctor uploads BMDC certificate + NID front/back from a phone, submits, and sees "Under review".
2. An admin approves; the doctor sees "Verified" with their BMDC number and gets a notification; `isVerified()` is true.
3. "Needs changes" shows the admin note and reopens the slots.
4. Documents are only viewable by the doctor and admins via short-lived signed URLs.
5. Gate green; STATUS/capability map updated.

## Out of Scope

Public directory listing (`public-directory`), chambers (`chambers-schedules`), full admin console (`admin-console`), automated BMDC checks.

## Implementation notes

Built 2026-12-20 on branch `doctor-profile`. Code: `app/Domain/Doctors/` (`Actions/`, `Verification/`, `Policies/`, `Models/{Specialization,VerificationRequest}`), `app/Http/Controllers/Doctors/`, `app/Http/Controllers/Admin/VerificationReviewController.php`, pages `settings/{doctor-profile,verification}`, `admin/verifications/{index,show}`, components `document-upload-slot`, `verification-status-card`; tests `tests/Feature/Doctors/*`, `e2e/verification.spec.ts`.

- **Who:** both pages are for the practice's own doctor (`doctor_profiles.user_id`), not for every holder of `tenant:update`: co-owners and receptionists get 403, organization workspaces 404. Only the doctor and admins may see verification files (`FileAssetPolicy`), so a co-owner could not have used the page anyway.
- **Specialties:** 24 seeded entries (`SpecializationSeeder`, Bangla first draft), up to 5 per doctor. The "Other" free text is the existing `specialty` column (onboarding's main specialty), labelled "Other specialty".
- **Request lifecycle:** `verification_requests.status` is `draft` → `submitted` → `approved` / `needs_changes`; withdrawing returns `submitted` to `draft`. At most one draft or submitted request per doctor (partial unique index). After "needs changes" the next upload starts a new draft from the reviewed request's documents, so the reviewed request keeps its history. Profile status (`doctor_profiles.verification_status`) mirrors it: not_submitted / under_review / verified / needs_changes.
- **BMDC number:** changing it while under review or after "needs changes" resets to "Not submitted" (a submitted request goes back to draft) and audits `doctor.bmdc_changed` plus `doctor.verification_reset` (`reason`, `from`); the number itself is never in metadata. Another spelling of the same number ("a 012345" for "A-12345") is not a change. Locked once verified. A number another profile holds is refused and audited `security.bmdc_duplicate`, as in onboarding.
- **Audit actions added:** `doctor.bmdc_changed`, `doctor.verification_reset`, `doctor.verification_submitted` (`documents` count), `doctor.verification_withdrawn`, `doctor.verification_approved`, `doctor.verification_rejected`; all with the practice as workspace. The admin note stays out of the audit row.
- **Notifications:** submit → in-app `doctor.verification_submitted` to every super admin (doctor name only). Approve → in-app plus SMS "আপনার মেডিক্রম প্রোফাইল যাচাই হয়েছে।" (English "Your Medikrom profile is verified.") for phone accounts, email for email-only accounts. Needs changes → in-app only; the note shows on the status card, not in the notification.
- **Admin review:** `/admin/verifications` answers 404 to everyone but super admins (`super-admin` middleware). Every read runs inside `Tenancy::system()` (audited). Documents are served through a separate signed, 5-minute route (`admin.verifications.document`) that enters system mode and reuses `Files::response` (extracted from `ServeFileController`), auditing `file.viewed`. A super admin cannot review their own request. MFA comes from `RequireStaffMfa`, so it follows `security.require_mfa_for_staff` (on in production) rather than being always on.
- **Upload slot:** "Take photo" opens the rear camera (`capture="environment"`), "Choose file" takes JPG/PNG/PDF. Images over 1.5 MB are re-encoded client-side to JPEG with the longer side at most 1600 px. Offline handling is best effort: the slot shows "Will upload when online" and retries on the browser's `online` event while the tab stays open; a reload loses the pending file.
- **Photo and signature:** stored with the practice as workspace (members may read them). Replacing one keeps the old file, because prescriptions already printed may show the old signature.
- **Route names** are `doctor-profile.*` and `doctor-verification.*`: `RequireStaffMfa` exempts `verification.*` (email verification), so `verification.*` would have skipped MFA.

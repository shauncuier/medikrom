# DocFlow user flows

> Renamed to **Medikrom (মেডিক্রম)** on 2026-12-07; older text may say DocFlow.

Date: 2026-12-07. Principles and personas: [`UX-STRATEGY.md`](UX-STRATEGY.md). Components: [`DESIGN-SYSTEM.md`](DESIGN-SYSTEM.md). Phase references point to [`ROADMAP.md`](ROADMAP.md).

Each flow lists the steps, the screen states, the edge cases, and the rule from the spec that it must respect. The target time is the budget for a practised user.

---

## F1 Doctor sign-up and onboarding (Phase 2, 3A) — target < 10 min

1. Landing page → **"Start free"** (EN/BN, language chosen on landing carries through, already built).
2. Sign up: mobile number (`01XXXXXXXXX`, normalised to `+8801…`) or email, password (8–128, letter + number).
3. SMS OTP (6 digits, auto-advance input, resend after 60 s, 5 attempts).
4. "Who are you?" → **I am a doctor** / **I work for a doctor** (invitation path → F3).
5. Doctor profile basics: name (EN required, BN optional), BMDC number, main specialty. → practice workspace created, user is `PRACTICE_OWNER`.
6. First chamber: name, area/district, serial phone, fee.
7. First schedule: days (chips Sat–Fri), start/end time, serial capacity. Preview: "Saturday 5:00 PM – 9:00 PM, up to 40 serials".
8. Invite assistant (optional, skippable): their mobile number → SMS invite.
9. Done screen: "Your first session is Saturday 5 PM" + **Open Today** + "Upload BMDC proof to print prescriptions" reminder (F4).

**Edge cases:** BMDC number already used by another account → block + "contact support" (possible impersonation). Leaving mid-way → wizard resumes at the last step. Overlapping schedule across chambers → inline error naming the clash.
**Rules:** MFA prompt for doctors after onboarding (spec §10); last-owner protection.

---

## F2 Sign in (Phase 2) — target < 20 s

Phone or email + password → (MFA if enabled) → workspace: one → Today; several → picker (already built); none → empty state with "Create your practice" / "Ask your doctor for an invite".
Forgot password → SMS or email code → new password → other sessions revoked.
Lockout after 5 failures: "Try again in 15 minutes or reset your password."

---

## F3 Assistant joins (Phase 2) — target < 2 min

SMS: "Dr. X invited you to DocFlow. Join: <short link>" (no clinical text) → link → set name + password (phone prefilled from invite) → OTP → lands on **Today** of that practice as `RECEPTIONIST`.
Expired/used invite → clear message + "Ask the doctor to resend".

---

## F4 Doctor verification upload — the "doc upload flow" (Phase 3A) — target < 3 min

1. Settings → **Verification** (also linked from the onboarding reminder and the "can't print yet" notice).
2. Status card: _Not submitted_ / _Under review_ / _Verified_ / _Needs changes (with admin note)_.
3. Upload slots: **BMDC registration certificate** (required), **NID front/back** (required), **specialist degree** (optional). Each slot: take photo (phone camera) or choose file; JPG/PNG/PDF ≤ 5 MB; preview; replace.
4. Client compresses large photos before upload (slow networks); progress bar; resumable retry on failure.
5. Submit → status _Under review_; admin notified.
6. Admin (F14) approves → doctor notified (in-app + SMS "Your DocFlow profile is verified"). Rejects → note shown on the status card, slots reopen.

**Edge cases:** blurry photo → admin "needs changes"; file over limit → compress or explain; upload while offline → queued with a clear "will upload when online"; virus scan fails → rejected, nothing stored (fail closed).
**Rules:** files private, served only via short-lived signed URLs to the doctor and admins; audit `doctor.verification.submit/approve/reject`; unverified doctors can run serials but **cannot print prescriptions** and aren't listed publicly.

---

## F5 Set up chambers and schedules (Phase 3A)

Chambers list → add/edit chamber → schedules per weekday with capacity and reserved online serials → holidays (calendar) → leave (date range, "notify booked patients" toggle).
Clash detection across chambers; changing a schedule never moves existing serials, it warns.

---

## F6 The evening: front desk (Phase 4A) — the most important flow

**Screen: Today.** Header: workspace + chamber + session ("Sat · 5:00–9:00 PM · 23/40"). Body: queue list. Fixed bottom bar: **+ Walk-in** (primary) · **Call next** (when a doctor is in session).

### F6a Add walk-in — target < 10 s

1. Tap **+ Walk-in** (or press `N`).
2. Type phone → after 6 digits, matches appear; tap a match **or** keep typing.
3. New patient: name, age (years), gender (3 big toggles). Done.
4. Serial assigned instantly (next walk-in serial, never reused), row appears highlighted with the **serial number in large type**; SMS sent if a phone exists; undo for 6 s.

### F6b Phone serial (patient calls the chamber number)

Same as walk-in with source "Phone"; patient status _Booked_ (not checked in). When the patient arrives: tap row → **Check in**.

### F6c Running the queue

- Row states: _Booked_ → _Waiting_ (checked in) → _With doctor_ → _Done_; side exits _No-show_, _Cancelled_.
- **Call next** moves the first _Waiting_ patient to _With doctor_, updates the now-serving screen, optionally SMSes the next-but-two ("Your turn is near").
- Long-press/row menu: move up/down (with reason), mark no-show, cancel, edit patient.
- Counters at top: Waiting · With doctor · Done · No-show.

### F6d Now-serving display

Open on a TV or spare phone (`/display/<token>`), full screen: big current serial, next 3, chamber name. Refresh ≤ 10 s; works without login via a revocable display token.

**Edge cases:** session full → "Session full (40/40). Add anyway as extra?" (owner setting); doctor late → "Delay" button posts a delay to the session and optionally SMSes booked patients; duplicate phone in the same session → warn ("Already serial 12") with continue; internet drops → offline banner, actions queue locally (8A), serials drawn from the device's reserved block.
**Rules:** status machine (spec §12.3); only clinicians move to _With doctor_/_Done_ — for a solo practice the assistant's **Call next** is a request the doctor's screen accepts, or the doctor grants the assistant "call" permission (decide in the Phase 4A design).

---

## F7 Patient journey (Phase 4A SMS, 4B online)

1. SMS (Bangla): "ডা. করিম, গুলশান চেম্বার। আপনার সিরিয়াল ১৮। আজ সন্ধ্যা ৭টার দিকে আসুন। <link>" — works fully without opening the link.
2. Link page (no login, short-lived token): serial, chamber address + map link, "now serving: 12", estimated time, cancel button.
3. "Your turn is near" SMS when 3 ahead.
4. After the visit: "Your prescription is ready: <link>" (no medicine names) → PDF download page with a 6-digit code sent separately if the link is forwarded.
5. M3: online booking from the doctor's public page — pick session → name + phone → OTP → serial from the reserved online range.

---

## F8 Writing a prescription (Phase 5A) — target < 2 min for a repeat case

1. From Today, the doctor taps the _With doctor_ patient → prescription builder opens with patient header (name, age, sex, serial, allergies in red if any).
2. Vitals row (optional, numeric keypad).
3. Complaints / diagnosis (free text with recent-phrases suggestions).
4. Medicines: search box → type "napa 5" → results with form abbreviation, strength, maker → **Enter** adds → cursor jumps to dose; dose quick picks `1+0+1`, duration chips 3/5/7/10 days, before/after meal toggle.
5. Investigations (one-tap common tests), advice (Bangla quick phrases), follow-up date.
6. **Review & approve** sheet: everything on one screen, allergy acknowledgements as separate checkboxes, the approval tick ("I have reviewed this prescription and approve it electronically") → **Approve & print**.
7. Print/PDF (A5 default), share with patient (SMS link), queue row → _Done_.

**Edge cases:** no diagnosis/medicine/advice → approval blocked with a list; dose missing on a line → line highlighted; doctor not verified → approval works, print shows a "verification pending" block and the PDF is not shareable (F4); amend after approval → new version with reason; void with reason.
**Rules:** signed versions immutable (spec §13.4); learning from usage; no prices on prescriptions.

---

## F9 Pharmacist verifies (Phase 5A) — target < 10 s

Scan QR on the print → `/verify/<code>` → "Genuine prescription · RX-261127-415277 · Dr. Karim (BMDC A-12345) · 7 Dec 2026" or "Not found". Never shows patient or medicines.

---

## F10 Paying for DocFlow (Phase 6A) — target < 2 min

Billing → plan cards (Yearly selected by default, shows monthly equivalent and saving) → **Pay with bKash / Nagad / bank / cash** → instructions with copy buttons (number, amount digits only, invoice number as reference) → enter TrxID (+ sender number, note) → _Awaiting confirmation_ state on the billing page, plan keeps working → SMS + in-app when confirmed or rejected (with reason, resubmit).

**Edge cases:** duplicate TrxID → "This transaction ID was already submitted"; one pending payment per invoice; trial ending banner at 3 days; expired → free limits, nothing deleted, clear "renew" path.

---

## F11 Plan limit hit (Phase 6A)

Inline at the moment of need ("Free plan: 30 prescriptions this month used. Upgrade to keep printing.") with **See plans**; never block viewing or exporting existing data (spec rule 6).

---

## F12 Offline outage at the desk (Phase 8A)

Banner turns amber: "No internet — DocFlow keeps your changes and will sync". Walk-ins and check-ins work from the device's reserved serial block; prescriptions print only if signed before the outage (M1). On reconnect: "Synced 4 changes" toast; conflicts listed in Sync issues (owner).

---

## F13 Switching language / workspace (built)

Header switches; language persists (guest cookie → user on login, fix wave); workspace choice per tab via `X-Tenant` (fix wave) so an old tab never writes into another workspace.

---

## F14 DocFlow admin (Phase 7A)

Verification queue (oldest first): documents side by side with the profile and BMDC number → approve / needs changes (note required). Payments to confirm: doctor, plan, amount, method, TrxID → confirm / reject (reason). Every action audited.

---

## Flow priority for design and usability tests

1. F6 front desk · 2. F8 prescription · 3. F4 verification upload · 4. F1 onboarding · 5. F7 patient SMS · 6. F10 payment.

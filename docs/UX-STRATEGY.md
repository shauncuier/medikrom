# DocFlow UX strategy

> Renamed to **Medikrom (মেডিক্রম)** on 2026-12-07; older text may say DocFlow.

Date: 2026-12-07. Companion docs: [`USER-FLOWS.md`](USER-FLOWS.md), [`DESIGN-SYSTEM.md`](DESIGN-SYSTEM.md). Evidence: [`reports/Bangladesh clinic SaaS market.md`](reports/Bangladesh%20clinic%20SaaS%20market.md), [`PROJECT-ANALYSIS.md`](PROJECT-ANALYSIS.md).

---

## 1. The experience in one sentence

**DocFlow should feel faster than the paper serial book on the busiest evening, and calmer than it.**

Every decision below serves that line. If a screen is slower than pen and paper for the assistant, it fails, however good it looks.

---

## 2. Who we design for

Personas are composites built from the market research; replace them with real people after the Track 0 interviews ([`ROADMAP.md`](ROADMAP.md)).

| Persona                                            | Context                                                                                                                                              | Needs                                                                           | Fears                                                                                         |
| -------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------- |
| **Rahim, chamber assistant** (primary user)        | 24, district town, cheap Android phone or a shared desktop, Bangla first, fast with phone keypad, 60–100 patients a night, people crowding the table | Add a serial in seconds, see who's next, answer "how long?"                     | Looking slow in front of patients, losing the list when power/net drops, English-only screens |
| **Dr. Karim, chamber doctor** (buyer, second user) | 45, specialist, government job by day, 2 chambers in the evening, reads English medical terms, writes Bangla advice                                  | Write a clean prescription in under 2 minutes, see the queue, look professional | Typing slowly, software that crashes mid-chamber, data going to pharma                        |
| **Nasrin, patient**                                | 55, feature phone or basic Android, reads Bangla, calls the serial number                                                                            | Know her serial and roughly when to come, get a prescription she can read       | Missing her turn, being cheated, complicated apps                                             |
| **Dr. Sumaiya, young GP**                          | 30, practice + online presence, smartphone-first                                                                                                     | Online booking, a professional profile, low cost                                | Paying for features she doesn't use                                                           |
| **Clinic owner/admin** (M4)                        | Runs a diagnostic centre with 20 doctors                                                                                                             | Staff roles, reports, billing                                                   | Staff misuse, lost revenue                                                                    |
| **Pharmacist**                                     | Reads printed prescriptions all day                                                                                                                  | Legible lines, verify it's genuine                                              | Fake prescriptions                                                                            |

**Design order:** Rahim → Dr. Karim → Nasrin → everyone else.

---

## 3. UX principles

1. **Speed is the feature.** Targets: add walk-in < 10 s, call next = 1 tap, open today's queue < 1 s after load, prescription < 2 min for a repeat case. Every new screen states its speed target.
2. **Bangla first, never Bangla only.** The default for patients and assistants is বাংলা; doctors can switch per screen. Medical terms (drug names, units) stay in English inside Bangla screens, the way doctors already write. Numbers follow the screen language (০১২ in Bangla) except drug strengths and phone numbers, which stay Latin for safety.
3. **One job per screen on mobile.** The front desk on a phone shows the queue and one big "add" action. No dashboards with charts for assistants.
4. **Big, forgiving targets.** 48 px for primary front-desk actions (above the 44 px minimum), generous spacing between "call next" and "no-show".
5. **Undo over confirm.** Routine actions (call next, check in, mark done) act at once and show a 6-second undo. Confirm dialogs only for irreversible acts (sign prescription, void, delete).
6. **Never lose work.** Autosave forms; queue actions survive a dropped connection (offline queue, [`ROADMAP.md`](ROADMAP.md) 8A); a visible online/offline state.
7. **Show the number.** The serial number is the patient's identity in the room. It is the largest text on every queue row, ticket, SMS and the now-serving screen.
8. **Trust made visible.** Verified-doctor badge, BMDC number on the prescription, QR verify, "your data is never shared with drug companies", clear consent wording.
9. **Calm, not clinical-cold.** Warm neutrals, one teal accent, no gradients, no glossy illustrations, no emoji UI. Status colours mean the same thing everywhere.
10. **Light on the network.** Pages under 200 KB of JS for front-desk routes after first load, Bangla font subset, no autoplaying media, skeletons instead of spinners.

---

## 4. Information architecture

### By role (web app, after sign-in)

| Role                                 | Primary nav (≤5 items)                                                                         |
| ------------------------------------ | ---------------------------------------------------------------------------------------------- |
| Assistant (RECEPTIONIST)             | **Today** (queue) · Patients · Sessions · Settings                                             |
| Doctor (PRACTICE_OWNER / org DOCTOR) | **Today** (queue + "next patient") · Prescriptions · Patients · Chambers & schedule · Settings |
| Practice owner extras                | Staff · Billing                                                                                |
| Org owner/admin (M4)                 | Today (all doctors) · Doctors · Staff · Branches · Reports · Billing                           |
| Patient (M3)                         | My serials · My prescriptions · Sharing                                                        |
| DocFlow admin                        | Verifications · Payments · Users · Workspaces · Audit                                          |

- **Today** is the home for every staff role. The marketing-style dashboard from the starter kit goes away.
- Workspace switcher and language switch live in the header on every screen; the current chamber/session sits right under the header on Today.
- Mobile: bottom tab bar with the same ≤5 items; desktop: sidebar.

### Public site (EN/BN)

Home · Find a doctor (M3) · For doctors (pricing, features) · Verify prescription · Help · Login.

---

## 5. Key screens and their jobs

| Screen                           | Job                                                     | Speed / success target                           |
| -------------------------------- | ------------------------------------------------------- | ------------------------------------------------ |
| Today (front desk)               | Run the session: add, check in, call, complete, no-show | Walk-in < 10 s; zero scrolling to reach "add"    |
| Quick add patient                | Find by phone or add new with 3 fields                  | Phone lookup shows a match after 6 digits        |
| Now-serving display              | Show current + next 3 serials on a TV/phone             | Readable from 5 m; auto-refresh ≤ 10 s           |
| Patient ticket (SMS + link page) | Tell the patient their serial and ETA                   | Works as plain SMS with no link opened           |
| Prescription builder             | Write and approve                                       | Repeat prescription < 2 min; keyboard-only path  |
| Prescription PDF / print         | Readable by patient and pharmacist                      | Fits A5; QR scannable from print                 |
| Verify page                      | Prove authenticity                                      | Loads < 1 s on 3G; no patient data               |
| Onboarding                       | Doctor from sign-up to first session                    | < 10 minutes, resumable                          |
| Verification upload              | Doctor submits BMDC proof                               | Phone camera upload works; status always visible |
| Billing / pay manually           | Pay with bKash TrxID                                    | < 2 minutes; copy buttons for number/amount      |

Detailed flows: [`USER-FLOWS.md`](USER-FLOWS.md).

---

## 6. Language and copy

- **Voice:** respectful, short, plain. Bangla uses আপনি. No slang, no exclamation marks in errors.
- **Errors say what to do:** "ফোন নম্বরটি ১১ সংখ্যার হতে হবে" not "Invalid input".
- **Medical vocabulary:** keep a glossary (`docs/GLOSSARY-BN.md`, to create with the native reviewer) so "serial", "chamber", "follow-up" are translated the same way everywhere. Where Bangladeshis say the English word ("সিরিয়াল", "চেম্বার"), use the transliteration.
- **SMS:** ≤ 1 Bangla SMS segment (70 Unicode chars) where possible; no diagnosis, no medicine, consent codes never name the doctor (spec rule 4).
- **Digits:** UI numbers in screen language; phone numbers, BMDC numbers, drug strengths, TrxIDs always Latin digits.

---

## 7. Accessibility and device reality

- WCAG 2.1 AA: contrast ≥ 4.5:1 text, ≥ 3:1 UI; visible focus ring; every control labelled (spec §20).
- Touch targets ≥ 44 px everywhere, 48 px on the front desk.
- Works at **360 px** wide with no horizontal scroll (e2e-checked) and on a 1366×768 clinic desktop.
- Keyboard paths: front desk (`N` new, `Enter` call next, `/` search) and prescription builder (medicine search, Enter to add, Tab through dose fields).
- Bangla text needs ~15–20% more line height than Latin; don't truncate Bangla labels in buttons — wrap or shorten copy.
- Reduced motion respected; no motion is required to understand state.
- Low-end Android: avoid heavy shadows/blur, large images, long lists without virtualisation.

---

## 8. States every screen must design

Loading (skeleton) · Empty (what to do first, one button) · Error (what happened + retry) · Offline (banner, what still works) · Permission denied (why, who to ask) · Partial data (e.g. patient without age) · Very long Bangla names · 100+ rows (virtualised lists).

---

## 9. Measuring UX

| Metric                                             | Target at pilot               |
| -------------------------------------------------- | ----------------------------- |
| Time to add walk-in (median)                       | < 10 s                        |
| Sessions run fully in DocFlow / sessions scheduled | ≥ 70% by week 4               |
| Prescriptions per doctor per week                  | Rising week over week         |
| Patients receiving SMS serial                      | ≥ 90% of serials with a phone |
| Onboarding completion (sign-up → first session)    | ≥ 60%                         |
| Support questions per active doctor per week       | Falling                       |

Instrument with privacy-safe product analytics (counts and timings, never clinical content).

---

## 10. Research plan (before and during M1)

1. Contextual inquiry: 2 assistants, 1 full evening each (time every step).
2. Five-second test of the Today screen mockup with 5 assistants (can they find "add" and "next"?).
3. Prescription builder think-aloud with 3 doctors.
4. SMS comprehension test with 5 older patients (Bangla wording).
5. Pilot telemetry review every week.

Findings update this document and the flows.

---

Mockups of the key screens (front desk, prescription builder, verification upload, now-serving display): https://claude.ai/artifact/M1P3FXF3EnyDNamp7RdZt4

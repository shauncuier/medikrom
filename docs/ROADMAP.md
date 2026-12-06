# DocFlow roadmap

> Renamed to **Medikrom (মেডিক্রম)** on 2026-12-07; older text may say DocFlow.

Date: 2026-12-07. Based on [`BUILD-SPEC.md`](BUILD-SPEC.md) §21 and re-ordered by [`PROJECT-ANALYSIS.md`](PROJECT-ANALYSIS.md) for a bootstrapped, revenue-first launch in Bangladesh.

**How we work:** one phase at a time. Each phase gets a design doc, a reviewed plan, task-by-task implementation with an independent review per task, a whole-branch review, then `STATUS.md` / `CHECKLIST.md` updates. A phase is done only when its "done when" line is proven by tests or a recorded manual check (spec rule 11).

**Sizes** are rough effort for one developer working with Claude: S ≈ 2–4 days, M ≈ 1–2 weeks, L ≈ 2–4 weeks. They are planning aids, not promises.

---

## Milestones

| Milestone              | What it means                                                                                 | Phases                       |
| ---------------------- | --------------------------------------------------------------------------------------------- | ---------------------------- |
| **M0 Foundation** ✅   | Multi-tenant, bilingual base with CI gates                                                    | 0, 1                         |
| **M1 Pilot-ready**     | One doctor + assistant can run a real evening: serials, queue, SMS, prescriptions, PDF        | 1.5, 2, 3, 4A, 5A, PG switch |
| **M2 Paid launch**     | Doctors can pay (bKash/Nagad manual), admin confirms, free tier limits, desk survives outages | 6A, 7A, 8A                   |
| **M3 Patients online** | Online serial booking, patient portal, directory                                              | 4B, 3B                       |
| **M4 Clinics**         | Organizations: branches, multiple doctors, staff roles, reports                               | 3C, 6B                       |
| **M5 Scale & offline** | Go search, clinic server, mobile apps, gateways, full admin                                   | 5B, 7B, 8B, 9                |

---

## Track 0 — Validation (parallel, no code)

Runs alongside M1. Owner-led; results can reorder the phases below.

- [ ] Shadow 2 chamber assistants for one evening each; time every step of a serial (analysis §8.1).
- [ ] Interview 15 doctors on tools, spend, monthly vs yearly (§8.3).
- [ ] Ask 5 pharmacies about printed prescriptions with QR (§8.4).
- [ ] Engage counsel: data law, e-prescription, platform registration (decision D3).
- [ ] Choose hosting (D2), SMS provider (D5), native Bangla reviewer (D8).
- [ ] Recruit 10–15 pilot doctors in one district (D7).

---

## M0 Foundation ✅

### Phase 0 Setup — done

### Phase 1 Foundation — done

See `docs/superpowers/plans/2026-12-07-phase-0-1-foundation.md` and `STATUS.md`.

---

## M1 Pilot-ready

### Phase 1.5 Hardening & brand — S

**Goal:** close review leftovers and look like DocFlow.

- `APP_NAME=DocFlow`, logo, favicon, Bangla wordmark; landing page with DocFlow promise (EN/BN).
- Design system tokens and core components from `DESIGN-SYSTEM.md` (written in the UX step).
- Leftovers from the final review not done in the fix wave (see `STATUS.md`).
- **Done when:** no "Laravel" visible to users; Storybook-style component page renders all core components in EN/BN, light/dark, 360 px.

### Phase 2 Auth & onboarding — M

**Goal:** a doctor signs up with a phone number and invites their assistant.

- Login with email **or** BD mobile (`+8801…`), SMS OTP (log driver in dev), lockout after 5 failures.
- Onboarding wizard: "I am a doctor" → create practice workspace (doctor profile minimal + `PRACTICE_OWNER`); "I work for a doctor" → accept invitation.
- Invitations by SMS link; assistant gets `RECEPTIONIST`.
- Sessions list + revoke; clear `df_tenant` on logout; pin enum values with tests.
- MFA required for doctors per spec §10 (setting, default on in production).
- **Done when:** feature tests for every flow; a doctor and an invited assistant can both sign in by phone and land in the same practice; cross-tenant attempts return 404.

### Phase 3A Doctor profile, verification & chambers — M

**Goal:** the owner's first wish — **doctor document upload** — plus where and when the doctor sits.

- Doctor profile: names EN/BN, BMDC number, specialties, qualifications, photo, signature image.
- **Verification upload:** BMDC certificate / NID scans; private storage; size/type limits; virus scan (ClamAV, fail closed) or a documented interim; admin approve/reject with note; status shown to the doctor.
- Chambers: name, address, district, serial phone; fee, follow-up fee.
- Schedules: weekday, start/end, capacity, reserved online serials; overlap guard in app code (TiDB/Postgres host lacks `EXCLUDE`).
- Holidays and leave close sessions.
- **Done when:** a doctor completes profile + uploads documents + sets one chamber schedule; admin verifies; unverified doctors cannot print prescriptions.

### PostgreSQL switch — S (before 4A)

- Choose host per D2; dedicated migration vs runtime DB users; run the whole suite on PostgreSQL in CI.
- Re-prove upsert confinement and `lockForUpdate` concurrency; add RLS as a second wall if the host supports it.
- **Done when:** CI green on SQLite **and** PostgreSQL.

### Phase 4A Front desk & serials — L

**Goal:** the assistant runs a whole evening in DocFlow faster than with paper.

- Patients: register in a few taps (name, phone, age/gender), patient code, search by name/phone/code.
- Sessions per schedule/date; serial numbers never reused; walk-in serials; reserved online serials (unused for now).
- Queue: check in, waiting, call next, in consultation, done, no-show; status history.
- "Now serving" screen (TV/second phone), polling every 10 s.
- SMS: serial confirmation, "your turn soon", via the chosen aggregator; Bangla templates; no clinical text.
- Job middleware that carries the workspace into queued jobs.
- Speed targets: add walk-in < 10 s; call next = 1 tap.
- **Done when:** 50 parallel serial requests produce no duplicate numbers (on PostgreSQL); Playwright flow: register walk-in → check in → call → complete; usability test with one real assistant recorded in STATUS.

### Phase 5A Prescriptions (core) — L

**Goal:** the doctor writes, approves and prints a prescription in under 2 minutes.

- Builder: vitals, complaints, diagnosis, investigations, advice, follow-up; autosave.
- Medicine search **in Laravel** from the DGDA registry import (D4); line format per spec §13.2; doctor's last-used dose prefill; custom medicines.
- Allergy warnings by generic; sign-off checks per §13.3; "electronic approval" wording (analysis §4.4).
- Immutability: final versions locked by DB triggers (SQLite + PostgreSQL) and model hooks; amend creates a version; void keeps the record.
- PDF: A4/A5 pad (classic layout first), Bangla digits, BMDC number, scanned signature, QR to `/verify/<code>` showing authenticity only.
- **Done when:** tests prove a signed version cannot change at DB and app level; PDF renders in EN and BN; verify page leaks no patient data.

**→ M1 pilot:** 10–15 doctors use it free for 4 weeks. Measure: evenings run in DocFlow, serials/week, prescriptions/week, time-to-walk-in, drop-off reasons.

---

## M2 Paid launch

### Phase 6A Billing (manual) — M

- Plans: Free, Starter ৳499, Professional ৳999 (monthly/yearly; lead with yearly); SMS allowance per plan; 14-day trial once.
- `Entitlements` service → HTTP 402 `PLAN_LIMIT`; nothing deleted on lapse.
- Manual bKash/Nagad/bank/cash: admin-configured details, TrxID submission, duplicate refusal, admin confirm/reject with reason, notifications; invoices `INV-YYYYMM-NNNNNN` with PDF; 15% VAT handling per counsel.
- Lifecycle job: trial end, renewal invoice, grace, expiry; skip expiry while a payment awaits review.
- **Done when:** end-to-end manual payment test passes; duplicate TrxID refused; no expiry while a payment waits.

### Phase 7A Admin (minimal) — S

- Super-admin console with MFA: doctor verification queue, payments to confirm, users (suspend/reactivate), workspaces, audit log viewer.
- Append-only `audit_logs` (triggers on PostgreSQL) replacing the `tenancy.system` log line.
- **Done when:** admin feature tests; audit rows cannot be changed.

### Phase 8A Offline-tolerant desk — M

- Installable PWA; cached app shell; today's queue readable offline; walk-in/check-in actions queued locally and replayed in order; reserved offline serial blocks (spec §19.1) so numbers never clash; clear online/offline banner.
- **Done when:** Playwright: go offline, add 3 walk-ins, reconnect → identical records, no duplicate serials.

### Launch checklist (before charging)

- Counsel sign-off (D3), consent screens, privacy policy and terms in EN/BN, DPO named.
- Native Bangla review complete.
- Backups encrypted + one restore drill; uptime monitor; error tracking with scrubbing.
- Security headers/CSP, rate limits (spec §23).

---

## M3 Patients online

### Phase 4B Online booking & patient portal — L

Online serial booking within reserved serials, guest booking with SMS code, cut-offs, auto-confirm, cancel; patient portal: my serials, my prescriptions (PDF), share history consent (spec §12.7); waiting list.

### Phase 3B Public directory — M

Verified doctors only; search by name/specialty/district; transparent ranking; cached public pages; SEO in EN/BN.

---

## M4 Clinics

### Phase 3C Organizations — L

Org workspace types, branches, departments, staff roles (ORG_OWNER/ADMIN/DOCTOR/RECEPTIONIST/ACCOUNTANT), last-owner protection, multi-doctor front desk, org doctor "own queue only".

### Phase 6B Billing for organizations & reports — M

Basic ৳1,999 / Business ৳4,999 / Enterprise; seat limits; reports + CSV export (formula-injection safe); accountant role.

---

## M5 Scale & offline

### Phase 5B Medicine intelligence — L

Go `search-svc` if Laravel search misses p95 < 150 ms; normaliser in Go + PHP with shared vectors; drug info panel by route (only licensed text); templates; pad designer.

### Phase 7B Gateways & mobile money automation — M

SSLCommerz / bKash / Nagad adapters (idempotent callbacks, server-side verify) once a trade licence exists; recurring only if verified.

### Phase 8B Full admin — M

Analytics (MRR/ARR, churn), support tickets, notification templates, settings, break-glass access with 4-hour CHECK.

### Phase 9 Clinic server & apps — L+

`clinic-agent` (Go), clinic-server mode, encrypted backups/restore; offline prescription signing; Expo apps on the `/api/v1` API with Sanctum tokens; Tauri desktop shell.

### Phase 10 Production readiness — M (continuous from M2)

OWASP ASVS L2 walkthrough, CSP, monitoring, restore drills, performance budgets (login < 1.5 s on Slow 4G), accessibility audit, UAT on real phones and clinic PCs.

---

## Dependency map

```
1.5 → 2 → 3A → PG switch → 4A → 5A → (pilot) → 6A → 7A → 8A → (paid launch)
                                   4A → 4B → 3B
                         3A → 3C → 6B
                                   5A → 5B
                                   6A → 7B
                                   7A → 8B
                                   8A → 9
```

## Review points

- After M1 pilot: revisit pricing, SMS allowance, and whether online booking (4B) or clinics (3C) comes next, using pilot data.
- After M2: decide on funding vs bootstrapping based on paid conversion.

# DocFlow project analysis

> Renamed to **Medikrom (মেডিক্রম)** on 2026-12-07; older text may say DocFlow.

Date: 2026-12-07. Inputs: [`BUILD-SPEC.md`](BUILD-SPEC.md), the Phase 0+1 code and reviews, and the market report [`reports/Bangladesh clinic SaaS market.md`](reports/Bangladesh%20clinic%20SaaS%20market.md).

This document says where DocFlow stands, what the market research changes in the spec, and which decisions the owner must make next. The phase plan lives in [`ROADMAP.md`](ROADMAP.md).

---

## 1. One-paragraph verdict

The product idea fits a real, unserved need: Bangladeshi chambers run 60–100+ patients a night through a paper serial book and an overloaded assistant, and no software vendor owns that desk. The spec is thorough and safety-minded, but it describes a platform for a funded team (Go services, mobile apps, desktop shell, clinic server, admin console, gateways). The market rewards a **bootstrapped, revenue-first** product, so DocFlow should ship a narrow slice that a single doctor's assistant uses every evening, charge for it early, and grow outward from that desk. Two research findings change the spec outright: **health data hosting** (keep a copy in Bangladesh) and **who the user is** (the assistant at the front desk, not the patient on an app).

---

## 2. Where the project stands

| Area        | State                                                                                                                                                                                                                                                                                                                                   |
| ----------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Stack       | Laravel 13 + Inertia 3 + React 19 + Tailwind 4, Pest 5, Larastan level 8. SQLite now, PostgreSQL target.                                                                                                                                                                                                                                |
| Phase 0+1   | Done. Git, CI gates, UUID v7, UTC + Dhaka helpers, workspace tables, permission matrix (26), fail-closed tenant scope that confines every read and write path, workspace resolution + picker, `/api/v1` error envelope, English + বাংলা with parity tests, teal theme, switchers, demo seed, Playwright smoke with axe and 360 px checks. |
| Quality bar | 229+ tests; every task passed an independent review; the tenant wall survived three review rounds (upsert takeover, bulk insert, case-variant columns were found and closed).                                                                                                                                                           |
| Known gaps  | Listed in [`STATUS.md`](STATUS.md): Bangla copy needs a native review, branding still says Laravel, CI has no GitHub remote yet, Go not installed.                                                                                                                                                                                      |
| Not started | Everything in spec Phases 2–10, including the owner's first wish, the doctor document upload (Phase 3).                                                                                                                                                                                                                                 |

The foundation is the expensive, risky part of a multi-tenant clinical app, and it is done well. Everything from here is feature work on top of it.

---

## 3. What the spec gets right

- **Safety rules up front** (spec §2): server-side permissions, tenant isolation with tests, immutable signed prescriptions, no clinical text in SMS, append-only audit. These match Bangladesh's new data law (health data is "sensitive") and protect the product's main asset, trust.
- **Serial-first booking engine** (§12): numbered serials, reserved online serials, walk-in serials, never reusing a number. This is how chambers already work.
- **Manual bKash/Nagad payments** (§16.3): research confirms gateways need a trade licence, TIN and business bank account that many solo doctors lack, and recurring billing through local gateways is unverified. Manual TrxID entry with admin confirmation is the right launch design.
- **Bangla everywhere** (§20): no competitor found leads with Bangla.
- **QR-verifiable prescription with BMDC number** (§13.5): fake doctors and forged registration numbers are a documented problem, so verification is a selling point, not decoration.
- **Offline thinking** (§19): rural internet use is 43.6% vs 75.7% urban and load-shedding of hours is reported; a desk that dies with the Wi-Fi will be abandoned.

---

## 4. What the research changes

Each item is a proposed spec change. Items marked **Owner decision** need the owner's answer before the phase that depends on them.

### 4.1 Hosting and data law (Owner decision, before production)

- **Finding:** The Personal Data Protection Ordinance 2025 treats health data as sensitive (explicit consent, breach notification, a data-protection officer). Its February 2026 amendment requires a synchronised real-time copy **in Bangladesh** for "restricted personal data"; whether ordinary patient records count is unconfirmed.
- **Conflict:** The spec puts the database in Singapore; the current test URL is TiDB Cloud in us-east-1.
- **Proposal:** Design for "primary or replica in Bangladesh". Options, cheapest first:
    1. Primary PostgreSQL in a Bangladeshi data centre (local cloud/colocation), backups encrypted off-site.
    2. Primary in Singapore + a streaming read replica in Bangladesh.
- **Action:** a Bangladeshi lawyer confirms (a) whether patient records are "restricted", (b) consent wording, (c) e-prescription validity (4.4). Budget this before taking real patient data.
- **Dev impact now:** none; SQLite stays. The PostgreSQL switch (already planned before booking) picks the host.

### 4.2 The real user is the assistant (spec change)

- **Finding:** Queues are run by an assistant at a table, patients book by phone call or walk in, online health usage is low, and illiteracy is a barrier for a fifth of non-users.
- **Proposal:** Reorder Phase 4: **front desk first** (walk-in serial in 3 taps, queue, call next, now-serving screen, SMS token), **online booking second**. The patient's first contact with DocFlow is an SMS with their serial number and a link, not an app.
- **Consequence for UX:** the front-desk screen is the most important screen in the product (see [`UX-STRATEGY.md`](UX-STRATEGY.md) when written).

### 4.3 SMS and feature phones (spec change)

- **Finding:** feature phones are still about half of new handsets; SMS costs ৳0.15–0.65 and must go through a BTRC-authorised aggregator.
- **Proposal:** every patient-facing event must work by SMS alone (serial booked, "your turn in ~3", prescription ready with short link). Add **SMS credits per plan** with pass-through top-ups, because SMS is a real per-patient cost.

### 4.4 E-prescription legality (Owner decision + counsel)

- **Finding:** no rule found that validates or bans e-prescriptions; legally binding digital signatures under the ICT Act 2006 need a CCA-licensed certificate.
- **Proposal:** call the sign-off an **"electronic approval"**, not a legal digital signature; the printed/PDF prescription carries the doctor's name, BMDC number, the doctor's scanned signature and the QR verification. Add CCA certificate signing later if counsel says it matters. Keep immutability and the audit trail regardless.

### 4.5 Medicine data source (Owner decision)

- **Finding:** DGHS publishes the DGDA registry (~39,196 products keyed by DAR number) in its FHIR code system; the spec's MedEx-derived text has no licence.
- **Proposal:** make the **DGDA/DGHS registry the primary catalogue** and treat MedEx text as optional until licensed (spec §26.5). Start medicine search **inside Laravel** (PostgreSQL full-text + trigram where the host supports it, or a PHP in-memory index), and build the Go `search-svc` only when measured latency demands it. This removes a Go dependency from the first launch.

### 4.6 Scope for a bootstrapped launch (spec change)

The spec's full platform is right as a destination and wrong as a first release. Proposed cuts for the first paid launch:

| Keep for launch                                                                     | Defer                                                    |
| ----------------------------------------------------------------------------------- | -------------------------------------------------------- |
| Practice workspace (one doctor + assistant)                                         | Multi-branch organizations, departments                  |
| Phone/email login, OTP, invitations for the assistant                               | Sanctum token API for mobile/desktop apps                |
| Doctor profile + BMDC + **verification document upload**                            | Public directory ranking, organization profiles          |
| Chambers, schedules, serial sessions                                                | Slot mode, waiting list, reschedule rules                |
| Front desk queue, walk-ins, now-serving, SMS                                        | Reverb real-time (poll every 10 s first)                 |
| Prescriptions: builder, medicine search (Laravel), sign, PDF, QR verify             | Drug info panel, templates, amend/void UI polish         |
| Manual bKash/Nagad billing, Free + Starter + Professional                           | Organization plans, gateways, proration                  |
| Minimal admin: verify doctors, confirm payments                                     | Analytics, tickets, templates editor, break-glass UI     |
| Offline: the desk keeps working through a short outage (PWA cache + queued actions) | Clinic server, `clinic-agent`, encrypted offline signing |

Organizations (clinics, diagnostic centres) come in the second release, once solo practices pay.

### 4.7 Pricing (keep, adjust packaging)

- ৳499 undercuts and ৳999 matches the subscription rivals (Hospify ~৳999); the real rival is a one-time licence at ৳28,000–85,000.
- **Proposal:** keep the prices; lead with **yearly prepaid** (fewer manual payments to confirm, beats the one-time licence on 3-year cost); keep a genuinely useful **Free** tier (one chamber, limited prescriptions/month) as the funnel; include an SMS allowance per tier.

### 4.8 Trust and go-to-market (Owner decision)

- **Finding:** pharma reps already sit at every chamber door and some photograph prescriptions; sponsorship is legal but a data and reputation risk. No sourced evidence shows which sales channel works.
- **Proposal:** **refuse pharma sponsorship** and say so publicly ("your prescriptions are never shared with drug companies"). Validate channels with a pilot: 10–15 doctors in one district through personal referral, measure activation (first 50 serials) and willingness to pay after the trial.

---

## 5. Risks

| Risk                                       | Likelihood | Impact              | Mitigation                                                                                                     |
| ------------------------------------------ | ---------- | ------------------- | -------------------------------------------------------------------------------------------------------------- |
| Data-law non-compliance (hosting, consent) | Medium     | High (fines, trust) | Counsel review; in-country copy; consent screens; DPO named; audit log already designed                        |
| Assistants don't adopt (too slow vs paper) | High       | High                | Front-desk speed target: walk-in serial in under 10 seconds; usability test with real assistants before launch |
| Doctors prefer one-time licence / piracy   | Medium     | Medium              | Yearly plan; free tier; show 3-year cost comparison; value only a service gives (SMS, backup, verification)    |
| Unstable power and internet                | High       | Medium              | Offline-tolerant desk (PWA), small pages, SMS fallback                                                         |
| Scope creep from the full spec             | High       | High                | Launch scope in §4.6; roadmap gates                                                                            |
| Single-developer bus factor                | Medium     | High                | Tests, docs, reviewed plans per phase (already the practice)                                                   |
| Funding winter (H1 2026 −95%)              | High       | Medium              | Revenue-first; low infrastructure cost                                                                         |
| Fake/unverified doctors on the platform    | Medium     | High                | BMDC number + document verification before public listing and before prescriptions print                       |
| Medicine data licensing                    | Medium     | Medium              | DGDA registry primary; MedEx only with licence                                                                 |
| Bangla copy quality                        | High       | Medium              | Native reviewer before launch; glossary of medical terms                                                       |

---

## 6. Technical analysis

**Strong:** tenant isolation (single enforcement point, confined writes, exhaustiveness test), permission matrix in code, bilingual plumbing with CI checks, review discipline.

**Watch list (from reviews, scheduled in the roadmap):**

- Clear `df_tenant` on logout (Phase 2).
- Job middleware that carries the workspace into queued jobs (before the first tenant job, Phase 4).
- Pin enum string values with a test (Phase 2).
- PostgreSQL switch: re-prove upsert confinement and `lockForUpdate` booking concurrency (before Phase 4 booking).
- Inertia translations sent once per locale (done or in progress in the fix wave).
- Branding: `APP_NAME=DocFlow`, logo, favicon (Phase 1.5).

**Architecture choices to revisit:**

- Go services only when measurements justify them (search latency, PDF rendering). Laravel can render PDFs via a headless Chromium wrapper on the server at first; the spec's crash-recovery requirement still applies.
- Real-time "now serving": start with 10-second polling; Reverb when an organization has a display screen.

---

## 7. Decisions the owner must make

| #   | Decision                                                                     | Needed before                      | Recommendation                                               |
| --- | ---------------------------------------------------------------------------- | ---------------------------------- | ------------------------------------------------------------ |
| D1  | Approve the launch scope in §4.6                                             | Phase 2 planning                   | Approve                                                      |
| D2  | Hosting: in-country primary vs Singapore + BD replica; provider              | PostgreSQL switch (before Phase 4) | In-country primary if a reliable host is found; else replica |
| D3  | Engage Bangladeshi counsel (data law, e-prescription, platform registration) | First real patient data            | Yes                                                          |
| D4  | Medicine catalogue source: DGDA registry primary, MedEx licence or drop      | Phase 5                            | DGDA primary                                                 |
| D5  | SMS provider (BTRC-authorised aggregator) and sender ID                      | Phase 4                            | Pick one with an API and delivery reports                    |
| D6  | Pharma sponsorship policy                                                    | Launch marketing                   | Refuse publicly                                              |
| D7  | Pilot district and first 10–15 doctors                                       | Phase 4 done                       | Owner's own network first                                    |
| D8  | Native Bangla reviewer                                                       | Before pilot                       | Hire per hour                                                |

---

## 8. What to validate with real doctors (cheap, now)

1. Walk through a paper serial evening with two assistants; time each step.
2. Show a clickable prototype of the front desk; measure time to add a walk-in.
3. Ask 15 doctors: current tools, what they paid, monthly vs yearly, what would make them switch.
4. Ask 5 pharmacies whether they accept a printed prescription with a QR code.
5. Test SMS wording in Bangla with older patients.

Each answer can move the roadmap; none needs code.

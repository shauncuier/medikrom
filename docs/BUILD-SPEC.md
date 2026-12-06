# DocFlow: complete build instructions (Laravel + Go + MySQL)

> Renamed to **Medikrom (মেডিক্রম)** on 2026-12-07; older text may say DocFlow.

This document tells a developer, a team or an AI coding agent how to build **DocFlow** from scratch on **Laravel, Go and MySQL**. It describes the same product as the current repository (NestJS, Next.js, Prisma), with every rule that product already follows. Where the new stack needs a different technique, it says so.

Read it top to bottom once. Then build phase by phase (§21), and treat every **must** as a requirement with a test.

> **Local deviations** for this repository are recorded in `docs/superpowers/specs/` design docs. Where they differ from this file, the design doc wins for its phase.

---

## Contents

1. [The product in one page](#1-the-product-in-one-page)
2. [Non-negotiable rules](#2-non-negotiable-rules)
3. [Architecture: what Laravel, Go and MySQL each do](#3-architecture)
4. [Technology and versions](#4-technology-and-versions)
5. [Repository layout](#5-repository-layout)
6. [Users, workspaces and roles](#6-users-workspaces-and-roles)
7. [Permissions](#7-permissions)
8. [Tenancy and data isolation on MySQL](#8-tenancy-and-data-isolation-on-mysql)
9. [Data model](#9-data-model)
10. [Authentication and sessions](#10-authentication-and-sessions)
11. [Doctors, chambers and schedules](#11-doctors-chambers-and-schedules)
12. [Patients and the booking engine](#12-patients-and-the-booking-engine)
13. [Prescriptions](#13-prescriptions)
14. [Medicine catalogue and search (Go)](#14-medicine-catalogue-and-search-go)
15. [PDF service (Go)](#15-pdf-service-go)
16. [Subscriptions and payments](#16-subscriptions-and-payments)
17. [Notifications](#17-notifications)
18. [Administration](#18-administration)
19. [Offline: sync, clinic server, offline desk](#19-offline-sync-clinic-server-offline-desk)
20. [Web UI, languages and accessibility](#20-web-ui-languages-and-accessibility)
21. [Build phases and acceptance criteria](#21-build-phases-and-acceptance-criteria)
22. [API conventions](#22-api-conventions)
23. [Security checklist](#23-security-checklist)
24. [Testing](#24-testing)
25. [Deployment and operations](#25-deployment-and-operations)
26. [Decisions still open](#26-decisions-still-open)
27. [Glossary](#27-glossary)

---

## 1. The product in one page

**DocFlow** is a bilingual (English and বাংলা) system for doctors, chambers, clinics, hospitals and diagnostic centres in Bangladesh, and for their patients. It must work in rural areas with slow or no internet.

| Who                    | What they do in DocFlow                                                                                                                                                                                                                    |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Patient**            | Finds doctors, books a serial or slot (online, as a guest with a phone code, or walks in), sees and manages appointments, receives signed prescriptions as PDF, lets a chosen doctor see their history from other providers for a set time |
| **Doctor**             | Keeps a verified profile; runs chambers with schedules, fees and booking rules; sees the day's queue; writes, signs, amends and voids prescriptions; designs their printed pad                                                             |
| **Clinic staff**       | Front desk (queue, walk-ins, check-in, "now serving"), patient registration, reports; accountants see invoices                                                                                                                             |
| **Clinic owner/admin** | Branches, departments, staff, invitations, roles, chambers, billing                                                                                                                                                                        |
| **DocFlow admin**      | Platform figures, users, doctor verification, organizations, subscriptions, payments to confirm, support tickets, templates, settings, audit log, emergency record access                                                                  |

Two kinds of **workspace** share the platform:

- a **practice**: one independent doctor and their staff;
- an **organization**: a clinic, hospital, diagnostic centre or medical centre, with branches, departments, doctors and staff.

**Business model:** subscription plans per workspace, with a 14-day trial (§16). **At launch, payments are manual** (bKash, Nagad, bank transfer, cash), confirmed by a DocFlow admin. Online gateways come later.

---

## 2. Non-negotiable rules

These apply to every line of code, every commit and every contributor, human or AI.

1. **The server decides every permission.** The UI only hides what a user can't use.
2. **Workspaces never see each other's data.** Every tenant query is scoped (§8), and tests prove it for every table.
3. **Signed prescriptions never change.** Amendments create a new version; voiding keeps the record (§13).
4. **No clinical details in SMS.** SMS texts name no diagnosis or medicine; consent SMS names no doctor.
5. **No tokens in browser storage.** The web app uses httpOnly cookies. Mobile and desktop use secure OS storage.
6. **Nothing is deleted when a plan lapses.** The workspace falls back to free-plan limits.
7. **Audit every sensitive action.** The audit log is append-only.
8. **Demo data only in seeds.** Never real patients, real phone numbers or real medical records.
9. **Every string in both languages.** English and Bangla files stay in step; a CI check fails if a key is missing.
10. **Ask the product owner before decisions** about clinical safety, data ownership, payments or anything irreversible.
11. **Never claim a feature is done** without a passing test or a recorded manual check. Record limitations in `docs/STATUS.md`.
12. **Latest stable packages.** Don't pin to release candidates.
13. **No AI attribution in git.** No `Co-Authored-By` or "Generated with" lines in commits or pull requests.
14. **Don't commit medicine data files** (scraped or downloaded catalogues). Commit only the scripts that build them.
15. **Database resets need explicit consent** (`migrate:fresh` on any shared or real database). Tests run on their own database.

---

## 3. Architecture

```mermaid
flowchart LR
  subgraph Clients
    W[Browser: Laravel + Inertia React]
    M[Mobile apps: Expo]
    D[Desktop shell: Tauri]
    O[Offline desk: browser, encrypted]
  end
  subgraph Cloud["DocFlow online (Singapore)"]
    L[Laravel app\nweb + API + admin\nqueues, scheduler]
    S[Go: search-svc\nmedicine search in memory]
    P[Go: pdf-svc\nheadless Chromium]
    DB[(MySQL 8.4\nor TiDB Cloud)]
    R[(Redis\nqueues, cache, rate limits)]
    F[(Cloudflare R2\nfiles, virus-scanned)]
  end
  subgraph Clinic["Clinic PC (no internet needed)"]
    CL[Laravel app\nclinic-server mode]
    CA[Go: clinic-agent\nsync, backups, service]
    CDB[(MySQL 8.4)]
  end
  W --> L
  M --> L
  D --> L
  O -. sync .-> L
  L --> DB
  L --> R
  L --> F
  L -->|HTTP, internal| S
  L -->|HTTP, internal| P
  S --> DB
  CL --> CDB
  CA <-->|outbox / change feed| L
  CA --> CDB
```

### Who does what

| Part                  | Responsibility                                                                                                                                                                                                                                                      | Why this tool                                                                                           |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| **Laravel**           | Everything with business rules: accounts, workspaces, permissions, doctors, chambers, booking, patients, prescriptions, billing, notifications, admin, audit, sync API, web pages (Inertia + React), the JSON API for mobile and desktop, queues and scheduled jobs | Fast to build forms, rules and admin screens; strong ecosystem for auth, queues, mail, i18n and testing |
| **Go `search-svc`**   | Keeps the whole medicine catalogue (~51,000 products today, ~78,000 collected) in memory and answers each keystroke in a few milliseconds (§14)                                                                                                                     | Needs predictable sub-30 ms latency on every keystroke, at any database distance                        |
| **Go `pdf-svc`**      | Renders prescription and invoice PDFs from HTML with headless Chromium, with Bangla fonts embedded (§15)                                                                                                                                                            | Long-lived browser process with crash recovery; keeps Chromium out of PHP workers                       |
| **Go `clinic-agent`** | On a clinic PC: runs the clinic server as a background service, replays offline actions to the cloud, pulls cloud changes, takes nightly encrypted backups and restores them (§19)                                                                                  | One small binary per OS, no runtime to install, easy to run as a Windows service                        |
| **MySQL 8.4**         | The single source of truth, online and on clinic PCs                                                                                                                                                                                                                | Requested stack; enforces CHECK constraints, has triggers and generated columns                         |

Laravel is the **only** writer of business data. Go services either read (search) or act on Laravel's behalf through its API (clinic-agent). `pdf-svc` touches no database at all.

---

## 4. Technology and versions

Use the **latest stable** release of each when you start, and record exact versions in the lockfiles. Minimums:

| Area                     | Choice                                                                                        | Minimum              |
| ------------------------ | --------------------------------------------------------------------------------------------- | -------------------- |
| Language                 | PHP                                                                                           | 8.4                  |
| Framework                | Laravel                                                                                       | 12                   |
| Web UI                   | Inertia.js + React + TypeScript, Tailwind CSS, shadcn/ui (Radix)                              | React 19, Tailwind 4 |
| Auth                     | Laravel Fortify (web, cookies), Laravel Sanctum (mobile/desktop tokens)                       | —                    |
| Queues                   | Laravel queues on Redis, Laravel Horizon for monitoring                                       | Redis 7              |
| Realtime ("now serving") | Laravel Reverb (WebSockets)                                                                   | —                    |
| Go services              | Go, `net/http` (or chi), `pgx`-equivalent `go-sql-driver/mysql`, `chromedp`                   | Go 1.25              |
| Database                 | MySQL Community 8.4 LTS (or TiDB Cloud in MySQL mode, see §8.5)                               | 8.4                  |
| Files                    | Cloudflare R2 (S3 API) via Laravel filesystem; ClamAV scan before storing                     | —                    |
| Mobile                   | Expo (React Native), unchanged from today; talks to the Laravel API                           | —                    |
| Desktop                  | Tauri 2 shell around the web app, unchanged from today                                        | —                    |
| Tests                    | Pest (PHP), Go `testing`, Playwright (end to end and accessibility)                           | —                    |
| Static checks            | Larastan (PHPStan level 8), Laravel Pint, `go vet` + `staticcheck`, ESLint, TypeScript strict | —                    |
| CI                       | GitHub Actions                                                                                | —                    |

---

## 5. Repository layout

One repository:

```
docflow/
  app-laravel/                Laravel application (web, API, admin, jobs)
    app/
      Domain/                 one folder per module (see below)
      Http/Controllers/Api/   JSON API for mobile/desktop/sync
      Http/Controllers/Web/   Inertia pages
      Http/Middleware/        tenant resolution, locale, security headers
      Policies/               one policy per model
      Support/                money, phone numbers, Asia/Dhaka time, Bangla digits
    database/migrations/      MySQL migrations (with raw SQL for triggers and CHECKs)
    database/seeders/         demo data only (isDemo = true)
    lang/en/ lang/bn/         every UI string, same keys
    resources/js/             React pages and components (Inertia)
    routes/web.php api.php
    tests/Feature/ tests/Unit/
  services/
    search-svc/               Go: medicine search
    pdf-svc/                  Go: HTML to PDF
    clinic-agent/             Go: clinic-server service, sync, backups
  apps/
    mobile/                   Expo app (staff and patient)
    desktop/                  Tauri shell
  data/medicines/             scripts that build the medicine master file (data itself git-ignored)
  infrastructure/             Docker, Nginx, deployment, backups
  docs/                       PLAN, STATUS, CHECKLIST, SECURITY, DEPLOYMENT, this file
```

Domain modules in `app/Domain/`: `Auth`, `Tenancy`, `Organizations`, `Doctors`, `Chambers`, `Scheduling`, `Booking`, `Patients`, `Clinical`, `Consents`, `Prescriptions`, `Medicines`, `Billing`, `Notifications`, `Files`, `Audit`, `Admin`, `Sync`, `Edge`.

Each module holds its models, actions (one class per use case, e.g. `BookAppointment`), events, jobs, policies and form requests. Controllers stay thin: validate, authorize, call an action, return a resource.

---

## 6. Users, workspaces and roles

### 6.1 Users

One `users` row per person. A user signs in with **email or Bangladeshi mobile number** (normalised to `+8801XXXXXXXXX`). Status: `PENDING_VERIFICATION`, `ACTIVE`, `SUSPENDED`.

**Platform roles** (`user_roles`, many per user): `SUPER_ADMIN`, `DOCTOR`, `PATIENT`.

### 6.2 Workspaces

A workspace is either an **organization** or a doctor's **practice**. It is referenced as `org:<uuid>` or `practice:<uuid>` (the practice id is the doctor profile id).

- **Organization types:** `CLINIC`, `HOSPITAL`, `DIAGNOSTIC_CENTER`, `MEDICAL_CENTER`.
- **Organization roles** (`organization_members.role`): `ORG_OWNER`, `ORG_ADMIN`, `DOCTOR`, `RECEPTIONIST`, `ACCOUNTANT`.
- **Practice roles** (`practice_members.role`): `PRACTICE_OWNER`, `RECEPTIONIST`.

A user can belong to several workspaces. The **active workspace** travels with every request: header `X-Tenant: org:<uuid>` for API clients, a cookie `df_tenant` for the web app, or `?tenant=` on PDF links that open in a new tab. The server checks membership on every request.

**Last-owner protection:** the last `ORG_OWNER` can't leave, be removed or be demoted.

---

## 7. Permissions

Permissions live **in code** (`app/Domain/Tenancy/Permissions.php`), versioned and tested; not in the database.

| Permission                                                       | Meaning                                                                                |
| ---------------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `tenant:read` / `tenant:update`                                  | See / edit workspace settings                                                          |
| `billing:manage`                                                 | Plans, checkout, payments                                                              |
| `branch:manage`, `department:manage`                             | Organization structure                                                                 |
| `member:read` / `member:manage`                                  | See / manage staff and invitations                                                     |
| `chamber:read` / `chamber:manage`, `schedule:manage`             | Chambers and schedules                                                                 |
| `patient:create` / `patient:read` / `patient:update`             | Demographics only                                                                      |
| `clinical:read` / `clinical:write`                               | History, allergies, vitals, notes. **Also needs a care relationship** with the patient |
| `appointment:read` / `appointment:create` / `appointment:manage` | Booking and front desk                                                                 |
| `appointment:consult`                                            | Start consultation, complete (clinicians only)                                         |
| `report:read`                                                    | Reports and CSV export                                                                 |
| `prescription:read` / `prescription:write`                       | Clinical: doctors only, plus a care relationship                                       |
| `invoice:read`, `payment:record`                                 | Accounts                                                                               |
| `sync:use` / `sync:manage`                                       | Offline sync; review failed offline actions                                            |

**Role → permissions:**

| Role                             | Permissions                                                                                                                                                                                                             |
| -------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Front desk set** (used below)  | `tenant:read chamber:read member:read patient:create patient:read patient:update appointment:read appointment:create appointment:manage sync:use`                                                                       |
| `ORG_OWNER`                      | Org admin set + `billing:manage invoice:read`                                                                                                                                                                           |
| `ORG_ADMIN`                      | Front desk set + `tenant:update branch:manage department:manage member:manage chamber:manage schedule:manage report:read sync:manage`                                                                                   |
| `RECEPTIONIST` (org or practice) | Front desk set                                                                                                                                                                                                          |
| `ACCOUNTANT`                     | `tenant:read invoice:read payment:record report:read`                                                                                                                                                                   |
| Org `DOCTOR`                     | `tenant:read chamber:read patient:read appointment:read appointment:consult clinical:read clinical:write report:read prescription:read prescription:write sync:use`. Sees **only their own** queue and patients         |
| `PRACTICE_OWNER`                 | Front desk set + `tenant:update member:manage chamber:manage schedule:manage report:read appointment:consult clinical:read clinical:write billing:manage invoice:read prescription:read prescription:write sync:manage` |

No organization role other than `DOCTOR` gets any `clinical:*` or `prescription:*` permission.

**Implementation:** a `RequirePermission` middleware (`->middleware('perm:prescription:write')`) plus model policies. Policies also check the **care relationship** for clinical data and the **own-doctor scope** for org doctors. A unit test asserts the whole matrix above.

---

## 8. Tenancy and data isolation on MySQL

MySQL has no row-level security, so isolation is enforced **in the application, in one place**, and proven by tests.

### 8.1 Tenant columns

Every tenant-owned table has `organization_id` and `practice_doctor_id`, both nullable, **exactly one** set:

```sql
CONSTRAINT chk_one_tenant CHECK ((organization_id IS NULL) <> (practice_doctor_id IS NULL))
```

(MySQL 8.0.16+ enforces CHECK. MySQL forbids CHECKs on columns used by cascading foreign keys; for those tables, enforce it in the model's `saving` hook and in a test.)

### 8.2 One enforcement point

- A `TenantContext` singleton is set by middleware from the authenticated user and the requested workspace, after checking membership.
- A global scope `TenantScope` is applied by a `BelongsToTenant` trait to every tenant model. It adds `where organization_id = ?` or `where practice_doctor_id = ?` to **every** query: select, update, delete, count, exists, aggregates.
- The trait's `creating` hook fills the tenant columns from the context and **rejects** a write whose tenant differs.
- **Fail closed:** querying a tenant model with no `TenantContext` throws, except inside `Tenancy::system(fn () => ...)`, which jobs and the admin console use and which is audited.
- Raw SQL (`DB::select`) on tenant tables is banned by a static check (a Larastan rule or a CI grep), except in reviewed repository classes.

### 8.3 Patients across workspaces

- A patient row belongs to one workspace. A patient **user** links to their rows through `patient_account_links`.
- A doctor sees clinical data only with a **care relationship** (`care_relationships`: doctor + patient), created when they consult or prescribe.
- **Shared history:** a patient can let one named doctor see their signed prescriptions, allergies and vitals held by _other_ providers, through `patient_consents` (§12.7). This is the only path across workspaces. It runs in a dedicated, audited read service, never through normal queries.

### 8.4 Proof

An **exhaustiveness test** lists every model with `organization_id`, `practice_doctor_id` or `patient_id` and fails if it has no `BelongsToTenant` trait and no rule. For each tenant model, feature tests try cross-tenant read, update, delete and create, and expect 404 or 403.

### 8.5 MySQL or TiDB Cloud

The current product chose **TiDB Cloud (MySQL mode, Singapore)** for DocFlow online. If you use TiDB:

- **TiDB has no triggers.** Enforce immutability and the append-only audit log in model hooks and repository code (§13.4, §18.3), and keep the database triggers only on real MySQL (clinic servers, development).
- Partial unique indexes are replaced by **stored generated columns plus UNIQUE** (§9.3), which TiDB supports.
- Use `SELECT … FOR UPDATE` row locks, not `GET_LOCK()`.
- Test the suite on TiDB in CI.

---

## 9. Data model

### 9.1 Conventions

- **Ids:** UUID v7 stored as `CHAR(36)` (or `BINARY(16)` with a cast). Laravel: `HasUuids` with a v7 generator.
- **Timestamps:** `DATETIME(3)` in **UTC**; the connection uses `time_zone = '+00:00'`. Show times in **Asia/Dhaka**.
- **Money:** whole taka as `INT` (prices have no paisa in this product).
- **Text:** `utf8mb4`, collation `utf8mb4_0900_ai_ci` (case-insensitive search for free).
- **Soft delete:** clinical and financial data are never hard-deleted (`deleted_at`, `archived_at`, or a status).
- **Demo flag:** `is_demo` on seeded people, patients, appointments and prescriptions.
- **Sync:** synced tables carry `sync_seq BIGINT` (§19.1).

### 9.2 Tables (64)

**Accounts and access:** `users`, `user_roles`, `sessions` (refresh sessions), `mfa_factors`, `mfa_recovery_codes`.

**Organizations:** `organizations`, `organization_branches`, `departments`, `organization_members`, `practice_members`, `invitations`.

**Doctors:** `specializations`, `doctor_profiles`, `doctor_specializations`, `doctor_qualifications`, `doctor_verifications`, `doctor_leaves`.

**Chambers and scheduling:** `chambers`, `doctor_chambers` (fee, follow-up fee, booking rules), `chamber_schedules`, `chamber_holidays`, `appointment_sessions`, `serial_blocks`.

**Patients and clinical:** `patients`, `patient_account_links`, `care_relationships`, `patient_consents`, `patient_allergies`, `patient_vitals`, `patient_medical_records`.

**Appointments:** `appointments`, `appointment_status_history`, `waiting_list_entries`.

**Medicines:** `medicines`, `generic_monographs`, `doctor_favorite_medicines`, `doctor_medicine_usage`, `lab_tests`.

**Prescriptions:** `prescription_pads`, `prescription_templates`, `prescriptions`, `prescription_versions`, `prescription_medicines`.

**Billing:** `subscription_plans`, `subscriptions`, `invoices`, `payments`, `payment_events`, `refunds`.

**Platform:** `break_glass_grants`, `notifications`, `notification_templates`, `sms_logs`, `email_logs`, `file_assets`, `audit_logs`, `system_settings`, `support_tickets`.

**Offline sync:** `sync_commands`, `sync_tombstones`, `sync_watermarks`, `sync_counter`, `edge_devices`, `edge_state`, `edge_outbox`.

### 9.3 Key tables in detail

**`doctor_chambers`:** `doctor_profile_id`, `chamber_id` (unique pair), `fee`, `follow_up_fee`, `online_booking_enabled` (default true), `allow_guest_booking` (false), `auto_confirm` (true), `booking_cutoff_minutes` (60), `cancel_cutoff_minutes` (120), `max_advance_days` (30), `is_active`.

**`chamber_schedules`:** `doctor_chamber_id`, `weekday` (0–6), `start_time`, `end_time` (local `HH:MM`), `mode` (`SERIAL` or `SLOT`), `slot_minutes` (15), `capacity`, `online_serials` (serials 1..n reserved for online booking; null = one shared sequence), `is_active`.

**`appointment_sessions`:** one row per schedule per date, created on first use: `schedule_id` + `date` unique; `starts_at`, `ends_at` (UTC), `mode`, `slot_minutes`, `capacity`, `online_serials`, `is_closed`.

**`patients`:** tenant columns; `patient_code` (unique per workspace, e.g. `P-D1001`), `full_name`, `phone`, `email`, `date_of_birth` or `age_years`, `gender`, `address`, emergency contact, `blood_group`, `photo_file_id`, `deleted_at`.

**`appointments`:** tenant columns; `session_id`, `doctor_profile_id`, `chamber_id`, `patient_id`, `serial_no` (**unique per session; never reused**, cancelled serials stay retired), `slot_start`, `status`, `source` (`ONLINE`, `OFFLINE`, `WALK_IN`), `fee`, `reason`, `booked_by_id`, `checked_in_at`, `completed_at`, `cancelled_at`, `cancel_reason`, `rescheduled_from_id` (unique), `reminder_sent_at`.

**One active booking per slot / per patient per session**, as generated columns plus UNIQUE (MySQL has no partial indexes):

```sql
ALTER TABLE appointments
  ADD active_slot_key VARCHAR(80) AS (IF(status IN ('PENDING','CONFIRMED','CHECKED_IN','WAITING','IN_CONSULTATION') AND slot_start IS NOT NULL,
      CONCAT(session_id,'|',DATE_FORMAT(slot_start,'%Y%m%d%H%i')), NULL)) STORED,
  ADD active_patient_key VARCHAR(80) AS (IF(status IN ('PENDING','CONFIRMED','CHECKED_IN','WAITING','IN_CONSULTATION'),
      CONCAT(session_id,'|',patient_id), NULL)) STORED,
  ADD UNIQUE KEY uq_active_slot (active_slot_key),
  ADD UNIQUE KEY uq_active_patient (active_patient_key);
```

Use the same pattern for "one draft version per prescription" and "one successful payment per invoice".

**`prescriptions`:** tenant columns; `doctor_profile_id`, `patient_id`, `appointment_id`, `chamber_id`, `pad_id`, `number` (unique, e.g. `RX-261127-415277`), `verification_code` (unique random token for the QR; reveals authenticity only), `status` (`DRAFT`, `FINALIZED`, `VOID`), `current_version_no`, `finalized_at`, `shared_with_patient_at`, `voided_at`, `void_reason`.

**`prescription_versions`:** `prescription_id` + `version_no` unique; `status` (`DRAFT`, `FINAL`); `language` (`en`/`bn`); vitals (`weight_kg`, `blood_pressure`, `pulse`, `temperature_c`, always °C); `chief_complaints`, `history`, `examination`, `diagnosis`, `investigations`, `treatment_plan`, `advice`, `follow_up_date`; `amendment_reason`; `created_by_id`, `signed_by_id`, `signed_at`, `content_hash` (SHA-256 of the canonical content); frozen look: `pad_snapshot` (JSON), `pad_logo_file_id`, `signature_file_id`, `temperature_unit`.

**`prescription_medicines`:** `version_id`, `sort_order`, `medicine_id` (nullable for custom lines), `name`, `generic_name`, `strength`, `form`, `dose`, `route`, `frequency` (e.g. `1+0+1`), `duration`, `quantity`, `instructions`, `meal_timing` (`BEFORE_MEAL`, `AFTER_MEAL`, `WITH_MEAL`, `ANY_TIME`), `steps` (JSON: "then 1+0+1 for 5 days").

**`medicines`:** `brand_name`, `generic_name`, `strength`, `dosage_form`, `manufacturer`, `route`, `source` (`CATALOG` or `CUSTOM`), `registration_no` (DGDA DAR number), `external_key` (unique, for idempotent imports), `kind` (`ALLOPATHIC`, `HERBAL`), `generic_key` (normalised generic, §14.2), `sources` (JSON array), `prices` (JSON; stored, **never shown on prescriptions**), `created_by_doctor_id` (custom only), `is_active`.

**`generic_monographs`:** `generic_key` + `route` unique (`any`, `oral`, `injection`, `eye`, `ear`, `nasal`, `inhalation`, `rectal`, `vaginal`, `topical`); `name`, `name_bn`, `drug_classes` (JSON), `sections` (JSON: `{key: {en, bn, titleEn, titleBn}}`), `source` (`medex`, `fda`), `source_url`, `innovator_url`.

**`doctor_medicine_usage`:** `doctor_profile_id` + `medicine_id` unique; `use_count`, `last_used_at`, last `dose`, `frequency`, `duration`, `instructions`, `meal_timing`. No patient data.

**`subscriptions`:** one per workspace (`organization_id` unique, `practice_doctor_id` unique); `plan_id`, `interval` (`MONTHLY`/`YEARLY`), `status` (`TRIALING`, `ACTIVE`, `PAST_DUE`, `EXPIRED`, `CANCELLED`), period start/end, `trial_ends_at`, `trial_used`, `grace_ends_at`, `cancel_at_period_end`, `pending_plan_id`, `pending_interval`, `renewal_reminder_sent_at`.

**`payments`:** `invoice_id`, `gateway` (`MANUAL`, `SSLCOMMERZ`, `BKASH`, `NAGAD`, `MOCK`), `transaction_id` (ours, unique), `gateway_ref` (unique; for manual payments `MANUAL:<METHOD>:<NORMALISED_TRXID>`), `amount`, `status` (`INITIATED`, `PENDING`, `SUCCEEDED`, `FAILED`, `CANCELLED`, `REFUNDED`, `PARTIALLY_REFUNDED`), `failure_reason`, `initiated_by_id`, `verified_at`. History in `payment_events`.

**`patient_consents`:** `patient_user_id`, `patient_id`, `doctor_profile_id`, `scope` (`RX_ALLERGIES_VITALS`), `status` (`ACTIVE`, `REVOKED`), `channel` (`PORTAL`, `DOCTOR_OTP`), `granted_by_user_id`, `expires_at`, `revoked_at`.

**`break_glass_grants`:** `admin_user_id`, tenant, `patient_id`, `purpose` (≥ 20 characters), `ticket_ref`, `expires_at` (≤ 4 hours, CHECK), `revoked_at`, `access_count`.

**`audit_logs`:** `actor_user_id`, `action` (e.g. `prescription.finalize`), `entity_type`, `entity_id`, tenant, `metadata` (JSON, no clinical text), `ip_hash`, `created_at`. Append-only (§18.3).

---

## 10. Authentication and sessions

- **Register** with email or phone and a password: 8–128 characters with at least one letter and one number (the current rule). Checking new passwords against a breached-password list is recommended. Phone sign-ups verify with a 6-digit SMS code; email with a link or code.
- **Login** with email or phone. Lock the account for 15 minutes after 5 failures; rate-limit by IP and by account.
- **Web:** Fortify with session cookies (`HttpOnly`, `Secure`, `SameSite=Lax`), CSRF protection.
- **Mobile and desktop:** Sanctum tokens: short-lived access token plus a rotating refresh token. **Reuse detection:** if an old refresh token is presented, revoke the whole session family and log `security.refresh_reuse`.
- **Sessions screen:** list active sessions, revoke one or all.
- **Two-step sign-in (TOTP):** QR enrolment, one-time recovery codes, replay protection. A platform setting `security.requireMfaForStaff` (**on by default in production**) forces it for admins, doctors and clinic staff; patients opt in. Admins can reset a user's MFA (audited).
- **Forgot / reset / change password.** Changing or resetting the password revokes other sessions.
- **Invitations:** by link, SMS or email; accepting creates the membership with the invited role.
- Optional later: Google sign-in behind an env flag.

---

## 11. Doctors, chambers and schedules

- **Doctor profile:** names in English and Bangla, BMDC number, specializations, qualifications, bio, languages, photo, signature image. **Verification:** the doctor uploads documents; an admin approves or rejects with a note. Only verified, visible doctors appear in the public directory.
- **Chambers:** name, type, address, district, city, phone for serials. A doctor links to chambers through `doctor_chambers` with fees and booking rules (§9.3).
- **Schedules:** per weekday, start and end time, `SERIAL` (numbered queue) or `SLOT` (fixed-length appointments), capacity, reserved online serials. **Overlap guard:** a doctor can't have two schedules that overlap in time on the same day, across chambers.
- **Holidays** (per chamber) and **leave** (per doctor) close sessions; existing bookings are notified.
- **Organizations:** branches, departments, staff and roles, invitations, overview counters.

---

## 12. Patients and the booking engine

### 12.1 Booking paths

| Path    | Who                       | Rules                                                                                          |
| ------- | ------------------------- | ---------------------------------------------------------------------------------------------- |
| Online  | Signed-in patient         | Needs `online_booking_enabled`, within `max_advance_days`, before `booking_cutoff_minutes`     |
| Guest   | Anyone with a phone       | Needs `allow_guest_booking`; phone verified by SMS code; creates or matches a patient by phone |
| Staff   | Front desk                | Any open session; can choose the patient                                                       |
| Walk-in | Front desk at the chamber | Takes the next walk-in serial                                                                  |

### 12.2 Capacity and serials

- **SERIAL mode:** the next serial is `max(serial_no) + 1` in the session, never reusing cancelled numbers. With `online_serials = n`, online bookings take 1..n and walk-ins or the front desk take n+1 onwards.
- **SLOT mode:** slots are `starts_at + k × slot_minutes`; one active booking per slot (unique key, §9.3).
- **Concurrency:** inside a transaction, lock the session row (`SELECT … FROM appointment_sessions WHERE id = ? FOR UPDATE`), then count and insert. Unique keys are the last line of defence; map a duplicate-key error to `SLOT_TAKEN` or `ALREADY_BOOKED`.
- Reject booking on holidays, leave, closed sessions, past cut-off or full capacity, each with its own error code.
- `auto_confirm` decides whether online bookings start `CONFIRMED` or `PENDING`.

### 12.3 Status machine

| From                                | Allowed next                              |
| ----------------------------------- | ----------------------------------------- |
| `PENDING`                           | `CONFIRMED`, `CANCELLED`                  |
| `CONFIRMED`                         | `CHECKED_IN`, `CANCELLED`, `NO_SHOW`      |
| `CHECKED_IN`                        | `WAITING`, `IN_CONSULTATION`, `CANCELLED` |
| `WAITING`                           | `IN_CONSULTATION`, `NO_SHOW`, `CANCELLED` |
| `IN_CONSULTATION`                   | `COMPLETED`                               |
| `COMPLETED`, `CANCELLED`, `NO_SHOW` | none                                      |

Only users with `appointment:consult` may move to `IN_CONSULTATION` or `COMPLETED`. Every change writes `appointment_status_history` (who, when, from, to, reason).

### 12.4 Patient portal

My appointments (upcoming and past), cancel or reschedule **before** `cancel_cutoff_minutes` (rescheduling links the new booking through `rescheduled_from_id`), join a **waiting list** for a full session (notified when a serial opens; statuses `WAITING`, `NOTIFIED`, `BOOKED`, `REMOVED`), my prescriptions with PDF download.

### 12.5 Front desk

Today's queue per doctor and chamber, check-in, mark waiting, "now serving" (pushed live with Reverb to a display screen and to patients), walk-in registration in a few taps, patient search by name, phone or code.

### 12.6 Public directory

Search doctors by name, specialty, district and chamber, with **transparent ranking** (verified first, then distance from the requested district, then availability). Doctor and organization profile pages with schedules and fees. Cache public pages; never cache personal data.

### 12.7 Consent-based shared history

- The patient grants one named doctor access from the portal (_Sharing_), or at the chamber by reading out a **one-time code sent to their own phone**. The SMS names no doctor and no clinical detail.
- Durations: 30 days, **6 months (default)**, 1 year, or until revoked. The patient can revoke at any time and is told in the app when a grant is made.
- Scope: signed prescriptions, allergies and vitals. **Never** clinical notes.
- Every read is audited.

### 12.8 Clinical records

Allergies (substance, reaction, severity `MILD`/`MODERATE`/`SEVERE`), vitals, medical records (`HISTORY`, `CONDITION`, `NOTE`, `INVESTIGATION`). Only with `clinical:*` **and** a care relationship.

---

## 13. Prescriptions

### 13.1 Builder

One screen, autosaving every ~1.2 seconds:

- vitals: weight, blood pressure, pulse, temperature in the doctor's unit (°C or °F; stored as °C; out-of-range input blocks signing);
- chief complaints, history, examination, diagnosis, investigations (with one-tap common lab tests from a catalogue of ~230), treatment plan, advice, follow-up date;
- medicine lines (§13.2), templates (save and apply), prescription language (English or Bangla), pad choice, **Preview PDF**.

### 13.2 Medicine lines

- **Search box (Go `search-svc`, §14):** results update within ~100 ms of each keystroke. Each option shows the form abbreviation, brand with the typed letters highlighted, strength, generic and maker, and badges for favourite, the doctor's use count, herbal and custom. **Enter** adds the medicine and puts the cursor in its **dose** field.
- **Picking fills in** the doctor's favourite defaults or, failing that, what they gave last time (dose, frequency, duration, meal timing, instructions). The doctor can edit everything.
- **Line format** everywhere (screen, review, PDF, history): `Tab. Napa 500 mg`, `Cap. Seclo 20 mg`, `Syp. Napa 120 mg/5 ml`, `Inj. Ceftron 1 gm`. Form abbreviations: Tab., Cap., Syp., Susp., Inj., Inf., Drop, Eye Drop, Ear Drop, Nasal Spray, Inh., Inh. Cap., Neb. Sol., Supp., Oint., Cream, Gel, Lotion, Sachet, ORS, Chew. Tab., Disp. Tab., Eff. Tab., Vag. Tab. Add the release type (ER, SR, CR, MR, DR, EC) only when the brand doesn't already say it. Don't repeat a strength already in the brand name ("Seclo 20" at 20 mg prints `Cap. Seclo 20 mg`).
- **Frequency** quick picks (`1+0+0`, `0+0+1`, `1+0+1`, `1+1+1`), duration quick picks (3, 5, 7, 10 days…), meal timing, quantity, instructions, and changing schedules ("→ then 1+0+1 for 5 days", up to 5 steps).
- **Custom medicines:** a doctor's private entries.
- **Allergy warnings:** match each line's generic (and drug class, e.g. penicillins) against the patient's allergies, shown on the line and again at sign-off. Wording says "may", because matching is by name.
- **Drug information panel** (ⓘ on each line): clinical text for the generic and **the medicine's own route** (§14.4), in English or Bangla, dosage first; "reference only" with the source; other brands of the same generic, strength and form, with **Use this** to swap the brand and keep the dose. **No prices.**

### 13.3 Sign-off

Draft → **Review & sign** dialog (patient, diagnosis, every medicine line) → the doctor ticks _"I have reviewed this prescription and approve it with my electronic signature"_ → **Finalize**. Signing fails, with a list of problems, if:

- there's no diagnosis or chief complaint;
- there's no medicine, investigation or advice;
- any medicine line lacks dose, frequency or duration;
- a temperature is out of range;
- an allergy warning hasn't been acknowledged with its own checkbox.

On signing:

- set the version `FINAL`, with signer, time and SHA-256 `content_hash`;
- freeze the pad design, logo, signature and temperature unit into the version;
- set the prescription `FINALIZED`;
- **learn** for search: upsert `doctor_medicine_usage` for each catalogue medicine with the dose given. An amendment counts only medicines the previous signed version didn't have;
- audit `prescription.finalize`.

### 13.4 Immutability

- A `FINAL` version and its medicine lines can **never** be updated or deleted.
- On MySQL, enforce with `BEFORE UPDATE` and `BEFORE DELETE` triggers that `SIGNAL SQLSTATE '45000'` when the row is final. On TiDB, enforce in model `updating`/`deleting` hooks and repository code.
- Test both paths.
- **Amend:** creates version n+1 as a draft copy with a required reason. Signing it makes it current; old versions stay viewable and printable as they were.
- **Void:** sets `VOID` with a reason; nothing is deleted.

### 13.5 Pads, PDF and verification

- **Pad designer:** letterhead (names in EN/BN, degrees, BMDC, logo), paper size (A4, A5, Letter), margins, layout (classic or modern), which sections show and their labels, accent colour, pre-printed letterhead mode, and a chamber footer (every active chamber with address, visiting days and hours from the schedules, and the serial phone; or this chamber only, or none). One pad per chamber can be the default.
- **PDF** through `pdf-svc` (§15). Bangla prescriptions print Bangla digits and labels.
- **QR code** links to `/verify/<verification_code>`: a public page showing **only** that the prescription is genuine (number, date, doctor), never patient data.
- **Share with patient:** appears in "My prescriptions" with PDF download, and the patient is notified (no clinical detail).

---

## 14. Medicine catalogue and search (Go)

### 14.1 Sources

| Source                                                                                                                                                                            | What it gives                                                           | Licence                                                                                                                                          |
| --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| **DGDA register** (Bangladesh's drug authority, public): allopathic (~41,700), Unani, Ayurvedic, herbal, homeopathic, imported, approved generics, manufacturers, official prices | Brands, generics, strengths, forms, makers, DAR registration numbers    | Public government data                                                                                                                           |
| **MedEx-derived lists**                                                                                                                                                           | Extra brands, indications, clinical text (English and Bangla)           | **No licence.** Used internally by the owner's decision; MedEx later blocked automated downloads with a CAPTCHA, which must not be worked around |
| **US FDA labels** (openFDA, public domain)                                                                                                                                        | Clinical text for generics MedEx doesn't cover, **one label per route** | Public domain; mark "US label: doses may differ in Bangladesh"                                                                                   |
| Arogga and other retailers                                                                                                                                                        | —                                                                       | **Not used.** Their terms forbid copying                                                                                                         |

Build the master file with scripts in `data/medicines/` (never commit the data). Import into MySQL with an idempotent `php artisan medicines:import` keyed by `external_key` and DAR number: it adds, updates and deactivates, and never deletes.

### 14.2 Normalisation (shared by import, search and matching)

- **Generic key:** split combinations on `+`, `,`, `and`, `&`; drop trailing salt and hydrate words (hydrochloride, sodium, maleate, monohydrate…) unless the ingredient is itself a salt (magnesium sulphate); sort; join with `+`. "Amlodipine Besilate + Telmisartan" becomes `amlodipine+telmisartan`.
- **Strength key:** "500 mg" = "0.5 g"; "500 mcg" = "0.5 mg"; ".5" = "0.5"; "500 mg/vial" = "500 mg"; concentrations to mg per ml; combination parts in any order.
- **Form family:** tablet, capsule, liquid, injection, eye, ear, nasal, inhalation, topical, rectal, vaginal, drops, with modified-release tablets kept apart.
- **Brand key:** drop trailing form words, release suffixes and a number that repeats the strength ("Seclo 20" at 20 mg → `seclo`).
- **Product key** = brand key + strength key + form family + maker. It deduplicates across sources.
- Write the normaliser once in Go (`search-svc/normalize`) and once in PHP, and run the **same test vectors** (a shared JSON file) against both.

### 14.3 `search-svc`

- On start, load all active catalogue medicines (id, brand, generic, strength, form, maker, kind, sources) into memory. About 50,000 rows take roughly 0.5 s and a few MB.
- Reload when the catalogue changes: poll `SELECT COUNT(*), MAX(updated_at) FROM medicines WHERE source='CATALOG'` every 30 s, or on a signal from Laravel after an import.
- Every 10 minutes, refresh the **popularity** map: how many doctors prescribe or favourite each medicine.
- **API:** `GET /search?q=napa%20500&limit=12` → JSON array of medicine ids and display fields. Internal network only, with a shared secret header.
- **Query parsing:** split `napa500` into `napa 500`. Form words (`tab`, `cap`, `syp`, `susp`, `inj`, `drop`, `oint`, `cream`, `gel`, `supp`, `inh`, `sachet`…) filter by form family, but only alongside other words. A form word that matches nothing is ignored. Numbers, with or without units, filter strengths; the last number being typed matches as a prefix ("seclo 4" finds 40 mg).
- **Scoring** (higher wins):

| Match                                                                                                                                                                                                   | Score               |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------- |
| Exact brand                                                                                                                                                                                             | 1000                |
| Brand starts with the query                                                                                                                                                                             | 800                 |
| Every word starts a brand word (first word first: 650, else 550)                                                                                                                                        | 650 / 550           |
| Exact generic / generic starts with query / every word starts a generic word                                                                                                                            | 500 / 470 / 420     |
| Every word starts a brand or generic word                                                                                                                                                               | 380                 |
| Brand contains the query (3+ letters)                                                                                                                                                                   | 300                 |
| Generic contains the query                                                                                                                                                                              | 250                 |
| One-word typo in the brand (Damerau-Levenshtein ≤1 for 4–6 letters, ≤2 for 7+), only when real matches don't fill the list, and only for entries sharing the first letter or with the first two swapped | 200 − 40 × distance |
| Same, in the generic                                                                                                                                                                                    | 120 − 30 × distance |

- **Add popularity:** `min(sources, 4) × 15 + min(doctors who prescribe or favour it, 20) × 4`.
- **Ties:** shorter brand, then alphabetical, then form order (tablet, capsule, liquid, sachet, drops, injection, cream…), then lower strength.
- **One option per product:** deduplicate by brand key + generic + strength key + form family, whatever the factory.
- **Laravel's side** (`GET /api/medicines?q=`): one query for the doctor's own rows (custom medicines, favourites and used medicines with their counts and last doses), scored with the same rules in PHP. Favourites go first (by use), then used medicines (most uses, then most recent; only **clear** matches, score ≥ 380, jump ahead while typing), then the `search-svc` results. An empty query shows "Your usual medicines".
- **Targets:** p95 under 30 ms in `search-svc` on 80,000 products; under 150 ms end to end.
- **Tests:** shared vectors such as `napa` → Napa 500 Tab first, `napa ext` → Napa Extend and Napa Extra, `seclo 40` → 40 mg only, `syp napa` → syrup only, `npaa` → Napa, `omep` → omeprazole brands before esomeprazole.

### 14.4 Clinical text by route

Map each dosage form to a route family (Tablet → oral, IV Infusion → injection, Eye Drops → eye, Cream → topical…). The info panel shows a `generic_monographs` row with route `any` (MedEx, which covers all forms) first, else the row for **the medicine's own route**, else nothing. **Never show another route's text.** FDA boxed warnings come only from prescription labels (on over-the-counter labels that field is packaging text), shown first in red.

---

## 15. PDF service (Go)

- `POST /render` with `{ html, paper: "A4"|"A5"|"Letter", margins }` returns `application/pdf`. Internal only, shared secret, 10 s timeout, 5 MB body limit.
- Keep one headless Chromium (`chromedp`) and reuse it. **If the browser crashes or disconnects, drop it and start a new one on the next request.** This was a real bug in the current product: test it by killing Chromium between two renders.
- Disable JavaScript in rendered pages and block every network request: HTML arrives with fonts, logo, signature and QR inlined as data URIs.
- Embed **Inter** and **Noto Sans Bengali** (OFL) for English and Bangla.
- Laravel builds the HTML from Blade templates (prescription classic and modern, invoice) and calls the service. Preview and download routes stream the result. Patients may download only their own shared prescriptions.

---

## 16. Subscriptions and payments

### 16.1 Plans (admin-editable; seed these)

| Plan         | Audience     | Monthly | Yearly  | Notes                             |
| ------------ | ------------ | ------- | ------- | --------------------------------- |
| Free         | Practice     | ৳0      | —       | 1 chamber, no staff               |
| Starter      | Practice     | ৳499    | ৳4,990  | 14-day trial                      |
| Professional | Practice     | ৳999    | ৳9,990  | 3 chambers, 2 staff, 14-day trial |
| Free         | Organization | ৳0      | —       |                                   |
| Basic        | Organization | ৳1,999  | ৳19,990 | 14-day trial                      |
| Business     | Organization | ৳4,999  | ৳49,990 | 14-day trial                      |
| Enterprise   | Organization | custom  | custom  | arranged by the team              |

Limits per plan: chambers, doctors, branches, staff seats, patient records, prescriptions per month, plus features (CSV export, online booking). One **`Entitlements`** service checks every limit and returns HTTP 402 with code `PLAN_LIMIT`.

### 16.2 Lifecycle (scheduled job every 15 minutes)

- **Trial:** once per workspace.
- **Trial ends:** create an invoice and mark `PAST_DUE`, with `grace_ends_at` = trial end + grace days.
- **Period ends:** if `cancel_at_period_end`, mark `CANCELLED`; otherwise create a renewal invoice and mark `PAST_DUE`.
- **Grace ends:** mark `EXPIRED`, falling back to free limits. **Nothing is deleted.** **Skip expiry** while the workspace has a manual payment waiting for review.
- **Reminders:** send N days before renewal.
- **Upgrade:** prorated now. **Downgrade:** scheduled for the end of the period. **Cancel** at period end, and **resume**.

### 16.3 Manual payments (launch)

- **Admin → Settings → Manual payment details** (`system_settings.billing.manual`):
    - bKash and Nagad: on/off, number, account type (personal "Send Money", agent "Cash In", merchant "Payment"), instructions;
    - bank: bank name, account name, number, branch, routing number, instructions;
    - cash: instructions.

    A method is offered only when it's on **and** its details are filled in. No numbers in code.

- **Doctor:**
    - chooses _Pay manually_ and picks a method;
    - sees the amount, the number or account and the invoice number to use as the reference, each with a copy button (the amount copies as digits only);
    - enters the transaction ID (4–60 characters), optionally the number they sent from and a note.

    This creates a `payments` row with `gateway = MANUAL`, `status = PENDING` and `gateway_ref = MANUAL:<METHOD>:<TRXID uppercased, spaces removed>`.

- **Rules:**
    - the same transaction ID can't be submitted twice;
    - only one waiting payment per invoice;
    - the method must be currently offered;
    - submissions are rate-limited;
    - the invoice must belong to the workspace.
- **Admin → Billing → To confirm** shows a count and, per payment, the doctor, contact, invoice, plan, amount, method, transaction ID, sender and note.
    - **Confirm** applies the invoice exactly as a verified gateway payment would: the plan becomes active and the doctor is notified "Payment received". Confirming twice changes nothing.
    - **Reject** needs a reason (5+ characters); the doctor is notified with it and can submit again.
- **Audit:** `payment.manual_submit`, `payment.manual_approve`, `payment.manual_reject`.

### 16.4 Gateways (later)

Adapters for SSLCommerz, bKash and Nagad. Each implements initiate, verify (server-to-server; never trust the browser redirect), and refund where the gateway allows it.

- Callbacks are idempotent, locked per payment and signature-checked.
- Amount and currency must match.
- A payment that arrives after its invoice closed is recorded for refund, not applied twice.
- Gateways appear automatically once their credentials are set.
- A mock gateway works in development only.

### 16.5 Invoices

Numbered (`INV-YYYYMM-NNNNNN`), A4 PDF, listed on the billing page with status (open, paid, void).

---

## 17. Notifications

- **Channels:** in-app inbox, SMS, email. SMS and email go through queued jobs with retries and are logged in `sms_logs` and `email_logs`.
- **Events:** OTP, shared-history code, history shared, appointment booked, confirmed, cancelled, rescheduled, reminder, waiting-list opening, invitation, verification reviewed, prescription shared, subscription expiring, payment received, payment failed, payment rejected, break-glass access.
- **Templates:** built-in English and Bangla defaults with `{{variables}}`, overridable by admins per event, channel and language.
- **SMS rules:** no clinical details, no doctor name on consent codes, OTPs masked in logs.
- **Reminder job:** appointment reminders 120 minutes before the session (`REMINDER_LEAD_MINUTES`); subscription reminders 3 days before renewal (`BILLING_REMINDER_DAYS`); grace period 7 days (`BILLING_GRACE_DAYS`). All configurable.
- **Drivers** are behind interfaces: a log driver in development, a real provider in production (credentials needed).

---

## 18. Administration

### 18.1 Console (super admin only; MFA required)

- **Overview** from live data: users, active users (30 days), doctors, verified doctors, organizations, patients, appointments, paying and trialling subscriptions, MRR and ARR, payments, pending verifications, open tickets.
- **Analytics** for an Asia/Dhaka date range: daily registrations and appointments, monthly net revenue (refunds deducted), plan distribution, churn, payment success and failure.
- **Management:** users (search, suspend or reactivate, which revokes sessions; last-admin protection), doctors (directory visibility), organizations (activate, verify), subscriptions (grant a plan for an offline deal), verification queue, billing (to confirm, payments, refunds, plan prices and trial days), support tickets (assign, internal note, resolve), notification templates, platform settings, audit log viewer.
- **CSV exports** are audited and protected against formula injection (prefix `=`, `+`, `-`, `@` cells with `'`).

### 18.2 Emergency access ("break glass")

An admin can open **read-only** access to one patient's record:

- they find the patient by **exact** patient code or phone only;
- they state a purpose of 20+ characters and a ticket reference;
- access lasts at most 4 hours, enforced by a CHECK;
- every open and read is audited;
- the workspace owners are notified.

### 18.3 Audit log

Append-only:

- **MySQL:** triggers reject `UPDATE` and `DELETE`, except the user foreign key set to null when an account is erased.
- **TiDB:** the same rule in code, plus a database user without `UPDATE`/`DELETE` on `audit_logs` for the runtime connection.

Log actions with ids and codes only, never clinical text.

---

## 19. Offline: sync, clinic server, offline desk

Rural clinics lose internet often. Build in this order.

### 19.1 Change feed (Laravel)

- Synced tables carry `sync_seq`, set on every insert and update from a single-row `sync_counter`. Inside the same transaction, run `UPDATE sync_counter SET v = LAST_INSERT_ID(v + 1)` and read `LAST_INSERT_ID()`.
- Hard deletes write `sync_tombstones`.
- A **settled horizon** stops the feed skipping rows from slow transactions: serve only rows below the lowest sequence still in flight.
- **`GET /api/sync/pull?since=<seq>`** returns changes scoped by workspace, role and care relationship, with the same permissions as normal reads.
- **`POST /api/sync/commands`** replays offline actions through the normal actions, as the user who made them, in order. Commands are idempotent by device-made UUID v7. Failures go to a **Sync issues** inbox (retry or discard; `sync:manage`).
- **Serial blocks:** each offline device reserves a block of walk-in serials (default 20), which online booking and other devices skip, so numbers never clash.

### 19.2 Clinic server (Laravel + MySQL + Go `clinic-agent` on a clinic PC)

- The owner pairs a clinic PC with a one-time code (_Settings → Clinic servers_). The PC runs the same Laravel app in `APP_ROLE=edge` mode on its own MySQL.
- Staff sign in there with their own passwords and keep doing front desk, patients and prescriptions with no internet.
- `clinic-agent`:
    - runs the app as a background service (Windows service, launchd, systemd);
    - keeps the local outbox flowing to `/sync/commands` and pulls the change feed;
    - forwards the audit log;
    - takes **nightly encrypted backups** (keep 14), offers **one-click restore**, and shows status in a small window.
- Patient codes, serials, prescription numbers, QR codes and ids are identical in both places. Online-only actions (billing, admin) are refused on the clinic server with a clear message.
- **MySQL on clinic PCs:** see the licence question in §26.

### 19.3 Offline desk (browser)

- `/offline-desk` keeps the queue, walk-ins, allergies and **signing prescriptions** working in a browser with no internet.
- Data sits in an **encrypted** IndexedDB copy, unlocked with a PIN, and is wiped on sign-out or after 7 days unsynced.
- Actions queue locally and replay as sync commands, strictly in order.
- Printed copies carry the final prescription number.

### 19.4 Slow networks

Server-rendered sign-in, small fonts (subset Bangla), gzip/brotli on API JSON, lazy-loaded charts, an installable app with an offline page, read requests that time out and retry, and a banner when offline or slow. Targets: login screen visible in under 1.5 s on Slow 4G and under 3 s on 3G.

---

## 20. Web UI, languages and accessibility

- **Inertia + React + TypeScript**, Tailwind with **semantic colour tokens only** (background, foreground, primary, secondary, accent, success, warning, destructive), light and dark themes, shadcn/ui components. DocFlow's brand: deep teal-green primary; typefaces Instrument Sans and Noto Sans Bengali.
- **Languages:**
    - every string goes in `lang/en` and `lang/bn` with the same keys, and a CI check fails if one side is missing;
    - the language switch in the header persists per user;
    - dates and times show in Asia/Dhaka, with Bangla digits in Bangla;
    - a native Bangla speaker must review the copy before launch.
- **Screens:**
    - **public:** home, find doctors, doctor and organization profiles, pricing, features, about, contact, FAQ, privacy, terms, prescription verify;
    - **auth:** login, register, verify, forgot, reset, invitation, MFA;
    - **dashboard:** overview, appointments, front desk, offline desk, patients, prescriptions, templates, pad settings, chambers and schedules, staff, reports, billing, doctor profile, settings, notifications;
    - **patient:** my appointments, my prescriptions, sharing;
    - **admin:** see §18.
- **States:** every list has loading skeletons, an empty state and an error state with retry.
- **Accessibility (WCAG 2.1 AA):**
    - labels on every control, including switches;
    - 44 px touch targets, visible focus, colour contrast;
    - keyboard paths for the medicine search and queue;
    - an axe check in Playwright on every main page;
    - no horizontal overflow at 360 px.
- **Mobile and desktop apps** use the same API. The desktop shell lets the user pick DocFlow online, a clinic server or another address. It allows plain http only on the clinic network and gives web pages no native powers.

---

## 21. Build phases and acceptance criteria

Work phase by phase. At the end of each phase, run all checks and tests, update `docs/STATUS.md` and `docs/CHECKLIST.md`, and commit (no AI attribution).

| Phase                           | Build                                                                                                                                                                      | Done when                                                                                                                                               |
| ------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **0 Setup**                     | Repository, Laravel app, Go module skeletons, MySQL 8.4 and Redis locally, CI running lint, static analysis and tests                                                      | `php artisan test`, `go test ./...` and the Playwright smoke test pass in CI                                                                            |
| **1 Foundation**                | Domain layout, UUID v7, UTC time, tenancy scope and middleware, permissions matrix, error envelope, i18n en/bn, app shell, design tokens                                   | The tenancy exhaustiveness test and permission-matrix test pass; the UI loads in EN and BN                                                              |
| **2 Auth**                      | Register, login, lockout, OTP, sessions, refresh rotation with reuse detection, MFA, password flows, invitations, Sanctum tokens                                           | Feature tests for every flow; a cross-tenant access attempt returns 404                                                                                 |
| **3 Doctors and organizations** | Profiles, verification, chambers, schedules with overlap guard, holidays, leave, organizations, branches, departments, staff, roles                                        | A doctor and an organization can set up fully; the last-owner rule is tested                                                                            |
| **4 Patients and booking**      | Directory, booking engine (all paths, serials, slots, locking, cut-offs), status machine, portal, waiting list, front desk, notifications, reminders, reports              | A concurrency test of 50 parallel bookings gives no duplicate serials; a Playwright flow covers patient books → front desk checks in → doctor completes |
| **5 Prescriptions**             | Builder, medicine lines, templates, allergy warnings, sign-off, immutability (triggers and hooks), amend, void, pads, `pdf-svc`, QR verify, sharing, consent-based history | Tests prove a signed version can't change at the database or app level; the PDF renders in EN and BN; a crashed Chromium recovers                       |
| **6 Medicines**                 | Import scripts and command, normaliser in Go and PHP with shared vectors, `search-svc`, learning usage, drug-info panel by route                                           | Shared vectors pass in both languages; p95 under 30 ms on 80,000 products; a tablet never gets an injection label                                       |
| **7 Billing**                   | Plans, entitlements, lifecycle job, invoices, **manual payments**, admin confirm/reject, (gateways behind flags)                                                           | The end-to-end manual flow test passes; no expiry while a payment waits; duplicate transaction IDs refused                                              |
| **8 Admin**                     | Overview, analytics, management screens, templates, settings, audit viewer, exports, break-glass                                                                           | Admin feature tests; audit log rows can't be changed                                                                                                    |
| **9 Offline**                   | Change feed, sync commands, serial blocks, clinic server mode, `clinic-agent`, offline desk                                                                                | Pair, go offline, sign a prescription, reconnect: identical records in both places                                                                      |
| **10 Production readiness**     | Security review, rate limits, headers and CSP, monitoring, backups and a restore drill, performance budgets, accessibility audit, UAT                                      | All checks green; the restore drill passes; staging is live                                                                                             |

---

## 22. API conventions

- Base path **`/api/v1`**. OpenAPI document generated (e.g. Scribe) at `/api/docs`.
- **Envelope:** success `{ "data": … }`; lists `{ "data": [...], "meta": { "page", "pageSize", "total" } }`; errors `{ "error": { "code": "SLOT_TAKEN", "message": "…", "details": … } }` with the right HTTP status.
- **Stable error codes**, for example: `VALIDATION_FAILED`, `UNAUTHENTICATED`, `FORBIDDEN`, `NOT_FOUND`, `PLAN_LIMIT` (402), `SLOT_TAKEN`, `ALREADY_BOOKED`, `SESSION_FULL`, `BOOKING_CLOSED`, `NOT_EDITABLE`, `INCOMPLETE_PRESCRIPTION`, `DUPLICATE_REFERENCE`, `PAYMENT_AWAITING_REVIEW`, `METHOD_UNAVAILABLE`, `GATEWAY_UNAVAILABLE`, `NOT_PENDING`.
- **Validation** in Form Requests, with messages in the request's language.
- **Tenant** from `X-Tenant` (API), the `df_tenant` cookie (web) or `?tenant=` (PDF links only).
- **Request id** on every request (`X-Request-Id`), in every log line.
- **Pagination:** `page` and `pageSize` (max 100).
- **Rate limits** on auth, OTP, booking, manual payments and public search.

---

## 23. Security checklist

- [ ] OWASP ASVS level 2 walkthrough recorded in `docs/SECURITY-REVIEW.md`.
- [ ] Runtime database user has no DDL rights, and no `UPDATE`/`DELETE` on `audit_logs`; migrations run as a separate owner user.
- [ ] Security headers: HSTS, strict CSP (no third-party origins, `frame-ancestors 'none'`, `object-src 'none'`), `X-Content-Type-Options`, `Referrer-Policy`.
- [ ] Cookies `HttpOnly`, `Secure`, `SameSite=Lax`; CSRF on web forms.
- [ ] Uploads scanned by ClamAV before storage, **failing closed**; size and type limits; private files served through signed, short-lived URLs.
- [ ] Rate limits in Redis; account lockout; OTP attempt limits.
- [ ] Secrets only in environment variables; `.env` never committed; real credentials never printed in logs or chat.
- [ ] Error tracking (Sentry) scrubs names, phones, emails, ids, query strings, cookies and IPs; clinical data never leaves the server.
- [ ] Alert signals logged as JSON: `http.server_error`, `auth.failure`, `security.breakglass`, `security.admin_export`, `security.malware_blocked`, `security.refresh_reuse`.
- [ ] Backups encrypted, with a tested restore and key rotation.
- [ ] Data-subject export and deletion workflow defined with legal counsel (open item).

---

## 24. Testing

| Layer       | Tool                                                              | What                                                                                                                                                      |
| ----------- | ----------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| PHP unit    | Pest                                                              | Permissions matrix, status machine, normaliser vectors, rx line format, money, time zones                                                                 |
| PHP feature | Pest + MySQL test database (migrate once, truncate between tests) | Every endpoint, every permission, cross-tenant attempts per table, booking concurrency, immutability, billing lifecycle, manual payments, sync            |
| Go          | `go test`, benchmarks                                             | Search scoring and vectors, p95 latency on 80,000 rows, PDF crash recovery, clinic-agent backup and restore                                               |
| End to end  | Playwright                                                        | Booking flow, prescription flow (write, sign, share, verify), billing flow, offline desk, admin console, axe accessibility on main pages, 360 px overflow |
| Load        | k6                                                                | Booking burst, search at 50 requests/s per doctor                                                                                                         |

Rules:

- Never run destructive commands on a shared database.
- Tests use their own database.
- Seeds hold demo data only.
- CI must be green before merging.

---

## 25. Deployment and operations

- **DocFlow online:** API and web (Laravel with Octane on FrankenPHP or Swoole), Horizon workers, scheduler, Reverb, `search-svc` and `pdf-svc` as containers in **Singapore, next to the database** (latency from Bangladesh to Singapore is about 50 ms; an API far from its database is slow). Nginx or the platform's load balancer in front. Cloudflare in front of the public site.
- **Database:** MySQL 8.4 (managed) or TiDB Cloud; separate migration and runtime users; automated backups plus a monthly restore drill.
- **Files:** Cloudflare R2. **Queues and cache:** managed Redis.
- **Environments:** local, staging (UAT on real phones and clinic PCs), production. Deploy with zero downtime; run migrations as a separate step.
- **Monitoring:** logs shipped to a log platform with alert rules on the signals in §23; uptime monitors on `/health/live` and `/health/ready` (readiness checks the database, Redis, `search-svc`, `pdf-svc` and ClamAV with 2-second timeouts); Sentry for errors.
- **Releases:** desktop installers and the clinic server per OS from CI (code-signed); Android APK and AAB, iOS through TestFlight. Auto-update for desktop and clinic server.
- **Open-source licences:** list every dependency's licence; ship notices with every app; keep a contact address for source requests.

---

## 26. Decisions still open

The product owner must decide these before or during the build:

1. **MySQL on clinic PCs.** MySQL Community Server is **GPL**. Bundling it inside DocFlow's clinic-server installer means meeting the GPL for what is distributed. Options:
    - have the installer download and install the official MySQL package separately;
    - get a commercial MySQL licence;
    - use **SQLite** for the clinic server only (one file, public domain), with the same Laravel code;
    - keep PostgreSQL on clinic PCs (what the current product does).

    Get legal advice.

2. **MySQL or TiDB Cloud online.** The current product chose TiDB (Singapore). Plain managed MySQL is simpler (triggers work). Decide before Phase 1.
3. **Hosting provider** for Singapore, and whether the web app sits on the same platform.
4. **SMS and email providers**, and the bKash, Nagad and bank details for manual payments.
5. **MedEx text:** keep using it (with credit) or ask MedEx for a licence.
6. **Data retention and deletion** rules per record type.

---

## 27. Glossary

| Term               | Meaning                                                                                     |
| ------------------ | ------------------------------------------------------------------------------------------- |
| Chamber            | A place where a doctor sees patients (private chamber, clinic, hospital, diagnostic centre) |
| Serial             | A patient's queue number in a session                                                       |
| Session            | One schedule on one date                                                                    |
| Workspace / tenant | An organization or a doctor's practice; every record belongs to exactly one                 |
| Care relationship  | A doctor has treated this patient; it allows clinical reads                                 |
| DAR                | DGDA's drug registration number                                                             |
| Generic key        | Normalised active ingredients, e.g. `amlodipine+telmisartan`                                |
| Monograph          | Clinical reference text for a generic (and route)                                           |
| Pad                | A doctor's printed prescription design                                                      |
| Break glass        | Time-limited, audited emergency access by a DocFlow admin                                   |
| Clinic server      | DocFlow running on a clinic PC so the clinic works without internet                         |
| Offline desk       | The browser's own offline mode for front desk and prescribing                               |
| Grace period       | Days after a missed payment when a plan still works                                         |

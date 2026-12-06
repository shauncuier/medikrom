# Capability Map: Medikrom

Status: **approved** by owner 2026-12-07 (order and module split as written). Date: 2026-12-07.
Sources: [`BUILD-SPEC.md`](../../BUILD-SPEC.md), [`ROADMAP.md`](../../ROADMAP.md), [`PROJECT-ANALYSIS.md`](../../PROJECT-ANALYSIS.md).

Each module gets its own spec, named `SPEC-<module-id>.md` in this folder, written in build order. Module ids are stable and never renamed.

| Module id            | Responsibility                                                                                              | Depends on                                            | Status                                   |
| -------------------- | ----------------------------------------------------------------------------------------------------------- | ----------------------------------------------------- | ---------------------------------------- |
| `foundation`         | Tenancy wall, permissions matrix, EN/BN i18n, API error envelope, brand & design system                     | —                                                     | ✅ done (Phase 0–1.5)                    |
| `audit-log`          | Append-only audit of sensitive actions (DB-enforced), replaces the `tenancy.system` log line                | foundation                                            | planned                                  |
| `identity`           | Accounts, phone/email login, SMS OTP, lockout, sessions list, MFA, password flows                           | foundation, notifications                             | planned                                  |
| `notifications`      | SMS (BTRC aggregator), email, in-app inbox; EN/BN templates; queued sends; delivery logs; no clinical text  | foundation                                            | planned                                  |
| `files`              | Private file storage, type/size limits, virus scan (fail closed), short-lived signed URLs                   | foundation, audit-log                                 | planned                                  |
| `workspaces`         | Create practice (and later org), memberships & roles, invitations, onboarding wizard, last-owner rule       | identity                                              | partly done (tables, resolution, picker) |
| `doctor-profile`     | Doctor profile, BMDC number, specialties, signature image, **verification document upload** + review status | workspaces, files                                     | planned                                  |
| `chambers-schedules` | Chambers, fees, weekly schedules, capacity, reserved serials, overlap guard, holidays, leave                | doctor-profile                                        | planned                                  |
| `patients`           | Patient registration & search, patient codes, allergies, vitals, care relationship                          | workspaces, audit-log                                 | planned                                  |
| `front-desk`         | Sessions, serial numbers (never reused), walk-ins, queue status machine, now-serving display, SMS serials   | chambers-schedules, patients, notifications           | planned                                  |
| `medicines`          | DGDA catalogue import, search (Laravel first, Go later), doctor usage learning, custom medicines            | foundation                                            | planned                                  |
| `prescriptions`      | Builder, sign-off checks, immutable versions, amend/void, pads, PDF, QR verify page                         | patients, doctor-profile, medicines, files, audit-log | planned                                  |
| `billing`            | Plans & entitlements, trial, manual bKash/Nagad/bank payments, invoices, lifecycle job                      | workspaces, notifications, audit-log                  | planned                                  |
| `admin-console`      | Super-admin: verification queue, payment confirmation, users, workspaces, audit viewer                      | doctor-profile, billing, audit-log                    | planned                                  |
| `offline-desk`       | PWA shell, local queue, sync commands, reserved offline serial blocks                                       | front-desk                                            | planned                                  |
| `online-booking`     | Patient-facing online serials, guest booking, patient portal, waiting list, shared-history consent          | front-desk, identity, notifications                   | planned                                  |
| `public-directory`   | Public doctor search & profiles (verified only), ranking, SEO EN/BN                                         | doctor-profile, chambers-schedules                    | planned                                  |
| `organizations`      | Clinic/hospital workspaces: branches, departments, multi-doctor desk, org roles, reports                    | workspaces, front-desk, billing                       | planned                                  |
| `clinic-server`      | Go `clinic-agent`, clinic PC mode, backups/restore, mobile & desktop apps                                   | offline-desk, prescriptions                           | later                                    |

Dependencies point one way only; no cycles.

## Build order

```
foundation ✅
 → audit-log, notifications
 → identity → workspaces
 → files → doctor-profile → chambers-schedules
 → patients → front-desk            ← M1 pilot needs everything up to here
 → medicines → prescriptions        ← M1 pilot-ready
 → billing → admin-console → offline-desk   ← M2 paid launch
 → online-booking, public-directory ← M3
 → organizations                    ← M4
 → clinic-server                    ← M5
```

Notes on the order:

- `audit-log` and `notifications` come first because `identity` (OTP by SMS, login audit) and most later modules write to them.
- The PostgreSQL switch (roadmap) happens before `front-desk`, which needs row locks for serial numbers.
- `medicines` has no upstream dependency besides `foundation`, so it can be built in parallel with `patients`/`front-desk` if there is a second builder.

## Interfaces at the boundaries (owned by the provider module's spec)

| Provider → consumers                                            | Contract to define in the provider's spec                                                   |
| --------------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| `notifications` → identity, front-desk, billing, online-booking | `notify(recipient, event, data, channels)`; template keys; SMS length/no-clinical-text rule |
| `audit-log` → everyone                                          | `audit(action, entity, metadata)`; allowed metadata (ids/codes only)                        |
| `files` → doctor-profile, prescriptions                         | upload/store/scan API; signed URL issuing; who may read                                     |
| `workspaces` → everything tenant-scoped                         | membership/role lookup (exists today: `User::workspaces()`, `TenantContext`)                |
| `front-desk` → prescriptions, offline-desk, online-booking      | session/serial/appointment model and status machine                                         |
| `doctor-profile` → prescriptions, directory, admin              | verification status; BMDC number; signature asset                                           |

## Open questions for the owner

1. **Is the build order right?** In particular: `audit-log` + `notifications` before `identity` (my recommendation), and `medicines` before `prescriptions`.
2. **Should `doctor-profile` (with the document upload you asked for first) move earlier**, for example right after `identity`, before `workspaces` is finished?
3. **Combine or split?** `identity` + `workspaces` could be one spec (one phase in the roadmap: Phase 2). I kept them separate because invitations/onboarding can change without touching login.

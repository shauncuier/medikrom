# DocFlow Phase 0 + 1: setup and foundation — design

Date: 2026-12-07
Source of truth for the product: [`docs/BUILD-SPEC.md`](../../BUILD-SPEC.md). This doc covers only Phases 0 and 1 (§21) and records where this repository departs from the spec.

## Intent

DocFlow is a large, multi-tenant clinical product (spec §1). Every later phase (auth, doctors, booking, prescriptions, billing, offline) sits on the same base: workspaces, the tenant scope, the permission matrix, bilingual strings and the app shell. If that base leaks data between workspaces or lets English-only strings in, every later phase inherits the flaw. Phases 0 + 1 build that base first, with tests that prove it.

The owner's first stated wish was a "doc upload flow". In the spec that is doctor verification documents (§11), which lands in Phase 3 and needs auth, workspaces and file storage first. It is **not** in this chunk.

## Goals

- A clean git repository with CI running lint, static analysis and tests.
- The spec's `app/Domain/` module layout in place.
- UUID v7 ids, UTC storage, Asia/Dhaka display helpers, Bangla digit helper.
- Workspaces (organization / practice) and memberships, minimal tables only.
- `TenantContext`, `BelongsToTenant` trait + `TenantScope`, fail-closed behaviour, `Tenancy::system()`.
- Permission matrix in code, `perm:` middleware, matrix unit test.
- API error envelope and stable error codes for `/api/v1`.
- English + Bangla strings with a key-parity test; per-user language switch.
- App shell restyled with DocFlow design tokens and fonts; workspace switcher.

## Non-goals (later phases)

- Phone login, OTP, lockout, Sanctum tokens, refresh rotation, sessions screen, invitations (Phase 2).
- Doctor profiles beyond the minimum id the practice workspace needs, chambers, verification uploads (Phase 3).
- Patients, booking, prescriptions, medicines, billing, admin, offline (Phases 4–9).
- Go services (`search-svc`, `pdf-svc`, `clinic-agent`). Go isn't installed on this machine; skeletons wait until Phase 5/6.
- Redis, Horizon, Reverb. Database queue/cache/session drivers stay for now.

## Anti-goals (failure even if it "works")

- Any tenant model that can be queried without a tenant context and without `Tenancy::system()`.
- Any user-facing string present in one language file only.
- Permissions decided in React instead of on the server.
- Schema that only works on SQLite and would need rewriting for Postgres.
- AI attribution lines in commits (spec rule 13).

## Constraints

- **Repository:** `/Volumes/3s-Soft/Herd/medikrom` (created as `docflow-laravel-php`, renamed 2026-12-09), a fresh Laravel 13 React starter kit (Fortify with 2FA + passkeys, Inertia 3, React 19, Tailwind 4, shadcn/Radix, Pest 5, Larastan, Pint, Boost, Wayfinder). Served by Herd at `medikrom.test`. PHP 8.5 comes from Herd and is not on the shell PATH.
- **Not a git repo yet.** Phase 0 runs `git init`. No remote exists; the existing `.github/workflows/tests.yml` stays and is extended, and runs once a remote is added.
- **Database: SQLite for now, PostgreSQL later** (owner's decisions). This replaces the spec's MySQL/TiDB everywhere (spec §3, §8, §9, §19, §26.1–2). See "Database portability" below.
- Spec §2 rules all apply. Rule 13 overrides any default attribution habit.
- Starter kit uses lowercase page names (`resources/js/pages/dashboard.tsx`); keep its conventions for frontend files.

## Approaches considered

1. **Laravel for Go repo** (`~/Herd/docflow`): one Go app, search/pdf in-process. Rejected by the owner: the spec is written for PHP Laravel and its ecosystem (Fortify, Pest, Eloquent scopes).
2. **Spec layout `docflow/app-laravel/` + `services/`.** Matches §5 exactly but needs a Herd link to a subfolder and a fresh install.
3. **Fresh PHP Laravel starter kit at its own folder root (picked).** The owner created `docflow-laravel-php` and chose it. Laravel sits at the repo root instead of `app-laravel/`. Go services will live in a sibling `services/` folder inside this repo when Phase 5/6 starts.

Database:

- **MySQL 8.4** (the spec's choice; needs generated-column tricks, app-only tenant isolation, GPL issue on clinic PCs), **TiDB Cloud** (no triggers), **PostgreSQL (picked by owner as the target)**: row-level security, partial unique indexes, `EXCLUDE` constraints, sequences, `pg_trgm`, permissive licence for clinic PCs. **SQLite now (picked by owner)** until the switch.

## Decisions (as decided)

| Topic               | Decision                                                       | By                                |
| ------------------- | -------------------------------------------------------------- | --------------------------------- |
| Stack               | PHP Laravel 13 starter kit in `docflow-laravel-php`            | Owner                             |
| Database            | SQLite for now, PostgreSQL as the target (replaces MySQL/TiDB) | Owner                             |
| Scope of this chunk | Phases 0 + 1                                                   | Claude's call, owner can override |

## Design

### Repository and CI (Phase 0)

- `git init`, `.gitignore` already covers `.env`, `vendor`, `node_modules`; add `database/*.sqlite`.
- `docs/STATUS.md` and `docs/CHECKLIST.md` created; updated at the end of each phase.
- CI (`.github/workflows/tests.yml`): Pint, Larastan (**raise to level 8**), Pest, ESLint, `tsc`, i18n parity, Playwright smoke test.
- Playwright installed as a dev dependency with one smoke test: home page loads, login page loads in EN and BN.

### Database portability (SQLite now, PostgreSQL later)

- Migrations use the schema builder. Anything engine-specific (CHECK constraints, triggers, generated columns) goes through one helper, e.g. `App\Support\Database\Schema` with `sqlite` and `pgsql` branches, so the later switch is a config change plus running the Postgres branch.
- Postgres-only extras are added at the switch, not now: row-level security policies as a second wall behind `TenantScope` (spec §8), `EXCLUDE` for the schedule overlap guard (§11), a sequence for `sync_seq` (§19.1), `pg_trgm` if useful. Partial unique indexes replace the spec's generated-column trick on both SQLite and Postgres.
- SQLite supports CHECK, triggers (`RAISE(ABORT, …)`) and stored generated columns at `CREATE TABLE`; use them so guards are real today.
- `foreign_keys` on for SQLite (Laravel default).
- Tests run on an in-memory SQLite database (`phpunit.xml` already points there).
- Known gap recorded in `docs/STATUS.md`: SQLite has no row locks (`lockForUpdate` is a no-op); booking concurrency (Phase 4) must be re-proven on Postgres (`SELECT … FOR UPDATE`).

### Ids, time, money, helpers

- `users` and every new table use UUID v7 primary keys (`HasUuids`; confirm it emits v7 in Laravel 13, else override `newUniqueId()`).
- The starter kit's `users` migration (and passkeys / two-factor / sessions foreign keys) change to UUIDs. The local SQLite file has no real data; recreating it is fine (rule 15 covers shared/real databases only).
- `config/app.php` timezone `UTC`. `App\Support\Time` formats for Asia/Dhaka. `App\Support\BanglaDigits` converts 0–9 ↔ ০–৯.
- Money as integer taka (helper deferred until billing).

### Domain layout

`app/Domain/<Module>/` for the spec's modules, created as each is needed (only `Tenancy`, `Organizations`, `Doctors` (minimal), `Auth` touched now). Existing starter files (`app/Actions/Fortify`, `app/Concerns`) stay where they are.

### Workspaces (minimal tables)

- `user_roles` (user, role: `SUPER_ADMIN | DOCTOR | PATIENT`).
- `organizations` (id, name, type enum §6.2, is_active, timestamps).
- `organization_members` (organization, user, role enum, unique pair).
- `doctor_profiles` — **minimal**: id, user_id (unique), display name. Phase 3 adds the rest.
- `practice_members` (doctor_profile as practice, user, role `PRACTICE_OWNER | RECEPTIONIST`, unique pair).
- Last-owner protection is Phase 3 (needs member management screens); not here.

### Tenancy

- `App\Domain\Tenancy\Workspace` value object: `org:<uuid>` / `practice:<uuid>` parse + format.
- `TenantContext` (scoped singleton): workspace, role, permissions for the current user.
- `ResolveTenant` middleware: reads `X-Tenant` (API), `df_tenant` cookie (web), `?tenant=` only on routes flagged for PDF links. Checks membership; no membership via `X-Tenant` or `?tenant=` → 404 (do not reveal existence). No header/cookie and user has exactly one workspace → use it; several → leave unset and let the UI ask.
- _Claude's call:_ a stale `df_tenant` cookie (user no longer a member) is cleared quietly and the request falls back to the one-workspace / picker rule. Returns nothing about the old workspace, and avoids a removed staff member hitting 404 on every page.
- _Claude's call:_ no bypass for platform roles. `SUPER_ADMIN` gets tenant data only through `Tenancy::system()` (spec §8.2, §18), and the admin console is Phase 8. `ResolveTenant` and `perm:` are membership-only.
- _Claude's call:_ a practice workspace exists for a user only through a `practice_members` row (the practice id is the doctor profile id, spec §6.2). Owning a `doctor_profiles` row alone does not create one; an org-only doctor has no practice. Phase 3 setup creates profile + `PRACTICE_OWNER` row together.

### Users with zero or several workspaces (Claude's call)

- In Phases 0–1, memberships come **only from demo seeders** (`is_demo`): one organization with an owner, admin, receptionist, accountant and doctor; one practice with owner and receptionist; one user in both. Registration creates no workspace; onboarding comes in Phase 2/3.
- **Zero workspaces** (most patients): dashboard shows the shell with an empty state ("You aren't part of a clinic or practice yet"). Tenant-scoped routes redirect to the dashboard (web) or return 404 `NOT_FOUND` (API, no tenant given).
- **Several, none chosen:** a workspace picker page; choosing sets `df_tenant` and returns to the requested page.
- Feature and Playwright tests use the seeded users.
- `BelongsToTenant` trait → `TenantScope` global scope on `organization_id` / `practice_doctor_id`; `creating` hook fills from context and rejects a mismatched tenant; querying with no context throws `MissingTenantContext` unless inside `Tenancy::system(fn () => …)`.
- `Tenancy::system()` writes an audit entry later; in Phase 1 it logs via the logger and is marked TODO for the audit module (Phase 8) in STATUS.
- CHECK `exactly one tenant column set` through the schema helper.
- **Proof:** an exhaustiveness test scans `app/` models for tenant columns and fails if any lacks the trait or an allow-list entry. Since no real tenant tables exist yet, tests use a test-only migration + model (`tests/Fixtures`) to prove scoping on select/update/delete/count/exists and cross-tenant create rejection.
- Raw-SQL ban: a CI grep for `DB::select|DB::statement|DB::raw` outside an allow-listed path.

### Permissions

- `App\Domain\Tenancy\Permission` enum (all of §7), `Role` enums, `Permissions::forRole()` holding the §7 matrix.
- `perm:` middleware alias → 403 `FORBIDDEN` when missing.
- Unit test asserts the full matrix and the "no clinical/prescription for non-doctor org roles" rule.
- Permissions shared to Inertia props so the UI can hide items; the server still decides.

### API conventions

- `routes/api.php` with prefix `/api/v1`, a ping endpoint for tests.
- Exception rendering for `api/*`: `{ "error": { "code", "message", "details" } }` with codes from §22; validation → `VALIDATION_FAILED` 422; auth → `UNAUTHENTICATED` 401; 403/404 likewise.
- `X-Request-Id` middleware (accept or generate), added to log context and response.
- Pagination envelope helper deferred until the first list endpoint.

### Languages

- `lang/en/*.php` and `lang/bn/*.php` (or JSON) with identical keys; strings shared to Inertia; a small `t()` helper in React.
- Every string in the starter kit pages (auth, settings, dashboard, welcome) moves into the language files. Bangla text is a first draft; spec §20 requires a native review before launch (noted in STATUS).
- `users.locale` (`en|bn`, default `en`); header switch persists it; guests use a cookie.
- Pest test: key parity between `en` and `bn`, run in CI.

### App shell and design tokens

- Primary = deep teal-green in `resources/css/app.css` tokens (light + dark); add `success`, `warning` tokens; semantic tokens only.
- Fonts: Instrument Sans + Noto Sans Bengali (self-hosted or via Bunny fonts as the starter does).
- Header: language switch, workspace switcher (lists memberships, sets `df_tenant`).
- No horizontal overflow at 360 px on shell pages.

## Done when (from spec §21)

- `php artisan test`, Pint, Larastan level 8, ESLint, `tsc` and the Playwright smoke test all pass locally (CI ready for when a remote exists).
- Tenancy exhaustiveness test and permission-matrix test pass.
- The UI loads in English and Bangla.
- `docs/STATUS.md` and `docs/CHECKLIST.md` updated; work committed without AI attribution.

## Left to the builder

- Exact file names inside `app/Domain/Tenancy`.
- Whether lang files are PHP arrays or JSON.
- Self-hosting vs CDN for fonts.
- Order of tasks within the phase.

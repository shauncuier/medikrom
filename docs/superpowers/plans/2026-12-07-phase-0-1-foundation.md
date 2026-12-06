# DocFlow Phase 0 + 1 Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Turn the fresh Laravel 13 React starter kit into DocFlow's base: git + CI, UUID v7 ids, workspaces, a fail-closed tenant scope, the permission matrix, the API error envelope, English + Bangla, and the themed app shell.

**Architecture:** Laravel at the repo root. Business code lives in `app/Domain/<Module>/`. Tenancy is one enforcement point (`TenantContext` + `BelongsToTenant` global scope) set by `ResolveTenant` middleware. Engine-specific guards go through `App\Support\Database\Guards` with `sqlite` and `pgsql` branches. Inertia shares workspace, permissions, locale and translations to React.

**Tech Stack:** PHP 8.5 (Herd), Laravel 13, Fortify, Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/Radix, Pest 5, Larastan, Pint, Vite Plus (`vp`), Playwright. SQLite now; PostgreSQL is the target.

**Spec:** `docs/superpowers/specs/2026-12-07-phase-0-1-foundation-design.md` (design, wins for this phase) and `docs/BUILD-SPEC.md` (product spec, §2, §6, §7, §8, §9.1, §20, §21, §22).

## Global Constraints

- PHP, composer and artisan come from Herd: run `export PATH="$HOME/Library/Application Support/Herd/bin:$PATH"` in every shell first.
- **No AI attribution in git** (spec rule 13): no `Co-Authored-By`, no "Generated with" lines in any commit. This overrides any default habit.
- Ids: UUID v7 via `HasUuids` (Laravel 13 `newUniqueId()` already returns `Str::uuid7()`).
- Timestamps stored in UTC; `config('app.timezone')` stays `UTC`. Display zone `Asia/Dhaka`.
- Every user-facing string exists in `lang/en` and `lang/bn` with identical keys (spec rule 9).
- The server decides every permission; React only hides (spec rule 1).
- Demo data only in seeders, flagged `is_demo = true` (spec rule 8). Seed phones/emails use `example.com` / `+88017000000xx`.
- No `migrate:fresh` on any shared or real database (rule 15). Tests use in-memory SQLite (`phpunit.xml`); Playwright uses its own `database/e2e.sqlite`.
- Migrations must run on SQLite and PostgreSQL. Engine-specific SQL only inside `App\Support\Database\Guards`.
- Latest stable packages only (rule 12).
- Frontend file naming follows the starter kit: lowercase kebab-case pages and components.
- Tenant routes return **404** (never 403) when the workspace isn't the user's, so existence isn't revealed.

## Review Focus

1. **Malformed tenant input** (`X-Tenant: org:not-a-uuid`, `practice:`, `foo`, empty cookie) must give 404 `NOT_FOUND`, never a 500. → Task 7 test `malformed tenant header returns 404`.
2. **Exception inside `Tenancy::system()`** must restore the previous context; a leaked system flag would unscope every later query in a queue worker. → Task 6 test `system mode is restored after an exception`.
3. **Zero-workspace user opening a tenant route** (most patients) must land on the dashboard empty state, not an error page or redirect loop. → Task 7 test `user without workspaces is redirected to dashboard`.
4. **Unsupported locale** in cookie or request (`fr`, `bn-BD`, garbage) must fall back to English, not throw or render missing keys. → Task 9 test `unsupported locale falls back to english`.
5. **Updating a tenant row's tenant columns** (moving a row to another workspace) must be refused, not just creating one. → Task 6 test `changing tenant columns on update is rejected`.

---

## File map

| Path                                                                                                     | Responsibility                                                                                                                                                                           |
| -------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `docs/STATUS.md`, `docs/CHECKLIST.md`                                                                    | Phase status, known gaps, checklist (spec §21)                                                                                                                                           |
| `app/Support/Time.php`                                                                                   | UTC ↔ Asia/Dhaka display helpers                                                                                                                                                         |
| `app/Support/BanglaDigits.php`                                                                           | ০–৯ ↔ 0–9                                                                                                                                                                                |
| `app/Support/Database/Guards.php`                                                                        | Engine-specific guards (exactly-one-tenant, partial unique)                                                                                                                              |
| `app/Support/Http/ErrorCode.php`, `ApiException.php`                                                     | Stable API error codes                                                                                                                                                                   |
| `app/Http/Middleware/AssignRequestId.php`                                                                | `X-Request-Id`                                                                                                                                                                           |
| `app/Http/Middleware/SetLocale.php`                                                                      | Locale from user / cookie                                                                                                                                                                |
| `app/Http/Middleware/ResolveTenant.php`                                                                  | Sets `TenantContext` from header/cookie/query                                                                                                                                            |
| `app/Http/Middleware/RequirePermission.php`                                                              | `perm:` alias                                                                                                                                                                            |
| `app/Domain/Tenancy/*`                                                                                   | `Workspace`, `WorkspaceType`, `TenantContext`, `Tenancy`, `BelongsToTenant`, `TenantScope`, `MissingTenantContext`, `TenantMismatch`, `Permission`, `Permissions`, `WorkspaceMembership` |
| `app/Domain/Auth/PlatformRole.php`, `app/Domain/Auth/Models/UserRole.php`                                | Platform roles                                                                                                                                                                           |
| `app/Domain/Organizations/*`                                                                             | `Organization`, `OrganizationMember`, `OrganizationType`, `OrganizationRole`                                                                                                             |
| `app/Domain/Doctors/*`                                                                                   | `DoctorProfile` (minimal), `PracticeMember`, `PracticeRole`                                                                                                                              |
| `app/Http/Controllers/WorkspaceController.php`, `CurrentWorkspaceController.php`, `LocaleController.php` | Picker, switch, language                                                                                                                                                                 |
| `routes/api.php`                                                                                         | `/api/v1`                                                                                                                                                                                |
| `lang/en/*`, `lang/bn/*`                                                                                 | Strings                                                                                                                                                                                  |
| `resources/js/lib/i18n.ts`                                                                               | `t()`                                                                                                                                                                                    |
| `resources/js/components/workspace-switcher.tsx`, `language-switcher.tsx`                                | Header controls                                                                                                                                                                          |
| `resources/js/pages/workspaces/index.tsx`                                                                | Picker                                                                                                                                                                                   |
| `database/seeders/DemoWorkspaceSeeder.php`                                                               | Demo users and workspaces                                                                                                                                                                |
| `tests/Fixtures/*`                                                                                       | Test-only tenant table + model                                                                                                                                                           |
| `scripts/check-raw-sql.sh`                                                                               | Raw-SQL ban                                                                                                                                                                              |
| `e2e/smoke.spec.ts`, `playwright.config.ts`                                                              | Smoke test                                                                                                                                                                               |

---

### Task 0: Toolchain, git and baseline

**Files:**

- Modify: `.gitignore`
- Create: `docs/STATUS.md`, `docs/CHECKLIST.md`

**Interfaces:**

- Produces: a git repo with a green baseline every later task commits onto.

- [ ] **Step 1:** `export PATH="$HOME/Library/Application Support/Herd/bin:$PATH" && php -v && composer -V` — expect PHP 8.5.x.
- [ ] **Step 2:** Add `/database/*.sqlite` and `/test-results/`, `/playwright-report/` to `.gitignore`.
- [ ] **Step 3:** Create `docs/STATUS.md` with sections _Phase 0+1: in progress_, _Known gaps_ (first entry: "SQLite has no row locks; booking concurrency must be re-proven on PostgreSQL in Phase 4"; second: "Bangla copy is a first draft; native review needed before launch"), and `docs/CHECKLIST.md` listing the §21 Phase 0 and Phase 1 "done when" items as unchecked boxes.
- [ ] **Step 4:** Run `composer test` (Pint test, Larastan, Pest). Expected: all pass on the untouched starter.
- [ ] **Step 5:** `git init -b main && git add -A && git commit -m "chore: start DocFlow from Laravel React starter kit"` — no attribution lines.

---

### Task 1: UUID v7 users and locale column

**Files:**

- Modify: `database/migrations/0001_01_01_000000_create_users_table.php`, `database/migrations/2024_01_01_000000_create_passkeys_table.php`, `app/Models/User.php`, `resources/js/types/auth.ts`
- Test: `tests/Feature/UserIdsTest.php`

**Interfaces:**

- Produces: `users.id` is a UUID v7 string; `users.locale` (`string(2)`, default `'en'`); `App\Models\User` uses `HasUuids`; TS `User.id: string`, `User.locale: 'en' | 'bn'`.

- [ ] **Step 1: Write the failing test**

```php
it('gives users a uuid v7 id', function () {
    $user = User::factory()->create();
    expect($user->id)->toBeString()
        ->and(Str::isUuid($user->id, 7))->toBeTrue()
        ->and($user->fresh()->locale)->toBe('en');
});
```

- [ ] **Step 2:** `php artisan test --filter=UserIdsTest` → FAIL (id is int).
- [ ] **Step 3:** In the users migration: `$table->uuid('id')->primary()`, add `$table->string('locale', 2)->default('en')`; `sessions.user_id` → `foreignUuid('user_id')->nullable()->index()`. In passkeys: `foreignUuid('user_id')->constrained()->cascadeOnDelete()`. Add `HasUuids` to `User`, `@property string $id`, `@property string $locale`. Update TS type.
- [ ] **Step 4:** `rm -f database/database.sqlite && touch database/database.sqlite && php artisan migrate` (local file only, no real data) then `php artisan test`. Expected: all pass, including starter auth tests.
- [ ] **Step 5:** `npm run types:check` → pass. Commit `feat: uuid v7 user ids and locale column`.

---

### Task 2: Time and Bangla digit helpers

**Files:**

- Create: `app/Support/Time.php`, `app/Support/BanglaDigits.php`
- Test: `tests/Unit/TimeTest.php`, `tests/Unit/BanglaDigitsTest.php`

**Interfaces:**

- Produces: `Time::ZONE = 'Asia/Dhaka'`; `Time::local(CarbonInterface $utc): CarbonImmutable`; `Time::format(CarbonInterface $utc, string $format, string $locale = 'en'): string` (Bangla digits when `$locale === 'bn'`); `BanglaDigits::toBangla(string): string`, `BanglaDigits::toLatin(string): string`.

- [ ] **Step 1: Write failing tests**

```php
it('shows utc in dhaka time', function () {
    $utc = CarbonImmutable::parse('2026-12-07 18:30:00', 'UTC');
    expect(Time::local($utc)->format('Y-m-d H:i'))->toBe('2026-12-08 00:30')
        ->and(Time::format($utc, 'H:i', 'bn'))->toBe('০০:৩০');
});
it('converts digits both ways', function () {
    expect(BanglaDigits::toBangla('RX-2026 09'))->toBe('RX-২০২৬ ০৯')
        ->and(BanglaDigits::toLatin('০১৭১২৩৪৫৬৭৮'))->toBe('01712345678');
});
it('keeps the app timezone utc', fn () => expect(config('app.timezone'))->toBe('UTC'));
```

- [ ] **Step 2:** Run → FAIL (classes missing).
- [ ] **Step 3:** Implement with `strtr` maps.
- [ ] **Step 4:** Run → PASS. Commit `feat: dhaka time and bangla digit helpers`.

---

### Task 3: Database guards helper

**Files:**

- Create: `app/Support/Database/Guards.php`
- Test: `tests/Feature/Database/GuardsTest.php`

**Interfaces:**

- Produces:
    - `Guards::exactlyOneTenant(string $table): void` — pgsql: `ALTER TABLE … ADD CONSTRAINT {table}_one_tenant CHECK ((organization_id IS NULL) <> (practice_doctor_id IS NULL))`; sqlite: `BEFORE INSERT` and `BEFORE UPDATE` triggers named `{table}_one_tenant_ins` / `_upd` doing `SELECT RAISE(ABORT, 'exactly one tenant') WHERE (NEW.organization_id IS NULL) = (NEW.practice_doctor_id IS NULL)`. Any other driver throws `RuntimeException`.
    - `Guards::partialUnique(string $table, string $name, array $columns, string $where): void` — `CREATE UNIQUE INDEX {name} ON {table} (cols) WHERE {where}` (same SQL on both).
    - `Guards::dropExactlyOneTenant(string $table): void` for `down()`.

- [ ] **Step 1: Write failing tests** using a temp table created in the test (`organization_id`, `practice_doctor_id`, `status`, `slot` columns):

```php
it('rejects rows with zero or two tenants', function () {
    Guards::exactlyOneTenant('guard_probe');
    expect(fn () => DB::table('guard_probe')->insert(['organization_id' => null, 'practice_doctor_id' => null]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('guard_probe')->insert(['organization_id' => 'a', 'practice_doctor_id' => 'b']))
        ->toThrow(QueryException::class);
    DB::table('guard_probe')->insert(['organization_id' => 'a', 'practice_doctor_id' => null]);
    expect(DB::table('guard_probe')->count())->toBe(1);
});
it('enforces uniqueness only where the condition holds', function () {
    Guards::partialUnique('guard_probe', 'guard_probe_active_slot', ['slot'], "status = 'ACTIVE'");
    // two CANCELLED rows with same slot allowed; second ACTIVE with same slot throws
});
```

- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement, branching on `DB::connection()->getDriverName()`.
- [ ] **Step 4:** Run → PASS. Commit `feat: engine-aware database guards`.

---

### Task 4: Workspace tables, enums, models and factories

**Files:**

- Create migrations (one file, `database/migrations/2026_12_07_000001_create_workspace_tables.php`): `user_roles`, `organizations`, `organization_members`, `doctor_profiles`, `practice_members`
- Create: `app/Domain/Auth/PlatformRole.php`, `app/Domain/Auth/Models/UserRole.php`, `app/Domain/Organizations/{OrganizationType,OrganizationRole}.php`, `app/Domain/Organizations/Models/{Organization,OrganizationMember}.php`, `app/Domain/Doctors/PracticeRole.php`, `app/Domain/Doctors/Models/{DoctorProfile,PracticeMember}.php`, factories for each model under `database/factories/`
- Modify: `app/Models/User.php` (relations)
- Test: `tests/Feature/Workspaces/WorkspaceModelsTest.php`

**Interfaces:**

- Produces:
    - Enums (string-backed, values exactly as spec §6): `PlatformRole::{SuperAdmin='SUPER_ADMIN', Doctor='DOCTOR', Patient='PATIENT'}`; `OrganizationType::{Clinic='CLINIC', Hospital='HOSPITAL', DiagnosticCenter='DIAGNOSTIC_CENTER', MedicalCenter='MEDICAL_CENTER'}`; `OrganizationRole::{Owner='ORG_OWNER', Admin='ORG_ADMIN', Doctor='DOCTOR', Receptionist='RECEPTIONIST', Accountant='ACCOUNTANT'}`; `PracticeRole::{Owner='PRACTICE_OWNER', Receptionist='RECEPTIONIST'}`.
    - Tables (UUID pks, timestamps, all FKs `foreignUuid`): `user_roles(user_id, role)` unique pair; `organizations(name, type, is_active bool default true, is_demo bool default false)`; `organization_members(organization_id, user_id, role)` unique `(organization_id,user_id)`; `doctor_profiles(user_id unique, display_name, is_demo)`; `practice_members(practice_doctor_id → doctor_profiles.id, user_id, role)` unique pair.
    - `User::platformRoles(): HasMany<UserRole>`, `User::organizationMemberships(): HasMany<OrganizationMember>`, `User::practiceMemberships(): HasMany<PracticeMember>`, `User::doctorProfile(): HasOne<DoctorProfile>`, `User::hasPlatformRole(PlatformRole): bool`.
    - Model casts map `role`/`type` columns to the enums.
    - Factories: `OrganizationFactory`, `OrganizationMemberFactory` (state `role(OrganizationRole)`), `DoctorProfileFactory`, `PracticeMemberFactory` (state `role(PracticeRole)`).

- [ ] **Step 1: Write failing tests:** a user with an `ORG_OWNER` membership and a `PRACTICE_OWNER` membership loads both through the relations with enum-cast roles; a duplicate `(organization_id,user_id)` throws `UniqueConstraintViolationException`; `hasPlatformRole(PlatformRole::Doctor)` true after inserting the role.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement migration, enums, models, factories, relations.
- [ ] **Step 4:** Run full suite → PASS. Commit `feat: workspace tables and models`.

---

### Task 5: Permission matrix

**Files:**

- Create: `app/Domain/Tenancy/Permission.php`, `app/Domain/Tenancy/Permissions.php`
- Test: `tests/Unit/PermissionMatrixTest.php`

**Interfaces:**

- Produces: `enum Permission: string` with every §7 permission (`TenantRead='tenant:read'` … `SyncManage='sync:manage'`; 26 cases). `Permissions::for(OrganizationRole|PracticeRole $role): list<Permission>` (sorted by value); `Permissions::FRONT_DESK` constant list.

- [ ] **Step 1: Write the failing test** — one dataset row per role with the **exact** permission list copied from spec §7 (`ORG_OWNER` = `ORG_ADMIN` set + `billing:manage invoice:read`; org `DOCTOR` list; `PRACTICE_OWNER` list; etc.), asserting `toEqualCanonicalizing`. Plus:

```php
it('gives clinical and prescription rights to no org role except doctor', function () {
    foreach (OrganizationRole::cases() as $role) {
        $clinical = collect(Permissions::for($role))
            ->filter(fn ($p) => str_starts_with($p->value, 'clinical:') || str_starts_with($p->value, 'prescription:'));
        expect($clinical->isNotEmpty())->toBe($role === OrganizationRole::Doctor);
    }
});
```

- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement as a `match` over roles composing `FRONT_DESK`.
- [ ] **Step 4:** Run → PASS. Commit `feat: permission matrix`.

---

### Task 6: Tenant context, scope and fail-closed behaviour

**Files:**

- Create: `app/Domain/Tenancy/{WorkspaceType,Workspace,TenantContext,Tenancy,BelongsToTenant,TenantScope,MissingTenantContext,TenantMismatch}.php`
- Modify: `app/Providers/AppServiceProvider.php` (register `TenantContext` with `$this->app->scoped(...)`)
- Create: `tests/Fixtures/TenantProbe.php` (model using `BelongsToTenant`), `tests/Fixtures/migrations/create_tenant_probes_table.php` (loaded in tests via `$this->loadMigrationsFrom` in a Pest `beforeEach`)
- Test: `tests/Feature/Tenancy/TenantScopeTest.php`, `tests/Unit/WorkspaceTest.php`, `tests/Feature/Tenancy/TenancyExhaustivenessTest.php`
- Create: `scripts/check-raw-sql.sh`

**Interfaces:**

- Produces:
    - `enum WorkspaceType: string { Organization='org'; Practice='practice'; }` with `column(): string` → `organization_id` / `practice_doctor_id`.
    - `final readonly class Workspace(WorkspaceType $type, string $id)`; `Workspace::parse(?string): ?Workspace` (null unless `org|practice` + `:` + valid UUID); `__toString()` → `org:<uuid>`.
    - `TenantContext`: `set(Workspace, OrganizationRole|PracticeRole): void`, `clear(): void`, `workspace(): ?Workspace`, `requireWorkspace(): Workspace` (throws `MissingTenantContext`), `role(): OrganizationRole|PracticeRole|null`, `permissions(): list<Permission>`, `can(Permission): bool`, `inSystemMode(): bool`.
    - `Tenancy::system(callable $callback): mixed` — sets system mode, runs, restores the previous mode in `finally`, logs `tenancy.system` with the caller class at info level (audit table comes in Phase 8; note in STATUS).
    - `BelongsToTenant` trait: adds `TenantScope`; `creating` fills the empty tenant column from context, throws `TenantMismatch` if a set column differs from context; `updating` throws `TenantMismatch` if `organization_id` or `practice_doctor_id` is dirty. In system mode, creating requires the tenant column already set.
    - `TenantScope::apply`: system mode → no filter; else `where(column, workspace id)` using the context workspace; no context → throw `MissingTenantContext`.
    - Allow-list constant `TenancyExhaustivenessTest::NOT_TENANT_SCOPED` for models that carry tenant columns but aren't tenant-owned (`OrganizationMember`, `PracticeMember`, `Organization`, `DoctorProfile`), each with a one-line reason.

- [ ] **Step 1: Write failing tests** in `TenantScopeTest` (two workspaces A and B, probes seeded via `Tenancy::system`):
    - `it only reads rows of the current workspace` (select, `count()`, `exists()`, `sum()`)
    - `it cannot update or delete another workspace's rows` (query-builder `update`/`delete` affect 0 rows of B)
    - `it fills the tenant column on create`
    - `it rejects creating a row for another workspace` → `TenantMismatch`
    - `changing tenant columns on update is rejected` → `TenantMismatch` _(Review Focus 5)_
    - `it throws without a tenant context` → `MissingTenantContext`
    - `system mode is restored after an exception` _(Review Focus 2)_:

```php
expect(fn () => Tenancy::system(fn () => throw new RuntimeException('boom')))->toThrow(RuntimeException::class);
expect(app(TenantContext::class)->inSystemMode())->toBeFalse();
expect(fn () => TenantProbe::count())->toThrow(MissingTenantContext::class);
```

`WorkspaceTest`: parse/format round-trip; `parse('org:not-a-uuid')`, `parse('practice:')`, `parse('foo')`, `parse(null)` all null.
`TenancyExhaustivenessTest`: scan `app/` for classes extending `Model`; for each whose table has `organization_id`, `practice_doctor_id` or `patient_id` (via `Schema::getColumnListing`), assert it uses `BelongsToTenant` or is in the allow-list. Also assert the fixture `TenantProbe` passes the same check.

- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement. `scripts/check-raw-sql.sh`: `grep -rnE 'DB::(select|statement|raw|unprepared)|->(selectRaw|whereRaw|orderByRaw)\(' app/ | grep -v '^app/Support/Database/'` exits 1 on any match.
- [ ] **Step 4:** Run tests → PASS; `bash scripts/check-raw-sql.sh` → exit 0. Commit `feat: fail-closed tenant scope`.

---

### Task 7: Workspace resolution, permission middleware, picker

**Files:**

- Create: `app/Domain/Tenancy/WorkspaceMembership.php`, `app/Http/Middleware/ResolveTenant.php`, `app/Http/Middleware/RequirePermission.php`, `app/Http/Controllers/WorkspaceController.php` (`index`), `app/Http/Controllers/CurrentWorkspaceController.php` (`store`)
- Modify: `bootstrap/app.php` (aliases `tenant`, `perm`; exclude nothing new from cookie encryption), `routes/web.php`, `app/Models/User.php`, `app/Http/Middleware/HandleInertiaRequests.php`
- Test: `tests/Feature/Tenancy/ResolveTenantTest.php`, `tests/Feature/Tenancy/RequirePermissionTest.php`, `tests/Feature/Tenancy/WorkspacePickerTest.php`

**Interfaces:**

- Consumes: Task 4 relations, Task 5 `Permissions::for`, Task 6 `Workspace`, `TenantContext`.
- Produces:
    - `final readonly class WorkspaceMembership(Workspace $workspace, string $name, OrganizationRole|PracticeRole $role)`; `toArray()` → `{id: 'org:…', type, name, role}`.
    - `User::workspaces(): Collection<int, WorkspaceMembership>` — org memberships where organization `is_active`, plus practice memberships (name = doctor profile `display_name`). Ordered by name.
    - Middleware `tenant` (strict) and `tenant:optional`. Source order: `X-Tenant` header, then `?tenant=` **only** if the route has `->defaults('tenant_query', true)`, then cookie `df_tenant`. Rules:
        - header/query given but parse fails or not a member → API: `ApiException(ErrorCode::NotFound, 404)` (Task 8 renders it; until then `abort(404)`); web: `abort(404)`.
        - cookie stale or malformed → `Cookie::queue(Cookie::forget('df_tenant'))`, treat as absent.
        - absent: exactly one membership → use it; zero → strict web redirects `route('dashboard')`, strict API 404; several → strict web `redirect()->guest(route('workspaces.index'))`, strict API 404. `tenant:optional` never redirects or aborts on absence.
    - Middleware `perm:<permission>[,<permission>]` → all required; missing → 403 (`FORBIDDEN` on API). Must run after `tenant`.
    - Routes (in the `auth`+`verified` group, which also gets `tenant:optional`): `GET /workspaces` → `workspaces.index` (Inertia page `workspaces/index`, prop `workspaces`); `POST /workspaces/current` → `workspaces.current.store`, body `workspace` (string), validates membership (422 on bad value), queues cookie `df_tenant` (1 year, httpOnly, SameSite=Lax), `redirect()->intended(route('dashboard'))`.
    - Shared Inertia props (closures): `workspace` (current `WorkspaceMembership::toArray()` or null), `workspaces` (list), `permissions` (list of strings).

- [ ] **Step 1: Write failing tests.** Register throwaway routes in the test file's `beforeEach` (`Route::middleware(['web','auth','tenant','perm:patient:read'])->get('/_probe', …)` and an API twin under `/api/_probe` with `auth` + `tenant`). Tests:
    - `it uses the only workspace when none is chosen`
    - `user without workspaces is redirected to dashboard` _(Review Focus 3)_ — and the dashboard then returns 200 (no loop)
    - `it sends users with several workspaces to the picker`
    - `malformed tenant header returns 404` _(Review Focus 1)_ — dataset `['org:not-a-uuid', 'practice:', 'foo', '']`
    - `a workspace the user is not in returns 404 via header`
    - `a stale cookie is cleared and falls back` (removed member with cookie → response forgets `df_tenant`, then picker or single rule applies)
    - `query tenant is ignored on routes without the flag`
    - `a super admin without membership gets 404` (no platform-role bypass, design doc)
    - `perm middleware gives 403 to a receptionist on prescription:write` and `200 to a practice owner`
    - Picker: `index lists only the user's workspaces`; `store sets the cookie for a member workspace`; `store rejects a workspace the user is not in` (422).
    - Inertia: dashboard props include `workspace`, `workspaces`, `permissions`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement; the picker page can be a minimal list now (styled in Task 11).
- [ ] **Step 4:** Run full suite → PASS. Commit `feat: workspace resolution and permission middleware`.

---

### Task 8: API v1, error envelope, request id

**Files:**

- Create: `routes/api.php`, `app/Support/Http/ErrorCode.php`, `app/Support/Http/ApiException.php`, `app/Http/Middleware/AssignRequestId.php`
- Modify: `bootstrap/app.php` (`api:` routing with prefix `api/v1`; prepend `AssignRequestId` globally; render rules in `withExceptions`), `app/Http/Middleware/ResolveTenant.php` (throw `ApiException` for API 404s)
- Test: `tests/Feature/Api/ErrorEnvelopeTest.php`, `tests/Feature/Api/RequestIdTest.php`

**Interfaces:**

- Produces:
    - `enum ErrorCode: string` with every code listed in spec §22 plus `ServerError='SERVER_ERROR'`.
    - `ApiException(ErrorCode $code, int $status, ?string $message = null, array $details = [])`.
    - `GET /api/v1/ping` → `{"data":{"pong":true}}`.
    - For `api/*`: `ValidationException` → 422 `{error:{code:'VALIDATION_FAILED', message, details:{field:[...]}}}`; `AuthenticationException` → 401 `UNAUTHENTICATED`; `AuthorizationException` / 403 → `FORBIDDEN`; `ModelNotFoundException` / 404 → `NOT_FOUND`; `ApiException` → its code/status; other `Throwable` → 500 `SERVER_ERROR` with a generic message (no exception text when `app.debug` is false).
    - `AssignRequestId`: keeps an incoming `X-Request-Id` matching `/^[A-Za-z0-9-]{8,64}$/`, else generates `Str::uuid7()`; `Log::withContext(['request_id' => …])`; sets the response header.

- [ ] **Step 1: Write failing tests:** ping shape; one test per mapping above (use throwaway routes that throw each exception); `details` is absent/empty object when none; request id echoed when valid, replaced when `"bad id!"`, present on web responses too.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run full suite → PASS. Commit `feat: api v1 error envelope and request ids`.

---

### Task 9: Locale backend, Bangla files, parity test

**Files:**

- Create: `lang/en/{app,auth,passwords,pagination,validation}.php`, `lang/bn/` same files (run `php artisan lang:publish` for the framework files, then add `bn` translations), `app/Http/Middleware/SetLocale.php`, `app/Http/Controllers/LocaleController.php` (`update`)
- Modify: `bootstrap/app.php` (append `SetLocale` to `web` before `HandleInertiaRequests`; also on `api` reading `Accept-Language`), `app/Http/Middleware/HandleInertiaRequests.php`, `routes/web.php`
- Test: `tests/Feature/LocaleTest.php`, `tests/Unit/TranslationParityTest.php`

**Interfaces:**

- Produces:
    - Supported locales constant `SetLocale::SUPPORTED = ['en', 'bn']`. Resolution: authenticated `user->locale` → cookie `df_locale` → `en`. API: `Accept-Language` primary tag if supported, else `en`.
    - `PUT /locale` → `locale.update`, body `locale` in `en|bn` (422 otherwise); saves `users.locale` when signed in, always queues cookie `df_locale` (1 year); `back()`.
    - Shared props: `locale` (`'en'|'bn'`), `translations` = `trans('app')` array for the current locale (nested).
    - `lang/*/app.php` key groups: `nav`, `auth`, `settings`, `dashboard`, `workspaces`, `common`, `errors`. (Strings themselves are added in Task 10.)

- [ ] **Step 1: Write failing tests:**
    - Parity: for every PHP file in `lang/en`, `lang/bn` has the same file and the same flattened dot-keys (and vice versa); also every `:placeholder` in an `en` string appears in the `bn` string.
    - `unsupported locale falls back to english` _(Review Focus 4)_ — dataset cookie values `['fr', 'bn-BD', '<script>']` → `app()->getLocale() === 'en'` and page renders 200.
    - `signed-in users keep their chosen language`; `guests keep it in a cookie`; `validation messages come back in bangla` (POST invalid data with locale `bn` → message equals `trans('validation.required', [...], 'bn')`); API `Accept-Language: bn` gives Bangla `VALIDATION_FAILED` message.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement middleware, controller, framework `bn` files (first-draft Bangla).
- [ ] **Step 4:** Run → PASS. Commit `feat: english and bangla locale support`.

---

### Task 10: Translate the existing UI

**Files:**

- Create: `resources/js/lib/i18n.ts`
- Modify: `resources/js/types/*` (shared props types), every page in `resources/js/pages/{auth,settings}/*`, `dashboard.tsx`, `welcome.tsx`, components with visible text (`app-sidebar.tsx`, `nav-user.tsx`, `user-menu-content.tsx`, `delete-user.tsx`, `manage-*.tsx`, `two-factor-*.tsx`, `passkey-*.tsx`, `appearance-tabs.tsx`, `breadcrumbs` titles), `lang/en/app.php`, `lang/bn/app.php`
- Test: `tests/Feature/TranslatedPagesTest.php`; `npm run types:check`

**Interfaces:**

- Consumes: Task 9 shared props `locale`, `translations`.
- Produces: `useT(): (key: string, replace?: Record<string, string | number>) => string` in `resources/js/lib/i18n.ts` — dot lookup in `translations`, `:name` replacement, returns the key itself when missing (so a gap is visible, never a crash); `useLocale(): 'en' | 'bn'`. Digits in `bn` rendered through a `toBanglaDigits` twin of Task 2.

- [ ] **Step 1: Write failing feature test:** for routes `/login`, `/register`, `/forgot-password`, `/dashboard` (signed in), `/settings/profile`: with locale `bn`, the Inertia `translations` prop is the `bn` array and `translations.auth.login.title` (etc.) differs from the `en` value. Add a check that no `.tsx` file under `resources/js/pages` or `resources/js/components` (excluding `components/ui`) contains a JSX text node of 2+ letters outside `t(...)` — implement as `scripts/check-hardcoded-strings.sh` using a grep for `>[A-Za-z][A-Za-z ,.'!?]{1,}<` and fail on matches.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Move every visible string into `lang/en/app.php` + `lang/bn/app.php` and replace with `t('…')`. Page `<Head title>` too.
- [ ] **Step 4:** `php artisan test`, `bash scripts/check-hardcoded-strings.sh`, `npm run types:check`, `npm run check` → all pass. Commit `feat: translate starter UI into english and bangla`.

---

### Task 11: Theme, fonts, header switchers, picker and empty state, demo seed

**Files:**

- Modify: `resources/css/app.css`, `resources/views/app.blade.php` (fonts), `resources/js/components/app-sidebar-header.tsx` (or the header the layout uses), `resources/js/pages/dashboard.tsx`, `resources/js/pages/workspaces/index.tsx`, `database/seeders/DatabaseSeeder.php`
- Create: `resources/js/components/workspace-switcher.tsx`, `resources/js/components/language-switcher.tsx`, `database/seeders/DemoWorkspaceSeeder.php`
- Test: `tests/Feature/DemoSeederTest.php`, `tests/Feature/DashboardTest.php` (extend)

**Interfaces:**

- Consumes: shared props `workspace`, `workspaces`, `permissions`, `locale`; routes `workspaces.current.store`, `locale.update` (via Wayfinder).
- Produces:
    - Tokens in `:root` and `.dark`: `--primary` deep teal-green (light `oklch(0.45 0.09 180)`, dark `oklch(0.72 0.11 180)`, adjust for ≥4.5:1 contrast with `--primary-foreground`); new `--success`, `--success-foreground`, `--warning`, `--warning-foreground` mapped in `@theme` as `--color-success*`, `--color-warning*`.
    - `--font-sans`: `'Instrument Sans', 'Noto Sans Bengali', ui-sans-serif, …`; Noto Sans Bengali loaded alongside Instrument Sans.
    - `WorkspaceSwitcher` (Radix dropdown; hidden when `workspaces.length === 0`; current name + role label; choosing posts `workspace`). `LanguageSwitcher` (EN / বাংলা toggle, posts `locale`). Both labelled for screen readers, 44 px targets.
    - Dashboard: when `workspaces.length === 0`, empty state with `t('dashboard.noWorkspace.title')` / `.body`.
    - `DemoWorkspaceSeeder`: password `password` for all; users `owner@example.com` (ORG_OWNER of "Demo Clinic", type CLINIC), `admin@example.com` (ORG_ADMIN), `reception@example.com` (RECEPTIONIST in clinic **and** practice → two workspaces), `accounts@example.com` (ACCOUNTANT), `doctor@example.com` (org DOCTOR, `PlatformRole::Doctor`, own doctor profile, PRACTICE_OWNER of their practice "Dr. Demo's Practice"), `patient@example.com` (`PlatformRole::Patient`, no workspace). All `email_verified_at` set; `is_demo = true` on organization and doctor profile. Idempotent (`firstOrCreate`).

- [ ] **Step 1: Write failing tests:** seeder runs twice without errors and creates exactly the memberships above; `reception@example.com` has 2 workspaces, `patient@example.com` has 0; dashboard for the patient has `workspaces: []` and 200.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement seeder, CSS, fonts, components, pages.
- [ ] **Step 4:** `php artisan test`, `npm run types:check`, `npm run check`, `npm run build` → pass. Manual check at `http://docflow-laravel-php.test` (after `php artisan migrate --seed` on the local file): switcher, language toggle, picker for `reception@`, empty state for `patient@`, dark mode, 360 px width has no horizontal scroll. Record the check in `docs/STATUS.md`.
- [ ] **Step 5:** Commit `feat: docflow theme, switchers and demo workspaces`.

---

### Task 12: Playwright smoke, Larastan 8, CI, docs

**Files:**

- Create: `playwright.config.ts`, `e2e/smoke.spec.ts`
- Modify: `package.json` (`@playwright/test`, `@axe-core/playwright` dev deps; script `"e2e": "playwright test"`), `phpstan.neon` (`level: 8`), `composer.json` (`ci:check` adds `bash scripts/check-raw-sql.sh` and `bash scripts/check-hardcoded-strings.sh`), `.github/workflows/tests.yml` (add Playwright install + `npm run build` + `npm run e2e`), `docs/STATUS.md`, `docs/CHECKLIST.md`

**Interfaces:**

- Consumes: demo seeder (Task 11).
- Produces: `playwright.config.ts` `webServer.command`: `touch database/e2e.sqlite && DB_DATABASE=database/e2e.sqlite php artisan migrate:fresh --seed --force && DB_DATABASE=database/e2e.sqlite php artisan serve --port=8123`, `baseURL: 'http://127.0.0.1:8123'`.

- [ ] **Step 1: Write the smoke spec:**
    - home page loads (status 200, title present);
    - login page loads in English, then switch to বাংলা, heading text changes to the `bn` value;
    - `patient@example.com` signs in and sees the no-workspace empty state;
    - `reception@example.com` signs in, lands on the picker, picks "Demo Clinic", switcher shows it;
    - axe scan on login and dashboard has no serious/critical violations;
    - at 360 px width `document.documentElement.scrollWidth <= 360` on login and dashboard.
- [ ] **Step 2:** `npm run build && npx playwright install chromium && npm run e2e` → fix until PASS.
- [ ] **Step 3:** Set Larastan level 8, run `composer types:check`, fix reported issues (add generics/nullable checks, no `@phpstan-ignore` without a reason comment).
- [ ] **Step 4:** Run the whole gate: `composer ci:check` and `npm run e2e` → all green.
- [ ] **Step 5:** Update `docs/STATUS.md` (Phase 0+1 done, with the known gaps: SQLite row locks, `Tenancy::system` logs instead of audit table until Phase 8, Bangla needs native review, CI not yet run on GitHub because no remote, Go skeletons deferred) and tick `docs/CHECKLIST.md`.
- [ ] **Step 6:** Commit `chore: playwright smoke, larastan level 8, ci gates`.

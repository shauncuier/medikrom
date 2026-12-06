# DocFlow status

## Phase 0+1: done (2026-12-07)

Plan: `docs/superpowers/plans/2026-12-07-phase-0-1-foundation.md`

## Known gaps

- SQLite has no row locks; booking concurrency must be re-proven on PostgreSQL in Phase 4.
- Bangla copy is a first draft; native review needed before launch.
- `Tenancy::system()` is audited only via an info log (`tenancy.system`); the audit table arrives in Phase 8.
- Tenant isolation escape hatches (explicit, review on sight): `DB::table()` on tenant tables, `->toBase()` / `->getQuery()` on a tenant builder, and `withoutGlobalScopes()` (reads only; `TenantBuilder` still confines writes outside `Tenancy::system()`). `scripts/check-raw-sql.sh` fails CI on `DB::table()`, the `DB::` write helpers, raw clauses and `toBase()` / `getQuery()` outside `app/Support/Database/` and `TenantBuilder.php`.
- Outside system mode `insertUsing`, `insertOrIgnoreUsing`, `updateOrInsert`, `updateFrom` and `truncate` on tenant models are refused; `upsert` must include the tenant column in its conflict target.
- Upsert confinement relies on `ON CONFLICT` semantics (SQLite/PostgreSQL); MySQL's `ON DUPLICATE KEY UPDATE` fires on any unique key and would not be safe.
- Tenant column names are matched case-insensitively (SQLite resolves identifiers that way); non-canonical spellings such as `ORGANIZATION_ID` are refused.
- Instance `deleteQuietly()` / `increment()` on another workspace's model is a silent no-op (confined to 0 rows), not an exception; the normal `delete()` / `save()` paths throw `TenantMismatch`.
- Tenant models that need a custom Eloquent builder must extend `TenantBuilder` (enforced by `TenancyExhaustivenessTest`).
- CI (`.github/workflows/tests.yml`) is ready but has not run on GitHub yet because there is no remote.
- Go module skeletons are deferred: Go is not installed; they are needed in Phase 5/6.
- The Inertia client sends the workspace a tab is showing as `X-Tenant` on every request (`resources/js/lib/tenant-header.ts`), so switching in another tab cannot redirect this tab's writes; the switch, locale and logout requests are sent without it. A tab whose workspace membership was revoked gets 404 until it reloads.
- Branding still says Laravel: `APP_NAME` and the logo icon need DocFlow branding.
- The in-app browser pane cannot load the Vite dev server (127.0.0.1:5174); use the built assets or Playwright.
- The e2e server sets `APP_ENV=e2e` so Laravel ignores `public/hot` and serves built assets; run `npm run build` before `npm run e2e`. The server runs `php artisan e2e:reset`, which refuses to wipe anything but `database/e2e.sqlite` (dedicated `e2e` connection, no `DB_URL`).
- Demo accounts (`*@example.com`, password `password`, `users.is_demo`) are seeded only in local, testing and e2e, or with `SEED_DEMO=true`.

## Verification

- Visual check done 2026-12-07 with Playwright at 360 px: login EN/BN, workspace switcher, dark mode, no horizontal overflow.
- `composer ci:check` (frontend check, types, raw-SQL and hard-coded-string scripts, Pint, Larastan level 8, Pest) and `npm run e2e` (Playwright smoke) are green.

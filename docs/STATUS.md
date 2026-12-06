# DocFlow status

## Phase 0+1: in progress

Plan: `docs/superpowers/plans/2026-12-07-phase-0-1-foundation.md`

## Known gaps

- SQLite has no row locks; booking concurrency must be re-proven on PostgreSQL in Phase 4.
- Bangla copy is a first draft; native review needed before launch.
- `Tenancy::system()` is audited only via an info log (`tenancy.system`); the audit table arrives in Phase 8.
- Tenant isolation escape hatches (explicit, review on sight): `DB::table()` on tenant tables, `->toBase()` / `->getQuery()` on a tenant builder, and `withoutGlobalScopes()` (reads only; `TenantBuilder` still confines writes outside `Tenancy::system()`).
- Outside system mode `insertUsing`, `insertOrIgnoreUsing`, `updateOrInsert`, `updateFrom` and `truncate` on tenant models are refused; `upsert` must include the tenant column in its conflict target.
- Upsert confinement relies on `ON CONFLICT` semantics (SQLite/PostgreSQL); MySQL's `ON DUPLICATE KEY UPDATE` fires on any unique key and would not be safe.
- Tenant column names are matched case-insensitively (SQLite resolves identifiers that way); non-canonical spellings such as `ORGANIZATION_ID` are refused.
- Instance `deleteQuietly()` / `increment()` on another workspace's model is a silent no-op (confined to 0 rows), not an exception; the normal `delete()` / `save()` paths throw `TenantMismatch`.
- Tenant models that need a custom Eloquent builder must extend `TenantBuilder` (enforced by `TenancyExhaustivenessTest`).

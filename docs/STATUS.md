# DocFlow status

## Phase 0+1: in progress

Plan: `docs/superpowers/plans/2026-12-07-phase-0-1-foundation.md`

## Known gaps

- SQLite has no row locks; booking concurrency must be re-proven on PostgreSQL in Phase 4.
- Bangla copy is a first draft; native review needed before launch.
- `Tenancy::system()` is audited only via an info log (`tenancy.system`); the audit table arrives in Phase 8.
- Tenant scope escape hatches to watch in review: `withoutGlobalScopes()`, query-builder `insert`/`upsert` (no tenant fill), and `DB::table()` on tenant tables.

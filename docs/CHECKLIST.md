# Medikrom checklist

## Phase 0: Setup

- [x] `php artisan test` passes
- [x] Playwright smoke test passes
- [x] CI runs lint, static analysis and tests (on GitHub since 2026-12-20; SQLite only)
- [ ] Go module skeletons (deferred: Go not installed; Phase 5/6)

## Phase 1: Foundation

- [x] Tenancy exhaustiveness test passes
- [x] Permission-matrix test passes
- [x] UI loads in English and Bangla

## Phase 1.5: Brand

- [x] App renamed Medikrom (config, mail and logging fallbacks, `.env.example`, page title)
- [x] Pulse logo, wordmark, favicon and apple-touch-icon (`scripts/build-icons.mjs`)
- [x] Design tokens: tinted neutrals, info, destructive-text and warning-text, Bangla type scale
- [x] Contrast check (`scripts/check-contrast.mjs`, solid and tinted pairs, light and dark) in `ci:check`
- [x] Welcome page in English and Bangla
- [x] Status badges (`QueueStatusBadge`) and `EmptyState`
- [x] Local `/dev/components` sheet (local, testing and e2e only; 404 in production)
- [x] Raw-SQL check catches `DB::connection(...)->`, `DB::query(` and `fromRaw`
- [ ] Native review of Bangla copy

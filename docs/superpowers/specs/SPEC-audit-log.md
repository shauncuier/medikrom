# Spec: audit-log — V1

Status: **implemented** (approved by owner 2026-12-07). Module id: `audit-log` ([capability map](capability-map.md)). Date: 2026-12-07.
Source rules: [`BUILD-SPEC.md`](../../BUILD-SPEC.md) §2 rule 7, §8.2, §9.3 (`audit_logs`), §18.3, §23.

## Assumptions I'm making

1. The audit log is **platform-wide**, not one per workspace: a row may carry a workspace (organization or practice) or none (e.g. a login, an admin action).
2. Rows are written **in the same request/transaction** as the action they record, so a rolled-back action leaves no audit row and a committed one always has its row.
3. "Append-only" is enforced **in the database** (triggers on SQLite now, triggers on PostgreSQL later) **and** in the model, so a bug in app code can't edit history.
4. The one allowed change is the spec's erasure rule: when a user account is erased, `actor_user_id` is set to `NULL`; nothing else ever changes, and rows are never deleted.
5. IP addresses are stored only as a **keyed hash** (HMAC with the app key), never raw, so the table can show "same address as before" without holding personal data.
6. V1 has no screen. The admin viewer belongs to `admin-console`; this module provides the table, the write API and a read query for it.
   → Correct any of these now, or I'll proceed with them.

## Objective

Give Medikrom one trustworthy, tamper-proof record of every sensitive action — who did what, to which record, in which workspace, when — so that:

- clinic owners and Medikrom staff can answer "who changed or opened this?" (spec rule 7);
- emergency access, payment confirmation and signing are provably recorded (spec §18);
- the data-protection law's breach and access duties can be met (market report: PDPO 2025).

**Users of this module:** other modules (they call it), and later the admin console (it reads). No end-user screen in V1.

## Behaviour

- `Audit::record(string $action, ?Model $entity = null, array $metadata = []): AuditLog`
    - `action`: dotted, lowercase, from a fixed list (`AuditAction` enum), e.g. `tenancy.system`, `workspace.switch`, later `prescription.finalize`, `payment.manual_approve`.
    - Fills `actor_user_id` from the signed-in user (null for jobs/console), the current workspace from `TenantContext` if set, `ip_hash` from the request if any, `request_id` from `X-Request-Id`, `created_at` UTC.
    - `metadata`: ids, codes, counts and enum values only — **no names, phone numbers, free text or clinical content**. Values are checked against a small allow-list of types (int, bool, short `[A-Za-z0-9_.:-]` strings ≤ 100 chars, UUIDs); anything else is rejected with an exception in tests and dropped + logged in production.
- `Tenancy::system()` writes `tenancy.system` through this API instead of the info log line (with the caller class in metadata).
- Read API for admin-console: `AuditLog::query()` filters by action, actor, workspace, entity, date range; newest first; only reachable inside `Tenancy::system()` (platform data).
- **Append-only**:
    - DB triggers abort any `UPDATE` (except `actor_user_id` from a value to `NULL`) and any `DELETE` on `audit_logs`.
    - The model refuses `save()` on an existing row, `delete()`, and mass `update()`/`delete()` via its builder.
- **Erasure:** `users` deletion sets `actor_user_id` to `NULL` (FK `nullOnDelete`), which the trigger allows.

## Data

`audit_logs`: `id` (UUID v7), `action` (string 64), `actor_user_id` (UUID, nullable, FK users nullOnDelete), `organization_id` / `practice_doctor_id` (UUID, nullable, **both may be null**), `entity_type` (string 64, nullable), `entity_id` (string 64, nullable), `metadata` (JSON), `ip_hash` (string 64, nullable), `request_id` (string 64, nullable), `created_at` (datetime, UTC). No `updated_at`. Indexes: (`action`, `created_at`), (`actor_user_id`, `created_at`), (`organization_id`, `created_at`), (`practice_doctor_id`, `created_at`), (`entity_type`, `entity_id`).

Not tenant-scoped through `BelongsToTenant` (rows can belong to no workspace); listed in the tenancy exhaustiveness allow-list with that reason. Reads only via `Tenancy::system()`.

## Tech Stack

Laravel 13, PHP 8.5, Pest 5; SQLite now, PostgreSQL target. Engine-specific SQL (triggers) only in `App\Support\Database\Guards` (new `Guards::appendOnly(table, allowNullOn: ['actor_user_id'])`).

## Commands

```
Tests:        php artisan test --compact --filter=Audit
Full gate:    composer ci:check
Static:       composer types:check   (Larastan level 8)
Format:       vendor/bin/pint --dirty --format agent
Raw-SQL ban:  bash scripts/check-raw-sql.sh
```

## Project Structure

```
app/Domain/Audit/AuditLog.php          model (immutable)
app/Domain/Audit/AuditAction.php       enum of allowed actions
app/Domain/Audit/Audit.php             record() service / facade-style static
app/Domain/Audit/AuditMetadata.php     metadata allow-list check
app/Support/Database/Guards.php        + appendOnly() (sqlite + pgsql branches)
database/migrations/…_create_audit_logs_table.php
tests/Feature/Audit/*Test.php
```

## Code Style

```php
Audit::record(AuditAction::WorkspaceSwitch, $membership->organization, [
    'from' => (string) $previous,   // "org:<uuid>"
    'to' => (string) $workspace,
]);
```

Enum cases TitleCase, values dotted lowercase. No raw SQL outside `Guards`. PHPDoc array shapes for metadata.

## Testing Strategy

Pest feature tests on in-memory SQLite:

- writes a row with actor, workspace, entity, ip_hash, request_id filled;
- row is identical after an attempted model update / builder update / delete (all throw);
- raw `UPDATE`/`DELETE` through the query builder in `Tenancy::system()` is rejected **by the database trigger** (proves the DB wall independently of the model);
- deleting a user nulls `actor_user_id` and nothing else;
- disallowed metadata (a name, free text, nested arrays, long strings) is rejected;
- `Tenancy::system()` produces a `tenancy.system` row; a rolled-back transaction leaves none;
- ip stored only as hash; same IP → same hash; raw IP never appears in the table;
- pgsql trigger SQL is exercised when the PostgreSQL CI job exists (until then: written, reviewed, marked in STATUS).

## Boundaries

- **Always:** write audit rows in the same transaction as the action; ids/codes only in metadata; tests for every new action added by later modules.
- **Ask first:** adding a retention/archiving rule (data-retention policy is an open owner decision, spec §26.6); exposing audit data outside the admin console.
- **Never:** store clinical text, names, phone numbers, raw IPs or tokens in audit rows; update or delete audit rows (except the erasure null); give the runtime DB user `UPDATE/DELETE` on `audit_logs` in production (spec §23).

## Success Criteria

1. `Audit::record()` exists with the signature above and is used by `Tenancy::system()` (the info-log line is gone).
2. On SQLite, a raw `UPDATE audit_logs SET action='x'` and `DELETE FROM audit_logs` both fail at the database; `UPDATE … SET actor_user_id = NULL` succeeds.
3. Model and builder writes to existing rows throw.
4. Metadata with personal or free text is rejected (test cases listed above pass).
5. Tenancy exhaustiveness test passes with `AuditLog` in the allow-list and a reason.
6. `composer ci:check` green; raw-SQL ban passes (trigger SQL lives only in `Guards`).
7. `docs/STATUS.md` updated (gap "Tenancy::system audited only via info log" removed).

## Out of Scope (Deferred)

- Audit viewer UI, CSV export → `admin-console`.
- Forwarding audit rows from clinic servers → `clinic-server`.
- Retention/archiving → needs owner's data-retention decision (spec §26.6).
- Separate DB user without UPDATE/DELETE rights → production setup (spec §23, Phase 10).
- Auditing each read of shared history / break-glass → those modules call `Audit::record()` when built.
- Read-only in system mode is not enforced yet; the single-writer grep also blocks reads outside `app/Domain/Audit`. With `admin-console`: enforce system-mode reads and split the grep into write-only patterns.
- `security.cross_tenant_denied` can be generated at will by a signed-in user with random well-formed `X-Tenant` values → rate limit or collapse repeats later.
- Retention needs a migration that drops and re-applies the append-only guard.
- If Octane is adopted, revisit the `runningInConsole()` ip rule.
- `entity_type` uses a `class_basename` fallback → adopt `Relation::enforceMorphMap` before domain modules pass entities.

## Decisions on open questions (owner approved the spec without choosing; Claude's recommendations apply)

1. Failed actions: audit **security refusals only** — a signed-in user asking for a workspace they don't belong to via `X-Tenant` or `?tenant=` → `security.cross_tenant_denied`. Ordinary 404s and stale cookies are not audited.
2. IP: keep a **keyed hash** (HMAC-SHA256 with the app key), never the raw address.

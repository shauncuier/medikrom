# Spec: files — V1

Status: **implemented** 2026-12-09 (approved by default 2026-12-07). Signed URLs are reusable until expiry with authorization re-checked per request; see `docs/STATUS.md`. Module id: `files` ([capability map](capability-map.md)). Depends on `foundation`, `audit-log`.
Sources: [`BUILD-SPEC.md`](../../BUILD-SPEC.md) §23 (uploads scanned, fail closed, signed short-lived URLs), §9 (`file_assets`).

## Assumptions

1. Storage: Laravel filesystem disk **`private`** (local disk under `storage/app/private` now; Cloudflare R2/S3 in production via config). Never the public disk.
2. Virus scan through a `FileScanner` interface. Drivers: **`clamav`** (clamd socket, production), **`fake`** (tests), **`none`** allowed **only** in local/testing/e2e. Production with `none` refuses uploads (fail closed).
3. Images are re-encoded server-side (strips EXIF/GPS, normalises orientation) when the GD/Imagick extension is available; PDFs stored as-is after scan. Client-side compression is the uploader's job (UI module).

## Objective

One safe place to store sensitive uploads (doctor certificates, NIDs, signatures, logos) so they can't be read by the wrong person, can't carry malware, and leave an audit trail.

## Behaviour

- `Files::store(UploadedFile $file, FilePurpose $purpose, ?Model $owner, Workspace|null $workspace): FileAsset`
    - Validates by purpose: allowed MIME types (sniffed, not the extension) and max size (default 5 MB; purposes may lower it). Purposes V1: `doctor_verification`, `doctor_signature`, `doctor_photo`.
    - Scans → infected or scanner error → rejected (`security.malware_blocked` audited, file never stored).
    - Stores under a random path (`{purpose}/{uuid}`), records `file_assets` row: id, purpose, owner type/id, workspace columns (nullable), disk, path, mime, size, sha256, scanned_at, scanner, created_by, deleted_at (soft delete).
    - Audited `file.stored` (ids only).
- `Files::temporaryUrl(FileAsset $file, int $minutes = 5): string` → signed route `/files/{id}?expires&signature` served by a controller that **re-checks authorization** (a policy per purpose) on every request and streams with `Content-Disposition: inline` + `X-Content-Type-Options: nosniff` + `Cache-Control: private, no-store`. Access audited for `doctor_verification` (`file.viewed`).
- Policies V1: a doctor can read their own verification files; `SUPER_ADMIN` can read verification files only inside `Tenancy::system()` (admin console later); signatures/photos readable by members of the doctor's practice.
- Deletion: soft delete only; physical removal is a later retention job.

## Project Structure

```
app/Domain/Files/ FileAsset.php, FilePurpose.php, Files.php, FileScanner.php, Scanners/{ClamAvScanner,FakeScanner,NoneScanner}.php, Policies/FileAssetPolicy.php
app/Http/Controllers/Files/ServeFileController.php
config/files.php
tests/Feature/Files/*
```

## Testing Strategy

Feature tests with the fake scanner: accepted types/sizes per purpose; MIME sniffing beats a renamed `.exe`→`.jpg`; infected → rejected + audit + nothing on disk; scanner error → rejected; `none` scanner in production env refuses; signed URL works once within expiry and only for an authorized user, 403/404 otherwise, expired → 403; EXIF stripped on a JPEG with GPS; headers on download; sha256 recorded.

## Boundaries

- **Always:** private disk, scan before store, authorize on every read, short-lived URLs, audit.
- **Ask first:** enabling public files (e.g. directory photos) — will need a separate purpose and review.
- **Never:** serve files from the public disk; trust the client MIME/extension; store before scanning.

## Success Criteria

1. Storing an allowed JPEG/PDF for `doctor_verification` succeeds with a `file_assets` row and audit; a disallowed or oversized file is rejected with a translated message.
2. A fake-infected file is rejected and leaves nothing on disk; `security.malware_blocked` audited.
3. Signed URLs expire and are re-authorized; another doctor gets 403/404.
4. EXIF GPS removed from stored images (when GD/Imagick available; test skips with a note otherwise).
5. Gate green; STATUS notes ClamAV must be configured in production.

## Out of Scope

R2/S3 production config (deployment), retention purge job, image thumbnails, admin file browser.

<?php

namespace App\Domain\Files;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Files\Scanners\NoneScanner;
use App\Domain\Tenancy\Workspace;
use App\Models\User;
use finfo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The only way sensitive uploads enter storage: validate by sniffed type and size, scan, re-encode
 * images, store under a random private path, record and audit. Rejections throw a
 * ValidationException on the "file" key with a translated message.
 */
final class Files
{
    public const FIELD = 'file';

    /** @throws ValidationException */
    public static function store(
        UploadedFile $file,
        FilePurpose $purpose,
        ?Model $owner = null,
        ?Workspace $workspace = null,
        ?User $actor = null,
    ): FileAsset {
        $scanner = app(FileScanner::class);
        self::ensureRealScanner($scanner);
        [$source, $mime] = self::validated($file, $purpose);

        $scan = $scanner->scan($source);

        if (! $scan->isClean()) {
            // Recorded outside any transaction of ours; a caller's rolled-back transaction would drop it.
            Audit::record(AuditAction::SecurityMalwareBlocked, $owner, array_filter([
                'purpose' => $purpose->value,
                'reason' => $scan->status->value,
                'scanner' => $scanner->name(),
                'signature' => self::code($scan->signature),
            ], fn ($value) => $value !== null), $actor, $workspace);

            throw self::reject($scan->status === ScanStatus::Infected ? 'files.malware_blocked' : 'files.scan_failed');
        }

        $contents = ImageSanitizer::sanitize($source, $mime) ?? file_get_contents($source);

        if ($contents === false) {
            throw self::reject('files.invalid');
        }

        $disk = (string) config('files.disk');
        $path = $purpose->value.'/'.Str::uuid7();
        Storage::disk($disk)->put($path, $contents);

        try {
            return DB::transaction(function () use ($purpose, $owner, $workspace, $actor, $disk, $path, $mime, $contents, $scanner) {
                $asset = FileAsset::create([
                    'purpose' => $purpose,
                    'owner_type' => $owner?->getMorphClass(),
                    'owner_id' => $owner?->getKey(),
                    ...($workspace === null ? [] : [$workspace->type->column() => $workspace->id]),
                    'disk' => $disk,
                    'path' => $path,
                    'mime' => $mime,
                    'size' => strlen($contents),
                    'sha256' => hash('sha256', $contents),
                    'scanner' => $scanner->name(),
                    'scanned_at' => now(),
                    'created_by' => $actor?->getKey() ?? auth()->id(),
                ]);

                Audit::record(AuditAction::FileStored, $asset, ['purpose' => $purpose->value], $actor, $workspace);

                return $asset;
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);

            throw $e;
        }
    }

    /** A short-lived signed link to ServeFileController, which re-authorizes every request. */
    public static function temporaryUrl(FileAsset $file, int $minutes = 5): string
    {
        return URL::temporarySignedRoute('files.show', now()->addMinutes($minutes), ['file' => $file->getKey()]);
    }

    /** @throws ValidationException when no real scanner is configured outside local/testing/e2e */
    private static function ensureRealScanner(FileScanner $scanner): void
    {
        if ($scanner instanceof NoneScanner && ! app()->environment(NoneScanner::ENVIRONMENTS)) {
            Log::critical('files.scanner_missing', ['environment' => app()->environment()]);

            throw self::reject('files.unavailable');
        }
    }

    /**
     * @return array{0: string, 1: string} the readable source path and its sniffed MIME type
     *
     * @throws ValidationException
     */
    private static function validated(UploadedFile $file, FilePurpose $purpose): array
    {
        $source = $file->getRealPath();

        if (! $file->isValid() || $source === false || ! is_readable($source)) {
            throw self::reject('files.invalid');
        }

        $size = filesize($source);

        if ($size === false || $size > $purpose->maxKilobytes() * 1024) {
            throw self::reject('files.too_large', ['max' => $purpose->maxKilobytes()]);
        }

        // Sniff the bytes: the client's MIME type and extension are not trusted.
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($source);

        if ($mime === false || ! $purpose->allows($mime)) {
            $types = array_map(fn (string $type) => Str::upper($purpose->extensionFor($type)), $purpose->allowedMimeTypes());

            throw self::reject('files.type_not_allowed', ['types' => implode(', ', $types)]);
        }

        return [$source, $mime];
    }

    /** @param  array<string, string|int>  $replace */
    private static function reject(string $key, array $replace = []): ValidationException
    {
        return ValidationException::withMessages([self::FIELD => __($key, $replace)]);
    }

    /** Scanner signatures go into audit metadata, which accepts identifier characters only. */
    private static function code(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $code = substr((string) preg_replace('/[^A-Za-z0-9_.:\-]/', '_', $value), 0, 100);

        return $code === '' ? null : $code;
    }
}

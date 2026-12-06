<?php

namespace App\Domain\Files;

/**
 * Why a file is stored; decides what may be uploaded and who may read it.
 * Never rename a case: file_assets rows and storage paths carry these values.
 */
enum FilePurpose: string
{
    case DoctorVerification = 'doctor_verification';
    case DoctorSignature = 'doctor_signature';
    case DoctorPhoto = 'doctor_photo';

    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    /** @return list<string> sniffed MIME types this purpose accepts */
    public function allowedMimeTypes(): array
    {
        return match ($this) {
            self::DoctorVerification => ['image/jpeg', 'image/png', 'application/pdf'],
            self::DoctorSignature => ['image/png', 'image/jpeg'],
            self::DoctorPhoto => ['image/jpeg', 'image/png', 'image/webp'],
        };
    }

    public function allows(string $mimeType): bool
    {
        return in_array($mimeType, $this->allowedMimeTypes(), true);
    }

    /** The purpose's own limit, never above the global files.max_kilobytes. */
    public function maxKilobytes(): int
    {
        $own = match ($this) {
            self::DoctorVerification => 5120,
            self::DoctorSignature => 1024,
            self::DoctorPhoto => 2048,
        };

        return min($own, (int) config('files.max_kilobytes'));
    }

    public function extensionFor(string $mimeType): string
    {
        return self::EXTENSIONS[$mimeType] ?? 'bin';
    }

    /** Whether every read is audited (file.viewed). */
    public function auditsViews(): bool
    {
        return $this === self::DoctorVerification;
    }
}

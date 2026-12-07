<?php

namespace App\Domain\Files\Policies;

use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Files\FileAsset;
use App\Domain\Files\FilePurpose;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;

final class FileAssetPolicy
{
    public function view(User $user, FileAsset $file): bool
    {
        $doctor = $file->owner;

        if (! $doctor instanceof DoctorProfile) {
            return false;
        }

        if ($doctor->user_id === $user->id) {
            return true;
        }

        return match ($file->purpose) {
            // The admin console reads verification files inside Tenancy::system(), which is itself audited.
            FilePurpose::DoctorVerification => app(TenantContext::class)->inSystemMode()
                && $user->hasPlatformRole(PlatformRole::SuperAdmin),
            FilePurpose::DoctorSignature, FilePurpose::DoctorPhoto => PracticeMember::query()
                ->where('practice_doctor_id', $doctor->id)
                ->where('user_id', $user->id)
                ->exists(),
        };
    }
}

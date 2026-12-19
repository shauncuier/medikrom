<?php

namespace App\Domain\Doctors\Actions;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\Files;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The doctor's photo or signature image. Stored in the practice workspace, so its members can show
 * it; the previous file is kept (prescriptions already printed may show the old signature).
 */
final class UploadProfileImage
{
    /** @throws ValidationException when Files rejects the upload */
    public function __invoke(DoctorProfile $profile, User $actor, FilePurpose $purpose, UploadedFile $file): DoctorProfile
    {
        $column = match ($purpose) {
            FilePurpose::DoctorPhoto => 'photo_file_id',
            FilePurpose::DoctorSignature => 'signature_file_id',
            default => throw new InvalidArgumentException('Not a profile image purpose: '.$purpose->value),
        };

        $asset = Files::store($file, $purpose, $profile, new Workspace(WorkspaceType::Practice, $profile->id), $actor);

        $profile->forceFill([$column => $asset->id])->save();

        return $profile;
    }
}

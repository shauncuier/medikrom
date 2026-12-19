<?php

namespace App\Domain\Doctors\Actions;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\VerificationRequest;
use App\Domain\Doctors\Verification\VerificationDocument;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\Files;
use App\Domain\Workspaces\ActionRefused;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Puts one document into the doctor's draft request, creating the draft if needed. After "needs
 * changes" the new draft starts from the reviewed request's documents, so only what the admin asked
 * for has to be replaced. Verification files belong to no workspace: only the doctor and admins read them.
 */
final class UploadVerificationDocument
{
    /**
     * @throws ActionRefused when the documents are under review or verified
     * @throws ValidationException when Files rejects the upload
     */
    public function __invoke(DoctorProfile $profile, User $actor, VerificationDocument $slot, UploadedFile $file): VerificationRequest
    {
        self::ensureEditable($profile);

        // Files::store refuses to run inside a transaction; store first, then attach.
        $asset = Files::store($file, FilePurpose::DoctorVerification, $profile, null, $actor);

        try {
            return $this->attach($profile, $slot, $asset->id);
        } catch (UniqueConstraintViolationException) {
            // A parallel upload created the draft first; attach to that one.
            return $this->attach($profile, $slot, $asset->id);
        }
    }

    private function attach(DoctorProfile $profile, VerificationDocument $slot, string $fileId): VerificationRequest
    {
        return DB::transaction(function () use ($profile, $slot, $fileId) {
            $profile = DoctorProfile::query()->lockForUpdate()->findOrFail($profile->id);
            self::ensureEditable($profile);

            $draft = $profile->verificationRequests()
                ->where('status', VerificationRequestStatus::Draft)
                ->lockForUpdate()
                ->first() ?? $this->newDraft($profile);

            $draft->documents = [...$draft->documents, $slot->value => $fileId];
            $draft->save();

            return $draft;
        });
    }

    private function newDraft(DoctorProfile $profile): VerificationRequest
    {
        $previous = $profile->verificationRequests()
            ->where('status', VerificationRequestStatus::NeedsChanges)
            ->latest()
            ->first();

        return new VerificationRequest([
            'doctor_profile_id' => $profile->id,
            'status' => VerificationRequestStatus::Draft,
            'documents' => $previous === null ? [] : $previous->documents,
        ]);
    }

    /** @throws ActionRefused */
    private static function ensureEditable(DoctorProfile $profile): void
    {
        if (! $profile->verification_status->allowsDocumentChanges()) {
            throw new ActionRefused('app.verification.locked');
        }
    }
}

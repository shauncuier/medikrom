<?php

namespace App\Domain\Doctors\Actions;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Doctors\VerificationStatus;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Domain\Workspaces\ActionRefused;
use App\Domain\Workspaces\BmdcNumber;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Settings → Doctor profile. The BMDC number is locked once verified; changing it while documents
 * are under review or need changes sends the verification back to "Not submitted" (audited).
 */
final class UpdateProfile
{
    /**
     * @param  array{name_en: string, name_bn: ?string, bmdc_number: string, specialty: ?string, specializations: list<string>, qualifications: list<string>, bio_en: ?string, bio_bn: ?string, languages: list<string>}  $data
     *
     * @throws ActionRefused
     */
    public function __invoke(DoctorProfile $profile, User $actor, array $data): DoctorProfile
    {
        $bmdc = BmdcNumber::normalize($data['bmdc_number']);
        $key = BmdcNumber::key($bmdc);

        // Outside the transaction, so the duplicate attempt's audit row survives the refusal.
        if ($profile->bmdc_key !== $key) {
            $this->refuseDuplicate($profile, $actor, $key);
        }

        try {
            return DB::transaction(function () use ($profile, $actor, $data, $bmdc, $key) {
                $profile = DoctorProfile::query()->lockForUpdate()->findOrFail($profile->id);
                $bmdcChanged = $profile->bmdc_key !== $key;

                if ($bmdcChanged && $profile->isVerified()) {
                    throw new ActionRefused('app.doctor_profile.bmdc_locked_error');
                }

                $profile->fill([
                    'display_name' => $data['name_en'],
                    'name_bn' => $data['name_bn'],
                    'specialty' => $data['specialty'],
                    'qualifications' => $data['qualifications'],
                    'bio_en' => $data['bio_en'],
                    'bio_bn' => $data['bio_bn'],
                    'languages' => $data['languages'],
                ]);

                // A different spelling of the same number ("a 12345" for "A-12345") is not a change.
                if ($bmdcChanged || $profile->bmdc_number === null) {
                    $profile->forceFill(['bmdc_number' => $bmdc, 'bmdc_key' => $key]);
                }

                $profile->save();
                $profile->specializations()->sync($data['specializations']);

                if ($bmdcChanged) {
                    $this->recordBmdcChange($profile, $actor);
                }

                return $profile;
            });
        } catch (UniqueConstraintViolationException) {
            // Another profile claimed the same number between the check and the write.
            throw new ActionRefused('app.doctor_profile.bmdc_taken');
        }
    }

    /** @throws ActionRefused */
    private function refuseDuplicate(DoctorProfile $profile, User $actor, string $key): void
    {
        $existing = DoctorProfile::query()->where('bmdc_key', $key)->whereKeyNot($profile->id)->first();

        if ($existing !== null) {
            // The number itself never goes in the audit row: the existing profile id is enough for support.
            Audit::record(AuditAction::SecurityBmdcDuplicate, $existing, [], $actor, null);

            throw new ActionRefused('app.doctor_profile.bmdc_taken');
        }
    }

    private function recordBmdcChange(DoctorProfile $profile, User $actor): void
    {
        $workspace = new Workspace(WorkspaceType::Practice, $profile->id);
        Audit::record(AuditAction::DoctorBmdcChanged, $profile, [], $actor, $workspace);

        if ($profile->verification_status === VerificationStatus::NotSubmitted) {
            return;
        }

        $previous = $profile->verification_status;

        // A submitted request goes back to draft, so its documents stay for the next submission.
        $profile->verificationRequests()
            ->where('status', VerificationRequestStatus::Submitted)
            ->update(['status' => VerificationRequestStatus::Draft, 'submitted_at' => null]);

        $profile->forceFill(['verification_status' => VerificationStatus::NotSubmitted])->save();

        Audit::record(AuditAction::DoctorVerificationReset, $profile, [
            'reason' => 'bmdc_changed',
            'from' => $previous->value,
        ], $actor, $workspace);
    }
}

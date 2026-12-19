<?php

namespace App\Domain\Doctors\Actions;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Auth\PlatformRole;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\VerificationRequest;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Doctors\VerificationStatus;
use App\Domain\Notifications\Notifications\VerificationSubmitted;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Domain\Workspaces\ActionRefused;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** F4: sends the draft for review once the BMDC certificate and both NID sides are in. */
final class SubmitVerification
{
    /** @throws ActionRefused */
    public function __invoke(DoctorProfile $profile, User $actor): VerificationRequest
    {
        $request = DB::transaction(function () use ($profile, $actor) {
            $profile = DoctorProfile::query()->lockForUpdate()->findOrFail($profile->id);

            if (! $profile->verification_status->allowsDocumentChanges()) {
                throw new ActionRefused('app.verification.locked');
            }

            if ($profile->bmdc_number === null) {
                throw new ActionRefused('app.verification.bmdc_required');
            }

            $draft = $profile->verificationRequests()
                ->where('status', VerificationRequestStatus::Draft)
                ->lockForUpdate()
                ->first();

            if ($draft === null || $draft->missingRequiredDocuments() !== []) {
                throw new ActionRefused('app.verification.missing_documents');
            }

            $draft->forceFill(['status' => VerificationRequestStatus::Submitted, 'submitted_at' => now()])->save();
            $profile->forceFill(['verification_status' => VerificationStatus::UnderReview])->save();

            Audit::record(AuditAction::DoctorVerificationSubmitted, $draft, [
                'documents' => count($draft->documents),
            ], $actor, new Workspace(WorkspaceType::Practice, $profile->id));

            return $draft;
        });

        $reviewers = User::query()->whereHas('platformRoles', fn ($query) => $query->where('role', PlatformRole::SuperAdmin))->get();
        Notification::send($reviewers, new VerificationSubmitted($profile->display_name));

        return $request;
    }
}

<?php

namespace App\Domain\Doctors\Actions;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\VerificationRequest;
use App\Domain\Doctors\Verification\VerificationRequestStatus;
use App\Domain\Doctors\VerificationStatus;
use App\Domain\Notifications\Notifications\VerificationApproved;
use App\Domain\Notifications\Notifications\VerificationNeedsChanges;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use App\Domain\Workspaces\ActionRefused;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * F14 (minimal): a super admin approves a submitted request or sends it back with a note. Callers
 * authorize (VerificationRequestPolicy::review) inside Tenancy::system().
 */
final class ReviewVerification
{
    public const NOTE_MIN = 10;

    public const NOTE_MAX = 1000;

    /** @throws ActionRefused when the request was withdrawn or already reviewed */
    public function approve(VerificationRequest $request, User $reviewer): void
    {
        $profile = $this->review($request, $reviewer, VerificationRequestStatus::Approved, null);

        $profile->user?->notify(new VerificationApproved);
    }

    /** @throws ActionRefused when the request was withdrawn or already reviewed */
    public function requestChanges(VerificationRequest $request, User $reviewer, string $note): void
    {
        $profile = $this->review($request, $reviewer, VerificationRequestStatus::NeedsChanges, $note);

        $profile->user?->notify(new VerificationNeedsChanges);
    }

    private function review(VerificationRequest $request, User $reviewer, VerificationRequestStatus $outcome, ?string $note): DoctorProfile
    {
        return DB::transaction(function () use ($request, $reviewer, $outcome, $note) {
            $profile = DoctorProfile::query()->lockForUpdate()->findOrFail($request->doctor_profile_id);
            $request = VerificationRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($request->status !== VerificationRequestStatus::Submitted) {
                throw new ActionRefused('app.admin.verifications.not_pending');
            }

            $request->forceFill([
                'status' => $outcome,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'note' => $note,
            ])->save();

            $approved = $outcome === VerificationRequestStatus::Approved;

            $profile->forceFill([
                'verification_status' => $approved ? VerificationStatus::Verified : VerificationStatus::NeedsChanges,
                'verified_at' => $approved ? now() : null,
            ])->save();

            Audit::record(
                $approved ? AuditAction::DoctorVerificationApproved : AuditAction::DoctorVerificationRejected,
                $request,
                [],
                $reviewer,
                new Workspace(WorkspaceType::Practice, $profile->id),
            );

            return $profile;
        });
    }
}

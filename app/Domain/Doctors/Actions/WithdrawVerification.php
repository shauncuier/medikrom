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
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Takes a submitted request back to draft so the doctor can change documents again. */
final class WithdrawVerification
{
    /** @throws ActionRefused when nothing is under review (already reviewed or withdrawn) */
    public function __invoke(DoctorProfile $profile, User $actor): void
    {
        DB::transaction(function () use ($profile, $actor) {
            $profile = DoctorProfile::query()->lockForUpdate()->findOrFail($profile->id);

            $request = $profile->verificationRequests()
                ->where('status', VerificationRequestStatus::Submitted)
                ->lockForUpdate()
                ->first();

            if ($request === null || $profile->verification_status !== VerificationStatus::UnderReview) {
                throw new ActionRefused('app.verification.not_under_review');
            }

            $request->forceFill(['status' => VerificationRequestStatus::Draft, 'submitted_at' => null])->save();
            $profile->forceFill(['verification_status' => VerificationStatus::NotSubmitted])->save();

            Audit::record(AuditAction::DoctorVerificationWithdrawn, $request, [], $actor, new Workspace(WorkspaceType::Practice, $profile->id));
        });
    }
}

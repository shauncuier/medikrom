<?php

namespace App\Http\Controllers\Workspaces;

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Doctors\Models\PracticeMember;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Tenancy\WorkspaceType;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Staff management in V1 is for practice workspaces only; an organization workspace gets 404.
 * Membership rows are not tenant-scoped, so every lookup names the current practice explicitly.
 */
trait ResolvesCurrentPractice
{
    protected function currentPractice(): DoctorProfile
    {
        $workspace = app(TenantContext::class)->workspace();

        abort_if($workspace === null || $workspace->type !== WorkspaceType::Practice, 404);

        return DoctorProfile::query()->findOrFail($workspace->id);
    }

    protected function memberOfCurrentPractice(string $memberId): PracticeMember
    {
        return PracticeMember::query()
            ->where('practice_doctor_id', $this->currentPractice()->id)
            ->whereKey($memberId)
            ->firstOrFail();
    }

    protected function signedInUser(Request $request): User
    {
        $user = $request->user();

        return $user instanceof User ? $user : abort(401);
    }
}
